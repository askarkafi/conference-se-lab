<?php

namespace App\Modules\Identity\Http;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureRestoredData
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(config('app.restore_pending'),503);
        return $next($request);
    }
}
