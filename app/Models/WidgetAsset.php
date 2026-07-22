<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class WidgetAsset extends Model
{
    use HasFactory;

    protected $fillable = [
        'widget_template_id',
        'asset_key',
        'file_name',
        'file_path',
        'mime_type',
        'file_size',
        'hash_sha256',
        'storage_disk',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(WidgetTemplate::class, 'widget_template_id');
    }

    public function getUrlAttribute(): string
    {
        return Storage::disk($this->storage_disk ?? 'public')->url($this->file_path);
    }
}
