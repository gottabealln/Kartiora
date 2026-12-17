<?php

namespace App\Services;

use App\Models\AccountingAdjustment;
use App\Models\AccountingClientPayment;
use App\Models\AccountingExpense;
use App\Models\AccountingInvoice;
use App\Models\AccountingInvoiceItem;
use App\Models\AccountingPayoutBatch;
use App\Models\AccountingPayoutItem;
use App\Models\AccountingPeriod;
use App\Models\AccountingReconciliation;
use App\Models\AccountingTaxProfile;
use App\Models\Reseller;
use App\Models\Vendor;
use Illuminate\Support\Facades\DB;

class AccountingWorkflowService
{
    /**
     * Compute a reseller's complete balance breakdown (all in integer paise).
     */
    public static function getResellerBalances(int $resellerId): array
    {
        $earned = (int) DB::table('commission_ledger')
            ->where('reseller_id', $resellerId)
            ->where('status', '!=', 'reversed')
            ->sum('amount_paise');

        $approved = (int) DB::table('commission_ledger')
            ->where('reseller_id', $resellerId)
            ->whereIn('status', ['approved', 'paid'])
            ->sum('amount_paise');

        $reversed = (int) DB::table('commission_ledger')
            ->where('reseller_id', $resellerId)
            ->where('status', 'reversed')
            ->sum('amount_paise');

        $adjNet = (int) AccountingAdjustment::where('reseller_id', $resellerId)
            ->where('status', 'approved')
            ->sum('amount_paise');

        $paidFromPayouts = (int) AccountingPayoutItem::where('reseller_id', $resellerId)
            ->whereIn('status', ['paid', 'partial'])
            ->sum('paid_paise');

        $paidLegacy = (int) DB::table('reseller_payouts')
            ->where('reseller_id', $resellerId)
            ->where('status', 'paid')
            ->sum('amount_paise');

        $totalPaid = $paidFromPayouts + $paidLegacy;
        $pending   = max(0, ($earned + $adjNet) - $totalPaid);

        return [
            'earned_paise'   => $earned,
            'approved_paise' => $approved,
            'reversed_paise' => $reversed,
            'adj_net_paise'  => $adjNet,
            'paid_paise'     => $totalPaid,
            'pending_paise'  => $pending,
        ];
    }

