<?php

use App\Models\Unidad;

function crearUnidadDeListado(string $codigo, bool $activa = true, string $nombre = 'Unidad'): Unidad
{
    return Unidad::query()->create([
        'codigo' => $codigo,
        'nombre' => $nombre,
        'activa' => $activa,
    ]);
}

it('returns the default page, page size and estado when listing', function () {
    crearUnidadDeListado('ADM-01');

    $this->getJson('/api/unidades')
        ->assertOk()
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('meta.last_page', 1)
        ->assertJsonPath('meta.per_page', 10)
        ->assertJsonPath('meta.total', 1)
        ->assertJsonCount(1, 'data');
});

it('filters by estado before paginating', function () {
    foreach (range(1, 12) as $numero) {
        crearUnidadDeListado(sprintf('ACT-%02d', $numero), true);
    }

    crearUnidadDeListado('INA-01', false, 'Inactiva');

    $this->getJson('/api/unidades?estado=activas&per_page=10&page=1')
        ->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('data.0.codigo', 'ACT-01')
        ->assertJsonPath('data.9.codigo', 'ACT-10')
        ->assertJsonPath('meta.total', 12)
        ->assertJsonPath('meta.last_page', 2);

    $codigos = $this->getJson('/api/unidades?estado=activas&per_page=10&page=2')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.current_page', 2)
        ->json('data.*.codigo');

    expect($codigos)->toBe(['ACT-11', 'ACT-12']);
});

it('searches before paginating and keeps codigo then id order', function () {
    crearUnidadDeListado('FIN-02', true, 'Mesa de finanzas');
    crearUnidadDeListado('ADM-01', true, 'Mesa de entrada');
    crearUnidadDeListado('LAB-01', true, 'Laboratorio');

    foreach (range(1, 9) as $numero) {
        crearUnidadDeListado(sprintf('MES-%02d', $numero), true, 'Mesa auxiliar');
    }

    $this->getJson('/api/unidades?q=mesa&per_page=10&page=1')
        ->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('data.0.codigo', 'ADM-01')
        ->assertJsonPath('meta.total', 11)
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson('/api/unidades?q=mesa&per_page=10&page=2')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.codigo', 'MES-09');
});

it('keeps wildcard characters literal inside a paginated search', function () {
    crearUnidadDeListado('ADM-01', true, 'Mesa de entrada');

    $this->getJson('/api/unidades?q='.urlencode('%').'&estado=todas&page=1&per_page=10')
        ->assertOk()
        ->assertExactJson([
            'data' => [],
            'meta' => [
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => 10,
                'total' => 0,
            ],
        ]);
});

it('rejects invalid list parameters with 422', function () {
    $this->getJson('/api/unidades?estado=otro')
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Los datos enviados no son válidos.')
        ->assertJsonValidationErrors(['estado']);

    $this->getJson('/api/unidades?page=0')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['page']);

    $this->getJson('/api/unidades?page=1.5')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['page']);

    $this->getJson('/api/unidades?per_page=15')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['per_page']);

    $this->getJson('/api/unidades?q[]=adm')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['q']);
});
