<?php

declare(strict_types=1);

namespace App\Services\Ocr;

use GdImage;
use RuntimeException;

class ScoreboardImagePreprocessor
{
    /**
     * Prepare cropped, 3x-upscaled, high-contrast black-on-white PNGs for each scoreboard column.
     *
     * @return array<string, string> Map of column key ('left', 'right', or 'full') to temporary PNG path
     */
    public function prepareColumnImages(string $sourcePath): array
    {
        $source = $this->loadGdImage($sourcePath);
        $width  = imagesx($source);
        $height = imagesy($source);

        if ($width < 20 || $height < 20) {
            imagedestroy($source);
            throw new RuntimeException('Uploaded screenshot dimensions are too small for OCR.');
        }

        try {
            if ($width > ($height * 1.35)) {
                $splitX = $this->detectVerticalGutter($source, $width, $height);
                $leftX  = (int) round($width * 0.02);
                $leftW  = max(20, $splitX - $leftX);
                $rightX = max($leftX + 10, $splitX - (int) round($width * 0.01));
                $rightW = max(20, min($width - $rightX, (int) round($width * 0.44)));

                return [
                    'left'  => $this->renderEnhancedColumn($source, $leftX, 0, $leftW, $height, false),
                    'right' => $this->renderEnhancedColumn($source, $rightX, 0, $rightW, $height, true),
                ];
            }

            return [
                'full' => $this->renderEnhancedColumn($source, 0, 0, $width, $height, true),
            ];
        } finally {
            imagedestroy($source);
        }
    }

    /**
     * Prepare lightweight header and top-rank probe PNGs to detect PUBG/BGMI summary screenshots.
     *
     * @return array{width: int, height: int, header_png: string, rank_png: string, header_x: int, header_y: int}
     */
    public function prepareSummaryProbeImages(string $sourcePath): array
    {
        $source = $this->loadGdImage($sourcePath);
        $width  = imagesx($source);
        $height = imagesy($source);

        if ($width < 20 || $height < 20) {
            imagedestroy($source);
            throw new RuntimeException('Uploaded screenshot dimensions are too small for OCR.');
        }

        $headerX = (int) round($width * 0.14);
        $headerY = (int) round($height * 0.24);
        $headerW = (int) round($width * 0.80);
        $headerH = (int) round($height * 0.18);

        $rankX = (int) round($width * 0.36);
        $rankW = (int) round($width * 0.28);
        $rankH = (int) round($height * 0.14);

        try {
            return [
                'width'      => $width,
                'height'     => $height,
                'header_x'   => $headerX,
                'header_y'   => $headerY,
                'header_png' => $this->renderFilteredCrop($source, $headerX, $headerY, $headerW, $headerH, 3, negate: true, contrast: -40),
                'rank_png'   => $this->renderFilteredCrop($source, $rankX, 0, $rankW, $rankH, 2, negate: false, contrast: -50),
            ];
        } finally {
            imagedestroy($source);
        }
    }

    /**
     * Prepare calibrated Player IGN and Eliminations column strips for a detected summary table.
     *
     * @param array{player_x: int, player_w: int, elim_x: int, elim_w: int, body_y: int, body_h: int} $bounds
     * @return array{players_png: string, elims_png: string}
     */
    public function prepareSummaryTableColumns(string $sourcePath, array $bounds): array
    {
        $source = $this->loadGdImage($sourcePath);

        try {
            $playersPng = $this->renderThresholdCrop(
                $source,
                $bounds['player_x'],
                $bounds['body_y'],
                $bounds['player_w'],
                $bounds['body_h'],
                scale: 3,
                thresh: 110,
                soft: true,
            );

            $elimsPng = $this->renderThresholdCrop(
                $source,
                $bounds['elim_x'],
                $bounds['body_y'],
                $bounds['elim_w'],
                $bounds['body_h'],
                scale: 3,
                thresh: 122,
                soft: false,
            );

            return [
                'players_png' => $playersPng,
                'elims_png'   => $elimsPng,
            ];
        } finally {
            imagedestroy($source);
        }
    }

    private function detectVerticalGutter(GdImage $source, int $width, int $height): int
    {
        $minX      = (int) round($width * 0.38);
        $maxX      = (int) round($width * 0.56);
        $stepY     = max(4, (int) floor($height / 40));
        $bestX     = (int) round($width * 0.45);
        $lowestLum = PHP_INT_MAX;

        for ($x = $minX; $x <= $maxX; $x += 2) {
            $sum = 0;
            for ($y = (int) round($height * 0.10); $y < (int) round($height * 0.90); $y += $stepY) {
                $rgb = imagecolorat($source, $x, $y);
                $sum += (($rgb >> 16) & 0xFF) + (($rgb >> 8) & 0xFF) + ($rgb & 0xFF);
            }
            if ($sum < $lowestLum) {
                $lowestLum = $sum;
                $bestX     = $x;
            }
        }

        return $bestX;
    }

