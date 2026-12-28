<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Api\LiveSyncController;
use App\Http\Controllers\Api\NotificationApiController;
use App\Http\Controllers\Api\OrderApiController;
use App\Http\Controllers\BuyerProfileController;
use App\Http\Controllers\DemoBuilderController;
use App\Http\Controllers\ForgotPasswordController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\HierarchyController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ManifestController;
use App\Http\Controllers\PartnerPortalController;
use App\Http\Controllers\PublicPagesController;
use App\Http\Controllers\ResellerAuthController;
use App\Http\Controllers\ResellerClientSupportController;
use App\Http\Controllers\ResellerController;
use App\Http\Controllers\ResellerPaymentController;
use App\Http\Controllers\ReturnRequestController;
use App\Http\Controllers\SellerInvoiceController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\StorefrontEditorController;
use App\Http\Controllers\SuperAdminAuthController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\SuperAdminUsersController;
use App\Http\Controllers\ThemeController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Kartiora Clean Extensionless Routes (Phase 1 Foundation)
|--------------------------------------------------------------------------
| Preserves exact clean URLs from .htaccess plus 301 redirects for legacy *.php URLs.
| Controllers will be progressively wired in Phases 2–4.
*/

// Dedicated Channel Partner Host (partner.kartiora.com) — serves the Channel Partner Login page directly
Route::domain(env('PARTNER_HOST', 'partner.kartiora.com'))->group(function () {
    Route::get('/', function (Request $request) {
        $resp = app(ResellerAuthController::class)->showLogin($request);
        $httpResp = $resp instanceof \Symfony\Component\HttpFoundation\Response ? $resp : response($resp);
        return $httpResp->withHeaders(['X-Robots-Tag' => 'noindex, nofollow', 'Cache-Control' => 'no-store, private']);
    })->name('partner.landing');

    Route::post('/', [ResellerAuthController::class, 'handleAuth'])
        ->middleware('throttle:10,1')
        ->name('partner.landing.post');

    Route::get('/login', function (Request $request) {
        $resp = app(ResellerAuthController::class)->showLogin($request);
        $httpResp = $resp instanceof \Symfony\Component\HttpFoundation\Response ? $resp : response($resp);
        return $httpResp->withHeaders(['X-Robots-Tag' => 'noindex, nofollow', 'Cache-Control' => 'no-store, private']);
    })->name('partner.login');

    Route::post('/login', [ResellerAuthController::class, 'handleAuth'])
        ->middleware('throttle:10,1')
        ->name('partner.login.post');

    Route::get('/register', function (Request $request) {
        $request->merge(['mode' => 'register']);
        $resp = app(ResellerAuthController::class)->showLogin($request);
        $httpResp = $resp instanceof \Symfony\Component\HttpFoundation\Response ? $resp : response($resp);
        return $httpResp->withHeaders(['X-Robots-Tag' => 'noindex, nofollow', 'Cache-Control' => 'no-store, private']);
    })->name('partner.register');

    Route::post('/register', [ResellerAuthController::class, 'handleAuth'])
        ->middleware('throttle:10,1')
        ->name('partner.register.post');

    Route::get('/join', function (Request $request) {
        $qs = $request->filled('code') ? ('?mode=register&code=' . urlencode((string) $request->query('code'))) : '?mode=register';
        return redirect('/' . $qs, 301);
    })->name('partner.join');

    Route::get('/logout', [ResellerAuthController::class, 'logout'])->name('partner.logout');

    // Partner Support Tickets & Knowledge Base on partner.kartiora.com/support/*
    Route::prefix('support')->middleware('auth.reseller')->group(function () {
        Route::get('/', [\App\Http\Controllers\Support\RequesterSupportController::class, 'index'])->defaults('support_group', 'partner')->name('partner.support.index');
        Route::get('/new', [\App\Http\Controllers\Support\RequesterSupportController::class, 'create'])->defaults('support_group', 'partner')->name('partner.support.create');
        Route::post('/tickets', [\App\Http\Controllers\Support\RequesterSupportController::class, 'store'])->defaults('support_group', 'partner')->middleware('throttle:20,1')->name('partner.support.store');
        Route::get('/tickets/{uid}', [\App\Http\Controllers\Support\RequesterSupportController::class, 'show'])->defaults('support_group', 'partner')->name('partner.support.show');
        Route::post('/tickets/{uid}/reply', [\App\Http\Controllers\Support\RequesterSupportController::class, 'reply'])->defaults('support_group', 'partner')->middleware('throttle:30,1');
        Route::post('/tickets/{uid}/reopen', [\App\Http\Controllers\Support\RequesterSupportController::class, 'reopen'])->defaults('support_group', 'partner');
        Route::post('/tickets/{uid}/close', [\App\Http\Controllers\Support\RequesterSupportController::class, 'close'])->defaults('support_group', 'partner');
        Route::post('/tickets/{uid}/csat', [\App\Http\Controllers\Support\RequesterSupportController::class, 'csat'])->defaults('support_group', 'partner');
        Route::get('/tickets/{uid}/attachments/{attachmentId}', [\App\Http\Controllers\Support\RequesterSupportController::class, 'downloadAttachment'])->defaults('support_group', 'partner')->whereNumber('attachmentId');
        Route::get('/suggest', [\App\Http\Controllers\Support\RequesterSupportController::class, 'suggestDuplicates'])->defaults('support_group', 'partner');
        Route::get('/kb', [\App\Http\Controllers\Support\RequesterSupportController::class, 'kbIndex'])->defaults('support_group', 'partner');
        Route::get('/kb/{slug}', [\App\Http\Controllers\Support\RequesterSupportController::class, 'kbShow'])->defaults('support_group', 'partner');
        Route::post('/kb/{slug}/vote', [\App\Http\Controllers\Support\RequesterSupportController::class, 'kbVote'])->defaults('support_group', 'partner');
        Route::post('/notifications/read', [\App\Http\Controllers\Support\RequesterSupportController::class, 'markNotificationsRead'])->defaults('support_group', 'partner');
        Route::post('/preferences', [\App\Http\Controllers\Support\RequesterSupportController::class, 'savePreferences'])->defaults('support_group', 'partner');
    });

    // Scoped Channel Partner Accounting Portal on partner.kartiora.com/accounting/*
    Route::prefix('accounting')->middleware('auth.reseller')->group(function () {
        Route::get('/', [\App\Http\Controllers\PartnerAccountingController::class, 'dashboard'])->name('partner.accounting.dashboard');
        Route::get('/commissions', [\App\Http\Controllers\PartnerAccountingController::class, 'commissions'])->name('partner.accounting.commissions');
        Route::get('/payouts', [\App\Http\Controllers\PartnerAccountingController::class, 'payouts'])->name('partner.accounting.payouts');
        Route::get('/expenses', [\App\Http\Controllers\PartnerAccountingController::class, 'expenses'])->name('partner.accounting.expenses');
        Route::post('/expenses', [\App\Http\Controllers\PartnerAccountingController::class, 'storeExpense']);
        Route::post('/expenses/{id}/delete', [\App\Http\Controllers\PartnerAccountingController::class, 'deleteExpense'])->whereNumber('id');
        Route::get('/statement', [\App\Http\Controllers\PartnerAccountingController::class, 'statement'])->name('partner.accounting.statement');
    });
});

