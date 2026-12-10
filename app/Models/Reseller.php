<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Reseller extends Authenticatable
{
    protected $table = 'resellers';
    public $timestamps = false;
    protected $guarded = [];
    protected $hidden = ['password_hash'];

    public function getAuthPassword(): string
    {
        return (string) ($this->password_hash ?? '');
    }
}
