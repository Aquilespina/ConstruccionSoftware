<?php

namespace App\Providers;

use App\Support\Clinica;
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
        // Las secciones de clínica existen en /recepcion y en /admin: para el administrador
        // todos los enlaces salen ya en /admin (mascotas y el buscador tienen los suyos aparte)
        URL::formatPathUsing(fn (string $path) => strtolower((string) request()->user()?->tipo_permiso) === 'administrador'
            ? preg_replace('#^/recepcion(?=/|$)(?!/(mascotas|buscar))#', '/admin', $path)
            : $path);

        View::composer([
            'auth.login', 'dash.admin', 'dash.recepcion',
            'honorarios.pdf', 'honorarios.reporte-pdf', 'hospitalizaciones.reporte-diario-pdf',
        ], fn ($vista) => $vista->with('clinica', Clinica::datos()));
    }
}
