<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\EnlaceContrasena;
use App\Models\User;
use App\Support\Correo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class ContrasenaController extends Controller
{
    private const CADUCADO = 'Este enlace ya se usó, caducó o fue sustituido por otro más reciente.';

    public function olvidada()
    {
        return view('auth.olvidada', ['conCorreo' => Correo::configurado()]);
    }

    public function enviar(Request $request)
    {
        $correo = $request->validate(
            ['correo_electronico' => ['required', 'string', 'email', 'max:100']],
            ['required' => 'Escribe tu correo electrónico.', '*' => 'El correo electrónico no es válido.'],
        )['correo_electronico'];

        if (Correo::configurado()) {
            // Se envía después de responder: el tiempo de espera no delata si la cuenta existe
            app()->terminating(fn () => rescue(fn () => Password::sendResetLink(
                ['correo_electronico' => $correo, 'estado' => 1],
                function (User $usuario, string $token) {
                    Mail::to($usuario->correo_electronico)
                        ->send(new EnlaceContrasena($usuario, Correo::enlaceContrasena($usuario, $token), olvidada: true));
                },
            )));
        }

        return back()->with('status', 'Si ese correo pertenece a una cuenta activa, recibirás un enlace en unos minutos. Revisa también la carpeta de spam.');
    }

    public function formulario(Request $request, string $token)
    {
        $correo = $request->query('correo');
        $usuario = is_string($correo) ? Password::getUser(['correo_electronico' => $correo, 'estado' => 1]) : null;

        return view('auth.restablecer', [
            'token' => $token,
            'correo' => $correo,
            'error' => $usuario && Password::tokenExists($usuario, $token) ? null : self::CADUCADO,
            'conCorreo' => Correo::configurado(),
        ]);
    }

    public function guardar(Request $request)
    {
        $datos = $request->validate([
            'token' => ['required', 'string'],
            'correo_electronico' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ], [
            'password.required' => 'Escribe tu nueva contraseña.',
            'password.min' => 'La contraseña debe tener al menos :min caracteres.',
            'password.max' => 'La contraseña admite como máximo :max caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            '*' => self::CADUCADO,
        ]);

        $resultado = Password::reset($datos + ['estado' => 1], function (User $usuario, string $password) {
            $usuario->password = $password;
            $usuario->setRememberToken(Str::random(60)); // cierra las sesiones recordadas
            $usuario->save();
        });

        if ($resultado !== Password::PASSWORD_RESET) {
            return back()->withErrors(['token' => self::CADUCADO]);
        }

        // Si había otra cuenta abierta en este navegador, se cierra para entrar con la nueva
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Tu contraseña está lista. Ya puedes iniciar sesión.');
    }
}