// Root -> Kartiora Premium SaaS Landing Page (or ?store=<slug> redirect for legacy links)
Route::get('/', function (Request $request) {
    if ($request->filled('store')) {
        $qs = $request->filled('preview') ? ('?preview=' . urlencode((string) $request->query('preview'))) : '';
        return redirect('/store/' . urlencode((string) $request->query('store')) . $qs, 301);
    }
    return view('public.landing');
})->name('home');

// Health check endpoint (exposes no sensitive data)
Route::get('/health', function () {
    $checks = ['db' => 'ok', 'cache' => 'ok', 'storage' => 'ok'];
    $healthy = true;

    try {
        \Illuminate\Support\Facades\DB::select('SELECT 1');
    } catch (\Throwable $e) {
        $checks['db'] = 'error';
        $healthy = false;
    }

    try {
        \Illuminate\Support\Facades\Cache::put('health_ping', '1', 10);
        if (\Illuminate\Support\Facades\Cache::get('health_ping') !== '1') {
            $checks['cache'] = 'error';
            $healthy = false;
        }
    } catch (\Throwable $e) {
        $checks['cache'] = 'error';
        $healthy = false;
    }

    if (!is_writable(storage_path('logs'))) {
        $checks['storage'] = 'error';
        $healthy = false;
    }

    return response()->json([
        'status'    => $healthy ? 'ok' : 'degraded',
        'checks'    => $checks,
        'timestamp' => now()->toIso8601String(),
    ], $healthy ? 200 : 503);
})->name('health');

// PWA Manifest (served at exact legacy URL /manifest.php and clean /manifest.json)
Route::get('/manifest.php', [ManifestController::class, 'show'])->name('manifest.php');
Route::get('/manifest.json', [ManifestController::class, 'show'])->name('manifest.json');

// Public Marketing & Auth Pages
Route::get('/login', [LandingController::class, 'showLogin'])->name('login');
Route::post('/login', [LandingController::class, 'handleAuth'])->middleware('throttle:10,1')->name('login.post');
Route::get('/logout', [LandingController::class, 'logout'])->name('logout');
Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->middleware('throttle:20,1')->name('auth.google');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->middleware('throttle:20,1')->name('auth.google.callback');
Route::get('/forgot-password', [ForgotPasswordController::class, 'showRequestForm'])->name('password.request');
Route::post('/forgot-password/send-otp', [ForgotPasswordController::class, 'sendOtp'])->middleware('throttle:20,1')->name('password.send_otp');
Route::get('/forgot-password/verify', [ForgotPasswordController::class, 'showVerifyForm'])->name('password.verify.form');
Route::post('/forgot-password/verify', [ForgotPasswordController::class, 'verifyOtp'])->middleware('throttle:10,1')->name('password.verify_otp');
Route::get('/forgot-password/reset', [ForgotPasswordController::class, 'showResetForm'])->name('password.reset.form');
Route::post('/forgot-password/reset', [ForgotPasswordController::class, 'resetPassword'])->middleware('throttle:10,1')->name('password.update');
Route::get('/pricing', [PublicPagesController::class, 'pricing'])->name('pricing');
Route::get('/features', [PublicPagesController::class, 'features'])->name('features');
Route::get('/how-it-works', [PublicPagesController::class, 'howItWorks'])->name('how-it-works');
Route::get('/faq', [PublicPagesController::class, 'faq'])->name('faq');
Route::get('/privacy', fn () => app(PublicPagesController::class)->legal('privacy'))->name('legal.privacy');
Route::get('/terms', fn () => app(PublicPagesController::class)->legal('terms'))->name('legal.terms');
Route::get('/refund-policy', fn () => app(PublicPagesController::class)->legal('refund-policy'))->name('legal.refund');
Route::get('/sitemap.xml', [PublicPagesController::class, 'sitemap'])->name('sitemap');
Route::get('/join', [HierarchyController::class, 'showJoin'])->name('reseller.join');
Route::post('/join', [HierarchyController::class, 'handleJoin'])->middleware('throttle:10,1')->name('reseller.join.post');
Route::get('/demo-builder', [DemoBuilderController::class, 'show'])->name('demo-builder');
Route::post('/demo-builder', [DemoBuilderController::class, 'handlePost'])->name('demo-builder.post');
Route::match(['get', 'post'], '/seller-onboarding', [PublicPagesController::class, 'sellerOnboarding'])->name('seller-onboarding');
Route::match(['get', 'post'], '/payment-gateway', [PublicPagesController::class, 'paymentGateway'])->name('payment-gateway');
Route::get('/buyer-profile', [BuyerProfileController::class, 'show'])->middleware('theme.resolve')->name('buyer-profile');
Route::post('/buyer-profile', [BuyerProfileController::class, 'handlePost'])->middleware('theme.resolve')->name('buyer-profile.post');
Route::post('/buyer/addresses', [BuyerProfileController::class, 'saveAddress'])->middleware('throttle:30,1')->name('buyer.addresses.save');
Route::put('/buyer/addresses/{id}', [BuyerProfileController::class, 'saveAddress'])->whereNumber('id')->middleware('throttle:30,1')->name('buyer.addresses.update');
Route::get('/invoice/verify/{publicId}', [SellerInvoiceController::class, 'verifyPublic'])->middleware('throttle:30,1')->name('invoice.verify');
Route::get('/invoice/download/{publicId}', [SellerInvoiceController::class, 'downloadGuestSigned'])->middleware(['signed', 'throttle:20,1'])->name('invoice.guest_download');
Route::get('/buyer/invoice/{publicId}/download', [SellerInvoiceController::class, 'downloadBuyer'])->middleware('throttle:20,1')->name('buyer.invoice.download');
Route::get('/track', [StorefrontController::class, 'track'])->middleware('theme.resolve')->name('track');

