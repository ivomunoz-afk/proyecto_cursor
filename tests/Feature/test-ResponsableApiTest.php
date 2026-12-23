<?php

use App\Models\Responsable;
use App\Models\Solicitud;
use App\Models\Unidad;

function crearUnidadParaResponsable(string $codigo = 'ADM-01'): Unidad
{
    return Unidad::query()->create([
        'codigo' => $codigo,
        'nombre' => 'Mesa de entrada',
        'activa' => true,
    ]);
}

function crearSolicitudParaResponsable(Unidad $unidad, array $extra = []): Solicitud
{
    $id = test()->postJson('/api/solicitudes', array_merge([
        'unidad_id' => $unidad->id,
        'tipo' => 'mantenimiento',
        'titulo' => 'Cambio de luminaria',
        'descripcion' => 'Reemplazar tubo del pasillo',
    ], $extra))->json('data.id');

    return Solicitud::query()->findOrFail($id);
}

it('A1 creates a trimmed active responsable and lists it', function () {
    $creado = $this->postJson('/api/responsables', [
        'nombre' => '  Responsable Demo  ',
        'activo' => false,
    ])
        ->assertCreated()
        ->assertExactJson([
            'data' => [
                'id' => 1,
                'nombre' => 'Responsable Demo',
                'activo' => true,
            ],
        ])
        ->json('data');

    $this->getJson('/api/responsables')
        ->assertOk()
        ->assertJsonPath('data.0.id', $creado['id'])
        ->assertJsonPath('data.0.nombre', 'Responsable Demo')
        ->assertJsonPath('data.0.activo', true)
        ->assertJsonPath('meta.total', 1);
});

it('A2 rejects an empty or oversized nombre', function () {
    $this->postJson('/api/responsables', ['nombre' => '   '])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nombre']);

    $this->postJson('/api/responsables', ['nombre' => str_repeat('A', 101)])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nombre']);

    expect(Responsable::query()->count())->toBe(0);
});

it('allows duplicate responsable names', function () {
    $this->postJson('/api/responsables', ['nombre' => 'Ana'])->assertCreated();
    $this->postJson('/api/responsables', ['nombre' => 'Ana'])->assertCreated();

    $this->getJson('/api/responsables')
        ->assertOk()
        ->assertJsonPath('meta.total', 2);
});

it('returns 404 for an invalid responsable list', function () {
    $this->getJson('/api/responsables?activo=otro')
        ->assertNotFound()
        ->assertExactJson(['message' => 'Listado no válido.']);

    $this->getJson('/api/responsables?page=0')->assertNotFound();
    $this->getJson('/api/responsables?per_page=15')->assertNotFound();
});

it('searches responsables by nombre without matching case and paginates', function () {
    foreach (['Ana Perez', 'Bruno Diaz', 'Carla Ana'] as $nombre) {
        $this->postJson('/api/responsables', ['nombre' => $nombre])->assertCreated();
    }

    $this->getJson('/api/responsables?q=ana')
        ->assertOk()
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('data.0.nombre', 'Ana Perez')
        ->assertJsonPath('data.1.nombre', 'Carla Ana');
});

it('A3 deactivates and reactivates a responsable without losing assignments', function () {
    $unidad = crearUnidadParaResponsable();
    $solicitud = crearSolicitudParaResponsable($unidad);
    $responsable = Responsable::query()->create([
        'nombre' => 'Ana',
        'activo' => true,
    ]);

    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/responsable', [
        'responsable_id' => $responsable->id,
    ])->assertOk();

    $this->patchJson('/api/responsables/'.$responsable->id.'/estado', [
        'activo' => false,
    ])
        ->assertOk()
        ->assertJsonPath('data.activo', false);

    $this->getJson('/api/solicitudes/'.$solicitud->id)
        ->assertOk()
        ->assertJsonPath('data.responsable.id', $responsable->id)
        ->assertJsonPath('data.responsable.activo', false);

    $this->patchJson('/api/responsables/'.$responsable->id.'/estado', [
        'activo' => true,
    ])
        ->assertOk()
        ->assertJsonPath('data.activo', true);

    expect($solicitud->refresh()->responsable_id)->toBe($responsable->id);
});

it('A4 assigns an open solicitud and shows the responsable in list and detail', function () {
    $unidad = crearUnidadParaResponsable();
    $solicitud = crearSolicitudParaResponsable($unidad);
    $responsable = Responsable::query()->create([
        'nombre' => 'Ana',
        'activo' => true,
    ]);

    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/responsable', [
        'responsable_id' => $responsable->id,
    ])
        ->assertOk()
        ->assertJsonPath('data.estado', 'pendiente')
        ->assertJsonPath('data.responsable.id', $responsable->id)
        ->assertJsonPath('data.responsable.nombre', 'Ana')
        ->assertJsonPath('data.responsable.activo', true);

    $this->getJson('/api/solicitudes')
        ->assertOk()
        ->assertJsonPath('data.0.responsable.id', $responsable->id);

    $this->getJson('/api/solicitudes/'.$solicitud->id)
        ->assertOk()
        ->assertJsonPath('data.responsable.nombre', 'Ana');
});

it('A5 rejects an inactive responsable without changing the solicitud', function () {
    $unidad = crearUnidadParaResponsable();
    $solicitud = crearSolicitudParaResponsable($unidad);
    $responsable = Responsable::query()->create([
        'nombre' => 'Ana',
        'activo' => false,
    ]);

    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/responsable', [
        'responsable_id' => $responsable->id,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['responsable_id']);

    expect($solicitud->refresh()->responsable_id)->toBeNull();
});

