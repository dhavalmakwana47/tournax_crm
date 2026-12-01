<?php

declare(strict_types=1);

namespace App\Http\Resources\Blog;

use App\Enums\BlogPostType;
use App\Models\BlogPost;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BlogPost */
class BlogPostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $postType = $this->post_type instanceof BlogPostType
            ? $this->post_type
            : BlogPostType::tryFrom((string) $this->post_type);

        return [
            'id'                => $this->id,
            'title'             => $this->title,
            'slug'              => $this->slug,
            'post_type'         => $postType?->value ?? (string) $this->post_type,
            'post_type_label'   => $postType?->shortLabel() ?? 'News',
            'excerpt'           => $this->excerpt,
            'content'           => $this->when($request->routeIs('blog.show'), fn (): string => (string) $this->content),
            'cover_image_url'   => $this->coverImagePublicUrl(),
            'cta_type'          => $this->cta_type?->value ?? (string) $this->cta_type,
            'cta_label'         => $this->cta_label,
            'cta_url'           => $this->cta_url,
            'meta_title'        => $this->meta_title ?: $this->title,
            'meta_description'  => $this->meta_description ?: $this->excerpt,
            'status'            => $this->status?->value ?? (string) $this->status,
            'is_featured'       => (bool) $this->is_featured,
            'views_count'       => (int) $this->views_count,
            'read_time_minutes' => (int) $this->read_time_minutes,
            'published_at'      => $this->published_at?->toISOString(),
            'category'          => $this->whenLoaded('category', fn () => $this->category ? [
                'id'   => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ] : null),
            'game'              => $this->whenLoaded('game', fn () => $this->game ? [
                'id'   => $this->game->id,
                'name' => $this->game->name,
                'slug' => $this->game->slug,
            ] : null),
            'author'            => $this->whenLoaded('author', fn () => $this->author ? [
                'id'   => $this->author->id,
                'name' => $this->author->name,
            ] : null),
            'tags'              => $this->whenLoaded('tags', fn () => $this->tags->map(static fn ($tag): array => [
                'id'   => $tag->id,
                'name' => $tag->name,
                'slug' => $tag->slug,
            ])->values()->all()),
        ];
    }
}

