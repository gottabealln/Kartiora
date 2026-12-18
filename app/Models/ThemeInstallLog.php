<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThemeInstallLog extends Model
{
    protected $table = 'theme_install_logs';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'errors'     => 'array',
        'warnings'   => 'array',
        'created_at' => 'datetime',
    ];
}
