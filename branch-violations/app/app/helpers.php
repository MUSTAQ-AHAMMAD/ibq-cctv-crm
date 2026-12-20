<?php

use Illuminate\Support\HtmlString;

if (! function_exists('t')) {
    /** Inline bilingual text: t('عربي', 'English'). Fine for MVP; move to lang files when strings stabilise. */
    function t(string $ar, string $en): string
    {
        return app()->getLocale() === 'ar' ? $ar : $en;
    }
}

if (! function_exists('icon')) {
    function icon(string $name, int $size = 18): HtmlString
    {
        static $paths;
        $paths ??= require app_path('Support/icons.php');

        return new HtmlString(sprintf(
            '<svg class="ic" width="%d" height="%d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="%s"/></svg>',
            $size, $size, e($paths[$name] ?? '')
        ));
    }
}
