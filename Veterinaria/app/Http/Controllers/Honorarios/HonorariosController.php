<?php

namespace App\Http\Controllers\Honorarios;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\Mascota\Mascota;
use Barryvdh\DomPDF\Facade\Pdf;

class HonorariosController extends Controller
{
    // Topes de las columnas DECIMAL(8,2) y DECIMAL(10,2)
    private const IMPORTE_MAXIMO = 999999.99;

    private const TOTAL_MAXIMO = 99999999.99;

    public function index()
    {
        $honorarios = $this->consulta()
            ->select(
                'h.*', 'm.nombre as mascota_nombre', 'm.especie',
                'p.nombre as propietario_nombre', 'p.telefono as propietario_telefono',
                'hosp.fecha_ingreso as hospitalizacion_fecha'
            )
            ->orderByDesc('h.fecha_ingreso')
            ->get();

        return view('dash.recepcion.honorarios', [
            'honorarios' => $honorarios,
            'indicadores' => [
                'pendiente' => (float) $honorarios->sum('saldo_pendiente'),
                'porCobrar' => $honorarios->where('saldo_pendiente', '>', 0)->count(),
                'cobradoMes' => (float) DB::table('pago_honorario')
                    ->whereBetween('fecha_pago', [now()->startOfMonth(), now()->endOfMonth()])->sum('monto'),
                'parciales' => (float) $honorarios->where('estado', 'Parcial')->sum('total_pagado'),
                'enProceso' => $honorarios->where('estado', 'Parcial')->count(),
            ],
            'mascotas' => Mascota::getMascotasConPropietarios(),
            'hospitalizaciones' => $this->getHospitalizacionesActivas(),
        ]);
    }

    public function store(Request $request)
    {
        [$cabecera, $detalles] = $this->validarHonorario($request);

        $id = DB::transaction(function () use ($cabecera, $detalles) {
            $id = DB::table('honorario')->insertGetId($cabecera + [
                'total_pagado' => 0,
                'saldo_pendiente' => $cabecera['subtotal'],
                'estado' => 'Pendiente',
            ], 'id_honorario');
            $this->guardarDetalles($id, $detalles);

            return $id;
        });

        return $this->responder($request, 'Honorario registrado correctamente', ['id_honorario' => $id]);
    }

    public function show(string $id)
    {
        $honorario = $this->buscar($id);
        if (! $honorario) {
            return redirect()->route('honorarios.honorarios.index')->with('error', 'Honorario no encontrado');
        }

        return view('honorarios.show', $this->estadoDeCuenta($honorario) + [
            'mascotas' => Mascota::getMascotasConPropietarios(),
            'hospitalizaciones' => $this->getHospitalizacionesActivas(),
        ]);
    }

    // Se edita en un modal: devuelve los datos para rellenarlo
    public function edit(Request $request, string $id)
    {
        if (! $this->esAjax($request)) {
            return redirect()->route('honorarios.honorarios.show', $id);
        }

        $honorario = $this->buscar($id);

        return $honorario
            ? response()->json(['success' => true, 'honorario' => $honorario, 'detalles' => $this->detalles($id)])
            : $this->noEncontrado();
    }

    public function update(Request $request, string $id)
    {
        [$cabecera, $detalles] = $this->validarHonorario($request);

        DB::transaction(function () use ($id, $cabecera, $detalles) {
            abort_if(! DB::table('honorario')->where('id_honorario', $id)->lockForUpdate()->first(), 404, 'Honorario no encontrado');

            $pagado = round((float) DB::table('pago_honorario')->where('id_honorario', $id)->sum('monto'), 2);
            if ($cabecera['subtotal'] < $pagado) {
                throw ValidationException::withMessages([
                    'detalles' => 'El total no puede ser menor que lo ya pagado ($'.number_format($pagado, 2).').',
                ]);
            }

            DB::table('honorario')->where('id_honorario', $id)->update($cabecera);
            DB::table('detalle_honorario')->where('id_honorario', $id)->delete();
            $this->guardarDetalles((int) $id, $detalles);
            $this->actualizarSaldos($id, $cabecera['subtotal']);
        });

        return $this->responder($request, 'Honorario actualizado correctamente');
    }

