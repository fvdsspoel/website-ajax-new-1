<?php

namespace App\Support;

/**
 * All colours from config/colours.php as one list: board colours (plywood or particle board) and HPL.
 * Used by the Colours page and the colour step of "Design your space";
 * the value a visitor picks is the ERP code, so sales sees exactly which board.
 */
class BoardColours
{
    /** @return array<string, array{code:string,name:string,finish:string,hex:string,group:string,image?:string}> keyed by code */
    public static function all(): array
    {
        $out = [];
        foreach (config('colours') as $group => $list) {
            foreach ($list as $c) {
                $out[$c['code']] = $c + ['group' => $group];
            }
        }

        return $out;
    }

    /** English text for the CRM, e.g. "Cedar — melamine, wood (MP.Y2146)" or "Golden Teak — HPL, wood (HPL.9066)". */
    public static function describe(string $code): ?string
    {
        $c = self::all()[$code] ?? null;
        if (! $c) {
            return null;
        }
        $group = $c['group'] === 'hpl' ? 'HPL' : 'melamine';
        $finish = trans('site.colours.finishes.'.$c['finish'], [], 'en');

        return $c['name'].' — '.$group.', '.strtolower($finish).' ('.$c['code'].')';
    }

    /**
     * (20 December 2026) What a drawing needs to paint a board in this colour: its colours (a wood decor has several,
     * its 'hex' is a CSS gradient), the main one, and whether it is a wood decor or high-gloss.
     *
     * @return array{colors: list<string>, main: string, wood: bool, gloss: bool}|null
     */
    public static function swatch(?string $code): ?array
    {
        $c = $code ? (self::all()[$code] ?? null) : null;
        if (! $c) {
            return null;
        }
        preg_match_all('/#[0-9a-fA-F]{6}/', (string) $c['hex'], $m);
        $colors = $m[0] ?: ['#d8c7ad'];

        return ['colors' => $colors, 'main' => $colors[0], 'wood' => $c['finish'] === 'wood', 'gloss' => $c['finish'] === 'gloss'];
    }

    /**
     * (20 December 2026) The real photo of this board (copied from the ERP: public/images/boards/{code}.webp|jpg|png).
     * Path relative to public/, or null when there is none.
     */
    public static function photo(?string $code): ?string
    {
        if (! $code) {
            return null;
        }
        $safe = preg_replace('/[^A-Za-z0-9.-]/', '_', $code);
        // (20 December 2026) the supplier's own scan first (Monco invoice/catalogue, public/images/boards-supplier — in git)
        if (is_file(public_path("images/boards-supplier/{$safe}.jpg"))) {
            return "images/boards-supplier/{$safe}.jpg";
        }
        // then the cleaned ERP photo (no reflections: php artisan boards:clean)
        if (is_file(public_path("images/boards/clean/{$safe}.jpg"))) {
            return "images/boards/clean/{$safe}.jpg";
        }
        foreach (['webp', 'jpg', 'jpeg', 'png'] as $ext) {
            if (is_file(public_path("images/boards/{$safe}.{$ext}"))) {
                return "images/boards/{$safe}.{$ext}";
            }
        }

        return null;
    }

    /**
     * (20 December 2026) The board photo as a small JPEG data URI, to lay on the doors of a drawing (in the SVG itself,
     * so the PNG for the e-mail has it too). Made once and kept in storage/app/board-tex. Null: no photo / no GD.
     */
    public static function texture(?string $code): ?string
    {
        $rel = self::photo($code);
        if (! $rel) {
            return null;
        }
        $src = public_path($rel);
        $dir = storage_path('app/board-tex');
        $out = $dir.'/'.md5($rel.filemtime($src)).'.jpg';
        if (! is_file($out)) {
            try {
                $im = @imagecreatefromstring((string) file_get_contents($src));
                if (! $im) {
                    return null;
                }
                $w = imagesx($im);
                $h = imagesy($im);
                $nw = min(360, $w);
                $nh = max(1, (int) round($h * $nw / $w));
                $t = imagecreatetruecolor($nw, $nh);
                imagecopyresampled($t, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
                @mkdir($dir, 0775, true);
                imagejpeg($t, $out, 82);
                imagedestroy($t);
                imagedestroy($im);
            } catch (\Throwable $e) {
                report($e);

                return null;
            }
        }

        return is_file($out) ? 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents($out)) : null;
    }
}
