<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Une los pagos de honorarios (que registra recepción) con los movimientos del panel.
 */
class LibroFinanciero
{
    public static function entre(CarbonInterface $desde, CarbonInterface $hasta): Collection
    {
        $pagos = DB::table('pago_honorario as p')
            ->leftJoin('honorario as h', 'h.id_honorario', '=', 'p.id_honorario')
            ->leftJoin('mascota as m', 'm.id_mascota', '=', 'h.id_mascota')
            ->whereBetween('p.fecha_pago', [$desde->copy()->startOfDay(), $hasta->copy()->endOfDay()])
            ->get(['p.id_pago', 'p.id_honorario', 'p.monto', 'p.fecha_pago', 'm.nombre as mascota'])
            ->map(fn ($p) => [
                'id' => null,
                'fecha' => substr((string) $p->fecha_pago, 0, 10),
                'concepto' => "Pago del honorario #{$p->id_honorario}".($p->mascota ? " ({$p->mascota})" : ''),
                'categoria' => 'Honorarios',
                'monto' => (float) $p->monto,
                'tipo' => 'ingreso',
                'registrado_por' => null,
            ]);

        $movimientos = DB::table('movimiento_financiero as f')
            ->leftJoin('usuario as u', 'u.id_usuario', '=', 'f.registrado_por')
            ->whereDate('f.fecha', '>=', $desde->toDateString())
            ->whereDate('f.fecha', '<=', $hasta->toDateString())
            ->get(['f.*', 'u.nombre_usuario'])
            ->map(fn ($f) => [
                'id' => $f->id_movimiento,
                'fecha' => substr((string) $f->fecha, 0, 10),
                'concepto' => $f->concepto,
                'categoria' => $f->categoria,
                'monto' => (float) $f->monto,
                'tipo' => $f->tipo,
                'registrado_por' => $f->nombre_usuario,
            ]);

        return $pagos->concat($movimientos)->sortByDesc('fecha')->values();
    }

    public static function totales(Collection $libro): array
    {
        $ingresos = round($libro->where('tipo', 'ingreso')->sum('monto'), 2);
        $gastos = round($libro->where('tipo', 'gasto')->sum('monto'), 2);

        return ['ingresos' => $ingresos, 'gastos' => $gastos, 'balance' => round($ingresos - $gastos, 2)];
    }
}
