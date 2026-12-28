<?php

namespace App\Http\Middleware;

use App\Models\Vendor;
use App\Services\CustomDomainService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class ResolveSellerCustomDomain
{
    /**
     * Platform-internal prefixes that must never be accessible on a seller's custom domain.
     */
    private const BLOCKED_PREFIXES = [
        'admin',
        'superadmin',
        'sadm012',
        'reseller',
        'cptr',
        'accounting',
        'support-staff',
        'demo-builder',
        'seller-onboarding',
        'payment-gateway',
        'join',
    ];

    /**
     * Shared endpoints that already exist at root in routes/web.php and should not be prefixed with /store/{slug}.
     */
    private const PASSTHROUGH_PREFIXES = [
        'api/',
        'buyer/',
        'buyer-profile',
        'invoice/',
        'auth/google',
        'assets/',
        'uploads/',
        'build/',
        'storage/',
        '.well-known/',
    ];

    private const PASSTHROUGH_EXACT = [
        'up',
        'health',
        'manifest.php',
        'manifest.json',
        'favicon.ico',
        'robots.txt',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $rawHost = strtolower(trim(explode(':', $request->getHost())[0]));
        if ($rawHost === '' || CustomDomainService::isPlatformHost($rawHost)) {
            return $next($request);
        }

        $vendor = $this->resolveVendorForHost($rawHost);
        if (!$vendor) {
            abort(404, 'Store domain not connected.');
        }

        $slug = strtolower((string) $vendor->subdomain);
        $request->attributes->set('is_custom_domain', true);
        $request->attributes->set('custom_domain_host', $rawHost);
        $request->attributes->set('custom_domain_vendor', $vendor);

        $rawPath     = $request->getPathInfo() ?: '/';
        $trimmedPath = ltrim($rawPath, '/');

        // 1. Never expose platform admin, partner, or superadmin panels on a seller domain
        foreach (self::BLOCKED_PREFIXES as $blocked) {
            if ($trimmedPath === $blocked || str_starts_with($trimmedPath, $blocked . '/')) {
                abort(404);
            }
        }

        // 2. Canonicalize legacy /store/{slug}/... URLs on custom domains to clean root paths
        $storePrefix = 'store/' . $slug;
        if ($trimmedPath === $storePrefix || str_starts_with($trimmedPath, $storePrefix . '/')) {
            if (in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
                $cleanSuffix = substr($trimmedPath, strlen($storePrefix));
                $cleanTarget = $cleanSuffix !== '' ? $cleanSuffix : '/';
                $qs = $request->getQueryString();
                return redirect($cleanTarget . ($qs ? '?' . $qs : ''), 301);
            }

            $response = $next($request);
            return $this->cleanCustomDomainResponse($response, $slug, $rawHost);
        }

        // 3. Block access to any OTHER seller's /store/{other-slug} on this custom domain
        if (str_starts_with($trimmedPath, 'store/')) {
            abort(404);
        }

        // 4. Allow shared buyer APIs, static assets, health checks, and invoice verification directly
        if ($this->isPassthroughPath($trimmedPath)) {
            if (!$request->query->has('store')) {
                $request->query->set('store', $slug);
            }
            $response = $next($request);
            return $this->cleanCustomDomainResponse($response, $slug, $rawHost);
        }

        // 5. Rewrite root storefront request (/ -> /store/{slug}, /products -> /store/{slug}/products, etc.)
        $internalPath = '/store/' . $slug . ($rawPath === '/' ? '' : $rawPath);
        $qs           = (string) $request->server->get('QUERY_STRING', '');
        $internalUri  = $internalPath . ($qs !== '' ? '?' . $qs : '');

        $server                = $request->server->all();
        $server['REQUEST_URI'] = $internalUri;
        $server['PATH_INFO']   = $internalPath;
        unset($server['ORIG_PATH_INFO']);

        $request->initialize(
            $request->query->all(),
            $request->request->all(),
            $request->attributes->all(),
            $request->cookies->all(),
            $request->files->all(),
            $server,
            $request->getContent()
        );

        $response = $next($request);

        return $this->cleanCustomDomainResponse($response, $slug, $rawHost);
    }

    private function resolveVendorForHost(string $rawHost): ?Vendor
    {
        try {
            if (!Schema::hasTable('vendors')) {
                return null;
            }

            $bareHost = preg_replace('/^www\./i', '', $rawHost);

            if (Schema::hasColumn('vendors', 'custom_domain')) {
                $vendor = Vendor::whereRaw('LOWER(custom_domain) = ?', [$bareHost])
                    ->where('status', 'active')
                    ->first();
                if ($vendor) {
                    return $vendor;
                }
            }

            // Also support wildcard seller subdomains ({slug}.kartiora.com / {slug}.kartiora.in)
            foreach (['kartiora.com', 'kartiora.in'] as $platformRoot) {
                if (str_ends_with($bareHost, '.' . $platformRoot)) {
                    $sub = substr($bareHost, 0, -strlen('.' . $platformRoot));
                    if ($sub !== '' && !str_contains($sub, '.') && !in_array($sub, CustomDomainService::RESERVED_SUBDOMAINS, true)) {
                        return Vendor::whereRaw('LOWER(subdomain) = ?', [$sub])
                            ->where('status', 'active')
                            ->first();
                    }
                }
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    private function isPassthroughPath(string $trimmedPath): bool
    {
        if (in_array($trimmedPath, self::PASSTHROUGH_EXACT, true)) {
            return true;
        }

        foreach (self::PASSTHROUGH_PREFIXES as $prefix) {
            if ($trimmedPath === rtrim($prefix, '/') || str_starts_with($trimmedPath, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Rewrite internal /store/{slug} links and redirect headers back to clean root URLs on the seller's domain.
     */
    private function cleanCustomDomainResponse(Response $response, string $slug, string $host): Response
    {
        $encodedSlug = urlencode($slug);
        $prefixes    = array_unique(['/store/' . $slug, '/store/' . $encodedSlug]);

        // Clean Location header on redirects
        if ($response instanceof RedirectResponse || $response->headers->has('Location')) {
            $location = (string) $response->headers->get('Location', '');
            foreach ($prefixes as $p) {
                if ($location === $p) {
                    $location = '/';
                } elseif (str_starts_with($location, $p . '/') || str_starts_with($location, $p . '?') || str_starts_with($location, $p . '#')) {
                    $location = substr($location, strlen($p));
                } else {
                    foreach (['https://' . $host, 'http://' . $host] as $origin) {
                        if ($location === $origin . $p) {
                            $location = $origin . '/';
                        } elseif (str_starts_with($location, $origin . $p . '/') || str_starts_with($location, $origin . $p . '?') || str_starts_with($location, $origin . $p . '#')) {
                            $location = $origin . substr($location, strlen($origin . $p));
                        }
                    }
                }
            }
            $response->headers->set('Location', $location);
        }

        // Clean HTML body links so buyer stays on clean sellerdomain.com/... paths
        $contentType = (string) $response->headers->get('Content-Type', '');
        if ($contentType === '' || stripos($contentType, 'text/html') !== false) {
            $html = $response->getContent();
            if (is_string($html) && $html !== '' && str_contains($html, '/store/')) {
                foreach ($prefixes as $p) {
                    $html = str_replace(
                        [
                            'href="' . $p . '"',
                            "href='" . $p . "'",
                            'action="' . $p . '"',
                            "action='" . $p . "'",
                            'content="https://' . $host . $p . '"',
                            'content="http://' . $host . $p . '"',
                            $p . '/',
                            $p . '?',
                            $p . '#',
                        ],
                        [
                            'href="/"',
                            "href='/'",
                            'action="/"',
                            "action='/'",
                            'content="https://' . $host . '/"',
                            'content="http://' . $host . '/"',
                            '/',
                            '/?',
                            '/#',
                        ],
                        $html
                    );
                }
                $response->setContent($html);
            }
        }

        return $response;
    }
}
