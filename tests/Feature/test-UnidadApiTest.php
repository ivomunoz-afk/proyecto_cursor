<?php

use App\Models\Unidad;

it('L1 lists an empty data array when there are no unidades', function () {
    $this->getJson('/api/unidades')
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

it('L2 lists active and inactive unidades with the data structure', function () {
    Unidad::query()->create([
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
        'activa' => true,
    ]);
    Unidad::query()->create([
        'codigo' => 'ADM-02',
        'nombre' => 'Archivo',
        'activa' => false,
    ]);

    $this->getJson('/api/unidades')
        ->assertOk()
        ->assertJsonStructure([
            'data' => [
                '*' => ['id', 'codigo', 'nombre', 'activa', 'created_at', 'updated_at'],
            ],
        ])
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.codigo', 'ADM-01')
        ->assertJsonPath('data.0.activa', true)
        ->assertJsonPath('data.1.codigo', 'ADM-02')
        ->assertJsonPath('data.1.activa', false);
});

it('L3 lists unidades ordered by codigo', function () {
    Unidad::query()->create([
        'codigo' => 'FIN-01',
        'nombre' => 'Finanzas',
        'activa' => true,
    ]);
    Unidad::query()->create([
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
        'activa' => true,
    ]);

    $this->getJson('/api/unidades')
        ->assertOk()
        ->assertJsonPath('data.0.codigo', 'ADM-01')
        ->assertJsonPath('data.1.codigo', 'FIN-01');
});

it('C1 creates a valid unidad with 201 and persists the normalized record', function () {
    $this->postJson('/api/unidades', [
        'codigo' => ' adm-01 ',
        'nombre' => '  Mesa de entrada  ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.codigo', 'ADM-01')
        ->assertJsonPath('data.nombre', 'Mesa de entrada')
        ->assertJsonPath('data.activa', true);

    $this->assertDatabaseCount('unidades', 1);
    $this->assertDatabaseHas('unidades', [
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
        'activa' => true,
    ]);
});

it('C2 ignores activa false on create and stores the unidad as active', function () {
    $this->postJson('/api/unidades', [
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
        'activa' => false,
    ])
        ->assertCreated()
        ->assertJsonPath('data.activa', true);

    $this->assertDatabaseHas('unidades', [
        'codigo' => 'ADM-01',
        'activa' => true,
    ]);
});

it('C3 rejects a duplicate normalized codigo with 422 and does not insert another row', function () {
    $this->postJson('/api/unidades', [
        'codigo' => 'adm-01',
        'nombre' => 'Mesa de entrada',
    ])->assertCreated();

    $this->postJson('/api/unidades', [
        'codigo' => ' ADM-01 ',
        'nombre' => 'Otra unidad',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Los datos enviados no son válidos.')
        ->assertJsonPath('errors.codigo.0', 'El código ya está en uso.');

    $this->assertDatabaseCount('unidades', 1);
    $this->assertDatabaseHas('unidades', [
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
    ]);
    $this->assertDatabaseMissing('unidades', [
        'nombre' => 'Otra unidad',
    ]);
});

it('C4 rejects a missing or null codigo with 422', function () {
    $this->postJson('/api/unidades', [
        'nombre' => 'Mesa de entrada',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['codigo']);

    $this->postJson('/api/unidades', [
        'codigo' => null,
        'nombre' => 'Mesa de entrada',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['codigo']);

    $this->assertDatabaseCount('unidades', 0);
});

it('C5 rejects an empty or blank codigo with 422 and does not insert a row', function () {
    $this->postJson('/api/unidades', [
        'codigo' => '',
        'nombre' => 'Mesa de entrada',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['codigo']);

    $this->postJson('/api/unidades', [
        'codigo' => '   ',
        'nombre' => 'Mesa de entrada',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['codigo']);

    $this->assertDatabaseCount('unidades', 0);
});

it('C6 accepts a codigo of 12 characters after trim', function () {
    $this->postJson('/api/unidades', [
        'codigo' => '  abcdefghijkl  ',
        'nombre' => 'Mesa de entrada',
    ])
        ->assertCreated()
        ->assertJsonPath('data.codigo', 'ABCDEFGHIJKL');

    $this->assertDatabaseHas('unidades', [
        'codigo' => 'ABCDEFGHIJKL',
    ]);
});

it('C7 rejects a codigo of 13 characters after trim and does not insert a row', function () {
    $this->postJson('/api/unidades', [
        'codigo' => '  abcdefghijklm  ',
        'nombre' => 'Mesa de entrada',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['codigo']);

    $this->assertDatabaseCount('unidades', 0);
});

it('C8 rejects a non textual codigo with 422', function () {
    $this->postJson('/api/unidades', [
        'codigo' => 123,
        'nombre' => 'Mesa de entrada',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['codigo']);

    $this->postJson('/api/unidades', [
        'codigo' => ['ADM-01'],
        'nombre' => 'Mesa de entrada',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['codigo']);

    $this->assertDatabaseCount('unidades', 0);
});

it('C9 rejects a missing or null nombre with 422', function () {
    $this->postJson('/api/unidades', [
        'codigo' => 'ADM-01',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nombre']);

    $this->postJson('/api/unidades', [
        'codigo' => 'ADM-01',
        'nombre' => null,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nombre']);

    $this->assertDatabaseCount('unidades', 0);
});

it('C10 rejects an empty nombre or a nombre made only of spaces with 422', function () {
    $this->postJson('/api/unidades', [
        'codigo' => 'ADM-01',
        'nombre' => '',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Los datos enviados no son válidos.')
        ->assertJsonValidationErrors(['nombre']);

    $this->postJson('/api/unidades', [
        'codigo' => 'ADM-02',
        'nombre' => '   ',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Los datos enviados no son válidos.')
        ->assertJsonValidationErrors(['nombre']);

    $this->assertDatabaseCount('unidades', 0);
});

it('C11 accepts a nombre of 80 characters after trimming outer spaces', function () {
    $nombre = str_repeat('A', 80);

    $this->postJson('/api/unidades', [
        'codigo' => 'ADM-01',
        'nombre' => '  '.$nombre.'  ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.nombre', $nombre);

    $this->assertDatabaseHas('unidades', [
        'codigo' => 'ADM-01',
        'nombre' => $nombre,
    ]);
});

it('C12 rejects a nombre of 81 characters after trim and does not insert a row', function () {
    $this->postJson('/api/unidades', [
        'codigo' => 'ADM-01',
        'nombre' => '  '.str_repeat('A', 81).'  ',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nombre']);

    $this->assertDatabaseCount('unidades', 0);
});

it('E1 updates a unidad keeping the same id and the same record count', function () {
    $unidad = Unidad::query()->create([
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
        'activa' => true,
    ]);

    $this->putJson("/api/unidades/{$unidad->id}", [
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa central',
    ])
        ->assertOk()
        ->assertJsonPath('data.id', $unidad->id)
        ->assertJsonPath('data.nombre', 'Mesa central');

    expect(Unidad::query()->count())->toBe(1);
    $this->assertDatabaseHas('unidades', [
        'id' => $unidad->id,
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa central',
    ]);
});

it('E2 updates a unidad without changing its own codigo', function () {
    $unidad = Unidad::query()->create([
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
        'activa' => true,
    ]);

    $this->putJson("/api/unidades/{$unidad->id}", [
        'codigo' => ' adm-01 ',
        'nombre' => 'Mesa central',
    ])
        ->assertOk()
        ->assertJsonPath('data.id', $unidad->id)
        ->assertJsonPath('data.codigo', 'ADM-01')
        ->assertJsonPath('data.nombre', 'Mesa central');

    $this->assertDatabaseHas('unidades', [
        'id' => $unidad->id,
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa central',
    ]);
});

it('E3 rejects using the codigo of another unidad', function () {
    $unidad = Unidad::query()->create([
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
        'activa' => true,
    ]);
    $otra = Unidad::query()->create([
        'codigo' => 'ADM-02',
        'nombre' => 'Archivo',
        'activa' => true,
    ]);

    $this->putJson("/api/unidades/{$unidad->id}", [
        'codigo' => 'ADM-02',
        'nombre' => 'Mesa de entrada',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Los datos enviados no son válidos.')
        ->assertJsonValidationErrors(['codigo']);

    $this->assertDatabaseCount('unidades', 2);
    $this->assertDatabaseHas('unidades', [
        'id' => $unidad->id,
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
    ]);
    $this->assertDatabaseHas('unidades', [
        'id' => $otra->id,
        'codigo' => 'ADM-02',
        'nombre' => 'Archivo',
    ]);
});

it('E4 rejects changing the codigo to a new unused value', function () {
    $unidad = Unidad::query()->create([
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
        'activa' => true,
    ]);

    $this->putJson("/api/unidades/{$unidad->id}", [
        'codigo' => 'ADM-99',
        'nombre' => 'Mesa de entrada',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['codigo']);

    $this->assertDatabaseHas('unidades', [
        'id' => $unidad->id,
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
    ]);
});

it('E5 rejects an empty or blank nombre on update and leaves the record unchanged', function () {
    $unidad = Unidad::query()->create([
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
        'activa' => true,
    ]);

    $this->putJson("/api/unidades/{$unidad->id}", [
        'codigo' => 'ADM-01',
        'nombre' => '',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nombre']);

    $this->putJson("/api/unidades/{$unidad->id}", [
        'codigo' => 'ADM-01',
        'nombre' => '   ',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nombre']);

    $this->assertDatabaseHas('unidades', [
        'id' => $unidad->id,
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
        'activa' => true,
    ]);
});

it('E6 ignores activa on put and keeps the current state', function () {
    $unidad = Unidad::query()->create([
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
        'activa' => true,
    ]);

    $this->putJson("/api/unidades/{$unidad->id}", [
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa central',
        'activa' => false,
    ])
        ->assertOk()
        ->assertJsonPath('data.nombre', 'Mesa central')
        ->assertJsonPath('data.activa', true);

    $this->assertDatabaseHas('unidades', [
        'id' => $unidad->id,
        'nombre' => 'Mesa central',
        'activa' => true,
    ]);
});

it('E7 rejects a put that omits codigo or nombre and leaves the record unchanged', function () {
    $unidad = Unidad::query()->create([
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
        'activa' => true,
    ]);

    $this->putJson("/api/unidades/{$unidad->id}", [
        'nombre' => 'Mesa central',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['codigo']);

    $this->putJson("/api/unidades/{$unidad->id}", [
        'codigo' => 'ADM-01',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nombre']);

    $this->assertDatabaseHas('unidades', [
        'id' => $unidad->id,
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
    ]);
});

it('E8 returns 404 when updating a unidad that does not exist', function () {
    $this->putJson('/api/unidades/999', [
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
    ])
        ->assertNotFound()
        ->assertExactJson(['message' => 'Unidad no encontrada.']);
});

it('S1 deactivates and reactivates a unidad without deleting it', function () {
    $unidad = Unidad::query()->create([
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
        'activa' => true,
    ]);

    $this->patchJson("/api/unidades/{$unidad->id}/estado", ['activa' => false])
        ->assertOk()
        ->assertJsonPath('data.id', $unidad->id)
        ->assertJsonPath('data.activa', false);

    $this->assertDatabaseHas('unidades', [
        'id' => $unidad->id,
        'codigo' => 'ADM-01',
        'activa' => false,
    ]);

    $this->patchJson("/api/unidades/{$unidad->id}/estado", ['activa' => true])
        ->assertOk()
        ->assertJsonPath('data.id', $unidad->id)
        ->assertJsonPath('data.activa', true);

    $this->assertDatabaseCount('unidades', 1);
    $this->assertDatabaseHas('unidades', [
        'id' => $unidad->id,
        'codigo' => 'ADM-01',
        'activa' => true,
    ]);
});

it('S2 changes only activa and leaves codigo and nombre unchanged', function () {
    $unidad = Unidad::query()->create([
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
        'activa' => true,
    ]);

    $this->patchJson("/api/unidades/{$unidad->id}/estado", ['activa' => false])
        ->assertOk()
        ->assertJsonPath('data.codigo', 'ADM-01')
        ->assertJsonPath('data.nombre', 'Mesa de entrada')
        ->assertJsonPath('data.activa', false);

    $this->assertDatabaseHas('unidades', [
        'id' => $unidad->id,
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
        'activa' => false,
    ]);
});

it('S3 rejects a missing null or textual activa and leaves the state unchanged', function () {
    $unidad = Unidad::query()->create([
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
        'activa' => true,
    ]);

    $this->patchJson("/api/unidades/{$unidad->id}/estado", [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['activa']);

    $this->patchJson("/api/unidades/{$unidad->id}/estado", ['activa' => null])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['activa']);

    $this->patchJson("/api/unidades/{$unidad->id}/estado", ['activa' => 'no'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['activa']);

    $this->assertDatabaseHas('unidades', [
        'id' => $unidad->id,
        'activa' => true,
    ]);
});

it('S4 returns 404 when changing the state of a unidad that does not exist', function () {
    $this->patchJson('/api/unidades/999/estado', ['activa' => false])
        ->assertNotFound()
        ->assertExactJson(['message' => 'Unidad no encontrada.']);
});

it('B1 searches unidades by codigo ignoring case', function () {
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

    $this->getJson('/api/unidades?q=adm-01')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.codigo', 'ADM-01');
});

it('B2 searches by a partial nombre and includes inactive matches', function () {
    Unidad::query()->create([
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
        'activa' => true,
    ]);
    Unidad::query()->create([
        'codigo' => 'ADM-02',
        'nombre' => 'Archivo central',
        'activa' => false,
    ]);

    $this->getJson('/api/unidades?q=archivo')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.codigo', 'ADM-02')
        ->assertJsonPath('data.0.activa', false);
});

it('B3 searches after trimming outer spaces from q', function () {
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

    $this->getJson('/api/unidades?q='.urlencode('  adm-01  '))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.codigo', 'ADM-01');
});

it('B4 treats an empty or blank q as the full list', function () {
    Unidad::query()->create([
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
        'activa' => true,
    ]);
    Unidad::query()->create([
        'codigo' => 'FIN-01',
        'nombre' => 'Finanzas',
        'activa' => false,
    ]);

    $this->getJson('/api/unidades?q=')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $this->getJson('/api/unidades?q='.urlencode('   '))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.codigo', 'ADM-01')
        ->assertJsonPath('data.1.codigo', 'FIN-01');
});

it('B5 returns an empty data array when search has no matches', function () {
    Unidad::query()->create([
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
        'activa' => true,
    ]);

    $this->getJson('/api/unidades?q=inexistente')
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

it('B6 orders several search matches by codigo', function () {
    Unidad::query()->create([
        'codigo' => 'FIN-02',
        'nombre' => 'Mesa de finanzas',
        'activa' => true,
    ]);
    Unidad::query()->create([
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
        'activa' => true,
    ]);
    Unidad::query()->create([
        'codigo' => 'LAB-01',
        'nombre' => 'Laboratorio',
        'activa' => true,
    ]);

    $this->getJson('/api/unidades?q=mesa')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.codigo', 'ADM-01')
        ->assertJsonPath('data.1.codigo', 'FIN-02');
});

it('R1 does not delete a unidad when delete is requested', function () {
    $unidad = Unidad::query()->create([
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
        'activa' => true,
    ]);

    $this->deleteJson("/api/unidades/{$unidad->id}");

    $this->assertDatabaseCount('unidades', 1);
    $this->assertDatabaseHas('unidades', [
        'id' => $unidad->id,
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
    ]);
});
