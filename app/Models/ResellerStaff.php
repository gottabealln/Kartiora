<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class ResellerStaff extends Authenticatable
{
    protected $table = 'reseller_staff';
    public $timestamps = false;
    protected $guarded = [];
    protected $hidden = ['password_hash'];

    public function getAuthPassword(): string
    {
        return (string) ($this->password_hash ?? '');
    }
}
