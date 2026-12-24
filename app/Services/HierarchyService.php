<?php

namespace App\Services;

use App\Models\HierarchyAuditLog;
use App\Models\Reseller;
use App\Models\Tier;
use Illuminate\Support\Facades\DB;

class HierarchyService
{
    /**
     * Insert closure table rows for a newly created reseller.
     */
    public static function syncClosureForNewReseller(int $resellerId, ?int $parentId): void
    {
        DB::table('reseller_closure')->insertOrIgnore([
            'ancestor_id'   => $resellerId,
            'descendant_id' => $resellerId,
            'depth'         => 0,
        ]);

        if ($parentId) {
            $ancestors = DB::table('reseller_closure')
                ->where('descendant_id', $parentId)
                ->get();

            $rows = [];
            foreach ($ancestors as $a) {
                $rows[] = [
                    'ancestor_id'   => (int) $a->ancestor_id,
                    'descendant_id' => $resellerId,
                    'depth'         => ((int) $a->depth) + 1,
                ];
            }
            if (!empty($rows)) {
                DB::table('reseller_closure')->insertOrIgnore($rows);
            }
        }
    }

    /**
     * Rebuild closure table rows for all existing resellers (idempotent utility).
     */
    public static function rebuildAllClosures(): void
    {
        DB::transaction(function () {
            DB::table('reseller_closure')->delete();
            $all = Reseller::orderBy('id')->get();
            foreach ($all as $r) {
                self::syncClosureForNewReseller((int) $r->id, $r->parent_reseller_id ? (int) $r->parent_reseller_id : null);
            }
        });
    }

    /**
     * Create a reseller with strict tier-level parent validation, max_children check, closure sync, and audit log.
     */
    public static function createReseller(array $attrs, string $actorType = 'superadmin', ?int $actorId = null, ?string $ip = null): array
    {
        $tier = Tier::where('id', (int) ($attrs['tier_id'] ?? 0))->where('active', true)->first();
        if (!$tier || $tier->level < 1) {
            return ['ok' => false, 'error' => 'Invalid or inactive tier selected.'];
        }

        $parentId = !empty($attrs['parent_reseller_id']) ? (int) $attrs['parent_reseller_id'] : null;

        if ($tier->level === 1) {
            if ($parentId !== null) {
                return ['ok' => false, 'error' => 'Top-level resellers (level 1) report directly to Kartiora and cannot have a reseller parent.'];
            }
        } else {
            if (!$parentId) {
                return ['ok' => false, 'error' => 'A parent reseller is required for ' . $tier->name . '.'];
            }
            $parent = Reseller::find($parentId);
            if (!$parent) {
                return ['ok' => false, 'error' => 'Parent reseller not found.'];
            }
            $parentTier = Tier::find((int) $parent->tier_id);
            if (!$parentTier || $parentTier->level !== ($tier->level - 1)) {
                return ['ok' => false, 'error' => 'Parent must be exactly one tier level above ' . $tier->name . '.'];
            }
            if ($parentTier->max_children !== null) {
                $childCount = Reseller::where('parent_reseller_id', $parent->id)->count();
                if ($childCount >= $parentTier->max_children) {
                    return ['ok' => false, 'error' => 'Parent reseller has reached the maximum allowed direct children (' . $parentTier->max_children . ').'];
                }
            }
        }

        $reseller = DB::transaction(function () use ($attrs, $tier, $parentId, $actorType, $actorId, $ip) {
            $code = $attrs['reseller_code'] ?? ResellerHelperService::generateUniqueResellerCode((int) $tier->level);
            $created = Reseller::create([
                'reseller_code'      => $code,
                'parent_reseller_id' => $parentId,
                'tier_id'            => $tier->id,
                'level_type'         => strtolower(str_replace(' ', '_', $tier->name)),
                'name'               => trim((string) $attrs['name']),
                'business_name'      => trim((string) ($attrs['business_name'] ?? $attrs['name'])),
                'email'              => strtolower(trim((string) $attrs['email'])),
                'password_hash'      => $attrs['password_hash'],
                'phone'              => trim((string) ($attrs['phone'] ?? '')),
                'wallet_balance'     => (float) ($attrs['wallet_balance'] ?? 0),
                'min_wallet_balance' => (float) ($attrs['min_wallet_balance'] ?? 1000),
                'kartiora_share_pct' => (float) ($attrs['kartiora_share_pct'] ?? 10),
                'status'             => $attrs['status'] ?? 'active',
                'joined_at'          => now(),
            ]);

            self::syncClosureForNewReseller((int) $created->id, $parentId);

            HierarchyAuditLog::create([
                'actor_type'  => $actorType,
                'actor_id'    => $actorId,
                'action'      => 'create_reseller',
                'target_type' => 'reseller',
                'target_id'   => $created->id,
                'old_values'  => null,
                'new_values'  => ['tier_id' => $tier->id, 'parent_reseller_id' => $parentId, 'status' => $created->status],
                'ip'          => $ip,
            ]);

            return $created;
        });

        return ['ok' => true, 'reseller' => $reseller];
    }

