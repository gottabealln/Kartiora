<?php

namespace App\Http\Controllers;

use App\Models\Reseller;
use App\Models\Vendor;
use App\Services\ResellerHelperService;
use App\Services\ThemeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class PartnerPortalController extends Controller
{
    private function buildContext(string $slug): ?array
    {
        $resellerModel = ResellerHelperService::findBySlugOrCode($slug)
            ?? Reseller::where('status', 'active')->orderBy('id')->first();

        if (!$resellerModel) {
            return null;
        }

        $reseller   = $resellerModel->toArray();
        $resellerId = (int) $resellerModel->id;
        $cleanSlug  = ResellerHelperService::getSlug($reseller);
        $basePlans  = ResellerHelperService::getBasePlans();
        $pricingMap = ResellerHelperService::getPricingMap($resellerId);
        $palette    = ThemeService::partnerPalette($reseller);
        $logoUrl    = assetUrl($reseller['logo_path'] ?? null, '/');
        $faviconUrl = assetUrl($reseller['favicon_path'] ?? null, '/');

        $allDemoResellers = Reseller::where('status', 'active')
            ->orderBy('id')
            ->limit(6)
            ->get(['reseller_code', 'business_name', 'custom_domain', 'theme_primary', 'theme_accent'])
            ->toArray();

        return [
            'resellerModel'    => $resellerModel,
            'reseller'         => $reseller,
            'slug'             => $cleanSlug,
            'basePlans'        => $basePlans,
            'pricingMap'       => $pricingMap,
            'palette'          => $palette,
            'logoUrl'          => $logoUrl,
            'faviconUrl'       => $faviconUrl,
            'allDemoResellers' => $allDemoResellers,
        ];
    }

    public function show(Request $request, string $slug)
    {
        $ctx = $this->buildContext($slug);
        if (!$ctx) {
            return redirect('/reseller/login');
        }

        $selectedPlan  = (string) $request->query('plan', '');
        $selectedCycle = $request->query('cycle') === 'yearly' ? 'yearly' : 'monthly';
        $mode          = ($request->query('mode') === 'signup' || $selectedPlan !== '') ? 'signup' : 'login';

        return view('reseller.portal', array_merge($ctx, [
            'activePage'    => 'home',
            'mode'          => $mode,
            'selectedPlan'  => isset($ctx['basePlans'][$selectedPlan]) ? $selectedPlan : 'essential',
            'selectedCycle' => $selectedCycle,
            'error'         => session('error'),
            'info'          => session('info'),
        ]));
    }

    public function pricing(Request $request, string $slug)
    {
        $ctx = $this->buildContext($slug);
        if (!$ctx) {
            return redirect('/reseller/login');
        }

        return view('reseller.pricing', array_merge($ctx, [
            'activePage' => 'pricing',
        ]));
    }

    public function benefits(Request $request, string $slug)
    {
        $ctx = $this->buildContext($slug);
        if (!$ctx) {
            return redirect('/reseller/login');
        }

        return view('reseller.benefits', array_merge($ctx, [
            'activePage' => 'benefits',
        ]));
    }

    public function handlePost(Request $request, string $slug)
    {
        $resellerModel = ResellerHelperService::findBySlugOrCode($slug)
            ?? Reseller::where('status', 'active')->orderBy('id')->first();

        if (!$resellerModel) {
            return redirect('/reseller/login');
        }

        $action = (string) $request->input('action', 'login');
        if ($action === 'login') {
            $email = strtolower(trim((string) $request->input('email', '')));
            $pass  = (string) $request->input('password', '');

            // 1. Reseller Owner login
            if ($email === strtolower((string) $resellerModel->email) && Hash::check($pass, $resellerModel->password_hash)) {
                $request->session()->regenerate();
                Auth::guard('reseller_staff')->logout();
                Auth::guard('reseller')->login($resellerModel);
                return redirect('/reseller/overview');
            }

            // 2. Enrolled Store Seller login
            $vendor = Vendor::whereRaw('LOWER(owner_email) = ?', [$email])->first();
            if ($vendor && !empty($vendor->password_hash) && Hash::check($pass, $vendor->password_hash)) {
                $request->session()->regenerate();
                Auth::guard('seller')->login($vendor);
                return redirect('/admin/store');
            }

            return back()->with('error', 'Invalid email or password. Try signing up below or contact ' . $resellerModel->business_name . '.');
        }

        // Self-signup auto-provisioning will be completed in Phase 4c
        return back()->with('info', 'Store self-signup is wired in Phase 4c.');
    }
}
