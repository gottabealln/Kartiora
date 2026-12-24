<?php

namespace App\Http\Controllers;

use App\Models\CommissionLedger;
use App\Models\HierarchyAuditLog;
use App\Models\InviteCode;
use App\Models\Reseller;
use App\Models\ResellerPayout;
use App\Models\Tier;
use App\Services\HierarchyService;
use App\Services\InviteCodeService;
use App\Services\TierService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class HierarchyController extends Controller
{
    // =========================================================================
    // 1. PUBLIC SHARED INVITE-CODE SIGNUP (/join?code=XXXX)
    // =========================================================================

    public function showJoin(Request $request)
    {
        return view('reseller.join', [
            'prefillCode' => strtoupper(trim((string) $request->query('code', ''))),
            'error'       => session('error'),
            'success'     => session('success'),
        ]);
    }

    public function handleJoin(Request $request)
    {
        $code     = strtoupper(trim((string) $request->input('invite_code', '')));
        $name     = trim((string) $request->input('name', ''));
        $bizName  = trim((string) $request->input('business_name', ''));
        $email    = strtolower(trim((string) $request->input('email', '')));
        $phone    = trim((string) $request->input('phone', ''));
        $password = (string) $request->input('password', '');

        if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            return back()->withInput()->with('error', 'Please enter a valid name, email, and password (min 6 characters).');
        }

        $res = InviteCodeService::redeemAndRegister($code, [
            'name'          => $name,
            'business_name' => $bizName ?: $name,
            'email'         => $email,
            'phone'         => $phone,
            'password'      => $password,
        ], (string) $request->ip());

        if (!$res['ok']) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'error' => $res['error']], $res['status'] ?? 422);
            }
            return back()->withInput()->with('error', $res['error']);
        }

        /** @var Reseller $reseller */
        $reseller = $res['reseller'];

        if ($reseller->status === 'pending') {
            if ($request->expectsJson()) {
                return response()->json(['ok' => true, 'status' => 'pending', 'reseller_id' => $reseller->id]);
            }
            return redirect('/join')->with('success', 'Account created and awaiting approval from your upline or Kartiora.');
        }

        $request->session()->regenerate();
        Auth::guard('reseller')->login($reseller);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'status' => 'active', 'reseller_id' => $reseller->id]);
        }
        return redirect('/reseller/overview')->with('rs_flash', ['type' => 'success', 'msg' => 'Welcome! Your reseller account is active.']);
    }

    // =========================================================================
    // 2. KARTIORA SUPER ADMIN HIERARCHY, TIERS, REPORTS & INVITES
    // =========================================================================

    public function adminFullscreenTree()
    {
        return view('superadmin.hierarchy-fullscreen');
    }

    public function adminIndex(Request $request)
    {
        $tiers    = Tier::orderBy('level')->get();
        $settings = TierService::getSettings();
        $search   = trim((string) $request->query('q', ''));
        $tierFilt = (int) $request->query('tier_id', 0);
        $statFilt = trim((string) $request->query('status', ''));

        $resellersQ = Reseller::query()
            ->leftJoin('tiers as t', 't.id', '=', 'resellers.tier_id')
            ->select('resellers.*', 't.name as tier_name', 't.level as tier_level');

        if ($search !== '') {
            $resellersQ->where(function ($q) use ($search) {
                $q->where('resellers.name', 'like', "%{$search}%")
                  ->orWhere('resellers.email', 'like', "%{$search}%")
                  ->orWhere('resellers.reseller_code', 'like', "%{$search}%");
            });
        }
        if ($tierFilt > 0) {
            $resellersQ->where('resellers.tier_id', $tierFilt);
        }
        if ($statFilt !== '') {
            $resellersQ->where('resellers.status', $statFilt);
        }

        $resellers = $resellersQ->orderBy('t.level')->orderBy('resellers.id')->paginate(25)->withQueryString();

        // Earnings summary by tier
        $tierEarnings = CommissionLedger::query()
            ->join('tiers as t', 't.id', '=', 'commission_ledger.tier_id')
            ->select('t.name', 't.level', DB::raw('SUM(amount_paise) as total_paise'), DB::raw('COUNT(*) as entries'))
            ->where('commission_ledger.status', '!=', 'reversed')
            ->groupBy('t.id', 't.name', 't.level')
            ->orderBy('t.level')
            ->get();

        $invites = InviteCode::query()
            ->leftJoin('tiers as t', 't.id', '=', 'invite_codes.tier_id')
            ->leftJoin('resellers as p', 'p.id', '=', 'invite_codes.parent_id')
            ->select('invite_codes.*', 't.name as tier_name', 'p.name as parent_name')
            ->orderByDesc('invite_codes.id')
            ->paginate(15, ['*'], 'invites_page');

        $auditLogs = HierarchyAuditLog::orderByDesc('id')->limit(30)->get();
        $allActiveResellers = Reseller::where('status', 'active')->orderBy('id')->get();

        $activeTargets = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('partner_targets')) {
            $tRows = DB::table('partner_targets')
                ->join('resellers as r', 'r.id', '=', 'partner_targets.reseller_id')
                ->leftJoin('tiers as t', 't.id', '=', 'r.tier_id')
                ->where('partner_targets.status', 'active')
                ->select('partner_targets.*', 'r.name as reseller_name', 'r.reseller_code', 't.name as tier_name')
                ->orderByDesc('partner_targets.id')
                ->limit(30)
                ->get();
            foreach ($tRows as $tr) {
                $prog = \App\Services\PartnerTargetService::getTargetProgress((int) $tr->reseller_id);
                $activeTargets[] = [
                    'row'      => $tr,
                    'progress' => $prog,
                ];
            }
        }

        return view('superadmin.hierarchy', [
            'tiers'              => $tiers,
            'settings'           => $settings,
            'resellers'          => $resellers,
            'tierEarnings'       => $tierEarnings,
            'invites'            => $invites,
            'auditLogs'          => $auditLogs,
            'allActiveResellers' => $allActiveResellers,
            'activeTargets'      => $activeTargets,
            'tierSamples'        => $tiers->where('level', '>', 0)->map(function ($t) {
                $sample = Reseller::where('tier_id', $t->id)->where('status', 'active')->orderBy('id')->first();
                return ['tier' => $t, 'reseller' => $sample];
            })->values(),
            'search'             => $search,
            'tierFilt'           => $tierFilt,
            'statFilt'           => $statFilt,
            'flash'              => session('hc_flash') ?: session('sa_flash'),
            'newPlainCode'       => session('new_plain_code'),
        ]);
    }

    /**
     * Lazy-load direct children for the interactive expandable tree (handles 1000s of nodes).
     */
    public function adminTreeChildren(Request $request, ?int $parentId = null)
    {
        $q = Reseller::query()
            ->leftJoin('tiers as t', 't.id', '=', 'resellers.tier_id')
            ->whereNotNull('resellers.tier_id')
            ->select('resellers.id', 'resellers.name', 'resellers.reseller_code', 'resellers.status', 'resellers.tier_id', 't.name as tier_name', 't.level as tier_level');

        if ($parentId === null || $parentId === 0) {
            $q->whereNull('resellers.parent_reseller_id');
        } else {
            $q->where('resellers.parent_reseller_id', $parentId);
        }

        $rows = $q->orderBy('resellers.id')->limit(100)->get();
        $ids  = $rows->pluck('id')->all();
        $directMap = empty($ids) ? collect() : Reseller::whereIn('parent_reseller_id', $ids)->select('parent_reseller_id', DB::raw('COUNT(*) as cnt'))->groupBy('parent_reseller_id')->pluck('cnt', 'parent_reseller_id');
        $downMap   = empty($ids) ? collect() : DB::table('reseller_closure')->whereIn('ancestor_id', $ids)->select('ancestor_id', DB::raw('COUNT(*) as cnt'))->groupBy('ancestor_id')->pluck('cnt', 'ancestor_id');

        $nodes = $rows->map(function ($r) use ($directMap, $downMap) {
            $directCount = (int) ($directMap[$r->id] ?? 0);
            $totalDown   = max(0, ((int) ($downMap[$r->id] ?? 1)) - 1);
            return [
                'id'            => (int) $r->id,
                'name'          => $r->name,
                'code'          => $r->reseller_code,
                'status'        => $r->status,
                'tier_name'     => $r->tier_name ?: 'Unassigned',
                'tier_level'    => (int) ($r->tier_level ?? 0),
                'direct_count'  => $directCount,
                'total_downline'=> $totalDown,
            ];
        });

        return response()->json(['ok' => true, 'nodes' => $nodes]);
    }

    public function adminResellerDetail(int $id)
    {
        $reseller = Reseller::findOrFail($id);
        $tier     = Tier::find((int) $reseller->tier_id);
        $parent   = $reseller->parent_reseller_id ? Reseller::find((int) $reseller->parent_reseller_id) : null;

        $directCount   = Reseller::where('parent_reseller_id', $reseller->id)->count();
        $totalDownline = max(0, DB::table('reseller_closure')->where('ancestor_id', $reseller->id)->count() - 1);

        $earnedPaise  = (int) CommissionLedger::where('reseller_id', $reseller->id)->where('status', '!=', 'reversed')->sum('amount_paise');
        $poolPaise    = (int) CommissionLedger::where('reseller_id', $reseller->id)->where('status', '!=', 'reversed')->sum('pool_paise');
        $ordersCount  = (int) CommissionLedger::where('reseller_id', $reseller->id)->where('status', '!=', 'reversed')->count();
        $paidPaise    = (int) ResellerPayout::where('reseller_id', $reseller->id)->where('status', 'paid')->sum('amount_paise');
        $pendingPaise = max(0, $earnedPaise - $paidPaise);
        $avgCommPaise = $ordersCount > 0 ? (int) round($earnedPaise / $ordersCount) : 0;
        $effectivePct = $poolPaise > 0 ? round(($earnedPaise / $poolPaise) * 100, 2) : (float) ($tier?->share_percent ?? 0);

        $subtreeIds  = HierarchyService::getSubtreeIds($reseller->id);
        $downlineIds = array_values(array_filter($subtreeIds, fn ($sid) => $sid !== (int) $reseller->id));
        $topDownline = !empty($downlineIds)
            ? CommissionLedger::query()
                ->join('resellers as r', 'r.id', '=', 'commission_ledger.reseller_id')
                ->leftJoin('tiers as t', 't.id', '=', 'r.tier_id')
                ->select('r.id', 'r.name', 'r.reseller_code', 't.name as tier_name', DB::raw('SUM(commission_ledger.amount_paise) as earned_paise'), DB::raw('COUNT(*) as orders_cnt'))
                ->whereIn('commission_ledger.reseller_id', $downlineIds)
                ->where('commission_ledger.status', '!=', 'reversed')
                ->groupBy('r.id', 'r.name', 'r.reseller_code', 't.name')
                ->orderByDesc('earned_paise')
                ->limit(6)
                ->get()
            : collect();

        $chartRows = CommissionLedger::where('reseller_id', $reseller->id)
            ->where('status', '!=', 'reversed')
            ->orderBy('id')
            ->limit(12)
            ->get();

        $ledger = CommissionLedger::where('reseller_id', $reseller->id)->orderByDesc('id')->paginate(15);
        $eligibleParents = $tier && $tier->level > 1
            ? Reseller::query()
                ->join('tiers as t', 't.id', '=', 'resellers.tier_id')
                ->select('resellers.*')
                ->where('t.level', $tier->level - 1)
                ->where('resellers.id', '!=', $reseller->id)
                ->get()
            : collect();

        return view('superadmin.reseller-detail', [
            'reseller'        => $reseller,
            'tier'            => $tier,
            'parent'          => $parent,
            'directCount'     => $directCount,
            'totalDownline'   => $totalDownline,
            'earnedPaise'     => $earnedPaise,
            'poolPaise'       => $poolPaise,
            'ordersCount'     => $ordersCount,
            'avgCommPaise'    => $avgCommPaise,
            'effectivePct'    => $effectivePct,
            'paidPaise'       => $paidPaise,
            'pendingPaise'    => $pendingPaise,
            'topDownline'     => $topDownline,
            'chartLabels'     => $chartRows->map(fn ($r) => 'Order #' . $r->order_id)->values()->all(),
            'chartValues'     => $chartRows->map(fn ($r) => round(((int) $r->amount_paise) / 100, 2))->values()->all(),
            'ledger'          => $ledger,
            'eligibleParents' => $eligibleParents,
            'flash'           => session('sa_flash'),
        ]);
    }

    public function adminSaveTiers(Request $request)
    {
        $tiersInput = $request->input('tiers', []);
        if (is_array($tiersInput) && !empty($tiersInput)) {
            $res = TierService::saveTiers($tiersInput, 'superadmin', null, $request->ip());
            if (!$res['ok']) {
                return back()->with('sa_flash', ['type' => 'danger', 'msg' => $res['error']]);
            }
        }
        TierService::saveSettings($request->all(), 'superadmin', null, $request->ip());
        return back()->with('sa_flash', ['type' => 'success', 'msg' => 'Tier shares (sum = 100%) and hierarchy settings saved.']);
    }

    public function adminCreateReseller(Request $request)
    {
        $res = HierarchyService::createReseller([
            'tier_id'            => (int) $request->input('tier_id'),
            'parent_reseller_id' => $request->input('parent_reseller_id') ?: null,
            'name'               => $request->input('name'),
            'business_name'      => $request->input('business_name') ?: $request->input('name'),
            'email'              => $request->input('email'),
            'phone'              => $request->input('phone', ''),
            'password_hash'      => Hash::make((string) $request->input('password', 'reseller123')),
            'status'             => 'active',
        ], 'superadmin', null, $request->ip());

        if (!$res['ok']) {
            return back()->with('sa_flash', ['type' => 'danger', 'msg' => $res['error']]);
        }
        return back()->with('sa_flash', ['type' => 'success', 'msg' => 'Reseller created and added to hierarchy.']);
    }

    public function adminMoveReseller(Request $request, int $id)
    {
        $newParent = $request->input('new_parent_id') ? (int) $request->input('new_parent_id') : null;
        $res = HierarchyService::moveReseller($id, $newParent, 'superadmin', null, $request->ip());
        if (!$res['ok']) {
            return back()->with('sa_flash', ['type' => 'danger', 'msg' => $res['error']]);
        }
        return back()->with('sa_flash', ['type' => 'success', 'msg' => 'Reseller moved to new parent. Historical commissions preserved.']);
    }

    public function adminUpdateStatus(Request $request, int $id)
    {
        $reseller = Reseller::findOrFail($id);
        $old = $reseller->status;
        $new = in_array($request->input('status'), ['active', 'suspended', 'pending'], true) ? $request->input('status') : 'active';
        $reseller->status = $new;
        $reseller->save();

        HierarchyAuditLog::create([
            'actor_type'  => 'superadmin',
            'actor_id'    => null,
            'action'      => 'change_reseller_status',
            'target_type' => 'reseller',
            'target_id'   => $reseller->id,
            'old_values'  => ['status' => $old],
            'new_values'  => ['status' => $new],
            'ip'          => $request->ip(),
        ]);

        return back()->with('sa_flash', ['type' => 'success', 'msg' => "Reseller status updated to {$new}."]);
    }

    public function adminImpersonateReseller(Request $request, int $id)
    {
        $reseller = Reseller::findOrFail($id);
        session(['superadmin_impersonating_reseller_id' => (int) $reseller->id]);
        $target = $request->query('tab') === 'network' ? '/reseller/network' : '/reseller/overview';
        return redirect($target);
    }

    public function adminStopImpersonate()
    {
        session()->forget('superadmin_impersonating_reseller_id');
        return redirect('/superadmin/hierarchy')->with('sa_flash', ['type' => 'info', 'msg' => 'Returned to Super Admin Hierarchy console.']);
    }

    public function adminGenerateInvite(Request $request)
    {
        $res = InviteCodeService::generate(
            'superadmin',
            null,
            (int) $request->input('tier_id'),
            $request->input('parent_id') ? (int) $request->input('parent_id') : null,
            (int) $request->input('max_uses', 1),
            (int) $request->input('expiry_days', 7),
            $request->input('bound_email'),
            $request->ip()
        );
        if (!$res['ok']) {
            return back()->with('sa_flash', ['type' => 'danger', 'msg' => $res['error']]);
        }
        return back()
            ->with('new_plain_code', $res['plain_code'])
            ->with('sa_flash', ['type' => 'success', 'msg' => 'Invite code generated! Copy it now — it will not be shown again.']);
    }

    public function adminRevokeInvite(Request $request, int $id)
    {
        InviteCodeService::revoke($id, 'superadmin', null, $request->ip());
        return back()->with('sa_flash', ['type' => 'success', 'msg' => 'Invite code revoked.']);
    }

    public function adminExportCsv()
    {
        $rows = CommissionLedger::query()
            ->leftJoin('resellers as r', 'r.id', '=', 'commission_ledger.reseller_id')
            ->join('tiers as t', 't.id', '=', 'commission_ledger.tier_id')
            ->select('commission_ledger.id', 'commission_ledger.order_id', 't.name as tier', 'r.name as reseller', 'commission_ledger.percent_applied', 'commission_ledger.amount_paise', 'commission_ledger.status', 'commission_ledger.created_at')
            ->orderByDesc('commission_ledger.id')
            ->limit(2000)
            ->get();

        $csv = "ID,Order ID,Tier,Reseller,Percent,Amount (INR),Status,Created At\n";
        foreach ($rows as $row) {
            $inr = number_format(((int) $row->amount_paise) / 100, 2, '.', '');
            $csv .= implode(',', [
                $row->id,
                $row->order_id,
                '"' . str_replace('"', '""', (string) $row->tier) . '"',
                '"' . str_replace('"', '""', (string) ($row->reseller ?: 'Kartiora')) . '"',
                $row->percent_applied,
                $inr,
                $row->status,
                $row->created_at,
            ]) . "\n";
        }

        return response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="kartiora-commissions-' . date('Y-m-d') . '.csv"',
        ]);
    }

    // =========================================================================
    // 3. RESELLER SUBTREE-SCOPED DASHBOARD & INVITE CODES (/reseller/network)
    // =========================================================================

    private function resolveCurrentReseller(Request $request): Reseller
    {
        $reseller = $request->attributes->get('active_reseller') ?? $request->attributes->get('reseller') ?? Auth::guard('reseller')->user();
        if (!$reseller instanceof Reseller) {
            abort(403, 'Reseller session not found.');
        }
        return $reseller;
    }

    public function resellerNetwork(Request $request)
    {
        $me = $this->resolveCurrentReseller($request);
        if (empty($me->tier_id)) {
            return redirect('/reseller/overview');
        }
        $myTier = Tier::find((int) $me->tier_id);
        $childTier = $myTier ? TierService::nextChildTier($myTier) : null;

        $subtreeIds = HierarchyService::getSubtreeIds((int) $me->id);
        $downlineIds = array_values(array_filter($subtreeIds, fn ($id) => $id !== (int) $me->id));

        $search   = trim((string) $request->query('q', ''));
        $statFilt = trim((string) $request->query('status', ''));

        $downlineQ = Reseller::query()
            ->leftJoin('tiers as t', 't.id', '=', 'resellers.tier_id')
            ->select('resellers.*', 't.name as tier_name', 't.level as tier_level')
            ->whereIn('resellers.id', $downlineIds ?: [0]);

        if ($search !== '') {
            $downlineQ->where(function ($q) use ($search) {
                $q->where('resellers.name', 'like', "%{$search}%")
                  ->orWhere('resellers.email', 'like', "%{$search}%")
                  ->orWhere('resellers.reseller_code', 'like', "%{$search}%");
            });
        }
        if ($statFilt !== '') {
            $downlineQ->where('resellers.status', $statFilt);
        }

        $downline = $downlineQ->orderBy('t.level')->orderBy('resellers.id')->paginate(20)->withQueryString();

        // Strictly own earnings only (never expose upline percentages/amounts)
        $myEarnedPaise = (int) CommissionLedger::where('reseller_id', $me->id)->where('status', '!=', 'reversed')->sum('amount_paise');
        $myPaidPaise   = (int) ResellerPayout::where('reseller_id', $me->id)->where('status', 'paid')->sum('amount_paise');
        $myLedger      = CommissionLedger::where('reseller_id', $me->id)->orderByDesc('id')->paginate(15, ['*'], 'ledger_page');
        $myInvites     = InviteCode::where('issuer_type', 'reseller')->where('issuer_id', $me->id)->orderByDesc('id')->paginate(15, ['*'], 'inv_page');

        $permanentInvite = InviteCodeService::getOrCreatePermanentInvite($me, false, $request->ip());

        return view('reseller.network', [
            'me'              => $me,
            'myTier'          => $myTier,
            'childTier'       => $childTier,
            'permanentInvite' => $permanentInvite,
            'downline'      => $downline,
            'directCount'   => Reseller::where('parent_reseller_id', $me->id)->count(),
            'totalDownline' => count($downlineIds),
            'myEarnedPaise' => $myEarnedPaise,
            'myPaidPaise'   => $myPaidPaise,
            'myLedger'      => $myLedger,
            'myInvites'     => $myInvites,
            'search'        => $search,
            'statFilt'      => $statFilt,
            'flash'         => session('rs_flash'),
            'newPlainCode'  => session('new_plain_code'),
        ]);
    }

    /**
     * Strictly subtree-scoped lazy-load tree children for reseller's own org chart & list tree.
     */
    public function resellerTreeChildren(Request $request, ?int $parentId = null)
    {
        $me = $this->resolveCurrentReseller($request);
        if (empty($me->tier_id)) {
            abort(403, 'This account is not part of the reseller hierarchy.');
        }
        $targetParent = ($parentId === null || $parentId === 0) ? (int) $me->id : (int) $parentId;

        if (!HierarchyService::isInSubtree((int) $me->id, $targetParent)) {
            abort(403, 'Access denied: outside your downline subtree.');
        }

        $rows = Reseller::query()
            ->leftJoin('tiers as t', 't.id', '=', 'resellers.tier_id')
            ->select('resellers.id', 'resellers.name', 'resellers.reseller_code', 'resellers.status', 'resellers.tier_id', 't.name as tier_name', 't.level as tier_level')
            ->where('resellers.parent_reseller_id', $targetParent)
            ->orderBy('resellers.id')
            ->limit(100)
            ->get();

        $ids       = $rows->pluck('id')->all();
        $directMap = empty($ids) ? collect() : Reseller::whereIn('parent_reseller_id', $ids)->select('parent_reseller_id', DB::raw('COUNT(*) as cnt'))->groupBy('parent_reseller_id')->pluck('cnt', 'parent_reseller_id');
        $downMap   = empty($ids) ? collect() : DB::table('reseller_closure')->whereIn('ancestor_id', $ids)->select('ancestor_id', DB::raw('COUNT(*) as cnt'))->groupBy('ancestor_id')->pluck('cnt', 'ancestor_id');

        $nodes = $rows->map(function ($r) use ($directMap, $downMap) {
                $directCount = (int) ($directMap[$r->id] ?? 0);
                $totalDown   = max(0, ((int) ($downMap[$r->id] ?? 1)) - 1);
                return [
                    'id'             => (int) $r->id,
                    'name'           => $r->name,
                    'code'           => $r->reseller_code,
                    'status'         => $r->status,
                    'tier_name'      => $r->tier_name ?: 'Unassigned',
                    'tier_level'     => (int) ($r->tier_level ?? 0),
                    'direct_count'   => $directCount,
                    'total_downline' => $totalDown,
                ];
            });

        return response()->json(['nodes' => $nodes]);
    }

    /**
     * Strictly server-scoped reseller detail endpoint — blocks upline and sibling IDOR with 403.
     */
    public function resellerSubtreeDetail(Request $request, int $id)
    {
        $me = $this->resolveCurrentReseller($request);
        if (!HierarchyService::isInSubtree((int) $me->id, $id)) {
            abort(403, 'Access denied: outside your downline subtree.');
        }

        $target = Reseller::findOrFail($id);
        $tier   = Tier::find((int) $target->tier_id);
        $earned = (int) CommissionLedger::where('reseller_id', $target->id)->where('status', '!=', 'reversed')->sum('amount_paise');

        return response()->json([
            'ok'           => true,
            'id'           => (int) $target->id,
            'name'         => $target->name,
            'code'         => $target->reseller_code,
            'status'       => $target->status,
            'tier_name'    => $tier?->name,
            'earned_paise' => $earned,
        ]);
    }

    public function resellerGenerateInvite(Request $request)
    {
        $me = $this->resolveCurrentReseller($request);
        $res = InviteCodeService::generate(
            'reseller',
            (int) $me->id,
            null,
            (int) $me->id,
            (int) $request->input('max_uses', 1),
            (int) $request->input('expiry_days', 7),
            $request->input('bound_email'),
            $request->ip()
        );
        if (!$res['ok']) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'error' => $res['error']], 403);
            }
            return back()->with('rs_flash', ['type' => 'danger', 'msg' => $res['error']]);
        }
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'plain_code' => $res['plain_code'], 'invite_id' => $res['invite']->id]);
        }
        return back()
            ->with('new_plain_code', $res['plain_code'])
            ->with('rs_flash', ['type' => 'success', 'msg' => 'Invite code generated! Copy it now — it is shown only once.']);
    }

    public function resellerRevokeInvite(Request $request, int $id)
    {
        $me  = $this->resolveCurrentReseller($request);
        $res = InviteCodeService::revoke($id, 'reseller', (int) $me->id, $request->ip());
        if (!$res['ok']) {
            abort(403, $res['error']);
        }
        return back()->with('rs_flash', ['type' => 'success', 'msg' => 'Invite code revoked.']);
    }

    public function resellerRegeneratePermanentInvite(Request $request)
    {
        $me = $this->resolveCurrentReseller($request);
        if (strtolower(trim((string) $request->input('confirm_phrase', ''))) !== 'regenerate code') {
            return back()->with('rs_flash', ['type' => 'danger', 'msg' => 'Please type "regenerate code" to confirm regenerating your permanent invite link.']);
        }
        $inv = InviteCodeService::getOrCreatePermanentInvite($me, true, $request->ip());
        if (!$inv) {
            return back()->with('rs_flash', ['type' => 'danger', 'msg' => 'Your tier does not have a lower tier to invite into.']);
        }
        return back()->with('rs_flash', ['type' => 'success', 'msg' => 'New permanent invite link generated! The previous link has been revoked.']);
    }
}
