<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class SupportAgent extends Authenticatable
{
    protected $table = 'support_agents';

    protected $fillable = [
        'name',
        'email',
        'password_hash',
        'role',
        'availability',
        'max_load',
        'assigned_categories',
        'active',
        'last_assigned_at',
    ];

    protected $hidden = ['password_hash'];

    protected $casts = [
        'assigned_categories' => 'array',
        'active'              => 'boolean',
        'last_assigned_at'    => 'datetime',
    ];

    public function getAuthPassword(): string
    {
        return (string) $this->password_hash;
    }

    public function canEditTickets(): bool
    {
        return in_array($this->role, ['super_admin', 'support_lead', 'support_agent'], true);
    }

    public function canManageTeamAndSettings(): bool
    {
        return in_array($this->role, ['super_admin', 'support_lead'], true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }
}