// Public Storefronts (/store/{slug}) — all buyer-facing routes resolved through active theme
Route::prefix('store/{slug}')->where(['slug' => '[a-zA-Z0-9\-]+'])->middleware('theme.resolve')->group(function () {
    Route::match(['get', 'post'], '/', [StorefrontController::class, 'show'])->name('store.show');
    Route::get('/categories', [StorefrontController::class, 'categories'])->name('store.categories');
    Route::get('/products', [StorefrontController::class, 'products'])->name('store.products');
    Route::get('/search', [StorefrontController::class, 'search'])->name('store.search');
    Route::match(['get', 'post'], '/product/{id}', [StorefrontController::class, 'product'])
        ->whereNumber('id')->name('store.product');
    Route::get('/cart', [StorefrontController::class, 'cart'])->name('store.cart');
    Route::get('/checkout', [StorefrontController::class, 'checkout'])->name('store.checkout');
    Route::get('/order-confirmation/{orderCode?}', [StorefrontController::class, 'orderConfirmation'])->name('store.order_confirmation');
    Route::get('/return/{orderCode}', [ReturnRequestController::class, 'show'])->name('store.return.show');
    Route::post('/return/{orderCode}', [ReturnRequestController::class, 'submit'])->name('store.return.submit');
    Route::get('/track', [StorefrontController::class, 'track'])->name('store.track');

    // Store-scoped Buyer Auth
    Route::match(['get', 'post'], '/login', [StorefrontController::class, 'buyerLogin'])->name('store.auth.login');
    Route::match(['get', 'post'], '/register', [StorefrontController::class, 'buyerRegister'])->name('store.auth.register');
    Route::match(['get', 'post'], '/forgot-password', [StorefrontController::class, 'buyerForgotPassword'])->name('store.auth.forgot');
    Route::match(['get', 'post'], '/reset-password', [StorefrontController::class, 'buyerResetPassword'])->name('store.auth.reset');
    Route::get('/logout', [StorefrontController::class, 'buyerLogout'])->name('store.auth.logout');

    // Store-scoped Buyer Account
    Route::get('/account', [StorefrontController::class, 'accountDashboard'])->name('store.account.dashboard');
    Route::match(['get', 'post'], '/account/profile', [StorefrontController::class, 'accountProfile'])->name('store.account.profile');
    Route::get('/account/orders', [StorefrontController::class, 'accountOrders'])->name('store.account.orders');
    Route::get('/account/orders/{orderCode}', [StorefrontController::class, 'accountOrderDetail'])->name('store.account.order_detail');
    Route::match(['get', 'post'], '/account/addresses', [StorefrontController::class, 'accountAddresses'])->name('store.account.addresses');
    Route::get('/account/wishlist', [StorefrontController::class, 'accountWishlist'])->name('store.account.wishlist');

    // Store-scoped Static & Contact Pages
    Route::get('/pages/{page}', [StorefrontController::class, 'staticPage'])
        ->whereIn('page', ['about', 'privacy', 'terms', 'refund-policy', 'faq'])
        ->name('store.pages.static');
    Route::match(['get', 'post'], '/contact', [StorefrontController::class, 'contactPage'])->name('store.pages.contact');
});

// Seller Store Studio (/admin/{tab}) — protected by auth.seller (supports ?preview=demo + Super Admin impersonation)
Route::get('/admin', fn () => redirect('/admin/store'))->name('admin.home');

// Storefront Editor (separate section with live preview, drafts, publish & version history)
Route::prefix('admin/editor')->middleware('auth.seller')->group(function () {
    Route::get('/', [StorefrontEditorController::class, 'index'])->name('admin.editor');
    Route::get('/state', [StorefrontEditorController::class, 'state'])->name('admin.editor.state');
    Route::post('/draft', [StorefrontEditorController::class, 'saveDraft'])->name('admin.editor.draft');
    Route::post('/publish', [StorefrontEditorController::class, 'publish'])->name('admin.editor.publish');
    Route::post('/discard', [StorefrontEditorController::class, 'discard'])->name('admin.editor.discard');
    Route::post('/revert', [StorefrontEditorController::class, 'revert'])->name('admin.editor.revert');
    Route::post('/copy-theme', [StorefrontEditorController::class, 'copyTheme'])->name('admin.editor.copy_theme');
    Route::post('/restore/{versionId}', [StorefrontEditorController::class, 'restore'])->whereNumber('versionId')->name('admin.editor.restore');
    Route::post('/upload', [StorefrontEditorController::class, 'upload'])->name('admin.editor.upload');
    Route::post('/preview', [StorefrontEditorController::class, 'preview'])->name('admin.editor.preview');
});

Route::prefix('admin/themes')->middleware('auth.seller')->group(function () {
    Route::get('/', [ThemeController::class, 'sellerIndex'])->name('admin.themes');
    Route::post('/{id}/select', [ThemeController::class, 'sellerSelect'])->whereNumber('id')->name('admin.themes.select');
    Route::get('/{id}/preview', [ThemeController::class, 'sellerPreview'])->whereNumber('id')->name('admin.themes.preview');
    Route::match(['get', 'post'], '/{id}/customize', [ThemeController::class, 'sellerCustomize'])->whereNumber('id')->name('admin.themes.customize');
});
Route::get('/admin/billing', [AccountingController::class, 'clientSelfBilling'])->middleware('auth.seller')->name('admin.billing');
Route::get('/admin/orders/{orderId}/invoice', [SellerInvoiceController::class, 'downloadOrderInvoice'])
    ->middleware('auth.seller')->whereNumber('orderId')->name('admin.orders.invoice');
Route::get('/admin/orders/{orderId}/shipping-label', [SellerInvoiceController::class, 'downloadShippingLabel'])
    ->middleware('auth.seller')->whereNumber('orderId')->name('admin.orders.shipping_label');