    /**
     * Registrar pago de honorario
     */
    public function registrarPago(Request $request, string $id)
    {
        $datos = $request->validate([
            'monto' => 'required|numeric|min:0.01|max:99999999.99|decimal:0,2',
            'tipo_pago' => 'required|in:Efectivo,Tarjeta,Transferencia',
            'notas' => 'nullable|string|max:500',
        ], [
            'monto.required' => 'El monto es obligatorio.',
            'monto.numeric' => 'El monto debe ser un valor numérico.',
            'monto.min' => 'El monto debe ser mayor a 0.',
            'monto.max' => 'El monto excede el valor máximo permitido.',
            'monto.decimal' => 'El monto admite máximo 2 decimales.',
            'tipo_pago.required' => 'Debe seleccionar un tipo de pago.',
            'tipo_pago.in' => 'El tipo de pago seleccionado no es válido.',
            'notas.max' => 'Las notas no pueden exceder 500 caracteres.',
        ]);

        $resultado = DB::transaction(function () use ($id, $datos) {
            // Con la fila bloqueada, dos pagos simultáneos no pueden superar el saldo
            $honorario = DB::table('honorario')->where('id_honorario', $id)->lockForUpdate()->first();
            abort_if(! $honorario, 404, 'Honorario no encontrado');

            if (round((float) $datos['monto'], 2) > round((float) $honorario->saldo_pendiente, 2)) {
                throw ValidationException::withMessages([
                    'monto' => 'El monto no puede ser mayor que el saldo pendiente ($'.number_format((float) $honorario->saldo_pendiente, 2).').',
                ]);
            }

            $pagoId = DB::table('pago_honorario')->insertGetId([
                'id_honorario' => $id,
                'monto' => $datos['monto'],
                'metodo_pago' => strtolower($datos['tipo_pago']),
                'observaciones' => $datos['notas'] ?? null,
                'fecha_pago' => now(),
            ], 'id_pago');

            return ['pago_id' => $pagoId] + $this->actualizarSaldos($id, (float) $honorario->subtotal, $datos['tipo_pago']);
        });

        return $this->responder($request, 'Pago registrado correctamente', ['data' => $resultado]);
    }

    /**
     * Obtener información de un honorario para el modal de pago
     */
    public function getInfoPago(string $id)
    {
        $honorario = $this->buscar($id);
        if (! $honorario) {
            return $this->noEncontrado();
        }

        return response()->json([
            'success' => true,
            'honorario' => $honorario,
            'detalles' => $this->estadoDeCuenta($honorario)['detallesConEstado']->map(fn ($d) => (array) $d + [
                'estado_calculado' => $d->estado_pago,
                'porcentaje_pagado' => $d->importe > 0 ? $d->monto_pagado / $d->importe * 100 : 0,
            ]),
        ]);
    }

    /**
     * Generar PDF del honorario. Solo lee: descargarlo no cambia ningún importe.
     */
    public function generarPDF(string $id)
    {
        $honorario = $this->buscar($id);
        if (! $honorario) {
            return redirect()->route('honorarios.honorarios.index')->with('error', 'Honorario no encontrado');
        }

        return Pdf::loadView('honorarios.pdf', $this->estadoDeCuenta($honorario))
            ->download("honorario_{$id}_".now()->format('Y-m-d').'.pdf');
    }

    private function consulta()
    {
        return DB::table('honorario as h')
            ->join('mascota as m', 'h.id_mascota', '=', 'm.id_mascota')
            ->join('propietario as p', 'm.id_propietario', '=', 'p.id_propietario')
            ->leftJoin('hospitalizacion as hosp', 'h.id_hospitalizacion', '=', 'hosp.id_hospitalizacion');
    }

    private function buscar(string $id): ?object
    {
        return $this->consulta()->where('h.id_honorario', $id)->select(
            'h.*', 'm.nombre as mascota_nombre', 'm.especie', 'm.raza', 'm.años as edad',
            'p.nombre as propietario_nombre', 'p.telefono as propietario_telefono', 'p.direccion as propietario_direccion',
            'hosp.fecha_ingreso as hospitalizacion_fecha'
        )->first();
    }

