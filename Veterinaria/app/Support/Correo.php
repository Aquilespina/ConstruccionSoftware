<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Password;

class Correo
{
    /**
     * Con «log» no sale ningún correo: no se debe decir que se envió.
     */
    public static function configurado(): bool
    {
        return match (config('mail.default')) {
            null, 'log' => false,
            'apps_script' => filled(config('services.apps_script.url')) && filled(config('services.apps_script.clave')),
            default => true,
        };
    }

    /**
     * El dominio sale de APP_URL y no de la petición: así nadie puede falsificarlo con una cabecera.
     */
    public static function enlaceContrasena(User $usuario, ?string $token = null): string
    {
        return rtrim(config('app.url'), '/').route('password.reset', [
            'token' => $token ?? Password::createToken($usuario),
            'correo' => $usuario->correo_electronico,
        ], false);
    }
}
