<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Webhook extends Model
{
    protected $fillable = [
        'name',
        'url',
        'enabled',
    ];

    protected $casts = [
        'enabled' => 'boolean',
    ];
}
