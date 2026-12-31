<?php

namespace App\Http\Controllers\Usuario;

use App\Http\Controllers\Controller;
use App\Mail\EnlaceContrasena;
use App\Models\User;
use App\Support\Correo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UsuarioController extends Controller
{
    public function index(Request $request)
    {
        if (! $request->expectsJson()) {
            return redirect()->route('admin.home');
        }

        return response()->json(User::orderBy('nombre_usuario')->get());
    }

    public function show(string $id_usuario)
    {
        return response()->json(User::findOrFail($id_usuario));
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);
        $this->protegerAdministradores($datos['estado'], $datos['tipo_permiso']);

        // Sin contraseña nadie puede entrar hasta que la persona cree la suya con un enlace
        $datos['password'] = $datos['password'] ?? Str::random(60);

        $usuario = new User($datos);
        $usuario->created_at = now();
        $usuario->save();

        return response()->json([
            'message' => 'Usuario creado correctamente',
            'usuario' => $usuario,
        ], 201);
    }

    public function update(Request $request, string $id_usuario)
    {
        $usuario = User::findOrFail($id_usuario);
        $datos = $this->validar($request, $usuario);

        $this->protegerCuentaPropia($usuario, $datos['estado'], $datos['tipo_permiso']);
        $this->protegerAdministradores($datos['estado'], $datos['tipo_permiso']);

        // Sin contraseña nueva se conserva la actual
        if (empty($datos['password'])) {
            unset($datos['password']);
        }

        // Los enlaces pendientes dejan de servir si cambia el correo o la contraseña
        if (isset($datos['password']) || $datos['correo_electronico'] !== $usuario->correo_electronico) {
            Password::deleteToken($usuario);
        }

        $usuario->fill($datos);
        if (isset($datos['password']) || $datos['estado'] === 'inactivo') {
            $this->olvidarSesionesRecordadas($usuario);
        }
        $usuario->save();

        return response()->json([
            'message' => 'Usuario actualizado correctamente',
            'usuario' => $usuario,
        ]);
    }

    /**
     * Activa o desactiva una cuenta. No se borran usuarios para conservar el historial.
     */
    public function cambiarEstado(Request $request, string $id_usuario)
    {
        $usuario = User::findOrFail($id_usuario);
        $estado = $request->validate(['estado' => 'required|in:activo,inactivo'])['estado'];

        $this->protegerCuentaPropia($usuario, $estado, $usuario->tipo_permiso);
        $this->protegerAdministradores($estado, $usuario->tipo_permiso);

        $usuario->estado = $estado;
        if ($estado === 'inactivo') {
            $this->olvidarSesionesRecordadas($usuario);
        }
        $usuario->save();

        return response()->json([
            'message' => $estado === 'activo' ? 'Usuario activado correctamente' : 'Usuario desactivado correctamente',
            'usuario' => $usuario,
        ]);
    }

    /**
     * Genera un enlace para que la persona elija su contraseña. La actual sigue valiendo hasta que lo use.
     */
    public function enlaceContrasena(Request $request, string $id_usuario)
    {
        $usuario = User::findOrFail($id_usuario);
        $enviar = $request->boolean('enviar');

        if ($usuario->estado !== 'activo') {
            throw ValidationException::withMessages(['estado' => 'Activa la cuenta antes de crear el enlace.']);
        }
        if ($enviar && ! Correo::configurado()) {
            throw ValidationException::withMessages(['enviar' => 'El envío por correo no está configurado. Copia el enlace.']);
        }

        $enlace = Correo::enlaceContrasena($usuario);

        if ($enviar) {
            try {
                Mail::to($usuario->correo_electronico)->send(new EnlaceContrasena($usuario, $enlace));

                return response()->json(['message' => "Enlace enviado a {$usuario->correo_electronico}", 'enviado' => true]);
            } catch (\Throwable $error) {
                report($error);
            }
        }

        return response()->json([
            'message' => $enviar ? 'No se pudo enviar el correo. Copia el enlace y compártelo tú.' : 'Enlace creado',
            'enviado' => false,
            'enlace' => $enlace,
        ]);
    }

    private function validar(Request $request, ?User $usuario = null): array
    {
        $unico = fn (string $columna) => Rule::unique('usuario', $columna)->ignore($usuario?->id_usuario, 'id_usuario');

        return $request->validate([
            'correo_electronico' => ['required', 'email', 'max:100', $unico('correo_electronico')],
            'nombre_usuario' => ['required', 'string', 'max:100', $unico('nombre_usuario')],
            'password' => ['nullable', 'required_with:password_confirmation', 'string', 'min:8', 'confirmed'],
            'tipo_permiso' => ['required', 'in:administrador,medico,recepcionista'],
            'estado' => ['required', 'in:activo,inactivo'],
        ], [
            'required' => 'El campo :attribute es obligatorio.',
            'email' => 'El correo electrónico no es válido.',
            'unique' => 'Ya existe un usuario con ese :attribute.',
            'max' => 'El campo :attribute admite como máximo :max caracteres.',
            'password.required_with' => 'Escribe la contraseña en los dos campos.',
            'password.min' => 'La contraseña debe tener al menos :min caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ], [
            'correo_electronico' => 'correo electrónico',
            'nombre_usuario' => 'nombre de usuario',
            'password' => 'contraseña',
            'tipo_permiso' => 'rol',
        ]);
    }

    /**
     * Quien administra no puede quitarse el acceso: así siempre queda al menos un administrador activo.
     */
    private function protegerCuentaPropia(User $usuario, string $estado, ?string $rol): void
    {
        if ($usuario->is(Auth::user()) && ($estado !== 'activo' || $rol !== 'administrador')) {
            throw ValidationException::withMessages([
                'estado' => 'No puedes desactivar tu propia cuenta ni quitarte el rol de administrador.',
            ]);
        }
    }

    /**
     * Una cuenta con rol Administrador no se desactiva: antes hay que cambiarle el rol.
     */
    private function protegerAdministradores(string $estado, ?string $rol): void
    {
        if ($rol === 'administrador' && $estado !== 'activo') {
            throw ValidationException::withMessages([
                'estado' => 'Una cuenta con rol Administrador no se puede desactivar.',
            ]);
        }
    }

    private function olvidarSesionesRecordadas(User $usuario): void
    {
        $usuario->setRememberToken(Str::random(60));
    }
}
