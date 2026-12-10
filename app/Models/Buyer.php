<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Buyer extends Authenticatable
{
    protected $table = 'buyers';
    public $timestamps = true;
    protected $guarded = [];
    protected $hidden = ['password_hash'];

    public function getAuthPassword(): string
    {
        return (string) ($this->password_hash ?? '');
    }
}
