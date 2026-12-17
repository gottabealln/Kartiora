<?php

namespace App\Services;

use App\Models\AccountingAccount;
use App\Models\AccountingAuditLog;
use App\Models\AccountingJournalEntry;
use App\Models\AccountingJournalLine;
use App\Models\AccountingPeriod;
use App\Models\AccountingSetting;
use Illuminate\Support\Facades\DB;

class AccountingLedgerService
{
    public const DEFAULT_ACCOUNTS = [
        ['code' => '1000', 'name' => 'Cash & Bank',                  'type' => 'asset',     'is_system' => true],
        ['code' => '1100', 'name' => 'Accounts Receivable (Clients)','type' => 'asset',     'is_system' => true],
        ['code' => '2000', 'name' => 'Commissions Payable',          'type' => 'liability', 'is_system' => true],
        ['code' => '2100', 'name' => 'GST Payable',                  'type' => 'liability', 'is_system' => true],
        ['code' => '2200', 'name' => 'TDS Payable',                  'type' => 'liability', 'is_system' => true],
        ['code' => '4000', 'name' => 'Platform & Subscription Revenue','type' => 'revenue', 'is_system' => true],
        ['code' => '5000', 'name' => 'Commission Expense',           'type' => 'expense',   'is_system' => true],
        ['code' => '5100', 'name' => 'Refunds & Reversals',          'type' => 'expense',   'is_system' => true],
        ['code' => '5200', 'name' => 'Operating Expenses',           'type' => 'expense',   'is_system' => true],
    ];

    public const DEFAULT_SETTINGS = [
        'min_payout_paise'    => '50000',    // ₹500.00
        'company_state_code'  => 'KL',       // Kerala
        'company_gstin'       => '32AABCK1234F1Z5',
        'default_gst_bps'     => '1800',     // 18.00%
        'tds_rate_bps'        => '500',      // 5.00% (verify with CA)
        'tds_threshold_paise' => '1500000',  // ₹15,000.00 annual threshold (verify with CA)
        'currency'            => 'INR',
    ];

    public static function ensureDefaults(): void
    {
        foreach (self::DEFAULT_ACCOUNTS as $acc) {
            AccountingAccount::firstOrCreate(['code' => $acc['code']], $acc);
        }
        foreach (self::DEFAULT_SETTINGS as $k => $v) {
            AccountingSetting::firstOrCreate(['key' => $k], ['value' => $v]);
        }
    }

    public static function getSettings(): array
    {
        return \Illuminate\Support\Facades\Cache::remember('kartiora_accounting_settings', 300, function () {
            self::ensureDefaults();
            $rows = AccountingSetting::pluck('value', 'key')->toArray();
            return array_merge(self::DEFAULT_SETTINGS, $rows);
        });
    }

    public static function clearSettingsCache(): void
    {
        \Illuminate\Support\Facades\Cache::forget('kartiora_accounting_settings');
    }

    public static function accountId(string $code): int
    {
        self::ensureDefaults();
        return (int) AccountingAccount::where('code', $code)->value('id');
    }

    public static function isPeriodClosed(string $entryDate): bool
    {
        $ym = substr($entryDate, 0, 7);
        return AccountingPeriod::where('period_ym', $ym)->where('status', 'closed')->exists();
    }

