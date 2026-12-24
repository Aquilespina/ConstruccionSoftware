<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cita\Cita;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    // La app guarda en UTC; «hoy» y «este mes» se calculan con la hora de la clínica.
    private const ZONA_HORARIA = 'America/Mexico_City';

    public function index()
    {
        $ahora = now(self::ZONA_HORARIA);
        $hoy = $ahora->toDateString();
        $inicioMes = $ahora->copy()->startOfMonth();
        $finMes = $ahora->copy()->endOfMonth();

        $honorariosPendientes = DB::table('honorario')->where('saldo_pendiente', '>', 0);

        return view('dash.admin', [
            'totales' => [
                'usuarios' => User::where('estado', 1)->count(),
                'mascotas' => DB::table('mascota')->where('estado', 1)->count(),
                'profesionales' => DB::table('profesional')->where('activo', 1)->count(),
                'ingresos' => (float) DB::table('pago_honorario')
                    ->whereBetween('fecha_pago', [$inicioMes->copy()->utc(), $finMes->copy()->utc()])
                    ->sum('monto'),
                'citas' => Cita::whereDate('fecha', '>=', $inicioMes->toDateString())
                    ->whereDate('fecha', '<=', $finMes->toDateString())
                    ->whereIn('estado', ['Programada', 'Completada'])
                    ->count(),
            ],
            'usuariosRecientes' => User::orderByDesc('id_usuario')->limit(5)->get(),
            'proximasCitas' => Cita::with(['mascota', 'profesional'])
                ->whereDate('fecha', '>=', $hoy)
                ->where('estado', 'Programada')
                ->orderBy('fecha')
                ->orderBy('horario')
                ->limit(5)
                ->get(),
            'alertas' => [
                'honorarios' => (clone $honorariosPendientes)->count(),
                'saldo' => (float) (clone $honorariosPendientes)->sum('saldo_pendiente'),
                'citasAtrasadas' => Cita::whereDate('fecha', '<', $hoy)->where('estado', 'Programada')->count(),
                'hospitalizados' => DB::table('hospitalizacion')->whereIn('estado', ['Internado', 'Tratamiento'])->count(),
            ],
        ]);
    }
}
