<?php

namespace App\Services;

use App\Models\HierarchyAuditLog;
use App\Models\InviteCode;
use App\Models\InviteRedemption;
use App\Models\Reseller;
use App\Models\Tier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class InviteCodeService
{
    // Unambiguous alphabet: excludes 0, O, 1, I
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    private const GENERIC_ERROR = 'Invalid or unavailable invite code.';

    public static function hashCode(string $plain): string
    {
        return hash('sha256', strtoupper(trim($plain)));
    }

    public static function generateRandomCode(int $length = 9): string
    {
        $chars = self::ALPHABET;
        $max   = strlen($chars) - 1;
        $code  = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= $chars[random_int(0, $max)];
        }
        return $code;
    }

    /**
     * Generate a new invite code.
     * - Super Admin (Kartiora) can generate for any active tier (level >= 1) and valid parent.
     * - Active Reseller can ONLY generate for exactly one tier level below their own, with themselves as parent.
     * - Lowest tier (no child tier) cannot generate codes.
     */
    public static function generate(
        string $issuerType,
        ?int $issuerId,
        ?int $tierId,
        ?int $parentId,
        int $maxUses = 1,
        int $expiryDays = 7,
        ?string $boundEmail = null,
        ?string $ip = null
    ): array {
        if ($issuerType === 'reseller') {
            $issuer = Reseller::find((int) $issuerId);
            if (!$issuer || $issuer->status !== 'active') {
                return ['ok' => false, 'error' => 'Only active resellers can generate invite codes.'];
            }
            $issuerTier = Tier::find((int) $issuer->tier_id);
            if (!$issuerTier) {
                return ['ok' => false, 'error' => 'Your reseller tier is not configured.'];
            }
            $childTier = TierService::nextChildTier($issuerTier);
            if (!$childTier) {
                return ['ok' => false, 'error' => 'Your tier cannot generate invite codes for lower tiers.'];
            }
            // Enforce exact one-level-below tier and self as parent
            $tierId   = (int) $childTier->id;
            $parentId = (int) $issuer->id;
        } else {
            $targetTier = Tier::where('id', (int) $tierId)->where('active', true)->first();
            if (!$targetTier || $targetTier->level < 1) {
                return ['ok' => false, 'error' => 'Please select a valid active reseller tier.'];
            }
            if ($targetTier->level === 1) {
                $parentId = null;
            } else {
                $parent = Reseller::find((int) $parentId);
                if (!$parent || $parent->status !== 'active') {
                    return ['ok' => false, 'error' => 'A valid active parent reseller is required for ' . $targetTier->name . '.'];
                }
                $pTier = Tier::find((int) $parent->tier_id);
                if (!$pTier || $pTier->level !== ($targetTier->level - 1)) {
                    return ['ok' => false, 'error' => 'Parent reseller must be exactly one level above ' . $targetTier->name . '.'];
                }
            }
        }

        $plain = self::generateRandomCode(9);
        $hash  = self::hashCode($plain);
        $email = $boundEmail !== null && trim($boundEmail) !== '' ? strtolower(trim($boundEmail)) : null;

        $code = InviteCode::create([
            'code_hash'   => $hash,
            'code_prefix' => substr($plain, 0, 4),
            'issuer_type' => $issuerType,
            'issuer_id'   => $issuerId,
            'parent_id'   => $parentId,
            'tier_id'     => $tierId,
            'max_uses'    => max(1, min(500, $maxUses)),
            'used_count'  => 0,
            'expires_at'  => null,
            'status'      => 'active',
            'bound_email' => $email,
            'created_at'  => now(),
        ]);

        HierarchyAuditLog::create([
            'actor_type'  => $issuerType,
            'actor_id'    => $issuerId,
            'action'      => 'generate_invite_code',
            'target_type' => 'invite_code',
            'target_id'   => $code->id,
            'new_values'  => ['tier_id' => $tierId, 'parent_id' => $parentId, 'max_uses' => $code->max_uses],
            'ip'          => $ip,
        ]);

        return ['ok' => true, 'plain_code' => $plain, 'invite' => $code];
    }

    /**
     * Check if IP or email is temporarily locked out due to repeated failed invite code attempts.
     */
    public static function isLockedOut(string $ip, ?string $email = null): bool
    {
        $since = now()->subMinutes(15);
        $ipFails = DB::table('invite_code_attempts')
            ->where('ip', $ip)
            ->where('success', false)
            ->where('created_at', '>=', $since)
            ->count();
        if ($ipFails >= 5) {
            return true;
        }
        if ($email) {
            $emailFails = DB::table('invite_code_attempts')
                ->where('email', strtolower(trim($email)))
                ->where('success', false)
                ->where('created_at', '>=', $since)
                ->count();
            if ($emailFails >= 5) {
                return true;
            }
        }
        return false;
    }

    private static function logAttempt(string $ip, ?string $email, bool $success): void
    {
        DB::table('invite_code_attempts')->insert([
            'ip'         => $ip,
            'email'      => $email ? strtolower(trim($email)) : null,
            'success'    => $success,
            'created_at' => now(),
        ]);
    }

    /**
     * Non-consuming validation check for an invite code (used before payment redirect).
     */
    public static function preview(string $rawCode): array
    {
        $cleanCode = strtoupper(trim($rawCode));
        if ($cleanCode === '') {
            return ['ok' => false, 'error' => self::GENERIC_ERROR];
        }
        $invite = InviteCode::where('code_hash', self::hashCode($cleanCode))->first();
        if (
            !$invite
            || $invite->status !== 'active'
            || ($invite->expires_at && $invite->expires_at->isPast())
            || $invite->used_count >= $invite->max_uses
        ) {
            return ['ok' => false, 'error' => self::GENERIC_ERROR];
        }
        return ['ok' => true, 'invite' => $invite];
    }

    /**
     * Atomically validate an invite code, create the reseller with tier+parent from the code,
     * increment used_count, mark used, and record invite_redemptions.
     */
    public static function redeemAndRegister(string $rawCode, array $account, string $ip): array
    {
        $email = strtolower(trim((string) ($account['email'] ?? '')));

        if (self::isLockedOut($ip, $email)) {
            return ['ok' => false, 'status' => 429, 'error' => 'Too many failed invite code attempts. Please try again in 15 minutes.'];
        }

        $cleanCode = strtoupper(trim($rawCode));
        if ($cleanCode === '') {
            self::logAttempt($ip, $email, false);
            return ['ok' => false, 'status' => 422, 'error' => self::GENERIC_ERROR];
        }

        if (Reseller::whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return ['ok' => false, 'status' => 422, 'error' => 'An account with this email already exists.'];
        }

        $hash = self::hashCode($cleanCode);

        return DB::transaction(function () use ($hash, $account, $email, $ip) {
            $invite = InviteCode::where('code_hash', $hash)->lockForUpdate()->first();

            if (
                !$invite
                || $invite->status !== 'active'
                || ($invite->expires_at && $invite->expires_at->isPast())
                || $invite->used_count >= $invite->max_uses
                || (!empty($invite->bound_email) && strtolower($invite->bound_email) !== $email)
            ) {
                if ($invite && $invite->expires_at && $invite->expires_at->isPast() && $invite->status === 'active') {
                    $invite->status = 'expired';
                    $invite->save();
                }
                self::logAttempt($ip, $email, false);
                return ['ok' => false, 'status' => 422, 'error' => self::GENERIC_ERROR];
            }

            // Ensure parent is active if parent_id is set
            if ($invite->parent_id) {
                $parent = Reseller::find((int) $invite->parent_id);
                if (!$parent || $parent->status !== 'active') {
                    self::logAttempt($ip, $email, false);
                    return ['ok' => false, 'status' => 422, 'error' => self::GENERIC_ERROR];
                }
            }

            $settings = TierService::getSettings();
            $initialStatus = !empty($settings['require_reseller_approval']) ? 'pending' : 'active';

            $createdRes = HierarchyService::createReseller([
                'tier_id'            => (int) $invite->tier_id,
                'parent_reseller_id' => $invite->parent_id ? (int) $invite->parent_id : null,
                'name'               => $account['name'],
                'business_name'      => $account['business_name'] ?? $account['name'],
                'email'              => $email,
                'phone'              => $account['phone'] ?? '',
                'password_hash'      => !empty($account['password_hash']) ? (string) $account['password_hash'] : Hash::make((string) ($account['password'] ?? '')),
                'status'             => $initialStatus,
            ], 'system', null, $ip);

            if (!$createdRes['ok']) {
                self::logAttempt($ip, $email, false);
                return ['ok' => false, 'status' => 422, 'error' => self::GENERIC_ERROR];
            }

            /** @var Reseller $reseller */
            $reseller = $createdRes['reseller'];

            $invite->used_count = $invite->used_count + 1;
            if ($invite->used_count >= $invite->max_uses) {
                $invite->status = 'used';
            }
            $invite->save();

            InviteRedemption::create([
                'code_id'     => $invite->id,
                'reseller_id' => $reseller->id,
                'redeemed_at' => now(),
                'ip'          => $ip,
            ]);

            self::logAttempt($ip, $email, true);

            return ['ok' => true, 'status' => 200, 'reseller' => $reseller];
        });
    }

    public static function revoke(int $codeId, string $actorType, ?int $actorId, ?string $ip = null): array
    {
        $invite = InviteCode::find($codeId);
        if (!$invite) {
            return ['ok' => false, 'error' => 'Invite code not found.'];
        }
        if ($actorType === 'reseller' && (int) $invite->issuer_id !== (int) $actorId) {
            return ['ok' => false, 'error' => 'Forbidden.'];
        }
        $invite->status = 'revoked';
        $invite->save();

        HierarchyAuditLog::create([
            'actor_type'  => $actorType,
            'actor_id'    => $actorId,
            'action'      => 'revoke_invite_code',
            'target_type' => 'invite_code',
            'target_id'   => $invite->id,
            'ip'          => $ip,
        ]);

        return ['ok' => true];
    }

    /**
     * Get or auto-generate a permanent, unlimited-use invite link for a reseller's immediate child tier.
     * When $forceRegenerate is true, revokes the previous permanent code and issues a brand-new one.
     */
    public static function getOrCreatePermanentInvite(Reseller $reseller, bool $forceRegenerate = false, ?string $ip = null): ?array
    {
        $myTier = $reseller->tier_id ? Tier::find((int) $reseller->tier_id) : null;
        $childTier = $myTier ? TierService::nextChildTier($myTier) : null;
        if (!$childTier) {
            return null;
        }

        if (!$forceRegenerate && !empty($reseller->permanent_invite_code) && !empty($reseller->permanent_invite_id)) {
            $existing = InviteCode::find((int) $reseller->permanent_invite_id);
            if ($existing && $existing->status === 'active') {
                $partnerHost = strtolower(trim((string) env('PARTNER_HOST', 'partner.kartiora.com')));
                $partnerBase = app()->environment('local', 'testing') ? rtrim(url('/'), '/') : ('https://' . $partnerHost);
                return [
                    'code'      => $reseller->permanent_invite_code,
                    'url'       => $partnerBase . '/cptr/invite/' . $reseller->permanent_invite_code,
                    'tier_name' => $childTier->name,
                    'uses'      => (int) $existing->used_count,
                ];
            }
        }

        // Revoke previous permanent invite if regenerating
        if (!empty($reseller->permanent_invite_id)) {
            $old = InviteCode::find((int) $reseller->permanent_invite_id);
            if ($old && $old->status === 'active') {
                $old->status = 'revoked';
                $old->save();
            }
        }

        $plain = self::generateRandomCode(9);
        $hash  = self::hashCode($plain);

        $invite = InviteCode::create([
            'code_hash'   => $hash,
            'code_prefix' => substr($plain, 0, 4),
            'issuer_type' => 'reseller',
            'issuer_id'   => (int) $reseller->id,
            'parent_id'   => (int) $reseller->id,
            'tier_id'     => (int) $childTier->id,
            'max_uses'    => 999999,
            'used_count'  => 0,
            'expires_at'  => null,
            'status'      => 'active',
            'bound_email' => null,
            'created_at'  => now(),
        ]);

        $reseller->permanent_invite_code = $plain;
        $reseller->permanent_invite_id   = (int) $invite->id;
        $reseller->save();

        HierarchyAuditLog::create([
            'actor_type'  => 'reseller',
            'actor_id'    => (int) $reseller->id,
            'action'      => $forceRegenerate ? 'regenerate_permanent_invite' : 'autogenerate_permanent_invite',
            'target_type' => 'invite_code',
            'target_id'   => $invite->id,
            'new_values'  => ['tier_id' => $childTier->id, 'parent_id' => $reseller->id],
            'ip'          => $ip,
        ]);

        $partnerHost = strtolower(trim((string) env('PARTNER_HOST', 'partner.kartiora.com')));
        $partnerBase = app()->environment('local', 'testing') ? rtrim(url('/'), '/') : ('https://' . $partnerHost);

        return [
            'code'      => $plain,
            'url'       => $partnerBase . '/cptr/invite/' . $plain,
            'tier_name' => $childTier->name,
            'uses'      => 0,
        ];
    }
}
