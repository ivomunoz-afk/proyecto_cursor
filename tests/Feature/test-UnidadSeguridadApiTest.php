<?php

use App\Models\Unidad;

it('escapes LIKE wildcards in q so percent and underscore are literal', function () {
    Unidad::query()->create([
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
        'activa' => true,
    ]);
    Unidad::query()->create([
        'codigo' => 'FIN-01',
        'nombre' => 'Finanzas',
        'activa' => true,
    ]);

    $this->getJson('/api/unidades?q='.urlencode('%'))
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $this->getJson('/api/unidades?q='.urlencode('_'))
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('allows mutating requests without Origin so the documented API clients keep working', function () {
    $this->postJson('/api/unidades', [
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
    ])
        ->assertCreated()
        ->assertJsonPath('data.codigo', 'ADM-01');
});

it('allows mutating requests from a local laboratory Origin', function () {
    $this->withHeaders([
        'Origin' => 'http://127.0.0.1:8000',
        'Accept' => 'application/json',
    ])->postJson('/api/unidades', [
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
    ])
        ->assertCreated()
        ->assertJsonPath('data.codigo', 'ADM-01');
});

it('rejects mutating requests from a foreign Origin', function () {
    $this->withHeaders([
        'Origin' => 'https://evil.example',
        'Accept' => 'application/json',
    ])->postJson('/api/unidades', [
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
    ])
        ->assertForbidden()
        ->assertJsonPath('message', 'Origen no permitido.');

    expect(Unidad::query()->count())->toBe(0);
});

it('does not reflect a wildcard CORS origin for the API', function () {
    $this->withHeaders([
        'Origin' => 'https://evil.example',
    ])->getJson('/api/unidades')
        ->assertOk()
        ->assertHeaderMissing('Access-Control-Allow-Origin');

    $this->withHeaders([
        'Origin' => 'http://127.0.0.1:8000',
    ])->getJson('/api/unidades')
        ->assertOk()
        ->assertHeader('Access-Control-Allow-Origin', 'http://127.0.0.1:8000');
});
