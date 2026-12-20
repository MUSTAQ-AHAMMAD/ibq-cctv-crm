<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/** Tiny dependency-free SVG charts matching the design mockups. */
class Charts
{
    /** @param array<int,array{v:int|float,c:string}> $segs */
    public static function donut(array $segs, string $center, string $sub): HtmlString
    {
        $r = 44; $C = 2 * M_PI * $r; $tot = max(1, array_sum(array_column($segs, 'v'))); $off = 0;
        $o = '<svg viewBox="0 0 120 120" width="150" height="150"><circle cx="60" cy="60" r="'.$r.'" fill="none" stroke="#eef1ef" stroke-width="13"/>';
        foreach ($segs as $s) {
            $l = $s['v'] / $tot * $C;
            if ($l <= 0) { continue; }
            $o .= sprintf('<circle cx="60" cy="60" r="%d" fill="none" stroke="%s" stroke-width="13" stroke-dasharray="%.2f %.2f" stroke-dashoffset="%.2f" transform="rotate(-90 60 60)"/>', $r, e($s['c']), max(0, $l - 2), $C, -$off);
            $off += $l;
        }
        $o .= '<text x="60" y="58" text-anchor="middle" font-size="22" font-weight="700" fill="#101814">'.e($center).'</text><text x="60" y="74" text-anchor="middle" font-size="9.5" fill="#66756e">'.e($sub).'</text></svg>';

        return new HtmlString($o);
    }

    /** @param int[] $data */
    public static function area(array $data, string $color = '#1f7a5a', int $w = 620, int $h = 230): HtmlString
    {
        $n = count($data);
        if ($n < 2) { return new HtmlString(''); }
        $mx = max(1, max($data)) * 1.15;
        $px = fn ($i) => 34 + $i * ($w - 48) / ($n - 1);
        $py = fn ($v) => $h - 28 - $v / $mx * ($h - 48);
        $o = '<svg viewBox="0 0 '.$w.' '.$h.'" width="100%" style="direction:ltr"><defs><linearGradient id="ga" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="'.$color.'" stop-opacity=".25"/><stop offset="1" stop-color="'.$color.'" stop-opacity="0"/></linearGradient></defs>';
        for ($k = 0; $k < 5; $k++) {
            $y = 20 + $k * ($h - 48) / 4;
            $o .= sprintf('<line x1="34" x2="%d" y1="%.1f" y2="%.1f" stroke="#e8ece9"/><text x="0" y="%.1f" font-size="10.5" fill="#8a9690">%d</text>', $w - 14, $y, $y, $y + 4, round($mx * (1 - $k / 4)));
        }
        $line = '';
        foreach ($data as $i => $v) { $line .= ($i ? 'L' : 'M').sprintf('%.1f %.1f', $px($i), $py($v)).' '; }
        $o .= sprintf('<path d="%sL%.1f %d L%.1f %d Z" fill="url(#ga)"/><path d="%s" fill="none" stroke="%s" stroke-width="2.4" stroke-linejoin="round" stroke-linecap="round"/></svg>', $line, $px($n - 1), $h - 28, $px(0), $h - 28, $line, $color);

        return new HtmlString($o);
    }
}
