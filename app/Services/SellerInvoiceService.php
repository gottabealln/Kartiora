<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SellerInvoice;
use App\Models\SellerInvoiceEvent;
use App\Models\SellerInvoiceItem;
use App\Models\SellerInvoiceSetting;
use App\Models\Vendor;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SellerInvoiceService
{
    public const TEMPLATES = ['classic', 'modern', 'minimal'];

    /**
     * Compute Indian financial year string (April to March), e.g. "26-27" (short, keeps number <= 16 chars).
     */
    public static function financialYear(?Carbon $date = null): string
    {
        $d = $date ?? now();
        $y = (int) $d->format('Y');
        $m = (int) $d->format('n');
        $startYear = $m >= 4 ? $y : $y - 1;
        $endYear   = $startYear + 1;

        return sprintf('%02d-%02d', $startYear % 100, $endYear % 100);
    }

    /**
     * Get or initialize a seller's invoice settings from their Vendor profile.
     */
    public static function getSettings(Vendor $vendor): SellerInvoiceSetting
    {
        $setting = SellerInvoiceSetting::where('vendor_id', $vendor->id)->first();
        if ($setting) {
            return $setting;
        }

        $prefix = strtoupper(preg_replace('/[^A-Z0-9]/i', '', substr((string) ($vendor->logo_initials ?: $vendor->subdomain ?: 'INV'), 0, 3))) ?: 'INV';

        return SellerInvoiceSetting::create([
            'vendor_id'            => $vendor->id,
            'prefix'               => $prefix,
            'gst_registered'       => true,
            'gstin'                => $vendor->gst_number ?: null,
            'state_code'           => '32',
            'state_name'           => 'Kerala',
            'business_name'        => $vendor->name,
            'business_address'     => $vendor->registered_address ?: ($vendor->address ?: $vendor->location),
            'business_phone'       => $vendor->phone,
            'business_email'       => $vendor->contact_email ?: $vendor->owner_email,
            'business_website'     => $vendor->subdomain ? ($vendor->subdomain . '.com') : null,
            'logo_path'            => $vendor->logo_path,
            'upi_id'               => $vendor->upi_id ?? null,
            'template'             => 'modern',
            'accent_color'         => $vendor->theme_color ?: '#003B95',
            'currency'             => 'INR',
            'date_format'          => 'd M Y',
            'auto_issue_cod'       => true,
            'terms_and_conditions' => 'Goods once sold will be subject to our store return & refund policy. All disputes are subject to local jurisdiction.',
            'footer_note'          => 'Thank you for shopping with ' . $vendor->name . '!',
        ]);
    }

    /**
     * Atomically allocate the next sequential invoice number for (vendor_id, financial_year, document_type).
     * Must be called inside a DB transaction.
     */
    public static function nextSequenceNumber(int $vendorId, string $fy, string $docType, string $prefix): array
    {
        $row = DB::table('invoice_sequences')
            ->where('vendor_id', $vendorId)
            ->where('financial_year', $fy)
            ->where('document_type', $docType)
            ->lockForUpdate()
            ->first();

        if (!$row) {
            DB::table('invoice_sequences')->insert([
                'vendor_id'      => $vendorId,
                'financial_year' => $fy,
                'document_type'  => $docType,
                'last_number'    => 1,
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);
            $seq = 1;
        } else {
            $seq = ((int) $row->last_number) + 1;
            DB::table('invoice_sequences')
                ->where('id', $row->id)
                ->update(['last_number' => $seq, 'updated_at' => now()]);
        }

        $cleanPrefix = strtoupper(preg_replace('/[^A-Z0-9\-]/', '', $prefix)) ?: 'INV';
        if ($docType === 'credit_note') {
            $cleanPrefix = 'CN';
        } elseif ($docType === 'debit_note') {
            $cleanPrefix = 'DN';
        }

        $formatted = sprintf('%s/%s/%06d', $cleanPrefix, $fy, $seq);

        return [
            'sequence_number' => $seq,
            'series_prefix'   => $cleanPrefix,
            'invoice_number'  => $formatted,
        ];
    }

    /**
     * Alias for issueForOrder().
     */
    public static function generateForOrder(Order $order, ?Carbon $issuedAt = null): SellerInvoice
    {
        return self::issueForOrder($order, $issuedAt);
    }

    /**
     * Idempotently issue an immutable invoice for an Order (and seller).
     * Retrying or replaying a webhook always returns the existing invoice.
     */
    public static function issueForOrder(Order $order, ?Carbon $issuedAt = null): SellerInvoice
    {
        $existing = SellerInvoice::where('order_id', $order->id)
            ->where('vendor_id', $order->vendor_id)
            ->where('document_type', 'invoice')
            ->first();

        if ($existing) {
            if (!$existing->pdf_path || !is_file(storage_path('app/' . $existing->pdf_path))) {
                self::renderAndStorePdf($existing);
            }
            return $existing;
        }

        $vendor = Vendor::findOrFail($order->vendor_id);
        $settings = self::getSettings($vendor);
        $issueDate = $issuedAt ?? now();
        $fy = self::financialYear($issueDate);

        $orderItems = OrderItem::where('order_id', $order->id)->get();

        // Determine intra-state (CGST+SGST) vs inter-state (IGST)
        $sellerState = strtolower(trim((string) ($settings->state_name ?: 'Kerala')));
        $buyerAddr   = (string) ($order->shipping_address ?? $order->buyer_address ?? '');
        $placeOfSupply = self::detectStateFromAddress($buyerAddr, $settings->state_name ?: 'Kerala');
        $isIntraState = strtolower($placeOfSupply) === $sellerState;
        // 18% GST applies to every goods sold on Kartiora invoices
        $isGst = true;

        // Compute exact integer paise totals matching $order->total_amount
        $orderTotalPaise    = (int) round(((float) ($order->total_amount ?? 0)) * 100);
        $discountPaise      = (int) round(((float) ($order->discount_amount ?? $order->loyalty_discount ?? 0)) * 100);
        $shippingPaise      = (int) round(((float) ($order->shipping_fee ?? $order->delivery_fee ?? 0)) * 100);

        $itemsData = [];
        $subtotalPaise = 0;
        $totalTaxPaise = 0;
        $totalCgstPaise = 0;
        $totalSgstPaise = 0;
        $totalIgstPaise = 0;

        $serial = 1;
        foreach ($orderItems as $oi) {
            $qty = max(1, (int) ($oi->quantity ?? 1));
            $unitPaise = (int) round(((float) ($oi->unit_price ?? $oi->price ?? 0)) * 100);
            $lineGross = $unitPaise * $qty;
            $taxRateBps = 1800; // 18% GST on every goods sold (tax-inclusive extraction)

            if ($taxRateBps > 0) {
                $taxablePaise = (int) round($lineGross * 10000 / (10000 + $taxRateBps));
                $lineTaxPaise = $lineGross - $taxablePaise;
                if ($isIntraState) {
                    $cgst = (int) floor($lineTaxPaise / 2);
                    $sgst = $lineTaxPaise - $cgst;
                    $igst = 0;
                } else {
                    $cgst = 0;
                    $sgst = 0;
                    $igst = $lineTaxPaise;
                }
            } else {
                $taxablePaise = $lineGross;
                $lineTaxPaise = 0;
                $cgst = $sgst = $igst = 0;
            }

            $subtotalPaise  += $taxablePaise;
            $totalTaxPaise  += $lineTaxPaise;
            $totalCgstPaise += $cgst;
            $totalSgstPaise += $sgst;
            $totalIgstPaise += $igst;

            $itemsData[] = [
                'product_id'          => $oi->product_id ?? null,
                'serial_no'           => $serial++,
                'name'                => (string) ($oi->product_name ?? $oi->name ?? 'Item'),
                'variant_sku'         => (string) ($oi->variant ?? $oi->sku ?? ''),
                'hsn_code'            => (string) ($oi->hsn_code ?? ($isGst ? '9999' : '')),
                'quantity'            => $qty,
                'unit_price_paise'    => $unitPaise,
                'discount_paise'      => 0,
                'taxable_value_paise' => $taxablePaise,
                'tax_rate_bps'        => $taxRateBps,
                'cgst_paise'          => $cgst,
                'sgst_paise'          => $sgst,
                'igst_paise'          => $igst,
                'line_total_paise'    => $lineGross,
            ];
        }

        // If order had no order_items rows (e.g. quick test order), create a single summary line with 18% GST
        if (empty($itemsData) && $orderTotalPaise > 0) {
            $taxRateBps   = 1800;
            $taxablePaise = (int) round($orderTotalPaise * 10000 / (10000 + $taxRateBps));
            $lineTaxPaise = $orderTotalPaise - $taxablePaise;
            $cgst = $isIntraState ? (int) floor($lineTaxPaise / 2) : 0;
            $sgst = $isIntraState ? ($lineTaxPaise - $cgst) : 0;
            $igst = $isIntraState ? 0 : $lineTaxPaise;

            $subtotalPaise  = $taxablePaise;
            $totalTaxPaise  = $lineTaxPaise;
            $totalCgstPaise = $cgst;
            $totalSgstPaise = $sgst;
            $totalIgstPaise = $igst;

            $itemsData[] = [
                'product_id'          => null,
                'serial_no'           => 1,
                'name'                => 'Order ' . ($order->order_code ?? ('#' . $order->id)),
                'variant_sku'         => '',
                'hsn_code'            => '9999',
                'quantity'            => 1,
                'unit_price_paise'    => $orderTotalPaise,
                'discount_paise'      => 0,
                'taxable_value_paise' => $taxablePaise,
                'tax_rate_bps'        => $taxRateBps,
                'cgst_paise'          => $cgst,
                'sgst_paise'          => $sgst,
                'igst_paise'          => $igst,
                'line_total_paise'    => $orderTotalPaise,
            ];
        }

        $computedTotal = $subtotalPaise + $totalTaxPaise + $shippingPaise - $discountPaise;
        $roundOffPaise = $orderTotalPaise - $computedTotal;
        $grandTotalPaise = $orderTotalPaise;

        $paymentStatus = strtolower((string) ($order->payment_status ?? 'paid'));
        $isPaid = in_array($paymentStatus, ['paid', 'completed', 'verified', 'captured'], true);
        $amountPaidPaise = $isPaid ? $grandTotalPaise : 0;
        $balanceDuePaise = $grandTotalPaise - $amountPaidPaise;

        // Build immutable branding & document snapshot
        $snapshot = [
            'document_title' => $isGst ? 'TAX INVOICE' : 'INVOICE',
            'seller' => [
                'vendor_id'        => $vendor->id,
                'business_name'    => $settings->business_name ?: $vendor->name,
                'address'          => $settings->business_address ?: ($vendor->address ?: $vendor->location),
                'phone'            => $settings->business_phone ?: $vendor->phone,
                'email'            => $settings->business_email ?: ($vendor->contact_email ?: $vendor->owner_email),
                'website'          => $settings->business_website ?: ($vendor->subdomain ? $vendor->subdomain . '.com' : ''),
                'gst_registered'   => $isGst,
                'gstin'            => $settings->gstin,
                'pan'              => $settings->pan,
                'state_code'       => $settings->state_code,
                'state_name'       => $settings->state_name,
                'logo_data_uri'    => self::imageToDataUri($settings->logo_path ?: $vendor->logo_path),
                'signature_uri'    => self::imageToDataUri($settings->signature_path),
                'accent_color'     => $settings->accent_color ?: '#003B95',
                'show_bank'        => (bool) $settings->show_bank_details,
                'bank_name'        => $settings->bank_name,
                'bank_account_no'  => $settings->bank_account_no,
                'bank_ifsc'        => $settings->bank_ifsc,
                'upi_id'           => $settings->upi_id,
                'terms'            => $settings->terms_and_conditions,
                'notes'            => $settings->default_notes,
                'footer_note'      => $settings->footer_note,
                'date_format'      => $settings->date_format ?: 'd M Y',
            ],
            'buyer' => [
                'name'            => (string) ($order->buyer_name ?? 'Customer'),
                'email'           => (string) ($order->buyer_email ?? ''),
                'phone'           => (string) ($order->buyer_phone ?? ''),
                'billing_address' => $buyerAddr,
                'shipping_address'=> $buyerAddr,
                'gstin'           => (string) ($order->buyer_gstin ?? ''),
                'place_of_supply' => $placeOfSupply,
            ],
            'order' => [
                'id'                => $order->id,
                'order_code'        => (string) ($order->order_code ?? ('ORD-' . $order->id)),
                'order_date'        => $order->created_at ? Carbon::parse($order->created_at)->toIso8601String() : now()->toIso8601String(),
                'payment_method'    => (string) ($order->payment_method ?? 'Online'),
                'payment_reference' => (string) ($order->payment_reference ?? $order->upi_utr ?? $order->razorpay_payment_id ?? ''),
            ],
            'items' => $itemsData,
            'totals' => [
                'subtotal_paise'    => $subtotalPaise,
                'discount_paise'    => $discountPaise,
                'shipping_paise'    => $shippingPaise,
                'tax_paise'         => $totalTaxPaise,
                'cgst_paise'        => $totalCgstPaise,
                'sgst_paise'        => $totalSgstPaise,
                'igst_paise'        => $totalIgstPaise,
                'round_off_paise'   => $roundOffPaise,
                'grand_total_paise' => $grandTotalPaise,
                'amount_paid_paise' => $amountPaidPaise,
                'balance_due_paise' => $balanceDuePaise,
                'amount_in_words'   => self::amountInWords($grandTotalPaise),
            ],
        ];

        $invoice = DB::transaction(function () use (
            $order, $vendor, $settings, $issueDate, $fy, $itemsData, $snapshot,
            $subtotalPaise, $discountPaise, $shippingPaise, $totalTaxPaise,
            $totalCgstPaise, $totalSgstPaise, $totalIgstPaise, $roundOffPaise,
            $grandTotalPaise, $amountPaidPaise, $balanceDuePaise, $isPaid, $placeOfSupply
        ) {
            // Re-check inside transaction for strict idempotency
            $dup = SellerInvoice::where('order_id', $order->id)
                ->where('vendor_id', $vendor->id)
                ->where('document_type', 'invoice')
                ->lockForUpdate()
                ->first();
            if ($dup) {
                return $dup;
            }

            $seq = self::nextSequenceNumber($vendor->id, $fy, 'invoice', $settings->prefix ?: 'INV');

            $inv = SellerInvoice::create([
                'public_id'         => Str::ulid()->toBase32(),
                'issuer_type'       => 'seller',
                'vendor_id'         => $vendor->id,
                'order_id'          => $order->id,
                'order_code'        => (string) ($order->order_code ?? ('ORD-' . $order->id)),
                'document_type'     => 'invoice',
                'invoice_number'    => $seq['invoice_number'],
                'financial_year'    => $fy,
                'sequence_number'   => $seq['sequence_number'],
                'series_prefix'     => $seq['series_prefix'],
                'status'            => $isPaid ? 'paid' : 'unpaid',
                'issued_at'         => $issueDate,
                'currency'          => $settings->currency ?: 'INR',
                'subtotal_paise'    => $subtotalPaise,
                'discount_paise'    => $discountPaise,
                'shipping_paise'    => $shippingPaise,
                'tax_paise'         => $totalTaxPaise,
                'cgst_paise'        => $totalCgstPaise,
                'sgst_paise'        => $totalSgstPaise,
                'igst_paise'        => $totalIgstPaise,
                'round_off_paise'   => $roundOffPaise,
                'grand_total_paise' => $grandTotalPaise,
                'amount_paid_paise' => $amountPaidPaise,
                'balance_due_paise' => $balanceDuePaise,
                'buyer_name'        => $snapshot['buyer']['name'],
                'buyer_email'       => $snapshot['buyer']['email'],
                'buyer_phone'       => $snapshot['buyer']['phone'],
                'buyer_gstin'       => $snapshot['buyer']['gstin'] ?: null,
                'place_of_supply'   => $placeOfSupply,
                'payment_method'    => $snapshot['order']['payment_method'],
                'payment_reference' => $snapshot['order']['payment_reference'] ?: null,
                'snapshot'          => json_encode($snapshot, JSON_UNESCAPED_UNICODE),
                'irn_data'          => $settings->e_invoice_enabled ? ['status' => 'pending_irn', 'irn' => null, 'ack_no' => null, 'ack_date' => null] : null,
                'template'          => in_array($settings->template, self::TEMPLATES, true) ? $settings->template : 'modern',
            ]);

            foreach ($itemsData as $itemRow) {
                SellerInvoiceItem::create(array_merge(['invoice_id' => $inv->id], $itemRow));
            }

            self::recordEvent($inv, 'generated', 'system', null, ['invoice_number' => $inv->invoice_number]);

            return $inv;
        });

        self::renderAndStorePdf($invoice);

        return $invoice->fresh();
    }

    /**
     * Issue a sequential Credit Note linked to an existing immutable invoice (full or partial refund/cancellation).
     */
    public static function issueCreditNote(SellerInvoice $original, ?int $refundPaise = null, string $reason = 'Order Refund'): SellerInvoice
    {
        $amountPaise = $refundPaise !== null ? min($refundPaise, $original->grand_total_paise) : $original->grand_total_paise;
        $fy = self::financialYear();
        $snap = $original->snapshot_data;
        $snap['document_title'] = 'CREDIT NOTE';
        $snap['credit_note_reason'] = $reason;
        $snap['original_invoice_number'] = $original->invoice_number;
        $snap['totals']['grand_total_paise'] = $amountPaise;
        $snap['totals']['amount_in_words'] = self::amountInWords($amountPaise);

        $creditNote = DB::transaction(function () use ($original, $fy, $amountPaise, $snap, $reason) {
            $seq = self::nextSequenceNumber($original->vendor_id, $fy, 'credit_note', 'CN');

            $cn = SellerInvoice::create([
                'public_id'           => Str::ulid()->toBase32(),
                'issuer_type'         => $original->issuer_type,
                'vendor_id'           => $original->vendor_id,
                'order_id'            => $original->order_id,
                'order_code'          => $original->order_code,
                'document_type'       => 'credit_note',
                'invoice_number'      => $seq['invoice_number'],
                'financial_year'      => $fy,
                'sequence_number'     => $seq['sequence_number'],
                'series_prefix'       => $seq['series_prefix'],
                'original_invoice_id' => $original->id,
                'status'              => 'refunded',
                'issued_at'           => now(),
                'currency'            => $original->currency,
                'subtotal_paise'      => $amountPaise,
                'grand_total_paise'   => $amountPaise,
                'amount_paid_paise'   => $amountPaise,
                'balance_due_paise'   => 0,
                'buyer_name'          => $original->buyer_name,
                'buyer_email'         => $original->buyer_email,
                'buyer_phone'         => $original->buyer_phone,
                'buyer_gstin'         => $original->buyer_gstin,
                'place_of_supply'     => $original->place_of_supply,
                'payment_method'      => $original->payment_method,
                'snapshot'            => json_encode($snap, JSON_UNESCAPED_UNICODE),
                'template'            => $original->template,
            ]);

            if ($amountPaise >= $original->grand_total_paise) {
                $original->status = 'refunded';
                $original->save();
            }

            self::recordEvent($original, 'credit_note_issued', 'seller', $original->vendor_id, [
                'credit_note_number' => $cn->invoice_number,
                'refund_paise'       => $amountPaise,
                'reason'             => $reason,
            ]);
            self::recordEvent($cn, 'generated', 'seller', $original->vendor_id, [
                'original_invoice_number' => $original->invoice_number,
            ]);

            return $cn;
        });

        self::renderAndStorePdf($creditNote);

        return $creditNote->fresh();
    }

    /**
     * Render PDF from the immutable snapshot and store on the private local disk with SHA-256 checksum.
     */
    public static function renderAndStorePdf(SellerInvoice $invoice): string
    {
        $template = in_array($invoice->template, self::TEMPLATES, true) ? $invoice->template : 'modern';
        $viewName = 'invoices.templates.' . $template;
        if (!view()->exists($viewName)) {
            $viewName = 'invoices.templates.modern';
        }

        $verifyUrl = url('/invoice/verify/' . $invoice->public_id);

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView($viewName, [
                'invoice'   => $invoice,
                'snap'      => $invoice->snapshot_data,
                'verifyUrl' => $verifyUrl,
            ])->setPaper('a4', 'portrait');
            $bytes = $pdf->output();
        } else {
            $bytes = self::buildNativePdfBytes($invoice, $verifyUrl);
        }

        $checksum = hash('sha256', $bytes);
        $relPath = sprintf('private/invoices/%d/%s/%s.pdf', $invoice->vendor_id, $invoice->financial_year, $invoice->public_id);
        $absPath = storage_path('app/' . $relPath);
        if (!is_dir(dirname($absPath))) {
            @mkdir(dirname($absPath), 0775, true);
        }
        file_put_contents($absPath, $bytes);

        $invoice->pdf_path = $relPath;
        $invoice->pdf_checksum = $checksum;
        $invoice->save();

        return $relPath;
    }

    /**
     * Serve raw PDF bytes (from stored private file, or regenerate identically from snapshot if missing).
     */
    public static function getPdfBytes(SellerInvoice $invoice): string
    {
        if ($invoice->pdf_path && is_file(storage_path('app/' . $invoice->pdf_path))) {
            return (string) file_get_contents(storage_path('app/' . $invoice->pdf_path));
        }
        self::renderAndStorePdf($invoice);
        return (string) file_get_contents(storage_path('app/' . $invoice->pdf_path));
    }

    /**
     * Email the invoice PDF to the buyer (uses configured mailer; log driver in local/staging).
     */
    public static function emailToBuyer(SellerInvoice $invoice): bool
    {
        $email = trim((string) $invoice->buyer_email);
        if ($email === '') {
            return false;
        }

        try {
            $pdfBytes = self::getPdfBytes($invoice);
            $sellerName = $invoice->snapshot_data['seller']['business_name'] ?? 'Seller';
            $filename = preg_replace('/[^A-Za-z0-9\-_]/', '_', $invoice->invoice_number) . '.pdf';

            Mail::raw(
                "Hello {$invoice->buyer_name},\n\nThank you for your order ({$invoice->order_code}) with {$sellerName}.\nPlease find your invoice {$invoice->invoice_number} attached.\n\nTotal: INR " . number_format($invoice->grand_total_paise / 100, 2) . "\nVerify online: " . url('/invoice/verify/' . $invoice->public_id),
                function ($msg) use ($email, $invoice, $sellerName, $pdfBytes, $filename) {
                    $msg->to($email, $invoice->buyer_name ?: 'Customer')
                        ->subject("Invoice {$invoice->invoice_number} from {$sellerName}")
                        ->attachData($pdfBytes, $filename, ['mime' => 'application/pdf']);
                }
            );

            self::recordEvent($invoice, 'emailed', 'system', null, ['to' => $email]);
            return true;
        } catch (\Throwable $e) {
            Log::warning('Failed to email invoice PDF', ['invoice_id' => $invoice->id, 'error' => $e->getMessage()]);
            return false;
        }
    }

    public static function recordEvent(SellerInvoice $invoice, string $type, ?string $actorType = null, ?int $actorId = null, array $meta = [], ?string $ip = null): void
    {
        SellerInvoiceEvent::create([
            'invoice_id' => $invoice->id,
            'event_type' => $type,
            'actor_type' => $actorType,
            'actor_id'   => $actorId,
            'meta'       => $meta ?: null,
            'ip_address' => $ip,
            'created_at' => now(),
        ]);
    }

    /**
     * Convert a local public/storage image path to a base64 data URI for self-contained PDF embedding.
     */
    public static function imageToDataUri(?string $path): ?string
    {
        if (!$path) return null;
        $clean = ltrim(str_replace('\\', '/', $path), '/');
        $candidates = [
            public_path($clean),
            public_path('storage/' . $clean),
            storage_path('app/public/' . $clean),
            storage_path('app/' . $clean),
        ];

        foreach ($candidates as $full) {
            if (is_file($full) && is_readable($full) && filesize($full) <= 2 * 1024 * 1024) {
                $ext = strtolower(pathinfo($full, PATHINFO_EXTENSION));
                $mime = match ($ext) {
                    'png'  => 'image/png',
                    'jpg', 'jpeg' => 'image/jpeg',
                    'webp' => 'image/webp',
                    'gif'  => 'image/gif',
                    default => null, // Reject SVG/scripts for PDF safety
                };
                if (!$mime) continue;
                return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($full));
            }
        }
        return null;
    }

    /**
     * Format integer paise to Indian currency string (e.g. ₹1,899.00).
     */
    public static function formatPaise(int $paise): string
    {
        $neg = $paise < 0 ? '-' : '';
        return $neg . '₹' . number_format(abs($paise) / 100, 2);
    }

    /**
     * Convert integer paise into Indian numbering words (Lakh / Crore).
     */
    public static function amountInWords(int $paise): string
    {
        $rupees = intdiv(abs($paise), 100);
        $remPaise = abs($paise) % 100;

        if ($rupees === 0 && $remPaise === 0) {
            return 'Rupees Zero Only';
        }

        $words = 'Rupees ' . self::indianNumberToWords($rupees);
        if ($remPaise > 0) {
            $words .= ' and ' . self::indianNumberToWords($remPaise) . ' Paise';
        }
        return trim($words) . ' Only';
    }

    private static function indianNumberToWords(int $n): string
    {
        if ($n === 0) return 'Zero';
        $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
            'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        $parts = [];
        if ($n >= 10000000) {
            $parts[] = self::indianNumberToWords(intdiv($n, 10000000)) . ' Crore';
            $n %= 10000000;
        }
        if ($n >= 100000) {
            $parts[] = self::indianNumberToWords(intdiv($n, 100000)) . ' Lakh';
            $n %= 100000;
        }
        if ($n >= 1000) {
            $parts[] = self::indianNumberToWords(intdiv($n, 1000)) . ' Thousand';
            $n %= 1000;
        }
        if ($n >= 100) {
            $parts[] = $ones[intdiv($n, 100)] . ' Hundred';
            $n %= 100;
        }
        if ($n >= 20) {
            $t = $tens[intdiv($n, 10)];
            $o = $ones[$n % 10];
            $parts[] = trim($t . ($o ? ' ' . $o : ''));
        } elseif ($n > 0) {
            $parts[] = $ones[$n];
        }

        return implode(' ', $parts);
    }

    private static function detectStateFromAddress(string $address, string $fallback): string
    {
        $states = [
            'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chhattisgarh', 'Goa', 'Gujarat',
            'Haryana', 'Himachal Pradesh', 'Jharkhand', 'Karnataka', 'Kerala', 'Madhya Pradesh',
            'Maharashtra', 'Manipur', 'Meghalaya', 'Mizoram', 'Nagaland', 'Odisha', 'Punjab',
            'Rajasthan', 'Sikkim', 'Tamil Nadu', 'Telangana', 'Tripura', 'Uttar Pradesh',
            'Uttarakhand', 'West Bengal', 'Delhi', 'Puducherry', 'Chandigarh',
        ];
        foreach ($states as $st) {
            if (stripos($address, $st) !== false) {
                return $st;
            }
        }
        return $fallback;
    }

    /**
     * Pure-PHP valid PDF 1.4 generator fallback (used when Dompdf is not installed).
     * Produces a valid, readable A4 PDF from the immutable invoice snapshot.
     */
    private static function buildNativePdfBytes(SellerInvoice $invoice, string $verifyUrl): string
    {
        $snap   = $invoice->snapshot_data;
        $seller = $snap['seller'] ?? [];
        $buyer  = $snap['buyer'] ?? [];
        $items  = $snap['items'] ?? [];
        $totals = $snap['totals'] ?? [];

        $lines = [
            ($snap['document_title'] ?? 'INVOICE') . ' - ' . $invoice->invoice_number . ' [' . strtoupper((string) $invoice->status) . ']',
            'Issued By: ' . ($seller['business_name'] ?? 'Seller') . (!empty($seller['gstin']) ? ' | GSTIN: ' . $seller['gstin'] : ''),
            'Address: ' . preg_replace('/\s+/', ' ', (string) ($seller['address'] ?? '')),
            'Date: ' . ($invoice->issued_at ? $invoice->issued_at->format('d M Y') : date('d M Y')) . ' | Order: ' . ($invoice->order_code ?? ''),
            'Billed To: ' . ($buyer['name'] ?? 'Customer') . ' (' . ($buyer['email'] ?? '') . ')',
            'Place of Supply: ' . ($buyer['place_of_supply'] ?? ''),
            str_repeat('-', 78),
            'ITEMS:',
        ];

        foreach (array_slice($items, 0, 28) as $it) {
            $lines[] = sprintf(
                '%d. %s x%d  -  INR %s',
                (int) ($it['serial_no'] ?? 1),
                substr((string) ($it['name'] ?? 'Item'), 0, 44),
                (int) ($it['quantity'] ?? 1),
                number_format(((int) ($it['line_total_paise'] ?? 0)) / 100, 2)
            );
        }
        if (count($items) > 28) {
            $lines[] = '... and ' . (count($items) - 28) . ' more item(s).';
        }

        $lines[] = str_repeat('-', 78);
        $lines[] = 'Subtotal: INR ' . number_format(((int) ($totals['subtotal_paise'] ?? 0)) / 100, 2);
        if (((int) ($totals['tax_paise'] ?? 0)) > 0) {
            $lines[] = 'Tax (GST): INR ' . number_format(((int) $totals['tax_paise']) / 100, 2);
        }
        $lines[] = 'GRAND TOTAL: INR ' . number_format(((int) ($totals['grand_total_paise'] ?? 0)) / 100, 2);
        $lines[] = 'In Words: ' . ($totals['amount_in_words'] ?? '');
        $lines[] = 'Verify Online: ' . $verifyUrl;
        $lines[] = 'This is a computer-generated invoice.';

        $stream = "BT\n/F1 10 Tf\n40 800 Td\n14 TL\n";
        foreach ($lines as $idx => $ln) {
            $safe = preg_replace('/[^\x20-\x7E]/', '?', $ln);
            $safe = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $safe);
            $stream .= ($idx === 0 ? "({$safe}) Tj\n" : "T* ({$safe}) Tj\n");
        }
        $stream .= "ET\n";

        $objs = [
            "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
            "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
            "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n",
            "4 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n{$stream}endstream\nendobj\n",
            "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objs as $o) {
            $offsets[] = strlen($pdf);
            $pdf .= $o;
        }
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objs); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF\n";

        return $pdf;
    }
}
