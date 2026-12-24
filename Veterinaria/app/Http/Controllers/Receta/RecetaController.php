<?php

namespace App\Http\Controllers\Receta;

use App\Http\Controllers\Controller;
use App\Models\Receta\Receta as RecetaModel;
use App\Models\Cita\Cita as CitaModel;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class RecetaController extends Controller
{
    // Precede a las instrucciones de toda la receta dentro de «indicaciones»; siempre va al final
    private const GENERALES = 'Instrucciones generales:';

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = RecetaModel::with(['mascota', 'cita', 'mascota.propietario', 'cita.profesional']);
            
            // Filtros
            if ($request->has('mascota_id') && $request->mascota_id != '') {
                $query->where('id_mascota', $request->mascota_id);
            }
            if ($request->has('search') && $request->search != '') {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('medicamento', 'like', "%{$search}%")
                      ->orWhereHas('mascota', function($q) use ($search) {
                          $q->where('nombre', 'like', "%{$search}%");
                      })
                      ->orWhereHas('mascota.propietario', function($q) use ($search) {
                          $q->where('nombre', 'like', "%{$search}%");
                      })
                      ->orWhereHas('cita.profesional', function($q) use ($search) {
                          $q->where('nombre', 'like', "%{$search}%");
                      });
                });
            }
            
            if ($request->filled('estado')) {
                $hoy    = Carbon::today()->toDateString();
                $limite = Carbon::today()->addDays(3)->toDateString();
                if ($request->estado === 'activa') {
                    // Estrictamente más de 3 días en el futuro
                    $query->whereDate('proxima_cita', '>', $limite);
                } elseif ($request->estado === 'expirada') {
                    $query->where(function ($q) use ($hoy) {
                        $q->whereNull('proxima_cita')
                          ->orWhereDate('proxima_cita', '<', $hoy);
                    });
                } elseif ($request->estado === 'por_vencer') {
                    // Desde hoy hasta 3 días
                    $query->whereDate('proxima_cita', '>=', $hoy)
                          ->whereDate('proxima_cita', '<=', $limite);
                }
            }

            if ($request->filled('medico')) {
                $rfcProfesional = $request->medico;
                $query->whereHas('cita', function($q) use ($rfcProfesional) {
                    $q->where('rfc_profesional', $rfcProfesional);
                });
            }
            
            // Paginación
            $perPage = min(1000, max(1, (int) $request->get('per_page', 10)));
            $recetas = $query->orderBy('fecha', 'desc')->paginate($perPage);
            
            // Formatear respuesta
            $formattedRecetas = $recetas->getCollection()->map(function($receta) {
                return [
                    'id' => $receta->id_receta,
                    'codigo' => 'REC-' . str_pad($receta->id_receta, 3, '0', STR_PAD_LEFT),
                    'mascota' => [
                        'nombre' => $receta->mascota->nombre ?? 'N/A',
                        'propietario' => $receta->mascota->propietario->nombre ?? 'N/A',
                        'especie' => $receta->mascota->especie ?? 'N/A',
                        'edad' => $receta->mascota->edad ?? null,
                        'peso' => $receta->mascota->peso ?? null,
                    ],
                    'medico' => [
                        'nombre' => $receta->cita->profesional->nombre ?? 'N/A',
                        'especialidad' => $receta->cita->profesional->especialidad ?? 'N/A',
                    ],
                    'fecha_emision' => $receta->fecha,
                    'fecha_vencimiento' => $receta->proxima_cita,
                    'diagnostico' => $receta->cita->diagnostico ?? 'Diagnóstico no disponible',
                    'medicamento' => $receta->medicamento,
                    'tipo_medicamento' => $receta->tipo_medicamento,
                    'dosis' => $receta->dosis,
                    'indicaciones' => $receta->indicaciones,
                    'estado' => $this->calcularEstado($receta->proxima_cita),
                    'medicamentos_count' => 1, // Por la estructura actual
                ];
            });
            
            return response()->json([
                'data' => $formattedRecetas,
                'meta' => [
                    'total' => $recetas->total(),
                    'per_page' => $recetas->perPage(),
                    'current_page' => $recetas->currentPage(),
                    'last_page' => $recetas->lastPage(),
                ]
            ]);
            
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'message' => 'No se pudieron cargar las recetas.'
            ], 500);
        }
    }

    /**
     * Cada medicamento es una fila de «receta»; todas comparten la cita que guarda el diagnóstico.
     */
    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'mascota_id' => 'required|exists:mascota,id_mascota',
            'medico_id' => 'required|exists:profesional,rfc,activo,1',
            'diagnostico' => 'required|string|max:500',
            'fecha_emision' => 'required|date',
            'fecha_vencimiento' => 'required|date|after:fecha_emision',
            'instrucciones' => 'required|string|max:2000',
            'observaciones' => 'nullable|string|max:2000',
            'medicamentos' => 'required|array|min:1',
            'medicamentos.*.nombre' => 'required|string|max:100',
            'medicamentos.*.dosis' => 'required|string|max:100',
            'medicamentos.*.frecuencia' => 'required|string|max:100',
            'medicamentos.*.duracion' => 'required|string|max:100',
            'medicamentos.*.instrucciones' => 'nullable|string|max:1000',
        ], [
            'fecha_vencimiento.after' => 'El vencimiento debe ser posterior a la emisión.',
            'medicamentos.required' => 'Agrega al menos un medicamento.',
        ]);

        $resultado = DB::transaction(function () use ($datos) {
            $cita = CitaModel::create([
                'id_mascota' => $datos['mascota_id'],
                'rfc_profesional' => $datos['medico_id'],
                'tipo_cita' => 'Consulta',
                'tipo_servicio' => 'Receta médica',
                'fecha' => $datos['fecha_emision'],
                'horario' => now()->format('H:i:s'),
                'diagnostico' => $datos['diagnostico'],
                'observaciones' => $datos['observaciones'] ?? null,
                'estado' => 'Completada',
            ]);

            $recetas = array_map(fn (array $m) => RecetaModel::create([
                'id_mascota' => $datos['mascota_id'],
                'id_cita' => $cita->id_cita,
                'medicamento' => $m['nombre'],
                'tipo_medicamento' => 'Medicamento',
                'dosis' => $m['dosis'],
                'indicaciones' => trim($m['instrucciones'] ?? '')
                    ."\n\nFrecuencia: {$m['frecuencia']}\nDuración: {$m['duracion']}"
                    ."\n".self::GENERALES.' '.$datos['instrucciones'],
                'proxima_cita' => $datos['fecha_vencimiento'],
                'fecha' => $datos['fecha_emision'],
            ]), $datos['medicamentos']);

            return ['cita_id' => $cita->id_cita, 'recetas' => $recetas];
        });

        return response()->json([
            'success' => true,
            'message' => 'Receta creada correctamente',
            'data' => $resultado,
        ], 201);
    }

    public function show(string $id): JsonResponse
    {
        $receta = RecetaModel::with(['mascota.propietario', 'cita.profesional'])->findOrFail($id);
        $mascota = $receta->mascota;
        $medico = $receta->cita?->profesional;

        // Todo lo recetado en la misma consulta y fecha
        $medicamentos = RecetaModel::where('id_cita', $receta->id_cita)
            ->whereDate('fecha', Carbon::parse($receta->fecha)->toDateString())
            ->orderBy('id_receta')->get();
        if (! $medicamentos->contains('id_receta', $receta->id_receta)) {
            $medicamentos = collect([$receta]);
        }

        return response()->json([
            'id' => $receta->id_receta,
            'codigo' => 'REC-'.str_pad((string) $receta->id_receta, 3, '0', STR_PAD_LEFT),
            'mascota' => [
                'nombre' => $mascota?->nombre,
                'especie' => $mascota?->especie,
                'edad' => $mascota?->edad,
                'peso' => $mascota?->peso,
            ],
            'propietario' => [
                'nombre' => $mascota?->propietario?->nombre,
                'telefono' => $mascota?->propietario?->telefono,
            ],
            'medico' => [
                'nombre' => $medico?->nombre,
                'especialidad' => $medico?->especialidad,
            ],
            'fecha_emision' => $receta->fecha,
            'fecha_vencimiento' => $receta->proxima_cita,
            'diagnostico' => $receta->cita?->diagnostico,
            'instrucciones' => $this->extraerGenerales((string) $receta->indicaciones),
            'observaciones' => $receta->cita?->observaciones,
            'estado' => $this->calcularEstado($receta->proxima_cita),
            'medicamentos' => $medicamentos->map(fn (RecetaModel $r) => [
                'nombre' => $r->medicamento,
                'dosis' => $r->dosis,
                'frecuencia' => $this->extraerFrecuencia((string) $r->indicaciones),
                'duracion' => $this->extraerDuracion((string) $r->indicaciones),
                'instrucciones' => $this->extraerInstrucciones((string) $r->indicaciones),
            ])->values(),
        ]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $receta = RecetaModel::with('cita')->findOrFail($id);
        $datos = $request->validate([
            'mascota_id' => 'sometimes|exists:mascota,id_mascota',
            'medico_id' => 'sometimes|exists:profesional,rfc',
            'diagnostico' => 'sometimes|string|max:500',
            'fecha_emision' => 'sometimes|date',
            'fecha_vencimiento' => 'sometimes|date',
            'observaciones' => 'nullable|string|max:2000',
            'medicamento' => 'sometimes|string|max:100',
            'dosis' => 'sometimes|string|max:100',
            'indicaciones' => 'sometimes|string|max:5000',
        ]);

        // Solo cambia lo que llega en la petición
        $tomar = fn (array $mapa) => collect($mapa)
            ->filter(fn ($campo) => array_key_exists($campo, $datos))
            ->map(fn ($campo) => $datos[$campo])->all();

        DB::transaction(function () use ($receta, $tomar) {
            $receta->update($tomar([
                'id_mascota' => 'mascota_id', 'fecha' => 'fecha_emision', 'proxima_cita' => 'fecha_vencimiento',
                'medicamento' => 'medicamento', 'dosis' => 'dosis', 'indicaciones' => 'indicaciones',
            ]));
            $receta->cita?->update($tomar([
                'rfc_profesional' => 'medico_id', 'diagnostico' => 'diagnostico', 'observaciones' => 'observaciones',
            ]));
        });

        return response()->json(['success' => true, 'message' => 'Receta actualizada correctamente', 'data' => $receta]);
    }

    public function destroy(string $id): JsonResponse
    {
        RecetaModel::findOrFail($id)->delete();

        return response()->json(['success' => true, 'message' => 'Receta eliminada correctamente']);
    }

    /**
     * Renovar una receta expirada
     */
    public function renovar(string $id): JsonResponse
    {
        $original = RecetaModel::findOrFail($id);

        if ($this->calcularEstado($original->proxima_cita) !== 'expirada') {
            return response()->json(['success' => false, 'message' => 'Solo se pueden renovar recetas expiradas'], 409);
        }

        $nueva = $original->replicate();
        $nueva->proxima_cita = today()->addDays(7);
        $nueva->fecha = now();
        $nueva->save();

        return response()->json(['success' => true, 'message' => 'Receta renovada correctamente', 'data' => $nueva], 201);
    }

    /**
     * Obtener estadísticas de recetas
     */
    public function estadisticas(): JsonResponse
    {
        $hoy = today()->toDateString();
        $total = RecetaModel::count();
        $vigentes = RecetaModel::whereDate('proxima_cita', '>=', $hoy)->count();
        $porExpirar = RecetaModel::whereDate('proxima_cita', '>=', $hoy)
            ->whereDate('proxima_cita', '<=', today()->addDays(3)->toDateString())->count();

        return response()->json([
            'total' => $total,
            'activas' => $vigentes - $porExpirar,
            'expiradas' => $total - $vigentes,
            'por_expirar' => $porExpirar,
        ]);
    }

    /**
     * Calcular estado de la receta basado en la fecha de próxima cita
     */
    private function calcularEstado($proximaCita): string
    {
        if (!$proximaCita) {
            return 'expirada';
        }

        $hoy    = Carbon::today();
        $proxima = Carbon::parse($proximaCita)->startOfDay();

        if ($proxima->lt($hoy)) {
            return 'expirada';
        }

        if ($hoy->diffInDays($proxima) <= 3) {
            return 'por_vencer';
        }

        return 'activa';
    }

    /**
     * Métodos auxiliares para extraer información de las indicaciones
     */
    private function extraerFrecuencia(string $indicaciones): string
    {
        if (preg_match('/Frecuencia:\s*(.+?)(?:\n|$)/', $indicaciones, $matches)) {
            return trim($matches[1]);
        }
        return 'No especificada';
    }

    private function extraerDuracion(string $indicaciones): string
    {
        if (preg_match('/Duración:\s*(.+?)(?:\n|$)/', $indicaciones, $matches)) {
            return trim($matches[1]);
        }
        return 'No especificada';
    }

    private function extraerGenerales(string $indicaciones): string
    {
        return trim(explode(self::GENERALES, $indicaciones, 2)[1] ?? '');
    }

    private function extraerInstrucciones(string $indicaciones): string
    {
        $indicaciones = explode(self::GENERALES, $indicaciones, 2)[0];
        $lines = explode("\n", $indicaciones);
        $instrucciones = [];
        
        foreach ($lines as $line) {
            if (!str_contains($line, 'Frecuencia:') && !str_contains($line, 'Duración:')) {
                $instrucciones[] = trim($line);
            }
        }
        
        return trim(implode(' ', $instrucciones));
    }
}