<?php

namespace App\Http\Controllers\Recepcion;

use App\Http\Controllers\Controller;
use App\Models\Cita\Cita;
use App\Models\Hospitalizaciones\Hospitalizaciones;
use App\Models\Mascota\Mascota;
use Carbon\Carbon;

class ExpedienteController extends Controller
{
    public function index()
    {
        // Solo cuentan las consultas atendidas: ni las canceladas ni las que están por venir
        $atendidas = ['citas' => fn ($q) => $q->where('estado', 'Completada')];
        $mascotas = Mascota::with('propietario')
            ->withCount($atendidas)
            ->withMax($atendidas, 'fecha')
            ->orderBy('nombre')
            ->get();

        return view('dash.recepcion.expedientes', [
            'mascotas' => $mascotas,
            'indicadores' => [
                'expedientes' => $mascotas->count(),
                'activos' => $mascotas->where('estado', 'activo')->count(),
                'consultas' => $mascotas->sum('citas_count'),
            ],
        ]);
    }

    public function show(string $id)
    {
        $mascota = Mascota::with(['propietario', 'hospitalizaciones', 'recetas'])->findOrFail($id);
        $atendidas = Cita::with('profesional')->where('id_mascota', $id)->where('estado', 'Completada')
            ->orderByDesc('fecha')->orderByDesc('horario')->get();

        // El peso solo se conoce en las visitas donde se anotó
        $pesos = $atendidas->filter(fn (Cita $c) => (float) $c->peso_mascota > 0)->take(8)->reverse()
            ->map(fn (Cita $c) => ['fecha' => $c->fecha->format('d/m/y'), 'valor' => (float) $c->peso_mascota])->values();

        $eventos = $atendidas->toBase()->map(fn (Cita $c) => [
            'tipo' => 'consulta', 'icono' => 'stethoscope', 'tono' => 'marca',
            'orden' => $c->fecha->format('Y-m-d').' '.$c->horario,
            'fecha' => $c->fecha->format('d/m/Y'),
            'titulo' => $c->tipo_servicio ?: ($c->tipo_cita ?? 'Consulta'),
            'etiqueta' => $c->tipo_cita ?? 'Consulta',
            'texto' => implode(' · ', array_filter([$c->profesional?->nombre, $c->diagnostico, $c->observaciones])),
            'dato' => (float) $c->peso_mascota > 0 ? (float) $c->peso_mascota.' kg' : null,
        ])->concat($mascota->hospitalizaciones->map(fn ($h) => [
            'tipo' => 'hospitalizacion', 'icono' => 'local_hospital', 'tono' => 'ambar',
            'orden' => (string) $h->fecha_ingreso,
            'fecha' => Carbon::parse($h->fecha_ingreso)->format('d/m/Y'),
            'titulo' => "Hospitalización #{$h->id_hospitalizacion}",
            'etiqueta' => $h->estado,
            'texto' => (string) $h->observaciones,
            'dato' => $h->fecha_egreso ? 'Egreso '.Carbon::parse($h->fecha_egreso)->format('d/m/Y') : null,
            'url' => route('hospitalizaciones.show', $h->id_hospitalizacion),
        ]))->concat($mascota->recetas->map(fn ($r) => [
            'tipo' => 'receta', 'icono' => 'prescriptions', 'tono' => 'azul',
            'orden' => $r->fecha->format('Y-m-d H:i:s'),
            'fecha' => $r->fecha->format('d/m/Y'),
            'titulo' => sprintf('Receta REC-%03d', $r->id_receta),
            'etiqueta' => 'Receta',
            'texto' => implode(' · ', array_filter([$r->medicamento, $r->dosis])),
            'dato' => null,
        ]))->sortByDesc('orden')->values();

        return view('dash.recepcion.expediente', [
            'mascota' => $mascota,
            'atendidas' => $atendidas,
            'pesos' => $pesos,
            'eventos' => $eventos,
            'motivos' => $atendidas->countBy(fn (Cita $c) => $c->tipo_cita ?? 'Consulta')->sortDesc(),
        ]);
    }

    public function historial(string $id)
    {
        $mascota = Mascota::with('propietario')->find($id);

        if (!$mascota) {
            return response()->json([
                'success' => false,
                'message' => 'Mascota no encontrada',
            ], 404);
        }

        // Consultas (citas) con recetas
        $consultas = Cita::with(['profesional', 'recetas'])
            ->where('id_mascota', $id)
            ->orderByDesc('fecha')
            ->orderByDesc('horario')
            ->get()
            ->map(fn (Cita $c) => [
                'tipo'          => 'consulta',
                'fecha_orden'   => ($c->fecha instanceof Carbon
                    ? $c->fecha->format('Y-m-d')
                    : Carbon::parse($c->fecha)->format('Y-m-d'))
                    . ' ' . substr((string) ($c->horario ?? '00:00'), 0, 5),
                'id_cita'       => $c->id_cita,
                'fecha'         => $c->fecha instanceof Carbon
                    ? $c->fecha->format('Y-m-d')
                    : Carbon::parse($c->fecha)->format('Y-m-d'),
                'hora'          => substr((string) ($c->horario ?? ''), 0, 5),
                'tipo_cita'     => $c->tipo_cita ?? 'Consulta',
                'tipo_servicio' => $c->tipo_servicio,
                'profesional'   => optional($c->profesional)->nombre ?? '-',
                'diagnostico'   => $c->diagnostico,
                'observaciones' => $c->observaciones,
                'peso_mascota'  => $c->peso_mascota,
                'estado'        => $c->estado,
                'recetas'       => $c->recetas->map(fn ($r) => [
                    'id_receta'    => $r->id_receta,
                    'medicamento'  => $r->medicamento,
                    'dosis'        => $r->dosis,
                    'indicaciones' => $r->indicaciones,
                    'fecha'        => $r->fecha ? Carbon::parse($r->fecha)->format('Y-m-d') : null,
                ])->values(),
            ]);

        // Hospitalizaciones
        $hospitalizaciones = Hospitalizaciones::where('id_mascota', $id)
            ->orderByDesc('fecha_ingreso')
            ->get()
            ->map(fn (Hospitalizaciones $h) => [
                'tipo'          => 'hospitalizacion',
                'fecha_orden'   => Carbon::parse($h->fecha_ingreso)->format('Y-m-d H:i:s'),
                'id'            => $h->id_hospitalizacion,
                'fecha_ingreso' => Carbon::parse($h->fecha_ingreso)->format('Y-m-d'),
                'fecha_egreso'  => $h->fecha_egreso
                    ? Carbon::parse($h->fecha_egreso)->format('Y-m-d')
                    : null,
                'estado'        => $h->estado,
                'observaciones' => $h->observaciones,
            ]);

        // Timeline unificado ordenado por fecha descendente
        $timeline = $consultas->toBase()->merge($hospitalizaciones)
            ->sortByDesc('fecha_orden')
            ->values();

        return response()->json([
            'success'   => true,
            'mascota'   => [
                'id_mascota'  => $mascota->id_mascota,
                'nombre'      => $mascota->nombre,
                'especie'     => ucfirst($mascota->especie ?? ''),
                'raza'        => $mascota->raza,
                'propietario' => optional($mascota->propietario)->nombre ?? '-',
                'alergias'    => $mascota->alergias,
            ],
            'timeline'  => $timeline,
        ]);
    }
}
