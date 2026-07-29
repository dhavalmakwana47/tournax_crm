<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Template;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TemplateSeeder extends Seeder
{
    public function run(): void
    {
        // 24-Slot Dark Sci-Fi Ember Inferno Graphic Template (1080 x 1350)
        $slotListJson = [
            'id' => '24_slot_dark_inferno_preset',
            'name' => '24-Slot Dark Sci-Fi Ember Inferno Graphic',
            'description' => 'Official 24-Slot Dark Sci-Fi Ember Inferno Tournament Graphic template.',
            'category' => 'Slot List',
            'version' => 1,
            'createdAt' => now()->toIso8601String(),
            'updatedAt' => now()->toIso8601String(),
            'canvasSpec' => [
                'width' => 1080,
                'height' => 1350,
                'presetName' => 'Poster (4:5)',
                'backgroundColorHex' => 4278857239, // Dark Obsidian Black (0xFF0A0E17)
                'backgroundImageUrl' => 'http://10.151.118.115:8000/api/v1/template_assets/slot_list_background/dark_inferno_bg.png',
                'showGrid' => true,
                'gridSize' => 20,
                'snapToGrid' => true,
                'snapToObjects' => true,
                'showRulers' => true,
            ],
            'layers' => $this->build24SlotLayers(),
            'globalVariables' => $this->buildGlobalVariables(),
            'metadata' => [],
        ];

        Template::updateOrCreate(
            ['name' => '24-Slot Dark Sci-Fi Ember Inferno Graphic'],
            [
                'thumbnail' => null,
                'width' => 1080,
                'height' => 1350,
                'layers_count' => count($slotListJson['layers']),
                'json_data' => $slotListJson,
            ]
        );
    }

    private function build24SlotLayers(): array
    {
        $layers = [];
        $zIndex = 0;

        // 1. Transparent Backdrop Overlay
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Backdrop Overlay',
            'type' => 3, // LayerType.shape
            'shapeType' => 0, // Rectangle
            'x' => 0,
            'y' => 0,
            'width' => 1080,
            'height' => 1350,
            'isLocked' => true,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fillColorHex' => 0, // Transparent (0x00000000)
            ],
        ];

        // 2. Week 00 Subtitle (Top Left White)
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Week Subtitle',
            'type' => 0, // LayerType.text
            'text' => 'Week 00',
            'x' => 60,
            'y' => 50,
            'width' => 160,
            'height' => 35,
            'isLocked' => false,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 24,
                'fontFamily' => 'Montserrat',
                'fontWeightValue' => 700,
                'textColorHex' => 4294967295, // White (0xFFFFFFFF)
                'textAlign' => 0, // Left
            ],
        ];

        // 3. Organiser Name Title (Top Center White)
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Organiser Name Title',
            'type' => 0, // LayerType.text
            'text' => 'Organiser Name',
            'x' => 0,
            'y' => 80,
            'width' => 1080,
            'height' => 40,
            'isLocked' => false,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 32,
                'fontFamily' => 'Montserrat',
                'fontWeightValue' => 800,
                'textColorHex' => 4294967295, // White (0xFFFFFFFF)
                'textAlign' => 2, // Center
            ],
        ];

        // 4. Event Name Title (Fiery Orange)
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Event Name Title',
            'type' => 0, // LayerType.text
            'text' => 'Event Name',
            'x' => 0,
            'y' => 130,
            'width' => 1080,
            'height' => 55,
            'isLocked' => false,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 44,
                'fontFamily' => 'Montserrat',
                'fontWeightValue' => 900,
                'textColorHex' => 4294929152, // Fiery Orange (0xFFFF6B00)
                'textAlign' => 2, // Center
            ],
        ];

        // 5. SCRIMS Title (Large White Sci-Fi Stencil)
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'SCRIMS Title',
            'type' => 0, // LayerType.text
            'text' => 'SCRIMS',
            'x' => 0,
            'y' => 185,
            'width' => 1080,
            'height' => 80,
            'isLocked' => false,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 84,
                'fontFamily' => 'Cinzel',
                'fontWeightValue' => 900,
                'textColorHex' => 4294967295, // White (0xFFFFFFFF)
                'textAlign' => 2, // Center
            ],
        ];

        // 6. SLOT LIST Sunset Orange Gradient Ribbon Shape
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'SLOT LIST Ribbon Shape',
            'type' => 3, // LayerType.shape
            'shapeType' => 2, // Rounded Rectangle
            'x' => 390,
            'y' => 280,
            'width' => 300,
            'height' => 44,
            'isLocked' => false,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fillColorHex' => 4294954496, // Fallback Yellow (0xFFFFCC00)
                'isGradientFill' => true,
                'gradientColorsHex' => [4294954496, 4294919936], // Yellow to Orange (0xFFFFCC00 -> 0xFFFF4500)
                'borderRadius' => 6,
            ],
        ];

        // 7. SLOT LIST Ribbon Text (Dark Charcoal)
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'SLOT LIST Ribbon Text',
            'type' => 0, // LayerType.text
            'text' => 'SLOT LIST',
            'x' => 390,
            'y' => 290,
            'width' => 300,
            'height' => 30,
            'isLocked' => false,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 18,
                'fontFamily' => 'Montserrat',
                'fontWeightValue' => 900,
                'textColorHex' => 4279374356, // Dark Charcoal (0xFF121214)
                'textAlign' => 2, // Center
                'letterSpacing' => 1.5,
            ],
        ];

        // 8. Vertical Watermarks (Left & Right Rotated)
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Left Vertical Watermark',
            'type' => 0,
            'text' => 'B A T T L E   B E G I N S',
            'x' => 40,
            'y' => 550,
            'width' => 300,
            'height' => 40,
            'rotation' => 270.0,
            'isLocked' => false,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 16,
                'fontFamily' => 'Montserrat',
                'fontWeightValue' => 800,
                'textColorHex' => 4288716960, // Metallic Grey (0xFFA0A0A0)
                'textAlign' => 2,
            ],
        ];

        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Right Vertical Watermark',
            'type' => 0,
            'text' => 'B A T T L E   B E G I N S',
            'x' => 740,
            'y' => 550,
            'width' => 300,
            'height' => 40,
            'rotation' => 90.0,
            'isLocked' => false,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 16,
                'fontFamily' => 'Montserrat',
                'fontWeightValue' => 800,
                'textColorHex' => 4288716960, // Metallic Grey (0xFFA0A0A0)
                'textAlign' => 2,
            ],
        ];

        // 9. 24 Glassmorphic Slot Rows (12 Rows x 2 Columns)
        for ($row = 0; $row < 12; $row++) {
            $rowY = 345.0 + ($row * 46.0);

            // Full Row Metallic Glassmorphic Container
            $layers[] = [
                'id' => (string) Str::uuid(),
                'name' => "Glass Row #" . sprintf('%02d', $row + 1),
                'type' => 3, // LayerType.shape
                'shapeType' => 2,
                'x' => 140,
                'y' => $rowY,
                'width' => 800,
                'height' => 42,
                'isLocked' => false,
                'isVisible' => true,
                'zIndex' => $zIndex++,
                'style' => [
                    'fillColorHex' => 856855060, // 0x33121214 (Dark Translucent)
                    'borderColorHex' => 4294937600, // Gold/Orange (0xFFFF8C00)
                    'borderWidth' => 1.0,
                    'borderRadius' => 6,
                ],
            ];

            // --- Left Column Slot ---
            $leftNum = $row + 1;
            $leftNumStr = sprintf('%02d', $leftNum);

            // Left Slot Number Text
            $layers[] = [
                'id' => (string) Str::uuid(),
                'name' => "Left Slot Text #{$leftNumStr}",
                'type' => 0,
                'text' => $leftNumStr,
                'x' => 155,
                'y' => $rowY + 9,
                'width' => 40,
                'height' => 28,
                'isLocked' => false,
                'isVisible' => true,
                'zIndex' => $zIndex++,
                'style' => [
                    'fontSize' => 20,
                    'fontFamily' => 'Montserrat',
                    'fontWeightValue' => 900,
                    'textColorHex' => 4294967295, // White
                    'textAlign' => 2, // Center
                ],
            ];

            // Left Vertical Divider Line |
            $layers[] = [
                'id' => (string) Str::uuid(),
                'name' => "Left Divider #{$leftNumStr}",
                'type' => 0,
                'text' => '|',
                'x' => 205,
                'y' => $rowY + 9,
                'width' => 10,
                'height' => 28,
                'isLocked' => false,
                'isVisible' => true,
                'zIndex' => $zIndex++,
                'style' => [
                    'fontSize' => 18,
                    'fontFamily' => 'Montserrat',
                    'fontWeightValue' => 700,
                    'textColorHex' => 4294937600, // Orange (0xFFFF8C00)
                    'textAlign' => 2,
                ],
            ];

            // Left Team Name Text
            $layers[] = [
                'id' => (string) Str::uuid(),
                'name' => "Left Team Name #{$leftNumStr}",
                'type' => 0,
                'text' => "Team {$leftNumStr}",
                'x' => 225,
                'y' => $rowY + 9,
                'width' => 250,
                'height' => 28,
                'isLocked' => false,
                'isVisible' => true,
                'zIndex' => $zIndex++,
                'variableKey' => "{{team_name_{$leftNum}}}",
                'style' => [
                    'fontSize' => 20,
                    'fontFamily' => 'Montserrat',
                    'fontWeightValue' => 800,
                    'textColorHex' => 4294967295, // White
                    'textAlign' => 0, // Left
                ],
            ];

            // --- Center Divider Star ✶ ---
            $layers[] = [
                'id' => (string) Str::uuid(),
                'name' => "Center Star #{$leftNumStr}",
                'type' => 0,
                'text' => '✶',
                'x' => 530,
                'y' => $rowY + 9,
                'width' => 20,
                'height' => 28,
                'isLocked' => false,
                'isVisible' => true,
                'zIndex' => $zIndex++,
                'style' => [
                    'fontSize' => 18,
                    'fontFamily' => 'Montserrat',
                    'fontWeightValue' => 900,
                    'textColorHex' => 4294937600, // Orange (0xFFFF8C00)
                    'textAlign' => 2, // Center
                ],
            ];

            // --- Right Column Slot ---
            $rightNum = $row + 13;
            $rightNumStr = (string) $rightNum;

            // Right Team Name Text
            $layers[] = [
                'id' => (string) Str::uuid(),
                'name' => "Right Team Name #{$rightNumStr}",
                'type' => 0,
                'text' => "Team {$rightNumStr}",
                'x' => 615,
                'y' => $rowY + 9,
                'width' => 220,
                'height' => 28,
                'isLocked' => false,
                'isVisible' => true,
                'zIndex' => $zIndex++,
                'variableKey' => "{{team_name_{$rightNum}}}",
                'style' => [
                    'fontSize' => 20,
                    'fontFamily' => 'Montserrat',
                    'fontWeightValue' => 800,
                    'textColorHex' => 4294967295, // White
                    'textAlign' => 1, // Right
                ],
            ];

            // Right Vertical Divider Line |
            $layers[] = [
                'id' => (string) Str::uuid(),
                'name' => "Right Divider #{$rightNumStr}",
                'type' => 0,
                'text' => '|',
                'x' => 845,
                'y' => $rowY + 9,
                'width' => 10,
                'height' => 28,
                'isLocked' => false,
                'isVisible' => true,
                'zIndex' => $zIndex++,
                'style' => [
                    'fontSize' => 18,
                    'fontFamily' => 'Montserrat',
                    'fontWeightValue' => 700,
                    'textColorHex' => 4294937600, // Orange (0xFFFF8C00)
                    'textAlign' => 2,
                ],
            ];

            // Right Slot Number Text
            $layers[] = [
                'id' => (string) Str::uuid(),
                'name' => "Right Slot Text #{$rightNumStr}",
                'type' => 0,
                'text' => $rightNumStr,
                'x' => 865,
                'y' => $rowY + 9,
                'width' => 40,
                'height' => 28,
                'isLocked' => false,
                'isVisible' => true,
                'zIndex' => $zIndex++,
                'style' => [
                    'fontSize' => 20,
                    'fontFamily' => 'Montserrat',
                    'fontWeightValue' => 900,
                    'textColorHex' => 4294967295, // White
                    'textAlign' => 2, // Center
                ],
            ];
        }

        // 10. Footer Watermarks & Publisher Logos
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Footer Publisher Logos',
            'type' => 0,
            'text' => "BATTLEGROUNDS MOBILE INDIA   KRAFTON",
            'x' => 80,
            'y' => 1250,
            'width' => 320,
            'height' => 40,
            'isLocked' => false,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 15,
                'fontFamily' => 'Montserrat',
                'fontWeightValue' => 900,
                'textColorHex' => 4294967295, // White
                'textAlign' => 0, // Left
            ],
        ];

        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'FOLLOW US Title',
            'type' => 0,
            'text' => "FOLLOW US ON\nSOCIAL MEDIA",
            'x' => 440,
            'y' => 1250,
            'width' => 240,
            'height' => 40,
            'isLocked' => false,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 14,
                'fontFamily' => 'Montserrat',
                'fontWeightValue' => 900,
                'textColorHex' => 4294929152, // Fiery Orange (0xFFFF6B00)
                'textAlign' => 2, // Center
            ],
        ];

        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Footer Divider Line',
            'type' => 0,
            'text' => '|',
            'x' => 685,
            'y' => 1250,
            'width' => 10,
            'height' => 40,
            'isLocked' => false,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 24,
                'fontFamily' => 'Montserrat',
                'fontWeightValue' => 700,
                'textColorHex' => 4294967295, // White
                'textAlign' => 2,
            ],
        ];

        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Footer Social Handles',
            'type' => 0,
            'text' => "huw\nhje",
            'x' => 705,
            'y' => 1250,
            'width' => 180,
            'height' => 40,
            'isLocked' => false,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 15,
                'fontFamily' => 'Montserrat',
                'fontWeightValue' => 800,
                'textColorHex' => 4294967295, // White
                'textAlign' => 0, // Left
            ],
        ];

        return $layers;
    }

    private function buildGlobalVariables(): array
    {
        $vars = [];
        for ($i = 1; $i <= 24; $i++) {
            $numStr = sprintf('%02d', $i);
            $vars["{{team_name_{$i}}}"] = "Team {$numStr}";
        }
        return $vars;
    }
}
