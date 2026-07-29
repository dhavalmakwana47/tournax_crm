<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Template extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'thumbnail',
        'width',
        'height',
        'layers_count',
        'json_data',
    ];

    protected $casts = [
        'width' => 'integer',
        'height' => 'integer',
        'layers_count' => 'integer',
        'json_data' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}