    private function detalles(string $id): Collection
    {
        return DB::table('detalle_honorario')->where('id_honorario', $id)->orderBy('id_detalle')->get();
    }

    private function esAjax(Request $request): bool
    {
        return $request->ajax() || $request->expectsJson();
    }

    private function noEncontrado()
    {
        return response()->json(['success' => false, 'message' => 'Honorario no encontrado'], 404);
    }

    private function responder(Request $request, string $mensaje, array $extra = [])
    {
        return $this->esAjax($request)
            ? response()->json(['success' => true, 'message' => $mensaje] + $extra)
            : redirect()->route('honorarios.honorarios.index')->with('success', $mensaje);
    }

    /**
     * Devuelve [datos del honorario, conceptos con su importe].
     */
    private function validarHonorario(Request $request): array
    {
        $datos = $request->validate([
            'id_mascota' => 'required|exists:mascota,id_mascota',
            'id_hospitalizacion' => 'nullable|exists:hospitalizacion,id_hospitalizacion',
            'fecha_ingreso' => 'required|date|before_or_equal:today',
            'fecha_corte' => 'nullable|date|after_or_equal:fecha_ingreso|before_or_equal:+2 years',
            'detalles' => 'required|array|min:1',
            'detalles.*.concepto' => ['required', 'string', 'max:200', 'regex:/\S/'],
            'detalles.*.cantidad' => 'required|integer|min:1|max:9999',
            'detalles.*.precio_unitario' => 'required|numeric|min:0.01|max:999999.99|decimal:0,2',
        ], $this->mensajesValidacionHonorario());

        if (! empty($datos['id_hospitalizacion']) && ! DB::table('hospitalizacion')
            ->where('id_hospitalizacion', $datos['id_hospitalizacion'])
            ->where('id_mascota', $datos['id_mascota'])->exists()) {
            throw ValidationException::withMessages(['id_hospitalizacion' => 'Esa hospitalización es de otra mascota.']);
        }

        $detalles = [];
        foreach ($datos['detalles'] as $i => $detalle) {
            $importe = round($detalle['cantidad'] * $detalle['precio_unitario'], 2);
            if ($importe > self::IMPORTE_MAXIMO) {
                throw ValidationException::withMessages(["detalles.$i.precio_unitario" => 'El importe del concepto es demasiado alto.']);
            }
            $detalles[] = [
                'concepto' => trim($detalle['concepto']),
                'cantidad' => $detalle['cantidad'],
                'precio_unitario' => $detalle['precio_unitario'],
                'importe' => $importe,
            ];
        }

        $subtotal = round(array_sum(array_column($detalles, 'importe')), 2);
        if ($subtotal > self::TOTAL_MAXIMO) {
            throw ValidationException::withMessages(['detalles' => 'El total del honorario es demasiado alto.']);
        }

        return [[
            'id_mascota' => $datos['id_mascota'],
            'id_hospitalizacion' => $datos['id_hospitalizacion'] ?? null,
            'fecha_ingreso' => $datos['fecha_ingreso'],
            'fecha_corte' => $datos['fecha_corte'] ?? null,
            'subtotal' => $subtotal,
        ], $detalles];
    }

    private function guardarDetalles(int $id, array $detalles): void
    {
        DB::table('detalle_honorario')->insert(array_map(fn ($d) => ['id_honorario' => $id] + $d, $detalles));
    }

    /**
     * Recalcula saldo, estado y lo cubierto de cada concepto a partir de los pagos registrados.
     */
    private function actualizarSaldos(string $id, float $subtotal, ?string $tipoPago = null): array
    {
        $pagado = round((float) DB::table('pago_honorario')->where('id_honorario', $id)->sum('monto'), 2);
        $saldo = max(0, round($subtotal - $pagado, 2));
        $estado = $saldo <= 0 ? 'Pagado' : ($pagado > 0 ? 'Parcial' : 'Pendiente');

        DB::table('honorario')->where('id_honorario', $id)->update([
            'total_pagado' => $pagado, 'saldo_pendiente' => $saldo, 'estado' => $estado,
        ]);

        foreach ($this->repartir($this->detalles($id), $pagado) as $detalle) {
            $cambios = ['monto_pagado' => $detalle->monto_pagado ?: null];
            if ($tipoPago && $detalle->monto_pagado > (float) $detalle->monto_anterior) {
                $cambios += ['tipo_pago' => $tipoPago, 'fecha_pago' => now()];
            }
            DB::table('detalle_honorario')->where('id_detalle', $detalle->id_detalle)->update($cambios);
        }

        return ['total_pagado' => $pagado, 'nuevo_saldo' => $saldo, 'nuevo_estado' => $estado];
    }