    private function renderEnhancedColumn(
        GdImage $source,
        int $x,
        int $y,
        int $cropWidth,
        int $cropHeight,
        bool $blueWeighted,
    ): string {
        $canvas = $this->upscaleCrop($source, $x, $y, $cropWidth, $cropHeight, 3);
        $upW    = imagesx($canvas);
        $upH    = imagesy($canvas);

        for ($py = 0; $py < $upH; $py++) {
            for ($px = 0; $px < $upW; $px++) {
                $rgb = imagecolorat($canvas, $px, $py);
                $r   = ($rgb >> 16) & 0xFF;
                $g   = ($rgb >> 8) & 0xFF;
                $b   = $rgb & 0xFF;

                $lum = $blueWeighted
                    ? (int) round(($b * 0.65) + ($g * 0.25) + ($r * 0.10))
                    : (int) round(($r * 0.299) + ($g * 0.587) + ($b * 0.114));

                $val = $lum > 118 ? max(0, (int) round((215 - $lum) * 1.4)) : 255;
                $val = max(0, min(255, $val));
                imagesetpixel($canvas, $px, $py, ($val << 16) | ($val << 8) | $val);
            }
        }

        return $this->saveTempPng($canvas);
    }

    private function renderFilteredCrop(
        GdImage $source,
        int $x,
        int $y,
        int $cropWidth,
        int $cropHeight,
        int $scale,
        bool $negate,
        int $contrast,
    ): string {
        $canvas = $this->upscaleCrop($source, $x, $y, $cropWidth, $cropHeight, $scale);
        imagefilter($canvas, IMG_FILTER_GRAYSCALE);
        if ($negate) {
            imagefilter($canvas, IMG_FILTER_NEGATE);
        }
        imagefilter($canvas, IMG_FILTER_CONTRAST, $contrast);

        return $this->saveTempPng($canvas);
    }

    private function renderThresholdCrop(
        GdImage $source,
        int $x,
        int $y,
        int $cropWidth,
        int $cropHeight,
        int $scale,
        int $thresh,
        bool $soft,
    ): string {
        $canvas = $this->upscaleCrop($source, $x, $y, $cropWidth, $cropHeight, $scale);
        $upW    = imagesx($canvas);
        $upH    = imagesy($canvas);

        for ($py = 0; $py < $upH; $py++) {
            for ($px = 0; $px < $upW; $px++) {
                $rgb = imagecolorat($canvas, $px, $py);
                $r   = ($rgb >> 16) & 0xFF;
                $g   = ($rgb >> 8) & 0xFF;
                $b   = $rgb & 0xFF;

                // Weight R+G so gold/orange MVP rows preserve luminance equal to white text.
                $lum = (int) round(($r * 0.40) + ($g * 0.45) + ($b * 0.15));
                if ($soft) {
                    $val = $lum > $thresh ? max(0, (int) round((215 - $lum) * 1.5)) : 255;
                } else {
                    $val = $lum > $thresh ? 0 : 255;
                }
                $val = max(0, min(255, $val));
                imagesetpixel($canvas, $px, $py, ($val << 16) | ($val << 8) | $val);
            }
        }

        return $this->saveTempPng($canvas);
    }

    private function upscaleCrop(GdImage $source, int $x, int $y, int $cropWidth, int $cropHeight, int $scale): GdImage
    {
        $maxW   = imagesx($source);
        $maxH   = imagesy($source);
        $safeX  = max(0, min($maxW - 1, $x));
        $safeY  = max(0, min($maxH - 1, $y));
        $safeW  = max(1, min($maxW - $safeX, $cropWidth));
        $safeH  = max(1, min($maxH - $safeY, $cropHeight));

        $crop = imagecrop($source, ['x' => $safeX, 'y' => $safeY, 'width' => $safeW, 'height' => $safeH]);
        if ($crop === false) {
            throw new RuntimeException('Unable to crop scoreboard region from image.');
        }

        $upWidth  = $safeW * $scale;
        $upHeight = $safeH * $scale;
        $canvas   = imagecreatetruecolor($upWidth, $upHeight);
        if ($canvas === false) {
            imagedestroy($crop);
            throw new RuntimeException('Unable to allocate temporary OCR image buffer.');
        }

        imagecopyresampled($canvas, $crop, 0, 0, 0, 0, $upWidth, $upHeight, $safeW, $safeH);
        imagedestroy($crop);

        return $canvas;
    }

    private function saveTempPng(GdImage $canvas): string
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'tournax_ocr_') . '.png';
        imagepng($canvas, $tempPath);
        imagedestroy($canvas);

        return $tempPath;
    }

    private function loadGdImage(string $path): GdImage
    {
        $info = @getimagesize($path);
        $mime = is_array($info) ? ($info['mime'] ?? '') : '';

        $image = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png'  => @imagecreatefrompng($path),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default      => false,
        };

        if (! $image instanceof GdImage) {
            throw new RuntimeException('Unsupported or unreadable screenshot image format.');
        }

        return $image;
    }
}
