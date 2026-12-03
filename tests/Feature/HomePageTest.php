<?php

test('a magyar főoldal adatbázis nélkül bemutatja a garázs és tuning funkciókat', function () {
    config(['database.default' => 'unconfigured', 'session.driver' => 'file', 'cache.default' => 'file']);

    $this->get(route('home'))->assertOk()->assertViewIs('home')
        ->assertSee('Saját garázs.')->assertSee('Tuningműhely')->assertSee('Build Tracker')
        ->assertSee(asset('assets/css/style.css'), false)->assertSee(asset('assets/js/main.js'), false)
        ->assertSee(asset('assets/vendor/bootstrap.min.css'), false)->assertDontSee('tailwind', false);
});
