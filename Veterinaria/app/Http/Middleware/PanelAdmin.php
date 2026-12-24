<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Las páginas de /recepcion que abre un administrador se muestran en /admin.
 */
class PanelAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $esPagina = $request->isMethod('GET') && ! $request->ajax() && ! $request->expectsJson();

        if (! $esPagina || strtolower((string) $request->user()?->tipo_permiso) !== 'administrador') {
            return $next($request);
        }

        $seccion = Str::after($request->path(), 'recepcion');
        if ($seccion === '/buscar' || Str::startsWith($seccion, '/mascotas/')) {
            return $next($request);
        }

        // Los avisos «guardado correctamente» deben sobrevivir a esta redirección
        $request->session()->reflash();
        $consulta = $request->getQueryString() ? '?'.$request->getQueryString() : '';

        return redirect($seccion === '/mascotas' ? "/admin{$consulta}#mascotas" : "/admin{$seccion}{$consulta}");
    }
}
