<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class TemplateResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $thumbnailUrl = null;
        if ($this->thumbnail) {
            if (filter_var($this->thumbnail, FILTER_VALIDATE_URL)) {
                $thumbnailUrl = $this->thumbnail;
            } else {
                $thumbnailUrl = url(Storage::url($this->thumbnail));
            }
        }

        return [
            'id'            => (string) $this->id,
            'name'          => $this->name,
            'category_type' => $this->category_type?->value ?? (is_string($this->category_type) ? $this->category_type : 'slot_list'),
            'thumbnail'     => $thumbnailUrl,
            'width'         => (int) $this->width,
            'height'        => (int) $this->height,
            'layers_count'  => (int) $this->layers_count,
            'json_data'     => is_string($this->json_data) ? json_decode($this->json_data, true) : $this->json_data,
            'created_at'    => $this->created_at?->toIso8601String(),
            'updated_at'    => $this->updated_at?->toIso8601String(),
        ];
    }
}
