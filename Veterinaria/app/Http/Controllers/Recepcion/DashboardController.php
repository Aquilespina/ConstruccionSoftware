<?php

namespace App\Http\Controllers\Recepcion;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\Cita\Cita;

class DashboardController extends Controller
{
    public function stats(Request $request)
    {
        $hoy = Carbon::today();
        $inicioMes = Carbon::now()->startOfMonth();
        $propietarioTable = $this->propietarioTable();
        $timeColumn = $this->citaTimeColumn();
        $propietarioNameSql = $this->propietarioNameSql($propietarioTable);

        // Conteos
        $citasHoy = Cita::whereDate('fecha', $hoy)->where('estado', '!=', 'Cancelada')->count();
        // Consultas pendientes: citas con fecha estrictamente posterior al día de hoy
        $consultasPendientes = Cita::whereDate('fecha', '>', $hoy->toDateString())->where('estado', 'Programada')->count();

        // Pacientes nuevos del mes: mascotas cuya primera cita registrada cae en el mes actual
        $primerRegistroPacientes = Cita::query()
            ->select('id_mascota', DB::raw('MIN(fecha) as primera_fecha'))
            ->groupBy('id_mascota');

        $pacientesNuevos = DB::query()
            ->fromSub($primerRegistroPacientes, 'primeros_registros')
            ->whereDate('primera_fecha', '>=', $inicioMes)
            ->whereDate('primera_fecha', '<=', $hoy)
            ->count();

        // Pacientes ingresados en este momento
        $hospitalizaciones = DB::table('hospitalizacion')->whereIn('estado', ['Internado', 'Tratamiento'])->count();

        $citasBase = DB::table('cita as c')
            ->join('mascota as m', 'c.id_mascota', '=', 'm.id_mascota')
            ->join($propietarioTable . ' as p', 'm.id_propietario', '=', 'p.id_propietario')
            ->selectRaw(
                "c.fecha as fecha, c.$timeColumn as hora, m.nombre as paciente, $propietarioNameSql, c.estado as estado"
            )
            ->whereDate('c.fecha', '>=', $hoy->toDateString());

        // Próximas citas (hoy en adelante, cualquier estado)
        $proximasCitas = (clone $citasBase)
            ->orderBy('c.fecha')
            ->orderBy('c.' . $timeColumn)
            ->limit(5)
            ->get()
            ->map(fn ($c) => [
                'hora' => $c->hora,
                'fecha' => Carbon::parse($c->fecha)->format('Y-m-d'),
                'paciente' => $c->paciente ?? '-',
                'propietario' => $c->propietario ?? '-',
                'estado' => strtoupper((string) ($c->estado ?? '')),
            ]);

        // Pacientes en espera (citas programadas)
        $pacientesEspera = (clone $citasBase)
            ->whereRaw('LOWER(c.estado) = ?', ['programada'])
            ->orderBy('c.fecha')
            ->orderBy('c.' . $timeColumn)
            ->limit(5)
            ->get()
            ->map(fn ($c) => [
                'llego' => $c->hora,
                'paciente' => $c->paciente ?? '-',
                'propietario' => $c->propietario ?? '-',
                'estado' => 'En espera',
            ]);

        // Flujo clínico diario: todas las citas de hoy ordenadas por hora
        try {
            $flujoDiario = DB::table('cita as c')
                ->leftJoin('mascota as m', 'c.id_mascota', '=', 'm.id_mascota')
                ->leftJoin($propietarioTable . ' as p', 'm.id_propietario', '=', 'p.id_propietario')
                ->leftJoin('profesional as pr', 'c.rfc_profesional', '=', 'pr.rfc')
                ->selectRaw("c.id_cita, c.$timeColumn as hora, m.nombre as paciente, m.especie, $propietarioNameSql, p.telefono, pr.nombre as profesional, c.tipo_cita, c.estado")
                ->whereDate('c.fecha', $hoy->toDateString())
                ->orderBy('c.' . $timeColumn)
                ->limit(30)
                ->get()
                ->map(fn ($c) => [
                    'id_cita'     => $c->id_cita,
                    'especie'     => $c->especie,
                    'telefono'    => $c->telefono,
                    'hora'        => substr((string) ($c->hora ?? ''), 0, 5),
                    'paciente'    => $c->paciente ?? '-',
                    'propietario' => $c->propietario ?? '-',
                    'profesional' => $c->profesional ?? '-',
                    'tipo_cita'   => $c->tipo_cita ?? '-',
                    'estado'      => ucfirst(strtolower((string) ($c->estado ?? 'programada'))),
                ])
                ->values();
        } catch (\Throwable $e) {
            $flujoDiario = collect();
            report($e);
        }

        $activas = DB::table('hospitalizacion as h')
            ->join('mascota as m', 'h.id_mascota', '=', 'm.id_mascota')
            ->join($propietarioTable.' as p', 'm.id_propietario', '=', 'p.id_propietario')
            ->whereIn('h.estado', ['Internado', 'Tratamiento'])
            ->orderByDesc('h.fecha_ingreso')->limit(4)
            ->get(['h.id_hospitalizacion as id', 'h.estado', 'h.fecha_ingreso', 'm.nombre as paciente', 'm.especie', 'p.nombre as propietario'])
            ->map(fn ($h) => [...(array) $h, 'fecha_ingreso' => Carbon::parse($h->fecha_ingreso)->format('d/m/Y')]);

        $citasPorProfesional = DB::table('cita')->whereDate('fecha', $hoy->toDateString())->where('estado', 'Programada')
            ->selectRaw('rfc_profesional, COUNT(*) as total')->groupBy('rfc_profesional')->pluck('total', 'rfc_profesional');
        $profesionales = DB::table('profesional')->where('activo', 1)->orderBy('nombre')->limit(6)
            ->get(['rfc', 'nombre', 'especialidad', 'turno'])
            ->map(fn ($p) => [
                'nombre' => $p->nombre,
                'detalle' => implode(' · ', array_filter([$p->especialidad, $p->turno])),
                'citas' => (int) ($citasPorProfesional[$p->rfc] ?? 0),
            ]);

        return response()->json([
            'en_espera' => (int) $citasPorProfesional->sum(),
            'hospitalizaciones_activas' => $activas,
            'profesionales' => $profesionales,
            'citas_hoy' => $citasHoy,
            'pacientes_nuevos' => $pacientesNuevos,
            'consultas_pendientes' => $consultasPendientes,
            'hospitalizaciones' => $hospitalizaciones,
            'proximas_citas' => $proximasCitas,
            'pacientes_espera' => $pacientesEspera,
            'flujo_diario' => $flujoDiario,
        ])->withHeaders([
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma'        => 'no-cache',
            'Expires'       => '0',
        ]);
    }

    private function propietarioTable(): string
    {
        return Schema::hasTable('propietarios') ? 'propietarios' : 'propietario';
    }

    private function citaTimeColumn(): string
    {
        return Schema::hasColumn('cita', 'hora') ? 'hora' : 'horario';
    }

    private function propietarioNameSql(string $propietarioTable): string
    {
        if (Schema::hasColumn($propietarioTable, 'apellido')) {
            return "COALESCE(CONCAT(p.nombre, ' ', p.apellido), p.nombre) as propietario";
        }

        return 'p.nombre as propietario';
    }
}
