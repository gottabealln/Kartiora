<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Vendor extends Authenticatable
{
    public const DEMO_SUBDOMAINS = ['aurelialiving'];
    public const DEMO_EMAILS     = ['demo@aurelialiving.com'];

    protected $table = 'vendors';
    public $timestamps = true;
    protected $guarded = [];
    protected $hidden = ['password_hash'];

    public function getAuthPassword(): string
    {
        return (string) ($this->password_hash ?? '');
    }

    public static function isDemoArray(array $vendor): bool
    {
        $sub   = strtolower(trim((string) ($vendor['subdomain'] ?? '')));
        $email = strtolower(trim((string) ($vendor['owner_email'] ?? '')));

        return !empty($vendor['is_demo'])
            || in_array($sub, self::DEMO_SUBDOMAINS, true)
            || in_array($email, self::DEMO_EMAILS, true);
    }

    /**
     * @return array<int, int>
     */
    public static function demoIds(): array
    {
        return self::query()
            ->where(function ($q) {
                $q->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(subdomain)'), self::DEMO_SUBDOMAINS)
                  ->orWhereIn(\Illuminate\Support\Facades\DB::raw('LOWER(owner_email)'), self::DEMO_EMAILS);
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
