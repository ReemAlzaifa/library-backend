<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $lang = substr((string) $request->header('Accept-Language', 'en'), 0, 2);
        App::setLocale(in_array($lang, ['ar', 'en'], true) ? $lang : 'en');

        return $next($request);
    }
}