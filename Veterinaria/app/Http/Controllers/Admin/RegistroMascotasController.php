<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RegistroMascotasController extends PanelController
{
    public function index()
    {
        return response()->json(self::listado());
    }

    public static function listado(): Collection
    {
        return DB::table('mascota as m')
            ->leftJoin('propietario as p', 'p.id_propietario', '=', 'm.id_propietario')
            ->leftJoin('usuario as u', 'u.id_usuario', '=', 'm.registrado_por')
            ->orderByDesc('m.id_mascota')
            ->get(['m.id_mascota', 'm.nombre', 'm.especie', 'm.raza', 'm.fecha_registro', 'm.estado',
                'p.nombre as propietario', 'u.nombre_usuario as registrado_por', 'u.tipo_permiso as rol']);
    }
}
