<?php

namespace App\Http\Controllers;

use App\Models\AccountingAccount;
use App\Models\AccountingAdjustment;
use App\Models\AccountingAuditLog;
use App\Models\AccountingClientPayment;
use App\Models\AccountingExpense;
use App\Models\AccountingInvoice;
use App\Models\AccountingJournalEntry;
use App\Models\AccountingJournalLine;
use App\Models\AccountingPayoutBatch;
use App\Models\AccountingPayoutItem;
use App\Models\AccountingPeriod;
use App\Models\AccountingReconciliation;
use App\Models\AccountingSetting;
use App\Models\AccountingTaxProfile;
use App\Models\AccountingUser;
use App\Models\Reseller;
use App\Models\Tier;
use App\Models\Vendor;
use App\Services\AccountingLedgerService;
use App\Services\AccountingWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class AccountingController extends Controller
{
    private function actor(Request $r): array
    {
        return [
            'type' => (string) $r->attributes->get('acc_actor_type', 'system'),
            'id'   => $r->attributes->get('acc_actor_id'),
            'name' => (string) $r->attributes->get('acc_actor_name', 'System'),
            'role' => (string) $r->attributes->get('acc_actor_role', 'auditor'),
        ];
    }

    // =========================================================================
    // 1. ACCOUNTING STAFF AUTH (/accounting/login)
    // =========================================================================

    public function showLogin()
    {
        if (Auth::guard('accounting')->check() || session('superadmin_auth')) {
            return redirect('/accounting/dashboard');
        }
        return view('accounting.login', ['error' => session('acc_error')]);
    }

    public function login(Request $request)
    {
        $email = strtolower(trim((string) $request->input('email', '')));
        $pass  = (string) $request->input('password', '');

        $user = AccountingUser::whereRaw('LOWER(email) = ?', [$email])->first();
        if (!$user || !Hash::check($pass, $user->password_hash)) {
            return back()->with('acc_error', 'Invalid accounting credentials.');
        }
        if ($user->status !== 'active') {
            return back()->with('acc_error', 'Your accounting account is suspended.');
        }

        $request->session()->regenerate();
        Auth::guard('accounting')->login($user);
        $user->last_login_at = now();
        $user->save();

        AccountingLedgerService::logAudit('accounting_user', $user->id, $user->role, 'login', 'accounting_user', $user->id, null, null, $request->ip());
        return redirect('/accounting/dashboard');
    }

    public function logout(Request $request)
    {
        Auth::guard('accounting')->logout();
        return redirect('/accounting/login');
    }

    // =========================================================================
    // 2. ACCOUNTING DASHBOARD (/accounting/dashboard)
    // =========================================================================

    public function dashboard(Request $request)
    {
        AccountingLedgerService::ensureDefaults();
        $from = (string) $request->query('from', now()->startOfYear()->toDateString());
        $to   = (string) $request->query('to', now()->toDateString());

        $totalRevenuePaise = (int) AccountingInvoice::where('doc_type', 'invoice')
            ->where('status', '!=', 'void')
            ->whereBetween('issue_date', [$from, $to])
            ->sum('total_paise');

        $cashReceivedPaise = (int) AccountingClientPayment::whereBetween('payment_date', [$from, $to])->sum('amount_paise');

        $receivablesPaise = (int) AccountingInvoice::where('doc_type', 'invoice')
            ->whereIn('status', ['sent', 'partial', 'overdue'])
            ->selectRaw('COALESCE(SUM(total_paise - paid_paise), 0) as bal')
            ->value('bal');

        $commAccruedPaise = (int) DB::table('commission_ledger')
            ->where('status', '!=', 'reversed')
            ->sum('amount_paise');

        $commReversedPaise = (int) DB::table('commission_ledger')
            ->where('status', 'reversed')
            ->sum('amount_paise');

        $commPaidPaise = (int) AccountingPayoutItem::whereIn('status', ['paid', 'partial'])->sum('paid_paise')
            + (int) DB::table('reseller_payouts')->where('status', 'paid')->sum('amount_paise');

        $commPendingPaise = max(0, $commAccruedPaise - $commPaidPaise);

        $payoutsDuePaise = (int) AccountingPayoutBatch::whereIn('status', ['pending_approval', 'approved'])->sum('total_net_paise');

        // Alerts
        $overdueCount = AccountingInvoice::where('doc_type', 'invoice')
            ->whereIn('status', ['sent', 'partial', 'overdue'])
            ->where('due_date', '<', now()->toDateString())
            ->count();

        $receivablesOverduePaise = (int) AccountingInvoice::where('doc_type', 'invoice')
            ->whereIn('status', ['sent', 'partial', 'overdue'])
            ->where('due_date', '<', now()->toDateString())
            ->selectRaw('COALESCE(SUM(total_paise - paid_paise), 0) as bal')
            ->value('bal');
        $receivablesCurrentPaise = max(0, $receivablesPaise - $receivablesOverduePaise);

        $payablesTotalPaise   = $commPendingPaise;
        $payablesOverduePaise = (int) AccountingPayoutBatch::where('status', 'approved')->sum('total_net_paise');
        $payablesCurrentPaise = max(0, $payablesTotalPaise - $payablesOverduePaise);

        $failedPayoutsCount = AccountingPayoutItem::where('status', 'failed')->count();
        $unreconciledCount  = AccountingReconciliation::whereIn('status', ['unmatched', 'disputed'])->count();

        // 6-Month Cash Flow (Incoming vs Outgoing) & Income vs Expense
        $chartLabels   = [];
        $chartInflow   = [];
        $chartOutflow  = [];
        $chartIncome   = [];
        $chartExpense  = [];
        $totalInflowP  = 0;
        $totalOutflowP = 0;
        for ($i = 5; $i >= 0; $i--) {
            $dt = now()->subMonths($i);
            $chartLabels[] = $dt->format('M Y');
            $inP  = (int) AccountingClientPayment::whereYear('payment_date', $dt->year)->whereMonth('payment_date', $dt->month)->sum('amount_paise');
            $expP = (int) AccountingExpense::whereYear('expense_date', $dt->year)->whereMonth('expense_date', $dt->month)->sum('amount_paise');
            $payP = (int) AccountingPayoutItem::whereIn('status', ['paid', 'partial'])->whereYear('paid_at', $dt->year)->whereMonth('paid_at', $dt->month)->sum('paid_paise');
            $outP = $expP + $payP;
            $revP = (int) AccountingInvoice::where('doc_type', 'invoice')->where('status', '!=', 'void')->whereYear('issue_date', $dt->year)->whereMonth('issue_date', $dt->month)->sum('total_paise');

            $totalInflowP  += $inP;
            $totalOutflowP += $outP;
            $chartInflow[]  = round($inP / 100, 2);
            $chartOutflow[] = round($outP / 100, 2);
            $chartIncome[]  = round($revP / 100, 2);
            $chartExpense[] = round($outP / 100, 2);
        }

        // Top Expenses by Category (Zoho Books "Your Top Expenses")
        $topExpenses = AccountingExpense::select('category', DB::raw('SUM(amount_paise) as total_paise'))
            ->groupBy('category')
            ->orderByDesc('total_paise')
            ->limit(5)
            ->get();

        // Account Watchlist (live balances from Core Ledger)
        $watchlist = DB::table('accounting_accounts as a')
            ->leftJoin('accounting_journal_lines as l', 'l.account_id', '=', 'a.id')
            ->whereIn('a.code', ['1000', '1100', '2000', '2100', '2200'])
            ->select('a.code', 'a.name', 'a.type', DB::raw('COALESCE(SUM(l.debit_paise),0) as dr'), DB::raw('COALESCE(SUM(l.credit_paise),0) as cr'))
            ->groupBy('a.id', 'a.code', 'a.name', 'a.type')
            ->orderBy('a.code')
            ->get();

        return view('accounting.dashboard', [
            'actor'                   => $this->actor($request),
            'activeNav'               => 'dashboard',
            'from'                    => $from,
            'to'                      => $to,
            'totalRevenuePaise'       => $totalRevenuePaise,
            'cashReceivedPaise'       => $cashReceivedPaise,
            'receivablesPaise'        => $receivablesPaise,
            'receivablesCurrentPaise' => $receivablesCurrentPaise,
            'receivablesOverduePaise' => $receivablesOverduePaise,
            'payablesTotalPaise'      => $payablesTotalPaise,
            'payablesCurrentPaise'    => $payablesCurrentPaise,
            'payablesOverduePaise'    => $payablesOverduePaise,
            'commAccruedPaise'        => $commAccruedPaise,
            'commPaidPaise'           => $commPaidPaise,
            'commPendingPaise'        => $commPendingPaise,
            'commReversedPaise'       => $commReversedPaise,
            'payoutsDuePaise'         => $payoutsDuePaise,
            'overdueCount'            => $overdueCount,
            'failedPayoutsCount'      => $failedPayoutsCount,
            'unreconciledCount'       => $unreconciledCount,
            'chartLabels'             => $chartLabels,
            'chartInflow'             => $chartInflow,
            'chartOutflow'            => $chartOutflow,
            'chartIncome'             => $chartIncome,
            'chartExpense'            => $chartExpense,
            'totalInflowP'            => $totalInflowP,
            'totalOutflowP'           => $totalOutflowP,
            'topExpenses'             => $topExpenses,
            'watchlist'               => $watchlist,
            'flash'                   => session('acc_flash'),
        ]);
    }

    // =========================================================================
    // 3. RESELLER ACCOUNTS, PAYOUTS & ADJUSTMENTS
    // =========================================================================

    public function resellers(Request $request)
    {
        AccountingLedgerService::ensureDefaults();
        $search = trim((string) $request->query('q', ''));
        $tierId = (int) $request->query('tier_id', 0);

        $q = Reseller::query()
            ->leftJoin('tiers as t', 't.id', '=', 'resellers.tier_id')
            ->select('resellers.*', 't.name as tier_name', 't.level as tier_level');

        if ($search !== '') {
            $q->where(function ($w) use ($search) {
                $w->where('resellers.name', 'like', "%{$search}%")
                  ->orWhere('resellers.reseller_code', 'like', "%{$search}%")
                  ->orWhere('resellers.email', 'like', "%{$search}%");
            });
        }
        if ($tierId > 0) $q->where('resellers.tier_id', $tierId);

        $resellers = $q->orderBy('t.level')->orderBy('resellers.id')->paginate(20)->withQueryString();
        $balances  = AccountingWorkflowService::getResellerBalancesBatch($resellers->pluck('id')->all());

        $batches     = AccountingPayoutBatch::with('items.reseller')->orderByDesc('id')->limit(15)->get();
        $adjustments = AccountingAdjustment::with('reseller')->orderByDesc('id')->limit(15)->get();
        $tiers       = Tier::where('level', '>=', 1)->orderBy('level')->get();
        $settings    = AccountingLedgerService::getSettings();

        return view('accounting.resellers', [
            'actor'       => $this->actor($request),
            'activeNav'   => 'resellers',
            'resellers'   => $resellers,
            'balances'    => $balances,
            'batches'     => $batches,
            'adjustments' => $adjustments,
            'tiers'       => $tiers,
            'settings'    => $settings,
            'search'      => $search,
            'tierId'      => $tierId,
            'flash'       => session('acc_flash'),
        ]);
    }

    public function resellerStatement(Request $request, int $id)
    {
        $reseller = Reseller::findOrFail($id);
        $tier     = $reseller->tier_id ? Tier::find((int) $reseller->tier_id) : null;
        $bal      = AccountingWorkflowService::getResellerBalances($id);
        $taxProf  = AccountingTaxProfile::where('party_type', 'reseller')->where('party_id', $id)->first();

        $from = (string) $request->query('from', now()->startOfYear()->toDateString());
        $to   = (string) $request->query('to', now()->toDateString());

        $commRows = DB::table('commission_ledger')
            ->where('reseller_id', $id)
            ->orderBy('id')
            ->get();

        $adjRows = AccountingAdjustment::where('reseller_id', $id)->where('status', 'approved')->orderBy('id')->get();
        $payRows = AccountingPayoutItem::with('batch')->where('reseller_id', $id)->whereIn('status', ['paid', 'partial'])->orderBy('id')->get();

        // Build chronological statement with running balance
        $events = [];
        foreach ($commRows as $c) {
            $events[] = [
                'date'   => substr((string) $c->created_at, 0, 10),
                'type'   => $c->status === 'reversed' ? 'Reversal' : 'Commission',
                'ref'    => 'Order #' . $c->order_id . ' (' . $c->percent_applied . '%)',
                'credit' => $c->status === 'reversed' ? 0 : (int) $c->amount_paise,
                'debit'  => $c->status === 'reversed' ? (int) $c->amount_paise : 0,
            ];
        }
        foreach ($adjRows as $a) {
            $events[] = [
                'date'   => $a->created_at->toDateString(),
                'type'   => 'Adjustment (' . ucfirst($a->type) . ')',
                'ref'    => $a->reason,
                'credit' => $a->amount_paise > 0 ? (int) $a->amount_paise : 0,
                'debit'  => $a->amount_paise < 0 ? abs((int) $a->amount_paise) : 0,
            ];
        }
        foreach ($payRows as $p) {
            $events[] = [
                'date'   => $p->paid_at ? $p->paid_at->toDateString() : $p->created_at->toDateString(),
                'type'   => 'Payout',
                'ref'    => ($p->batch?->batch_code ?? 'Payout') . ' · UTR ' . ($p->utr_reference ?: '—'),
                'credit' => 0,
                'debit'  => (int) $p->paid_paise,
            ];
        }
        usort($events, fn ($a, $b) => strcmp($a['date'], $b['date']));
        $running = 0;
        foreach ($events as &$ev) {
            $running += ($ev['credit'] - $ev['debit']);
            $ev['balance'] = $running;
        }
        unset($ev);

        if ($request->query('format') === 'csv') {
            $actor = $this->actor($request);
            AccountingLedgerService::logAudit($actor['type'], $actor['id'], $actor['role'], 'export_reseller_statement_csv', 'reseller', $id, null, null, $request->ip());
            $csv = "Date,Type,Reference,Credit (INR),Debit (INR),Running Balance (INR)\n";
            foreach ($events as $e) {
                $csv .= implode(',', [
                    $e['date'],
                    '"' . str_replace('"', '""', $e['type']) . '"',
                    '"' . str_replace('"', '""', $e['ref']) . '"',
                    number_format($e['credit'] / 100, 2, '.', ''),
                    number_format($e['debit'] / 100, 2, '.', ''),
                    number_format($e['balance'] / 100, 2, '.', ''),
                ]) . "\n";
            }
            return response($csv, 200, [
                'Content-Type'        => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="reseller-statement-' . $reseller->reseller_code . '.csv"',
            ]);
        }

        return view('accounting.reseller-statement', [
            'actor'    => $this->actor($request),
            'activeNav'=> 'resellers',
            'reseller' => $reseller,
            'tier'     => $tier,
            'bal'      => $bal,
            'taxProf'  => $taxProf,
            'events'   => $events,
            'from'     => $from,
            'to'       => $to,
            'printMode'=> $request->query('format') === 'pdf',
            'flash'    => session('acc_flash'),
        ]);
    }

    public function createPayoutBatch(Request $request)
    {
        $actor = $this->actor($request);
        $amounts = [];
        $rsId = (int) $request->input('reseller_id', 0);
        $amtInr = (float) $request->input('amount_inr', 0);
        if ($rsId > 0 && $amtInr > 0) {
            $amounts[$rsId] = (int) round($amtInr * 100);
        }
        $res = AccountingWorkflowService::createPayoutBatch($amounts, (string) $request->input('notes', ''), $actor['type'], $actor['id'], $actor['role'], $request->ip());
        return back()->with('acc_flash', ['type' => $res['ok'] ? 'success' : 'danger', 'msg' => $res['ok'] ? 'Payout batch created and sent for Accounts Manager approval.' : $res['error']]);
    }

    public function approvePayoutBatch(Request $request, int $id)
    {
        $actor = $this->actor($request);
        $approve = $request->input('decision') !== 'reject';
        $res = AccountingWorkflowService::approvePayoutBatch($id, $approve, $actor['type'], $actor['id'], $actor['role'], $request->ip());
        if ($request->expectsJson()) {
            return response()->json($res, $res['ok'] ? 200 : 422);
        }
        return back()->with('acc_flash', ['type' => $res['ok'] ? 'success' : 'danger', 'msg' => $res['ok'] ? ($approve ? 'Payout batch approved.' : 'Payout batch rejected.') : $res['error']]);
    }

    public function settlePayoutItem(Request $request, int $id)
    {
        $actor = $this->actor($request);
        $proofPath = null;
        if ($request->hasFile('proof') && $request->file('proof')->isValid()) {
            $file = $request->file('proof');
            $ext  = strtolower((string) $file->getClientOriginalExtension());
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'pdf', 'webp'], true) || $file->getSize() > 5 * 1024 * 1024) {
                return back()->with('acc_flash', ['type' => 'danger', 'msg' => 'Proof file must be JPG/PNG/WEBP/PDF under 5MB.']);
            }
            $proofPath = $file->store('accounting_private/proofs');
        }

        $res = AccountingWorkflowService::settlePayoutItem(
            $id,
            (string) $request->input('status', 'paid'),
            (int) round(((float) $request->input('paid_inr', 0)) * 100),
            trim((string) $request->input('utr_reference', '')),
            trim((string) $request->input('payment_method', 'NEFT')),
            $proofPath,
            $request->input('failure_reason'),
            $actor['type'],
            $actor['id'],
            $actor['role'],
            $request->ip()
        );
        return back()->with('acc_flash', ['type' => $res['ok'] ? 'success' : 'danger', 'msg' => $res['ok'] ? 'Payout item settled and posted to ledger.' : $res['error']]);
    }

    public function createAdjustment(Request $request)
    {
        $actor = $this->actor($request);
        $res = AccountingWorkflowService::createAdjustment(
            (int) $request->input('reseller_id'),
            (string) $request->input('type', 'bonus'),
            (int) round(((float) $request->input('amount_inr', 0)) * 100),
            (string) $request->input('reason', ''),
            $actor['type'],
            $actor['id'],
            $actor['role'],
            $request->ip()
        );
        return back()->with('acc_flash', ['type' => $res['ok'] ? 'success' : 'danger', 'msg' => $res['ok'] ? 'Adjustment submitted for approval.' : $res['error']]);
    }

    public function approveAdjustment(Request $request, int $id)
    {
        $actor = $this->actor($request);
        $approve = $request->input('decision') !== 'reject';
        $res = AccountingWorkflowService::approveAdjustment($id, $approve, $actor['type'], $actor['id'], $actor['role'], $request->ip());
        if ($request->expectsJson()) {
            return response()->json($res, $res['ok'] ? 200 : 422);
        }
        return back()->with('acc_flash', ['type' => $res['ok'] ? 'success' : 'danger', 'msg' => $res['ok'] ? ($approve ? 'Adjustment approved and posted.' : 'Adjustment rejected.') : $res['error']]);
    }

    public function saveTaxProfile(Request $request)
    {
        $actor = $this->actor($request);
        $partyType = $request->input('party_type') === 'client' ? 'client' : 'reseller';
        $partyId   = (int) $request->input('party_id');

        $prof = AccountingTaxProfile::firstOrNew(['party_type' => $partyType, 'party_id' => $partyId]);
        $prof->gstin      = strtoupper(trim((string) $request->input('gstin', ''))) ?: null;
        $prof->state_code = strtoupper(trim((string) $request->input('state_code', 'KL'))) ?: 'KL';
        $prof->bank_name  = trim((string) $request->input('bank_name', '')) ?: null;
        if ($request->filled('pan')) $prof->pan_encrypted = strtoupper(trim((string) $request->input('pan')));
        if ($request->filled('bank_account')) $prof->bank_account_encrypted = trim((string) $request->input('bank_account'));
        if ($request->filled('ifsc')) $prof->ifsc_encrypted = strtoupper(trim((string) $request->input('ifsc')));
        $prof->save();

        AccountingLedgerService::logAudit($actor['type'], $actor['id'], $actor['role'], 'update_tax_profile', $partyType, $partyId, null, ['gstin' => $prof->gstin, 'state_code' => $prof->state_code], $request->ip());
        return back()->with('acc_flash', ['type' => 'success', 'msg' => 'Tax & bank details encrypted and saved.']);
    }

    // =========================================================================
    // 4. CLIENT ACCOUNTS, INVOICING & RECEIVABLES AGING
    // =========================================================================

    public function clients(Request $request)
    {
        AccountingLedgerService::ensureDefaults();
        $vendors        = Vendor::orderBy('id')->get();
        $invoices       = AccountingInvoice::with('vendor')->orderByDesc('id')->paginate(20);
        $recentPayments = AccountingClientPayment::with('invoice.vendor')->orderByDesc('id')->limit(25)->get();

        // Receivables aging buckets (0-30, 31-60, 61-90, 90+ days past due)
        $aging = ['0_30' => 0, '31_60' => 0, '61_90' => 0, '90_plus' => 0];
        $openInvs = AccountingInvoice::where('doc_type', 'invoice')->whereIn('status', ['sent', 'partial', 'overdue'])->get();
        foreach ($openInvs as $inv) {
            $bal = max(0, (int) $inv->total_paise - (int) $inv->paid_paise);
            $daysPast = (int) $inv->due_date->diffInDays(now(), false);
            if ($daysPast <= 30) $aging['0_30'] += $bal;
            elseif ($daysPast <= 60) $aging['31_60'] += $bal;
            elseif ($daysPast <= 90) $aging['61_90'] += $bal;
            else $aging['90_plus'] += $bal;
        }

        return view('accounting.clients', [
            'actor'     => $this->actor($request),
            'activeNav' => 'clients',
            'vendors'        => $vendors,
            'invoices'       => $invoices,
            'recentPayments' => $recentPayments,
            'aging'          => $aging,
            'flash'     => session('acc_flash'),
        ]);
    }

    public function createInvoice(Request $request)
    {
        $actor = $this->actor($request);
        $items = [[
            'description'      => (string) $request->input('description', 'Kartiora Platform Subscription'),
            'hsn_sac'          => (string) $request->input('hsn_sac', '998314'),
            'quantity'         => max(1, (int) $request->input('quantity', 1)),
            'unit_price_paise' => (int) round(((float) $request->input('unit_price_inr', 0)) * 100),
            'gst_rate_bps'     => (int) round(((float) $request->input('gst_rate', 18)) * 100),
        ]];

        $res = AccountingWorkflowService::createClientInvoice(
            (int) $request->input('vendor_id'),
            (string) $request->input('doc_type', 'invoice'),
            (string) $request->input('issue_date', now()->toDateString()),
            (string) $request->input('due_date', now()->addDays(15)->toDateString()),
            (string) $request->input('place_of_supply_state', 'KL'),
            $items,
            $request->input('notes'),
            $request->boolean('is_recurring'),
            $request->input('recurring_cycle'),
            $actor['type'],
            $actor['id'],
            $actor['role'],
            $request->ip()
        );
        return back()->with('acc_flash', ['type' => $res['ok'] ? 'success' : 'danger', 'msg' => $res['ok'] ? 'Document ' . $res['invoice']->invoice_no . ' created and posted to ledger.' : $res['error']]);
    }

    public function recordPayment(Request $request, int $invoiceId)
    {
        $actor = $this->actor($request);
        $res = AccountingWorkflowService::recordClientPayment(
            $invoiceId,
            (int) round(((float) $request->input('amount_inr', 0)) * 100),
            (string) $request->input('payment_method', 'UPI'),
            (string) $request->input('reference_no', ''),
            (string) $request->input('payment_date', now()->toDateString()),
            $request->input('notes'),
            $actor['type'],
            $actor['id'],
            $actor['role'],
            $request->ip()
        );
        return back()->with('acc_flash', ['type' => $res['ok'] ? 'success' : 'danger', 'msg' => $res['ok'] ? 'Payment recorded (' . $res['payment']->receipt_no . ').' : $res['error']]);
    }

    public function invoicePrint(Request $request, int $id)
    {
        $invoice  = AccountingInvoice::with(['vendor', 'items', 'payments'])->findOrFail($id);
        $settings = AccountingLedgerService::getSettings();
        return view('accounting.invoice-print', ['invoice' => $invoice, 'settings' => $settings]);
    }

    public function sendReminder(Request $request, int $invoiceId)
    {
        $actor = $this->actor($request);
        $inv = AccountingInvoice::findOrFail($invoiceId);
        $inv->last_reminder_at = now();
        if ($inv->due_date->isPast() && $inv->status === 'sent') {
            $inv->status = 'overdue';
        }
        $inv->save();
        AccountingLedgerService::logAudit($actor['type'], $actor['id'], $actor['role'], 'send_overdue_reminder', 'invoice', $inv->id, null, ['invoice_no' => $inv->invoice_no], $request->ip());
        return back()->with('acc_flash', ['type' => 'success', 'msg' => 'Overdue payment reminder logged & queued for ' . $inv->invoice_no . '.']);
    }

    // =========================================================================
    // 5. CORE LEDGER, RECONCILIATION, EXPENSES, TAX, REPORTS & PERIODS
    // =========================================================================

    public function ledger(Request $request)
    {
        AccountingLedgerService::ensureDefaults();
        $entries  = AccountingJournalEntry::with('lines.account')->orderByDesc('id')->paginate(25);
        $accounts = AccountingAccount::orderBy('code')->get();
        return view('accounting.ledger', [
            'actor'     => $this->actor($request),
            'activeNav' => 'ledger',
            'entries'   => $entries,
            'accounts'  => $accounts,
            'flash'     => session('acc_flash'),
        ]);
    }

    public function reverseEntry(Request $request, int $id)
    {
        $actor = $this->actor($request);
        $res = AccountingLedgerService::reverseEntry(
            $id,
            (string) $request->input('reason', 'Manual correction'),
            (string) $request->input('reversal_date', now()->toDateString()),
            $actor['type'],
            $actor['id']
        );
        return back()->with('acc_flash', ['type' => $res['ok'] ? 'success' : 'danger', 'msg' => $res['ok'] ? 'Reversing entry ' . $res['entry']->entry_no . ' posted.' : $res['error']]);
    }

    public function postManualJournal(Request $request)
    {
        $actor = $this->actor($request);
        $drCode = trim((string) $request->input('debit_account_code', ''));
        $crCode = trim((string) $request->input('credit_account_code', ''));
        $amtP   = (int) round(((float) $request->input('amount_inr', 0)) * 100);
        $date   = (string) $request->input('entry_date', now()->toDateString());
        $desc   = trim((string) $request->input('description', 'Manual Journal Entry'));

        if ($drCode === '' || $crCode === '' || $drCode === $crCode || $amtP <= 0) {
            return back()->with('acc_flash', ['type' => 'danger', 'msg' => 'Select two different accounts and a positive amount.']);
        }

        $res = AccountingLedgerService::postEntry(
            $date,
            'manual_journal',
            null,
            $desc,
            [
                ['account_code' => $drCode, 'debit_paise' => $amtP, 'credit_paise' => 0, 'memo' => $desc],
                ['account_code' => $crCode, 'debit_paise' => 0, 'credit_paise' => $amtP, 'memo' => $desc],
            ],
            null,
            $actor['type'],
            $actor['id']
        );

        if ($res['ok']) {
            AccountingLedgerService::logAudit($actor['type'], $actor['id'], $actor['role'], 'post_manual_journal', 'journal_entry', $res['entry']->id, null, ['amount_paise' => $amtP, 'dr' => $drCode, 'cr' => $crCode], $request->ip());
        }
        return back()->with('acc_flash', ['type' => $res['ok'] ? 'success' : 'danger', 'msg' => $res['ok'] ? 'Manual journal ' . $res['entry']->entry_no . ' posted.' : $res['error']]);
    }

    public function storeAccount(Request $request)
    {
        $actor = $this->actor($request);
        $code  = strtoupper(trim((string) $request->input('code', '')));
        $name  = trim((string) $request->input('name', ''));
        $type  = in_array($request->input('type'), ['asset', 'liability', 'equity', 'revenue', 'expense'], true) ? $request->input('type') : 'expense';

        if ($code === '' || $name === '' || AccountingAccount::where('code', $code)->exists()) {
            return back()->with('acc_flash', ['type' => 'danger', 'msg' => 'Account code must be unique and name is required.']);
        }
        $acc = AccountingAccount::create(['code' => $code, 'name' => $name, 'type' => $type, 'is_system' => false, 'is_active' => true]);
        AccountingLedgerService::logAudit($actor['type'], $actor['id'], $actor['role'], 'create_account', 'account', $acc->id, null, ['code' => $code, 'name' => $name, 'type' => $type], $request->ip());
        return back()->with('acc_flash', ['type' => 'success', 'msg' => "Account {$code} — {$name} added to Chart of Accounts."]);
    }

    public function reconciliation(Request $request)
    {
        $rows = AccountingReconciliation::orderByDesc('id')->paginate(25);
        return view('accounting.reconciliation', [
            'actor'     => $this->actor($request),
            'activeNav' => 'reconciliation',
            'rows'      => $rows,
            'flash'     => session('acc_flash'),
        ]);
    }

    public function importReconciliation(Request $request)
    {
        $actor = $this->actor($request);
        $csv = '';
        if ($request->hasFile('csv_file') && $request->file('csv_file')->isValid()) {
            $csv = (string) file_get_contents($request->file('csv_file')->getRealPath());
        } else {
            $csv = (string) $request->input('csv_text', '');
        }
        $res = AccountingWorkflowService::importReconciliationCsv($csv, $actor['type'], $actor['id'], $actor['role'], $request->ip());
        return back()->with('acc_flash', ['type' => $res['ok'] ? 'success' : 'danger', 'msg' => $res['ok'] ? "Imported batch {$res['batch_id']}: {$res['matched']} matched, {$res['unmatched']} unmatched." : $res['error']]);
    }

    public function updateReconciliation(Request $request, int $id)
    {
        $actor = $this->actor($request);
        $row = AccountingReconciliation::findOrFail($id);
        $old = $row->status;
        $row->status = in_array($request->input('status'), ['matched', 'unmatched', 'disputed'], true) ? $request->input('status') : $row->status;
        $row->notes  = $request->input('notes');
        $row->save();
        AccountingLedgerService::logAudit($actor['type'], $actor['id'], $actor['role'], 'update_reconciliation', 'reconciliation', $row->id, ['status' => $old], ['status' => $row->status], $request->ip());
        return back()->with('acc_flash', ['type' => 'success', 'msg' => 'Reconciliation item updated.']);
    }

    public function triggerRefundReversal(Request $request)
    {
        $actor = $this->actor($request);
        $res = AccountingLedgerService::handleOrderRefundReversal(
            (int) $request->input('order_id'),
            (string) $request->input('reason', 'Customer refund/chargeback'),
            $actor['type'],
            $actor['id'],
            $request->ip()
        );
        return back()->with('acc_flash', ['type' => $res['ok'] ? 'success' : 'danger', 'msg' => $res['ok'] ? "Reversed {$res['reversed_count']} upline commission rows for Order #" . (int) $request->input('order_id') : $res['error']]);
    }

    public function expenses(Request $request)
    {
        $expenses = AccountingExpense::orderByDesc('expense_date')->paginate(25);
        return view('accounting.expenses', [
            'actor'     => $this->actor($request),
            'activeNav' => 'expenses',
            'expenses'  => $expenses,
            'flash'     => session('acc_flash'),
        ]);
    }

    public function storeExpense(Request $request)
    {
        $actor = $this->actor($request);
        $receiptPath = null;
        if ($request->hasFile('receipt') && $request->file('receipt')->isValid()) {
            $file = $request->file('receipt');
            $ext  = strtolower((string) $file->getClientOriginalExtension());
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'pdf', 'webp'], true) || $file->getSize() > 5 * 1024 * 1024) {
                return back()->with('acc_flash', ['type' => 'danger', 'msg' => 'Receipt must be JPG/PNG/WEBP/PDF under 5MB.']);
            }
            $receiptPath = $file->store('accounting_private/receipts');
        }
        $res = AccountingWorkflowService::recordExpense(
            (string) $request->input('category', 'General'),
            (string) $request->input('vendor_name', 'Vendor'),
            (int) round(((float) $request->input('amount_inr', 0)) * 100),
            (string) $request->input('expense_date', now()->toDateString()),
            $receiptPath,
            $request->input('notes'),
            $actor['type'],
            $actor['id'],
            $actor['role'],
            $request->ip()
        );
        return back()->with('acc_flash', ['type' => $res['ok'] ? 'success' : 'danger', 'msg' => $res['ok'] ? 'Expense recorded and posted to ledger.' : $res['error']]);
    }

    public function reports(Request $request)
    {
        AccountingLedgerService::ensureDefaults();
        $settings = AccountingLedgerService::getSettings();
        $periods  = AccountingPeriod::orderByDesc('period_ym')->get();
        $audit    = AccountingAuditLog::orderByDesc('id')->limit(40)->get();

        // Trial Balance
        $trialBalance = DB::table('accounting_accounts as a')
            ->leftJoin('accounting_journal_lines as l', 'l.account_id', '=', 'a.id')
            ->select('a.code', 'a.name', 'a.type', DB::raw('COALESCE(SUM(l.debit_paise),0) as dr'), DB::raw('COALESCE(SUM(l.credit_paise),0) as cr'))
            ->groupBy('a.id', 'a.code', 'a.name', 'a.type')
            ->orderBy('a.code')
            ->get();

        // GST & TDS summaries
        $gstSummary = [
            'taxable_paise' => (int) AccountingInvoice::where('doc_type', 'invoice')->sum('subtotal_paise'),
            'cgst_paise'    => (int) AccountingInvoice::where('doc_type', 'invoice')->sum('cgst_paise'),
            'sgst_paise'    => (int) AccountingInvoice::where('doc_type', 'invoice')->sum('sgst_paise'),
            'igst_paise'    => (int) AccountingInvoice::where('doc_type', 'invoice')->sum('igst_paise'),
        ];
        $tdsSummaryPaise = (int) AccountingPayoutItem::whereIn('status', ['approved', 'paid', 'partial'])->sum('tds_paise');

        return view('accounting.reports', [
            'actor'           => $this->actor($request),
            'activeNav'       => 'reports',
            'settings'        => $settings,
            'periods'         => $periods,
            'audit'           => $audit,
            'trialBalance'    => $trialBalance,
            'gstSummary'      => $gstSummary,
            'tdsSummaryPaise' => $tdsSummaryPaise,
            'flash'           => session('acc_flash'),
        ]);
    }

    public function exportCsv(Request $request, string $type)
    {
        $actor = $this->actor($request);
        AccountingLedgerService::logAudit($actor['type'], $actor['id'], $actor['role'], 'export_report_' . $type, 'report', null, null, null, $request->ip());

        $csv = '';
        if ($type === 'gstr1') {
            $csv = "Invoice No,Date,Client,GSTIN,Place of Supply,Taxable (INR),CGST,SGST,IGST,Total\n";
            foreach (AccountingInvoice::with('vendor')->where('doc_type', 'invoice')->orderBy('issue_date')->get() as $inv) {
                $csv .= implode(',', [
                    $inv->invoice_no, $inv->issue_date->toDateString(),
                    '"' . str_replace('"', '""', $inv->vendor?->name ?? '') . '"',
                    $inv->client_gstin ?: 'B2C', $inv->place_of_supply_state,
                    number_format($inv->subtotal_paise / 100, 2, '.', ''),
                    number_format($inv->cgst_paise / 100, 2, '.', ''),
                    number_format($inv->sgst_paise / 100, 2, '.', ''),
                    number_format($inv->igst_paise / 100, 2, '.', ''),
                    number_format($inv->total_paise / 100, 2, '.', ''),
                ]) . "\n";
            }
        } elseif ($type === 'tds') {
            $csv = "Batch,Reseller,Code,Gross (INR),TDS Deducted (INR),Net Paid (INR),UTR,Status\n";
            foreach (AccountingPayoutItem::with(['batch', 'reseller'])->orderByDesc('id')->get() as $it) {
                $csv .= implode(',', [
                    $it->batch?->batch_code ?? '', '"' . str_replace('"', '""', $it->reseller?->name ?? '') . '"',
                    $it->reseller?->reseller_code ?? '',
                    number_format($it->gross_paise / 100, 2, '.', ''),
                    number_format($it->tds_paise / 100, 2, '.', ''),
                    number_format($it->net_paise / 100, 2, '.', ''),
                    $it->utr_reference ?: '', $it->status,
                ]) . "\n";
            }
        } else {
            // Trial Balance / P&L
            $csv = "Code,Account,Type,Debit (INR),Credit (INR)\n";
            $rows = DB::table('accounting_accounts as a')
                ->leftJoin('accounting_journal_lines as l', 'l.account_id', '=', 'a.id')
                ->select('a.code', 'a.name', 'a.type', DB::raw('COALESCE(SUM(l.debit_paise),0) as dr'), DB::raw('COALESCE(SUM(l.credit_paise),0) as cr'))
                ->groupBy('a.id', 'a.code', 'a.name', 'a.type')->orderBy('a.code')->get();
            foreach ($rows as $r) {
                $csv .= implode(',', [$r->code, '"' . $r->name . '"', $r->type, number_format($r->dr / 100, 2, '.', ''), number_format($r->cr / 100, 2, '.', '')]) . "\n";
            }
        }

        return response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="kartiora-' . $type . '-' . date('Y-m-d') . '.csv"',
        ]);
    }

    public function closePeriod(Request $request)
    {
        $actor = $this->actor($request);
        $res = AccountingWorkflowService::closePeriod(
            (string) $request->input('period_ym', ''),
            $request->input('notes'),
            $actor['type'],
            $actor['id'],
            $actor['role'],
            $request->ip()
        );
        return back()->with('acc_flash', ['type' => $res['ok'] ? 'success' : 'danger', 'msg' => $res['ok'] ? 'Period ' . $res['period']->period_ym . ' closed and locked.' : $res['error']]);
    }

    public function saveSettings(Request $request)
    {
        $actor = $this->actor($request);
        $keys = ['min_payout_paise', 'company_state_code', 'company_gstin', 'default_gst_bps', 'tds_rate_bps', 'tds_threshold_paise'];
        foreach ($keys as $k) {
            if ($request->has($k)) {
                AccountingSetting::updateOrCreate(['key' => $k], ['value' => trim((string) $request->input($k))]);
            }
        }
        AccountingLedgerService::clearSettingsCache();
        AccountingLedgerService::logAudit($actor['type'], $actor['id'], $actor['role'], 'update_accounting_settings', 'settings', null, null, $request->only($keys), $request->ip());
        return back()->with('acc_flash', ['type' => 'success', 'msg' => 'Accounting & tax settings saved.']);
    }

    public function downloadPrivateFile(Request $request, string $type, int $id)
    {
        $path = $type === 'proof'
            ? AccountingPayoutItem::where('id', $id)->value('proof_path')
            : AccountingExpense::where('id', $id)->value('receipt_path');

        if (!$path || !Storage::exists($path)) {
            abort(404, 'File not found.');
        }
        return Storage::download($path);
    }

    // =========================================================================
    // 6. RESELLER & CLIENT SELF-VIEW (STRICTLY SCOPED TO LOGGED-IN ACCOUNT)
    // =========================================================================

    public function resellerSelfStatement(Request $request)
    {
        $me = $request->attributes->get('active_reseller') ?? Auth::guard('reseller')->user();
        if (!$me instanceof Reseller) abort(403);
        return $this->resellerStatement($request, (int) $me->id);
    }

    public function clientSelfBilling(Request $request)
    {
        $vendor = Auth::guard('seller')->user();
        if (!$vendor instanceof Vendor) abort(403);
        $invoices = AccountingInvoice::with('payments')->where('vendor_id', $vendor->id)->orderByDesc('id')->paginate(20);
        return view('accounting.client-self-billing', ['vendor' => $vendor, 'invoices' => $invoices]);
    }
}
