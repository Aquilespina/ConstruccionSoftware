<?php

namespace App\Http\Controllers\Propietario;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\Propietario\Propietario;
use App\Support\SimpleXlsxExporter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PropietarioController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $propietarios = Propietario::query()
            ->when($request->filled('estado'), function ($query) use ($request) {
                $query->where('estado', $request->boolean('estado'));
            })
            ->orderBy('fecha_registro', 'desc')
            ->get();

        // Si la petición solicita JSON (API), devolver un arreglo simple con id/nombre
        if ($request->wantsJson() || $request->ajax()) {
            $simple = $propietarios->map(function ($p) {
                return [
                    'id' => $p->id_propietario ?? $p->id ?? null,
                    'nombre' => $p->nombre ?? $p->nombre_completo ?? null,
                ];
            });
            return response()->json($simple);
        }

        return view('dash.recepcion.propietarios', compact('propietarios'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
          $validated = Validator::make(
              $this->datosParaValidacionPropietario($request),
              $this->reglasPropietarioStore(),
              $this->mensajesValidacionPropietario()
          )->validate();

            $id = DB::table('propietario')->insertGetId([
                'nombre' => $validated['nombre'],
                'telefono' => $validated['telefono'],
                'direccion' => $validated['direccion'],
                'correo_electronico' => $validated['correo_electronico'],
            ], 'id_propietario');

            // Obtener el propietario creado
            $propietario = DB::table('propietario')->where('id_propietario', $id)->first();

            return response()->json([
                'success' => true,
                'message' => 'Propietario creado correctamente',
                'propietario' => $propietario,
            ], 201);
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $e->errors()
            ], 422);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al guardar el propietario: ' . $e->getMessage(),
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
    $propietario = Propietario::with([
        'mascotas'
    ])->findOrFail($id);

    foreach ($propietario->mascotas as $mascota) {
        $mascota->total_citas = $mascota->citas()->count();
    }

    return response()->json($propietario);
    }

    /**
     * Update the specified resource in storage.
     */
