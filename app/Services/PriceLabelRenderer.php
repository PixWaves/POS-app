<?php

namespace App\Services;

use App\Models\PriceLabel;
use RuntimeException;

class PriceLabelRenderer
{
    public const LAYOUT_VERSION = 2;

    public const DPI = 203;

    public const WIDTH_DOTS = 384;

    public const HEIGHT_DOTS = 240;

    public function payload(PriceLabel $label, ?string $imageUrl = null): array
    {
        return [
            'id' => $label->id,
            'model_no' => $label->model_no,
            'mrp' => (float) $label->mrp,
            'offer_type' => $label->offer_type,
            'offer_value' => (float) $label->offer_value,
            'offer_price' => (float) $label->offer_price,
            'heading' => $label->heading,
            'subheading' => $label->subheading,
            'branch' => $label->relationLoaded('branch') && $label->branch
                ? ['id' => $label->branch->id, 'name' => $label->branch->name]
                : ['id' => $label->branch_id],
            'paper' => [
                'layout_version' => self::LAYOUT_VERSION,
                'width_mm' => $label->width_mm,
                'height_mm' => $label->height_mm,
                'dpi' => self::DPI,
                'width_dots' => self::WIDTH_DOTS,
                'height_dots' => self::HEIGHT_DOTS,
                'mode' => 'monochrome_raster',
            ],
            'image_url' => $imageUrl,
            'print_count' => $label->print_count,
            'last_printed_at' => $label->last_printed_at?->toIso8601String(),
            'created_at' => $label->created_at?->toIso8601String(),
        ];
    }

    public function renderPng(PriceLabel $label): string
    {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('The GD PHP extension is required to render price labels.');
        }

        $image = imagecreatetruecolor(self::WIDTH_DOTS, self::HEIGHT_DOTS);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        imagefilledrectangle($image, 0, 0, self::WIDTH_DOTS, self::HEIGHT_DOTS, $white);

        $regularFont = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf');
        $boldFont = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf');

        if (! is_file($regularFont) || ! is_file($boldFont)) {
            imagedestroy($image);
            throw new RuntimeException('The label fonts are unavailable.');
        }

        $logoRendered = $this->renderLogo($image);

        if (! $logoRendered) {
            $this->centerFitted($image, mb_strtoupper($label->heading), 8, 372, 29, 15, $boldFont, $black);

            if (filled($label->subheading)) {
                $this->centerSpacedFitted(
                    $image,
                    mb_strtoupper($label->subheading),
                    51,
                    360,
                    15,
                    10,
                    3,
                    $boldFont,
                    $black,
                );
            }
        }

        imagefilledrectangle($image, 0, 94, self::WIDTH_DOTS - 1, 97, $black);

        $this->row($image, 'MODEL NO', $label->model_no, 132, $boldFont, $regularFont, $black);
        $this->row($image, 'MRP', 'Rs. '.$this->money($label->mrp), 172, $boldFont, $regularFont, $black);
        $this->row($image, 'OFFER PRICE', 'Rs. '.$this->money($label->offer_price), 212, $boldFont, $boldFont, $black);

        ob_start();
        imagepng($image, null, 9);
        $png = (string) ob_get_clean();
        imagedestroy($image);

