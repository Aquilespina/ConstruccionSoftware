<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Producto;
use App\Models\Cita\Cita;
use App\Models\User;
use App\Support\Clinica;
use App\Support\LibroFinanciero;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function index()
    {
        $ahora = now();
        $hoy = $ahora->toDateString();
        $inicioMes = $ahora->copy()->startOfMonth();
        $finMes = $ahora->copy()->endOfMonth();

        $honorariosPendientes = DB::table('honorario')->where('saldo_pendiente', '>', 0);

        $horas = Cita::whereDate('fecha', $hoy)->where('estado', '!=', 'Cancelada')->pluck('horario')
            ->map(fn ($hora) => (int) substr((string) $hora, 0, 2));
        $clinica = Clinica::datos();
        $apertura = (int) substr($clinica['hora_apertura'] ?: '09:00', 0, 2);
        $cierre = max($apertura + 1, (int) substr($clinica['hora_cierre'] ?: '18:00', 0, 2));

        return view('dash.admin', [
            'agenda' => collect(range($apertura, $cierre - 1))->mapWithKeys(fn ($hora) => [$hora => $horas->contains($hora)]),
            'totales' => [
                'usuarios' => User::where('estado', 1)->count(),
                'mascotas' => DB::table('mascota')->where('estado', 1)->count(),
                'profesionales' => DB::table('profesional')->where('activo', 1)->count(),
                'ingresos' => LibroFinanciero::totales(LibroFinanciero::entre($inicioMes, $finMes))['ingresos'],
                'citas' => Cita::whereDate('fecha', '>=', $inicioMes->toDateString())
                    ->whereDate('fecha', '<=', $finMes->toDateString())
                    ->whereIn('estado', ['Programada', 'Completada'])
                    ->count(),
            ],
            'usuariosRecientes' => User::orderByDesc('id_usuario')->limit(5)->get(),
            'proximasCitas' => Cita::with(['mascota.propietario', 'profesional'])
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
                'stockBajo' => Producto::stockBajo()->count(),
            ],
        ]);
    }
}
