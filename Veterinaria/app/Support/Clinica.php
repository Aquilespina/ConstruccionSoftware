<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Datos que se editan en Configuración. Un valor vacío significa «sin restricción».
 */
class Clinica
{
    public const PREDETERMINADOS = [
        'nombre' => 'Clínica Veterinaria',
        'telefono' => null,
        'correo' => null,
        'direccion' => null,
        'hora_apertura' => null,
        'hora_cierre' => null,
        'duracion_cita' => null,
        'dias_trabajo' => null,
    ];

    public const DIAS = [1 => 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

    public static function datos(): array
    {
        // Si la tabla aún no existe o la base no responde, la app sigue con los valores predeterminados
        $guardados = rescue(fn () => DB::table('configuracion')->pluck('valor', 'clave')->all(), [], false);

        return array_merge(self::PREDETERMINADOS, array_filter(
            array_intersect_key($guardados, self::PREDETERMINADOS),
            fn ($valor) => $valor !== null && $valor !== ''
        ));
    }

    public static function contacto(array $datos): string
    {
        return implode(' · ', array_filter([$datos['direccion'], $datos['telefono'], $datos['correo']]));
    }

    /**
     * Devuelve [campo del formulario, motivo] si no se puede agendar en ese momento, o null si se puede.
     */
    public static function fueraDeHorario(string $fecha, string $hora): ?array
    {
        $datos = self::datos();
        $hora = substr($hora, 0, 5);

        if ($datos['dias_trabajo']) {
            $dia = Carbon::parse($fecha)->dayOfWeekIso;
            if (! in_array((string) $dia, explode(',', $datos['dias_trabajo']), true)) {
                return ['fecha', 'La clínica no atiende ese día ('.mb_strtolower(self::DIAS[$dia]).'). Para emergencias usa el tipo «Urgencia».'];
            }
        }

        if ($datos['hora_apertura'] && $datos['hora_cierre'] && ($hora < $datos['hora_apertura'] || $hora >= $datos['hora_cierre'])) {
            return ['horario', "El horario de atención es de {$datos['hora_apertura']} a {$datos['hora_cierre']}. Para emergencias usa el tipo «Urgencia»."];
        }

        return null;
    }
}
