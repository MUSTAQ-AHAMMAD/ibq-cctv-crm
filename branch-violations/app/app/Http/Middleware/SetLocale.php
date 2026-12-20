<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        app()->setLocale(in_array($l = $request->session()->get('lang'), ['ar', 'en'], true) ? $l : 'ar');

        return $next($request);
    }
}
