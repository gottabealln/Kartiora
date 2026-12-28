<?php

namespace App\Services;

use App\Models\Vendor;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;

class CustomDomainService
{
    public const PROVISION_SCRIPT = '/usr/local/bin/kartiora-provision-domain.sh';

    public const RESERVED_SUBDOMAINS = [
        'partner', 'partners', 'reseller', 'resellers', 'cptr',
        'admin', 'superadmin', 'sadm012', 'app', 'api', 'www',
        'mail', 'smtp', 'billing', 'support', 'store',
        'static', 'cdn', 'kartiora',
    ];

    /**
     * Optional callback used in automated tests to fake DNS lookups.
     * Signature: fn(string $host): array<int, string>
     *
     * @var callable|null
     */
    public static $dnsResolverOverride = null;

    public static function serverPublicIp(): string
    {
        $ip = trim((string) env('SERVER_PUBLIC_IP', '13.201.187.136'));
        return $ip !== '' ? $ip : '13.201.187.136';
    }

    /**
     * Root domains owned by the platform or co-hosted on the same server that sellers must never claim.
     *
     * @return array<int, string>
     */
    public static function blockedBaseDomains(): array
    {
        $domains = [
            'kartiora.com',
            'kartiora.in',
            'medowaconnect.com',
            'medowa.com',
            'smartb.digital',
            'smartb.com',
        ];

        foreach ([config('app.url'), env('PARTNER_HOST'), env('APP_HOST')] as $candidate) {
            if (!is_string($candidate) || trim($candidate) === '') {
                continue;
            }
            $host = str_contains($candidate, '://')
                ? (string) parse_url($candidate, PHP_URL_HOST)
                : $candidate;
            $host = strtolower(trim(preg_replace('/^www\./i', '', $host)));
            if ($host !== '' && !in_array($host, ['localhost', '127.0.0.1'], true) && !filter_var($host, FILTER_VALIDATE_IP)) {
                $domains[] = $host;
            }
        }

        return array_values(array_unique($domains));
    }

