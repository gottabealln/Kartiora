<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateSellerInvoiceJob;
use App\Models\Order;
use App\Models\SellerInvoice;
use App\Models\Vendor;
use App\Services\SellerInvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use ZipArchive;

class SellerInvoiceController extends Controller
{
    private function currentSeller(): Vendor
    {
        $vendor = request()->attributes->get('active_vendor') ?: Auth::guard('seller')->user();
        if (!$vendor) {
            abort(403, 'Seller authentication required.');
        }
        return $vendor;
    }

    /**
     * Seller Admin: Paginated, searchable, filterable Invoices list.
     */
    public function index(Request $request)
    {
        $vendor = $this->currentSeller();

        // Backfill invoices for any confirmed/paid/approved/COD orders missing an invoice
        $existingOrderIds = SellerInvoice::where('vendor_id', $vendor->id)
            ->where('document_type', 'invoice')
            ->pluck('order_id')
            ->all();
        $missingOrders = Order::where('vendor_id', $vendor->id)
            ->when(!empty($existingOrderIds), fn ($qq) => $qq->whereNotIn('id', $existingOrderIds))
            ->where(function ($qq) {
                $qq->whereIn('payment_status', ['paid', 'cod', 'confirmed'])
                   ->orWhere('upi_approval_status', 'approved')
                   ->orWhere('payment_method', 'cod');
            })
            ->where('status', '!=', 'cancelled')
            ->orderBy('id')
            ->limit(25)
            ->get();
        foreach ($missingOrders as $mo) {
            try {
                SellerInvoiceService::issueForOrder($mo);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Invoice backfill failed for order ' . $mo->id . ': ' . $e->getMessage());
            }
        }

        $q = SellerInvoice::where('vendor_id', $vendor->id)->orderByDesc('issued_at')->orderByDesc('id');

        if ($search = trim((string) $request->query('q', ''))) {
            $q->where(function ($sub) use ($search) {
                $sub->where('invoice_number', 'like', "%{$search}%")
                    ->orWhere('order_code', 'like', "%{$search}%")
                    ->orWhere('buyer_name', 'like', "%{$search}%")
                    ->orWhere('buyer_email', 'like', "%{$search}%")
                    ->orWhere('buyer_phone', 'like', "%{$search}%");
            });
        }
        if ($fy = trim((string) $request->query('fy', ''))) {
            $q->where('financial_year', $fy);
        }
        if ($status = trim((string) $request->query('status', ''))) {
            $q->where('status', $status);
        }
        if ($docType = trim((string) $request->query('type', ''))) {
            $q->where('document_type', $docType);
        }
        if ($from = trim((string) $request->query('from', ''))) {
            $q->whereDate('issued_at', '>=', $from);
        }
        if ($to = trim((string) $request->query('to', ''))) {
            $q->whereDate('issued_at', '<=', $to);
        }

        $invoices = $q->paginate(20)->withQueryString();
        $fys = SellerInvoice::where('vendor_id', $vendor->id)->distinct()->pluck('financial_year');

        // Summary stats
        $stats = [
            'total_count' => SellerInvoice::where('vendor_id', $vendor->id)->where('document_type', 'invoice')->count(),
            'credit_notes' => SellerInvoice::where('vendor_id', $vendor->id)->where('document_type', 'credit_note')->count(),
            'total_paise' => (int) SellerInvoice::where('vendor_id', $vendor->id)->where('document_type', 'invoice')->sum('grand_total_paise'),
            'tax_paise'   => (int) SellerInvoice::where('vendor_id', $vendor->id)->where('document_type', 'invoice')->sum('tax_paise'),
        ];

        return view('invoices.admin.index', compact('vendor', 'invoices', 'fys', 'stats'));
    }

    /**
     * Seller Admin: Invoice detail page with inline PDF preview, events, credit note action.
     */
    public function show(string $publicId)
    {
        $vendor = $this->currentSeller();
        $invoice = SellerInvoice::where('public_id', $publicId)
            ->where('vendor_id', $vendor->id)
            ->with(['items', 'events', 'creditNotes', 'originalInvoice'])
            ->firstOrFail();

        $signedShareUrl = URL::temporarySignedRoute(
            'invoice.guest_download',
            now()->addDays(7),
            ['publicId' => $invoice->public_id]
        );

        return view('invoices.admin.show', compact('vendor', 'invoice', 'signedShareUrl'));
    }

