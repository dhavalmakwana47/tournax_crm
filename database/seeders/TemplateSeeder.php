<?php

namespace Database\Seeders;

use App\Models\Template;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TemplateSeeder extends Seeder
{
    public function run(): void
    {
        $layers = $this->build32SlotJungleRuinsLayers();
        $json = [
            'id' => '32_slot_jungle_ruins_preset',
            'name' => '32-Slot Jungle Ruins Wooden Slot List Graphic',
            'description' => 'Official 32-Slot Ancient Jungle & Wooden Ruins Tournament Slot List Graphic template (1080 x 1620).',
            'category' => 'Slot List',
            'category_type' => 'slot_list',
            'categoryType' => 'slot_list',
            'version' => 1,
            'createdAt' => now()->toIso8601String(),
            'updatedAt' => now()->toIso8601String(),
            'canvasSpec' => [
                'width' => 1080,
                'height' => 1620,
                'presetName' => 'Poster (2:3)',
                'backgroundColorHex' => 0xFF15220D,
                'showGrid' => true,
                'gridSize' => 20,
                'snapToGrid' => true,
                'snapToObjects' => true,
                'showRulers' => true,
            ],
            'layers' => $layers,
            'globalVariables' => [
                '{{organizer_name}}' => 'ORGANISER NAME',
                '{{tournament_name}}' => 'EVENT NAME',
                '{{group_name}}' => 'WEEK 00',
                '{{team_name}}' => 'TEAM NAME',
                '{{slot_num}}' => '01',
            ],
            'metadata' => [],
        ];

        Template::updateOrCreate(
            ['name' => '32-Slot Jungle Ruins Wooden Slot List Graphic'],
            [
                'category_type' => 'slot_list',
                'thumbnail' => null,
                'width' => 1080,
                'height' => 1620,
                'layers_count' => count($json['layers']),
                'json_data' => $json,
            ]
        );
    }

    private function build32SlotJungleRuinsLayers(): array
    {
        $layers = [];
        $zIndex = 0;

        // 1. Deep Jungle Base Background
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Base Background',
            'type' => 3, 'shapeType' => 0,
            'x' => 0, 'y' => 0, 'width' => 1080, 'height' => 1620,
            'isLocked' => true, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => ['fillColorHex' => 0xFF15220D],
        ];

        // 2. Top Wooden Sign Board Container
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Top Wooden Board',
            'type' => 3, 'shapeType' => 0,
            'x' => 200, 'y' => 25, 'width' => 680, 'height' => 80,
            'isLocked' => true, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => ['fillColorHex' => 0xFF3B2718, 'strokeColorHex' => 0xFF694828, 'strokeWidth' => 3.0],
        ];

        // Top Left: WEEK 00
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Week Label',
            'type' => 0, 'text' => 'WEEK 00', 'variableKey' => '{{group_name}}',
            'x' => 220, 'y' => 52, 'width' => 120, 'height' => 24,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => ['fontSize' => 16, 'fontFamily' => 'Montserrat', 'fontWeightValue' => 800, 'textColorHex' => 0xFFFFFFFF, 'textAlign' => 0],
        ];

        // Top Center: ORGANISER NAME PRESENTS
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Organiser Name',
            'type' => 0, 'text' => 'ORGANISER NAME', 'variableKey' => '{{organizer_name}}',
            'x' => 350, 'y' => 40, 'width' => 380, 'height' => 26,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => ['fontSize' => 20, 'fontFamily' => 'Montserrat', 'fontWeightValue' => 900, 'textColorHex' => 0xFFFFFFFF, 'textAlign' => 2],
        ];
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Presents Label',
            'type' => 0, 'text' => 'PRESENTS',
            'x' => 350, 'y' => 68, 'width' => 380, 'height' => 20,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => ['fontSize' => 14, 'fontFamily' => 'Montserrat', 'fontWeightValue' => 700, 'textColorHex' => 0xFFFFCC00, 'textAlign' => 2],
        ];

        // Top Right: SLOT LIST
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Slot List Header Label',
            'type' => 0, 'text' => 'SLOT LIST',
            'x' => 740, 'y' => 52, 'width' => 120, 'height' => 24,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => ['fontSize' => 16, 'fontFamily' => 'Montserrat', 'fontWeightValue' => 800, 'textColorHex' => 0xFFFFFFFF, 'textAlign' => 1],
        ];

        // 3. Main Titles
        // EVENT NAME Title (Green Jungle Text)
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'EVENT NAME Title',
            'type' => 0, 'text' => 'EVENT NAME', 'variableKey' => '{{tournament_name}}',
            'x' => 140, 'y' => 125, 'width' => 800, 'height' => 60,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => ['fontSize' => 52, 'fontFamily' => 'Montserrat', 'fontWeightValue' => 900, 'textColorHex' => 0xFF9DFF00, 'textAlign' => 2],
        ];

        // SCRIMS Carved Wooden Title
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'SCRIMS Title',
            'type' => 0, 'text' => 'SCRIMS',
            'x' => 140, 'y' => 180, 'width' => 800, 'height' => 110,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => ['fontSize' => 96, 'fontFamily' => 'Montserrat', 'fontWeightValue' => 900, 'textColorHex' => 0xFFC29156, 'textAlign' => 2],
        ];

        // TEAMS SLOT LIST Subheader Banner
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'TEAMS SLOT LIST Banner',
            'type' => 0, 'text' => 'TEAMS SLOT LIST',
            'x' => 240, 'y' => 310, 'width' => 600, 'height' => 35,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => ['fontSize' => 28, 'fontFamily' => 'Montserrat', 'fontWeightValue' => 900, 'textColorHex' => 0xFFF0D5AA, 'textAlign' => 2],
        ];

        // 4. 32 Slot Items (Left 01-16, Right 17-32)
        $leftSlots = range(1, 16);
        $rightSlots = range(17, 32);

        $startY = 370;
        $rowH = 72;

        // Left Column Slots (01 to 16)
        foreach ($leftSlots as $idx => $sNum) {
            $rowY = $startY + ($idx * $rowH);
            $sFormatted = sprintf('%02d', $sNum);

            // Wood Plank Box
            $layers[] = [
                'id' => (string) Str::uuid(), 'name' => "L Slot Plank #{$sFormatted}",
                'type' => 3, 'shapeType' => 0,
                'x' => 60, 'y' => $rowY, 'width' => 450, 'height' => 60,
                'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
                'style' => ['fillColorHex' => 0xFF2B1D14, 'strokeColorHex' => 0xFF543C2A, 'strokeWidth' => 2.0],
            ];

            // Slot Number Green Circle Badge
            $layers[] = [
                'id' => (string) Str::uuid(), 'name' => "L Badge #{$sFormatted}",
                'type' => 3, 'shapeType' => 0,
                'x' => 75, 'y' => $rowY + 10, 'width' => 40, 'height' => 40,
                'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
                'style' => ['fillColorHex' => 0xFF668026],
            ];
            $layers[] = [
                'id' => (string) Str::uuid(), 'name' => "L Slot Num #{$sFormatted}",
                'type' => 0, 'text' => $sFormatted, 'variableKey' => '{{slot_num}}',
                'x' => 75, 'y' => $rowY + 18, 'width' => 40, 'height' => 24,
                'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
                'style' => ['fontSize' => 16, 'fontFamily' => 'Montserrat', 'fontWeightValue' => 900, 'textColorHex' => 0xFFFFFFFF, 'textAlign' => 2],
            ];

            // Team Name Text
            $layers[] = [
                'id' => (string) Str::uuid(), 'name' => "L Team Text #{$sFormatted}",
                'type' => 0, 'text' => "TEAM {$sFormatted}", 'variableKey' => '{{team_name}}',
                'x' => 135, 'y' => $rowY + 16, 'width' => 350, 'height' => 28,
                'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
                'style' => ['fontSize' => 18, 'fontFamily' => 'Montserrat', 'fontWeightValue' => 800, 'textColorHex' => 0xFFFFFFFF, 'textAlign' => 0],
            ];
        }

        // Right Column Slots (17 to 32)
        foreach ($rightSlots as $idx => $sNum) {
            $rowY = $startY + ($idx * $rowH);
            $sFormatted = sprintf('%02d', $sNum);

            // Wood Plank Box
            $layers[] = [
                'id' => (string) Str::uuid(), 'name' => "R Slot Plank #{$sFormatted}",
                'type' => 3, 'shapeType' => 0,
                'x' => 570, 'y' => $rowY, 'width' => 450, 'height' => 60,
                'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
                'style' => ['fillColorHex' => 0xFF2B1D14, 'strokeColorHex' => 0xFF543C2A, 'strokeWidth' => 2.0],
            ];

            // Slot Number Green Circle Badge
            $layers[] = [
                'id' => (string) Str::uuid(), 'name' => "R Badge #{$sFormatted}",
                'type' => 3, 'shapeType' => 0,
                'x' => 585, 'y' => $rowY + 10, 'width' => 40, 'height' => 40,
                'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
                'style' => ['fillColorHex' => 0xFF668026],
            ];
            $layers[] = [
                'id' => (string) Str::uuid(), 'name' => "R Slot Num #{$sFormatted}",
                'type' => 0, 'text' => $sFormatted, 'variableKey' => '{{slot_num}}',
                'x' => 585, 'y' => $rowY + 18, 'width' => 40, 'height' => 24,
                'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
                'style' => ['fontSize' => 16, 'fontFamily' => 'Montserrat', 'fontWeightValue' => 900, 'textColorHex' => 0xFFFFFFFF, 'textAlign' => 2],
            ];

            // Team Name Text
            $layers[] = [
                'id' => (string) Str::uuid(), 'name' => "R Team Text #{$sFormatted}",
                'type' => 0, 'text' => "TEAM {$sFormatted}", 'variableKey' => '{{team_name}}',
                'x' => 645, 'y' => $rowY + 16, 'width' => 350, 'height' => 28,
                'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
                'style' => ['fontSize' => 18, 'fontFamily' => 'Montserrat', 'fontWeightValue' => 800, 'textColorHex' => 0xFFFFFFFF, 'textAlign' => 0],
            ];
        }

        // 5. Footer Elements
        // Bottom Left: FOLLOW US @yourpage
        $layers[] = [
            'id' => (string) Str::uuid(), 'name' => 'Footer Follow Us Label',
            'type' => 0, 'text' => 'FOLLOW US @yourpage',
            'x' => 60, 'y' => 1550, 'width' => 250, 'height' => 24,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => ['fontSize' => 14, 'fontFamily' => 'Montserrat', 'fontWeightValue' => 700, 'textColorHex' => 0xFF9DFF00, 'textAlign' => 0],
        ];

        // Bottom Center: BATTLEGROUNDS MOBILE INDIA / KRAFTON
        $layers[] = [
            'id' => (string) Str::uuid(), 'name' => 'Footer BGMI Label',
            'type' => 0, 'text' => 'BATTLEGROUNDS MOBILE INDIA',
            'x' => 340, 'y' => 1540, 'width' => 400, 'height' => 24,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => ['fontSize' => 16, 'fontFamily' => 'Montserrat', 'fontWeightValue' => 900, 'textColorHex' => 0xFFFFFFFF, 'textAlign' => 2],
        ];
        $layers[] = [
            'id' => (string) Str::uuid(), 'name' => 'Footer Krafton Label',
            'type' => 0, 'text' => 'KRAFTON',
            'x' => 340, 'y' => 1570, 'width' => 400, 'height' => 30,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => ['fontSize' => 22, 'fontFamily' => 'Montserrat', 'fontWeightValue' => 900, 'textColorHex' => 0xFFFFFFFF, 'textAlign' => 2],
        ];

        // Bottom Right: WATCH LIVE /yourchannel
        $layers[] = [
            'id' => (string) Str::uuid(), 'name' => 'Footer Watch Live Label',
            'type' => 0, 'text' => 'WATCH LIVE /yourchannel',
            'x' => 770, 'y' => 1550, 'width' => 250, 'height' => 24,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => ['fontSize' => 14, 'fontFamily' => 'Montserrat', 'fontWeightValue' => 700, 'textColorHex' => 0xFF9DFF00, 'textAlign' => 1],
        ];

        return $layers;
    }
}
