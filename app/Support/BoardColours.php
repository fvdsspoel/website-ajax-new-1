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
}
