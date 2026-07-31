<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TemplateCategoryTypeEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Template extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'category_type',
        'thumbnail',
        'width',
        'height',
        'layers_count',
        'json_data',
    ];

    protected $casts = [
        'category_type' => TemplateCategoryTypeEnum::class,
        'width' => 'integer',
        'height' => 'integer',
        'layers_count' => 'integer',
        'json_data' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}
