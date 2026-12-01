<?php

declare(strict_types=1);

namespace App\Http\Resources\Blog;

use App\Models\BlogTag;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BlogTag */
class BlogTagResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                    => $this->id,
            'name'                  => $this->name,
            'slug'                  => $this->slug,
            'published_posts_count' => $this->when(
                array_key_exists('published_posts_count', $this->resource->getAttributes()),
                fn (): int => (int) $this->published_posts_count,
            ),
        ];
    }
}