    /**
     * Lo pagado cubre los conceptos en el orden en que se agregaron.
     */
    private function repartir(Collection $detalles, float $pagado): Collection
    {
        return $detalles->map(function ($d) use (&$pagado) {
            $d->monto_anterior = (float) $d->monto_pagado;
            $d->monto_pagado = round(min($pagado, (float) $d->importe), 2);
            $pagado = round($pagado - $d->monto_pagado, 2);
            $d->monto_pagado_calculado = $d->monto_pagado;
            $d->saldo_concepto = round($d->importe - $d->monto_pagado, 2);
            $d->estado_pago = $d->saldo_concepto <= 0 ? 'Pagado' : ($d->monto_pagado > 0 ? 'Parcial' : 'Pendiente');

            return $d;
        });
    }

    /**
     * Datos comunes de la ficha y del PDF.
     */
    private function estadoDeCuenta(object $honorario): array
    {
        $pagos = DB::table('pago_honorario')->where('id_honorario', $honorario->id_honorario)->orderBy('fecha_pago')->get();
        $totalPagadoReal = round((float) $pagos->sum('monto'), 2);

        return [
            'honorario' => $honorario,
            'pagos' => $pagos,
            'totalPagadoReal' => $totalPagadoReal,
            'saldoPendiente' => max(0, round($honorario->subtotal - $totalPagadoReal, 2)),
            'porcentajePagado' => $honorario->subtotal > 0 ? min(100, $totalPagadoReal / $honorario->subtotal * 100) : 0,
            'detallesConEstado' => $this->repartir($this->detalles((string) $honorario->id_honorario), $totalPagadoReal),
        ];
    }

    /**
     * Reporte general de honorarios (vista web)
     */
    public function reporte(Request $request)
    {
        [$desde, $hasta] = $this->periodo($request);

        return view('honorarios.reporte', $this->buildReporteData($desde, $hasta) + compact('desde', 'hasta'));
    }

    private function periodo(Request $request): array
    {
        $datos = $request->validate(['desde' => 'nullable|date', 'hasta' => 'nullable|date|after_or_equal:desde'], [
            'hasta.after_or_equal' => 'La fecha final no puede ser anterior a la inicial.',
        ]);

        return [$datos['desde'] ?? null, $datos['hasta'] ?? null];
    }

    /**
     * Exportar reporte general a PDF
     */
    public function reportePDF(Request $request)
    {
        [$desde, $hasta] = $this->periodo($request);

        // Reutiliza exactamente la misma lógica del método reporte()
        $reporteData = $this->buildReporteData($desde, $hasta);

        $pdf = Pdf::loadView('honorarios.reporte-pdf', array_merge(
            $reporteData,
            ['desde' => $desde, 'hasta' => $hasta]
        ))->setPaper('a4', 'portrait');

        $filename = 'reporte_honorarios_' . date('Y-m-d') . '.pdf';
        return $pdf->download($filename);
    }