    /**
     * Normalize raw user input (e.g. "https://www.AureliaLiving.com/shop ") into "aurelialiving.com".
     */
    public static function normalizeDomain(string $raw): string
    {
        $clean = strtolower(trim($raw));
        if ($clean === '') {
            return '';
        }

        $clean = preg_replace('#^https?://#i', '', $clean);
        $clean = explode('/', $clean)[0];
        $clean = explode('?', $clean)[0];
        $clean = explode('#', $clean)[0];
        $clean = explode(':', $clean)[0];
        $clean = trim($clean, ". \t\n\r\0\x0B");
        $clean = preg_replace('/^www\./i', '', $clean);

        if ($clean !== '' && function_exists('idn_to_ascii') && preg_match('/[^\x20-\x7e]/', $clean)) {
            $ascii = idn_to_ascii($clean, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
            if (is_string($ascii) && $ascii !== '') {
                $clean = strtolower($ascii);
            }
        }

        return $clean;
    }

    /**
     * Validate a seller custom domain and ensure it is safe and available.
     *
     * @return array{ok: bool, domain: string, error: ?string}
     */
    public static function validateDomain(string $rawDomain, int $ignoreVendorId = 0): array
    {
        $domain = self::normalizeDomain($rawDomain);

        if ($domain === '') {
            return ['ok' => false, 'domain' => '', 'error' => 'Please enter a domain name (for example, yourbrand.com).'];
        }

        if (strlen($domain) < 4 || strlen($domain) > 190) {
            return ['ok' => false, 'domain' => $domain, 'error' => 'Domain name must be between 4 and 190 characters.'];
        }

        if (filter_var($domain, FILTER_VALIDATE_IP)) {
            return ['ok' => false, 'domain' => $domain, 'error' => 'Please enter a valid domain name instead of an IP address.'];
        }

        if (!preg_match('/^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?(\.[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?)+$/', $domain)) {
            return ['ok' => false, 'domain' => $domain, 'error' => 'Invalid domain format. Enter a clean domain like yourbrand.com or shop.yourbrand.com.'];
        }

        foreach (['.local', '.localhost', '.test', '.invalid', '.internal', '.example'] as $reservedTld) {
            if (str_ends_with($domain, $reservedTld) || $domain === ltrim($reservedTld, '.')) {
                return ['ok' => false, 'domain' => $domain, 'error' => 'Local or test domain names cannot be connected.'];
            }
        }

        foreach (self::blockedBaseDomains() as $blocked) {
            if ($domain === $blocked || str_ends_with($domain, '.' . $blocked)) {
                return ['ok' => false, 'domain' => $domain, 'error' => 'This domain is reserved by the platform. Please enter your own registered domain.'];
            }
        }

        if (Schema::hasTable('vendors') && Schema::hasColumn('vendors', 'custom_domain')) {
            $exists = Vendor::whereRaw('LOWER(custom_domain) = ?', [$domain])
                ->when($ignoreVendorId > 0, fn ($q) => $q->where('id', '!=', $ignoreVendorId))
                ->exists();
            if ($exists) {
                return ['ok' => false, 'domain' => $domain, 'error' => 'This domain is already connected to another store.'];
            }
        }

        return ['ok' => true, 'domain' => $domain, 'error' => null];
    }

    /**
     * Resolve IPv4 A records for a hostname.
     *
     * @return array<int, string>
     */
    public static function resolveHostIps(string $host): array
    {
        if (is_callable(self::$dnsResolverOverride)) {
            $ips = call_user_func(self::$dnsResolverOverride, $host);
            return is_array($ips) ? array_values(array_unique(array_filter($ips))) : [];
        }

        $ips = [];
        try {
            $records = @dns_get_record($host, DNS_A);
            if (is_array($records)) {
                foreach ($records as $rec) {
                    if (!empty($rec['ip']) && filter_var($rec['ip'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                        $ips[] = $rec['ip'];
                    }
                }
            }
        } catch (\Throwable) {
            // Fallback below
        }

        if (empty($ips)) {
            $fallback = @gethostbynamel($host);
            if (is_array($fallback)) {
                foreach ($fallback as $ip) {
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                        $ips[] = $ip;
                    }
                }
            }
        }

        return array_values(array_unique($ips));
    }

    /**
     * Check whether the seller's custom domain points to Kartiora's public server IP.
     *
     * @return array{ok: bool, expected_ip: string, resolved_ips: array<int, string>, www_pointed: bool, message: string}
     */
    public static function verifyDns(string $domain): array
    {
        $domain      = self::normalizeDomain($domain);
        $expectedIp  = self::serverPublicIp();
        $resolvedIps = self::resolveHostIps($domain);
        $wwwIps      = self::resolveHostIps('www.' . $domain);

        $rootMatches = in_array($expectedIp, $resolvedIps, true);
        $wwwMatches  = in_array($expectedIp, $wwwIps, true);

        if (!$rootMatches) {
            $foundText = empty($resolvedIps) ? 'no A record yet' : implode(', ', $resolvedIps);
            return [
                'ok'           => false,
                'expected_ip'  => $expectedIp,
                'resolved_ips' => $resolvedIps,
                'www_pointed'  => $wwwMatches,
                'message'      => "DNS A record for {$domain} currently resolves to {$foundText}. Please point @ (A record) to {$expectedIp} and wait 2–10 minutes for DNS propagation.",
            ];
        }

        $msg = "DNS verified! {$domain} points to {$expectedIp}.";
        if (!$wwwMatches) {
            $msg .= " Tip: Also point www.{$domain} to {$expectedIp} so visitors typing www reach your store too.";
        }

        return [
            'ok'           => true,
            'expected_ip'  => $expectedIp,
            'resolved_ips' => $resolvedIps,
            'www_pointed'  => $wwwMatches,
            'message'      => $msg,
        ];
    }

    /**
     * Verify DNS and run the root Nginx + Certbot provisioner on Linux production servers.
     *
     * @return array{ok: bool, status: string, message: string}
     */
    public static function verifyAndProvisionSsl(Vendor $vendor): array
    {
        $domain = self::normalizeDomain((string) ($vendor->custom_domain ?? ''));
        if ($domain === '') {
            return ['ok' => false, 'status' => 'none', 'message' => 'Save a custom domain first before verifying DNS.'];
        }

        $validation = self::validateDomain($domain, (int) $vendor->id);
        if (!$validation['ok']) {
            $vendor->custom_domain_status = 'failed';
            $vendor->custom_domain_error  = mb_substr((string) $validation['error'], 0, 250);
            $vendor->save();
            return ['ok' => false, 'status' => 'failed', 'message' => (string) $validation['error']];
        }

        $dns = self::verifyDns($domain);
        if (!$dns['ok']) {
            $vendor->custom_domain_status = 'pending_dns';
            $vendor->custom_domain_error  = mb_substr($dns['message'], 0, 250);
            $vendor->save();
            return ['ok' => false, 'status' => 'pending_dns', 'message' => $dns['message']];
        }

        $vendor->custom_domain_verified_at = now();

        if (PHP_OS_FAMILY === 'Linux' && is_file(self::PROVISION_SCRIPT)) {
            $cmd = ['sudo', '-n', self::PROVISION_SCRIPT, $domain];
            if ($dns['www_pointed']) {
                $cmd[] = '--with-www';
            }

            $process = new Process($cmd);
            $process->setTimeout(120);
            $process->run();

            if ($process->isSuccessful()) {
                $vendor->custom_domain_status = 'ssl_active';
                $vendor->custom_domain_error  = null;
                $vendor->save();

                return [
                    'ok'      => true,
                    'status'  => 'ssl_active',
                    'message' => "HTTPS SSL certificate is active! Your store is now live at https://{$domain}.",
                ];
            }

            $rawErr   = trim($process->getErrorOutput() ?: $process->getOutput());
            $cleanErr = preg_replace('/\s+/', ' ', $rawErr) ?: 'SSL provisioning script returned a non-zero status.';
            $cleanErr = mb_substr($cleanErr, 0, 240);

            $vendor->custom_domain_status = 'dns_verified';
            $vendor->custom_domain_error  = $cleanErr;
            $vendor->save();

            return [
                'ok'      => false,
                'status'  => 'dns_verified',
                'message' => "DNS is verified, but automatic SSL issuance encountered an issue: {$cleanErr}",
            ];
        }

        // Local dev or server where install-on-aws.sh has not been executed yet
        $vendor->custom_domain_status = 'dns_verified';
        $vendor->custom_domain_error  = null;
        $vendor->save();

        return [
            'ok'      => true,
            'status'  => 'dns_verified',
            'message' => $dns['message'] . ' Domain routing is active; SSL auto-provisioning runs automatically on the production server.',
        ];
    }

    /**
     * Disconnect a custom domain from a seller store and clean up its Nginx config on Linux.
     */
    public static function disconnectDomain(Vendor $vendor): void
    {
        $oldDomain = self::normalizeDomain((string) ($vendor->custom_domain ?? ''));

        if ($oldDomain !== '' && PHP_OS_FAMILY === 'Linux' && is_file(self::PROVISION_SCRIPT)) {
            try {
                $process = new Process(['sudo', '-n', self::PROVISION_SCRIPT, '--remove', $oldDomain]);
                $process->setTimeout(30);
                $process->run();
            } catch (\Throwable) {
                // Best-effort cleanup
            }
        }

        $vendor->custom_domain             = null;
        $vendor->custom_domain_status      = 'none';
        $vendor->custom_domain_verified_at = null;
        $vendor->custom_domain_error       = null;
        $vendor->save();
    }

    /**
     * Determine whether a host is a platform/system host (never a seller custom domain).
     */
    public static function isPlatformHost(string $rawHost): bool
    {
        $host = strtolower(trim(explode(':', $rawHost)[0]));
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.localhost') || filter_var($host, FILTER_VALIDATE_IP)) {
            return true;
        }

        $bare = preg_replace('/^www\./i', '', $host);

        foreach (self::blockedBaseDomains() as $base) {
            if ($bare === $base) {
                return true;
            }
            // Reserved platform subdomains such as partner.kartiora.com, admin.kartiora.com, api.kartiora.com
            if (str_ends_with($host, '.' . $base)) {
                $sub = substr($host, 0, -strlen('.' . $base));
                if (in_array($sub, self::RESERVED_SUBDOMAINS, true) || str_contains($sub, '.')) {
                    return true;
                }
            }
        }

        return false;
    }
}
