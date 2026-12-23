<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class VendorStaff extends Authenticatable
{
    protected $table = 'vendor_staff';

    protected $fillable = [
        'vendor_id',
        'name',
        'email',
        'password_hash',
        'role_label',
        'permissions',
        'status',
        'last_login_at',
    ];

    protected $hidden = ['password_hash'];

    protected $casts = [
        'vendor_id'     => 'integer',
        'permissions'   => 'array',
        'last_login_at' => 'datetime',
    ];

    public const ALL_TABS = [
        'store'             => 'Business Profile & Storefront',
        'products'          => 'Products & Catalog',
        'inventory'         => 'Inventory Management',
        'categories'        => 'Categories',
        'orders'            => 'Sales & Orders',
        'returns'           => 'Returns & Refunds',
        'payments'          => 'Payments & Settings',
        'payment-approvals' => 'UPI Payment Approvals',
        'loyalty'           => 'Loyalty Program',
        'analytics'         => 'Store Analytics',
        'notifications'     => 'Marketing & Alerts',
        'support'           => 'Support Messages',
    ];

    public const ROLE_PRESETS = [
        'Inventory Manager' => ['products', 'inventory', 'categories'],
        'Sales & Orders'    => ['orders', 'returns', 'payments', 'payment-approvals'],
        'Marketing Manager' => ['notifications', 'loyalty', 'analytics'],
        'Customer Support'  => ['orders', 'returns', 'support'],
        'Store Manager'     => ['store', 'products', 'inventory', 'categories', 'orders', 'returns', 'analytics'],
    ];

    public function getAuthPassword(): string
    {
        return (string) ($this->password_hash ?? '');
    }

    public function allowedTabs(): array
    {
        $perms = is_array($this->permissions) ? $this->permissions : [];
        return array_values(array_intersect($perms, array_keys(self::ALL_TABS)));
    }

    public function canAccessTab(string $tab): bool
    {
        return in_array($tab, $this->allowedTabs(), true);
    }

    public function firstAllowedTab(): string
    {
        $allowed = $this->allowedTabs();
        return $allowed[0] ?? 'orders';
    }
}
