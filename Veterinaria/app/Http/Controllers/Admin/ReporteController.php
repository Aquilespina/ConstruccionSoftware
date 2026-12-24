<?php

namespace App\Http\Controllers\Admin;

use App\Models\Admin\Producto;
use App\Models\Cita\Cita;
use App\Models\Profesional;
use App\Models\User;
use App\Support\LibroFinanciero;
use App\Support\SimpleXlsxExporter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReporteController extends PanelController
{
    public function descargar(Request $request, string $reporte)
    {
        $periodo = $this->validar($request, [
            'desde' => 'required|date_format:Y-m-d',
            'hasta' => 'required|date_format:Y-m-d|after_or_equal:desde',
        ], ['desde' => 'inicio', 'hasta' => 'fin']);
        $desde = Carbon::parse($periodo['desde']);
        $hasta = Carbon::parse($periodo['hasta']);

        [$encabezados, $filas] = match ($reporte) {
            'consultas' => $this->citas($desde, $hasta),
            'procedimientos' => $this->citas($desde, $hasta, ['Cirugía', 'Estética', 'Urgencia']),
            'financiero' => $this->financiero($desde, $hasta),
            'medicos' => $this->medicos($desde, $hasta),
            'inventario' => $this->inventario(),
            'usuarios' => $this->usuarios(),
            'mascotas' => $this->mascotas(),
        };

        $sinPeriodo = in_array($reporte, ['inventario', 'usuarios', 'mascotas'], true);
        $nombre = $reporte.'_'.($sinPeriodo ? now()->toDateString() : "{$periodo['desde']}_{$periodo['hasta']}").'.xlsx';

        return SimpleXlsxExporter::download($nombre, $encabezados, $filas, ucfirst($reporte));
    }

    // Con $tipos: solo los procedimientos ya realizados
    private function citas(Carbon $desde, Carbon $hasta, ?array $tipos = null): array
    {
        $citas = Cita::with(['mascota.propietario', 'profesional'])
            ->whereDate('fecha', '>=', $desde->toDateString())
            ->whereDate('fecha', '<=', $hasta->toDateString())
            ->when($tipos, fn ($q) => $q->whereIn('tipo_cita', $tipos)->where('estado', 'Completada'))
            ->orderBy('fecha')->orderBy('horario')->get();

        return [
            ['Fecha', 'Hora', 'Mascota', 'Propietario', 'Profesional', 'Tipo', 'Servicio', 'Tarifa', 'Estado'],
            $citas->map(fn (Cita $c) => [
                $c->fecha->format('Y-m-d'), substr((string) $c->horario, 0, 5), $c->mascota?->nombre, $c->mascota?->propietario?->nombre,
                $c->profesional?->nombre, $c->tipo_cita, $c->tipo_servicio, (float) $c->tarifa, $c->estado,
            ])->all(),
        ];
    }

    private function financiero(Carbon $desde, Carbon $hasta): array
    {
        $libro = LibroFinanciero::entre($desde, $hasta);
        $totales = LibroFinanciero::totales($libro);

        return [
            ['Fecha', 'Concepto', 'Categoría', 'Tipo', 'Monto', 'Registrado por'],
            $libro->map(fn ($m) => [$m['fecha'], $m['concepto'], $m['categoria'], ucfirst($m['tipo']), $m['monto'], $m['registrado_por']])
                ->concat([
                    [],
                    ['', 'Total de ingresos', '', '', $totales['ingresos']],
                    ['', 'Total de gastos', '', '', $totales['gastos']],
                    ['', 'Balance', '', '', $totales['balance']],
                ])->all(),
        ];
    }

    private function medicos(Carbon $desde, Carbon $hasta): array
    {
        $citas = Cita::whereDate('fecha', '>=', $desde->toDateString())
            ->whereDate('fecha', '<=', $hasta->toDateString())->get()->groupBy('rfc_profesional');

        return [
            ['Profesional', 'Especialidad', 'Estado', 'Citas', 'Completadas', 'Programadas', 'Canceladas', 'Tarifas de completadas'],
            Profesional::orderBy('nombre')->get()->map(function (Profesional $p) use ($citas) {
                $propias = $citas->get($p->rfc, collect());

                return [
                    $p->nombre, $p->especialidad, $p->activo ? 'Activo' : 'Inactivo', $propias->count(),
                    $propias->where('estado', 'Completada')->count(), $propias->where('estado', 'Programada')->count(),
                    $propias->where('estado', 'Cancelada')->count(), (float) $propias->where('estado', 'Completada')->sum('tarifa'),
                ];
            })->all(),
        ];
    }

    private function inventario(): array
    {
        return [
            ['Producto', 'Categoría', 'Stock', 'Stock mínimo', 'Precio unitario', 'Valor en stock', 'Situación'],
            Producto::orderBy('nombre')->get()->map(fn (Producto $p) => [
                $p->nombre, $p->categoria, $p->stock, $p->stock_minimo, $p->precio, round($p->stock * $p->precio, 2),
                ! $p->activo ? 'Inactivo' : ($p->stock <= $p->stock_minimo ? 'Stock bajo' : 'Disponible'),
            ])->all(),
        ];
    }

    private function usuarios(): array
    {
        $mascotas = DB::table('mascota')->whereNotNull('registrado_por')
            ->selectRaw('registrado_por, COUNT(*) as total')->groupBy('registrado_por')->pluck('total', 'registrado_por');

        return [
            ['Usuario', 'Correo', 'Rol', 'Estado', 'Fecha de registro', 'Mascotas registradas'],
            User::orderBy('nombre_usuario')->get()->map(fn (User $u) => [
                $u->nombre_usuario, $u->correo_electronico, ucfirst((string) $u->tipo_permiso), ucfirst($u->estado),
                $u->created_at?->format('Y-m-d'), (int) ($mascotas[$u->id_usuario] ?? 0),
            ])->all(),
        ];
    }

    private function mascotas(): array
    {
        return [
            ['Mascota', 'Especie', 'Raza', 'Propietario', 'Fecha de registro', 'Registrada por', 'Estado'],
            RegistroMascotasController::listado()->map(fn ($m) => [
                $m['nombre'], $m['especie'], $m['raza'], $m['propietario'], $m['fecha_registro'], $m['registrado_por'] ?? 'Sin registro',
                $m['estado'] === 'activo' ? 'Activa' : 'Inactiva',
            ])->all(),
        ];
    }
}
