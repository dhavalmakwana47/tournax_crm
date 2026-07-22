<?php

namespace Database\Seeders;

use App\Enums\TemplateStatusEnum;
use App\Models\WidgetCategory;
use App\Models\WidgetTemplate;
use App\Models\WidgetType;
use Illuminate\Database\Seeder;

class WidgetSystemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Create Widget Types
        $slotListType = WidgetType::firstOrCreate(
            ['slug' => 'slot_list'],
            [
                'name' => 'Slot List',
                'description' => 'Esports match slot distribution posters and images',
                'is_active' => true,
            ]
        );

        $leaderboardType = WidgetType::firstOrCreate(
            ['slug' => 'leaderboard'],
            [
                'name' => 'Leaderboard',
                'description' => 'Stage, round, and tournament overall leaderboard graphics',
                'is_active' => true,
            ]
        );

        $certificateType = WidgetType::firstOrCreate(
            ['slug' => 'certificate'],
            [
                'name' => 'Certificate',
                'description' => 'Winner and MVP certificates for tournaments',
                'is_active' => true,
            ]
        );

        WidgetType::firstOrCreate(
            ['slug' => 'round_list'],
            ['name' => 'Round List', 'description' => 'Round schedule and match listings', 'is_active' => true]
        );

        WidgetType::firstOrCreate(
            ['slug' => 'obs_overlay'],
            ['name' => 'OBS Overlay', 'description' => 'Live stream graphics for OBS/VMix', 'is_active' => true]
        );

        // 2. Create Categories
        $freeCat = WidgetCategory::firstOrCreate(
            ['slug' => 'free'],
            ['name' => 'Free Themes', 'description' => 'Available for all registered organizers', 'sort_order' => 1]
        );

        $bgmiCat = WidgetCategory::firstOrCreate(
            ['slug' => 'bgmi'],
            ['name' => 'BGMI Esports', 'description' => 'Battlegrounds Mobile India themed graphics', 'sort_order' => 2]
        );

        $premiumCat = WidgetCategory::firstOrCreate(
            ['slug' => 'premium'],
            ['name' => 'Premium Gold', 'description' => 'Exclusive themes for PRO subscribers', 'sort_order' => 3]
        );

        // 3. Create Sample Slot List Templates
        $t1 = WidgetTemplate::firstOrCreate(
            ['slug' => 'modern_neon_slot'],
            [
                'widget_type_id' => $slotListType->id,
                'widget_category_id' => $bgmiCat->id,
                'name' => 'Modern Neon Slot List',
                'description' => 'High-energy esports design with neon borders and dark backdrop',
                'version' => '1.0.0',
                'is_premium' => false,
                'min_app_version' => '1.0.0',
                'status' => TemplateStatusEnum::PUBLISHED,
                'is_default' => true,
                'colors_config' => [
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
                'typography_config' => [
                    'title_font' => ['type' => 'google_font', 'family' => 'Bebas Neue'],
                    'body_font' => ['type' => 'google_font', 'family' => 'Orbitron'],
                ],
                'layout_config' => [
                    'aspect_ratio' => 1.0,
                    'columns_rule' => ['up_to_16_slots' => 2, 'up_to_24_slots' => 2, 'up_to_32_slots' => 3],
                    'card_height' => 38,
                    'card_border_radius' => 6.0,
                    'card_border_width' => 1.0,
                    'header_height' => 70,
                    'footer_height' => 30,
                    'padding' => ['top' => 20, 'bottom' => 20, 'left' => 24, 'right' => 24],
                    'blur_effect' => ['enabled' => true, 'sigma_x' => 8.0, 'sigma_y' => 8.0],
                    'overlay' => ['dark_opacity' => 0.45, 'gradient_enabled' => true],
                ],
            ]
        );
        $t1->updateChecksum();

        $t2 = WidgetTemplate::firstOrCreate(
            ['slug' => 'desert_esports_slot'],
            [
                'widget_type_id' => $slotListType->id,
                'widget_category_id' => $freeCat->id,
                'name' => 'Desert Miramar Slot List',
                'description' => 'Tactical desert theme inspired by Miramar maps',
                'version' => '1.0.0',
                'is_premium' => false,
                'min_app_version' => '1.0.0',
                'status' => TemplateStatusEnum::PUBLISHED,
                'is_default' => false,
                'colors_config' => [
                    'primary_color' => '#E5A93C',
                    'secondary_color' => '#8B5A2B',
                    'accent_color' => '#FFD700',
                    'background_color' => '#1A1410',
                    'card_background' => '#261F1A',
                    'card_border_color' => '#3D322B',
                    'text_primary' => '#FFF8F0',
                    'text_secondary' => '#A39585',
                    'slot_badge_color' => '#E5A93C',
                    'slot_badge_text_color' => '#000000',
                ],
                'typography_config' => [
                    'title_font' => ['type' => 'google_font', 'family' => 'Teko'],
                    'body_font' => ['type' => 'google_font', 'family' => 'Roboto'],
                ],
                'layout_config' => [
                    'aspect_ratio' => 1.0,
                    'columns_rule' => ['up_to_16_slots' => 2, 'up_to_24_slots' => 2, 'up_to_32_slots' => 3],
                    'card_height' => 36,
                    'card_border_radius' => 4.0,
                    'card_border_width' => 1.0,
                    'header_height' => 70,
                    'footer_height' => 30,
                    'padding' => ['top' => 20, 'bottom' => 20, 'left' => 24, 'right' => 24],
                    'blur_effect' => ['enabled' => false, 'sigma_x' => 0.0, 'sigma_y' => 0.0],
                    'overlay' => ['dark_opacity' => 0.60, 'gradient_enabled' => false],
                ],
            ]
        );
        $t2->updateChecksum();
    }
}