it('A6 rejects assignment on a closed solicitud', function () {
    $unidad = crearUnidadParaResponsable();
    $solicitud = crearSolicitudParaResponsable($unidad);
    $responsable = Responsable::query()->create([
        'nombre' => 'Ana',
        'activo' => true,
    ]);

    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/estado', [
        'estado' => 'en_proceso',
    ])->assertOk();
    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/estado', [
        'estado' => 'cerrada',
    ])->assertOk();

    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/responsable', [
        'responsable_id' => $responsable->id,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['responsable_id']);

    expect($solicitud->refresh()->responsable_id)->toBeNull()
        ->and($solicitud->estado)->toBe('cerrada');
});

it('A7 reassigns without changing the solicitud estado', function () {
    $unidad = crearUnidadParaResponsable();
    $solicitud = crearSolicitudParaResponsable($unidad);
    $ana = Responsable::query()->create(['nombre' => 'Ana', 'activo' => true]);
    $bruno = Responsable::query()->create(['nombre' => 'Bruno', 'activo' => true]);

    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/estado', [
        'estado' => 'en_proceso',
    ])->assertOk();

    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/responsable', [
        'responsable_id' => $ana->id,
    ])->assertOk();

    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/responsable', [
        'responsable_id' => $bruno->id,
    ])
        ->assertOk()
        ->assertJsonPath('data.estado', 'en_proceso')
        ->assertJsonPath('data.responsable.id', $bruno->id);
});

it('keeps the same assignment when repeating the current responsable', function () {
    $unidad = crearUnidadParaResponsable();
    $solicitud = crearSolicitudParaResponsable($unidad);
    $responsable = Responsable::query()->create([
        'nombre' => 'Ana',
        'activo' => true,
    ]);

    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/responsable', [
        'responsable_id' => $responsable->id,
    ])->assertOk();

    $antes = $solicitud->refresh()->updated_at;

    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/responsable', [
        'responsable_id' => $responsable->id,
    ])
        ->assertOk()
        ->assertJsonPath('data.responsable.id', $responsable->id);

    expect($solicitud->refresh()->updated_at?->equalTo($antes))->toBeTrue();
});

it('A9 filters solicitudes by responsable and estado with correct totals', function () {
    $unidad = crearUnidadParaResponsable();
    $ana = Responsable::query()->create(['nombre' => 'Ana', 'activo' => true]);
    $pendiente = crearSolicitudParaResponsable($unidad, ['titulo' => 'Pendiente Ana']);
    $enProceso = crearSolicitudParaResponsable($unidad, ['titulo' => 'Proceso Ana']);
    crearSolicitudParaResponsable($unidad, ['titulo' => 'Sin asignar']);

    $this->patchJson('/api/solicitudes/'.$pendiente->id.'/responsable', [
        'responsable_id' => $ana->id,
    ])->assertOk();
    $this->patchJson('/api/solicitudes/'.$enProceso->id.'/estado', [
        'estado' => 'en_proceso',
    ])->assertOk();
    $this->patchJson('/api/solicitudes/'.$enProceso->id.'/responsable', [
        'responsable_id' => $ana->id,
    ])->assertOk();

    $this->getJson('/api/solicitudes?responsable='.$ana->id.'&estado=pendiente')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.titulo', 'Pendiente Ana');

    $this->getJson('/api/solicitudes?responsable=sin_asignar')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.titulo', 'Sin asignar');
});

it('returns 422 for an invalid responsable filter on solicitudes', function () {
    $this->getJson('/api/solicitudes?responsable=otro')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['responsable']);

    $this->getJson('/api/solicitudes?responsable=999')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['responsable']);
});

it('A10 lists assignments of inactive responsables', function () {
    $unidad = crearUnidadParaResponsable();
    $solicitud = crearSolicitudParaResponsable($unidad);
    $responsable = Responsable::query()->create([
        'nombre' => 'Ana',
        'activo' => true,
    ]);

    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/responsable', [
        'responsable_id' => $responsable->id,
    ])->assertOk();
    $this->patchJson('/api/responsables/'.$responsable->id.'/estado', [
        'activo' => false,
    ])->assertOk();

    $this->getJson('/api/solicitudes?responsable='.$responsable->id)
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.responsable.activo', false);
});

it('A12 rejects assignment if the responsable is deactivated before save', function () {
    $unidad = crearUnidadParaResponsable();
    $solicitud = crearSolicitudParaResponsable($unidad);
    $responsable = Responsable::query()->create([
        'nombre' => 'Ana',
        'activo' => true,
    ]);

    $responsable->update(['activo' => false]);

    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/responsable', [
        'responsable_id' => $responsable->id,
    ])->assertUnprocessable();

    expect($solicitud->refresh()->responsable_id)->toBeNull();
});

it('returns 404 when assigning a missing solicitud or updating a missing responsable', function () {
    $this->patchJson('/api/solicitudes/999/responsable', ['responsable_id' => 1])
        ->assertNotFound()
        ->assertExactJson(['message' => 'Solicitud no encontrada.']);

    $this->patchJson('/api/responsables/999/estado', ['activo' => false])
        ->assertNotFound()
        ->assertExactJson(['message' => 'Responsable no encontrado.']);
});

it('opens the responsables inertia page', function () {
    $this->get('/responsables')->assertOk();
});
