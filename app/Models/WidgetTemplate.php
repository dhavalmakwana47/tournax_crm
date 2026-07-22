<?php

namespace App\Models;

use App\Enums\TemplateStatusEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WidgetTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'widget_type_id',
        'widget_category_id',
        'name',
        'slug',
        'description',
        'version',
        'is_premium',
        'min_app_version',
        'status',
        'is_default',
        'colors_config',
        'layout_config',
        'typography_config',
        'animations_config',
        'checksum_sha256',
    ];

    protected $casts = [
        'is_premium' => 'boolean',
        'is_default' => 'boolean',
        'status' => TemplateStatusEnum::class,
        'colors_config' => 'array',
        'layout_config' => 'array',
        'typography_config' => 'array',
        'animations_config' => 'array',
    ];

    public function widgetType(): BelongsTo
    {
        return $this->belongsTo(WidgetType::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(WidgetCategory::class, 'widget_category_id');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(WidgetAsset::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(WidgetVersion::class);
    }

    /**
     * Compute SHA-256 Checksum for the entire configuration and asset manifest.
     */
    public function updateChecksum(): void
    {
        $payload = [
            'id' => $this->id,
            'slug' => $this->slug,
            'version' => $this->version,
            'colors' => $this->colors_config,
            'layout' => $this->layout_config,
            'typography' => $this->typography_config,
            'animations' => $this->animations_config,
            'assets' => $this->assets->pluck('hash_sha256', 'asset_key')->toArray(),
        ];

        $this->checksum_sha256 = hash('sha256', json_encode($payload));
        $this->saveQuietly();
    }
}
