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

    // Cifras de las gráficas del módulo Reportes para el período elegido
    public function resumen(Request $request)
    {
        $periodo = $this->validar($request, [
            'desde' => 'required|date_format:Y-m-d',
            'hasta' => 'required|date_format:Y-m-d|after_or_equal:desde',
        ], ['desde' => 'inicio', 'hasta' => 'fin']);
        $desde = Carbon::parse($periodo['desde']);
        $hasta = Carbon::parse($periodo['hasta']);

        $citas = Cita::with('profesional')
            ->whereDate('fecha', '>=', $desde->toDateString())
            ->whereDate('fecha', '<=', $hasta->toDateString())
            ->where('estado', '!=', 'Cancelada')->get();
        $porDia = $citas->groupBy(fn (Cita $c) => $c->fecha->dayOfWeekIso);
        $libro = LibroFinanciero::entre($desde, $hasta);

        // Siempre los últimos cinco meses, para que haya con qué comparar
        $inicioMeses = $hasta->copy()->startOfMonth()->subMonthsNoOverflow(4);
        $libroMeses = LibroFinanciero::entre($inicioMeses, $hasta->copy()->endOfMonth())->groupBy(fn ($m) => substr($m['fecha'], 0, 7));

        $productos = Producto::where('activo', 1)->get();

        return response()->json([
            'consultas' => [
                'total' => $citas->count(),
                'dias' => collect(['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'])->map(fn ($dia, $i) => [
                    'dia' => $dia,
                    'general' => $porDia->get($i + 1, collect())->where('tipo_cita', '!=', 'Urgencia')->count(),
                    'urgencias' => $porDia->get($i + 1, collect())->where('tipo_cita', 'Urgencia')->count(),
                ]),
            ],
            'finanzas' => LibroFinanciero::totales($libro) + [
                'meses' => collect(range(0, 4))->map(function ($n) use ($inicioMeses, $libroMeses) {
                    $mes = $inicioMeses->copy()->addMonthsNoOverflow($n);

                    return ['mes' => ucfirst($mes->locale('es')->isoFormat('MMM'))]
                        + LibroFinanciero::totales($libroMeses->get($mes->format('Y-m'), collect()));
                }),
            ],
            'usuarios' => User::get()->groupBy(fn (User $u) => $u->estado === 'activo' ? ucfirst((string) $u->tipo_permiso) : 'Inactivos')->map->count(),
            'inventario' => [
                'alertas' => $productos->filter(fn ($p) => $p->stock <= $p->stock_minimo)->count(),
                // Primero los que están más cerca de agotarse
                'productos' => $productos->sortBy(fn ($p) => $p->stock / max(1, $p->stock_minimo))->take(5)
                    ->map->only(['nombre', 'stock', 'stock_minimo'])->values(),
            ],
            'medicos' => $citas->where('estado', 'Completada')->countBy(fn (Cita $c) => $c->profesional?->nombre ?? 'Sin profesional')->sortDesc()->take(5),
            'procedimientos' => $citas->where('estado', 'Completada')->countBy(fn (Cita $c) => $c->tipo_cita ?? 'Consulta')->sortDesc(),
        ]);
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