Route::prefix('admin/invoices')->middleware('auth.seller')->group(function () {
    Route::get('/', [SellerInvoiceController::class, 'index'])->name('admin.invoices.index');
    Route::get('/settings', [SellerInvoiceController::class, 'settings'])->name('admin.invoices.settings');
    Route::post('/settings', [SellerInvoiceController::class, 'saveSettings'])->name('admin.invoices.settings.save');
    Route::get('/export-csv', [SellerInvoiceController::class, 'exportCsv'])->name('admin.invoices.export_csv');
    Route::post('/bulk-zip', [SellerInvoiceController::class, 'bulkZip'])->name('admin.invoices.bulk_zip');
    Route::post('/order/{orderId}/generate', [SellerInvoiceController::class, 'generateForOrder'])->whereNumber('orderId')->name('admin.invoices.generate');
    Route::get('/{publicId}', [SellerInvoiceController::class, 'show'])->name('admin.invoices.show');
    Route::get('/{publicId}/download', [SellerInvoiceController::class, 'downloadSeller'])->middleware('throttle:30,1')->name('admin.invoices.download');
    Route::post('/{publicId}/resend', [SellerInvoiceController::class, 'resendEmail'])->middleware('throttle:10,1')->name('admin.invoices.resend');
    Route::post('/{publicId}/credit-note', [SellerInvoiceController::class, 'issueCreditNote'])->name('admin.invoices.credit_note');
});
Route::get('/admin/upgrade', [AdminController::class, 'showUpgrade'])->middleware('auth.seller')->name('admin.upgrade');
Route::post('/admin/upgrade', [AdminController::class, 'handleUpgrade'])->middleware('auth.seller')->name('admin.upgrade.post');
Route::post('/admin/upgrade/verify', [AdminController::class, 'verifyUpgradePayment'])->middleware('auth.seller')->name('admin.upgrade.verify');
Route::post('/admin/security/password-otp/send', [\App\Http\Controllers\PasswordOtpController::class, 'sendSellerOtp'])->middleware(['auth.seller', 'throttle:10,1'])->name('admin.password_otp.send');
Route::post('/admin/security/password-otp/verify-change', [\App\Http\Controllers\PasswordOtpController::class, 'verifySellerOtpAndChange'])->middleware(['auth.seller', 'throttle:10,1'])->name('admin.password_otp.verify');

// Seller Support Tickets & Help Center (/admin/support/*) — strictly isolated from partners
Route::prefix('admin/support')->middleware('auth.seller')->group(function () {
    Route::get('/', [\App\Http\Controllers\Support\RequesterSupportController::class, 'index'])->defaults('support_group', 'seller')->name('seller.support.index');
    Route::get('/new', [\App\Http\Controllers\Support\RequesterSupportController::class, 'create'])->defaults('support_group', 'seller')->name('seller.support.create');
    Route::post('/tickets', [\App\Http\Controllers\Support\RequesterSupportController::class, 'store'])->defaults('support_group', 'seller')->middleware('throttle:20,1')->name('seller.support.store');
    Route::get('/tickets/{uid}', [\App\Http\Controllers\Support\RequesterSupportController::class, 'show'])->defaults('support_group', 'seller')->name('seller.support.show');
    Route::post('/tickets/{uid}/reply', [\App\Http\Controllers\Support\RequesterSupportController::class, 'reply'])->defaults('support_group', 'seller')->middleware('throttle:30,1');
    Route::post('/tickets/{uid}/reopen', [\App\Http\Controllers\Support\RequesterSupportController::class, 'reopen'])->defaults('support_group', 'seller');
    Route::post('/tickets/{uid}/close', [\App\Http\Controllers\Support\RequesterSupportController::class, 'close'])->defaults('support_group', 'seller');
    Route::post('/tickets/{uid}/csat', [\App\Http\Controllers\Support\RequesterSupportController::class, 'csat'])->defaults('support_group', 'seller');
    Route::get('/tickets/{uid}/attachments/{attachmentId}', [\App\Http\Controllers\Support\RequesterSupportController::class, 'downloadAttachment'])->defaults('support_group', 'seller')->whereNumber('attachmentId');
    Route::get('/suggest', [\App\Http\Controllers\Support\RequesterSupportController::class, 'suggestDuplicates'])->defaults('support_group', 'seller');
    Route::get('/kb', [\App\Http\Controllers\Support\RequesterSupportController::class, 'kbIndex'])->defaults('support_group', 'seller');
    Route::get('/kb/{slug}', [\App\Http\Controllers\Support\RequesterSupportController::class, 'kbShow'])->defaults('support_group', 'seller');
    Route::post('/kb/{slug}/vote', [\App\Http\Controllers\Support\RequesterSupportController::class, 'kbVote'])->defaults('support_group', 'seller');
    Route::post('/notifications/read', [\App\Http\Controllers\Support\RequesterSupportController::class, 'markNotificationsRead'])->defaults('support_group', 'seller');
    Route::post('/preferences', [\App\Http\Controllers\Support\RequesterSupportController::class, 'savePreferences'])->defaults('support_group', 'seller');
});
Route::match(['get', 'post'], '/admin/{tab}', [AdminController::class, 'showTab'])
    ->middleware('auth.seller')
    ->whereIn('tab', ['store', 'products', 'inventory', 'categories', 'orders', 'returns', 'payments', 'payment-approvals', 'loyalty', 'analytics', 'notifications', 'support', 'staff'])
    ->name('admin.tab');

// White-label partner portals disabled — redirect all /partner/{slug}* to Kartiora main login
Route::prefix('partner/{slug}')->where(['slug' => '[a-zA-Z0-9\-]+'])->group(function () {
    Route::any('/{any?}', fn () => redirect('/login', 302))->where('any', '.*');
});

