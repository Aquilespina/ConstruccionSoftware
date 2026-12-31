<?php

namespace App\Providers;

use App\Mail\AppsScriptTransport;
use App\Support\Clinica;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Mail::extend('apps_script', fn () => new AppsScriptTransport(
            (string) config('services.apps_script.url'),
            (string) config('services.apps_script.clave'),
        ));

        // El segundo límite evita que alguien agote el cupo diario de Gmail con una misma cuenta
        RateLimiter::for('contrasena', function (Request $request) {
            $correo = $request->input('correo_electronico');
            $aviso = fn () => back()->withErrors(['correo_electronico' => 'Demasiados intentos. Espera un poco y vuelve a probar.']);

            return [
                Limit::perMinute(6)->by('ip:'.$request->ip())->response($aviso),
                Limit::perHour(10)->by('correo:'.Str::lower(is_string($correo) ? $correo : ''))->response($aviso),
            ];
        });

        // Las secciones de clínica existen en /recepcion y en /admin: para el administrador
        // todos los enlaces salen ya en /admin (mascotas y el buscador tienen los suyos aparte)
        URL::formatPathUsing(fn (string $path) => strtolower((string) request()->user()?->tipo_permiso) === 'administrador'
            ? preg_replace('#^/recepcion(?=/|$)(?!/(mascotas|buscar))#', '/admin', $path)
            : $path);

        View::composer([
            'auth.login', 'auth.plantilla', 'dash.admin', 'dash.recepcion',
            'honorarios.pdf', 'honorarios.reporte-pdf', 'hospitalizaciones.reporte-diario-pdf',
        ], fn ($vista) => $vista->with('clinica', Clinica::datos()));
    }
}
