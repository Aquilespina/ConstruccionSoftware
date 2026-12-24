<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

abstract class PanelController extends Controller
{
    protected function validar(Request $request, array $reglas, array $nombres = []): array
    {
        return $request->validate($reglas, [
            'required' => 'El campo :attribute es obligatorio.',
            'required_with' => 'Indica también :attribute.',
            'in' => 'El valor de :attribute no es válido.',
            'date' => 'La fecha de :attribute no es válida.',
            'date_format' => 'El formato de :attribute no es válido.',
            'numeric' => 'El campo :attribute debe ser un número.',
            'integer' => 'El campo :attribute debe ser un número entero.',
            'email' => 'El correo electrónico no es válido.',
            'unique' => 'Ya existe un registro con ese :attribute.',
            'not_in' => 'El campo :attribute no puede ser cero.',
            'after' => 'El campo :attribute debe ser posterior a la apertura.',
            'after_or_equal' => 'La fecha final no puede ser anterior a la inicial.',
            'before_or_equal' => 'La fecha no puede ser futura.',
            'max.string' => 'El campo :attribute admite como máximo :max caracteres.',
            'max.numeric' => 'El campo :attribute no puede ser mayor que :max.',
            'min.numeric' => 'El campo :attribute no puede ser menor que :min.',
        ], $nombres);
    }
}