    /**
     * Construye los datos del reporte (usado por web y PDF)
     */
    private function buildReporteData(?string $desde, ?string $hasta): array
    {
        $query = DB::table('honorario');
        if ($desde) $query->whereDate('fecha_ingreso', '>=', $desde);
        if ($hasta) $query->whereDate('fecha_ingreso', '<=', $hasta);

        $stats = (object) [
            'total_honorarios'      => (clone $query)->count(),
            'total_subtotal'        => (clone $query)->sum('subtotal'),
            'total_pagado'          => (clone $query)->sum('total_pagado'),
            'total_pendiente'       => (clone $query)->sum('saldo_pendiente'),
            'total_pendiente_count' => (clone $query)->where('estado', 'Pendiente')->count(),
            'total_parcial_count'   => (clone $query)->where('estado', 'Parcial')->count(),
            'total_pagado_count'    => (clone $query)->where('estado', 'Pagado')->count(),
        ];
        $stats->porcentaje_cobranza = $stats->total_subtotal > 0
            ? round($stats->total_pagado / $stats->total_subtotal * 100, 1) : 0;

        $porEstado = (clone $query)
            ->select('estado',
                DB::raw('COUNT(*) as cantidad'),
                DB::raw('SUM(subtotal) as total_subtotal'),
                DB::raw('SUM(total_pagado) as total_pagado'),
                DB::raw('SUM(saldo_pendiente) as total_pendiente'))
            ->groupBy('estado')->get();

        $topDeudores = DB::table('honorario as h')
            ->join('mascota as m', 'h.id_mascota', '=', 'm.id_mascota')
            ->join('propietario as p', 'm.id_propietario', '=', 'p.id_propietario')
            ->where('h.saldo_pendiente', '>', 0)
            ->when($desde, fn($q) => $q->whereDate('h.fecha_ingreso', '>=', $desde))
            ->when($hasta, fn($q) => $q->whereDate('h.fecha_ingreso', '<=', $hasta))
            ->select('p.nombre as propietario', 'p.telefono',
                DB::raw('SUM(h.saldo_pendiente) as total_pendiente'),
                DB::raw('COUNT(*) as num_honorarios'))
            ->groupBy('p.id_propietario', 'p.nombre', 'p.telefono')
            ->orderByDesc('total_pendiente')->limit(10)->get();

        $masAntiguos = DB::table('honorario as h')
            ->join('mascota as m', 'h.id_mascota', '=', 'm.id_mascota')
            ->join('propietario as p', 'm.id_propietario', '=', 'p.id_propietario')
            ->whereIn('h.estado', ['Pendiente', 'Parcial'])
            ->when($desde, fn($q) => $q->whereDate('h.fecha_ingreso', '>=', $desde))
            ->when($hasta, fn($q) => $q->whereDate('h.fecha_ingreso', '<=', $hasta))
            ->select('h.id_honorario', 'h.fecha_ingreso', 'h.subtotal',
                'h.total_pagado', 'h.saldo_pendiente', 'h.estado',
                'm.nombre as mascota_nombre',
                'p.nombre as propietario_nombre', 'p.telefono')
            ->orderBy('h.fecha_ingreso', 'asc')->limit(10)->get();

        $topConceptos = DB::table('detalle_honorario as dh')
            ->join('honorario as h', 'dh.id_honorario', '=', 'h.id_honorario')
            ->when($desde, fn($q) => $q->whereDate('h.fecha_ingreso', '>=', $desde))
            ->when($hasta, fn($q) => $q->whereDate('h.fecha_ingreso', '<=', $hasta))
            ->select('dh.concepto',
                DB::raw('COUNT(*) as veces'),
                DB::raw('SUM(dh.importe) as total_facturado'),
                DB::raw('AVG(dh.precio_unitario) as precio_promedio'))
            ->groupBy('dh.concepto')->orderByDesc('total_facturado')->limit(10)->get();

        $pagosRecientes = DB::table('pago_honorario as ph')
            ->join('honorario as h', 'ph.id_honorario', '=', 'h.id_honorario')
            ->join('mascota as m', 'h.id_mascota', '=', 'm.id_mascota')
            ->join('propietario as p', 'm.id_propietario', '=', 'p.id_propietario')
            ->when($desde, fn($q) => $q->whereDate('ph.fecha_pago', '>=', $desde))
            ->when($hasta, fn($q) => $q->whereDate('ph.fecha_pago', '<=', $hasta))
            ->select('ph.id_pago', 'ph.monto', 'ph.metodo_pago', 'ph.fecha_pago',
                'h.id_honorario', 'm.nombre as mascota_nombre', 'p.nombre as propietario_nombre')
            ->orderByDesc('ph.fecha_pago')->limit(10)->get();

        return compact('stats', 'porEstado', 'topDeudores', 'masAntiguos', 'topConceptos', 'pagosRecientes');
    }

