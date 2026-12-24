<?php

namespace App\Http\Controllers\Hospitalizaciones;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Mascota\Mascota;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class HospitalizacionesController extends Controller
{
    private const ESTADOS_ACTIVOS = ['Internado', 'Tratamiento'];

    public function index()
    {
        $hospitalizaciones = $this->consulta()
            ->select('h.*', 'm.nombre as mascota_nombre', 'm.especie', 'p.nombre as propietario_nombre')
            ->orderByDesc('h.fecha_ingreso')
            ->get();

        $altasDelMes = $hospitalizaciones->where('estado', 'Alta')
            ->filter(fn ($h) => $h->fecha_egreso && Carbon::parse($h->fecha_egreso)->isSameMonth(now()));

        return view('dash.recepcion.hospitalizaciones', [
            'hospitalizaciones' => $hospitalizaciones,
            'mascotas' => Mascota::getMascotasConPropietarios(),
            'stats' => [
                'internados' => $hospitalizaciones->where('estado', 'Internado')->count(),
                'tratamiento' => $hospitalizaciones->where('estado', 'Tratamiento')->count(),
                'alta_mes' => $altasDelMes->count(),
                'total' => $hospitalizaciones->count(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'id_mascota' => 'required|exists:mascota,id_mascota',
            // El reloj del equipo puede ir unos minutos adelantado
            'fecha_ingreso' => 'required|date|before_or_equal:+1 hour',
            'estado' => 'required|in:Internado,Alta,Tratamiento',
            'observaciones' => 'required|string|max:1000',
        ], [
            'id_mascota.required' => 'Debe seleccionar una mascota.',
            'fecha_ingreso.required' => 'La fecha de ingreso es obligatoria.',
            'fecha_ingreso.before_or_equal' => 'La fecha de ingreso no puede ser futura.',
            'estado.required' => 'Debe seleccionar un estado.',
            'observaciones.required' => 'Las observaciones son obligatorias.',
            'observaciones.max' => 'Las observaciones no pueden exceder 1000 caracteres.',
        ]);

        if ($datos['estado'] !== 'Alta') {
            $this->impedirDuplicada((int) $datos['id_mascota']);
        }

        $ingreso = Carbon::parse($datos['fecha_ingreso'])->format('Y-m-d H:i:s');
        DB::table('hospitalizacion')->insert([
            'id_mascota' => $datos['id_mascota'],
            'fecha_ingreso' => $ingreso,
            'fecha_egreso' => $datos['estado'] === 'Alta' ? $ingreso : null,
            'estado' => $datos['estado'],
            'observaciones' => $datos['observaciones'],
        ]);

        return $this->responder($request, 'Hospitalización registrada correctamente');
    }

    public function show(Request $request, string $id)
    {
        $hospitalizacion = $this->consulta()
            ->where('h.id_hospitalizacion', $id)
            ->select(
                'h.*', 'm.nombre as mascota_nombre', 'm.especie', 'm.raza', 'm.peso', 'm.años as edad',
                'p.nombre as propietario_nombre', 'p.telefono as propietario_telefono'
            )
            ->first();

        if (! $this->esAjax($request)) {
            abort_if(! $hospitalizacion, 404);

            return view('hospitalizaciones.show', [
                'h' => $hospitalizacion,
                'bitacora' => self::bitacora($hospitalizacion),
                'estancia' => Carbon::parse($hospitalizacion->fecha_ingreso)->diff($hospitalizacion->fecha_egreso ?? now()),
                'peso' => DB::table('cita')->where('id_mascota', $hospitalizacion->id_mascota)->where('peso_mascota', '>', 0)
                    ->where('estado', 'Completada')->orderByDesc('fecha')->value('peso_mascota') ?? $hospitalizacion->peso,
                'honorarios' => DB::table('honorario')->where('id_hospitalizacion', $id)->get(),
            ]);
        }

        return $hospitalizacion
            ? response()->json(['success' => true, 'hospitalizacion' => $hospitalizacion])
            : response()->json(['success' => false, 'message' => 'Hospitalización no encontrada'], 404);
    }

    // El formulario de edición es un modal: usa los mismos datos que el detalle
    public function edit(Request $request, string $id)
    {
        if (! $this->esAjax($request)) {
            return redirect()->route('hospitalizaciones.show', $id);
        }

        return $this->show($request, $id);
    }

    public function update(Request $request, string $id)
    {
        $actual = DB::table('hospitalizacion')->where('id_hospitalizacion', $id)->first();
        abort_if(! $actual, 404, 'Hospitalización no encontrada');

        $datos = $request->validate([
            'estado' => 'required|in:Internado,Alta,Tratamiento',
            'nuevo_comentario' => 'required|string|max:1000',
            'fecha_egreso' => 'nullable|date|after_or_equal:'.($actual->fecha_ingreso ?? '2000-01-01'),
        ], [
            'estado.required' => 'El estado es obligatorio.',
            'nuevo_comentario.required' => 'El comentario es obligatorio para registrar el cambio.',
            'nuevo_comentario.max' => 'El comentario es demasiado largo.',
            'fecha_egreso.date' => 'La fecha de egreso no es válida.',
            'fecha_egreso.after_or_equal' => 'La fecha de egreso no puede ser anterior al ingreso.',
        ]);

        // Volver a internar a un paciente dado de alta
        if ($actual->estado === 'Alta' && $datos['estado'] !== 'Alta') {
            $this->impedirDuplicada((int) $actual->id_mascota, (int) $id);
        }

        $egreso = null;
        if ($datos['estado'] === 'Alta') {
            $egreso = Carbon::parse($datos['fecha_egreso'] ?? $actual->fecha_egreso ?? now())->format('Y-m-d H:i:s');
        }

        // El comentario se añade al historial, no lo reemplaza
        DB::table('hospitalizacion')->where('id_hospitalizacion', $id)->update([
            'estado' => $datos['estado'],
            'observaciones' => trim(trim((string) $actual->observaciones)."\n\n".$datos['nuevo_comentario']),
            'fecha_egreso' => $egreso,
        ]);

        return $this->responder($request, 'Hospitalización actualizada correctamente');
    }

    public function destroy(string $id)
    {
        if (DB::table('honorario')->where('id_hospitalizacion', $id)->exists()) {
            return redirect()->route('hospitalizaciones.index')->with('error', 'Esta hospitalización tiene honorarios y no se puede eliminar.');
        }

        abort_if(! DB::table('hospitalizacion')->where('id_hospitalizacion', $id)->delete(), 404);

        return redirect()->route('hospitalizaciones.index')->with('success', 'Hospitalización eliminada');
    }

    public function create()
    {
        return redirect()->route('hospitalizaciones.index');
    }

    /**
     * Las notas se guardan seguidas en «observaciones»: la de ingreso y después
     * «[24/12/2026 09:00] Internado → Alta: texto». Devuelve la más reciente primero.
     */
    public static function bitacora(object $hospitalizacion): array
    {
        $partes = preg_split('/\R+(?=\[\d{2}\/\d{2}\/\d{4} \d{2}:\d{2}\])/u', trim((string) $hospitalizacion->observaciones));
        $notas = [];
        foreach ($partes as $parte) {
            if (preg_match('/^\[(\d{2}\/\d{2}\/\d{4} \d{2}:\d{2})\] ([^:]+): (.*)$/su', $parte, $m)) {
                $notas[] = ['tipo' => str_contains($m[2], '→') ? 'estado' : 'nota', 'fecha' => $m[1], 'titulo' => trim($m[2]), 'texto' => trim($m[3])];
            } elseif ($parte !== '') {
                $notas[] = ['tipo' => 'estado', 'fecha' => Carbon::parse($hospitalizacion->fecha_ingreso)->format('d/m/Y H:i'), 'titulo' => 'Ingreso', 'texto' => $parte];
            }
        }

        return array_reverse($notas);
    }

    private function consulta()
    {
        return DB::table('hospitalizacion as h')
            ->join('mascota as m', 'h.id_mascota', '=', 'm.id_mascota')
            ->join('propietario as p', 'm.id_propietario', '=', 'p.id_propietario');
    }

    private function esAjax(Request $request): bool
    {
        return $request->ajax() || $request->expectsJson();
    }

    private function responder(Request $request, string $mensaje)
    {
        return $this->esAjax($request)
            ? response()->json(['success' => true, 'message' => $mensaje])
            : redirect()->route('hospitalizaciones.index')->with('success', $mensaje);
    }

    private function impedirDuplicada(int $idMascota, ?int $excepto = null): void
    {
        $activa = DB::table('hospitalizacion')
            ->where('id_mascota', $idMascota)
            ->whereIn('estado', self::ESTADOS_ACTIVOS)
            ->when($excepto, fn ($q) => $q->where('id_hospitalizacion', '!=', $excepto))
            ->value('id_hospitalizacion');

        if ($activa) {
            throw ValidationException::withMessages([
                $excepto ? 'estado' : 'id_mascota' => "Esta mascota ya está hospitalizada (registro #{$activa}). Actualiza ese registro.",
            ]);
        }
    }

    // ── Reporte diario ────────────────────────────────────────────────

    private function buildReporteDiario(): array
    {
        $hoy = now()->toDateString();

        // Pacientes actualmente internados o en tratamiento
        $activos = DB::table('hospitalizacion as h')
            ->join('mascota as m', 'h.id_mascota', '=', 'm.id_mascota')
            ->join('propietario as p', 'm.id_propietario', '=', 'p.id_propietario')
            ->whereIn('h.estado', ['Internado', 'Tratamiento'])
            ->select(
                'h.id_hospitalizacion', 'h.fecha_ingreso', 'h.estado', 'h.observaciones',
                'm.nombre as mascota', 'm.especie', 'm.raza',
                'p.nombre as propietario', 'p.telefono'
            )
            ->orderBy('h.fecha_ingreso', 'asc')
            ->get()
            ->map(function ($r) {
                $r->dias = (int) now()->startOfDay()
                    ->diffInDays(Carbon::parse($r->fecha_ingreso)->startOfDay(), true);
                $r->ultima = self::bitacora($r)[0] ?? null;
                $r->con_nota_hoy = $r->ultima && str_starts_with($r->ultima['fecha'], now()->format('d/m/Y'));
                return $r;
            });

        // Ingresos de hoy
        $ingresosHoy = DB::table('hospitalizacion as h')
            ->join('mascota as m', 'h.id_mascota', '=', 'm.id_mascota')
            ->join('propietario as p', 'm.id_propietario', '=', 'p.id_propietario')
            ->whereDate('h.fecha_ingreso', $hoy)
            ->select(
                'h.id_hospitalizacion', 'h.fecha_ingreso', 'h.estado', 'h.observaciones',
                'm.nombre as mascota', 'm.especie',
                'p.nombre as propietario', 'p.telefono'
            )
            ->orderBy('h.fecha_ingreso', 'asc')
            ->get();

        // Altas de hoy
        $altasHoy = DB::table('hospitalizacion as h')
            ->join('mascota as m', 'h.id_mascota', '=', 'm.id_mascota')
            ->join('propietario as p', 'm.id_propietario', '=', 'p.id_propietario')
            ->where('h.estado', 'Alta')
            ->whereDate('h.fecha_egreso', $hoy)
            ->select(
                'h.id_hospitalizacion', 'h.fecha_ingreso', 'h.fecha_egreso', 'h.observaciones',
                'm.nombre as mascota', 'm.especie',
                'p.nombre as propietario', 'p.telefono'
            )
            ->orderBy('h.fecha_egreso', 'asc')
            ->get()
            ->map(function ($r) {
                $r->dias_internado = (int) Carbon::parse($r->fecha_ingreso)->startOfDay()
                    ->diffInDays(Carbon::parse($r->fecha_egreso)->startOfDay(), true);
                return $r;
            });

        return compact('activos', 'ingresosHoy', 'altasHoy', 'hoy');
    }

    public function reporteDiario()
    {
        $data = $this->buildReporteDiario();
        return view('hospitalizaciones.reporte-diario', $data);
    }

    public function reporteDiarioPDF()
    {
        $data = $this->buildReporteDiario();
        $pdf  = \Barryvdh\DomPDF\Facade\Pdf::loadView('hospitalizaciones.reporte-diario-pdf', $data)
            ->setPaper('a4', 'portrait');
        return $pdf->download('reporte_hospitalizaciones_' . now()->format('Y-m-d') . '.pdf');
    }
}
