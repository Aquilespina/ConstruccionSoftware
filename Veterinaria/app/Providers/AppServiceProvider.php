<?php

namespace App\Providers;

use App\Support\Clinica;
use Illuminate\Support\Facades\View;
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
        View::composer([
            'auth.login', 'dash.admin', 'dash.recepcion',
            'honorarios.pdf', 'honorarios.reporte-pdf', 'hospitalizaciones.reporte-diario-pdf',
        ], fn ($vista) => $vista->with('clinica', Clinica::datos()));
    }
}
