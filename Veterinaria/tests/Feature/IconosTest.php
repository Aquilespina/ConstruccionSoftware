<?php

use App\Support\Iconos;

// La fuente se pide solo con los iconos de la lista: uno que falte se vería como texto
test('todos los iconos usados están en la lista', function () {
    $usados = [];
    foreach ([resource_path('views'), public_path('js')] as $carpeta) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($carpeta, FilesystemIterator::SKIP_DOTS)) as $archivo) {
            $texto = file_get_contents($archivo);
            preg_match_all('/<x-icono n="([a-z_]+)"|(?<!:)\bicono="([a-z_]+)"|class="icono" aria-hidden="true">([a-z_]+)</', $texto, $m);
            array_push($usados, ...array_filter([...$m[1], ...$m[2], ...$m[3]]));
        }
    }

    // El icono de cada especie lo elige una función
    preg_match('/function obtenerAvatarMascota.*?\n}/s', file_get_contents(public_path('js/recepcion/mascotas.js')), $funcion);
    preg_match_all("/return '([a-z_]+)'/", $funcion[0], $m);
    array_push($usados, ...$m[1], ...array_map(Iconos::especie(...), ['perro', 'gato', 'ave', 'reptil', '']));

    expect($usados)->not->toBeEmpty()
        ->and(array_values(array_diff(array_unique($usados), Iconos::LISTA)))->toBe([]);
});