// Channel Partner Console & Auth (/cptr/*) — enforced onto partner.kartiora.com in production
Route::prefix('cptr')->middleware('partner.host')->group(function () {
    Route::get('/', fn () => redirect('/cptr/overview'))->name('reseller.home');
    Route::get('/login', [ResellerAuthController::class, 'showLogin'])->name('reseller.login');
    Route::post('/login', [ResellerAuthController::class, 'handleAuth'])->middleware('throttle:10,1')->name('reseller.login.post');
    Route::get('/logout', [ResellerAuthController::class, 'logout'])->name('reseller.logout');
    Route::get('/kyc', [ResellerAuthController::class, 'showKyc'])->middleware('auth.reseller')->name('reseller.kyc');
    Route::post('/kyc', [ResellerAuthController::class, 'saveKyc'])->middleware('auth.reseller')->name('reseller.kyc.save');
    Route::get('/invite/{code}', fn (string $code) => redirect('/cptr/login?mode=register&code=' . urlencode(strtoupper(trim($code))) . '&locked=1'))->where(['code' => '[A-Za-z0-9\-]+'])->name('reseller.invite.redirect');
    Route::match(['get', 'post'], '/payment-gateway', [ResellerPaymentController::class, 'handle'])->name('reseller.payment-gateway');
    Route::match(['get', 'post'], '/client-support', [ResellerClientSupportController::class, 'handle'])->name('reseller.client-support');
    Route::middleware('auth.reseller')->group(function () {
        Route::get('/network', [HierarchyController::class, 'resellerNetwork'])->name('reseller.network');
        Route::get('/targets', [\App\Http\Controllers\PartnerTargetController::class, 'index'])->name('reseller.targets');
        Route::get('/performance', [\App\Http\Controllers\PartnerPerformanceController::class, 'resellerIndex'])->name('reseller.performance');
        Route::post('/performance/{id}/revoke', [\App\Http\Controllers\PartnerPerformanceController::class, 'resellerRevoke'])->whereNumber('id')->name('reseller.performance.revoke');
        Route::post('/performance/{id}/reactivate', [\App\Http\Controllers\PartnerPerformanceController::class, 'resellerReactivate'])->whereNumber('id')->name('reseller.performance.reactivate');
        Route::post('/security/password-otp/send', [\App\Http\Controllers\PasswordOtpController::class, 'sendPartnerOtp'])->middleware('throttle:10,1')->name('reseller.password_otp.send');
        Route::post('/security/password-otp/verify-change', [\App\Http\Controllers\PasswordOtpController::class, 'verifyPartnerOtpAndChange'])->middleware('throttle:10,1')->name('reseller.password_otp.verify');
        Route::get('/set-targets', [\App\Http\Controllers\PartnerTargetController::class, 'setTargets'])->name('reseller.set_targets');
        Route::post('/targets/seller-invites/generate', [\App\Http\Controllers\PartnerTargetController::class, 'generateSellerInvite'])->name('reseller.targets.seller_invites.generate');
        Route::post('/targets/seller-invites/{id}/revoke', [\App\Http\Controllers\PartnerTargetController::class, 'revokeSellerInvite'])->whereNumber('id')->name('reseller.targets.seller_invites.revoke');
        Route::post('/targets/assign', [\App\Http\Controllers\PartnerTargetController::class, 'assignDownlineTarget'])->name('reseller.targets.assign');
        Route::prefix('tickets')->group(function () {
            Route::get('/', [\App\Http\Controllers\Support\RequesterSupportController::class, 'index'])->defaults('support_group', 'partner')->name('reseller.tickets.index');
            Route::get('/new', [\App\Http\Controllers\Support\RequesterSupportController::class, 'create'])->defaults('support_group', 'partner')->name('reseller.tickets.create');
            Route::post('/tickets', [\App\Http\Controllers\Support\RequesterSupportController::class, 'store'])->defaults('support_group', 'partner')->middleware('throttle:20,1')->name('reseller.tickets.store');
            Route::get('/tickets/{uid}', [\App\Http\Controllers\Support\RequesterSupportController::class, 'show'])->defaults('support_group', 'partner')->name('reseller.tickets.show');
            Route::post('/tickets/{uid}/reply', [\App\Http\Controllers\Support\RequesterSupportController::class, 'reply'])->defaults('support_group', 'partner')->middleware('throttle:30,1');
            Route::post('/tickets/{uid}/reopen', [\App\Http\Controllers\Support\RequesterSupportController::class, 'reopen'])->defaults('support_group', 'partner');
            Route::post('/tickets/{uid}/close', [\App\Http\Controllers\Support\RequesterSupportController::class, 'close'])->defaults('support_group', 'partner');
            Route::post('/tickets/{uid}/csat', [\App\Http\Controllers\Support\RequesterSupportController::class, 'csat'])->defaults('support_group', 'partner');
            Route::get('/tickets/{uid}/attachments/{attachmentId}', [\App\Http\Controllers\Support\RequesterSupportController::class, 'downloadAttachment'])->defaults('support_group', 'partner')->whereNumber('attachmentId');
            Route::get('/suggest', [\App\Http\Controllers\Support\RequesterSupportController::class, 'suggestDuplicates'])->defaults('support_group', 'partner');
            Route::get('/kb', [\App\Http\Controllers\Support\RequesterSupportController::class, 'kbIndex'])->defaults('support_group', 'partner');
            Route::get('/kb/{slug}', [\App\Http\Controllers\Support\RequesterSupportController::class, 'kbShow'])->defaults('support_group', 'partner');
            Route::post('/kb/{slug}/vote', [\App\Http\Controllers\Support\RequesterSupportController::class, 'kbVote'])->defaults('support_group', 'partner');
            Route::post('/notifications/read', [\App\Http\Controllers\Support\RequesterSupportController::class, 'markNotificationsRead'])->defaults('support_group', 'partner');
            Route::post('/preferences', [\App\Http\Controllers\Support\RequesterSupportController::class, 'savePreferences'])->defaults('support_group', 'partner');
        });
        Route::get('/network/children/{parentId?}', [HierarchyController::class, 'resellerTreeChildren'])->name('reseller.network.children');
        Route::get('/network/reseller/{id}', [HierarchyController::class, 'resellerSubtreeDetail'])->whereNumber('id')->name('reseller.network.detail');
        Route::post('/network/invites/generate', [HierarchyController::class, 'resellerGenerateInvite'])->name('reseller.network.invites.generate');
        Route::post('/network/invites/{id}/revoke', [HierarchyController::class, 'resellerRevokeInvite'])->whereNumber('id')->name('reseller.network.invites.revoke');
        Route::post('/network/permanent-invite/regenerate', [HierarchyController::class, 'resellerRegeneratePermanentInvite'])->name('reseller.network.permanent_invite.regenerate');
        Route::get('/customer/{id}', [ResellerController::class, 'showCustomerAnalytics'])->whereNumber('id')->name('reseller.customer.analytics');
        Route::prefix('accounting')->group(function () {
            Route::get('/', [\App\Http\Controllers\PartnerAccountingController::class, 'dashboard'])->name('reseller.accounting.dashboard');
            Route::get('/commissions', [\App\Http\Controllers\PartnerAccountingController::class, 'commissions'])->name('reseller.accounting.commissions');
            Route::get('/payouts', [\App\Http\Controllers\PartnerAccountingController::class, 'payouts'])->name('reseller.accounting.payouts');
            Route::get('/expenses', [\App\Http\Controllers\PartnerAccountingController::class, 'expenses'])->name('reseller.accounting.expenses');
            Route::post('/expenses', [\App\Http\Controllers\PartnerAccountingController::class, 'storeExpense']);
            Route::post('/expenses/{id}/delete', [\App\Http\Controllers\PartnerAccountingController::class, 'deleteExpense'])->whereNumber('id');
            Route::get('/statement', [\App\Http\Controllers\PartnerAccountingController::class, 'statement'])->name('reseller.accounting.statement');
        });
        Route::get('/statement', fn (Request $r) => redirect('/cptr/accounting/statement' . ($r->getQueryString() ? '?' . $r->getQueryString() : '')))->name('reseller.statement');
    });
    Route::get('/{disabledTab}', fn () => redirect('/cptr/overview'))
        ->whereIn('disabledTab', ['brand', 'pricing', 'marketing']);
    Route::match(['get', 'post'], '/{tab}', [ResellerController::class, 'showTab'])
        ->middleware('auth.reseller')
        ->whereIn('tab', ['overview', 'customers', 'enroll', 'wallet', 'support', 'staff'])
        ->name('reseller.tab');
});