    /**
     * Move a reseller to a new parent (only Kartiora/Super Admin), preventing cycles and preserving ledger history.
     */
    public static function moveReseller(int $resellerId, ?int $newParentId, string $actorType = 'superadmin', ?int $actorId = null, ?string $ip = null): array
    {
        $reseller = Reseller::find($resellerId);
        if (!$reseller) {
            return ['ok' => false, 'error' => 'Reseller not found.'];
        }

        $tier = Tier::find((int) $reseller->tier_id);
        if (!$tier) {
            return ['ok' => false, 'error' => 'Reseller tier not found.'];
        }

        if ($tier->level === 1) {
            if ($newParentId !== null) {
                return ['ok' => false, 'error' => 'Level 1 resellers cannot be moved under another reseller.'];
            }
        } else {
            if (!$newParentId || $newParentId === $resellerId) {
                return ['ok' => false, 'error' => 'Invalid target parent reseller.'];
            }
            // Prevent cycle: newParent cannot be inside reseller's own subtree
            if (self::isInSubtree($resellerId, $newParentId)) {
                return ['ok' => false, 'error' => 'Cannot move a reseller under its own downline (cycle prevented).'];
            }
            $newParent = Reseller::find($newParentId);
            if (!$newParent) {
                return ['ok' => false, 'error' => 'Target parent reseller not found.'];
            }
            $newParentTier = Tier::find((int) $newParent->tier_id);
            if (!$newParentTier || $newParentTier->level !== ($tier->level - 1)) {
                return ['ok' => false, 'error' => 'Target parent must be exactly one tier level above ' . $tier->name . '.'];
            }
        }

        $oldParentId = $reseller->parent_reseller_id ? (int) $reseller->parent_reseller_id : null;

        DB::transaction(function () use ($reseller, $resellerId, $oldParentId, $newParentId, $actorType, $actorId, $ip) {
            $subtreeIds = self::getSubtreeIds($resellerId);

            // Detach subtree from old ancestors outside the subtree
            DB::table('reseller_closure')
                ->whereIn('descendant_id', $subtreeIds)
                ->whereNotIn('ancestor_id', $subtreeIds)
                ->delete();

            // Attach subtree under new parent's ancestors
            if ($newParentId) {
                $newAncestors = DB::table('reseller_closure')->where('descendant_id', $newParentId)->get();
                $subNodes     = DB::table('reseller_closure')->where('ancestor_id', $resellerId)->get();
                $inserts      = [];
                foreach ($newAncestors as $anc) {
                    foreach ($subNodes as $sub) {
                        $inserts[] = [
                            'ancestor_id'   => (int) $anc->ancestor_id,
                            'descendant_id' => (int) $sub->descendant_id,
                            'depth'         => (int) $anc->depth + (int) $sub->depth + 1,
                        ];
                    }
                }
                if (!empty($inserts)) {
                    DB::table('reseller_closure')->insertOrIgnore($inserts);
                }
            }

            $reseller->parent_reseller_id = $newParentId;
            $reseller->save();

            HierarchyAuditLog::create([
                'actor_type'  => $actorType,
                'actor_id'    => $actorId,
                'action'      => 'move_reseller',
                'target_type' => 'reseller',
                'target_id'   => $resellerId,
                'old_values'  => ['parent_reseller_id' => $oldParentId],
                'new_values'  => ['parent_reseller_id' => $newParentId],
                'ip'          => $ip,
            ]);
        });

        return ['ok' => true];
    }

    /**
     * Return all reseller IDs in a reseller's subtree (including self).
     */
    public static function getSubtreeIds(int $resellerId): array
    {
        $ids = DB::table('reseller_closure')
            ->where('ancestor_id', $resellerId)
            ->pluck('descendant_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (!in_array($resellerId, $ids, true)) {
            $ids[] = $resellerId;
        }
        return $ids;
    }

    /**
     * Strict server-side check: is $targetResellerId inside $viewerResellerId's subtree (or self)?
     */
    public static function isInSubtree(int $viewerResellerId, int $targetResellerId): bool
    {
        if ($viewerResellerId === $targetResellerId) {
            return true;
        }
        return DB::table('reseller_closure')
            ->where('ancestor_id', $viewerResellerId)
            ->where('descendant_id', $targetResellerId)
            ->exists();
    }

    /**
     * Return upline chain from selling reseller up to level 1 (ordered by depth asc: self first, then parent, etc.).
     */
    public static function getUplineChain(int $resellerId): array
    {
        return DB::table('reseller_closure as rc')
            ->join('resellers as r', 'r.id', '=', 'rc.ancestor_id')
            ->leftJoin('tiers as t', 't.id', '=', 'r.tier_id')
            ->select('r.id as reseller_id', 'r.tier_id', 't.level as tier_level', 't.share_percent', 'rc.depth')
            ->where('rc.descendant_id', $resellerId)
            ->orderBy('rc.depth')
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();
    }
}
