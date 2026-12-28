<?php

namespace App\Http\Controllers;

use App\Models\AccountingAdjustment;
use App\Models\AccountingPayoutItem;
use App\Models\AccountingTaxProfile;
use App\Models\Reseller;
use App\Models\Tier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PartnerAccountingController extends Controller
{
    private function currentPartner(Request $request): array
    {
        $partner = null;
        $isStaff = false;

        if (session('superadmin_auth') && session('superadmin_impersonating_reseller_id')) {
            $partner = Reseller::find((int) session('superadmin_impersonating_reseller_id'));
        }
        if (!$partner && Auth::guard('reseller')->check()) {
            $partner = Auth::guard('reseller')->user();
        }
        if (!$partner && Auth::guard('reseller_staff')->check()) {
            $staff = Auth::guard('reseller_staff')->user();
            abort_unless(!empty($staff->perm_wallet), 403, 'You do not have permission to access the Accounting Portal.');
            $partner = Reseller::find((int) $staff->reseller_id);
            $isStaff = true;
        }

        abort_unless($partner instanceof Reseller, 403, 'Channel Partner authentication required.');

        $tier = $partner->tier_id ? Tier::find((int) $partner->tier_id) : null;
        $sharePct = $tier ? (float) $tier->share_percent : ((int) ($tier?->level ?? 2) === 3 ? 25.0 : 15.0);
        if ($sharePct <= 0) {
            $sharePct = str_starts_with((string) $partner->reseller_code, 'KBA') ? 25.0 : 15.0;
        }

        $basePath = str_starts_with('/' . ltrim($request->path(), '/'), '/accounting') ? '/accounting' : '/cptr/accounting';

        return [
            'partner'   => $partner,
            'tier'      => $tier,
            'share_pct' => $sharePct,
            'is_staff'  => $isStaff,
            'base_path' => $basePath,
        ];
    }

    /**
     * Gather unified commission/revenue-share rows, payouts, adjustments, and expenses for this partner ONLY.
     */
    private function buildFinancialSnapshot(Reseller $partner, float $sharePct, string $from, string $to): array
    {
        $rid = (int) $partner->id;

        // 1. Earned Commissions from commission_ledger + partner_sales
        $commItems = [];
        $totalEarnedInr = 0.0;
        $totalGrossSalesInr = 0.0;

        if (Schema::hasTable('commission_ledger')) {
            $cRows = DB::table('commission_ledger')
                ->where('reseller_id', $rid)
                ->whereDate('created_at', '>=', $from)
                ->whereDate('created_at', '<=', $to)
                ->orderByDesc('id')
                ->get();
            foreach ($cRows as $c) {
                $amt = round(((int) $c->amount_paise) / 100, 2);
                $isRev = $c->status === 'reversed';
                if (!$isRev) {
                    $totalEarnedInr += $amt;
                } else {
                    $totalEarnedInr -= $amt;
                }
                $commItems[] = [
                    'date'      => substr((string) $c->created_at, 0, 10),
                    'source'    => 'Hierarchy Ledger',
                    'reference' => 'Order #' . $c->order_id,
                    'plan'      => 'Order Commission',
                    'gross_inr' => round(((int) ($c->base_amount_paise ?? $c->amount_paise)) / 100, 2),
                    'share_pct' => (float) $c->percent_applied,
                    'earned_inr'=> $isRev ? -$amt : $amt,
                    'status'    => (string) $c->status,
                ];
            }
        }

        if (Schema::hasTable('partner_sales')) {
            $sRows = DB::table('partner_sales')
                ->where('reseller_id', $rid)
                ->whereDate('credited_at', '>=', $from)
                ->whereDate('credited_at', '<=', $to)
                ->orderByDesc('credited_at')
                ->get();
            foreach ($sRows as $s) {
                $gross = (float) $s->amount_inr;
                $earned = round($gross * ($sharePct / 100), 2);
                $totalGrossSalesInr += $gross;
                $totalEarnedInr     += $earned;
                $commItems[] = [
                    'date'      => substr((string) $s->credited_at, 0, 10),
                    'source'    => 'Storekeeper Invite (' . ($s->seller_invite_code ?: 'Direct') . ')',
                    'reference' => $s->vendor_name ?: ('Store #' . $s->vendor_id),
                    'plan'      => ucfirst((string) $s->plan_tier) . ' (' . ucfirst((string) $s->billing_cycle) . ')',
                    'gross_inr' => $gross,
                    'share_pct' => $sharePct,
                    'earned_inr'=> $earned,
                    'status'    => 'credited',
                ];
            }
        }

        // 2. Adjustments
        $adjNetInr = 0.0;
        $adjustments = [];
        if (Schema::hasTable('accounting_adjustments')) {
            $aRows = AccountingAdjustment::where('reseller_id', $rid)
                ->where('status', 'approved')
                ->whereDate('created_at', '>=', $from)
                ->whereDate('created_at', '<=', $to)
                ->orderByDesc('id')
                ->get();
            foreach ($aRows as $a) {
                $amt = round(((int) $a->amount_paise) / 100, 2);
                $adjNetInr += $amt;
                $adjustments[] = $a;
            }
        }

        // 3. Payouts & TDS
        $paidOutInr = 0.0;
        $tdsTotalInr = 0.0;
        $payoutList = [];
        if (Schema::hasTable('accounting_payout_items')) {
            $pRows = AccountingPayoutItem::with('batch')
                ->where('reseller_id', $rid)
                ->orderByDesc('id')
                ->get();
            foreach ($pRows as $p) {
                $pDate = $p->paid_at ? $p->paid_at->toDateString() : $p->created_at->toDateString();
                if ($pDate < $from || $pDate > $to) {
                    continue;
                }
                $gross = round(((int) $p->gross_paise) / 100, 2);
                $tds   = round(((int) $p->tds_paise) / 100, 2);
                $net   = round(((int) ($p->paid_paise ?: $p->net_paise)) / 100, 2);
                if (in_array($p->status, ['paid', 'partial'], true)) {
                    $paidOutInr  += $net;
                    $tdsTotalInr += $tds;
                }
                $payoutList[] = [
                    'date'      => $pDate,
                    'batch'     => $p->batch?->batch_code ?? ('PAY-' . $p->id),
                    'gross_inr' => $gross,
                    'tds_inr'   => $tds,
                    'net_inr'   => $net,
                    'utr'       => $p->utr_reference ?: '—',
                    'status'    => $p->status,
                ];
            }
        }
        if (Schema::hasTable('reseller_payouts')) {
            $rpRows = DB::table('reseller_payouts')
                ->where('reseller_id', $rid)
                ->whereDate('created_at', '>=', $from)
                ->whereDate('created_at', '<=', $to)
                ->orderByDesc('id')
                ->get();
            foreach ($rpRows as $rp) {
                $amt = round(((int) $rp->amount_paise) / 100, 2);
                if ($rp->status === 'paid') {
                    $paidOutInr += $amt;
                }
                $payoutList[] = [
                    'date'      => substr((string) ($rp->paid_at ?? $rp->created_at), 0, 10),
                    'batch'     => 'RP-' . $rp->id,
                    'gross_inr' => $amt,
                    'tds_inr'   => 0.0,
                    'net_inr'   => $amt,
                    'utr'       => $rp->reference ?? '—',
                    'status'    => (string) $rp->status,
                ];
            }
        }

        // 4. Partner Own Operating Expenses
        $expensesInr = 0.0;
        $expensesGstInr = 0.0;
        $expenses = collect();
        if (Schema::hasTable('partner_expenses')) {
            $expenses = DB::table('partner_expenses')
                ->where('reseller_id', $rid)
                ->whereBetween('expense_date', [$from, $to])
                ->orderByDesc('expense_date')
                ->orderByDesc('id')
                ->get();
            $expensesInr    = round((float) $expenses->sum('amount_inr'), 2);
            $expensesGstInr = round((float) $expenses->sum('gst_inr'), 2);
        }

        $netPayableFromKartiora = max(0.0, round($totalEarnedInr + $adjNetInr - $paidOutInr - $tdsTotalInr, 2));
        $netPartnerProfit       = round($totalEarnedInr + $adjNetInr - $tdsTotalInr - $expensesInr, 2);

        return [
            'gross_sales_inr'   => round($totalGrossSalesInr, 2),
            'total_earned_inr'  => round($totalEarnedInr, 2),
            'adj_net_inr'       => round($adjNetInr, 2),
            'paid_out_inr'      => round($paidOutInr, 2),
            'tds_total_inr'     => round($tdsTotalInr, 2),
            'pending_payout_inr'=> $netPayableFromKartiora,
            'expenses_inr'      => $expensesInr,
            'expenses_gst_inr'  => $expensesGstInr,
            'net_profit_inr'    => $netPartnerProfit,
            'comm_items'        => $commItems,
            'payout_list'       => $payoutList,
            'adjustments'       => $adjustments,
            'expenses'          => $expenses,
        ];
    }

    public function dashboard(Request $request)
    {
        $ctx  = $this->currentPartner($request);
        $from = (string) $request->query('from', now()->startOfYear()->toDateString());
        $to   = (string) $request->query('to', now()->toDateString());
        $snap = $this->buildFinancialSnapshot($ctx['partner'], $ctx['share_pct'], $from, $to);

        // Build 6-month trend (Earnings vs Expenses)
        $labels = [];
        $earnSeries = [];
        $expSeries = [];
        $paySeries = [];
        for ($i = 5; $i >= 0; $i--) {
            $mStart = now()->subMonths($i)->startOfMonth()->toDateString();
            $mEnd   = now()->subMonths($i)->endOfMonth()->toDateString();
            $mSnap  = $this->buildFinancialSnapshot($ctx['partner'], $ctx['share_pct'], $mStart, $mEnd);
            $labels[]     = now()->subMonths($i)->format('M Y');
            $earnSeries[] = $mSnap['total_earned_inr'];
            $expSeries[]  = $mSnap['expenses_inr'];
            $paySeries[]  = $mSnap['paid_out_inr'];
        }

        $topExpenses = Schema::hasTable('partner_expenses')
            ? DB::table('partner_expenses')
                ->where('reseller_id', $ctx['partner']->id)
                ->select('category', DB::raw('SUM(amount_inr) as total_inr'))
                ->groupBy('category')
                ->orderByDesc('total_inr')
                ->limit(5)
                ->get()
            : collect();

        return view('reseller.accounting.dashboard', array_merge($ctx, [
            'activeNav'   => 'dashboard',
            'from'        => $from,
            'to'          => $to,
            'snap'        => $snap,
            'labels'      => $labels,
            'earnSeries'  => $earnSeries,
            'expSeries'   => $expSeries,
            'paySeries'   => $paySeries,
            'topExpenses' => $topExpenses,
        ]));
    }

    public function commissions(Request $request)
    {
        $ctx  = $this->currentPartner($request);
        $from = (string) $request->query('from', now()->startOfYear()->toDateString());
        $to   = (string) $request->query('to', now()->toDateString());
        $snap = $this->buildFinancialSnapshot($ctx['partner'], $ctx['share_pct'], $from, $to);

        if ($request->query('format') === 'csv') {
            $csv = "Date,Source,Store / Reference,Plan,Gross Revenue (INR),Share %,Commission Earned (INR),Status\n";
            foreach ($snap['comm_items'] as $ci) {
                $csv .= implode(',', [
                    $ci['date'],
                    '"' . str_replace('"', '""', $ci['source']) . '"',
                    '"' . str_replace('"', '""', $ci['reference']) . '"',
                    '"' . str_replace('"', '""', $ci['plan']) . '"',
                    number_format($ci['gross_inr'], 2, '.', ''),
                    $ci['share_pct'],
                    number_format($ci['earned_inr'], 2, '.', ''),
                    $ci['status'],
                ]) . "\n";
            }
            return response($csv, 200, [
                'Content-Type'        => 'text/csv',
                'Content-Disposition' => 'attachment; filename="commissions-' . $ctx['partner']->reseller_code . '.csv"',
            ]);
        }

        return view('reseller.accounting.commissions', array_merge($ctx, [
            'activeNav' => 'commissions',
            'from'      => $from,
            'to'        => $to,
            'snap'      => $snap,
        ]));
    }

    public function payouts(Request $request)
    {
        $ctx  = $this->currentPartner($request);
        $from = (string) $request->query('from', now()->startOfYear()->toDateString());
        $to   = (string) $request->query('to', now()->toDateString());
        $snap = $this->buildFinancialSnapshot($ctx['partner'], $ctx['share_pct'], $from, $to);

        return view('reseller.accounting.payouts', array_merge($ctx, [
            'activeNav' => 'payouts',
            'from'      => $from,
            'to'        => $to,
            'snap'      => $snap,
        ]));
    }

    public function expenses(Request $request)
    {
        $ctx  = $this->currentPartner($request);
        $from = (string) $request->query('from', now()->startOfYear()->toDateString());
        $to   = (string) $request->query('to', now()->toDateString());
        $snap = $this->buildFinancialSnapshot($ctx['partner'], $ctx['share_pct'], $from, $to);

        if ($request->query('format') === 'csv') {
            $csv = "Date,Category,Payee,Amount (INR),GST (INR),Payment Mode,Reference,Notes\n";
            foreach ($snap['expenses'] as $ex) {
                $csv .= implode(',', [
                    $ex->expense_date,
                    '"' . str_replace('"', '""', $ex->category) . '"',
                    '"' . str_replace('"', '""', (string) $ex->payee_name) . '"',
                    number_format((float) $ex->amount_inr, 2, '.', ''),
                    number_format((float) $ex->gst_inr, 2, '.', ''),
                    $ex->payment_mode,
                    '"' . str_replace('"', '""', (string) $ex->reference_no) . '"',
                    '"' . str_replace('"', '""', (string) $ex->notes) . '"',
                ]) . "\n";
            }
            return response($csv, 200, [
                'Content-Type'        => 'text/csv',
                'Content-Disposition' => 'attachment; filename="expenses-' . $ctx['partner']->reseller_code . '.csv"',
            ]);
        }

        return view('reseller.accounting.expenses', array_merge($ctx, [
            'activeNav' => 'expenses',
            'from'      => $from,
            'to'        => $to,
            'snap'      => $snap,
        ]));
    }

    public function storeExpense(Request $request)
    {
        $ctx = $this->currentPartner($request);

        $validated = $request->validate([
            'expense_date' => 'required|date',
            'category'     => 'required|string|max:80',
            'payee_name'   => 'nullable|string|max:140',
            'amount_inr'   => 'required|numeric|min:1|max:99999999',
            'gst_inr'      => 'nullable|numeric|min:0|max:9999999',
            'payment_mode' => 'nullable|string|max:40',
            'reference_no' => 'nullable|string|max:80',
            'notes'        => 'nullable|string|max:255',
        ]);

        DB::table('partner_expenses')->insert([
            'reseller_id'  => $ctx['partner']->id,
            'expense_date' => $validated['expense_date'],
            'category'     => $validated['category'],
            'payee_name'   => $validated['payee_name'] ?? null,
            'amount_inr'   => round((float) $validated['amount_inr'], 2),
            'gst_inr'      => round((float) ($validated['gst_inr'] ?? 0), 2),
            'payment_mode' => $validated['payment_mode'] ?? 'UPI',
            'reference_no' => $validated['reference_no'] ?? null,
            'notes'        => $validated['notes'] ?? null,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        return redirect($ctx['base_path'] . '/expenses')
            ->with('pacc_flash', ['type' => 'success', 'msg' => 'Expense recorded in your accounting ledger.']);
    }

    public function deleteExpense(Request $request, int $id)
    {
        $ctx = $this->currentPartner($request);

        DB::table('partner_expenses')
            ->where('id', $id)
            ->where('reseller_id', $ctx['partner']->id)
            ->delete();

        return redirect($ctx['base_path'] . '/expenses')
            ->with('pacc_flash', ['type' => 'info', 'msg' => 'Expense entry deleted.']);
    }

    public function statement(Request $request)
    {
        $ctx  = $this->currentPartner($request);
        $from = (string) $request->query('from', now()->startOfYear()->toDateString());
        $to   = (string) $request->query('to', now()->toDateString());
        $snap = $this->buildFinancialSnapshot($ctx['partner'], $ctx['share_pct'], $from, $to);

        // Chronological Running-Balance Ledger
        $events = [];
        foreach ($snap['comm_items'] as $ci) {
            $events[] = [
                'date'   => $ci['date'],
                'type'   => $ci['earned_inr'] >= 0 ? 'Commission Earned' : 'Commission Reversal',
                'ref'    => $ci['reference'] . ' — ' . $ci['plan'],
                'credit' => $ci['earned_inr'] >= 0 ? $ci['earned_inr'] : 0.0,
                'debit'  => $ci['earned_inr'] < 0 ? abs($ci['earned_inr']) : 0.0,
            ];
        }
        foreach ($snap['adjustments'] as $a) {
            $amt = round(((int) $a->amount_paise) / 100, 2);
            $events[] = [
                'date'   => $a->created_at->toDateString(),
                'type'   => 'Adjustment (' . ucfirst($a->type) . ')',
                'ref'    => $a->reason,
                'credit' => $amt >= 0 ? $amt : 0.0,
                'debit'  => $amt < 0 ? abs($amt) : 0.0,
            ];
        }
        foreach ($snap['payout_list'] as $pl) {
            if (!in_array($pl['status'], ['paid', 'partial'], true)) {
                continue;
            }
            $events[] = [
                'date'   => $pl['date'],
                'type'   => 'Payout Settled',
                'ref'    => $pl['batch'] . ' · UTR ' . $pl['utr'] . ($pl['tds_inr'] > 0 ? ' (incl. TDS ₹' . number_format($pl['tds_inr'], 2) . ')' : ''),
                'credit' => 0.0,
                'debit'  => round($pl['net_inr'] + $pl['tds_inr'], 2),
            ];
        }

        usort($events, fn ($a, $b) => strcmp($a['date'], $b['date']));
        $running = 0.0;
        foreach ($events as &$ev) {
            $running += ($ev['credit'] - $ev['debit']);
            $ev['balance'] = round($running, 2);
        }
        unset($ev);

        if ($request->query('format') === 'csv') {
            $csv = "Date,Type,Reference,Credit (INR),Debit (INR),Running Balance (INR)\n";
            foreach ($events as $e) {
                $csv .= implode(',', [
                    $e['date'],
                    '"' . str_replace('"', '""', $e['type']) . '"',
                    '"' . str_replace('"', '""', $e['ref']) . '"',
                    number_format($e['credit'], 2, '.', ''),
                    number_format($e['debit'], 2, '.', ''),
                    number_format($e['balance'], 2, '.', ''),
                ]) . "\n";
            }
            return response($csv, 200, [
                'Content-Type'        => 'text/csv',
                'Content-Disposition' => 'attachment; filename="statement-' . $ctx['partner']->reseller_code . '.csv"',
            ]);
        }

        $taxProf = Schema::hasTable('accounting_tax_profiles')
            ? AccountingTaxProfile::where('party_type', 'reseller')->where('party_id', $ctx['partner']->id)->first()
            : null;

        return view('reseller.accounting.statement', array_merge($ctx, [
            'activeNav' => 'statement',
            'from'      => $from,
            'to'        => $to,
            'snap'      => $snap,
            'events'    => $events,
            'taxProf'   => $taxProf,
            'printMode' => $request->query('format') === 'pdf',
        ]));
    }
}
