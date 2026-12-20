<?php

namespace App\Support;

/**
 * (20 December 2026) The board photos in the ERP are phone pictures: light reflections, a grey or blue cast, light
 * falling from one side. For the design drawing we keep the grain but take out the uneven light (flat-field: the
 * photo divided by a very blurred copy of itself) and give it back the board's own colour (the median of the light
 * map, which a bright reflection does not move). Result: public/images/boards/clean/{file}.jpg.
 */
class BoardPhotoCleaner
{
    public static function cleanDir(): string
    {
        return public_path('images/boards/clean');
    }

    /** Clean one photo; returns the path of the clean JPEG or null. */
    public static function clean(string $src, int $width = 360): ?string
    {
        if (! class_exists(\Imagick::class) || ! is_file($src)) {
            return null;
        }
        @mkdir(self::cleanDir(), 0775, true);
        $out = self::cleanDir().'/'.pathinfo($src, PATHINFO_FILENAME).'.jpg';
        $img = new \Imagick($src);
        $img->setImageColorspace(\Imagick::COLORSPACE_SRGB);
        if (method_exists($img, "autoOrientImage")) {
            $img->autoOrientImage();
        }
        $w = $img->getImageWidth();
        $h = $img->getImageHeight();
        // keep the middle (the edges of a phone photo are the worst: table, shadow, glare)
        $img->cropImage((int) ($w * .84), (int) ($h * .84), (int) ($w * .08), (int) ($h * .08));
        $img->setImagePage(0, 0, 0, 0);
        $img->resizeImage($width, (int) round($img->getImageHeight() * $width / max(1, $img->getImageWidth())), \Imagick::FILTER_LANCZOS, 1);
        $W = $img->getImageWidth();
        $H = $img->getImageHeight();

        // the light: the photo shrunk to 6 x 8 and blown up again (smooth)
        $light = clone $img;
        $light->resizeImage(6, 8, \Imagick::FILTER_BOX, 1);
        $px = [];
        foreach ($light->getPixelIterator() as $row) {
            foreach ($row as $p) {
                $c = $p->getColor();
                $px[] = [$c['r'], $c['g'], $c['b'], .299 * $c['r'] + .587 * $c['g'] + .114 * $c['b']];
            }
        }
        usort($px, fn ($a, $b) => $a[3] <=> $b[3]);
        // the board's colour: median of the light map, a little to the dark side (reflections are bright)
        $med = $px[(int) floor(count($px) * .42)];
        $light->resizeImage($W, $H, \Imagick::FILTER_GAUSSIAN, 1);

        // photo / light  →  flat, around white
        $img->compositeImage($light, (defined("Imagick::COMPOSITE_DIVIDESRC") ? \Imagick::COMPOSITE_DIVIDESRC : 55), 0, 0);
        // a clearer grain: stretch around the middle (x' = 1.8x - 0.8), the average colour stays the same
        $q = \Imagick::getQuantum();
        $img->evaluateImage(\Imagick::EVALUATE_MULTIPLY, 1.8);
        $img->evaluateImage(\Imagick::EVALUATE_SUBTRACT, 0.8 * $q);
        $grain = clone $img;
        $tint = new \Imagick;
        $tint->newImage($W, $H, new \ImagickPixel(sprintf('rgb(%d,%d,%d)', $med[0], $med[1], $med[2])));
        $tint->compositeImage($grain, \Imagick::COMPOSITE_MULTIPLY, 0, 0);
        $tint->setImageFormat('jpg');
        $tint->setImageCompressionQuality(84);
        $tint->writeImage($out);
        foreach ([$img, $light, $grain, $tint] as $i) {
            $i->clear();
        }

        return is_file($out) ? $out : null;
    }
}
