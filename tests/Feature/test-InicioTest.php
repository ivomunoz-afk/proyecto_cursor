<?php

use Inertia\Testing\AssertableInertia as Assert;

it('H1 opens the home route with 200', function () {
    $this->get('/')->assertOk();
});

it('H2 renders the Welcome Inertia component', function () {
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Welcome'));
});

it('H3 resolves the home named route to /', function () {
    expect(route('home', absolute: false))->toBe('/');

    $this->get(route('home'))->assertOk();
});

it('II5 opens the module routes', function () {
    $this->get('/')->assertOk();
    $this->get('/unidades')->assertOk();
    $this->get('/solicitudes')->assertOk();
    $this->get('/responsables')->assertOk();
    $this->get('/historial')->assertOk();
});
