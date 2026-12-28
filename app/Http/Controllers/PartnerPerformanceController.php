<?php

namespace App\Http\Controllers;

use App\Models\HierarchyAuditLog;
use App\Models\Reseller;
use App\Models\Tier;
use App\Services\PartnerTargetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PartnerPerformanceController extends Controller
{
    private function currentReseller(): ?Reseller
    {
        if (session('superadmin_auth') && session('superadmin_impersonating_reseller_id')) {
            $imp = Reseller::find((int) session('superadmin_impersonating_reseller_id'));
            if ($imp) {
                return $imp;
            }
        }
        if (Auth::guard('reseller')->check()) {
            return Auth::guard('reseller')->user();
        }
        if (Auth::guard('reseller_staff')->check()) {
            $staff = Auth::guard('reseller_staff')->user();
            return Reseller::find((int) $staff->reseller_id);
        }
        return null;
    }

    /**
     * Collect all strictly-downline reseller IDs (excluding $rootId itself).
     *
     * @return array<int, int>
     */
    private function getDownlineIds(int $rootId): array
    {
        $all = Reseller::select('id', 'parent_reseller_id')->get();
        $childrenMap = [];
        foreach ($all as $row) {
            $pid = (int) ($row->parent_reseller_id ?? 0);
            $childrenMap[$pid][] = (int) $row->id;
        }

        $result = [];
        $queue  = $childrenMap[$rootId] ?? [];
        $seen   = [$rootId => true];

        while (!empty($queue)) {
            $curr = array_shift($queue);
            if (isset($seen[$curr])) {
                continue;
            }
            $seen[$curr] = true;
            $result[]    = $curr;
            foreach ($childrenMap[$curr] ?? [] as $childId) {
                if (!isset($seen[$childId])) {
                    $queue[] = $childId;
                }
            }
        }

        return $result;
    }

    /**
     * Build tree-wise performance rankings (top performers, needs attention, grouped by tier & parent branch).
     */
    private function buildPerformanceData(array $resellerIds): array
    {
        if (empty($resellerIds)) {
            return [
                'rows'            => [],
                'treeGroups'      => [],
                'topPerformers'   => [],
                'needsAttention'  => [],
                'totalPartners'   => 0,
                'activeCount'     => 0,
                'suspendedCount'  => 0,
            ];
        }

        $partners = Reseller::whereIn('resellers.id', $resellerIds)
            ->leftJoin('tiers as t', 't.id', '=', 'resellers.tier_id')
            ->leftJoin('resellers as p', 'p.id', '=', 'resellers.parent_reseller_id')
            ->select(
                'resellers.*',
                't.name as tier_name',
                't.level as tier_level',
                'p.name as parent_name',
                'p.business_name as parent_business_name',
                'p.reseller_code as parent_code'
            )
            ->orderBy('t.level')
            ->orderBy('resellers.id')
            ->get();

        $rows = [];
        $activeCount = 0;
        $suspendedCount = 0;

        foreach ($partners as $partner) {
            $progress = PartnerTargetService::getTargetProgress((int) $partner->id);
            $sales    = (int) ($progress['team_sales'] ?? 0);
            $revenue  = (float) ($progress['team_revenue'] ?? 0);
            $tSales   = (int) ($progress['target_sales'] ?? 0);
            $tRev     = (float) ($progress['target_revenue'] ?? 0);
            $salesPct = (float) ($progress['sales_pct'] ?? 0);
            $revPct   = (float) ($progress['revenue_pct'] ?? 0);

            // Composite achievement score (if targets exist, average of sales/rev %, else based on sales)
            $hasTarget = ($tSales > 0 || $tRev > 0);
            $score = $hasTarget
                ? round(($tSales > 0 && $tRev > 0) ? (($salesPct + $revPct) / 2) : ($tSales > 0 ? $salesPct : $revPct), 1)
                : ($sales > 0 ? min(100.0, $sales * 10.0) : 0.0);

            $status = (string) ($partner->status ?? 'active');
            if ($status === 'active') {
                $activeCount++;
            } elseif ($status === 'suspended') {
                $suspendedCount++;
            }

            $tierLevel = (int) ($partner->tier_level ?? 99);
            $tierName  = (string) ($partner->tier_name ?: ($tierLevel === 1 ? 'A Tier' : ($tierLevel === 2 ? 'Channel Partner' : 'Business Associate')));

            $rows[] = [
                'id'            => (int) $partner->id,
                'name'          => (string) $partner->name,
                'business_name' => (string) ($partner->business_name ?: $partner->name),
                'email'         => (string) $partner->email,
                'code'          => (string) $partner->reseller_code,
                'status'        => $status,
                'tier_level'    => $tierLevel,
                'tier_name'     => $tierName,
                'parent_label'  => $partner->parent_name
                    ? ($partner->parent_business_name ?: $partner->parent_name) . ' (' . $partner->parent_code . ')'
                    : 'Kartiora (Root)',
                'team_sales'    => $sales,
                'target_sales'  => $tSales,
                'sales_pct'     => $salesPct,
                'team_revenue'  => $revenue,
                'target_revenue'=> $tRev,
                'revenue_pct'   => $revPct,
                'score'         => $score,
                'has_target'    => $hasTarget,
                'needs_attention' => ($status === 'active') && ($sales === 0 || ($hasTarget && $score < 50)),
            ];
        }

        // Top performers (sorted highest score -> highest revenue -> highest sales)
        $sortedTop = $rows;
        usort($sortedTop, function ($a, $b) {
            return [$b['score'], $b['team_revenue'], $b['team_sales']]
                <=> [$a['score'], $a['team_revenue'], $a['team_sales']];
        });
        $topPerformers = array_slice(array_values(array_filter($sortedTop, fn ($r) => $r['status'] === 'active')), 0, 5);

        // Least performing / Needs attention (sorted lowest score -> lowest sales -> lowest revenue)
        $sortedLow = $rows;
        usort($sortedLow, function ($a, $b) {
            return [$a['score'], $a['team_sales'], $a['team_revenue']]
                <=> [$b['score'], $b['team_sales'], $b['team_revenue']];
        });
        $needsAttention = array_slice(array_values(array_filter($sortedLow, fn ($r) => $r['needs_attention'])), 0, 10);
        if (empty($needsAttention) && !empty($sortedLow)) {
            $needsAttention = array_slice(array_values(array_filter($sortedLow, fn ($r) => $r['status'] === 'active')), 0, 5);
        }

        // Categorize tree-wise by tier level (sorted by performance within each tier)
        $treeGroups = [];
        foreach ($sortedTop as $r) {
            $key = $r['tier_level'] . ':' . $r['tier_name'];
            if (!isset($treeGroups[$key])) {
                $treeGroups[$key] = [
                    'tier_level' => $r['tier_level'],
                    'tier_name'  => $r['tier_name'],
                    'top'        => null,
                    'least'      => null,
                    'members'    => [],
                ];
            }
            $treeGroups[$key]['members'][] = $r;
        }
        ksort($treeGroups);

        foreach ($treeGroups as &$grp) {
            $activeMembers = array_values(array_filter($grp['members'], fn ($m) => $m['status'] === 'active'));
            if (!empty($activeMembers)) {
                $grp['top']   = $activeMembers[0];
                $grp['least'] = $activeMembers[count($activeMembers) - 1];
            }
        }
        unset($grp);

        return [
            'rows'           => $sortedTop,
            'treeGroups'     => array_values($treeGroups),
            'topPerformers'  => $topPerformers,
            'needsAttention' => $needsAttention,
            'totalPartners'  => count($rows),
            'activeCount'    => $activeCount,
            'suspendedCount' => $suspendedCount,
        ];
    }

    public function resellerIndex(Request $request)
    {
        $me = $this->currentReseller();
        if (!$me) {
            return redirect(ResellerAuthController::loginPath($request));
        }

        $downlineIds = $this->getDownlineIds((int) $me->id);
        $data        = $this->buildPerformanceData($downlineIds);
        $myTier      = $me->tier_id ? Tier::find((int) $me->tier_id) : null;

        return view('reseller.performance', array_merge($data, [
            'isSuperAdmin' => false,
            'canRevoke'    => !Auth::guard('reseller_staff')->check(),
            'me'           => $me,
            'myTier'       => $myTier,
            'actionBase'   => '/cptr/performance',
            'backUrl'      => '/cptr/overview',
            'backLabel'    => 'Back to Dashboard',
            'flash'        => session('rs_flash'),
        ]));
    }

    public function resellerRevoke(Request $request, int $id)
    {
        $me = $this->currentReseller();
        if (!$me || Auth::guard('reseller_staff')->check()) {
            abort(403, 'Only the partner account owner can revoke downline access.');
        }

        $downlineIds = $this->getDownlineIds((int) $me->id);
        if (!in_array($id, $downlineIds, true)) {
            abort(403, 'You can only revoke access for partners in your own downline.');
        }

        $target = Reseller::findOrFail($id);
        $oldStatus = $target->status;
        $target->status = 'suspended';
        $target->save();

        HierarchyAuditLog::create([
            'actor_type'  => 'reseller',
            'actor_id'    => (int) $me->id,
            'action'      => 'revoke_low_performer',
            'target_type' => 'reseller',
            'target_id'   => (int) $target->id,
            'old_values'  => ['status' => $oldStatus],
            'new_values'  => ['status' => 'suspended', 'reason' => trim((string) $request->input('reason', 'Low target performance'))],
            'ip'          => $request->ip(),
        ]);

        return redirect('/cptr/performance')->with('rs_flash', [
            'type' => 'warning',
            'msg'  => "Access revoked for {$target->business_name} ({$target->reseller_code}).",
        ]);
    }

    public function resellerReactivate(Request $request, int $id)
    {
        $me = $this->currentReseller();
        if (!$me || Auth::guard('reseller_staff')->check()) {
            abort(403, 'Only the partner account owner can reactivate downline access.');
        }

        $downlineIds = $this->getDownlineIds((int) $me->id);
        if (!in_array($id, $downlineIds, true)) {
            abort(403, 'You can only reactivate partners in your own downline.');
        }

        $target = Reseller::findOrFail($id);
        $oldStatus = $target->status;
        $target->status = 'active';
        $target->save();

        HierarchyAuditLog::create([
            'actor_type'  => 'reseller',
            'actor_id'    => (int) $me->id,
            'action'      => 'reactivate_partner',
            'target_type' => 'reseller',
            'target_id'   => (int) $target->id,
            'old_values'  => ['status' => $oldStatus],
            'new_values'  => ['status' => 'active'],
            'ip'          => $request->ip(),
        ]);

        return redirect('/cptr/performance')->with('rs_flash', [
            'type' => 'success',
            'msg'  => "Access restored for {$target->business_name} ({$target->reseller_code}).",
        ]);
    }

    public function adminIndex(Request $request)
    {
        $allIds = Reseller::pluck('id')->map(fn ($id) => (int) $id)->all();
        $data   = $this->buildPerformanceData($allIds);

        return view('reseller.performance', array_merge($data, [
            'isSuperAdmin' => true,
            'canRevoke'    => true,
            'me'           => null,
            'myTier'       => null,
            'actionBase'   => '/sadm012/performance',
            'backUrl'      => '/sadm012/reseller-overview',
            'backLabel'    => 'Back to Super Admin',
            'flash'        => session('sa_flash'),
        ]));
    }

    public function adminRevoke(Request $request, int $id)
    {
        $target = Reseller::findOrFail($id);
        $oldStatus = $target->status;
        $target->status = 'suspended';
        $target->save();

        HierarchyAuditLog::create([
            'actor_type'  => 'superadmin',
            'actor_id'    => 0,
            'action'      => 'revoke_low_performer',
            'target_type' => 'reseller',
            'target_id'   => (int) $target->id,
            'old_values'  => ['status' => $oldStatus],
            'new_values'  => ['status' => 'suspended', 'reason' => trim((string) $request->input('reason', 'Low target performance'))],
            'ip'          => $request->ip(),
        ]);

        return redirect('/sadm012/performance')->with('sa_flash', [
            'type' => 'warning',
            'msg'  => "Access revoked for {$target->business_name} ({$target->reseller_code}).",
        ]);
    }

    public function adminReactivate(Request $request, int $id)
    {
        $target = Reseller::findOrFail($id);
        $oldStatus = $target->status;
        $target->status = 'active';
        $target->save();

        HierarchyAuditLog::create([
            'actor_type'  => 'superadmin',
            'actor_id'    => 0,
            'action'      => 'reactivate_partner',
            'target_type' => 'reseller',
            'target_id'   => (int) $target->id,
            'old_values'  => ['status' => $oldStatus],
            'new_values'  => ['status' => 'active'],
            'ip'          => $request->ip(),
        ]);

        return redirect('/sadm012/performance')->with('sa_flash', [
            'type' => 'success',
            'msg'  => "Access restored for {$target->business_name} ({$target->reseller_code}).",
        ]);
    }
}
