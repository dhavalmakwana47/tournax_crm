<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'contact_email',
        'description',
        'logo_path',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function links(): HasMany
    {
        return $this->hasMany(OrganizationLink::class)->orderBy('sort_order');
    }

    public function logoPublicUrl(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        return '/storage/' . ltrim($this->logo_path, '/');
    }
}
