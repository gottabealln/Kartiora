<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PlatformOffer;
use App\Models\PlatformPayment;
use App\Models\PlatformPlan;
use App\Models\PlatformSetting;
use App\Models\Product;
use App\Models\Reseller;
use App\Models\ResellerCustomer;
use App\Models\ResellerSupportMessage;
use App\Models\ResellerWalletTxn;
use App\Models\SellerActivityLog;
use App\Models\SupportMessage;
use App\Models\Vendor;
use App\Services\PlanCatalogService;
use App\Services\RazorpayService;
use App\Services\ResellerHelperService;
use App\Services\ResellerWalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SuperAdminController extends Controller
{
    private const ALLOWED_SECTIONS = [
        'overview', 'sellers', 'onboard', 'resellers', 'wallets', 'payments', 'pricing', 'messages', 'activity',
        'reseller-overview', 'subscriptions', 'reseller-messages',
    ];

    /** Sections that belong to the dedicated Reseller workspace (sidebar toggle). */
    public const RESELLER_SECTIONS = ['reseller-overview', 'resellers', 'subscriptions', 'wallets', 'reseller-messages'];

    public function showSection(Request $request, string $section = 'overview')
    {
        if (!in_array($section, self::ALLOWED_SECTIONS, true)) {
            $section = 'overview';
        }

        // Impersonation: Enter / Exit Seller Store Studio
        if ($request->filled('impersonate_vendor')) {
            $vid = (int) $request->query('impersonate_vendor');
            if (Vendor::where('id', $vid)->exists()) {
                session(['superadmin_impersonating_vendor_id' => $vid]);
                return redirect('/admin/store');
            }
        }
        if ($request->query('exit_impersonate') === '1') {
            $request->session()->forget('superadmin_impersonating_vendor_id');
            return redirect('/sadm012/sellers')->with('sa_flash', ['type' => 'success', 'msg' => 'Exited Seller Store Studio impersonation.']);
        }

        // Impersonation: Enter / Exit Reseller Console
        if ($request->filled('impersonate_reseller')) {
            $rid = (int) $request->query('impersonate_reseller');
            if (Reseller::where('id', $rid)->exists()) {
                session(['superadmin_impersonating_reseller_id' => $rid]);
                return redirect('/cptr/overview');
            }
        }
        if ($request->query('exit_impersonate_reseller') === '1') {
            $request->session()->forget('superadmin_impersonating_reseller_id');
            return redirect('/sadm012/resellers')->with('sa_flash', ['type' => 'success', 'msg' => 'Exited Reseller Console impersonation.']);
        }

        if ($section === 'wallets') {
            return redirect('/sadm012/reseller-overview');
        }

        $plans    = PlanCatalogService::getPlanCatalog();
        $features = PlanCatalogService::getFeatureDefinitions();

        if ($request->isMethod('post')) {
            return $this->handlePost($request, $section, $plans, $features);
        }

        // Fetch all sellers with product_count
        $sellers = Vendor::orderByDesc('id')->get()->map(function ($v) {
            $arr = $v->toArray();
            $arr['product_count'] = Product::where('vendor_id', $v->id)->count();
            return $arr;
        })->toArray();

        $sellersById = [];
        foreach ($sellers as $s) {
            $sellersById[(int) $s['id']] = $s;
        }

        $unreadByVendor  = [];
        $totalUnreadMsgs = 0;
        foreach (SupportMessage::where('sender_role', 'vendor')->where('is_read', 0)->get() as $m) {
            $vid = (int) $m->vendor_id;
            $unreadByVendor[$vid] = ($unreadByVendor[$vid] ?? 0) + 1;
            $totalUnreadMsgs++;
        }

        $demoVendorIds = Vendor::demoIds();
        $realSellers   = array_values(array_filter($sellers, fn ($s) => !Vendor::isDemoArray($s)));

        $totalSellers     = count($realSellers);
        $activeSellers    = 0;
        $trialSellers     = 0;
        $suspendedSellers = 0;
        $analyticsEnabled = 0;
        $totalProducts    = 0;
        $totalReviews     = 0;
        $mrr              = 0.0;
        $newLast7Days     = 0;
        $sevenDaysAgo     = strtotime('-7 days');

        $tierStats = [
            'starter' => ['count' => 0, 'revenue' => 0.0],
            'growth'  => ['count' => 0, 'revenue' => 0.0],
            'pro'     => ['count' => 0, 'revenue' => 0.0],
        ];

        foreach ($realSellers as $s) {
            $tier   = isset($plans[$s['plan_tier'] ?? 'starter']) ? $s['plan_tier'] : 'starter';
            $status = $s['status'] ?? ($s['subscription_status'] ?? 'active');
            $price  = (float) ($s['plan_price'] ?? getPlanPrice($tier, $s['billing_cycle'] ?? 'monthly'));

            if ($status === 'active') {
                $activeSellers++;
                $mrr += $price;
                $tierStats[$tier]['revenue'] += $price;
            } elseif ($status === 'trial') {
                $trialSellers++;
            } else {
                $suspendedSellers++;
            }
            $tierStats[$tier]['count']++;
            if (!empty($s['can_analytics'])) $analyticsEnabled++;
            $totalProducts += (int) ($s['product_count'] ?? 0);
            $totalReviews  += (int) ($s['reviews_count'] ?? 0);

            $createdTs = !empty($s['created_at']) ? strtotime($s['created_at']) : false;
            if ($createdTs !== false && $createdTs >= $sevenDaysAgo) $newLast7Days++;
        }

        $newestSellers      = array_slice($realSellers, 0, 5);
        $resellerCountSA    = Reseller::count();
        $saResellers        = [];
        $saResellerCusts    = [];
        $saWalletTxns       = [];
        $saPlatformSettings = ResellerHelperService::getPlatformSettings();

        // ---- Reseller workspace badges (always computed for the sidebar toggle) ----
        $workspace         = in_array($section, self::RESELLER_SECTIONS, true) ? 'resellers' : 'sellers';
        $rsPendingCount    = Reseller::where('status', 'pending')->count();
        $rsSubsCount       = ResellerCustomer::count();
        $rsExpiringCount   = ResellerCustomer::whereIn('status', ['active', 'trial'])
            ->whereNotNull('expires_at')
            ->whereBetween('expires_at', [date('Y-m-d'), date('Y-m-d', strtotime('+15 days'))])
            ->count();
        $rsUnreadByReseller = [];
        $rsUnreadMsgs       = 0;
        foreach (ResellerSupportMessage::where('sender_role', 'reseller')->where('is_read', 0)->get(['reseller_id']) as $m) {
            $rid = (int) $m->reseller_id;
            $rsUnreadByReseller[$rid] = ($rsUnreadByReseller[$rid] ?? 0) + 1;
            $rsUnreadMsgs++;
        }

        $rsSubsFilterStatus   = (string) $request->query('status', '');
        $rsSubsFilterReseller = (int) $request->query('reseller_id', 0);
        $rsRecentTxns         = [];
        $rsExpiringSubs       = [];
        $rsRecentSubs         = [];
        $rsSubsTotals         = ['active' => 0, 'trial' => 0, 'expired' => 0, 'suspended' => 0, 'mrr' => 0.0, 'kartiora' => 0.0, 'earning' => 0.0];
        $rsChatThreads        = [];
        $rsActiveChatId       = 0;
        $rsChatMessages       = [];
        $rsResellersById      = [];

        if (in_array($section, ['resellers', 'wallets', 'reseller-overview', 'subscriptions', 'reseller-messages'], true)) {
            $saResellers = Reseller::orderByDesc('id')->get()->map(function ($r) {
                $arr = $r->toArray();
                $arr['cust_count']    = ResellerCustomer::where('reseller_id', $r->id)->count();
                $arr['kartiora_rev']  = (float) ResellerCustomer::where('reseller_id', $r->id)->where('status', '!=', 'trial')->sum('kartiora_share');
                $arr['reseller_earn'] = (float) ResellerCustomer::where('reseller_id', $r->id)->where('status', '!=', 'trial')->sum('reseller_total_earning');
                return $arr;
            })->toArray();

            if ($section === 'resellers') {
                $saResellerCusts = ResellerCustomer::query()
                    ->leftJoin('resellers as r', 'r.id', '=', 'reseller_customers.reseller_id')
                    ->select('reseller_customers.*', 'r.business_name as reseller_biz', 'r.reseller_code')
                    ->orderByDesc('reseller_customers.id')
                    ->limit(100)
                    ->get()->toArray();
            }
            if ($section === 'wallets') {
                $saWalletTxns = ResellerWalletTxn::query()
                    ->leftJoin('resellers as r', 'r.id', '=', 'reseller_wallet_txns.reseller_id')
                    ->select('reseller_wallet_txns.*', 'r.business_name as reseller_biz', 'r.reseller_code')
                    ->orderByDesc('reseller_wallet_txns.id')
                    ->limit(100)
                    ->get()->toArray();
            }

            foreach ($saResellers as $r) {
                $rsResellersById[(int) $r['id']] = $r;
            }

            // Aggregate subscription totals across every reseller client
            if ($section === 'reseller-overview' || $section === 'subscriptions') {
                foreach (ResellerCustomer::get(['status', 'billing_cycle', 'selling_price', 'kartiora_share', 'reseller_total_earning']) as $c) {
                    $st = (string) $c->status;
                    if (isset($rsSubsTotals[$st])) $rsSubsTotals[$st]++;
                    if ($st === 'active') {
                        $price = (float) $c->selling_price;
                        $rsSubsTotals['mrr']      += $c->billing_cycle === 'yearly' ? $price / 12 : $price;
                        $rsSubsTotals['kartiora'] += (float) $c->kartiora_share;
                        $rsSubsTotals['earning']  += (float) $c->reseller_total_earning;
                    }
                }
            }

            if ($section === 'reseller-overview') {
                $rsRecentTxns = ResellerWalletTxn::query()
                    ->leftJoin('resellers as r', 'r.id', '=', 'reseller_wallet_txns.reseller_id')
                    ->select('reseller_wallet_txns.*', 'r.business_name as reseller_biz', 'r.reseller_code')
                    ->orderByDesc('reseller_wallet_txns.id')
                    ->limit(6)
                    ->get()->toArray();

                $rsExpiringSubs = ResellerCustomer::query()
                    ->leftJoin('resellers as r', 'r.id', '=', 'reseller_customers.reseller_id')
                    ->select('reseller_customers.*', 'r.business_name as reseller_biz', 'r.reseller_code')
                    ->whereIn('reseller_customers.status', ['active', 'trial'])
                    ->whereNotNull('reseller_customers.expires_at')
                    ->where('reseller_customers.expires_at', '<=', date('Y-m-d', strtotime('+15 days')))
                    ->orderBy('reseller_customers.expires_at')
                    ->limit(6)
                    ->get()->toArray();

                $rsRecentSubs = ResellerCustomer::query()
                    ->leftJoin('resellers as r', 'r.id', '=', 'reseller_customers.reseller_id')
                    ->select('reseller_customers.*', 'r.business_name as reseller_biz', 'r.reseller_code')
                    ->orderByDesc('reseller_customers.id')
                    ->limit(6)
                    ->get()->toArray();
            }

            if ($section === 'subscriptions') {
                $q = ResellerCustomer::query()
                    ->leftJoin('resellers as r', 'r.id', '=', 'reseller_customers.reseller_id')
                    ->select('reseller_customers.*', 'r.business_name as reseller_biz', 'r.reseller_code');
                if ($rsSubsFilterStatus === 'expiring') {
                    $q->whereIn('reseller_customers.status', ['active', 'trial'])
                      ->whereNotNull('reseller_customers.expires_at')
                      ->whereBetween('reseller_customers.expires_at', [date('Y-m-d'), date('Y-m-d', strtotime('+15 days'))]);
                } elseif (in_array($rsSubsFilterStatus, ['active', 'trial', 'expired', 'suspended'], true)) {
                    $q->where('reseller_customers.status', $rsSubsFilterStatus);
                }
                if ($rsSubsFilterReseller > 0) {
                    $q->where('reseller_customers.reseller_id', $rsSubsFilterReseller);
                }
                $saResellerCusts = $q->orderByDesc('reseller_customers.id')->limit(300)->get()->toArray();
            }

            if ($section === 'reseller-messages') {
                $lastByReseller = [];
                foreach (ResellerSupportMessage::orderByDesc('id')->get() as $m) {
                    $rid = (int) $m->reseller_id;
                    if (!isset($lastByReseller[$rid])) $lastByReseller[$rid] = $m->toArray();
                }
                foreach ($saResellers as $r) {
                    $rid = (int) $r['id'];
                    $lm  = $lastByReseller[$rid] ?? null;
                    $rsChatThreads[] = [
                        'reseller'   => $r,
                        'unread'     => $rsUnreadByReseller[$rid] ?? 0,
                        'last_msg'   => $lm['message'] ?? 'No messages yet — start a conversation',
                        'last_role'  => $lm['sender_role'] ?? '',
                        'sort_score' => ($rsUnreadByReseller[$rid] ?? 0) * 1000000000 + (!empty($lm['created_at']) ? strtotime($lm['created_at']) : 0),
                    ];
                }
                usort($rsChatThreads, fn ($a, $b) => $b['sort_score'] <=> $a['sort_score']);

                $rsActiveChatId = (int) $request->query('reseller_id', 0);
                if ($rsActiveChatId <= 0 && !empty($rsChatThreads)) {
                    $rsActiveChatId = (int) $rsChatThreads[0]['reseller']['id'];
                }
                if ($rsActiveChatId > 0 && isset($rsResellersById[$rsActiveChatId])) {
                    ResellerSupportMessage::where('reseller_id', $rsActiveChatId)->where('sender_role', 'reseller')->where('is_read', 0)->update(['is_read' => 1]);
                    if (!empty($rsUnreadByReseller[$rsActiveChatId])) {
                        $rsUnreadMsgs = max(0, $rsUnreadMsgs - $rsUnreadByReseller[$rsActiveChatId]);
                        $rsUnreadByReseller[$rsActiveChatId] = 0;
                    }
                    $rsChatMessages = ResellerSupportMessage::where('reseller_id', $rsActiveChatId)->orderBy('id')->get()->toArray();
                }
            }
        }

        $platformPaymentsCount = PlatformPayment::count();
        $platformPayments      = [];
        $allBuyerOrders        = [];
        $vendorOrderStats      = [];
        $saTotalSubPaid        = 0.0;
        $saTotalGstPaid        = 0.0;
        $saTotalBuyerPaid      = 0.0;
        $saBuyerPaidCount      = 0;

        if ($section === 'payments') {
            $platformPayments = PlatformPayment::query()
                ->leftJoin('vendors as v', 'v.id', '=', 'platform_payments.vendor_id')
                ->when(!empty($demoVendorIds), fn ($q) => $q->whereNotIn('platform_payments.vendor_id', $demoVendorIds))
                ->select(
                    'platform_payments.*',
                    'v.business_type', 'v.location', 'v.address', 'v.registered_address',
                    'v.gst_number', 'v.phone', 'v.whatsapp', 'v.status as vendor_status',
                    'v.owner_name as v_owner_name', 'v.owner_email as v_owner_email',
                    'v.created_at as vendor_created_at'
                )
                ->orderByDesc('platform_payments.created_at')
                ->orderByDesc('platform_payments.id')
                ->get()->map(function ($pp) {
                    $arr = $pp->toArray();
                    $arr['product_count'] = Product::where('vendor_id', $arr['vendor_id'])->count();
                    return $arr;
                })->toArray();

            foreach ($platformPayments as $pp) {
                if (($pp['status'] ?? 'paid') === 'paid') {
                    $saTotalSubPaid += (float) $pp['total_paid'];
                    $saTotalGstPaid += (float) $pp['gst_amount'];
                }
            }

            $allBuyerOrders = Order::query()
                ->leftJoin('vendors as v', 'v.id', '=', 'orders.vendor_id')
                ->when(!empty($demoVendorIds), fn ($q) => $q->whereNotIn('orders.vendor_id', $demoVendorIds))
                ->select('orders.*', 'v.name as store_name', 'v.subdomain as store_subdomain', 'v.owner_name as store_owner')
                ->orderByDesc('orders.id')
                ->limit(150)
                ->get()->toArray();

            foreach ($allBuyerOrders as $bo) {
                $vid = (int) $bo['vendor_id'];
                if (!isset($vendorOrderStats[$vid])) $vendorOrderStats[$vid] = ['orders' => 0, 'revenue' => 0.0];
                $vendorOrderStats[$vid]['orders']++;
                if (($bo['status'] ?? '') !== 'cancelled') {
                    $vendorOrderStats[$vid]['revenue'] += (float) $bo['total_amount'];
                    $saTotalBuyerPaid += (float) $bo['total_amount'];
                    $saBuyerPaidCount++;
                }
            }
        }

        $offers = $section === 'pricing'
            ? PlatformOffer::orderByDesc('is_active')->orderByDesc('id')->get()->toArray()
            : [];

        $activeChatVendorId = 0;
        $chatMessages       = [];
        $chatThreads        = [];
        if ($section === 'messages') {
            $lastMsgByVendor = [];
            foreach (SupportMessage::orderByDesc('id')->get() as $m) {
                $vid = (int) $m->vendor_id;
                if (!isset($lastMsgByVendor[$vid])) $lastMsgByVendor[$vid] = $m->toArray();
            }
            foreach ($sellers as $s) {
                $vid = (int) $s['id'];
                $lm  = $lastMsgByVendor[$vid] ?? null;
                $chatThreads[] = [
                    'vendor'     => $s,
                    'unread'     => $unreadByVendor[$vid] ?? 0,
                    'last_msg'   => $lm['message'] ?? 'No messages yet — start a conversation',
                    'last_role'  => $lm['sender_role'] ?? '',
                    'last_time'  => $lm['created_at'] ?? '',
                    'sort_score' => ($unreadByVendor[$vid] ?? 0) * 1000000000 + (!empty($lm['created_at']) ? strtotime($lm['created_at']) : 0),
                ];
            }
            usort($chatThreads, fn ($a, $b) => $b['sort_score'] <=> $a['sort_score']);

            $activeChatVendorId = (int) $request->query('vendor_id', 0);
            if ($activeChatVendorId <= 0 && !empty($chatThreads)) {
                $activeChatVendorId = (int) $chatThreads[0]['vendor']['id'];
            }
            if ($activeChatVendorId > 0 && isset($sellersById[$activeChatVendorId])) {
                SupportMessage::where('vendor_id', $activeChatVendorId)->where('sender_role', 'vendor')->where('is_read', 0)->update(['is_read' => 1]);
                if (!empty($unreadByVendor[$activeChatVendorId])) {
                    $totalUnreadMsgs = max(0, $totalUnreadMsgs - $unreadByVendor[$activeChatVendorId]);
                    $unreadByVendor[$activeChatVendorId] = 0;
                }
                $chatMessages = SupportMessage::where('vendor_id', $activeChatVendorId)->orderBy('id')->get()->toArray();
            }
        }

        $activityLogs    = [];
        $filterActVendor = (int) $request->query('vendor_id', 0);
        $filterActType   = trim((string) $request->query('action_type', ''));
        if ($section === 'activity' || $section === 'overview') {
            $q = SellerActivityLog::query()
                ->join('vendors as v', 'v.id', '=', 'seller_activity_logs.vendor_id')
                ->when(!empty($demoVendorIds), fn ($q2) => $q2->whereNotIn('seller_activity_logs.vendor_id', $demoVendorIds))
                ->select('seller_activity_logs.*', 'v.name as vendor_name', 'v.subdomain as vendor_subdomain', 'v.theme_primary', 'v.logo_initials', 'v.logo_path');
            if ($section === 'activity' && $filterActVendor > 0) $q->where('seller_activity_logs.vendor_id', $filterActVendor);
            if ($section === 'activity' && $filterActType !== '') $q->where('seller_activity_logs.action_type', $filterActType);
            $activityLogs = $q->orderByDesc('seller_activity_logs.id')->limit($section === 'overview' ? 5 : 100)->get()->toArray();
        }

        $actionBadgeMap = [
            'login'           => ['label' => 'Login',          'bg' => '#EBF2FF', 'color' => '#003B95', 'icon' => 'bi-box-arrow-in-right'],
            'signup'          => ['label' => 'Onboarded',      'bg' => '#ECFDF5', 'color' => '#047857', 'icon' => 'bi-rocket-takeoff'],
            'store_update'    => ['label' => 'Store Profile',  'bg' => '#F3E8FF', 'color' => '#7C3AED', 'icon' => 'bi-shop-window'],
            'product_create'  => ['label' => 'Product Added',  'bg' => '#ECFDF5', 'color' => '#047857', 'icon' => 'bi-plus-circle'],
            'product_update'  => ['label' => 'Product Edited', 'bg' => '#FFF2E6', 'color' => '#D95800', 'icon' => 'bi-pencil-square'],
            'product_delete'  => ['label' => 'Product Deleted','bg' => '#FEF2F2', 'color' => '#DC2626', 'icon' => 'bi-trash'],
            'support_message' => ['label' => 'Support Chat',   'bg' => '#E0F2FE', 'color' => '#0369A1', 'icon' => 'bi-chat-dots'],
            'order_update'    => ['label' => 'Order Updated',  'bg' => '#FFF2E6', 'color' => '#C2410C', 'icon' => 'bi-truck'],
            'plan_updated'    => ['label' => 'Plan Changed',   'bg' => '#FEF3C7', 'color' => '#B45309', 'icon' => 'bi-sliders'],
        ];

        return view('superadmin.console', [
            'pdo'                   => null,
            'section'               => $section,
            'plans'                 => $plans,
            'features'              => $features,
            'sellers'               => $sellers,
            'sellersById'           => $sellersById,
            'unreadByVendor'        => $unreadByVendor,
            'totalUnreadMsgs'       => $totalUnreadMsgs,
            'totalSellers'          => $totalSellers,
            'activeSellers'         => $activeSellers,
            'trialSellers'          => $trialSellers,
            'suspendedSellers'      => $suspendedSellers,
            'analyticsEnabled'      => $analyticsEnabled,
            'totalProducts'         => $totalProducts,
            'totalReviews'          => $totalReviews,
            'mrr'                   => $mrr,
            'newLast7Days'          => $newLast7Days,
            'tierStats'             => $tierStats,
            'newestSellers'         => $newestSellers,
            'resellerCountSA'       => $resellerCountSA,
            'saResellers'           => $saResellers,
            'saResellerCusts'       => $saResellerCusts,
            'saWalletTxns'          => $saWalletTxns,
            'saPlatformSettings'    => $saPlatformSettings,
            'razorpayConfig'        => RazorpayService::getPublicConfig(),
            'workspace'             => $workspace,
            'rsPendingCount'        => $rsPendingCount,
            'rsSubsCount'           => $rsSubsCount,
            'rsExpiringCount'       => $rsExpiringCount,
            'rsUnreadMsgs'          => $rsUnreadMsgs,
            'rsUnreadByReseller'    => $rsUnreadByReseller,
            'rsSubsFilterStatus'    => $rsSubsFilterStatus,
            'rsSubsFilterReseller'  => $rsSubsFilterReseller,
            'rsSubsTotals'          => $rsSubsTotals,
            'rsRecentTxns'          => $rsRecentTxns,
            'rsExpiringSubs'        => $rsExpiringSubs,
            'rsRecentSubs'          => $rsRecentSubs,
            'rsChatThreads'         => $rsChatThreads,
            'rsActiveChatId'        => $rsActiveChatId,
            'rsChatMessages'        => $rsChatMessages,
            'rsResellersById'       => $rsResellersById,
            'platformPaymentsCount' => $platformPaymentsCount,
            'platformPayments'      => $platformPayments,
            'allBuyerOrders'        => $allBuyerOrders,
            'vendorOrderStats'      => $vendorOrderStats,
            'saTotalSubPaid'        => $saTotalSubPaid,
            'saTotalGstPaid'        => $saTotalGstPaid,
            'saTotalBuyerPaid'      => $saTotalBuyerPaid,
            'saBuyerPaidCount'      => $saBuyerPaidCount,
            'offers'                => $offers,
            'activeChatVendorId'    => $activeChatVendorId,
            'chatMessages'          => $chatMessages,
            'chatThreads'           => $chatThreads,
            'activityLogs'          => $activityLogs,
            'filterActVendor'       => $filterActVendor,
            'filterActType'         => $filterActType,
            'actionBadgeMap'        => $actionBadgeMap,
            'superAdminEmail'       => session('superadmin_email', env('SUPERADMIN_EMAIL', 'admin@smartb.com')),
            'flash'                 => session('sa_flash'),
            'token'                 => csrf_token(),
        ]);
    }

    private function handlePost(Request $request, string $section, array $plans, array $features)
    {
        $action = (string) $request->input('action', '');

        if ($action === 'sa_add_reseller') {
            $name  = trim((string) $request->input('name', ''));
            $biz   = trim((string) $request->input('business_name', ''));
            $email = strtolower(trim((string) $request->input('email', '')));
            $pass  = (string) $request->input('password', 'reseller123');
            if ($name === '' || $biz === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return redirect('/sadm012/resellers')->with('sa_flash', ['type' => 'danger', 'msg' => 'Name, business name, and valid email are required.']);
            }
            if (Reseller::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                return redirect('/sadm012/resellers')->with('sa_flash', ['type' => 'danger', 'msg' => 'Reseller email already exists.']);
            }
            $levelType = in_array($request->input('level_type'), ['master', 'sub', 'individual'], true) ? $request->input('level_type') : 'individual';
            $tierLevel = $levelType === 'master' ? 1 : ($levelType === 'sub' ? 2 : 3);
            $code = ResellerHelperService::generateUniqueResellerCode($tierLevel);
            $created = Reseller::create([
                'reseller_code'      => $code,
                'parent_reseller_id' => $request->filled('parent_reseller_id') ? (int) $request->input('parent_reseller_id') : null,
                'level_type'         => $levelType,
                'name'               => $name,
                'business_name'      => $biz,
                'email'              => $email,
                'password_hash'      => Hash::make($pass ?: 'reseller123'),
                'phone'              => trim((string) $request->input('phone', '')),
                'wallet_balance'     => 0,
                'min_wallet_balance' => (float) $request->input('min_wallet_balance', 1000),
                'kartiora_share_pct' => (float) $request->input('kartiora_share_pct', 60),
                'status'             => 'active',
            ]);
            $initCredit = (float) $request->input('initial_wallet', 0);
            if ($initCredit > 0) {
                ResellerWalletService::recordTransaction($created->id, 'credit', $initCredit, 'Initial wallet credit by Super Admin', null, 'superadmin');
            }
            return redirect('/sadm012/resellers')->with('sa_flash', ['type' => 'success', 'msg' => 'Reseller "' . $biz . '" (' . $code . ') created.']);
        }

        if ($action === 'sa_reseller_status') {
            $rid    = (int) $request->input('reseller_id', 0);
            $wanted = $request->input('new_status', $request->input('status'));
            $st     = in_array($wanted, ['active', 'pending', 'suspended', 'inactive'], true) ? $wanted : 'active';
            Reseller::where('id', $rid)->update(['status' => $st]);
            $back = in_array($request->input('return_to'), self::RESELLER_SECTIONS, true) ? $request->input('return_to') : 'resellers';
            return redirect('/sadm012/' . $back)->with('sa_flash', ['type' => 'success', 'msg' => 'Reseller status updated to ' . $st . '.']);
        }

        // Reseller workspace: reply to a reseller in the Kartiora helpdesk
        if ($action === 'sa_rs_reply') {
            $rid = (int) $request->input('reseller_id', 0);
            $msg = trim((string) $request->input('message', ''));
            if ($rid > 0 && $msg !== '' && Reseller::where('id', $rid)->exists()) {
                ResellerSupportMessage::create([
                    'reseller_id' => $rid,
                    'sender_role' => 'superadmin',
                    'message'     => $msg,
                    'is_read'     => 0,
                ]);
            }
            return redirect('/sadm012/reseller-messages?reseller_id=' . $rid)->with('sa_flash', ['type' => 'success', 'msg' => 'Reply sent to reseller.']);
        }

        // Reseller workspace: manage a reseller client subscription
        if ($action === 'sa_subscription_action') {
            $cid = (int) $request->input('customer_id', 0);
            $op  = (string) $request->input('op', '');
            $c   = ResellerCustomer::find($cid);
            $msg = 'Subscription unchanged.';
            if ($c) {
                if ($op === 'suspend') {
                    $c->update(['status' => 'suspended']);
                    $msg = 'Subscription for "' . $c->business_name . '" suspended.';
                } elseif ($op === 'activate') {
                    $c->update(['status' => 'active']);
                    $msg = 'Subscription for "' . $c->business_name . '" re-activated.';
                } elseif ($op === 'renew') {
                    $base = (!empty($c->expires_at) && strtotime($c->expires_at) > time()) ? strtotime($c->expires_at) : time();
                    $ext  = $c->billing_cycle === 'yearly' ? '+1 year' : '+1 month';
                    $c->update(['status' => 'active', 'expires_at' => date('Y-m-d', strtotime($ext, $base))]);
                    $msg = 'Subscription for "' . $c->business_name . '" extended to ' . date('d M Y', strtotime($ext, $base)) . '.';
                } elseif ($op === 'expire') {
                    $c->update(['status' => 'expired']);
                    $msg = 'Subscription for "' . $c->business_name . '" marked expired.';
                }
            }
            $qs = array_filter([
                'status'      => (string) $request->input('f_status', ''),
                'reseller_id' => (int) $request->input('f_reseller', 0) ?: null,
            ]);
            return redirect('/sadm012/subscriptions' . ($qs ? '?' . http_build_query($qs) : ''))->with('sa_flash', ['type' => 'success', 'msg' => $msg]);
        }

        if ($action === 'sa_wallet_credit') {
            $rid  = (int) $request->input('reseller_id', 0);
            $type = $request->input('txn_type') === 'debit' ? 'debit' : 'credit';
            $amt  = (float) $request->input('amount', 0);
            $desc = trim((string) $request->input('description', '')) ?: 'Super Admin wallet adjustment';
            $res  = ResellerWalletService::recordTransaction($rid, $type, $amt, $desc, null, 'superadmin', false);
            return redirect('/sadm012/wallets')->with('sa_flash', [
                'type' => $res['ok'] ? 'success' : 'danger',
                'msg'  => $res['ok'] ? ('Wallet ' . $type . ' of ' . formatINR($amt) . ' recorded (' . $res['txn_code'] . ').') : $res['error'],
            ]);
        }

        if ($action === 'sa_save_razorpay') {
            $enabled   = $request->boolean('razorpay_enabled');
            $mode      = $request->input('razorpay_mode') === 'live' ? 'live' : 'test';
            $keyId     = trim((string) $request->input('razorpay_key_id', ''));
            $keySecret = trim((string) $request->input('razorpay_key_secret', ''));

            if ($enabled && $keyId === '') {
                return redirect('/sadm012/payments')->with('sa_flash', ['type' => 'danger', 'msg' => 'Razorpay Key ID is required when enabling Razorpay.']);
            }
            RazorpayService::saveConfig($enabled, $mode, $keyId, $keySecret);
            $cfg = RazorpayService::getPublicConfig();
            $note = $cfg['is_configured']
                ? 'Razorpay settings saved & active (' . strtoupper($mode) . ' mode).'
                : 'Razorpay settings saved. Enter both Key ID and Secret Key and enable to accept subscription payments.';
            return redirect('/sadm012/payments')->with('sa_flash', ['type' => 'success', 'msg' => $note]);
        }

        if ($action === 'sa_test_razorpay') {
            $res = RazorpayService::testConnection();
            return redirect('/sadm012/payments')->with('sa_flash', [
                'type' => $res['ok'] ? 'success' : 'danger',
                'msg'  => $res['ok'] ? $res['msg'] : $res['error'],
            ]);
        }

        if ($action === 'sa_save_reseller_settings') {
            foreach (['kartiora_revenue_share_pct' => 'kartiora_share_pct', 'reseller_min_wallet_balance' => 'min_wallet_balance', 'gst_rate_pct' => 'gst_pct', 'auto_approve_resellers' => 'auto_approve_resellers'] as $dbKey => $inKey) {
                if ($request->has($inKey)) {
                    PlatformSetting::updateOrCreate(['setting_key' => $dbKey], ['setting_value' => (string) $request->input($inKey)]);
                }
            }
            return redirect('/sadm012/wallets')->with('sa_flash', ['type' => 'success', 'msg' => 'Platform reseller rules saved.']);
        }

        if ($action === 'update_vendor_plan') {
            $vid = (int) $request->input('vendor_id', 0);
            $v   = Vendor::find($vid);
            if ($v) {
                $tier  = isset($plans[$request->input('plan_tier')]) ? $request->input('plan_tier') : 'starter';
                $cycle = $request->input('billing_cycle') === 'yearly' ? 'yearly' : 'monthly';
                $data  = [
                    'plan_tier'     => $tier,
                    'billing_cycle' => $cycle,
                    'plan_price'    => (float) $request->input('plan_price', getPlanPrice($tier, $cycle)),
                    'status'        => in_array($request->input('status'), ['active', 'trial', 'suspended'], true) ? $request->input('status') : 'active',
                ];
                foreach (array_keys($features) as $fk) {
                    if (\Illuminate\Support\Facades\Schema::hasColumn('vendors', $fk)) {
                        $data[$fk] = $request->filled($fk) ? 1 : 0;
                    }
                }
                $v->update($data);
                SellerActivityLog::create(['vendor_id' => $v->id, 'action_type' => 'plan_updated', 'summary' => 'Super Admin updated plan to ' . $plans[$tier]['label']]);
            }
            return redirect('/sadm012/sellers')->with('sa_flash', ['type' => 'success', 'msg' => 'Seller subscription & permissions updated.']);
        }

        if ($action === 'toggle_feature') {
            $vid = (int) $request->input('vendor_id', 0);
            $col = (string) $request->input('feature', '');
            if (array_key_exists($col, $features) && \Illuminate\Support\Facades\Schema::hasColumn('vendors', $col)) {
                $v = Vendor::find($vid);
                if ($v) {
                    $v->{$col} = empty($v->{$col}) ? 1 : 0;
                    $v->save();
                }
            }
            return redirect('/sadm012/sellers')->with('sa_flash', ['type' => 'success', 'msg' => 'Feature toggle updated.']);
        }

        if ($action === 'create_vendor') {
            $name  = trim((string) $request->input('name', ''));
            $sub   = preg_replace('/[^a-z0-9\-]/', '', strtolower(trim((string) $request->input('subdomain', ''))));
            $email = strtolower(trim((string) $request->input('owner_email', '')));
            $pass  = (string) $request->input('password', 'password123');
            if ($name === '' || $sub === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return redirect('/sadm012/onboard')->with('sa_flash', ['type' => 'danger', 'msg' => 'Store name, subdomain, and valid owner email are required.']);
            }
            if (Vendor::where('subdomain', $sub)->orWhereRaw('LOWER(owner_email) = ?', [$email])->exists()) {
                return redirect('/sadm012/onboard')->with('sa_flash', ['type' => 'danger', 'msg' => 'Subdomain or owner email already exists.']);
            }
            $tier  = isset($plans[$request->input('plan_tier')]) ? $request->input('plan_tier') : 'growth';
            $cycle = $request->input('billing_cycle') === 'yearly' ? 'yearly' : 'monthly';
            $v = Vendor::create([
                'subdomain'     => $sub,
                'name'          => $name,
                'owner_email'   => $email,
                'contact_email' => $email,
                'password_hash' => Hash::make($pass ?: 'password123'),
                'logo_initials' => makeInitials($name),
                'plan_tier'     => $tier,
                'billing_cycle' => $cycle,
                'plan_price'    => (float) $request->input('plan_price', getPlanPrice($tier, $cycle)),
                'status'        => 'active',
                'can_analytics' => $request->filled('can_analytics') ? 1 : 0,
                'can_video'     => $request->filled('can_video') ? 1 : 0,
                'can_custom_domain' => $request->filled('can_custom_domain') ? 1 : 0,
                'can_unlimited_products' => $request->filled('can_unlimited_products') ? 1 : 0,
                'can_multi_staff' => $request->filled('can_multi_staff') ? 1 : 0,
                'can_zero_fees' => $request->filled('can_zero_fees') ? 1 : 0,
            ]);
            SellerActivityLog::create(['vendor_id' => $v->id, 'action_type' => 'signup', 'summary' => 'Manually onboarded by Super Admin']);
            return redirect('/sadm012/sellers')->with('sa_flash', ['type' => 'success', 'msg' => 'Store "' . $name . '" onboarded!']);
        }

        if ($action === 'update_platform_plan') {
            $tk = (string) $request->input('tier_key', '');
            if (isset($plans[$tk])) {
                PlatformPlan::updateOrCreate(
                    ['tier_key' => $tk],
                    [
                        'label'         => trim((string) $request->input('label', $plans[$tk]['label'])),
                        'subtitle'      => trim((string) $request->input('subtitle', $plans[$tk]['subtitle'])),
                        'monthly_price' => (float) $request->input('monthly_price', $plans[$tk]['monthly_price']),
                        'yearly_price'  => (float) $request->input('yearly_price', $plans[$tk]['yearly_price']),
                        'is_popular'    => $request->filled('is_popular') ? 1 : 0,
                    ]
                );
            }
            return redirect('/sadm012/pricing')->with('sa_flash', ['type' => 'success', 'msg' => 'Plan pricing updated.']);
        }

        if ($action === 'create_offer') {
            PlatformOffer::create([
                'title'         => trim((string) $request->input('title', 'Special Offer')),
                'promo_code'    => strtoupper(trim((string) $request->input('promo_code', ''))),
                'discount_pct'  => max(0, min(90, (int) $request->input('discount_pct', 10))),
                'banner_text'   => trim((string) $request->input('banner_text', '')),
                'expires_at'    => trim((string) $request->input('expires_at', '')) ?: null,
                'is_active'     => 1,
                'show_banner'   => $request->filled('show_banner') ? 1 : 0,
            ]);
            return redirect('/sadm012/pricing')->with('sa_flash', ['type' => 'success', 'msg' => 'Promotional offer created.']);
        }

        if ($action === 'toggle_offer') {
            $oid = (int) $request->input('offer_id', 0);
            $o   = PlatformOffer::find($oid);
            if ($o) {
                $o->is_active = $o->is_active ? 0 : 1;
                $o->save();
            }
            return redirect('/sadm012/pricing')->with('sa_flash', ['type' => 'success', 'msg' => 'Offer status toggled.']);
        }

        if ($action === 'delete_offer') {
            PlatformOffer::where('id', (int) $request->input('offer_id', 0))->delete();
            return redirect('/sadm012/pricing')->with('sa_flash', ['type' => 'success', 'msg' => 'Offer deleted.']);
        }

        if ($action === 'send_support_reply') {
            $vid = (int) $request->input('vendor_id', 0);
            $msg = trim((string) $request->input('message', ''));
            if ($vid > 0 && $msg !== '') {
                SupportMessage::create([
                    'vendor_id'   => $vid,
                    'sender_role' => 'superadmin',
                    'message'     => $msg,
                    'is_read'     => 0,
                ]);
            }
            return redirect('/sadm012/messages?vendor_id=' . $vid)->with('sa_flash', ['type' => 'success', 'msg' => 'Reply sent to seller.']);
        }

        if ($action === 'edit_activity_log') {
            $lid = (int) $request->input('log_id', 0);
            SellerActivityLog::where('id', $lid)->update([
                'action_type' => trim((string) $request->input('action_type', 'store_update')),
                'summary'     => trim((string) $request->input('summary', '')),
                'details'     => trim((string) $request->input('details', '')),
            ]);
            return redirect('/sadm012/activity')->with('sa_flash', ['type' => 'success', 'msg' => 'Activity log entry updated.']);
        }

        if ($action === 'delete_activity_log') {
            SellerActivityLog::where('id', (int) $request->input('log_id', 0))->delete();
            return redirect('/sadm012/activity')->with('sa_flash', ['type' => 'success', 'msg' => 'Activity log entry deleted.']);
        }

        return redirect('/sadm012/' . urlencode($section));
    }
}
