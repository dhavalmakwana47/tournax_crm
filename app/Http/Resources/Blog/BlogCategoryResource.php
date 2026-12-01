<?php

declare(strict_types=1);

namespace App\Http\Resources\Blog;

use App\Models\BlogCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BlogCategory */
class BlogCategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                    => $this->id,
            'name'                  => $this->name,
            'slug'                  => $this->slug,
            'description'           => $this->description,
            'published_posts_count' => $this->when(
                array_key_exists('published_posts_count', $this->resource->getAttributes()),
                fn (): int => (int) $this->published_posts_count,
            ),
        ];
    }
}