    /**
     * Mensajes de validación personalizados para el alta/edición de honorarios
     */
    private function mensajesValidacionHonorario()
    {
        return [
            'id_mascota.required' => 'Debe seleccionar una mascota.',
            'id_mascota.exists' => 'La mascota seleccionada no existe.',
            'id_hospitalizacion.exists' => 'La hospitalización seleccionada no existe.',
            'fecha_ingreso.required' => 'La fecha de ingreso es obligatoria.',
            'fecha_ingreso.date' => 'La fecha de ingreso no es válida.',
            'fecha_ingreso.before_or_equal' => 'La fecha de ingreso no puede ser futura.',
            'fecha_corte.date' => 'La fecha de corte no es válida.',
            'fecha_corte.after_or_equal' => 'La fecha de corte no puede ser anterior a la fecha de ingreso.',
            'fecha_corte.before_or_equal' => 'La fecha de corte está demasiado lejos: revisa el año.',
            'detalles.required' => 'Debe agregar al menos un concepto.',
            'detalles.min' => 'Debe agregar al menos un concepto.',
            'detalles.*.concepto.required' => 'El concepto es obligatorio.',
            'detalles.*.concepto.max' => 'El concepto no puede exceder 200 caracteres.',
            'detalles.*.concepto.regex' => 'El concepto no puede estar vacío.',
            'detalles.*.cantidad.required' => 'La cantidad es obligatoria.',
            'detalles.*.cantidad.integer' => 'La cantidad debe ser un número entero.',
            'detalles.*.cantidad.min' => 'La cantidad debe ser al menos 1.',
            'detalles.*.cantidad.max' => 'La cantidad no puede exceder 9999.',
            'detalles.*.precio_unitario.required' => 'El precio unitario es obligatorio.',
            'detalles.*.precio_unitario.numeric' => 'El precio unitario debe ser numérico.',
            'detalles.*.precio_unitario.min' => 'El precio unitario debe ser mayor a 0.',
            'detalles.*.precio_unitario.max' => 'El precio unitario excede el valor máximo permitido.',
            'detalles.*.precio_unitario.decimal' => 'El precio unitario admite máximo 2 decimales.',
        ];
    }

    /**
     * Obtener hospitalizaciones activas para el formulario
     */
    private function getHospitalizacionesActivas()
    {
        return DB::table('hospitalizacion as h')
            ->join('mascota as m', 'h.id_mascota', '=', 'm.id_mascota')
            ->join('propietario as p', 'm.id_propietario', '=', 'p.id_propietario')
            ->whereIn('h.estado', ['Internado', 'Tratamiento'])
            ->select(
                'h.id_hospitalizacion',
                'h.id_mascota',
                'h.fecha_ingreso',
                'm.nombre as mascota_nombre',
                'p.nombre as propietario_nombre'
            )
            ->get();
    }

    /**
     * Conceptos para autocompletar: los ya cobrados, con su último precio, y los habituales
     */
    public function getConceptosReceta()
    {
        $usados = DB::table('detalle_honorario')->orderByDesc('id_detalle')->limit(500)
            ->get(['concepto', 'precio_unitario as precio'])
            ->map(fn ($d) => ['concepto' => $d->concepto, 'precio' => (float) $d->precio]);

        $habituales = [
            ['concepto' => 'Consulta General', 'precio' => 150.00],
            ['concepto' => 'Vacunación', 'precio' => 120.00],
            ['concepto' => 'Desparasitación', 'precio' => 80.00],
            ['concepto' => 'Cirugía Menor', 'precio' => 500.00],
            ['concepto' => 'Radiografía', 'precio' => 200.00],
            ['concepto' => 'Análisis de Sangre', 'precio' => 180.00],
            ['concepto' => 'Hospitalización (día)', 'precio' => 300.00],
            ['concepto' => 'Limpieza Dental', 'precio' => 250.00],
            ['concepto' => 'Esterilización', 'precio' => 800.00],
            ['concepto' => 'Medicamentos', 'precio' => 100.00],
        ];

        return response()->json([
            'success' => true,
            'conceptos' => $usados->concat($habituales)->unique(fn ($c) => mb_strtolower($c['concepto']))->values(),
        ]);
    }
}
