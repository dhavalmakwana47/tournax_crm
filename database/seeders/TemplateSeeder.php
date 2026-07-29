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
        // 12-Slot Free Fire MAX Crimson Graphic Template (1080 x 1350)
        $slotListJson = [
            'id' => '12_slot_freefire_crimson_preset',
            'name' => '12-Slot Free Fire MAX Crimson Graphic',
            'description' => 'Official 12-Slot Free Fire MAX Crimson Tournament Graphic template.',
            'category' => 'Slot List',
            'version' => 1,
            'createdAt' => now()->toIso8601String(),
            'updatedAt' => now()->toIso8601String(),
            'canvasSpec' => [
                'width' => 1080,
                'height' => 1350,
                'presetName' => 'Poster (4:5)',
                'backgroundColorHex' => 4279374356, // Dark Charcoal (0xFF121214)
                'backgroundImageUrl' => 'http://10.151.118.115:8000/api/v1/template_assets/slot_list_background/freefire_crimson_bg.png',
                'showGrid' => true,
                'gridSize' => 20,
                'snapToGrid' => true,
                'snapToObjects' => true,
                'showRulers' => true,
            ],
            'layers' => $this->build12SlotLayers(),
            'globalVariables' => $this->buildGlobalVariables(),
            'metadata' => [],
        ];

        Template::updateOrCreate(
            ['name' => '12-Slot Free Fire MAX Crimson Graphic'],
            [
                'thumbnail' => null,
                'width' => 1080,
                'height' => 1350,
                'layers_count' => count($slotListJson['layers']),
                'json_data' => $slotListJson,
            ]
        );
    }

    private function build12SlotLayers(): array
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
            'y' => 110,
            'width' => 1080,
            'height' => 40,
            'isLocked' => false,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 28,
                'fontFamily' => 'Montserrat',
                'fontWeightValue' => 800,
                'textColorHex' => 4294967295, // White (0xFFFFFFFF)
                'textAlign' => 2, // Center
            ],
        ];

        // 4. PRESENTS Subtitle (Centered Light Grey)
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'PRESENTS Subtitle',
            'type' => 0, // LayerType.text
            'text' => 'PRESENTS',
            'x' => 0,
            'y' => 150,
            'width' => 1080,
            'height' => 25,
            'isLocked' => false,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 14,
                'fontFamily' => 'Montserrat',
                'fontWeightValue' => 700,
                'textColorHex' => 4291611852, // Light Grey (0xFFD0D0D0)
                'textAlign' => 2, // Center
                'letterSpacing' => 2.0,
            ],
        ];

        // 5. Event Name Title (Bright Yellow)
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Event Name Title',
            'type' => 0, // LayerType.text
            'text' => 'Event Name',
            'x' => 0,
            'y' => 180,
            'width' => 1080,
            'height' => 55,
            'isLocked' => false,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 44,
                'fontFamily' => 'Montserrat',
                'fontWeightValue' => 900,
                'textColorHex' => 4294954496, // Bright Yellow (0xFFFFCC00)
                'textAlign' => 2, // Center
            ],
        ];

        // 6. SCRIMS Title (Large White Stencil)
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'SCRIMS Title',
            'type' => 0, // LayerType.text
            'text' => 'SCRIMS',
            'x' => 0,
            'y' => 235,
            'width' => 1080,
            'height' => 80,
            'isLocked' => false,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 76,
                'fontFamily' => 'Cinzel',
                'fontWeightValue' => 900,
                'textColorHex' => 4294967295, // White (0xFFFFFFFF)
                'textAlign' => 2, // Center
            ],
        ];

        // 7. SLOT LIST Yellow Pill Ribbon Shape
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'SLOT LIST Ribbon Shape',
            'type' => 3, // LayerType.shape
            'shapeType' => 2, // Rounded Rectangle
            'x' => 390,
            'y' => 340,
            'width' => 300,
            'height' => 44,
            'isLocked' => false,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fillColorHex' => 4294954496, // Bright Yellow (0xFFFFCC00)
                'borderRadius' => 6,
            ],
        ];

        // 8. SLOT LIST Ribbon Text (Black)
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'SLOT LIST Ribbon Text',
            'type' => 0, // LayerType.text
            'text' => 'SLOT LIST',
            'x' => 390,
            'y' => 350,
            'width' => 300,
            'height' => 30,
            'isLocked' => false,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 18,
                'fontFamily' => 'Montserrat',
                'fontWeightValue' => 900,
                'textColorHex' => 4278190080, // Black (0xFF000000)
                'textAlign' => 2, // Center
                'letterSpacing' => 1.5,
            ],
        ];

        // 9. Main Dark Slot Container Frame
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Main Slot Container Frame',
            'type' => 3, // LayerType.shape
            'shapeType' => 2,
            'x' => 100,
            'y' => 400,
            'width' => 880,
            'height' => 415,
            'isLocked' => true,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fillColorHex' => 4279374356, // Dark Charcoal (0xFF121214)
                'borderColorHex' => 4294954496, // Yellow Border (0xFFFFCC00)
                'borderWidth' => 2.0,
                'borderRadius' => 12,
            ],
        ];

        // 10. Table Column Headers
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Header Left TEAM NAME',
            'type' => 0,
            'text' => 'TEAM NAME',
            'x' => 140,
            'y' => 415,
            'width' => 200,
            'height' => 25,
            'isLocked' => false,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 16,
                'fontFamily' => 'Montserrat',
                'fontWeightValue' => 900,
                'textColorHex' => 4294967295, // White
                'textAlign' => 0, // Left
            ],
        ];

        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Header Left SLOT',
            'type' => 0,
            'text' => 'SLOT',
            'x' => 450,
            'y' => 415,
            'width' => 55,
            'height' => 25,
            'isLocked' => false,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 16,
                'fontFamily' => 'Montserrat',
                'fontWeightValue' => 900,
                'textColorHex' => 4294967295, // White
                'textAlign' => 2, // Center
            ],
        ];

        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Header Right SLOT',
            'type' => 0,
            'text' => 'SLOT',
            'x' => 535,
            'y' => 415,
            'width' => 55,
            'height' => 25,
            'isLocked' => false,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 16,
                'fontFamily' => 'Montserrat',
                'fontWeightValue' => 900,
                'textColorHex' => 4294967295, // White
                'textAlign' => 2, // Center
            ],
        ];

        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Header Right TEAM NAME',
            'type' => 0,
            'text' => 'TEAM NAME',
            'x' => 600,
            'y' => 415,
            'width' => 200,
            'height' => 25,
            'isLocked' => false,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 16,
                'fontFamily' => 'Montserrat',
                'fontWeightValue' => 900,
                'textColorHex' => 4294967295, // White
                'textAlign' => 0, // Left
            ],
        ];

        // 11. 12 Slot Rows (6 Rows x 2 Columns)
        for ($row = 0; $row < 6; $row++) {
            $rowY = 445.0 + ($row * 56.0);

            // --- Left Column Slot ---
            $leftNum = $row + 1;
            $leftNumStr = sprintf('%02d', $leftNum);

            // Left Team Card (White Card)
            $layers[] = [
                'id' => (string) Str::uuid(),
                'name' => "Left Card #{$leftNumStr}",
                'type' => 3,
                'shapeType' => 2,
                'x' => 140,
                'y' => $rowY,
                'width' => 300,
                'height' => 46,
                'isLocked' => false,
                'isVisible' => true,
                'zIndex' => $zIndex++,
                'style' => [
                    'fillColorHex' => 4294967295, // White (0xFFFFFFFF)
                    'borderRadius' => 4,
                ],
            ];

            // Left Team Yellow Strip Accent
            $layers[] = [
                'id' => (string) Str::uuid(),
                'name' => "Left Accent #{$leftNumStr}",
                'type' => 3,
                'shapeType' => 2,
                'x' => 140,
                'y' => $rowY,
                'width' => 35,
                'height' => 46,
                'isLocked' => false,
                'isVisible' => true,
                'zIndex' => $zIndex++,
                'style' => [
                    'fillColorHex' => 4294954496, // Yellow (0xFFFFCC00)
                    'borderRadius' => 4,
                ],
            ];

            // Left Team Name Text (Dark Charcoal Left Aligned)
            $layers[] = [
                'id' => (string) Str::uuid(),
                'name' => "Left Team Name #{$leftNumStr}",
                'type' => 0,
                'text' => "Team {$leftNumStr}",
                'x' => 185,
                'y' => $rowY + 12,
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
                    'textColorHex' => 4279374356, // Dark Charcoal (0xFF121214)
                    'textAlign' => 0, // Left
                ],
            ];

            // Left Slot Badge Box (Crimson Red Box)
            $layers[] = [
                'id' => (string) Str::uuid(),
                'name' => "Left Slot Box #{$leftNumStr}",
                'type' => 3,
                'shapeType' => 2,
                'x' => 450,
                'y' => $rowY,
                'width' => 55,
                'height' => 46,
                'isLocked' => false,
                'isVisible' => true,
                'zIndex' => $zIndex++,
                'style' => [
                    'fillColorHex' => 4288258048, // Crimson Red (0xFF990000)
                    'borderRadius' => 4,
                ],
            ];

            // Left Slot Badge Text (White)
            $layers[] = [
                'id' => (string) Str::uuid(),
                'name' => "Left Slot Text #{$leftNumStr}",
                'type' => 0,
                'text' => $leftNumStr,
                'x' => 450,
                'y' => $rowY + 12,
                'width' => 55,
                'height' => 28,
                'isLocked' => false,
                'isVisible' => true,
                'zIndex' => $zIndex++,
                'style' => [
                    'fontSize' => 20,
                    'fontFamily' => 'Montserrat',
                    'fontWeightValue' => 900,
                    'textColorHex' => 4294967295, // White (0xFFFFFFFF)
                    'textAlign' => 2, // Center
                ],
            ];

            // --- Right Column Slot ---
            $rightNum = $row + 7;
            $rightNumStr = sprintf('%02d', $rightNum);

            // Right Slot Badge Box (Crimson Red Box)
            $layers[] = [
                'id' => (string) Str::uuid(),
                'name' => "Right Slot Box #{$rightNumStr}",
                'type' => 3,
                'shapeType' => 2,
                'x' => 535,
                'y' => $rowY,
                'width' => 55,
                'height' => 46,
                'isLocked' => false,
                'isVisible' => true,
                'zIndex' => $zIndex++,
                'style' => [
                    'fillColorHex' => 4288258048, // Crimson Red (0xFF990000)
                    'borderRadius' => 4,
                ],
            ];

            // Right Slot Badge Text (White)
            $layers[] = [
                'id' => (string) Str::uuid(),
                'name' => "Right Slot Text #{$rightNumStr}",
                'type' => 0,
                'text' => $rightNumStr,
                'x' => 535,
                'y' => $rowY + 12,
                'width' => 55,
                'height' => 28,
                'isLocked' => false,
                'isVisible' => true,
                'zIndex' => $zIndex++,
                'style' => [
                    'fontSize' => 20,
                    'fontFamily' => 'Montserrat',
                    'fontWeightValue' => 900,
                    'textColorHex' => 4294967295, // White (0xFFFFFFFF)
                    'textAlign' => 2, // Center
                ],
            ];

            // Right Team Card (White Card)
            $layers[] = [
                'id' => (string) Str::uuid(),
                'name' => "Right Card #{$rightNumStr}",
                'type' => 3,
                'shapeType' => 2,
                'x' => 600,
                'y' => $rowY,
                'width' => 300,
                'height' => 46,
                'isLocked' => false,
                'isVisible' => true,
                'zIndex' => $zIndex++,
                'style' => [
                    'fillColorHex' => 4294967295, // White (0xFFFFFFFF)
                    'borderRadius' => 4,
                ],
            ];

            // Right Team Yellow Strip Accent
            $layers[] = [
                'id' => (string) Str::uuid(),
                'name' => "Right Accent #{$rightNumStr}",
                'type' => 3,
                'shapeType' => 2,
                'x' => 865,
                'y' => $rowY,
                'width' => 35,
                'height' => 46,
                'isLocked' => false,
                'isVisible' => true,
                'zIndex' => $zIndex++,
                'style' => [
                    'fillColorHex' => 4294954496, // Yellow (0xFFFFCC00)
                    'borderRadius' => 4,
                ],
            ];

            // Right Team Name Text (Dark Charcoal Left Aligned)
            $layers[] = [
                'id' => (string) Str::uuid(),
                'name' => "Right Team Name #{$rightNumStr}",
                'type' => 0,
                'text' => "Team {$rightNumStr}",
                'x' => 615,
                'y' => $rowY + 12,
                'width' => 240,
                'height' => 28,
                'isLocked' => false,
                'isVisible' => true,
                'zIndex' => $zIndex++,
                'variableKey' => "{{team_name_{$rightNum}}}",
                'style' => [
                    'fontSize' => 20,
                    'fontFamily' => 'Montserrat',
                    'fontWeightValue' => 800,
                    'textColorHex' => 4279374356, // Dark Charcoal (0xFF121214)
                    'textAlign' => 0, // Left
                ],
            ];
        }

        // 12. Slogan Banner Text
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Slogan Banner',
            'type' => 0,
            'text' => '"MARCH TOWARD VICTORY."',
            'x' => 0,
            'y' => 840,
            'width' => 1080,
            'height' => 40,
            'isLocked' => false,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 22,
                'fontFamily' => 'Montserrat',
                'fontWeightValue' => 900,
                'textColorHex' => 4294967295, // White
                'textAlign' => 2, // Center
                'letterSpacing' => 4.0,
            ],
        ];

        // 13. Yellow Footer Banner Shape
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Yellow Footer Shape',
            'type' => 3,
            'shapeType' => 0,
            'x' => 0,
            'y' => 1240,
            'width' => 1080,
            'height' => 110,
            'isLocked' => true,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fillColorHex' => 4294954496, // Yellow (0xFFFFCC00)
            ],
        ];

        // 14. Footer Logos & Watermarks
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'FREE FIRE MAX Logo',
            'type' => 0,
            'text' => "FREE FIRE\nMAX",
            'x' => 60,
            'y' => 1265,
            'width' => 300,
            'height' => 45,
            'isLocked' => false,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 22,
                'fontFamily' => 'Montserrat',
                'fontWeightValue' => 900,
                'textColorHex' => 4278190080, // Black
                'textAlign' => 0, // Left
            ],
        ];

        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Instagram Watermark',
            'type' => 0,
            'text' => "Instagram\nhuw",
            'x' => 500,
            'y' => 1265,
            'width' => 200,
            'height' => 40,
            'isLocked' => false,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 15,
                'fontFamily' => 'Montserrat',
                'fontWeightValue' => 800,
                'textColorHex' => 4278190080, // Black
                'textAlign' => 0, // Left
            ],
        ];

        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Youtube Watermark',
            'type' => 0,
            'text' => "Youtube\nhje",
            'x' => 780,
            'y' => 1265,
            'width' => 200,
            'height' => 40,
            'isLocked' => false,
            'isVisible' => true,
            'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 15,
                'fontFamily' => 'Montserrat',
                'fontWeightValue' => 800,
                'textColorHex' => 4278190080, // Black
                'textAlign' => 0, // Left
            ],
        ];

        return $layers;
    }

    private function buildGlobalVariables(): array
    {
        $vars = [];
        for ($i = 1; $i <= 12; $i++) {
            $numStr = sprintf('%02d', $i);
            $vars["{{team_name_{$i}}}"] = "Team {$numStr}";
        }
        return $vars;
    }
}