        return $png;
    }

    private function renderLogo($destination): bool
    {
        $logoPath = public_path('assets/img/print/ngp-logo.png');
        if (! is_file($logoPath)) {
            return false;
        }

        $logo = @imagecreatefrompng($logoPath);
        if ($logo === false) {
            return false;
        }

        $sourceWidth = imagesx($logo);
        $sourceHeight = imagesy($logo);
        $left = $sourceWidth;
        $top = $sourceHeight;
        $right = -1;
        $bottom = -1;

        for ($y = 0; $y < $sourceHeight; $y++) {
            for ($x = 0; $x < $sourceWidth; $x++) {
                $color = imagecolorat($logo, $x, $y);
                $alpha = ($color >> 24) & 0x7F;
                $red = ($color >> 16) & 0xFF;
                $green = ($color >> 8) & 0xFF;
                $blue = $color & 0xFF;

                if ($alpha < 120 && ($red < 245 || $green < 245 || $blue < 245)) {
                    $left = min($left, $x);
                    $top = min($top, $y);
                    $right = max($right, $x);
                    $bottom = max($bottom, $y);
                }
            }
        }

        if ($right < $left || $bottom < $top) {
            imagedestroy($logo);

            return false;
        }

        $left = max(0, $left - 2);
        $top = max(0, $top - 2);
        $right = min($sourceWidth - 1, $right + 2);
        $bottom = min($sourceHeight - 1, $bottom + 2);
        $croppedWidth = $right - $left + 1;
        $croppedHeight = $bottom - $top + 1;
        $scale = min(350 / $croppedWidth, 78 / $croppedHeight);
        $renderedWidth = max(1, (int) round($croppedWidth * $scale));
        $renderedHeight = max(1, (int) round($croppedHeight * $scale));
        $destinationX = (int) round((self::WIDTH_DOTS - $renderedWidth) / 2);
        $destinationY = (int) round((94 - $renderedHeight) / 2);

        imagecopyresampled(
            $destination,
            $logo,
            $destinationX,
            $destinationY,
            $left,
            $top,
            $renderedWidth,
            $renderedHeight,
            $croppedWidth,
            $croppedHeight,
        );
        imagedestroy($logo);

        return true;
    }

    private function row($image, string $label, string $value, int $baseline, string $labelFont, string $valueFont, int $color): void
    {
        $labelSize = 17;
        $valueSize = 18;
        $labelX = 21;
        $colonX = 164;
        $valueX = 180;

        while ($labelSize > 12 && $this->textWidth($label, $labelSize, $labelFont) > $colonX - $labelX - 9) {
            $labelSize--;
        }

        imagettftext($image, $labelSize, 0, $labelX, $baseline, $color, $labelFont, $label);
        imagettftext($image, $labelSize, 0, $colonX, $baseline, $color, $labelFont, ':');

        while ($valueSize > 11 && $this->textWidth($value, $valueSize, $valueFont) > self::WIDTH_DOTS - $valueX - 8) {
            $valueSize--;
        }

        imagettftext($image, $valueSize, 0, $valueX, $baseline, $color, $valueFont, $value);
    }

    private function centerFitted($image, string $text, int $top, int $maxWidth, int $startSize, int $minSize, string $font, int $color): void
    {
        $size = $startSize;
        while ($size > $minSize && $this->textWidth($text, $size, $font) > $maxWidth) {
            $size--;
        }

        $box = imagettfbbox($size, 0, $font, $text);
        $width = $box[2] - $box[0];
        $height = $box[1] - $box[7];
        $x = (int) ((self::WIDTH_DOTS - $width) / 2);
        imagettftext($image, $size, 0, $x, $top + $height, $color, $font, $text);
    }

    private function centerSpacedFitted(
        $image,
        string $text,
        int $top,
        int $maxWidth,
        int $startSize,
        int $minSize,
        int $spacing,
        string $font,
        int $color,
    ): void {
        $characters = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
        $size = $startSize;

        do {
            $width = array_sum(array_map(fn ($char) => $this->textWidth($char, $size, $font), $characters))
                + max(0, count($characters) - 1) * $spacing;
            if ($width <= $maxWidth || $size <= $minSize) {
                break;
            }
            $size--;
        } while (true);

        $x = (int) ((self::WIDTH_DOTS - $width) / 2);
        $box = imagettfbbox($size, 0, $font, 'Ag');
        $height = $box[1] - $box[7];

        foreach ($characters as $character) {
            imagettftext($image, $size, 0, $x, $top + $height, $color, $font, $character);
            $x += $this->textWidth($character, $size, $font) + $spacing;
        }
    }

    private function textWidth(string $text, int $size, string $font): int
    {
        $box = imagettfbbox($size, 0, $font, $text);

        return (int) ($box[2] - $box[0]);
    }

    private function money($amount): string
    {
        $number = (float) $amount;

        return number_format($number, fmod($number, 1.0) === 0.0 ? 0 : 2);
    }
}
