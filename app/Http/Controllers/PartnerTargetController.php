<?php

namespace App\Http\Controllers;

use App\Models\Reseller;
use App\Models\Tier;
use App\Services\PartnerTargetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PartnerTargetController extends Controller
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

    public function index(Request $request)
    {
        $me = $this->currentReseller();
        if (!$me) {
            return redirect('/reseller/login');
        }

        $myTier   = $me->tier_id ? Tier::find((int) $me->tier_id) : null;
        $progress = PartnerTargetService::getTargetProgress((int) $me->id);
        $primarySellerInvite = PartnerTargetService::ensureDefaultSellerInviteCode($me);

        $sellerInvites = Schema::hasTable('seller_invite_codes')
            ? DB::table('seller_invite_codes')
                ->where('reseller_id', $me->id)
                ->orderByDesc('id')
                ->limit(50)
                ->get()
            : collect();

        $mySales = Schema::hasTable('partner_sales')
            ? DB::table('partner_sales')
                ->where('reseller_id', $me->id)
                ->orderByDesc('credited_at')
                ->limit(50)
                ->get()
            : collect();

        $directChildren = Reseller::where('parent_reseller_id', $me->id)
            ->leftJoin('tiers as t', 't.id', '=', 'resellers.tier_id')
            ->select('resellers.*', 't.name as tier_name', 't.level as tier_level')
            ->orderBy('resellers.id')
            ->get();

        $childProgress = [];
        foreach ($directChildren as $child) {
            $childProgress[(int) $child->id] = PartnerTargetService::getTargetProgress((int) $child->id);
        }

        $childTier = $myTier
            ? Tier::where('level', $myTier->level + 1)->where('active', true)->first()
            : null;

        return view('reseller.targets', [
            'me'                  => $me,
            'myTier'              => $myTier,
            'childTier'           => $childTier,
            'progress'            => $progress,
            'primarySellerInvite' => $primarySellerInvite,
            'sellerInvites'       => $sellerInvites,
            'mySales'        => $mySales,
            'directChildren' => $directChildren,
            'childProgress'  => $childProgress,
            'flash'          => session('rs_flash'),
            'newSellerCode'  => session('new_seller_code'),
        ]);
    }

    public function setTargets(Request $request)
    {
        $me = $this->currentReseller();
        if (!$me) {
            return redirect('/reseller/login');
        }

        $myTier   = $me->tier_id ? Tier::find((int) $me->tier_id) : null;
        $progress = PartnerTargetService::getTargetProgress((int) $me->id);

        $directChildren = Reseller::where('parent_reseller_id', $me->id)
            ->leftJoin('tiers as t', 't.id', '=', 'resellers.tier_id')
            ->select('resellers.*', 't.name as tier_name', 't.level as tier_level')
            ->orderBy('resellers.id')
            ->get();

        $childProgress = [];
        foreach ($directChildren as $child) {
            $childProgress[(int) $child->id] = PartnerTargetService::getTargetProgress((int) $child->id);
        }

        $childTier = $myTier
            ? Tier::where('level', $myTier->level + 1)->where('active', true)->first()
            : null;

        return view('reseller.set-targets', [
            'me'             => $me,
            'myTier'         => $myTier,
            'childTier'      => $childTier,
            'progress'       => $progress,
            'directChildren' => $directChildren,
            'childProgress'  => $childProgress,
            'flash'          => session('rs_flash'),
        ]);
    }

    public function generateSellerInvite(Request $request)
    {
        $me = $this->currentReseller();
        if (!$me) {
            return redirect('/reseller/login');
        }

        $label      = trim((string) $request->input('label', ''));
        $maxUses    = $request->filled('max_uses') ? max(1, (int) $request->input('max_uses')) : null;
        $expiryDays = $request->filled('expiry_days') ? max(1, (int) $request->input('expiry_days')) : null;

        $res = PartnerTargetService::generateSellerInviteCode($me, $label ?: null, $maxUses, $expiryDays);

        return redirect('/reseller/targets')
            ->with('new_seller_code', $res['code'])
            ->with('rs_flash', ['type' => 'success', 'msg' => 'Seller invite code ' . $res['code'] . ' generated! Share it with storekeepers to credit sales to your target.']);
    }

    public function revokeSellerInvite(int $id)
    {
        $me = $this->currentReseller();
        if (!$me) {
            return redirect('/reseller/login');
        }

        DB::table('seller_invite_codes')
            ->where('id', $id)
            ->where('reseller_id', $me->id)
            ->update(['status' => 'revoked', 'updated_at' => now()]);

        return redirect('/reseller/targets')
            ->with('rs_flash', ['type' => 'info', 'msg' => 'Seller invite code revoked.']);
    }

    public function assignDownlineTarget(Request $request)
    {
        $me = $this->currentReseller();
        if (!$me) {
            return redirect('/reseller/login');
        }

        $targetScope   = (string) $request->input('target_reseller_id', '');
        $targetSales   = max(0, (int) $request->input('target_sales', 0));
        $targetRevenue = max(0.0, (float) $request->input('target_revenue', 0));
        $periodType    = in_array($request->input('period_type'), ['monthly', 'quarterly', 'yearly', 'custom'], true)
            ? (string) $request->input('period_type')
            : 'monthly';
        $periodStart   = $request->input('period_start');
        $periodEnd     = $request->input('period_end');
        $notes         = $request->input('notes');

        if ($targetSales <= 0 && $targetRevenue <= 0) {
            return back()->with('rs_flash', ['type' => 'danger', 'msg' => 'Please enter a Sales Target or Revenue Target greater than 0.']);
        }

        if ($targetScope === 'ALL') {
            $children = Reseller::where('parent_reseller_id', $me->id)->pluck('id');
            if ($children->isEmpty()) {
                return back()->with('rs_flash', ['type' => 'warning', 'msg' => 'You do not have any direct downline partners yet.']);
            }
            $count = 0;
            foreach ($children as $cid) {
                $r = PartnerTargetService::setTarget((int) $cid, 'reseller', (int) $me->id, $targetSales, $targetRevenue, $periodType, $periodStart, $periodEnd, $notes);
                if ($r['ok']) {
                    $count++;
                }
            }
            return redirect('/reseller/set-targets')->with('rs_flash', ['type' => 'success', 'msg' => "Target applied to all {$count} direct partners under your hierarchy."]);
        }

        $res = PartnerTargetService::setTarget((int) $targetScope, 'reseller', (int) $me->id, $targetSales, $targetRevenue, $periodType, $periodStart, $periodEnd, $notes);
        if (!$res['ok']) {
            return back()->with('rs_flash', ['type' => 'danger', 'msg' => $res['error']]);
        }

        return redirect('/reseller/set-targets')->with('rs_flash', ['type' => 'success', 'msg' => 'Target updated for your direct partner.']);
    }

    public function adminAssignTarget(Request $request)
    {
        $targetScope   = (string) $request->input('target_reseller_id', '');
        $targetSales   = max(0, (int) $request->input('target_sales', 0));
        $targetRevenue = max(0.0, (float) $request->input('target_revenue', 0));
        $periodType    = in_array($request->input('period_type'), ['monthly', 'quarterly', 'yearly', 'custom'], true)
            ? (string) $request->input('period_type')
            : 'monthly';
        $periodStart   = $request->input('period_start');
        $periodEnd     = $request->input('period_end');
        $notes         = $request->input('notes');

        if ($targetSales <= 0 && $targetRevenue <= 0) {
            return back()->with('hc_flash', ['type' => 'danger', 'msg' => 'Please enter a Sales Target or Revenue Target greater than 0.']);
        }

        if ($targetScope === 'ALL_A') {
            $tierA = Tier::where('level', 1)->first();
            $ids   = $tierA ? Reseller::where('tier_id', $tierA->id)->pluck('id') : collect();
            $count = 0;
            foreach ($ids as $rid) {
                $r = PartnerTargetService::setTarget((int) $rid, 'superadmin', null, $targetSales, $targetRevenue, $periodType, $periodStart, $periodEnd, $notes);
                if ($r['ok']) {
                    $count++;
                }
            }
            return redirect('/superadmin/hierarchy')->with('hc_flash', ['type' => 'success', 'msg' => "Target applied to all {$count} A-Tier partners."]);
        }

        $res = PartnerTargetService::setTarget((int) $targetScope, 'superadmin', null, $targetSales, $targetRevenue, $periodType, $periodStart, $periodEnd, $notes);
        if (!$res['ok']) {
            return back()->with('hc_flash', ['type' => 'danger', 'msg' => $res['error']]);
        }

        return redirect('/superadmin/hierarchy')->with('hc_flash', ['type' => 'success', 'msg' => 'Target assigned successfully.']);
    }
}
