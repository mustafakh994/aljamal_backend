<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    protected $fillable = [
        'name',
        'location',
        'description',
        'working_hours',
        'phones',
        'map_url',
        'sort_order',
    ];

    protected $casts = [
        'phones' => 'array',
    ];
}
