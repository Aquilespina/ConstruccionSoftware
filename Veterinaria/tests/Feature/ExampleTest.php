<?php

test('la raíz redirige al login', function () {
    $this->get('/')->assertRedirect(route('login'));
});

test('la página de login carga', function () {
    $this->withoutVite()->get('/login')->assertStatus(200);
});