// Super Admin Console & Auth (/sadm012/*)
Route::prefix('sadm012')->group(function () {
    Route::get('/', fn () => redirect('/sadm012/overview'))->name('superadmin.home');
    Route::get('/login', [SuperAdminAuthController::class, 'showLogin'])->name('superadmin.login');
    Route::post('/login', [SuperAdminAuthController::class, 'login'])->middleware('throttle:10,1')->name('superadmin.login.post');
    Route::get('/logout', [SuperAdminAuthController::class, 'logout'])->name('superadmin.logout');

    // Support Staff & Super Admin Unified Ticket Workspace (/sadm012/tickets/*)
    Route::prefix('tickets')->middleware('auth.support_staff')->group(function () {
        Route::get('/', [\App\Http\Controllers\Support\StaffSupportController::class, 'inbox'])->name('support.staff.inbox');
        Route::post('/bulk', [\App\Http\Controllers\Support\StaffSupportController::class, 'bulkAction'])->name('support.staff.bulk');
        Route::get('/reports', [\App\Http\Controllers\Support\StaffSupportController::class, 'reports'])->name('support.staff.reports');
        Route::get('/export-csv', [\App\Http\Controllers\Support\StaffSupportController::class, 'exportCsv'])->name('support.staff.export');
        Route::get('/manage', [\App\Http\Controllers\Support\StaffSupportController::class, 'manage'])->name('support.staff.manage');
        Route::post('/manage/kb', [\App\Http\Controllers\Support\StaffSupportController::class, 'saveKbArticle']);
        Route::post('/manage/announcements', [\App\Http\Controllers\Support\StaffSupportController::class, 'saveAnnouncement']);
        Route::post('/manage/announcements/{id}/toggle', [\App\Http\Controllers\Support\StaffSupportController::class, 'toggleAnnouncement'])->whereNumber('id');
        Route::post('/manage/known-issues', [\App\Http\Controllers\Support\StaffSupportController::class, 'saveKnownIssue']);
        Route::post('/manage/macros', [\App\Http\Controllers\Support\StaffSupportController::class, 'saveMacro']);
        Route::post('/manage/rules', [\App\Http\Controllers\Support\StaffSupportController::class, 'saveRule']);
        Route::post('/manage/agents', [\App\Http\Controllers\Support\StaffSupportController::class, 'saveAgent']);
        Route::post('/manage/settings', [\App\Http\Controllers\Support\StaffSupportController::class, 'saveSettings']);
        Route::get('/{uid}', [\App\Http\Controllers\Support\StaffSupportController::class, 'show'])->name('support.staff.show');
        Route::post('/{uid}/reply', [\App\Http\Controllers\Support\StaffSupportController::class, 'reply']);
        Route::post('/{uid}/meta', [\App\Http\Controllers\Support\StaffSupportController::class, 'updateMeta']);
        Route::post('/{uid}/merge', [\App\Http\Controllers\Support\StaffSupportController::class, 'merge']);
        Route::post('/{uid}/split/{messageId}', [\App\Http\Controllers\Support\StaffSupportController::class, 'split'])->whereNumber('messageId');
        Route::post('/{uid}/link', [\App\Http\Controllers\Support\StaffSupportController::class, 'linkTicket']);
        Route::post('/{uid}/escalate', [\App\Http\Controllers\Support\StaffSupportController::class, 'escalateEngineering']);
        Route::post('/{uid}/presence', [\App\Http\Controllers\Support\StaffSupportController::class, 'presenceHeartbeat']);
        Route::get('/{uid}/attachments/{attachmentId}', [\App\Http\Controllers\Support\StaffSupportController::class, 'downloadAttachment'])->whereNumber('attachmentId');
    });
    Route::prefix('performance')->middleware('auth.superadmin')->group(function () {
        Route::get('/', [\App\Http\Controllers\PartnerPerformanceController::class, 'adminIndex'])->name('superadmin.performance');
        Route::post('/{id}/revoke', [\App\Http\Controllers\PartnerPerformanceController::class, 'adminRevoke'])->whereNumber('id')->name('superadmin.performance.revoke');
        Route::post('/{id}/reactivate', [\App\Http\Controllers\PartnerPerformanceController::class, 'adminReactivate'])->whereNumber('id')->name('superadmin.performance.reactivate');
    });
    Route::prefix('hierarchy')->middleware('auth.superadmin')->group(function () {
        Route::get('/', [HierarchyController::class, 'adminIndex'])->name('superadmin.hierarchy');
        Route::get('/tree', [HierarchyController::class, 'adminFullscreenTree'])->name('superadmin.hierarchy.tree');
        Route::get('/children/{parentId?}', [HierarchyController::class, 'adminTreeChildren'])->name('superadmin.hierarchy.children');
        Route::get('/reseller/{id}', [HierarchyController::class, 'adminResellerDetail'])->whereNumber('id')->name('superadmin.hierarchy.detail');
        Route::get('/reseller/{id}/impersonate', [HierarchyController::class, 'adminImpersonateReseller'])->whereNumber('id')->name('superadmin.hierarchy.impersonate');
        Route::get('/stop-impersonate', [HierarchyController::class, 'adminStopImpersonate'])->name('superadmin.hierarchy.stop_impersonate');
        Route::post('/tiers', [HierarchyController::class, 'adminSaveTiers'])->name('superadmin.hierarchy.tiers');
        Route::post('/reseller/create', [HierarchyController::class, 'adminCreateReseller'])->name('superadmin.hierarchy.create');
        Route::post('/reseller/{id}/move', [HierarchyController::class, 'adminMoveReseller'])->whereNumber('id')->name('superadmin.hierarchy.move');
        Route::post('/reseller/{id}/status', [HierarchyController::class, 'adminUpdateStatus'])->whereNumber('id')->name('superadmin.hierarchy.status');
        Route::post('/invites/generate', [HierarchyController::class, 'adminGenerateInvite'])->name('superadmin.hierarchy.invites.generate');
        Route::post('/invites/{id}/revoke', [HierarchyController::class, 'adminRevokeInvite'])->whereNumber('id')->name('superadmin.hierarchy.invites.revoke');
        Route::post('/targets/assign', [\App\Http\Controllers\PartnerTargetController::class, 'adminAssignTarget'])->name('superadmin.hierarchy.targets.assign');
        Route::get('/export-csv', [HierarchyController::class, 'adminExportCsv'])->name('superadmin.hierarchy.export');
    });
    Route::prefix('themes')->middleware('auth.superadmin')->group(function () {
        Route::get('/', [ThemeController::class, 'adminIndex'])->name('superadmin.themes');
        Route::post('/upload', [ThemeController::class, 'adminUpload'])->name('superadmin.themes.upload');
        Route::post('/{id}/activate', [ThemeController::class, 'adminActivate'])->whereNumber('id')->name('superadmin.themes.activate');
        Route::post('/{id}/disable', [ThemeController::class, 'adminDisable'])->whereNumber('id')->name('superadmin.themes.disable');
        Route::get('/{id}/preview', [ThemeController::class, 'adminPreview'])->whereNumber('id')->name('superadmin.themes.preview');
    });
    Route::prefix('users')->middleware('auth.superadmin')->group(function () {
        Route::get('/', [SuperAdminUsersController::class, 'index'])->name('superadmin.users');
        Route::post('/create', [SuperAdminUsersController::class, 'store'])->name('superadmin.users.create');
        Route::post('/{category}/{id}/password', [SuperAdminUsersController::class, 'changePassword'])->whereNumber('id')->name('superadmin.users.password');
        Route::post('/{category}/{id}/delete', [SuperAdminUsersController::class, 'destroy'])->whereNumber('id')->name('superadmin.users.delete');
    });
    Route::match(['get', 'post'], '/{section}', [SuperAdminController::class, 'showSection'])
        ->middleware('auth.superadmin')
        ->whereIn('section', ['overview', 'resellers', 'wallets', 'payments', 'sellers', 'onboard', 'pricing', 'messages', 'activity', 'reseller-overview', 'subscriptions', 'reseller-messages'])
        ->name('superadmin.section');
});

