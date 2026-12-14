<?php

namespace App\Modules\Identity\Http;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->route('locale');
        app()->setLocale(in_array($locale, ['fa', 'en'], true) ? $locale : 'fa');

        return $next($request);
    }
}
