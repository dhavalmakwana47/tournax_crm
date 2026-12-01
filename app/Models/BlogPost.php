<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BlogCtaType;
use App\Enums\BlogPostStatus;
use App\Enums\BlogPostType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class BlogPost extends Model
{
    protected $fillable = [
        'blog_category_id',
        'game_id',
        'author_id',
        'title',
        'slug',
        'post_type',
        'excerpt',
        'content',
        'cover_image_path',
        'cta_type',
        'cta_label',
        'cta_url',
        'meta_title',
        'meta_description',
        'status',
        'is_featured',
        'views_count',
        'read_time_minutes',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'status'            => BlogPostStatus::class,
            'post_type'         => BlogPostType::class,
            'cta_type'          => BlogCtaType::class,
            'is_featured'       => 'boolean',
            'views_count'       => 'integer',
            'read_time_minutes' => 'integer',
            'published_at'      => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'blog_category_id');
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(BlogTag::class, 'blog_post_blog_tag', 'blog_post_id', 'blog_tag_id')
            ->orderBy('name');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', BlogPostStatus::Published->value)
            ->where(function (Builder $q): void {
                $q->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    public function coverImagePublicUrl(): ?string
    {
        if (! $this->cover_image_path) {
            return null;
        }

        if (str_starts_with($this->cover_image_path, 'http://') || str_starts_with($this->cover_image_path, 'https://')) {
            return $this->cover_image_path;
        }

        return '/storage/' . ltrim($this->cover_image_path, '/');
    }
}

