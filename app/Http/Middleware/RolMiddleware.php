<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RolMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next,
                       string ...$roles): Response
    {
    $usuario = $request->user();
 
    if (! $usuario || ! $usuario->tieneRol(...$roles)) {
        abort(403, 'No tienes permiso para realizar esta acción.');
    }
 
    return $next($request);
    }

}