    /**
     * Seller Admin: Stream/download PDF (authorized by vendor_id).
     */
    public function downloadSeller(Request $request, string $publicId)
    {
        $vendor = $this->currentSeller();
        $invoice = SellerInvoice::where('public_id', $publicId)
            ->where('vendor_id', $vendor->id)
            ->firstOrFail();

        $bytes = SellerInvoiceService::getPdfBytes($invoice);
        SellerInvoiceService::recordEvent($invoice, 'downloaded', 'seller', $vendor->id, [], $request->ip());

        $filename = preg_replace('/[^A-Za-z0-9\-_]/', '_', $invoice->invoice_number) . '.pdf';
        $disposition = $request->boolean('inline') ? 'inline' : 'attachment';

        return response($bytes, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"",
            'Cache-Control'       => 'private, no-store',
        ]);
    }

    /**
     * Seller Admin: Resend invoice email to buyer.
     */
    public function resendEmail(string $publicId)
    {
        $vendor = $this->currentSeller();
        $invoice = SellerInvoice::where('public_id', $publicId)
            ->where('vendor_id', $vendor->id)
            ->firstOrFail();

        $ok = SellerInvoiceService::emailToBuyer($invoice);

        return back()->with($ok ? 'status' : 'error', $ok
            ? "Invoice {$invoice->invoice_number} emailed to {$invoice->buyer_email}."
            : 'Could not send email (buyer email missing or mail error).');
    }

    /**
     * Seller Admin: Issue a Credit Note for full or partial refund.
     */
    public function issueCreditNote(Request $request, string $publicId)
    {
        $vendor = $this->currentSeller();
        $invoice = SellerInvoice::where('public_id', $publicId)
            ->where('vendor_id', $vendor->id)
            ->where('document_type', 'invoice')
            ->firstOrFail();

        $request->validate([
            'refund_amount' => 'nullable|numeric|min:0.01',
            'reason'        => 'required|string|max:255',
        ]);

        $refundPaise = $request->filled('refund_amount')
            ? (int) round(((float) $request->input('refund_amount')) * 100)
            : $invoice->grand_total_paise;

        $cn = SellerInvoiceService::issueCreditNote($invoice, $refundPaise, (string) $request->input('reason'));

        return redirect()->route('admin.invoices.show', $cn->public_id)
            ->with('status', "Credit Note {$cn->invoice_number} issued.");
    }

    /**
     * Seller Admin: Manually generate invoice for an order (idempotent).
     */
    public function generateForOrder(int $orderId)
    {
        $vendor = $this->currentSeller();
        $order = Order::where('id', $orderId)->where('vendor_id', $vendor->id)->firstOrFail();
        $invoice = SellerInvoiceService::issueForOrder($order);

        return redirect()->route('admin.invoices.show', $invoice->public_id)
            ->with('status', "Invoice {$invoice->invoice_number} ready.");
    }

    /**
     * Seller Admin: Bulk ZIP download of selected invoices.
     */
    public function bulkZip(Request $request)
    {
        $vendor = $this->currentSeller();
        $ids = array_filter((array) $request->input('invoice_ids', []));
        if (empty($ids)) {
            return back()->with('error', 'Select at least one invoice to download.');
        }

        $invoices = SellerInvoice::where('vendor_id', $vendor->id)
            ->whereIn('public_id', $ids)
            ->limit(100)
            ->get();

        if ($invoices->isEmpty()) {
            return back()->with('error', 'No matching invoices found.');
        }

        $tmpZip = tempnam(sys_get_temp_dir(), 'kt_inv_') . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            abort(500, 'Could not create ZIP archive.');
        }

        foreach ($invoices as $inv) {
            $bytes = SellerInvoiceService::getPdfBytes($inv);
            $fname = preg_replace('/[^A-Za-z0-9\-_]/', '_', $inv->invoice_number) . '.pdf';
            $zip->addFromString($fname, $bytes);
            SellerInvoiceService::recordEvent($inv, 'downloaded', 'seller', $vendor->id, ['bulk_zip' => true], $request->ip());
        }
        $zip->close();

        return response()->download($tmpZip, 'invoices-' . date('Ymd-His') . '.zip')->deleteFileAfterSend(true);
    }

    /**
     * Seller Admin: Export GST-ready CSV summary.
     */
    public function exportCsv(Request $request)
    {
        $vendor = $this->currentSeller();
        $invoices = SellerInvoice::where('vendor_id', $vendor->id)
            ->orderByDesc('issued_at')
            ->get();

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="gst-invoices-' . date('Ymd') . '.csv"',
        ];

        $callback = function () use ($invoices) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Invoice Number', 'Type', 'Date', 'Order Code', 'Buyer Name', 'Buyer GSTIN', 'Place of Supply', 'Taxable (INR)', 'CGST (INR)', 'SGST (INR)', 'IGST (INR)', 'Grand Total (INR)', 'Status']);
            foreach ($invoices as $inv) {
                fputcsv($out, [
                    $inv->invoice_number,
                    $inv->document_type,
                    $inv->issued_at ? $inv->issued_at->format('Y-m-d') : '',
                    $inv->order_code,
                    $inv->buyer_name,
                    $inv->buyer_gstin ?: '',
                    $inv->place_of_supply ?: '',
                    number_format($inv->subtotal_paise / 100, 2, '.', ''),
                    number_format($inv->cgst_paise / 100, 2, '.', ''),
                    number_format($inv->sgst_paise / 100, 2, '.', ''),
                    number_format($inv->igst_paise / 100, 2, '.', ''),
                    number_format($inv->grand_total_paise / 100, 2, '.', ''),
                    $inv->status,
                ]);
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Seller Admin: Invoice Settings page & save.
     */
    public function settings()
    {
        $vendor = $this->currentSeller();
        $settings = SellerInvoiceService::getSettings($vendor);
        return view('invoices.admin.settings', compact('vendor', 'settings'));
    }

    public function saveSettings(Request $request)
    {
        $vendor = $this->currentSeller();
        $settings = SellerInvoiceService::getSettings($vendor);

        $data = $request->validate([
            'prefix'               => 'required|string|max:10|regex:/^[A-Za-z0-9\-]+$/',
            'gst_registered'       => 'nullable|boolean',
            'gstin'                => 'nullable|string|max:32',
            'pan'                  => 'nullable|string|max:20',
            'state_name'           => 'required|string|max:80',
            'business_name'        => 'required|string|max:190',
            'business_address'     => 'nullable|string|max:1000',
            'business_phone'       => 'nullable|string|max:40',
            'business_email'       => 'nullable|email|max:190',
            'business_website'     => 'nullable|string|max:190',
            'template'             => 'required|in:classic,modern,minimal',
            'accent_color'         => 'required|string|max:20',
            'date_format'          => 'required|string|max:30',
            'show_bank_details'    => 'nullable|boolean',
            'bank_name'            => 'nullable|string|max:120',
            'bank_account_no'      => 'nullable|string|max:60',
            'bank_ifsc'            => 'nullable|string|max:30',
            'upi_id'               => 'nullable|string|max:120',
            'auto_issue_cod'       => 'nullable|boolean',
            'e_invoice_enabled'    => 'nullable|boolean',
            'default_notes'        => 'nullable|string|max:1000',
            'terms_and_conditions' => 'nullable|string|max:2000',
            'footer_note'          => 'nullable|string|max:500',
            'logo_image'           => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'use_storefront_logo'  => 'nullable|boolean',
            'signature_image'      => 'nullable|image|mimes:png,jpg,jpeg|max:1024',
        ]);

        $data['prefix']            = strtoupper($data['prefix']);
        $data['gst_registered']    = $request->boolean('gst_registered');
        $data['show_bank_details'] = $request->boolean('show_bank_details');
        $data['auto_issue_cod']    = $request->boolean('auto_issue_cod');
        $data['e_invoice_enabled'] = $request->boolean('e_invoice_enabled');

        if ($request->boolean('use_storefront_logo')) {
            $data['logo_path'] = $vendor->logo_path ?: null;
        } elseif ($request->hasFile('logo_image')) {
            $upErr = null;
            $logoPath = \App\Services\UploadService::handleImageUpload($request->file('logo_image'), 'invoice_logos', $upErr);
            if ($upErr) {
                return back()->withErrors(['logo_image' => $upErr])->withInput();
            }
            if ($logoPath) {
                $data['logo_path'] = $logoPath;
            }
        }
        unset($data['logo_image'], $data['use_storefront_logo']);

        if ($request->hasFile('signature_image')) {
            $upErr = null;
            $sigPath = \App\Services\UploadService::handleImageUpload($request->file('signature_image'), 'invoice_signatures', $upErr);
            if ($upErr) {
                return back()->withErrors(['signature_image' => $upErr])->withInput();
            }
            if ($sigPath) {
                $data['signature_path'] = $sigPath;
            }
        }
        unset($data['signature_image']);

        $settings->update($data);

        return back()->with('status', 'Invoice settings saved! Note: previously issued invoices remain immutable.');
    }

    /**
     * Seller Admin: Download (or auto-issue & download) the 18% GST invoice directly from Orders tab.
     */
    public function downloadOrderInvoice(Request $request, int $orderId)
    {
        $vendor = $this->currentSeller();
        $order  = Order::where('id', $orderId)->where('vendor_id', $vendor->id)->firstOrFail();
        $invoice = SellerInvoiceService::issueForOrder($order);
        return $this->serveInvoicePdf($invoice, $request, 'seller', $vendor->id);
    }

    /**
     * Seller Admin: Download printable 4x6 inch Shipping Label Sticker PDF for an order.
     */
    public function downloadShippingLabel(Request $request, int $orderId)
    {
        $vendor   = $this->currentSeller();
        $order    = Order::where('id', $orderId)->where('vendor_id', $vendor->id)->firstOrFail();
        $items    = \App\Models\OrderItem::where('order_id', $order->id)->get();
        $settings = SellerInvoiceService::getSettings($vendor);
        $invoice  = SellerInvoice::where('order_id', $order->id)->where('document_type', 'invoice')->first();

        $logoPath    = $settings->logo_path ?: $vendor->logo_path;
        $logoDataUri = $logoPath ? SellerInvoiceService::imageToDataUri($logoPath) : null;

        $viewData = [
            'order'         => $order,
            'items'         => $items,
            'sellerName'    => $settings->business_name ?: $vendor->name,
            'sellerAddress' => $settings->business_address ?: ($vendor->address ?: $vendor->location ?: ''),
            'sellerPhone'   => $settings->business_phone ?: ($vendor->phone ?: $vendor->whatsapp ?: ''),
            'sellerGstin'   => $settings->gstin ?: ($vendor->gst_number ?: ''),
            'invoiceNumber' => $invoice ? $invoice->invoice_number : '',
            'logoDataUri'   => $logoDataUri,
        ];

        $safeCode = preg_replace('/[^A-Za-z0-9\-_]/', '', (string) $order->order_code) ?: ('ORDER-' . $order->id);
        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('invoices.shipping-label', $viewData)
                ->setPaper([0, 0, 288, 432], 'portrait'); // 4x6 inch thermal shipping sticker
            return $pdf->download('Shipping-Label-' . $safeCode . '.pdf');
        }

        return response()->view('invoices.shipping-label', $viewData);
    }

    /**
     * Buyer Download (Authenticated buyer — strictly owns the order/invoice).
     */
    public function downloadBuyer(Request $request, string $publicId)
    {
        $buyer = Auth::guard('buyer')->user();
        if (!$buyer) {
            abort(403, 'Buyer login required.');
        }

        $invoice = SellerInvoice::where('public_id', $publicId)->firstOrFail();

        $buyerEmail = strtolower(trim((string) ($buyer->email ?? '')));
        $invEmail   = strtolower(trim((string) ($invoice->buyer_email ?? '')));

        if ($buyerEmail === '' || $buyerEmail !== $invEmail) {
            abort(403, 'You are not authorized to download this invoice.');
        }

        $bytes = SellerInvoiceService::getPdfBytes($invoice);
        SellerInvoiceService::recordEvent($invoice, 'downloaded', 'buyer', $buyer->id, [], $request->ip());

        $filename = preg_replace('/[^A-Za-z0-9\-_]/', '_', $invoice->invoice_number) . '.pdf';

        return response($bytes, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control'       => 'private, no-store',
        ]);
    }

    /**
     * Guest Buyer Download via signed, expiring URL (signature verified by middleware).
     */
    public function downloadGuestSigned(Request $request, string $publicId)
    {
        if (!$request->hasValidSignature()) {
            abort(403, 'This invoice download link has expired or is invalid.');
        }

        $invoice = SellerInvoice::where('public_id', $publicId)->firstOrFail();
        $bytes = SellerInvoiceService::getPdfBytes($invoice);
        SellerInvoiceService::recordEvent($invoice, 'downloaded', 'guest_signed', null, [], $request->ip());

        $filename = preg_replace('/[^A-Za-z0-9\-_]/', '_', $invoice->invoice_number) . '.pdf';

        return response($bytes, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control'       => 'private, no-store',
        ]);
    }

    /**
     * Public Invoice Verification Page (minimal non-sensitive details only).
     */
    public function verifyPublic(Request $request, string $publicId)
    {
        $invoice = SellerInvoice::where('public_id', $publicId)->firstOrFail();
        SellerInvoiceService::recordEvent($invoice, 'verified', 'public', null, [], $request->ip());

        $snap = $invoice->snapshot_data;

        return view('invoices.verify', [
            'invoiceNumber' => $invoice->invoice_number,
            'documentType'  => ucfirst(str_replace('_', ' ', $invoice->document_type)),
            'issuedAt'      => $invoice->issued_at ? $invoice->issued_at->format('d M Y') : '',
            'sellerName'    => $snap['seller']['business_name'] ?? 'Verified Seller',
            'grandTotal'    => SellerInvoiceService::formatPaise((int) $invoice->grand_total_paise),
            'status'        => strtoupper((string) $invoice->status),
            'checksumShort' => substr((string) $invoice->pdf_checksum, 0, 16),
        ]);
    }
}