// Support Agent standalone login & Inbound Email Webhook (disabled until configured)
Route::get('/support-staff/login', [\App\Http\Controllers\Support\StaffSupportController::class, 'showLogin'])->name('support.staff.login');
Route::post('/support-staff/login', [\App\Http\Controllers\Support\StaffSupportController::class, 'login'])->middleware('throttle:10,1');
Route::get('/support-staff/logout', [\App\Http\Controllers\Support\StaffSupportController::class, 'logout'])->name('support.staff.logout');
Route::post('/api/support/inbound-email', [\App\Http\Controllers\Support\InboundEmailController::class, 'receive'])->middleware('throttle:60,1');

// Accounting Module (/accounting/*) — Accountant, Accounts Manager, Auditor, Super Admin
Route::prefix('accounting')->group(function () {
    Route::get('/', fn () => redirect('/accounting/dashboard'))->name('accounting.home');
    Route::get('/login', [AccountingController::class, 'showLogin'])->name('accounting.login');
    Route::post('/login', [AccountingController::class, 'login'])->middleware('throttle:10,1')->name('accounting.login.post');
    Route::get('/logout', [AccountingController::class, 'logout'])->name('accounting.logout');

    // Read-only routes (Auditor, Accountant, Accounts Manager, Super Admin)
    Route::middleware('auth.accounting')->group(function () {
        Route::get('/dashboard', [AccountingController::class, 'dashboard'])->name('accounting.dashboard');
        Route::get('/resellers', [AccountingController::class, 'resellers'])->name('accounting.resellers');
        Route::get('/resellers/{id}/statement', [AccountingController::class, 'resellerStatement'])->whereNumber('id')->name('accounting.reseller.statement');
        Route::get('/clients', [AccountingController::class, 'clients'])->name('accounting.clients');
        Route::get('/invoices/{id}/print', [AccountingController::class, 'invoicePrint'])->whereNumber('id')->name('accounting.invoice.print');
        Route::get('/ledger', [AccountingController::class, 'ledger'])->name('accounting.ledger');
        Route::get('/reconciliation', [AccountingController::class, 'reconciliation'])->name('accounting.reconciliation');
        Route::get('/expenses', [AccountingController::class, 'expenses'])->name('accounting.expenses');
        Route::get('/reports', [AccountingController::class, 'reports'])->name('accounting.reports');
        Route::get('/reports/export/{type}', [AccountingController::class, 'exportCsv'])->whereIn('type', ['gstr1', 'tds', 'trial_balance'])->name('accounting.reports.export');
        Route::get('/files/{type}/{id}', [AccountingController::class, 'downloadPrivateFile'])->whereIn('type', ['proof', 'receipt'])->whereNumber('id')->name('accounting.files.download');
    });

    // Write routes (Accountant, Accounts Manager, Super Admin — Auditor blocked with 403)
    Route::middleware('auth.accounting:write')->group(function () {
        Route::post('/payouts/batch', [AccountingController::class, 'createPayoutBatch'])->name('accounting.payouts.create');
        Route::post('/payouts/item/{id}/settle', [AccountingController::class, 'settlePayoutItem'])->whereNumber('id')->name('accounting.payouts.settle');
        Route::post('/adjustments', [AccountingController::class, 'createAdjustment'])->name('accounting.adjustments.create');
        Route::post('/tax-profile', [AccountingController::class, 'saveTaxProfile'])->name('accounting.tax_profile.save');
        Route::post('/invoices', [AccountingController::class, 'createInvoice'])->name('accounting.invoices.create');
        Route::post('/invoices/{id}/pay', [AccountingController::class, 'recordPayment'])->whereNumber('id')->name('accounting.invoices.pay');
        Route::post('/invoices/{id}/remind', [AccountingController::class, 'sendReminder'])->whereNumber('id')->name('accounting.invoices.remind');
        Route::post('/ledger/manual', [AccountingController::class, 'postManualJournal'])->name('accounting.ledger.manual');
        Route::post('/ledger/{id}/reverse', [AccountingController::class, 'reverseEntry'])->whereNumber('id')->name('accounting.ledger.reverse');
        Route::post('/reconciliation/import', [AccountingController::class, 'importReconciliation'])->name('accounting.reconciliation.import');
        Route::post('/reconciliation/{id}', [AccountingController::class, 'updateReconciliation'])->whereNumber('id')->name('accounting.reconciliation.update');
        Route::post('/refunds/reverse', [AccountingController::class, 'triggerRefundReversal'])->name('accounting.refunds.reverse');
        Route::post('/expenses', [AccountingController::class, 'storeExpense'])->name('accounting.expenses.store');
    });

    // Manager-only routes (Accounts Manager, Super Admin — Accountant & Auditor blocked with 403)
    Route::middleware('auth.accounting:manager')->group(function () {
        Route::post('/payouts/batch/{id}/approve', [AccountingController::class, 'approvePayoutBatch'])->whereNumber('id')->name('accounting.payouts.approve');
        Route::post('/adjustments/{id}/approve', [AccountingController::class, 'approveAdjustment'])->whereNumber('id')->name('accounting.adjustments.approve');
        Route::post('/periods/close', [AccountingController::class, 'closePeriod'])->name('accounting.periods.close');
        Route::post('/accounts', [AccountingController::class, 'storeAccount'])->name('accounting.accounts.store');
        Route::post('/settings', [AccountingController::class, 'saveSettings'])->name('accounting.settings.save');
    });
});

