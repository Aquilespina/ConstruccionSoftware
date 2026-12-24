<?php

namespace App\Http\Controllers\Cita;

use App\Http\Controllers\Controller;
use App\Models\Cita\Cita;
use App\Models\Mascota\Mascota;
use App\Models\Profesional;
use App\Support\Clinica;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CitaController extends Controller
{
    public const TIPOS_CITA = ['Consulta', 'Urgencia', 'Cirugía', 'Estética'];

    public const ESTADOS = ['Programada', 'Completada', 'Cancelada'];

    public function index()
    {
        $mascotas = Mascota::with('propietario')->orderBy('nombre')->get(['id_mascota', 'nombre', 'estado', 'id_propietario']);
        $profesionales = Profesional::orderBy('nombre')->get(['rfc', 'nombre', 'activo']);

        $hoy = Carbon::today();

        $citasQuery = Cita::with(['mascota.propietario', 'profesional'])
            ->orderBy('fecha')
            ->orderBy('horario');

        $citasTodas = (clone $citasQuery)->get();
        $citasHoy = (clone $citasQuery)->whereDate('fecha', $hoy)->get();
        $citasProximas = (clone $citasQuery)->whereDate('fecha', '>', $hoy)->get();
        $citasPasadas = (clone $citasQuery)->whereDate('fecha', '<', $hoy)->get();

        $citasCalendario = $citasTodas->map(function (Cita $cita) {
            return $this->formatearCitaParaCalendario($cita);
        })->values();

        // Para avisar en el formulario antes de enviarlo
        $horarioClinica = array_intersect_key(Clinica::datos(), array_flip(['hora_apertura', 'hora_cierre', 'dias_trabajo']));

        return view('dash.recepcion.citas', compact(
            'horarioClinica',
            'mascotas',
            'profesionales',
            'citasHoy',
            'citasProximas',
            'citasPasadas',
            'citasTodas',
            'citasCalendario'
        ));
    }

    public function store(Request $request)
    {
        $data = $this->validarCita($request);
        $cita = Cita::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Cita creada correctamente',
            'data' => $cita->load(['mascota.propietario', 'profesional']),
        ], 201);
    }

    public function show(string $id)
    {
        $cita = Cita::with(['mascota.propietario', 'profesional'])->find($id);

        return $cita
            ? response()->json(['success' => true, 'data' => $cita])
            : $this->noEncontrada();
    }

    public function update(Request $request, string $id)
    {
        $cita = Cita::find($id);
        if (! $cita) {
            return $this->noEncontrada();
        }

        $cita->update($this->validarCita($request, $cita));

        return response()->json([
            'success' => true,
            'message' => 'Cita actualizada correctamente',
            'data' => $cita->fresh(['mascota.propietario', 'profesional']),
        ]);
    }

    public function destroy(string $id)
    {
        $cita = Cita::find($id);
        if (! $cita) {
            return $this->noEncontrada();
        }

        if ($cita->recetas()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Esta cita tiene recetas y no se puede eliminar. Puedes cambiar su estado a «Cancelada».',
            ], 409);
        }

        $cita->delete();

        return response()->json(['success' => true, 'message' => 'Cita eliminada correctamente']);
    }

    public function cambiarEstado(Request $request, string $id)
    {
        $cita = Cita::find($id);
        if (! $cita) {
            return $this->noEncontrada();
        }

        $estado = $request->validate(['estado' => ['required', Rule::in(self::ESTADOS)]])['estado'];

        // Al reactivar una cita cancelada su hueco puede estar ya ocupado
        if ($cita->estado === 'Cancelada' && $estado !== 'Cancelada') {
            $this->validarConflictoHorario([
                'rfc_profesional' => $cita->rfc_profesional,
                'fecha' => $cita->fecha->format('Y-m-d'),
                'horario' => $cita->horario,
            ], $cita->id_cita);
        }

        $cita->update(['estado' => $estado]);

        return response()->json([
            'success' => true,
            'message' => 'Estado de la cita actualizado',
            'data' => $cita->fresh(['mascota.propietario', 'profesional']),
        ]);
    }

    public function calendario(Request $request)
    {
        $request->validate(['mes' => 'nullable|integer|between:1,12', 'anio' => 'nullable|integer|between:2000,2100']);
        $mes = (int) $request->query('mes', now()->month);
        $anio = (int) $request->query('anio', now()->year);

        $inicio = Carbon::create($anio, $mes, 1)->startOfMonth();
        $fin = (clone $inicio)->endOfMonth();

        $citas = Cita::with(['mascota.propietario', 'profesional'])
            ->whereBetween('fecha', [$inicio->format('Y-m-d'), $fin->format('Y-m-d')])
            ->orderBy('fecha')
            ->orderBy('horario')
            ->get()
            ->map(fn (Cita $cita) => $this->formatearCitaParaCalendario($cita));

        return response()->json([
            'success' => true,
            'mes' => $mes,
            'anio' => $anio,
            'hoy' => Carbon::today()->format('Y-m-d'),
            'data' => $citas,
        ]);
    }

    private function noEncontrada()
    {
        return response()->json(['success' => false, 'message' => 'Cita no encontrada'], 404);
    }

    /**
     * Valida el formulario y la agenda. Cada error indica el campo que hay que corregir.
     */
    private function validarCita(Request $request, ?Cita $cita = null): array
    {
        $data = $this->normalizarDatosCita(
            Validator::make($request->all(), $this->reglasCita($cita !== null), $this->mensajesValidacionCita())->validate()
        );

        if ($cita?->rfc_profesional !== $data['rfc_profesional']
            && ! Profesional::whereKey($data['rfc_profesional'])->where('activo', 1)->exists()) {
            throw ValidationException::withMessages(['rfc_profesional' => 'Ese profesional está inactivo. Elige otro.']);
        }

        if ((int) $cita?->id_mascota !== (int) $data['id_mascota']
            && ! Mascota::whereKey($data['id_mascota'])->where('estado', 1)->exists()) {
            throw ValidationException::withMessages(['id_mascota' => 'Esa mascota está inactiva. Actívala antes de agendar.']);
        }

        if ($data['estado'] === 'Cancelada') {
            return $data;
        }

        // Cerrar o corregir una cita ya agendada no debe fallar por la agenda actual
        $mismoMomento = $cita
            && $cita->fecha->format('Y-m-d') === $data['fecha']
            && (string) $cita->horario === $data['horario'];

        if ($data['tipo_cita'] !== 'Urgencia' && ! $mismoMomento
            && $fuera = Clinica::fueraDeHorario($data['fecha'], $data['horario'])) {
            throw ValidationException::withMessages([$fuera[0] => $fuera[1]]);
        }

        if (! $mismoMomento || $cita->rfc_profesional !== $data['rfc_profesional'] || $cita->estado === 'Cancelada') {
            $this->validarConflictoHorario($data, $cita?->id_cita);
        }

        return $data;
    }

    private function reglasCita(bool $editando): array
    {
        $fechaRegla = $editando ? 'required|date' : 'required|date|after_or_equal:today';

        return [
            'id_mascota' => 'required|integer|exists:mascota,id_mascota',
            'rfc_profesional' => 'required|string|exists:profesional,rfc',
            'tipo_servicio' => 'nullable|string|max:100',
            'tipo_cita' => ['required', Rule::in(self::TIPOS_CITA)],
            'tarifa' => 'nullable|numeric|min:0|max:999999.99',
            'peso_mascota' => 'nullable|numeric|min:0|max:500',
            'fecha' => $fechaRegla,
            'horario' => 'required|date_format:H:i',
            'diagnostico' => 'nullable|string|max:2000',
            'observaciones' => 'nullable|string|max:2000',
            'estado' => ['required', Rule::in(self::ESTADOS)],
        ];
    }

    private function mensajesValidacionCita(): array
    {
        return [
            'id_mascota.required' => 'Seleccione una mascota.',
            'id_mascota.exists' => 'La mascota seleccionada no existe.',
            'rfc_profesional.required' => 'Seleccione un profesional.',
            'rfc_profesional.exists' => 'El profesional seleccionado no existe.',
            'tipo_cita.required' => 'Seleccione el tipo de cita.',
            'tipo_cita.in' => 'Tipo de cita no válido.',
            'fecha.required' => 'La fecha es obligatoria.',
            'fecha.after_or_equal' => 'No puede programar citas en fechas pasadas.',
            'horario.required' => 'La hora es obligatoria.',
            'horario.date_format' => 'Formato de hora inválido (HH:MM).',
            'estado.required' => 'El estado es obligatorio.',
            'estado.in' => 'Estado no válido.',
            'tarifa.numeric' => 'La tarifa debe ser un número válido.',
            'peso_mascota.numeric' => 'El peso debe ser un número válido.',
        ];
    }

    private function normalizarDatosCita(array $data): array
    {
        $data['fecha'] = Carbon::parse($data['fecha'])->format('Y-m-d');
        $data['horario'] = Carbon::parse($data['horario'])->format('H:i:s');
        $data['tipo_servicio'] = isset($data['tipo_servicio']) ? trim((string) $data['tipo_servicio']) : null;

        return $data;
    }

    private function validarConflictoHorario(array $data, ?int $excluirId = null): void
    {
        $query = Cita::where('rfc_profesional', $data['rfc_profesional'])
            ->whereDate('fecha', $data['fecha'])
            ->where('estado', '!=', 'Cancelada');

        if ($excluirId) {
            $query->where('id_cita', '!=', $excluirId);
        }

        // Con duración configurada también cuentan las citas que se solapan
        $duracion = max(1, (int) Clinica::datos()['duracion_cita']);
        $inicio = Carbon::parse($data['horario']);
        $ocupada = $query->pluck('horario')
            ->first(fn ($hora) => abs($inicio->diffInMinutes(Carbon::parse($hora))) < $duracion);

        if ($ocupada) {
            throw ValidationException::withMessages([
                'horario' => 'El profesional ya tiene una cita a las '.substr((string) $ocupada, 0, 5).' ese día. Elige otra hora u otro profesional.',
            ]);
        }
    }

    private function formatearCitaParaCalendario(Cita $cita): array
    {
        $fecha = $cita->fecha instanceof Carbon
            ? $cita->fecha->format('Y-m-d')
            : Carbon::parse($cita->fecha)->format('Y-m-d');

        return [
            'id_cita' => $cita->id_cita,
            'fecha' => $fecha,
            'horario' => substr((string) $cita->horario, 0, 5),
            'estado' => $cita->estado,
            'tipo_cita' => $cita->tipo_cita,
            'tipo_servicio' => $cita->tipo_servicio,
            'id_mascota' => $cita->id_mascota,
            'rfc_profesional' => $cita->rfc_profesional,
            'mascota' => $cita->mascota->nombre ?? $cita->nombre_mascota ?? 'Mascota',
            'profesional' => $cita->profesional->nombre ?? $cita->nombre_medico ?? 'Profesional',
            'propietario' => $cita->mascota->propietario->nombre ?? '—',
            'tarifa' => $cita->tarifa,
            'observaciones' => $cita->observaciones,
        ];
    }
}
