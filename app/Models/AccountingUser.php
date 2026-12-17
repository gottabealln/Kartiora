<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class AccountingUser extends Authenticatable
{
    protected $table = 'accounting_users';
    protected $guarded = [];
    protected $hidden = ['password_hash'];
    protected $casts = ['last_login_at' => 'datetime'];

    public function getAuthPassword(): string
    {
        return (string) ($this->password_hash ?? '');
    }

    public function canWrite(): bool
    {
        return in_array($this->role, ['accountant', 'accounts_manager'], true);
    }

    public function canApprove(): bool
    {
        return $this->role === 'accounts_manager';
    }
}
