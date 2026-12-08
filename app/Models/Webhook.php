<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Webhook extends Model
{
    protected $fillable = [
        'name',
        'url',
        'type',
        'enabled',
    ];

    protected $casts = [
        'enabled' => 'boolean',
    ];
}
