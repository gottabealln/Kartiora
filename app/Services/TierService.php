<?php

namespace App\Services;

use App\Models\HierarchyAuditLog;
use App\Models\Tier;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TierService
{
    public const SETTINGS_CACHE_KEY = 'kartiora_hierarchy_settings_v1';

    public static function getSettings(): array
    {
        $defaults = [
            'unused_share_rule'         => 'seller_keeps', // seller_keeps | immediate_upline | kartiora
            'resellers_can_recruit'     => false,
            'require_reseller_approval' => false,
            'default_profit_margin_pct' => 20.0,
        ];

        $stored = Cache::get(self::SETTINGS_CACHE_KEY, []);
        return array_merge($defaults, is_array($stored) ? $stored : []);
    }

    public static function saveSettings(array $input, string $actorType = 'superadmin', ?int $actorId = null, ?string $ip = null): array
    {
        $old = self::getSettings();
        $rule = in_array($input['unused_share_rule'] ?? '', ['seller_keeps', 'immediate_upline', 'kartiora'], true)
            ? $input['unused_share_rule']
            : $old['unused_share_rule'];

        $new = [
            'unused_share_rule'         => $rule,
            'resellers_can_recruit'     => !empty($input['resellers_can_recruit']),
            'require_reseller_approval' => !empty($input['require_reseller_approval']),
            'default_profit_margin_pct' => max(1.0, min(100.0, (float) ($input['default_profit_margin_pct'] ?? $old['default_profit_margin_pct']))),
        ];

        Cache::forever(self::SETTINGS_CACHE_KEY, $new);

        HierarchyAuditLog::create([
            'actor_type'  => $actorType,
            'actor_id'    => $actorId,
            'action'      => 'update_hierarchy_settings',
            'target_type' => 'settings',
            'target_id'   => null,
            'old_values'  => $old,
            'new_values'  => $new,
            'ip'          => $ip,
        ]);

        return $new;
    }

    public static function activeTiers()
    {
        return Tier::where('active', true)->orderBy('level')->get();
    }

    public static function nextChildTier(Tier $parentTier): ?Tier
    {
        return Tier::where('active', true)
            ->where('level', '>', $parentTier->level)
            ->orderBy('level')
            ->first();
    }

    /**
     * Validate and save tier names, percentages, max_children, and active flags.
     * Enforces that active tier share_percent (including Kartiora level 0) sums to EXACTLY 100.00.
     */
    public static function saveTiers(array $rows, string $actorType = 'superadmin', ?int $actorId = null, ?string $ip = null): array
    {
        $sum = 0.0;
        $hasRoot = false;
        foreach ($rows as $r) {
            $active = !empty($r['active']);
            $level  = (int) ($r['level'] ?? 0);
            $pct    = round((float) ($r['share_percent'] ?? 0), 2);
            if ($pct < 0 || $pct > 100) {
                return ['ok' => false, 'error' => 'Tier share percentage must be between 0 and 100.'];
            }
            if ($level === 0) {
                $hasRoot = true;
                if (!$active) {
                    return ['ok' => false, 'error' => 'Kartiora (level 0) must remain active.'];
                }
            }
            if ($active) {
                $sum += $pct;
            }
        }

        if (!$hasRoot) {
            return ['ok' => false, 'error' => 'Kartiora root tier (level 0) is required.'];
        }

        if (abs(round($sum, 2) - 100.00) > 0.001) {
            return ['ok' => false, 'error' => 'Active tier percentages (including Kartiora) must sum to exactly 100%. Current sum: ' . number_format($sum, 2) . '%.'];
        }

        $oldSnapshot = Tier::orderBy('level')->get()->toArray();

        DB::transaction(function () use ($rows) {
            foreach ($rows as $r) {
                $maxCh = isset($r['max_children']) && $r['max_children'] !== '' && $r['max_children'] !== null
                    ? max(1, (int) $r['max_children'])
                    : null;

                Tier::updateOrCreate(
                    ['level' => (int) $r['level']],
                    [
                        'name'          => trim((string) ($r['name'] ?? ('Tier ' . $r['level']))),
                        'share_percent' => round((float) $r['share_percent'], 2),
                        'max_children'  => $maxCh,
                        'active'        => !empty($r['active']),
                    ]
                );
            }
        });

        HierarchyAuditLog::create([
            'actor_type'  => $actorType,
            'actor_id'    => $actorId,
            'action'      => 'update_tiers',
            'target_type' => 'tier',
            'target_id'   => null,
            'old_values'  => $oldSnapshot,
            'new_values'  => Tier::orderBy('level')->get()->toArray(),
            'ip'          => $ip,
        ]);

        return ['ok' => true];
    }
}
