<?php

namespace App\Http\Controllers\Admin;

use App\Models\Mascota\Mascota;
use App\Models\Propietario\Propietario;
use Illuminate\Support\Collection;

class RegistroMascotasController extends PanelController
{
    public function index()
    {
        return response()->json([
            'mascotas' => self::listado(),
            'propietarios' => Propietario::orderBy('nombre')->get(['id_propietario', 'nombre']),
        ]);
    }

    public static function listado(): Collection
    {
        return Mascota::with(['propietario', 'registradaPor'])->orderByDesc('id_mascota')->get()
            ->map(fn (Mascota $m) => [
                'id_mascota' => $m->id_mascota,
                'nombre' => $m->nombre,
                'especie' => $m->especie,
                'raza' => $m->raza,
                'propietario' => $m->propietario?->nombre,
                'fecha_registro' => $m->fecha_registro,
                'estado' => $m->estado,
                'registrado_por' => $m->registradaPor?->nombre_usuario,
                'rol' => $m->registradaPor?->tipo_permiso,
            ]);
    }
}
