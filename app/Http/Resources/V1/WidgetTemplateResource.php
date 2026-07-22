<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class WidgetTemplateResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $disk = Storage::disk(config('filesystems.default', 'public'));

        $assetBaseUrl = url('/storage/widget_assets/' . $this->widgetType->slug . '/' . $this->slug . '/');

        return [
            'id' => $this->id,
            'type' => $this->widgetType->slug,
            'category' => $this->category?->slug ?? 'general',
            'slug' => $this->slug,
            'name' => $this->name,
            'description' => $this->description,
            'is_premium' => (bool) $this->is_premium,
            'version' => $this->version,
            'min_app_version' => $this->min_app_version ?? '1.0.0',
            'checksum_sha256' => $this->checksum_sha256,
            'asset_base_url' => $assetBaseUrl,
            'theme' => $this->colors_config ?? [
                'primary_color' => '#00FFCC',
                'secondary_color' => '#FF0055',
                'accent_color' => '#FFE600',
                'background_color' => '#0D0E15',
                'card_background' => '#161922',
                'card_border_color' => '#2A2F3D',
                'text_primary' => '#FFFFFF',
                'text_secondary' => '#8A94A6',
                'slot_badge_color' => '#00FFCC',
                'slot_badge_text_color' => '#000000',
            ],
            'typography' => $this->typography_config ?? [
                'title_font' => [
                    'type' => 'google_font',
                    'family' => 'Bebas Neue',
                ],
                'body_font' => [
                    'type' => 'google_font',
                    'family' => 'Orbitron',
                ],
            ],
            'layout' => $this->layout_config ?? [
                'aspect_ratio' => 1.0,
                'columns_rule' => [
                    'up_to_16_slots' => 2,
                    'up_to_24_slots' => 2,
                    'up_to_32_slots' => 3,
                ],
                'card_height' => 38,
                'card_border_radius' => 6.0,
                'card_border_width' => 1.0,
                'header_height' => 70,
                'footer_height' => 30,
                'padding' => [
                    'top' => 20,
                    'bottom' => 20,
                    'left' => 24,
                    'right' => 24,
                ],
                'blur_effect' => [
                    'enabled' => true,
                    'sigma_x' => 8.0,
                    'sigma_y' => 8.0,
                ],
                'overlay' => [
                    'dark_opacity' => 0.45,
                    'gradient_enabled' => true,
                ],
            ],
            'assets' => $this->assets->isEmpty() ? (object)[] : $this->assets->mapWithKeys(function ($asset) use ($disk) {
                return [
                    $asset->asset_key => [
                        'filename' => $asset->file_name,
                        'url' => $asset->url,
                        'hash' => $asset->hash_sha256,
                        'size_bytes' => (int) $asset->file_size,
                        'mime' => $asset->mime_type,
                    ],
                ];
            }),
            'animations' => $this->animations_config ?? (object)[],
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