// JSON API Endpoints (same URLs as legacy PHP for zero JS breakage)
Route::post('/api/place_order.php', [OrderApiController::class, 'placeOrder'])->middleware('throttle:30,1')->name('api.place_order.legacy');
Route::post('/api/place_order', [OrderApiController::class, 'placeOrder'])->middleware('throttle:30,1')->name('api.place_order');
Route::post('/api/order-payment/init', [OrderApiController::class, 'initPayment'])->middleware('throttle:30,1')->name('api.order_payment.init');
Route::post('/api/order-payment/verify', [OrderApiController::class, 'verifyPayment'])->middleware('throttle:30,1')->name('api.order_payment.verify');
Route::get('/api/buyer-upi-alerts', [OrderApiController::class, 'buyerUpiAlerts'])->middleware('throttle:60,1')->name('api.buyer_upi_alerts');
Route::post('/api/buyer-upi-ack', [OrderApiController::class, 'buyerUpiAck'])->middleware('throttle:60,1')->name('api.buyer_upi_ack');
Route::post('/api/buyer-upi-resubmit', [OrderApiController::class, 'buyerUpiResubmit'])->middleware('throttle:20,1')->name('api.buyer_upi_resubmit');
Route::post('/api/webhooks/razorpay', [OrderApiController::class, 'razorpayWebhook'])->name('api.webhooks.razorpay');
Route::match(['get', 'post'], '/api/notifications.php', [NotificationApiController::class, 'handle'])->name('api.notifications.legacy');
Route::match(['get', 'post'], '/api/notifications', [NotificationApiController::class, 'handle'])->name('api.notifications');
Route::get('/api/live-sync', [LiveSyncController::class, 'poll'])->middleware('throttle:120,1')->name('api.live_sync');

// 301 Redirects for Publicly Linked Legacy *.php URLs
foreach (['login', 'pricing', 'features', 'how-it-works', 'faq', 'demo-builder', 'track', 'buyer-profile', 'seller-onboarding', 'payment-gateway'] as $legacyPage) {
    Route::get("/{$legacyPage}.php", fn (Request $r) => redirect("/{$legacyPage}" . ($r->getQueryString() ? '?' . $r->getQueryString() : ''), 301));
}
Route::get('/index.php', function (Request $r) {
    if ($r->filled('store')) {
        $qs = $r->filled('preview') ? ('?preview=' . urlencode((string) $r->query('preview'))) : '';
        return redirect('/store/' . urlencode((string) $r->query('store')) . $qs, 301);
    }
    return redirect('/login', 301);
});
Route::get('/admin/index.php', fn (Request $r) => redirect('/admin/' . urlencode((string) $r->query('tab', 'store')) . ($r->filled('preview') ? '?preview=' . urlencode((string) $r->query('preview')) : ''), 301));
Route::get('/cptr/index.php', fn (Request $r) => redirect('/cptr/' . urlencode((string) $r->query('tab', 'overview')), 301));
Route::get('/cptr/login.php', fn (Request $r) => redirect('/cptr/login' . ($r->getQueryString() ? '?' . $r->getQueryString() : ''), 301));
Route::get('/sadm012/index.php', fn (Request $r) => redirect('/sadm012/' . urlencode((string) $r->query('section', 'overview')), 301));
Route::get('/sadm012/login.php', fn () => redirect('/sadm012/login', 301));
