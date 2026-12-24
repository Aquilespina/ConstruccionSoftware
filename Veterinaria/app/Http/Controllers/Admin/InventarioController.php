<?php

namespace App\Http\Controllers\Admin;

use App\Models\Admin\Producto;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InventarioController extends PanelController
{
    public function index()
    {
        return response()->json(Producto::orderByDesc('activo')->orderBy('nombre')->get());
    }

    public function store(Request $request)
    {
        Producto::create($this->datos($request) + $this->validar($request, [
            'stock' => 'required|integer|min:0|max:1000000',
        ]) + ['activo' => true]);

        return response()->json(['message' => 'Producto registrado correctamente'], 201);
    }

    // El stock no se edita aquí: solo cambia con entradas y salidas
    public function update(Request $request, string $id)
    {
        $producto = Producto::findOrFail($id);
        $producto->update($this->datos($request, $producto));

        return response()->json(['message' => 'Producto actualizado correctamente']);
    }

    public function ajustarStock(Request $request, string $id)
    {
        $producto = Producto::findOrFail($id);
        $cantidad = (int) $this->validar($request, [
            'cantidad' => 'required|integer|not_in:0|min:-1000000|max:1000000',
        ])['cantidad'];

        // Una sola sentencia: dos salidas simultáneas no pueden dejar el stock negativo
        $cambiado = Producto::whereKey($id)->whereRaw('stock + ? >= 0', [$cantidad])->increment('stock', $cantidad);
        if (! $cambiado) {
            throw ValidationException::withMessages(['cantidad' => "Solo hay {$producto->stock} unidades de {$producto->nombre}."]);
        }

        return response()->json(['message' => $cantidad > 0 ? 'Entrada registrada correctamente' : 'Salida registrada correctamente']);
    }

    public function cambiarEstado(Request $request, string $id)
    {
        $estado = $this->validar($request, ['estado' => 'required|in:activo,inactivo'])['estado'];
        Producto::findOrFail($id)->update(['activo' => $estado === 'activo']);

        return response()->json(['message' => $estado === 'activo' ? 'Producto activado' : 'Producto desactivado']);
    }

    private function datos(Request $request, ?Producto $producto = null): array
    {
        return $this->validar($request, [
            'nombre' => ['required', 'string', 'max:120', Rule::unique('producto', 'nombre')->ignore($producto?->id_producto, 'id_producto')],
            'categoria' => 'required|string|max:60',
            'stock_minimo' => 'required|integer|min:0|max:1000000',
            'precio' => 'required|numeric|min:0|max:99999999',
        ], ['categoria' => 'categoría', 'stock_minimo' => 'stock mínimo']);
    }
}
