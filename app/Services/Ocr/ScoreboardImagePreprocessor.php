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
            // Wide landscape scoreboard uses 2 side-by-side columns; portrait/tight crops use single column.
            if ($width > ($height * 1.35)) {
                return [
                    'left'  => $this->renderEnhancedColumn($source, (int) round($width * 0.02), 0, (int) round($width * 0.43), $height, false),
                    'right' => $this->renderEnhancedColumn($source, (int) round($width * 0.44), 0, (int) round($width * 0.42), $height, true),
                ];
            }

            return [
                'full' => $this->renderEnhancedColumn($source, 0, 0, $width, $height, true),
            ];
        } finally {
            imagedestroy($source);
        }
    }

    private function renderEnhancedColumn(
        GdImage $source,
        int $x,
        int $y,
        int $cropWidth,
        int $cropHeight,
        bool $blueWeighted,
    ): string {
        $crop = imagecrop($source, [
            'x'      => max(0, $x),
            'y'      => max(0, $y),
            'width'  => max(1, $cropWidth),
            'height' => max(1, $cropHeight),
        ]);

        if ($crop === false) {
            throw new RuntimeException('Unable to crop scoreboard column from image.');
        }

        $scale    = 3;
        $upWidth  = $cropWidth * $scale;
        $upHeight = $cropHeight * $scale;
        $canvas   = imagecreatetruecolor($upWidth, $upHeight);

        if ($canvas === false) {
            imagedestroy($crop);
            throw new RuntimeException('Unable to allocate temporary OCR image buffer.');
        }

        imagecopyresampled($canvas, $crop, 0, 0, 0, 0, $upWidth, $upHeight, $cropWidth, $cropHeight);
        imagedestroy($crop);

        for ($py = 0; $py < $upHeight; $py++) {
            for ($px = 0; $px < $upWidth; $px++) {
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

