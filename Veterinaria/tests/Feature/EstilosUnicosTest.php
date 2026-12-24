<?php

// Los botones y estados se definen solo en shell.css; así todas las secciones se ven igual
test('ninguna sección redefine los botones ni los estados', function () {
    $archivos = array_merge(
        glob(public_path('css/recepcion/*.css')),
        [public_path('css/admin.css'), public_path('css/recepcion.css')],
        glob(resource_path('views/dash/recepcion/*.blade.php')),
        [resource_path('views/honorarios/show.blade.php')],
    );

    foreach ($archivos as $archivo) {
        $css = preg_replace('/@media print\s*\{(?:[^{}]*\{[^{}]*\})*[^{}]*\}/', '', file_get_contents($archivo));
        expect(preg_match('/^\s*\.(btn-(primary|secondary|outline|danger)|status-badge)\s*\{/m', $css))->toBe(0, basename($archivo));
    }
});
