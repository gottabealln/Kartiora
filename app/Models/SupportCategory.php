<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportCategory extends Model
{
    protected $table = 'support_categories';
    protected $guarded = ['id'];
    protected $casts = ['active' => 'boolean'];
}