    /**
     * Immutable, append-only double-entry journal posting.
     *
     * @param array<int, array{account_code:string, debit_paise?:int, credit_paise?:int, party_type?:?string, party_id?:?int, memo?:?string}> $lines
     */
    public static function postEntry(
        string $entryDate,
        string $sourceType,
        ?int $sourceId,
        string $description,
        array $lines,
        ?string $idempotencyKey = null,
        string $actorType = 'system',
        ?int $actorId = null,
        ?int $reversesEntryId = null,
        string $currency = 'INR'
    ): array {
        self::ensureDefaults();

        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $existing = AccountingJournalEntry::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return ['ok' => true, 'entry' => $existing, 'duplicate' => true];
            }
        }

        $periodYm = substr($entryDate, 0, 7);
        if (self::isPeriodClosed($entryDate)) {
            return ['ok' => false, 'error' => "Accounting period {$periodYm} is closed. Post a reversing entry in an open period instead."];
        }

        if (count($lines) < 2) {
            return ['ok' => false, 'error' => 'A double-entry journal requires at least 2 lines.'];
        }

        $sumDr = 0;
        $sumCr = 0;
        foreach ($lines as $l) {
            $dr = max(0, (int) ($l['debit_paise'] ?? 0));
            $cr = max(0, (int) ($l['credit_paise'] ?? 0));
            if ($dr > 0 && $cr > 0) {
                return ['ok' => false, 'error' => 'A journal line cannot have both debit and credit.'];
            }
            $sumDr += $dr;
            $sumCr += $cr;
        }

        if ($sumDr <= 0 || $sumDr !== $sumCr) {
            return ['ok' => false, 'error' => "Unbalanced journal entry: Debits ({$sumDr}) must equal Credits ({$sumCr})."];
        }

        return DB::transaction(function () use (
            $entryDate, $periodYm, $sourceType, $sourceId, $description,
            $lines, $idempotencyKey, $actorType, $actorId, $reversesEntryId, $currency
        ) {
            $seq = AccountingJournalEntry::count() + 1;
            $entryNo = 'JE-' . str_replace('-', '', $periodYm) . '-' . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
            while (AccountingJournalEntry::where('entry_no', $entryNo)->exists()) {
                $seq++;
                $entryNo = 'JE-' . str_replace('-', '', $periodYm) . '-' . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
            }

            $entry = AccountingJournalEntry::create([
                'entry_no'          => $entryNo,
                'entry_date'        => $entryDate,
                'period_ym'         => $periodYm,
                'source_type'       => $sourceType,
                'source_id'         => $sourceId,
                'idempotency_key'   => $idempotencyKey,
                'description'       => mb_substr($description, 0, 255),
                'reverses_entry_id' => $reversesEntryId,
                'created_by_type'   => $actorType,
                'created_by_id'     => $actorId,
                'created_at'        => now(),
            ]);

            foreach ($lines as $l) {
                $dr = max(0, (int) ($l['debit_paise'] ?? 0));
                $cr = max(0, (int) ($l['credit_paise'] ?? 0));
                if ($dr === 0 && $cr === 0) continue;

                AccountingJournalLine::create([
                    'journal_entry_id' => $entry->id,
                    'account_id'       => self::accountId($l['account_code']),
                    'party_type'       => $l['party_type'] ?? null,
                    'party_id'         => $l['party_id'] ?? null,
                    'debit_paise'      => $dr,
                    'credit_paise'     => $cr,
                    'currency'         => $currency,
                    'memo'             => isset($l['memo']) ? mb_substr((string) $l['memo'], 0, 255) : null,
                ]);
            }

            return ['ok' => true, 'entry' => $entry, 'duplicate' => false];
        });
    }

    /**
     * Create a reversing journal entry in an open period (never edits/deletes original entry).
     */
    public static function reverseEntry(
        int $originalEntryId,
        string $reason,
        string $reversalDate,
        string $actorType = 'system',
        ?int $actorId = null
    ): array {
        $orig = AccountingJournalEntry::with('lines.account')->find($originalEntryId);
        if (!$orig) {
            return ['ok' => false, 'error' => 'Original journal entry not found.'];
        }
        if (AccountingJournalEntry::where('reverses_entry_id', $orig->id)->exists()) {
            return ['ok' => false, 'error' => 'This journal entry has already been reversed.'];
        }

        $revLines = [];
        foreach ($orig->lines as $line) {
            $revLines[] = [
                'account_code' => $line->account->code,
                'debit_paise'  => (int) $line->credit_paise,
                'credit_paise' => (int) $line->debit_paise,
                'party_type'   => $line->party_type,
                'party_id'     => $line->party_id,
                'memo'         => 'Reversal: ' . $reason,
            ];
        }

        return self::postEntry(
            $reversalDate,
            'reversal',
            $orig->id,
            "Reversal of {$orig->entry_no}: {$reason}",
            $revLines,
            'rev-' . $orig->id,
            $actorType,
            $actorId,
            $orig->id
        );
    }

    /**
     * Refund/chargeback handler: reverses commission_ledger across the entire upline chain
     * AND posts a balanced reversing journal entry.
     */
    public static function handleOrderRefundReversal(
        int $orderId,
        string $reason,
        string $actorType = 'system',
        ?int $actorId = null,
        ?string $ip = null
    ): array {
        $rows = DB::table('commission_ledger')
            ->where('order_id', $orderId)
            ->where('status', '!=', 'reversed')
            ->get();

        if ($rows->isEmpty()) {
            return ['ok' => false, 'error' => 'No active commission rows found for order #' . $orderId];
        }

        $totalPaise = (int) $rows->sum('amount_paise');
        $lines = [];
        foreach ($rows as $r) {
            $lines[] = [
                'account_code' => '2000', // Debit Commissions Payable (reduce liability)
                'debit_paise'  => (int) $r->amount_paise,
                'credit_paise' => 0,
                'party_type'   => $r->reseller_id ? 'reseller' : null,
                'party_id'     => $r->reseller_id ? (int) $r->reseller_id : null,
                'memo'         => "Commission reversal for Order #{$orderId}",
            ];
        }
        $lines[] = [
            'account_code' => '5100', // Credit Refunds & Reversals (offset expense)
            'debit_paise'  => 0,
            'credit_paise' => $totalPaise,
            'memo'         => "Refund/chargeback reversal for Order #{$orderId}: {$reason}",
        ];

        $je = self::postEntry(
            now()->toDateString(),
            'refund',
            $orderId,
            "Refund/Chargeback commission reversal — Order #{$orderId}: {$reason}",
            $lines,
            'refund-comm-order-' . $orderId,
            $actorType,
            $actorId
        );

        if (!$je['ok']) {
            return $je;
        }

        CommissionService::reverseForOrder($orderId, $reason);

        self::logAudit($actorType, $actorId, null, 'refund_commission_reversal', 'order', $orderId, [
            'reversed_rows' => $rows->count(),
            'total_paise'   => $totalPaise,
        ], ['journal_entry_id' => $je['entry']->id, 'reason' => $reason], $ip);

        return ['ok' => true, 'reversed_count' => $rows->count(), 'total_paise' => $totalPaise, 'entry' => $je['entry']];
    }

    public static function logAudit(
        string $actorType,
        ?int $actorId,
        ?string $actorRole,
        string $action,
        ?string $targetType = null,
        ?int $targetId = null,
        ?array $before = null,
        ?array $after = null,
        ?string $ip = null
    ): void {
        AccountingAuditLog::create([
            'actor_type'  => $actorType,
            'actor_id'    => $actorId,
            'actor_role'  => $actorRole,
            'action'      => $action,
            'target_type' => $targetType,
            'target_id'   => $targetId,
            'before_json' => $before,
            'after_json'  => $after,
            'ip'          => $ip,
            'created_at'  => now(),
        ]);
    }
}
