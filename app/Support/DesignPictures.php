<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/**
 * Pictures for the "Which style do you like?" step of the design selector,
 * one per room type × style.
 * By default every tile is a clean drawing of that piece of furniture in that style
 * (same look for every room — owner's choice, 21 Nov 2026). A picture uploaded in the
 * back office (public/uploads/design/{set}-{style}.jpg) replaces the drawing.
 * Uploads live outside git, so a deploy (git reset) never removes them.
 */
class DesignPictures
{
    /** Room types as shown to staff; the design.js room → set map uses the same keys. */
    public const SETS = [
        'kitchen' => 'Kitchen',
        'wardrobe' => 'Wardrobe / closet',
        'living' => 'TV wall / living',
        'bedroom' => 'Bedroom',
        'office' => 'Office / commercial',
        'bath' => 'Vanity / powder room',
        'whole' => 'Whole house / condo',
        'other' => 'Something else',
    ];

    public const STYLES = ['handleless', 'handles', 'wood', 'dark', 'gloss', 'twotone'];

    public static function dir(): string
    {
        return public_path('uploads/design');
    }

    public static function uploadedFile(string $set, string $style): ?string
    {
        $f = self::dir()."/{$set}-{$style}.jpg";

        return is_file($f) ? $f : null;
    }

    /** Sample photo shipped with the website (AI-made general picture, approved by the owner 21 Nov 2026). */
    public static function bundledFile(string $set, string $style): ?string
    {
        $f = public_path("images/design/styles/{$set}-{$style}.webp");

        return is_file($f) ? $f : null;
    }

    /**
     * The layout each room's general sample photos show (the first photos, 21 Nov 2026). Photos of another layout are
     * images/design/styles/{set}-{layout}-{style}.webp; while a layout has none, the room's general photos are shown.
     */
    public const DEFAULT_LAYOUT = ['kitchen' => 'straight', 'wardrobe' => 'hinged', 'living' => 'wall', 'bedroom' => 'headboard',
        'office' => 'exec', 'bath' => 'mirror_cab', 'whole' => 'br1', 'other' => 'single'];

    /** Sample photo of one layout of a room in one style (null: none — the room's general photo is used). */
    public static function layoutUrl(string $set, string $layout, string $style): ?string
    {
        $f = public_path("images/design/styles/{$set}-{$layout}-{$style}.webp");

        return is_file($f) ? asset("images/design/styles/{$set}-{$layout}-{$style}.webp").'?v='.filemtime($f) : null;
    }

    /** Photo of the layout tile in step 2 (null: the floor-plan drawing). */
    public static function layoutTileUrl(string $set, string $layout): ?string
    {
        $f = public_path("images/design/layouts/{$set}-{$layout}.webp");

        return is_file($f) ? asset("images/design/layouts/{$set}-{$layout}.webp").'?v='.filemtime($f) : null;
    }

    /** URL of the picture for this tile: an uploaded photo first, then the sample photo; null → the drawing. */
    public static function url(string $set, string $style): ?string
    {
        if ($f = self::uploadedFile($set, $style)) {
            return asset("uploads/design/{$set}-{$style}.jpg").'?v='.filemtime($f);
        }
        if ($f = self::bundledFile($set, $style)) {
            return asset("images/design/styles/{$set}-{$style}.webp").'?v='.filemtime($f);
        }

        return null;
    }

    /**
     * (20 December 2026) A picture of this room in this style that every e-mail app shows (JPG, full address), for the
     * design e-mail: the uploaded photo first, then the JPG copy of the sample photo. No style: the first one there is.
     */
    public static function emailUrl(string $set, ?string $style): ?string
    {
        foreach ($style ? [$style] : self::STYLES as $st) {
            if ($f = self::uploadedFile($set, $st)) {
                return asset("uploads/design/{$set}-{$st}.jpg").'?v='.filemtime($f);
            }
            if (is_file($f = public_path("images/design/email/{$set}-{$st}.jpg"))) {
                return asset("images/design/email/{$set}-{$st}.jpg").'?v='.filemtime($f);
            }
        }

        return null;
    }

    /** (20 December 2026) This server can turn a drawing into a PNG (for e-mail apps, which do not show SVG). */
    public static function canPng(): bool
    {
        return class_exists(\Imagick::class) && (bool) config('services.design_png', true);
    }

    /** The drawing as a PNG file, made once and kept (storage/app/public/design-png/{key}.png); null when it fails. */
    public static function png(string $svg, string $key): ?string
    {
        $dir = storage_path('app/design-png');
        $file = $dir.'/'.$key.'.png';
        if (is_file($file)) {
            return $file;
        }
        if (! self::canPng()) {
            return null;
        }
        try {
            @mkdir($dir, 0775, true);
            $im = new \Imagick;
            $im->setBackgroundColor(new \ImagickPixel('white'));
            $im->readImageBlob($svg);
            $im->setImageFormat('png');
            $im->writeImage($file);
            $im->clear();

            return is_file($file) ? $file : null;
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /** Where the current picture comes from: upload | sample | sketch. */
    public static function source(string $set, string $style): string
    {
        return self::uploadedFile($set, $style) ? 'upload' : (self::bundledFile($set, $style) ? 'sample' : 'sketch');
    }

    /** Save an upload as a 4:3 JPEG (max 1200 px wide); falls back to the original file if GD is missing. */
    public static function store(string $set, string $style, UploadedFile $file): void
    {
        if (! is_dir(self::dir())) {
            mkdir(self::dir(), 0755, true);
        }
        $target = self::dir()."/{$set}-{$style}.jpg";

        $src = function_exists('imagecreatefromstring') ? @imagecreatefromstring(file_get_contents($file->getRealPath())) : false;
        if (! $src) {
            $file->move(self::dir(), "{$set}-{$style}.jpg");

            return;
        }
        // Phone photos: respect the camera's rotation.
        if (function_exists('exif_read_data') && in_array(strtolower($file->getClientOriginalExtension()), ['jpg', 'jpeg'])) {
            $o = @exif_read_data($file->getRealPath())['Orientation'] ?? 1;
            $src = match ((int) $o) { 3 => imagerotate($src, 180, 0), 6 => imagerotate($src, -90, 0), 8 => imagerotate($src, 90, 0), default => $src };
        }
        $w = imagesx($src);
        $h = imagesy($src);
        // Centre-crop to 4:3 like the tiles on the website.
        if ($w / $h > 4 / 3) {
            $cw = (int) round($h * 4 / 3); $ch = $h; $cx = (int) (($w - $cw) / 2); $cy = 0;
        } else {
            $cw = $w; $ch = (int) round($w * 3 / 4); $cx = 0; $cy = (int) (($h - $ch) / 2);
        }
        $ow = min(1200, $cw);
        $oh = (int) round($ow * 3 / 4);
        $out = imagecreatetruecolor($ow, $oh);
        imagecopyresampled($out, $src, 0, 0, $cx, $cy, $ow, $oh, $cw, $ch);
        imagejpeg($out, $target, 85);
        imagedestroy($out);
        imagedestroy($src);
    }

    public static function remove(string $set, string $style): void
    {
        if ($f = self::uploadedFile($set, $style)) {
            @unlink($f);
        }
    }
}