    /**
     * Batch-compute balances for many resellers in 4 grouped queries (eliminates 6*N N+1 explosion).
     *
     * @param array<int, int> $resellerIds
     * @return array<int, array<string, int>>
     */
    public static function getResellerBalancesBatch(array $resellerIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $resellerIds))));
        if (empty($ids)) return [];

        $commRows = DB::table('commission_ledger')
            ->whereIn('reseller_id', $ids)
            ->select(
                'reseller_id',
                DB::raw("COALESCE(SUM(CASE WHEN status != 'reversed' THEN amount_paise ELSE 0 END), 0) as earned"),
                DB::raw("COALESCE(SUM(CASE WHEN status IN ('approved','paid') THEN amount_paise ELSE 0 END), 0) as approved"),
                DB::raw("COALESCE(SUM(CASE WHEN status = 'reversed' THEN amount_paise ELSE 0 END), 0) as reversed")
            )
            ->groupBy('reseller_id')
            ->get()
            ->keyBy('reseller_id');

        $adjRows = AccountingAdjustment::whereIn('reseller_id', $ids)
            ->where('status', 'approved')
            ->select('reseller_id', DB::raw('COALESCE(SUM(amount_paise), 0) as adj_net'))
            ->groupBy('reseller_id')
            ->pluck('adj_net', 'reseller_id');

        $paidNew = AccountingPayoutItem::whereIn('reseller_id', $ids)
            ->whereIn('status', ['paid', 'partial'])
            ->select('reseller_id', DB::raw('COALESCE(SUM(paid_paise), 0) as paid'))
            ->groupBy('reseller_id')
            ->pluck('paid', 'reseller_id');

        $paidLegacy = DB::table('reseller_payouts')
            ->whereIn('reseller_id', $ids)
            ->where('status', 'paid')
            ->select('reseller_id', DB::raw('COALESCE(SUM(amount_paise), 0) as paid'))
            ->groupBy('reseller_id')
            ->pluck('paid', 'reseller_id');

        $out = [];
        foreach ($ids as $id) {
            $c        = $commRows->get($id);
            $earned   = (int) ($c->earned ?? 0);
            $approved = (int) ($c->approved ?? 0);
            $reversed = (int) ($c->reversed ?? 0);
            $adjNet   = (int) ($adjRows[$id] ?? 0);
            $paid     = (int) ($paidNew[$id] ?? 0) + (int) ($paidLegacy[$id] ?? 0);
            $out[$id] = [
                'earned_paise'   => $earned,
                'approved_paise' => $approved,
                'reversed_paise' => $reversed,
                'adj_net_paise'  => $adjNet,
                'paid_paise'     => $paid,
                'pending_paise'  => max(0, ($earned + $adjNet) - $paid),
            ];
        }
        return $out;
    }

    /**
     * Maker-checker check: creator cannot approve their own payout batch or adjustment.
     */
    public static function isSameActor(string $cType, ?int $cId, string $aType, ?int $aId): bool
    {
        return $cType === $aType && (int) $cId === (int) $aId;
    }

    /**
     * Create a payout batch for selected resellers (respects min payout threshold & TDS rules).
     */
    public static function createPayoutBatch(
        array $resellerAmountsPaise, // [reseller_id => gross_paise]
        string $notes,
        string $actorType,
        ?int $actorId,
        ?string $actorRole,
        ?string $ip = null
    ): array {
        $settings = AccountingLedgerService::getSettings();
        $minPayout = (int) ($settings['min_payout_paise'] ?? 50000);
        $tdsBps    = (int) ($settings['tds_rate_bps'] ?? 500);
        $tdsThresh = (int) ($settings['tds_threshold_paise'] ?? 1500000);

        $validItems = [];
        foreach ($resellerAmountsPaise as $rsId => $gross) {
            $rsId  = (int) $rsId;
            $gross = (int) $gross;
            if ($gross <= 0) continue;
            if ($gross < $minPayout) {
                return ['ok' => false, 'error' => "Payout for reseller #{$rsId} (₹" . number_format($gross / 100, 2) . ") is below minimum threshold ₹" . number_format($minPayout / 100, 2) . "."];
            }
            $bal = self::getResellerBalances($rsId);
            if ($gross > $bal['pending_paise']) {
                return ['ok' => false, 'error' => "Payout for reseller #{$rsId} exceeds pending balance (₹" . number_format($bal['pending_paise'] / 100, 2) . ")."];
            }

            // Compute FY cumulative payouts to check TDS threshold
            $ytdGross = (int) AccountingPayoutItem::where('reseller_id', $rsId)
                ->whereIn('status', ['approved', 'paid', 'partial'])
                ->whereYear('created_at', now()->year)
                ->sum('gross_paise');

            $tds = (($ytdGross + $gross) >= $tdsThresh && $tdsBps > 0)
                ? (int) round(($gross * $tdsBps) / 10000)
                : 0;

            $validItems[] = [
                'reseller_id' => $rsId,
                'gross_paise' => $gross,
                'tds_paise'   => $tds,
                'net_paise'   => $gross - $tds,
            ];
        }

        if (empty($validItems)) {
            return ['ok' => false, 'error' => 'Select at least one reseller with a positive payout amount.'];
        }

        return DB::transaction(function () use ($validItems, $notes, $actorType, $actorId, $actorRole, $ip) {
            $batchCode = 'PB-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
            $batch = AccountingPayoutBatch::create([
                'batch_code'        => $batchCode,
                'status'            => 'pending_approval',
                'total_gross_paise' => array_sum(array_column($validItems, 'gross_paise')),
                'total_tds_paise'   => array_sum(array_column($validItems, 'tds_paise')),
                'total_net_paise'   => array_sum(array_column($validItems, 'net_paise')),
                'created_by_type'   => $actorType,
                'created_by_id'     => $actorId,
                'notes'             => $notes,
            ]);

            foreach ($validItems as $it) {
                AccountingPayoutItem::create([
                    'batch_id'    => $batch->id,
                    'reseller_id' => $it['reseller_id'],
                    'gross_paise' => $it['gross_paise'],
                    'tds_paise'   => $it['tds_paise'],
                    'net_paise'   => $it['net_paise'],
                    'status'      => 'pending',
                ]);
            }

            AccountingLedgerService::logAudit($actorType, $actorId, $actorRole, 'create_payout_batch', 'payout_batch', $batch->id, null, [
                'batch_code' => $batchCode,
                'items'      => count($validItems),
                'net_paise'  => $batch->total_net_paise,
            ], $ip);

            return ['ok' => true, 'batch' => $batch];
        });
    }

    /**
     * Maker-checker approval of a payout batch.
     */
    public static function approvePayoutBatch(
        int $batchId,
        bool $approve,
        string $actorType,
        ?int $actorId,
        ?string $actorRole,
        ?string $ip = null
    ): array {
        $batch = AccountingPayoutBatch::with('items')->find($batchId);
        if (!$batch || $batch->status !== 'pending_approval') {
            return ['ok' => false, 'error' => 'Payout batch is not pending approval.'];
        }
        if (self::isSameActor($batch->created_by_type, $batch->created_by_id, $actorType, $actorId)) {
            return ['ok' => false, 'error' => 'Maker-checker violation: you cannot approve a payout batch that you created.'];
        }

        return DB::transaction(function () use ($batch, $approve, $actorType, $actorId, $actorRole, $ip) {
            $oldStatus = $batch->status;
            $batch->status           = $approve ? 'approved' : 'rejected';
            $batch->approved_by_type = $actorType;
            $batch->approved_by_id   = $actorId;
            $batch->approved_at      = now();
            $batch->save();

            foreach ($batch->items as $it) {
                $it->status = $approve ? 'approved' : 'rejected';
                $it->save();
            }

            AccountingLedgerService::logAudit($actorType, $actorId, $actorRole, $approve ? 'approve_payout_batch' : 'reject_payout_batch', 'payout_batch', $batch->id, [
                'status' => $oldStatus,
            ], ['status' => $batch->status], $ip);

            return ['ok' => true, 'batch' => $batch];
        });
    }

    /**
     * Mark a payout item as paid, partial, or failed and post double-entry journal on payment.
     */
    public static function settlePayoutItem(
        int $itemId,
        string $status, // paid | partial | failed
        int $paidPaise,
        string $utr,
        string $method,
        ?string $proofPath,
        ?string $failureReason,
        string $actorType,
        ?int $actorId,
        ?string $actorRole,
        ?string $ip = null
    ): array {
        $item = AccountingPayoutItem::with('batch')->find($itemId);
        if (!$item || !in_array($item->status, ['approved', 'partial'], true)) {
            return ['ok' => false, 'error' => 'Payout item must be approved before settlement.'];
        }

        return DB::transaction(function () use ($item, $status, $paidPaise, $utr, $method, $proofPath, $failureReason, $actorType, $actorId, $actorRole, $ip) {
            if ($status === 'failed') {
                $item->status         = 'failed';
                $item->failure_reason = $failureReason ?: 'Bank transfer failed';
                $item->save();
                $item->batch->status = 'partial';
                $item->batch->save();
                AccountingLedgerService::logAudit($actorType, $actorId, $actorRole, 'mark_payout_failed', 'payout_item', $item->id, null, ['reason' => $item->failure_reason], $ip);
                return ['ok' => true, 'item' => $item];
            }

            $deltaNet = $status === 'paid' ? max(0, (int) $item->net_paise - (int) $item->paid_paise) : max(0, $paidPaise);
            if ($deltaNet <= 0) {
                return ['ok' => false, 'error' => 'Payment amount must be greater than zero.'];
            }

            $tdsPortion = ($item->paid_paise === 0) ? (int) $item->tds_paise : 0;
            $lines = [
                [
                    'account_code' => '2000', // Debit Commissions Payable
                    'debit_paise'  => $deltaNet + $tdsPortion,
                    'credit_paise' => 0,
                    'party_type'   => 'reseller',
                    'party_id'     => (int) $item->reseller_id,
                    'memo'         => "Payout {$item->batch->batch_code} UTR {$utr}",
                ],
                [
                    'account_code' => '1000', // Credit Cash & Bank
                    'debit_paise'  => 0,
                    'credit_paise' => $deltaNet,
                    'party_type'   => 'reseller',
                    'party_id'     => (int) $item->reseller_id,
                    'memo'         => "Bank payout via {$method}",
                ],
            ];
            if ($tdsPortion > 0) {
                $lines[] = [
                    'account_code' => '2200', // Credit TDS Payable
                    'debit_paise'  => 0,
                    'credit_paise' => $tdsPortion,
                    'party_type'   => 'reseller',
                    'party_id'     => (int) $item->reseller_id,
                    'memo'         => "TDS deducted on payout {$item->batch->batch_code}",
                ];
            }

            $je = AccountingLedgerService::postEntry(
                now()->toDateString(),
                'payout',
                $item->id,
                "Reseller Payout #{$item->reseller_id} ({$item->batch->batch_code}) UTR: {$utr}",
                $lines,
                'payout-item-' . $item->id . '-' . ($item->paid_paise + $deltaNet),
                $actorType,
                $actorId
            );
            if (!$je['ok']) return $je;

            $item->paid_paise       = (int) $item->paid_paise + $deltaNet;
            $item->status           = $item->paid_paise >= (int) $item->net_paise ? 'paid' : 'partial';
            $item->utr_reference    = $utr;
            $item->payment_method   = $method;
            $item->paid_at          = now();
            if ($proofPath) $item->proof_path = $proofPath;
            $item->journal_entry_id = $je['entry']->id;
            $item->save();

            // Update parent batch status
            $allPaid = $item->batch->items()->where('status', '!=', 'paid')->count() === 0;
            $item->batch->status = $allPaid ? 'paid' : 'partial';
            $item->batch->save();

            AccountingLedgerService::logAudit($actorType, $actorId, $actorRole, 'settle_payout_item', 'payout_item', $item->id, null, [
                'status'     => $item->status,
                'paid_paise' => $item->paid_paise,
                'utr'        => $utr,
            ], $ip);

            return ['ok' => true, 'item' => $item];
        });
    }

    /**
     * Create & maker-checker approve reseller manual adjustment (bonus, penalty, correction).
     */
    public static function createAdjustment(
        int $resellerId,
        string $type,
        int $amountPaise,
        string $reason,
        string $actorType,
        ?int $actorId,
        ?string $actorRole,
        ?string $ip = null
    ): array {
        if (trim($reason) === '') {
            return ['ok' => false, 'error' => 'A mandatory reason is required for manual adjustments.'];
        }
        $signed = $type === 'penalty' ? -abs($amountPaise) : abs($amountPaise);
        if ($type === 'correction') $signed = $amountPaise;
        if ($signed === 0) {
            return ['ok' => false, 'error' => 'Adjustment amount cannot be zero.'];
        }

        $adj = AccountingAdjustment::create([
            'reseller_id'     => $resellerId,
            'type'            => $type,
            'amount_paise'    => $signed,
            'reason'          => trim($reason),
            'status'          => 'pending',
            'created_by_type' => $actorType,
            'created_by_id'   => $actorId,
        ]);

        AccountingLedgerService::logAudit($actorType, $actorId, $actorRole, 'create_adjustment', 'adjustment', $adj->id, null, [
            'reseller_id'  => $resellerId,
            'type'         => $type,
            'amount_paise' => $signed,
        ], $ip);

        return ['ok' => true, 'adjustment' => $adj];
    }

    public static function approveAdjustment(
        int $adjustmentId,
        bool $approve,
        string $actorType,
        ?int $actorId,
        ?string $actorRole,
        ?string $ip = null
    ): array {
        $adj = AccountingAdjustment::find($adjustmentId);
        if (!$adj || $adj->status !== 'pending') {
            return ['ok' => false, 'error' => 'Adjustment is not pending approval.'];
        }
        if (self::isSameActor($adj->created_by_type, $adj->created_by_id, $actorType, $actorId)) {
            return ['ok' => false, 'error' => 'Maker-checker violation: you cannot approve an adjustment that you created.'];
        }

        return DB::transaction(function () use ($adj, $approve, $actorType, $actorId, $actorRole, $ip) {
            if (!$approve) {
                $adj->status           = 'rejected';
                $adj->approved_by_type = $actorType;
                $adj->approved_by_id   = $actorId;
                $adj->approved_at      = now();
                $adj->save();
                AccountingLedgerService::logAudit($actorType, $actorId, $actorRole, 'reject_adjustment', 'adjustment', $adj->id, ['status' => 'pending'], ['status' => 'rejected'], $ip);
                return ['ok' => true, 'adjustment' => $adj];
            }

            $abs = abs((int) $adj->amount_paise);
            $lines = $adj->amount_paise > 0
                ? [
                    ['account_code' => '5000', 'debit_paise' => $abs, 'credit_paise' => 0, 'party_type' => 'reseller', 'party_id' => $adj->reseller_id, 'memo' => $adj->reason],
                    ['account_code' => '2000', 'debit_paise' => 0, 'credit_paise' => $abs, 'party_type' => 'reseller', 'party_id' => $adj->reseller_id, 'memo' => $adj->reason],
                ]
                : [
                    ['account_code' => '2000', 'debit_paise' => $abs, 'credit_paise' => 0, 'party_type' => 'reseller', 'party_id' => $adj->reseller_id, 'memo' => $adj->reason],
                    ['account_code' => '5100', 'debit_paise' => 0, 'credit_paise' => $abs, 'party_type' => 'reseller', 'party_id' => $adj->reseller_id, 'memo' => $adj->reason],
                ];

            $je = AccountingLedgerService::postEntry(
                now()->toDateString(),
                'adjustment',
                $adj->id,
                "Reseller {$adj->type} adjustment #{$adj->id}: {$adj->reason}",
                $lines,
                'adj-' . $adj->id,
                $actorType,
                $actorId
            );
            if (!$je['ok']) return $je;

            $adj->status           = 'approved';
            $adj->approved_by_type = $actorType;
            $adj->approved_by_id   = $actorId;
            $adj->approved_at      = now();
            $adj->journal_entry_id = $je['entry']->id;
            $adj->save();

            AccountingLedgerService::logAudit($actorType, $actorId, $actorRole, 'approve_adjustment', 'adjustment', $adj->id, ['status' => 'pending'], ['status' => 'approved', 'journal_entry_id' => $je['entry']->id], $ip);

            return ['ok' => true, 'adjustment' => $adj];
        });
    }

    /**
     * Create a Client Invoice / Credit Note / Debit Note with India GST (CGST+SGST vs IGST).
     */
    public static function createClientInvoice(
        int $vendorId,
        string $docType, // invoice | credit_note | debit_note
        string $issueDate,
        string $dueDate,
        string $placeOfSupplyState,
        array $items, // [['description', 'hsn_sac', 'quantity', 'unit_price_paise', 'gst_rate_bps']]
        ?string $notes,
        bool $isRecurring,
        ?string $recurringCycle,
        string $actorType,
        ?int $actorId,
        ?string $actorRole,
        ?string $ip = null
    ): array {
        $vendor = Vendor::find($vendorId);
        if (!$vendor) return ['ok' => false, 'error' => 'Client (vendor) not found.'];
        if (empty($items)) return ['ok' => false, 'error' => 'At least one line item is required.'];

        $settings     = AccountingLedgerService::getSettings();
        $companyState = strtoupper(trim((string) ($settings['company_state_code'] ?? 'KL')));
        $clientState  = strtoupper(trim($placeOfSupplyState ?: $companyState));
        $isIntraState = ($companyState === $clientState);

        $taxProfile = AccountingTaxProfile::where('party_type', 'client')->where('party_id', $vendorId)->first();

        return DB::transaction(function () use (
            $vendor, $docType, $issueDate, $dueDate, $clientState, $isIntraState,
            $items, $notes, $isRecurring, $recurringCycle, $taxProfile, $actorType, $actorId, $actorRole, $ip
        ) {
            $subtotal = 0;
            $totalGst = 0;
            $prepared = [];
            foreach ($items as $it) {
                $qty  = max(1, (int) ($it['quantity'] ?? 1));
                $unit = max(0, (int) ($it['unit_price_paise'] ?? 0));
                $bps  = max(0, (int) ($it['gst_rate_bps'] ?? 1800));
                $line = $qty * $unit;
                $gst  = (int) round(($line * $bps) / 10000);
                $subtotal += $line;
                $totalGst += $gst;
                $prepared[] = [
                    'description'      => mb_substr(trim((string) ($it['description'] ?? 'Platform Subscription')), 0, 255),
                    'hsn_sac'          => mb_substr(trim((string) ($it['hsn_sac'] ?? '998314')), 0, 20),
                    'quantity'         => $qty,
                    'unit_price_paise' => $unit,
                    'gst_rate_bps'     => $bps,
                    'line_total_paise' => $line,
                ];
            }

            $cgst  = $isIntraState ? (int) intdiv($totalGst, 2) : 0;
            $sgst  = $isIntraState ? ($totalGst - $cgst) : 0;
            $igst  = $isIntraState ? 0 : $totalGst;
            $total = $subtotal + $totalGst;

            $prefix = $docType === 'credit_note' ? 'KRT-CN-' : ($docType === 'debit_note' ? 'KRT-DN-' : 'KRT-INV-');
            $seq    = AccountingInvoice::count() + 1;
            $invNo  = $prefix . date('Y') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            while (AccountingInvoice::where('invoice_no', $invNo)->exists()) {
                $seq++;
                $invNo = $prefix . date('Y') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            }

            // Double-entry posting
            if ($docType === 'credit_note') {
                $lines = [
                    ['account_code' => '5100', 'debit_paise' => $subtotal, 'credit_paise' => 0, 'party_type' => 'client', 'party_id' => $vendor->id, 'memo' => $invNo],
                    ['account_code' => '1100', 'debit_paise' => 0, 'credit_paise' => $total, 'party_type' => 'client', 'party_id' => $vendor->id, 'memo' => $invNo],
                ];
                if ($totalGst > 0) {
                    $lines[] = ['account_code' => '2100', 'debit_paise' => $totalGst, 'credit_paise' => 0, 'party_type' => 'client', 'party_id' => $vendor->id, 'memo' => 'GST reversal ' . $invNo];
                }
            } else {
                $lines = [
                    ['account_code' => '1100', 'debit_paise' => $total, 'credit_paise' => 0, 'party_type' => 'client', 'party_id' => $vendor->id, 'memo' => $invNo],
                    ['account_code' => '4000', 'debit_paise' => 0, 'credit_paise' => $subtotal, 'party_type' => 'client', 'party_id' => $vendor->id, 'memo' => $invNo],
                ];
                if ($totalGst > 0) {
                    $lines[] = ['account_code' => '2100', 'debit_paise' => 0, 'credit_paise' => $totalGst, 'party_type' => 'client', 'party_id' => $vendor->id, 'memo' => 'GST output ' . $invNo];
                }
            }

            $je = AccountingLedgerService::postEntry(
                $issueDate,
                'invoice',
                null,
                strtoupper($docType) . " {$invNo} — {$vendor->name}",
                $lines,
                'inv-' . $invNo,
                $actorType,
                $actorId
            );
            if (!$je['ok']) return $je;

            $invoice = AccountingInvoice::create([
                'invoice_no'            => $invNo,
                'doc_type'              => $docType,
                'vendor_id'             => $vendor->id,
                'issue_date'            => $issueDate,
                'due_date'              => $dueDate,
                'place_of_supply_state' => $clientState,
                'client_gstin'          => $taxProfile?->gstin,
                'subtotal_paise'        => $subtotal,
                'cgst_paise'            => $cgst,
                'sgst_paise'            => $sgst,
                'igst_paise'            => $igst,
                'total_paise'           => $total,
                'paid_paise'            => 0,
                'status'                => 'sent',
                'is_recurring'          => $isRecurring,
                'recurring_cycle'       => $isRecurring ? ($recurringCycle ?: 'monthly') : null,
                'journal_entry_id'      => $je['entry']->id,
                'notes'                 => $notes,
                'created_by_type'       => $actorType,
                'created_by_id'         => $actorId,
            ]);

            foreach ($prepared as $p) {
                $p['invoice_id'] = $invoice->id;
                AccountingInvoiceItem::create($p);
            }

            AccountingLedgerService::logAudit($actorType, $actorId, $actorRole, 'create_invoice', 'invoice', $invoice->id, null, [
                'invoice_no'  => $invNo,
                'total_paise' => $total,
                'vendor_id'   => $vendor->id,
            ], $ip);

            return ['ok' => true, 'invoice' => $invoice];
        });
    }

    /**
     * Record full or partial client payment against an invoice and post Cash/Bank vs Accounts Receivable.
     */
    public static function recordClientPayment(
        int $invoiceId,
        int $amountPaise,
        string $method,
        string $referenceNo,
        string $paymentDate,
        ?string $notes,
        string $actorType,
        ?int $actorId,
        ?string $actorRole,
        ?string $ip = null
    ): array {
        $invoice = AccountingInvoice::find($invoiceId);
        if (!$invoice || $invoice->status === 'void') {
            return ['ok' => false, 'error' => 'Invoice not found or voided.'];
        }
        $remaining = max(0, (int) $invoice->total_paise - (int) $invoice->paid_paise);
        if ($amountPaise <= 0 || $amountPaise > $remaining) {
            return ['ok' => false, 'error' => 'Payment must be between ₹0.01 and remaining balance ₹' . number_format($remaining / 100, 2)];
        }

        return DB::transaction(function () use ($invoice, $amountPaise, $method, $referenceNo, $paymentDate, $notes, $actorType, $actorId, $actorRole, $ip) {
            $receiptNo = 'RCPT-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
            $idemKey   = 'client-pay-' . $invoice->id . '-' . ($referenceNo ?: $receiptNo);

            $je = AccountingLedgerService::postEntry(
                $paymentDate,
                'invoice_payment',
                $invoice->id,
                "Client Payment {$receiptNo} for {$invoice->invoice_no} ({$method} {$referenceNo})",
                [
                    ['account_code' => '1000', 'debit_paise' => $amountPaise, 'credit_paise' => 0, 'party_type' => 'client', 'party_id' => $invoice->vendor_id, 'memo' => $receiptNo],
                    ['account_code' => '1100', 'debit_paise' => 0, 'credit_paise' => $amountPaise, 'party_type' => 'client', 'party_id' => $invoice->vendor_id, 'memo' => $invoice->invoice_no],
                ],
                $idemKey,
                $actorType,
                $actorId
            );
            if (!$je['ok']) return $je;

            $payment = AccountingClientPayment::create([
                'receipt_no'       => $receiptNo,
                'invoice_id'       => $invoice->id,
                'vendor_id'        => $invoice->vendor_id,
                'amount_paise'     => $amountPaise,
                'payment_method'   => $method,
                'reference_no'     => $referenceNo,
                'payment_date'     => $paymentDate,
                'idempotency_key'  => $idemKey,
                'journal_entry_id' => $je['entry']->id,
                'created_by_type'  => $actorType,
                'created_by_id'    => $actorId,
                'notes'            => $notes,
            ]);

            $invoice->paid_paise = (int) $invoice->paid_paise + $amountPaise;
            $invoice->status     = $invoice->paid_paise >= (int) $invoice->total_paise ? 'paid' : 'partial';
            $invoice->save();

            AccountingLedgerService::logAudit($actorType, $actorId, $actorRole, 'record_client_payment', 'invoice', $invoice->id, null, [
                'receipt_no'   => $receiptNo,
                'amount_paise' => $amountPaise,
            ], $ip);

            return ['ok' => true, 'payment' => $payment, 'invoice' => $invoice];
        });
    }

    /**
     * Record an operating expense and post Operating Expenses vs Cash/Bank.
     */
    public static function recordExpense(
        string $category,
        string $vendorName,
        int $amountPaise,
        string $expenseDate,
        ?string $receiptPath,
        ?string $notes,
        string $actorType,
        ?int $actorId,
        ?string $actorRole,
        ?string $ip = null
    ): array {
        if ($amountPaise <= 0) return ['ok' => false, 'error' => 'Expense amount must be positive.'];

        return DB::transaction(function () use ($category, $vendorName, $amountPaise, $expenseDate, $receiptPath, $notes, $actorType, $actorId, $actorRole, $ip) {
            $je = AccountingLedgerService::postEntry(
                $expenseDate,
                'expense',
                null,
                "Expense [{$category}] — {$vendorName}",
                [
                    ['account_code' => '5200', 'debit_paise' => $amountPaise, 'credit_paise' => 0, 'memo' => "{$category}: {$vendorName}"],
                    ['account_code' => '1000', 'debit_paise' => 0, 'credit_paise' => $amountPaise, 'memo' => "{$category}: {$vendorName}"],
                ],
                null,
                $actorType,
                $actorId
            );
            if (!$je['ok']) return $je;

            $exp = AccountingExpense::create([
                'category'         => $category,
                'vendor_name'      => $vendorName,
                'amount_paise'     => $amountPaise,
                'expense_date'     => $expenseDate,
                'receipt_path'     => $receiptPath,
                'notes'            => $notes,
                'journal_entry_id' => $je['entry']->id,
                'created_by_type'  => $actorType,
                'created_by_id'    => $actorId,
            ]);

            AccountingLedgerService::logAudit($actorType, $actorId, $actorRole, 'record_expense', 'expense', $exp->id, null, [
                'category'     => $category,
                'amount_paise' => $amountPaise,
            ], $ip);

            return ['ok' => true, 'expense' => $exp];
        });
    }

    /**
     * Import bank/gateway settlement CSV rows and auto-match against client payments & payout UTRs.
     */
    public static function importReconciliationCsv(
        string $csvContent,
        string $actorType,
        ?int $actorId,
        ?string $actorRole,
        ?string $ip = null
    ): array {
        $lines = preg_split('/\r\n|\r|\n/', trim($csvContent));
        if (!$lines || count($lines) < 2) {
            return ['ok' => false, 'error' => 'CSV must contain a header row and at least one transaction row (date,reference,amount_inr).'];
        }

        $batchId = 'REC-' . date('YmdHis');
        $matched = 0;
        $unmatched = 0;

        foreach (array_slice($lines, 1) as $raw) {
            $cols = str_getcsv($raw);
            if (count($cols) < 3) continue;
            $date = trim((string) $cols[0]);
            $ref  = trim((string) $cols[1]);
            $amt  = (int) round(((float) preg_replace('/[^0-9.\-]/', '', (string) $cols[2])) * 100);
            if ($ref === '' || $amt === 0) continue;

            $matchedType = null;
            $matchedId   = null;
            $status      = 'unmatched';

            $cp = AccountingClientPayment::where('reference_no', $ref)->where('amount_paise', abs($amt))->first();
            if ($cp) {
                $matchedType = 'client_payment';
                $matchedId   = $cp->id;
                $status      = 'matched';
                $matched++;
            } else {
                $pi = AccountingPayoutItem::where('utr_reference', $ref)->where('paid_paise', abs($amt))->first();
                if ($pi) {
                    $matchedType = 'payout_item';
                    $matchedId   = $pi->id;
                    $status      = 'matched';
                    $matched++;
                } else {
                    $unmatched++;
                }
            }

            AccountingReconciliation::create([
                'batch_id'        => $batchId,
                'txn_date'        => preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : now()->toDateString(),
                'reference'       => mb_substr($ref, 0, 120),
                'amount_paise'    => $amt,
                'matched_type'    => $matchedType,
                'matched_id'      => $matchedId,
                'status'          => $status,
                'created_by_type' => $actorType,
                'created_by_id'   => $actorId,
            ]);
        }

        AccountingLedgerService::logAudit($actorType, $actorId, $actorRole, 'import_reconciliation_csv', 'reconciliation', null, null, [
            'batch_id'  => $batchId,
            'matched'   => $matched,
            'unmatched' => $unmatched,
        ], $ip);

        return ['ok' => true, 'batch_id' => $batchId, 'matched' => $matched, 'unmatched' => $unmatched];
    }

    /**
     * Close an accounting month (Accounts Manager / Super Admin only).
     */
    public static function closePeriod(
        string $periodYm,
        ?string $notes,
        string $actorType,
        ?int $actorId,
        ?string $actorRole,
        ?string $ip = null
    ): array {
        if (!preg_match('/^\d{4}-\d{2}$/', $periodYm)) {
            return ['ok' => false, 'error' => 'Period must be in YYYY-MM format.'];
        }
        $period = AccountingPeriod::firstOrCreate(['period_ym' => $periodYm], ['status' => 'open']);
        if ($period->status === 'closed') {
            return ['ok' => false, 'error' => "Period {$periodYm} is already closed."];
        }
        $period->status         = 'closed';
        $period->closed_by_type = $actorType;
        $period->closed_by_id   = $actorId;
        $period->closed_at      = now();
        $period->notes          = $notes;
        $period->save();

        AccountingLedgerService::logAudit($actorType, $actorId, $actorRole, 'close_period', 'period', $period->id, ['status' => 'open'], ['status' => 'closed', 'period_ym' => $periodYm], $ip);
        return ['ok' => true, 'period' => $period];
    }
}
