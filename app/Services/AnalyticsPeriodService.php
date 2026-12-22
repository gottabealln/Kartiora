<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AnalyticsPeriodService
{
    /**
     * Build Daily (14d), Weekly (12w), Monthly (12m), and Yearly (5y) analytics for orders.
     * Pass $vendorId for a single seller store, $vendorIds for a subset, or both null for platform-wide.
     */
    public static function forOrders(?int $vendorId = null, ?array $vendorIds = null): array
    {
        $rows = [];
        if (Schema::hasTable('orders')) {
            $since = now()->subYears(5)->startOfYear();
            $q = DB::table('orders')
                ->select('created_at', 'total_amount')
                ->where('created_at', '>=', $since);

            if ($vendorId !== null) {
                if ($vendorId <= 0) {
                    return self::bucketRows([]);
                }
                $q->where('vendor_id', $vendorId);
            } elseif (is_array($vendorIds)) {
                if (empty($vendorIds)) {
                    return self::bucketRows([]);
                }
                $q->whereIn('vendor_id', $vendorIds);
            }

            foreach ($q->get() as $r) {
                $rows[] = [
                    'ts'     => (string) ($r->created_at ?? ''),
                    'amount' => (float) ($r->total_amount ?? 0),
                ];
            }
        }

        return self::bucketRows($rows);
    }

    /**
     * Build Daily / Weekly / Monthly / Yearly analytics for a Channel Partner's overview
     * (combining enrolled customer sales + commission ledger earnings).
     */
    public static function forResellerOverview(int $resellerId): array
    {
        $rows = [];
        $since = now()->subYears(5)->startOfYear();

        if (Schema::hasTable('reseller_customers')) {
            $cRows = DB::table('reseller_customers')
                ->select('created_at', 'selling_price')
                ->where('reseller_id', $resellerId)
                ->where('created_at', '>=', $since)
                ->get();
            foreach ($cRows as $r) {
                $rows[] = [
                    'ts'     => (string) ($r->created_at ?? ''),
                    'amount' => (float) ($r->selling_price ?? 0),
                ];
            }
        }

        if (Schema::hasTable('commission_ledger')) {
            $lRows = DB::table('commission_ledger')
                ->select('created_at', 'amount_paise')
                ->where('reseller_id', $resellerId)
                ->where('created_at', '>=', $since)
                ->get();
            foreach ($lRows as $r) {
                $rows[] = [
                    'ts'     => (string) ($r->created_at ?? ''),
                    'amount' => ((float) ($r->amount_paise ?? 0)) / 100.0,
                ];
            }
        }

        return self::bucketRows($rows);
    }

    /**
     * Build Daily / Weekly / Monthly / Yearly analytics for a Channel Partner's commission ledger.
     */
    public static function forResellerCommissions(int $resellerId): array
    {
        $rows = [];
        $since = now()->subYears(5)->startOfYear();

        if (Schema::hasTable('commission_ledger')) {
            $lRows = DB::table('commission_ledger')
                ->select('created_at', 'amount_paise')
                ->where('reseller_id', $resellerId)
                ->where('created_at', '>=', $since)
                ->get();
            foreach ($lRows as $r) {
                $rows[] = [
                    'ts'     => (string) ($r->created_at ?? ''),
                    'amount' => ((float) ($r->amount_paise ?? 0)) / 100.0,
                ];
            }
        }

        return self::bucketRows($rows);
    }

    /**
     * Aggregate raw [ts, amount] rows into Daily, Weekly, Monthly, and Yearly series.
     */
    private static function bucketRows(array $rows): array
    {
        $now = now();

        // 1. Daily: last 14 days
        $dailyKeys = [];
        $dailyLabels = [];
        $dailyRev = [];
        $dailyCnt = [];
        for ($i = 13; $i >= 0; $i--) {
            $d = $now->copy()->subDays($i);
            $k = $d->format('Y-m-d');
            $dailyKeys[$k] = count($dailyLabels);
            $dailyLabels[] = $d->format('d M');
            $dailyRev[] = 0.0;
            $dailyCnt[] = 0;
        }

        // 2. Weekly: last 12 weeks (ISO week)
        $weeklyKeys = [];
        $weeklyLabels = [];
        $weeklyRev = [];
        $weeklyCnt = [];
        for ($i = 11; $i >= 0; $i--) {
            $w = $now->copy()->startOfWeek()->subWeeks($i);
            $k = $w->format('o-W');
            $weeklyKeys[$k] = count($weeklyLabels);
            $weeklyLabels[] = $w->format('d M');
            $weeklyRev[] = 0.0;
            $weeklyCnt[] = 0;
        }

        // 3. Monthly: last 12 months
        $monthlyKeys = [];
        $monthlyLabels = [];
        $monthlyRev = [];
        $monthlyCnt = [];
        for ($i = 11; $i >= 0; $i--) {
            $m = $now->copy()->startOfMonth()->subMonths($i);
            $k = $m->format('Y-m');
            $monthlyKeys[$k] = count($monthlyLabels);
            $monthlyLabels[] = $m->format('M y');
            $monthlyRev[] = 0.0;
            $monthlyCnt[] = 0;
        }

        // 4. Yearly: last 5 years
        $yearlyKeys = [];
        $yearlyLabels = [];
        $yearlyRev = [];
        $yearlyCnt = [];
        for ($i = 4; $i >= 0; $i--) {
            $y = $now->copy()->startOfYear()->subYears($i);
            $k = $y->format('Y');
            $yearlyKeys[$k] = count($yearlyLabels);
            $yearlyLabels[] = $k;
            $yearlyRev[] = 0.0;
            $yearlyCnt[] = 0;
        }

        foreach ($rows as $r) {
            if (empty($r['ts'])) {
                continue;
            }
            try {
                $dt = Carbon::parse($r['ts']);
            } catch (\Throwable $e) {
                continue;
            }
            $amt = (float) ($r['amount'] ?? 0);

            $dk = $dt->format('Y-m-d');
            if (isset($dailyKeys[$dk])) {
                $idx = $dailyKeys[$dk];
                $dailyRev[$idx] = round($dailyRev[$idx] + $amt, 2);
                $dailyCnt[$idx]++;
            }

            $wk = $dt->format('o-W');
            if (isset($weeklyKeys[$wk])) {
                $idx = $weeklyKeys[$wk];
                $weeklyRev[$idx] = round($weeklyRev[$idx] + $amt, 2);
                $weeklyCnt[$idx]++;
            }

            $mk = $dt->format('Y-m');
            if (isset($monthlyKeys[$mk])) {
                $idx = $monthlyKeys[$mk];
                $monthlyRev[$idx] = round($monthlyRev[$idx] + $amt, 2);
                $monthlyCnt[$idx]++;
            }

            $yk = $dt->format('Y');
            if (isset($yearlyKeys[$yk])) {
                $idx = $yearlyKeys[$yk];
                $yearlyRev[$idx] = round($yearlyRev[$idx] + $amt, 2);
                $yearlyCnt[$idx]++;
            }
        }

        $pack = static function (string $title, array $labels, array $rev, array $cnt): array {
            $totRev = round(array_sum($rev), 2);
            $totCnt = array_sum($cnt);
            return [
                'title'         => $title,
                'labels'        => $labels,
                'revenue'       => $rev,
                'count'         => $cnt,
                'total_revenue' => $totRev,
                'total_count'   => $totCnt,
                'avg_value'     => $totCnt > 0 ? round($totRev / $totCnt, 2) : 0.0,
            ];
        };

        return [
            'daily'   => $pack('Daily · Last 14 Days', $dailyLabels, $dailyRev, $dailyCnt),
            'weekly'  => $pack('Weekly · Last 12 Weeks', $weeklyLabels, $weeklyRev, $weeklyCnt),
            'monthly' => $pack('Monthly · Last 12 Months', $monthlyLabels, $monthlyRev, $monthlyCnt),
            'yearly'  => $pack('Yearly · Last 5 Years', $yearlyLabels, $yearlyRev, $yearlyCnt),
        ];
    }
}
