<?php

namespace Database\Seeders;

use App\Models\Template;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TemplateSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedJungleRuinsSlotList();
        $this->seedPurpleAnimeBgmiLeaderboard();
        $this->seedPurpleAnimeBgmiSlotList();
    }

    private function seedJungleRuinsSlotList(): void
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

    private function seedPurpleAnimeBgmiLeaderboard(): void
    {
        $layers = $this->buildPurpleAnimeBgmiLeaderboardLayers();
        $json = [
            'id' => 'bgmi_purple_anime_leaderboard_preset',
            'name' => 'BGMI Purple Anime Overall Standings Leaderboard Graphic',
            'description' => 'Official BGMI Purple Anime Overall Standings Esports Leaderboard Graphic template (1080 x 1080) with matching color theme.',
            'category' => 'Leaderboard',
            'category_type' => 'leaderboard',
            'categoryType' => 'leaderboard',
            'version' => 1,
            'createdAt' => now()->toIso8601String(),
            'updatedAt' => now()->toIso8601String(),
            'canvasSpec' => [
                'width' => 1080,
                'height' => 1080,
                'presetName' => 'Square (1:1)',
                'backgroundColorHex' => 0xFF180A28,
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
                '{{group_name}}' => 'WEEK 01 DAY 01',
            ],
            'metadata' => [],
        ];

        Template::updateOrCreate(
            ['name' => 'BGMI Purple Anime Overall Standings Leaderboard Graphic'],
            [
                'category_type' => 'leaderboard',
                'thumbnail' => '/api/v1/template_assets/leaderboard_background/purple_anime_bgmi_bg.png',
                'width' => 1080,
                'height' => 1080,
                'layers_count' => count($json['layers']),
                'json_data' => $json,
            ]
        );
    }

    private function buildPurpleAnimeBgmiLeaderboardLayers(): array
    {
        $layers = [];
        $zIndex = 0;

        // 1. Background Image Layer (Purple Anime Girl Background)
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Purple Anime Background',
            'type' => 1, // LayerType.image
            'x' => 0, 'y' => 0, 'width' => 1080, 'height' => 1080,
            'isLocked' => true, 'isVisible' => true, 'zIndex' => $zIndex++,
            'assetUrl' => '/api/v1/template_assets/leaderboard_background/purple_anime_bgmi_bg.png',
            'imageFit' => 1, // cover
            'style' => [],
        ];

        // 2. Header Visual Hierarchy Block
        // 1. Organizer Name
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Organiser Name Header',
            'type' => 0, 'text' => 'ORGANISER NAME', 'variableKey' => '{{organizer_name}}',
            'x' => 375, 'y' => 26, 'width' => 680, 'height' => 20,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 13,
                'fontFamily' => 'Montserrat',
                'fontWeightValue' => 700,
                'textColorHex' => 0xFFD1C4E9,
                'letterSpacing' => 2.0,
                'textAlign' => 2,
            ],
        ];

        // 2. Event Name Title (Aggressive Teko Esports Font with Cyan Glow)
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Event Name Title',
            'type' => 0, 'text' => 'EVENT NAME', 'variableKey' => '{{tournament_name}}',
            'x' => 375, 'y' => 48, 'width' => 680, 'height' => 46,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 40,
                'fontFamily' => 'Teko',
                'fontWeightValue' => 900,
                'letterSpacing' => 1.5,
                'textColorHex' => 0xFFFFFFFF,
                'shadowColorHex' => 0xFF00E5FF,
                'shadowBlurRadius' => 12.0,
                'shadowDy' => 0.0,
                'textAlign' => 2,
            ],
        ];

        // 3. OVERALL STANDINGS (Aggressive Teko Esports Main Title with Neon Magenta Glow)
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Overall Standings Title',
            'type' => 0, 'text' => 'OVERALL STANDINGS',
            'x' => 375, 'y' => 96, 'width' => 680, 'height' => 58,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 56,
                'fontFamily' => 'Teko',
                'fontWeightValue' => 900,
                'letterSpacing' => 2.0,
                'textColorHex' => 0xFFFF007F,
                'textStrokeWidth' => 1.5,
                'textStrokeColorHex' => 0xFF140524,
                'shadowColorHex' => 0xFFFF007F,
                'shadowBlurRadius' => 18.0,
                'shadowDy' => 0.0,
                'textAlign' => 2,
            ],
        ];

        // 4. Week Text Pill Badge Container
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Week Day Container',
            'type' => 3, 'shapeType' => 0,
            'x' => 617, 'y' => 164, 'width' => 196, 'height' => 30,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => [
                'fillColorHex' => 0xEE160728,
                'borderColorHex' => 0xFF00E5FF,
                'borderWidth' => 1.5,
                'borderRadius' => 15.0,
            ],
        ];

        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Week Day Tag',
            'type' => 0, 'text' => 'WEEK 01 DAY 01', 'variableKey' => '{{group_name}}',
            'x' => 617, 'y' => 169, 'width' => 196, 'height' => 20,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 14,
                'fontFamily' => 'Rajdhani',
                'fontWeightValue' => 900,
                'textColorHex' => 0xFF00E5FF,
                'textAlign' => 2,
            ],
        ];

        // 3. Table Header Bar Container (x: 375, width: 680, height: 40)
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Table Header Bar',
            'type' => 3, 'shapeType' => 0,
            'x' => 375, 'y' => 212, 'width' => 680, 'height' => 40,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => [
                'fillColorHex' => 0xF8180836,
                'borderColorHex' => 0xFFE040FB,
                'borderWidth' => 1.5,
                'borderRadius' => 6.0,
            ],
        ];

        // Table Header Columns
        $headers = [
            ['text' => 'RANK', 'x' => 380, 'w' => 55, 'align' => 2, 'color' => 0xFFE040FB],
            ['text' => 'TEAM NAME', 'x' => 445, 'w' => 255, 'align' => 0, 'color' => 0xFFFFFFFF],
            ['text' => 'WIN', 'x' => 705, 'w' => 55, 'align' => 2, 'color' => 0xFF00E5FF],
            ['text' => 'PLC PTS', 'x' => 765, 'w' => 70, 'align' => 2, 'color' => 0xFFE1BEE7],
            ['text' => 'KILL PTS', 'x' => 840, 'w' => 70, 'align' => 2, 'color' => 0xFFE1BEE7],
            ['text' => 'TOTAL', 'x' => 915, 'w' => 135, 'align' => 2, 'color' => 0xFF00E5FF],
        ];

        foreach ($headers as $h) {
            $layers[] = [
                'id' => (string) Str::uuid(),
                'name' => "Header {$h['text']}",
                'type' => 0, 'text' => $h['text'],
                'x' => $h['x'], 'y' => 222, 'width' => $h['w'], 'height' => 20,
                'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
                'style' => [
                    'fontSize' => 15,
                    'fontFamily' => 'Rajdhani',
                    'fontWeightValue' => 900,
                    'textColorHex' => $h['color'],
                    'textAlign' => $h['align'],
                ],
            ];
        }

        // 4. 12 Standings Rows with Dedicated Podium Rank Badges
        $teams = [
            ['GodL Esports', '02', '45', '38', '83'],
            ['SouL Esports', '01', '40', '35', '75'],
            ['Team X Spark', '01', '36', '32', '68'],
            ['Global Esports', '00', '30', '31', '61'],
            ['Reckoning Esports', '01', '28', '28', '56'],
            ['Blind Esports', '00', '25', '26', '51'],
            ['Entity Gaming', '00', '22', '24', '46'],
            ['Orangutan Gaming', '00', '20', '22', '42'],
            ['Medal Esports', '00', '18', '20', '38'],
            ['Carnival Esports', '00', '15', '18', '33'],
            ['7Sea Esports', '00', '12', '16', '28'],
            ['Guillotine Esports', '00', '10', '14', '24'],
        ];

        $startY = 260;
        $rowH = 48;
        $rowHeight = 42;

        foreach ($teams as $idx => $tData) {
            $rowY = $startY + ($idx * $rowH);
            $rankNum = $idx + 1;
            $rNumStr = sprintf('%02d', $rankNum);

            $teamName = $tData[0];
            $winPts = $tData[1];
            $plcPts = $tData[2];
            $killPts = $tData[3];
            $totalPts = $tData[4];

            // Sleek Dark Row Plank Container
            $bgColor = ($idx % 2 === 0) ? 0xF8150726 : 0xF81C0932;
            $strokeColor = match ($idx) {
                0 => 0xFFFFD700, // Gold outline for 1st
                1 => 0xAA40C4FF, // Silver/Cyan outline for 2nd
                2 => 0xAAFFAB40, // Bronze outline for 3rd
                default => 0x22E040FB,
            };

            $strokeW = ($idx < 3) ? 1.5 : 0.8;

            $layers[] = [
                'id' => (string) Str::uuid(), 'name' => "Row Plank #{$rNumStr}",
                'type' => 3, 'shapeType' => 0,
                'x' => 375, 'y' => $rowY, 'width' => 680, 'height' => $rowHeight,
                'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
                'style' => [
                    'fillColorHex' => $bgColor,
                    'strokeColorHex' => $strokeColor,
                    'strokeWidth' => $strokeW,
                    'borderRadius' => 6.0,
                ],
            ];

            // Dedicated Rank Badge Shape Layer (Gold for 1st, Silver for 2nd, Bronze for 3rd, Dark Pill for rest)
            $badgeBgColor = match ($idx) {
                0 => 0xFFFFD700, // Solid Gold
                1 => 0xFFE0E0E0, // Solid Silver
                2 => 0xFFFFAB40, // Solid Bronze
                default => 0xEE1A0936, // Dark Translucent
            };

            $badgeBorderColor = match ($idx) {
                0 => 0xFFFFFFFF,
                1 => 0xFFFFFFFF,
                2 => 0xFFFFFFFF,
                default => 0xFF00E5FF,
            };

            $layers[] = [
                'id' => (string) Str::uuid(), 'name' => "Rank Badge #{$rNumStr}",
                'type' => 3, 'shapeType' => 0,
                'x' => 383, 'y' => $rowY + 6, 'width' => 48, 'height' => 30,
                'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
                'style' => [
                    'fillColorHex' => $badgeBgColor,
                    'borderColorHex' => $badgeBorderColor,
                    'borderWidth' => 1.0,
                    'borderRadius' => 6.0,
                ],
            ];

            // Rank Number Text (Dark text inside Top 3 Gold/Silver/Bronze badges!)
            $rankTextColor = ($idx < 3) ? 0xFF140524 : 0xFF00E5FF;

            $layers[] = [
                'id' => (string) Str::uuid(), 'name' => "Rank Text #{$rNumStr}",
                'type' => 0, 'text' => $rNumStr, 'variableKey' => '{{team_rank}}',
                'x' => 383, 'y' => $rowY + 8, 'width' => 48, 'height' => 24,
                'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
                'style' => [
                    'fontSize' => 20,
                    'fontFamily' => 'Teko',
                    'fontWeightValue' => 900,
                    'textColorHex' => $rankTextColor,
                    'textAlign' => 2,
                ],
            ];

            // Team Name
            $layers[] = [
                'id' => (string) Str::uuid(), 'name' => "Team Name #{$rNumStr}",
                'type' => 0, 'text' => $teamName, 'variableKey' => '{{team_name}}',
                'x' => 445, 'y' => $rowY + 10, 'width' => 255, 'height' => 24,
                'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
                'style' => [
                    'fontSize' => 15,
                    'fontFamily' => 'Montserrat',
                    'fontWeightValue' => 800,
                    'textColorHex' => 0xFFFFFFFF,
                    'textAlign' => 0,
                ],
            ];

            // WIN (WWCD)
            $layers[] = [
                'id' => (string) Str::uuid(), 'name' => "WIN #{$rNumStr}",
                'type' => 0, 'text' => $winPts, 'variableKey' => '{{team_win}}',
                'x' => 705, 'y' => $rowY + 8, 'width' => 55, 'height' => 24,
                'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
                'style' => [
                    'fontSize' => 20,
                    'fontFamily' => 'Teko',
                    'fontWeightValue' => 700,
                    'textColorHex' => 0xFF00E5FF,
                    'textAlign' => 2,
                ],
            ];

            // PLC PTS
            $layers[] = [
                'id' => (string) Str::uuid(), 'name' => "PLC PTS #{$rNumStr}",
                'type' => 0, 'text' => $plcPts, 'variableKey' => '{{team_points}}',
                'x' => 765, 'y' => $rowY + 8, 'width' => 70, 'height' => 24,
                'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
                'style' => [
                    'fontSize' => 20,
                    'fontFamily' => 'Teko',
                    'fontWeightValue' => 700,
                    'textColorHex' => 0xFFE1BEE7,
                    'textAlign' => 2,
                ],
            ];

            // KILL PTS
            $layers[] = [
                'id' => (string) Str::uuid(), 'name' => "KILL PTS #{$rNumStr}",
                'type' => 0, 'text' => $killPts, 'variableKey' => '{{team_kills}}',
                'x' => 840, 'y' => $rowY + 8, 'width' => 70, 'height' => 24,
                'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
                'style' => [
                    'fontSize' => 20,
                    'fontFamily' => 'Teko',
                    'fontWeightValue' => 700,
                    'textColorHex' => 0xFFE1BEE7,
                    'textAlign' => 2,
                ],
            ];

            // TOTAL PTS (Large Teko Font with Cyan Neon Glow Shadow)
            $layers[] = [
                'id' => (string) Str::uuid(), 'name' => "TOTAL #{$rNumStr}",
                'type' => 0, 'text' => $totalPts, 'variableKey' => '{{team_total_points}}',
                'x' => 915, 'y' => $rowY + 6, 'width' => 135, 'height' => 28,
                'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
                'style' => [
                    'fontSize' => 26,
                    'fontFamily' => 'Teko',
                    'fontWeightValue' => 900,
                    'textColorHex' => 0xFF00E5FF,
                    'shadowColorHex' => 0xAA00E5FF,
                    'shadowBlurRadius' => 10.0,
                    'textAlign' => 2,
                ],
            ];
        }

        // 5. Footer Branding
        $layers[] = [
            'id' => (string) Str::uuid(), 'name' => 'Footer Pointcalc Credit',
            'type' => 0, 'text' => '--- BY POINTCALC ---',
            'x' => 615, 'y' => 845, 'width' => 200, 'height' => 22,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 14,
                'fontFamily' => 'Rajdhani',
                'fontWeightValue' => 900,
                'textColorHex' => 0xFFE040FB,
                'letterSpacing' => 2.0,
                'textAlign' => 2,
            ],
        ];

        return $layers;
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

    private function seedPurpleAnimeBgmiSlotList(): void
    {
        $layers = $this->buildPurpleAnimeBgmiSlotListLayers();
        $json = [
            'id' => 'bgmi_purple_anime_slot_list_preset',
            'name' => 'BGMI Purple Anime Tournament Slot List Graphic',
            'description' => 'Official BGMI Purple Anime Tournament 20-Slot List Esports Graphic template (1080 x 1080) with matching purple anime theme.',
            'category' => 'Slot List',
            'category_type' => 'slot_list',
            'categoryType' => 'slot_list',
            'version' => 1,
            'createdAt' => now()->toIso8601String(),
            'updatedAt' => now()->toIso8601String(),
            'canvasSpec' => [
                'width' => 1080,
                'height' => 1080,
                'presetName' => 'Square (1:1)',
                'backgroundColorHex' => 0xFF180A28,
                'showGrid' => true,
                'gridSize' => 20,
                'snapToGrid' => true,
                'snapToObjects' => true,
                'showRulers' => true,
                'backgroundImageUrl' => '/api/v1/template_assets/leaderboard_background/purple_anime_bgmi_bg.png',
            ],
            'layers' => $layers,
            'globalVariables' => [
                '{{organizer_name}}' => 'ORGANISER NAME',
                '{{tournament_name}}' => 'EVENT NAME',
                '{{group_name}}' => 'GROUP A - MATCH 01',
                '{{slot}}' => '01',
                '{{team_name}}' => 'TEAM NAME',
            ],
            'metadata' => [],
        ];

        Template::updateOrCreate(
            ['name' => 'BGMI Purple Anime Tournament Slot List Graphic'],
            [
                'category_type' => 'slot_list',
                'thumbnail' => '/api/v1/template_assets/leaderboard_background/purple_anime_bgmi_bg.png',
                'width' => 1080,
                'height' => 1080,
                'layers_count' => count($json['layers']),
                'json_data' => $json,
            ]
        );
    }

    private function buildPurpleAnimeBgmiSlotListLayers(): array
    {
        $layers = [];
        $zIndex = 0;

        // 1. Background Image Layer (Purple Anime Girl Background)
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Purple Anime Background',
            'type' => 1, // LayerType.image
            'x' => 0, 'y' => 0, 'width' => 1080, 'height' => 1080,
            'isLocked' => true, 'isVisible' => true, 'zIndex' => $zIndex++,
            'assetUrl' => '/api/v1/template_assets/leaderboard_background/purple_anime_bgmi_bg.png',
            'imageFit' => 1, // cover
            'style' => [],
        ];

        // 2. Header Visual Hierarchy Block
        // 1. Organizer Name
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Organiser Name Header',
            'type' => 0, 'text' => 'ORGANISER NAME', 'variableKey' => '{{organizer_name}}',
            'x' => 375, 'y' => 26, 'width' => 680, 'height' => 20,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 13,
                'fontFamily' => 'Montserrat',
                'fontWeightValue' => 700,
                'textColorHex' => 0xFFD1C4E9,
                'letterSpacing' => 2.0,
                'textAlign' => 2,
            ],
        ];

        // 2. Event Name Title
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Event Name Title',
            'type' => 0, 'text' => 'EVENT NAME', 'variableKey' => '{{tournament_name}}',
            'x' => 375, 'y' => 48, 'width' => 680, 'height' => 46,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 40,
                'fontFamily' => 'Teko',
                'fontWeightValue' => 900,
                'letterSpacing' => 1.5,
                'textColorHex' => 0xFFFFFFFF,
                'shadowColorHex' => 0xFF00E5FF,
                'shadowBlurRadius' => 12.0,
                'shadowDy' => 0.0,
                'textAlign' => 2,
            ],
        ];

        // 3. OFFICIAL SLOT LIST Main Title
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Official Slot List Title',
            'type' => 0, 'text' => 'OFFICIAL SLOT LIST',
            'x' => 375, 'y' => 96, 'width' => 680, 'height' => 58,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 56,
                'fontFamily' => 'Teko',
                'fontWeightValue' => 900,
                'letterSpacing' => 2.0,
                'textColorHex' => 0xFFFF007F,
                'textStrokeWidth' => 1.5,
                'textStrokeColorHex' => 0xFF140524,
                'shadowColorHex' => 0xFFFF007F,
                'shadowBlurRadius' => 18.0,
                'shadowDy' => 0.0,
                'textAlign' => 2,
            ],
        ];

        // 4. Group Tag Container Pill
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Group Tag Container',
            'type' => 3, 'shapeType' => 0,
            'x' => 617, 'y' => 164, 'width' => 196, 'height' => 30,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => [
                'fillColorHex' => 0xEE160728,
                'borderColorHex' => 0xFF00E5FF,
                'borderWidth' => 1.5,
                'borderRadius' => 15.0,
            ],
        ];

        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Group Tag Text',
            'type' => 0, 'text' => 'GROUP A - MATCH 01', 'variableKey' => '{{group_name}}',
            'x' => 617, 'y' => 169, 'width' => 196, 'height' => 20,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 14,
                'fontFamily' => 'Rajdhani',
                'fontWeightValue' => 900,
                'textColorHex' => 0xFF00E5FF,
                'textAlign' => 2,
            ],
        ];

        // 3. 20 Slot Cards Grid (2 Columns x 10 Rows)
        $col1Teams = [
            'GodL Esports', 'SouL Esports', 'Team X Spark', 'Global Esports', 'Reckoning Esports',
            'Blind Esports', 'Entity Gaming', 'Orangutan Gaming', 'Medal Esports', 'Carnival Esports'
        ];

        $col2Teams = [
            '7Sea Esports', 'Guillotine Esports', 'Team Tamilas', 'Revenant Esports', 'Team Insane',
            'Hydra Esports', 'Nigma Galaxy', 'FS Esports', 'Autobotz Esports', 'Enigma Gaming'
        ];

        $startY = 220;
        $rowH = 58;

        for ($i = 0; $i < 10; $i++) {
            $rowY = $startY + ($i * $rowH);

            // Left Column (Slots 01 - 10, x: 375, width: 330)
            $slotNum1 = sprintf('%02d', $i + 1);
            $teamName1 = $col1Teams[$i];
            $this->addSlotCardLayers($layers, $zIndex, 375, $rowY, $slotNum1, $teamName1, $i);

            // Right Column (Slots 11 - 20, x: 715, width: 340)
            $slotNum2 = sprintf('%02d', $i + 11);
            $teamName2 = $col2Teams[$i];
            $this->addSlotCardLayers($layers, $zIndex, 715, $rowY, $slotNum2, $teamName2, $i + 10);
        }

        // 4. Footer Branding
        $layers[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Footer Pointcalc Credit',
            'type' => 0, 'text' => '--- BY POINTCALC ---',
            'x' => 615, 'y' => 845, 'width' => 200, 'height' => 22,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 14,
                'fontFamily' => 'Rajdhani',
                'fontWeightValue' => 900,
                'textColorHex' => 0xFFE040FB,
                'letterSpacing' => 2.0,
                'textAlign' => 2,
            ],
        ];

        return $layers;
    }

    private function addSlotCardLayers(array &$layers, int &$zIndex, float $x, float $y, string $slotNum, string $teamName, int $index): void
    {
        $bgColor = ($index % 2 == 0) ? 0xF8150726 : 0xF81C0932;
        $strokeColor = match ($index) {
            0 => 0xFFFFD700, // Gold
            1 => 0xAA40C4FF, // Silver
            2 => 0xAAFFAB40, // Bronze
            default => 0x22E040FB,
        };
        $strokeW = ($index < 3) ? 1.5 : 0.8;

        // Card Plank Background
        $layers[] = [
            'id' => (string) Str::uuid(), 'name' => "Slot Plank #{$slotNum}",
            'type' => 3, 'shapeType' => 0,
            'x' => $x, 'y' => $y, 'width' => 330, 'height' => 46,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => [
                'fillColorHex' => $bgColor,
                'strokeColorHex' => $strokeColor,
                'strokeWidth' => $strokeW,
                'borderRadius' => 6.0,
            ],
        ];

        // Slot Badge Container
        $badgeBgColor = match ($index) {
            0 => 0xFFFFD700,
            1 => 0xFFE0E0E0,
            2 => 0xFFFFAB40,
            default => 0xEE1A0936,
        };

        $badgeBorderColor = match ($index) {
            0 => 0xFFFFFFFF,
            1 => 0xFFFFFFFF,
            2 => 0xFFFFFFFF,
            default => 0xFF00E5FF,
        };

        $layers[] = [
            'id' => (string) Str::uuid(), 'name' => "Slot Badge #{$slotNum}",
            'type' => 3, 'shapeType' => 0,
            'x' => $x + 8, 'y' => $y + 7, 'width' => 44, 'height' => 32,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => [
                'fillColorHex' => $badgeBgColor,
                'borderColorHex' => $badgeBorderColor,
                'borderWidth' => 1.0,
                'borderRadius' => 6.0,
            ],
        ];

        // Slot Number Text
        $slotTextColor = ($index < 3) ? 0xFF140524 : 0xFF00E5FF;
        $layers[] = [
            'id' => (string) Str::uuid(), 'name' => "Slot Num #{$slotNum}",
            'type' => 0, 'text' => $slotNum, 'variableKey' => '{{slot}}',
            'x' => $x + 8, 'y' => $y + 9, 'width' => 44, 'height' => 24,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 20,
                'fontFamily' => 'Teko',
                'fontWeightValue' => 900,
                'textColorHex' => $slotTextColor,
                'textAlign' => 2,
            ],
        ];

        // Team Name Text
        $layers[] = [
            'id' => (string) Str::uuid(), 'name' => "Slot Team #{$slotNum}",
            'type' => 0, 'text' => $teamName, 'variableKey' => '{{team_name}}',
            'x' => $x + 60, 'y' => $y + 11, 'width' => 260, 'height' => 24,
            'isLocked' => false, 'isVisible' => true, 'zIndex' => $zIndex++,
            'style' => [
                'fontSize' => 15,
                'fontFamily' => 'Montserrat',
                'fontWeightValue' => 800,
                'textColorHex' => 0xFFFFFFFF,
                'textAlign' => 0,
            ],
        ];
    }
}
