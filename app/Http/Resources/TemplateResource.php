<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Services\OrganizerTemplateService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TemplateResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $service = app(OrganizerTemplateService::class);
        $rawJson = is_string($this->json_data)
            ? (json_decode($this->json_data, true) ?: [])
            : (is_array($this->json_data) ? $this->json_data : []);

        return [
            'id'            => (string) $this->id,
            'name'          => $this->name,
            'category_type' => $this->category_type?->value ?? (is_string($this->category_type) ? $this->category_type : 'slot_list'),
            'thumbnail'     => $service->resolveThumbnailUrl($this->thumbnail, absolute: true),
            'width'         => (int) $this->width,
            'height'        => (int) $this->height,
            'layers_count'  => (int) $this->layers_count,
            'json_data'     => $service->normalizeJsonData($rawJson, absolute: true),
            'created_at'    => $this->created_at?->toIso8601String(),
            'updated_at'    => $this->updated_at?->toIso8601String(),
        ];
    }
}