public function update(Request $request, string $id)
{
    try {

        $validated = Validator::make(
            $this->datosParaValidacionPropietario($request),
            $this->reglasPropietarioUpdate($id),
            $this->mensajesValidacionPropietario()
        )->validate();

        $validated['estado'] = $request->boolean('estado');

        $propietario = Propietario::findOrFail($id);

        $propietario->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Propietario actualizado correctamente',
            'propietario' => $propietario
        ]);

    } catch (\Illuminate\Validation\ValidationException $e) {

        return response()->json([
            'success' => false,
            'message' => 'Error de validación',
            'errors' => $e->errors()
        ], 422);

    } catch (\Exception $e) {

        return response()->json([
            'success' => false,
            'message' => 'Error al actualizar el propietario',
            'error' => $e->getMessage()
        ], 500);
    }
}
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $propietario = Propietario::findOrFail($id);
            if ($propietario->mascotas()->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Este propietario tiene mascotas registradas y no se puede eliminar. Edítalo y márcalo como inactivo.',
                ], 409);
            }

            $propietario->delete();

            return response()->json([
                'success' => true,
                'message' => 'Propietario eliminado correctamente'
            ]);
        } catch (
            \Illuminate\Database\Eloquent\ModelNotFoundException $e
        ) {
            return response()->json([
                'success' => false,
                'message' => 'El propietario no existe'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar el propietario',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    public function exportar()
    {
        $propietarios = Propietario::with([
            'mascotas.citas'
        ])
            ->orderBy('nombre')
            ->get();

        $headers = [
            'ID Propietario',
            'Propietario',
            'Telefono',
            'Correo',
            'Direccion',
            'Fecha Registro',
            'ID Mascota',
            'Mascota',
            'Especie',
            'ID Cita',
            'Fecha Cita',
            'Hora Cita',
            'Tipo Servicio',
            'Estado Cita',
        ];

        $rows = [];

        foreach ($propietarios as $propietario) {
            $fechaRegistro = $propietario->fecha_registro
                ? \Carbon\Carbon::parse($propietario->fecha_registro)->format('d/m/Y')
                : 'N/A';

            if ($propietario->mascotas->isEmpty()) {
                $rows[] = [
                    $propietario->id_propietario,
                    $propietario->nombre,
                    $propietario->telefono ?? 'N/A',
                    $propietario->correo_electronico ?? 'N/A',
                    $propietario->direccion ?? 'N/A',
                    $fechaRegistro,
                    'Sin mascotas registradas',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                ];
                continue;
            }

            foreach ($propietario->mascotas as $mascota) {
                $citas = $mascota->citas;

                if ($citas->isEmpty()) {
                    $rows[] = [
                        $propietario->id_propietario,
                        $propietario->nombre,
                        $propietario->telefono ?? 'N/A',
                        $propietario->correo_electronico ?? 'N/A',
                        $propietario->direccion ?? 'N/A',
                        $fechaRegistro,
                        $mascota->id_mascota ?? 'N/A',
                        $mascota->nombre ?? 'N/A',
                        $mascota->especie ?? 'N/A',
                        'Sin citas registradas',
                        '',
                        '',
                        '',
                        '',
                    ];
                    continue;
                }

                foreach ($citas as $cita) {
                    $rows[] = [
                        $propietario->id_propietario,
                        $propietario->nombre,
                        $propietario->telefono ?? 'N/A',
                        $propietario->correo_electronico ?? 'N/A',
                        $propietario->direccion ?? 'N/A',
                        $fechaRegistro,
                        $mascota->id_mascota ?? 'N/A',
                        $mascota->nombre ?? 'N/A',
                        $mascota->especie ?? 'N/A',
                        $cita->id_cita ?? 'N/A',
                        optional($cita->fecha)->format('d/m/Y') ?? 'N/A',
                        $cita->horario ?? 'N/A',
                        $cita->tipo_servicio ?? 'N/A',
                        $cita->estado ?? 'N/A',
                    ];
                }
            }
        }

        return SimpleXlsxExporter::download('propietarios_' . now()->format('Y-m-d_His') . '.xlsx', $headers, $rows, 'Propietarios');
    }

    public function buscar(Request $request)
{
    $texto = trim($request->get('q', ''));
    $estado = $request->filled('estado') ? $request->boolean('estado') : null;

    $propietarios = Propietario::with('mascotas')
        ->when($estado !== null, function ($query) use ($estado) {
            $query->where('estado', $estado);
        })
        ->when($texto, function ($query) use ($texto) {

            $query->where(function ($subquery) use ($texto) {
                $subquery->where('nombre', 'like', "%{$texto}%")
                    ->orWhereHas('mascotas', function ($q) use ($texto) {
                        $q->where('nombre', 'like', "%{$texto}%");
                    });
            });
        })
        ->orderBy('nombre')
        ->get();

    return response()->json($propietarios);
}

    private const NOMBRE_PROPIETARIO_REGEX = '/^[A-Za-zÁÉÍÓÚáéíóúÑñÜü][A-Za-zÁÉÍÓÚáéíóúÑñÜü\s]{1,29}$/u';

    private function reglasPropietarioStore(): array
    {
        return [
            'nombre' => ['required', 'string', 'min:2', 'max:30', 'regex:' . self::NOMBRE_PROPIETARIO_REGEX, 'unique:propietario,nombre'],
            'telefono' => ['required', 'regex:/^[0-9]{10}$/', 'unique:propietario,telefono'],
            'direccion' => ['required', 'string', 'min:10', 'max:255', 'unique:propietario,direccion'],
            'correo_electronico' => ['required', 'email', 'max:255', 'unique:propietario,correo_electronico'],
        ];
    }

    private function reglasPropietarioUpdate(string $id): array
    {
        return [
            'nombre' => ['required', 'string', 'min:2', 'max:30', 'regex:' . self::NOMBRE_PROPIETARIO_REGEX, Rule::unique('propietario', 'nombre')->ignore($id, 'id_propietario')],
            'telefono' => ['required', 'regex:/^[0-9]{10}$/', Rule::unique('propietario', 'telefono')->ignore($id, 'id_propietario')],
            'direccion' => ['required', 'string', 'min:10', 'max:255', Rule::unique('propietario', 'direccion')->ignore($id, 'id_propietario')],
            'correo_electronico' => ['required', 'email', 'max:255', Rule::unique('propietario', 'correo_electronico')->ignore($id, 'id_propietario')],
            'estado' => ['required', 'boolean'],
        ];
    }

    private function mensajesValidacionPropietario(): array
    {
        return [
            'nombre.required' => 'El nombre del propietario es obligatorio.',
            'nombre.min' => 'El nombre debe tener al menos 2 caracteres.',
            'nombre.max' => 'El nombre no puede exceder 30 caracteres.',
            'nombre.regex' => 'El nombre solo puede contener letras y espacios.',
            'nombre.unique' => 'Ya existe un propietario con ese nombre.',
            'telefono.required' => 'El teléfono es obligatorio.',
            'telefono.regex' => 'El teléfono debe contener exactamente 10 dígitos numéricos.',
            'telefono.unique' => 'Ya existe un propietario con ese teléfono.',
            'direccion.required' => 'La dirección del propietario es obligatoria.',
            'direccion.min' => 'La dirección debe contener al menos 10 caracteres.',
            'direccion.max' => 'La dirección no puede exceder 255 caracteres.',
            'direccion.unique' => 'Ya existe un propietario con esa dirección.',
            'correo_electronico.required' => 'El correo electrónico es obligatorio.',
            'correo_electronico.email' => 'Ingrese un correo electrónico válido.',
            'correo_electronico.max' => 'El correo electrónico no puede exceder 255 caracteres.',
            'correo_electronico.unique' => 'Ya existe un propietario con ese correo electrónico.',
            'estado.required' => 'Debe seleccionar un estado para el propietario.',
            'estado.boolean' => 'El estado del propietario no es válido.',
        ];
    }

    private function datosParaValidacionPropietario(Request $request): array
    {
        $datos = $request->all();

        if (isset($datos['nombre']) && is_string($datos['nombre'])) {
            $datos['nombre'] = preg_replace('/\s+/', ' ', trim($datos['nombre']));
        }

        if (isset($datos['telefono']) && is_string($datos['telefono'])) {
            $datos['telefono'] = preg_replace('/\D/', '', $datos['telefono']);
        }

        if (isset($datos['correo_electronico']) && is_string($datos['correo_electronico'])) {
            $datos['correo_electronico'] = strtolower(trim($datos['correo_electronico']));
        }

        if (isset($datos['direccion']) && is_string($datos['direccion'])) {
            $datos['direccion'] = preg_replace('/\s+/', ' ', trim($datos['direccion']));
        }

        return $datos;
    }
}
