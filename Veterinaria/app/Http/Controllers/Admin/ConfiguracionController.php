<?php

namespace App\Http\Controllers\Admin;

use App\Support\Clinica;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConfiguracionController extends PanelController
{
    public function update(Request $request)
    {
        $datos = $this->validar($request, [
            'nombre' => 'required|string|max:80',
            'telefono' => 'nullable|string|max:30',
            'correo' => 'nullable|email|max:100',
            'direccion' => 'nullable|string|max:200',
            'hora_apertura' => 'nullable|required_with:hora_cierre|date_format:H:i',
            'hora_cierre' => 'nullable|required_with:hora_apertura|date_format:H:i|after:hora_apertura',
            'duracion_cita' => 'nullable|integer|min:5|max:480',
            'dias_trabajo' => 'nullable|array',
            'dias_trabajo.*' => 'integer|in:1,2,3,4,5,6,7',
        ], [
            'telefono' => 'teléfono', 'direccion' => 'dirección', 'hora_apertura' => 'hora de apertura',
            'hora_cierre' => 'hora de cierre', 'duracion_cita' => 'duración de las citas', 'dias_trabajo.*' => 'días de atención',
        ]);

        $datos['dias_trabajo'] = implode(',', $datos['dias_trabajo'] ?? []);
        $filas = [];
        foreach (array_keys(Clinica::PREDETERMINADOS) as $clave) {
            $filas[] = ['clave' => $clave, 'valor' => $datos[$clave] ?? null];
        }
        DB::table('configuracion')->upsert($filas, ['clave'], ['valor']);

        return response()->json(['message' => 'Configuración guardada correctamente']);
    }
}
