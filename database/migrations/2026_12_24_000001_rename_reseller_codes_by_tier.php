<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('resellers')) {
            return;
        }

        $tierLevels = Schema::hasTable('tiers')
            ? DB::table('tiers')->pluck('level', 'id')->all()
            : [];

        $resellers = DB::table('resellers')
            ->select('id', 'reseller_code', 'tier_id', 'level_type')
            ->orderBy('id')
            ->get();

        // Track highest existing sequential numbers for A-, KCP-, KBA-
        $counters = ['A' => 0, 'KCP' => 0, 'KBA' => 0];
        $used     = [];

        foreach ($resellers as $r) {
            $code = (string) ($r->reseller_code ?? '');
            $used[strtoupper($code)] = true;
            if (preg_match('/^(A|KCP|KBA)-(\d+)$/i', $code, $m)) {
                $p = strtoupper($m[1]);
                $n = (int) $m[2];
                if ($n > $counters[$p]) {
                    $counters[$p] = $n;
                }
            }
        }

        foreach ($resellers as $r) {
            $code = (string) ($r->reseller_code ?? '');
            // Skip codes that already follow A-XX, KCP-XX, or KBA-XX
            if (preg_match('/^(A|KCP|KBA)-\d+$/i', $code)) {
                continue;
            }

            $level = null;
            if (!empty($r->tier_id) && isset($tierLevels[$r->tier_id])) {
                $level = (int) $tierLevels[$r->tier_id];
            } else {
                $lt = strtolower((string) ($r->level_type ?? ''));
                if ($lt === 'master' || str_contains($lt, 'a_tier')) {
                    $level = 1;
                } elseif ($lt === 'sub' || str_contains($lt, 'b_tier')) {
                    $level = 2;
                } else {
                    $level = 3;
                }
            }

            $prefix = match ($level) {
                1       => 'A',
                2       => 'KCP',
                3       => 'KBA',
                default => 'KCP',
            };

            do {
                $counters[$prefix]++;
                $newCode = $prefix . '-' . str_pad((string) $counters[$prefix], 2, '0', STR_PAD_LEFT);
            } while (isset($used[$newCode]));

            $used[$newCode] = true;

            DB::table('resellers')
                ->where('id', $r->id)
                ->update(['reseller_code' => $newCode]);
        }
    }

    public function down(): void
    {
        // Irreversible code format rename
    }
};
