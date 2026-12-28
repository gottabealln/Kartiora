<?php

use App\Models\Theme;
use App\Models\Vendor;
use App\Services\ThemeRuntimeService;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        $middleware->prepend(\App\Http\Middleware\ResolveSellerCustomDomain::class);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->validateCsrfTokens(except: [
            'api/webhooks/razorpay',
            'api/support/inbound-email',
        ]);
        $middleware->alias([
            'auth.seller'     => \App\Http\Middleware\AuthenticateSeller::class,
            'auth.reseller'   => \App\Http\Middleware\AuthenticateReseller::class,
            'auth.superadmin'    => \App\Http\Middleware\AuthenticateSuperAdmin::class,
            'auth.support_staff' => \App\Http\Middleware\AuthenticateSupportStaff::class,
            'auth.accounting'    => \App\Http\Middleware\AuthenticateAccounting::class,
            'partner.host'       => \App\Http\Middleware\EnforcePartnerHost::class,
            'theme.resolve'      => \App\Http\Middleware\ResolveStorefrontTheme::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Theme-aware 404 & 500 pages for storefront routes (/store/{slug}/*)
        $exceptions->render(function (\Throwable $e, Request $request) {
            if ($request->expectsJson()) {
                return null;
            }
            $path = ltrim($request->path(), '/');
            if (!preg_match('#^store/([a-zA-Z0-9\-]+)(?:/|$)#', $path, $m)) {
                return null;
            }
            $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;
            if (!in_array($status, [404, 500], true)) {
                return null;
            }
            if ($status === 500 && config('app.debug') && !app()->environment('testing')) {
                return null; // Let local debug Ignition/Whoops show stack traces
            }

            try {
                $vendor = Vendor::where('subdomain', strtolower($m[1]))->first();
                if (!$vendor || empty($vendor->theme_id)) {
                    return null;
                }
                $theme = Theme::where('id', (int) $vendor->theme_id)->where('status', 'active')->first();
                if (!$theme) {
                    return null;
                }
                $template = $status === 404 ? 'errors.404' : 'errors.500';
                $ctx = \App\Http\Controllers\ThemeController::buildVendorContext($vendor, $theme, [
                    'title'   => $status === 404 ? 'Page Not Found' : 'Something Went Wrong',
                    'status'  => $status,
                    'message' => $status === 404
                        ? 'The page you are looking for could not be found in this store.'
                        : 'An unexpected error occurred. Please try again in a moment.',
                ]);
                return response(ThemeRuntimeService::render($theme, $template, $ctx), $status);
            } catch (\Throwable) {
                return null;
            }
        });
    })->create();
