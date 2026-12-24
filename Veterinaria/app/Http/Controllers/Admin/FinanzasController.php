<?php

namespace App\Http\Controllers\Admin;

use App\Models\Admin\Movimiento;
use App\Support\LibroFinanciero;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FinanzasController extends PanelController
{
    public function index(Request $request)
    {
        $mes = $this->validar($request, ['mes' => 'nullable|date_format:Y-m'])['mes'] ?? now()->format('Y-m');
        $inicio = Carbon::createFromFormat('Y-m-d', "$mes-01")->startOfDay();
        $libro = LibroFinanciero::entre($inicio, $inicio->copy()->endOfMonth());

        return response()->json(['totales' => LibroFinanciero::totales($libro), 'movimientos' => $libro]);
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request, [
            'tipo' => 'required|in:ingreso,gasto',
            'fecha' => 'required|date_format:Y-m-d|before_or_equal:today',
            'concepto' => 'required|string|max:150',
            'categoria' => 'required|string|max:60',
            'monto' => 'required|numeric|min:0.01|max:99999999',
        ], ['categoria' => 'categoría']);

        Movimiento::create($datos + ['registrado_por' => Auth::id()]);

        return response()->json(['message' => 'Movimiento registrado correctamente'], 201);
    }

    public function destroy(string $id)
    {
        Movimiento::findOrFail($id)->delete();

        return response()->json(['message' => 'Movimiento eliminado correctamente']);
    }
}
