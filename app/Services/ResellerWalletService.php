<?php

namespace App\Services;

use App\Models\Reseller;
use App\Models\ResellerWalletTxn;
use Illuminate\Support\Facades\DB;

class ResellerWalletService
{
    public static function generateTxnCode(): string
    {
        return 'WLT-' . date('Y') . '-' . random_int(1000, 9999);
    }

    /**
     * Immutable insert-only wallet ledger operation with DB transaction + row lock.
     * Enforces minimum wallet balance rule on debits.
     */
    public static function recordTransaction(
        int $resellerId,
        string $txnType,
        float $amount,
        string $description,
        ?int $relatedCustomerId = null,
        string $createdBy = 'system',
        bool $enforceMinBalance = false
    ): array {
        $amount = round(abs($amount), 2);
        if ($amount <= 0) {
            return ['ok' => false, 'error' => 'Amount must be greater than zero.'];
        }

        return DB::transaction(function () use ($resellerId, $txnType, $amount, $description, $relatedCustomerId, $createdBy, $enforceMinBalance) {
            $reseller = Reseller::where('id', $resellerId)->lockForUpdate()->first();
            if (!$reseller) {
                return ['ok' => false, 'error' => 'Reseller not found.'];
            }

            $currentBal = round((float) $reseller->wallet_balance, 2);
            $minBal     = round((float) ($reseller->min_wallet_balance ?: 1000.0), 2);

            if ($txnType === 'debit') {
                if ($enforceMinBalance && $currentBal < $minBal) {
                    return ['ok' => false, 'error' => 'Wallet balance is below the minimum required ₹' . number_format($minBal, 2) . '.'];
                }
                if ($currentBal < $amount) {
                    return ['ok' => false, 'error' => 'Insufficient wallet balance.'];
                }
                $newBal = round($currentBal - $amount, 2);
            } else {
                $newBal = round($currentBal + $amount, 2);
            }

            $reseller->wallet_balance = $newBal;
            $reseller->save();

            $txnCode = self::generateTxnCode();
            $txn = ResellerWalletTxn::create([
                'txn_code'            => $txnCode,
                'reseller_id'         => $resellerId,
                'txn_type'            => $txnType,
                'amount'              => $amount,
                'balance_after'       => $newBal,
                'description'         => $description,
                'related_customer_id' => $relatedCustomerId,
                'created_by'          => $createdBy,
            ]);

            return [
                'ok'            => true,
                'txn_code'      => $txnCode,
                'txn_id'        => $txn->id,
                'balance_after' => $newBal,
            ];
        });
    }
}
