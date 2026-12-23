<?php

use App\Models\Solicitud;
use App\Models\Unidad;
use Illuminate\Support\Carbon;

function crearUnidadParaSolicitud(string $codigo = 'ADM-01', bool $activa = true): Unidad
{
    return Unidad::query()->create([
        'codigo' => $codigo,
        'nombre' => 'Mesa de entrada',
        'activa' => $activa,
    ]);
}

function payloadSolicitud(Unidad $unidad, array $extra = []): array
{
    return array_merge([
        'unidad_id' => $unidad->id,
        'tipo' => 'mantenimiento',
        'titulo' => '  Cambio de luminaria  ',
        'descripcion' => '  Reemplazar tubo del pasillo  ',
    ], $extra);
}

it('S1 creates a solicitud and recovers it after a new request', function () {
    $unidad = crearUnidadParaSolicitud();

    $creada = $this->postJson('/api/solicitudes', payloadSolicitud($unidad))
        ->assertCreated()
        ->assertJsonPath('data.titulo', 'Cambio de luminaria')
        ->assertJsonPath('data.descripcion', 'Reemplazar tubo del pasillo')
        ->json('data');

    expect($creada['fecha_solicitud'])->toBeString()->not->toBeEmpty();

    $persistida = Solicitud::query()->find($creada['id']);

    expect($persistida?->fecha_solicitud)->not->toBeNull()
        ->and($persistida?->titulo)->toBe('Cambio de luminaria');

    $this->getJson('/api/solicitudes/'.$creada['id'])
        ->assertOk()
        ->assertJsonPath('data.id', $creada['id'])
        ->assertJsonPath('data.folio', $creada['folio'])
        ->assertJsonPath('data.fecha_solicitud', $creada['fecha_solicitud']);
});

it('C1 persists a trimmed mantenimiento solicitud with fecha_solicitud assigned by Laravel', function () {
    Carbon::setTestNow('2026-12-22 15:30:00');
    $unidad = crearUnidadParaSolicitud();

    $creada = $this->postJson('/api/solicitudes', payloadSolicitud($unidad))
        ->assertCreated()
        ->assertJsonPath('data.titulo', 'Cambio de luminaria')
        ->assertJsonPath('data.descripcion', 'Reemplazar tubo del pasillo')
        ->assertJsonPath('data.cantidad', null)
        ->assertJsonPath('data.estado', 'pendiente')
        ->json('data');

    $persistida = Solicitud::query()->find($creada['id']);

    expect($persistida)->not->toBeNull()
        ->and($persistida?->fecha_solicitud?->equalTo(Carbon::parse('2026-12-22 15:30:00')))->toBeTrue()
        ->and($creada['fecha_solicitud'])->toBe($persistida?->fecha_solicitud?->toJSON());

    Carbon::setTestNow();
});

it('S2 rejects a missing or inactive unidad', function () {
    $unidad = crearUnidadParaSolicitud();

    $this->postJson('/api/solicitudes', payloadSolicitud($unidad, [
        'unidad_id' => 999,
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['unidad_id']);

    $inactiva = crearUnidadParaSolicitud('INA-01', false);

    $this->postJson('/api/solicitudes', payloadSolicitud($inactiva))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['unidad_id']);

    expect(Solicitud::query()->count())->toBe(0);
});

it('S3 validates cantidad according to tipo', function () {
    $unidad = crearUnidadParaSolicitud();

    $this->postJson('/api/solicitudes', payloadSolicitud($unidad, [
        'tipo' => 'insumos',
        'cantidad' => 3,
    ]))
        ->assertCreated()
        ->assertJsonPath('data.cantidad', 3);

    $this->postJson('/api/solicitudes', payloadSolicitud($unidad, [
        'tipo' => 'insumos',
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['cantidad']);

    $this->postJson('/api/solicitudes', payloadSolicitud($unidad, [
        'tipo' => 'insumos',
        'cantidad' => 0,
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['cantidad']);

    $this->postJson('/api/solicitudes', payloadSolicitud($unidad, [
        'cantidad' => 2,
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['cantidad']);

    $this->postJson('/api/solicitudes', payloadSolicitud($unidad, [
        'cantidad' => null,
    ]))
        ->assertCreated()
        ->assertJsonPath('data.cantidad', null);
});

it('S4 generates folio pendiente state and fecha_solicitud and ignores those values on create', function () {
    Carbon::setTestNow('2026-12-22 16:00:00');
    $unidad = crearUnidadParaSolicitud();

    $creada = $this->postJson('/api/solicitudes', payloadSolicitud($unidad, [
        'id' => 88,
        'estado' => 'cerrada',
        'folio' => 'SOL-999999',
        'fecha_solicitud' => '2020-01-01T00:00:00.000000Z',
    ]))
        ->assertCreated()
        ->assertJsonPath('data.estado', 'pendiente')
        ->assertJsonPath('data.folio', 'SOL-000001')
        ->assertJsonPath('data.id', 1)
        ->json('data');

    $persistida = Solicitud::query()->find(1);

    expect(Solicitud::query()->count())->toBe(1)
        ->and($persistida?->fecha_solicitud?->equalTo(Carbon::parse('2026-12-22 16:00:00')))->toBeTrue()
        ->and($creada['fecha_solicitud'])->toBe($persistida?->fecha_solicitud?->toJSON())
        ->and($creada['fecha_solicitud'])->not->toBe('2020-01-01T00:00:00.000000Z');

    Carbon::setTestNow();
});

it('S5 shows the solicitud with the associated unidad', function () {
    $unidad = crearUnidadParaSolicitud();

    $id = $this->postJson('/api/solicitudes', payloadSolicitud($unidad))
        ->assertCreated()
        ->json('data.id');

    $detalle = $this->getJson('/api/solicitudes/'.$id)
        ->assertOk()
        ->assertJsonPath('data.unidad.id', $unidad->id)
        ->assertJsonPath('data.unidad.codigo', 'ADM-01')
        ->assertJsonPath('data.unidad.nombre', 'Mesa de entrada')
        ->json('data');

    expect($detalle['fecha_solicitud'])->toBeString()->not->toBeEmpty();
});

it('S6 accepts only the allowed state transitions', function () {
    $unidad = crearUnidadParaSolicitud();
    $creada = $this->postJson('/api/solicitudes', payloadSolicitud($unidad))->json('data');
    $id = $creada['id'];
    $fechaSolicitud = $creada['fecha_solicitud'];

    $this->patchJson('/api/solicitudes/'.$id.'/estado', ['estado' => 'cerrada'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['estado']);

    $this->patchJson('/api/solicitudes/'.$id.'/estado', ['estado' => 'pendiente'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['estado']);

    $this->patchJson('/api/solicitudes/'.$id.'/estado', ['estado' => 'en_proceso'])
        ->assertOk()
        ->assertJsonPath('data.estado', 'en_proceso')
        ->assertJsonPath('data.fecha_solicitud', $fechaSolicitud);

    $this->patchJson('/api/solicitudes/'.$id.'/estado', ['estado' => 'pendiente'])
        ->assertUnprocessable();

    $this->patchJson('/api/solicitudes/'.$id.'/estado', ['estado' => 'cerrada'])
        ->assertOk()
        ->assertJsonPath('data.estado', 'cerrada')
        ->assertJsonPath('data.fecha_solicitud', $fechaSolicitud);

    $this->patchJson('/api/solicitudes/'.$id.'/estado', ['estado' => 'en_proceso'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['estado']);
});

it('S7 keeps solicitudes after deactivating the unidad and allows continuing them', function () {
    $unidad = crearUnidadParaSolicitud();
    $id = $this->postJson('/api/solicitudes', payloadSolicitud($unidad))->json('data.id');

    $this->patchJson('/api/unidades/'.$unidad->id.'/estado', ['activa' => false])
        ->assertOk();

    $this->getJson('/api/solicitudes/'.$id)
        ->assertOk()
        ->assertJsonPath('data.id', $id);

    $this->patchJson('/api/solicitudes/'.$id.'/estado', ['estado' => 'en_proceso'])
        ->assertOk()
        ->assertJsonPath('data.estado', 'en_proceso');
});

it('lists solicitudes by id descending with pagination meta and filters by estado', function () {
    $unidad = crearUnidadParaSolicitud();

    foreach (range(1, 11) as $numero) {
        $this->postJson('/api/solicitudes', payloadSolicitud($unidad, [
            'titulo' => 'Solicitud '.$numero,
        ]))->assertCreated();
    }

    $this->getJson('/api/solicitudes')
        ->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('data.0.titulo', 'Solicitud 11')
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonPath('meta.per_page', 10)
        ->assertJsonPath('meta.total', 11);

    $this->patchJson('/api/solicitudes/11/estado', ['estado' => 'en_proceso'])->assertOk();

    $this->getJson('/api/solicitudes?estado=en_proceso')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', 11)
        ->assertJsonPath('meta.total', 1);
});

it('returns 404 for an invalid list and for a missing solicitud', function () {
    $this->getJson('/api/solicitudes?estado=otro')
        ->assertNotFound()
        ->assertExactJson(['message' => 'Listado no válido.']);

    $this->getJson('/api/solicitudes?page=0')
        ->assertNotFound();

    $this->getJson('/api/solicitudes?per_page=15')
        ->assertNotFound();

    $this->getJson('/api/solicitudes/999')
        ->assertNotFound()
        ->assertExactJson(['message' => 'Solicitud no encontrada.']);
});

it('returns an empty list with last_page 1 when there are no solicitudes', function () {
    $this->getJson('/api/solicitudes')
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

it('L2 lists solicitud fields and the associated unidad', function () {
    $unidad = crearUnidadParaSolicitud();
    $this->postJson('/api/solicitudes', payloadSolicitud($unidad))->assertCreated();

    $listado = $this->getJson('/api/solicitudes')
        ->assertOk()
        ->assertJsonPath('data.0.folio', 'SOL-000001')
        ->assertJsonPath('data.0.unidad.id', $unidad->id)
        ->assertJsonPath('data.0.unidad.codigo', 'ADM-01')
        ->assertJsonPath('data.0.unidad.nombre', 'Mesa de entrada')
        ->assertJsonPath('data.0.responsable', null)
        ->assertJsonStructure([
            'data' => [[
                'id',
                'unidad_id',
                'tipo',
                'titulo',
                'descripcion',
                'cantidad',
                'estado',
                'folio',
                'fecha_solicitud',
                'responsable_id',
                'unidad' => ['id', 'codigo', 'nombre'],
                'responsable',
                'created_at',
                'updated_at',
            ]],
            'meta' => ['current_page', 'last_page', 'per_page', 'total'],
        ])
        ->json('data.0');

    expect($listado['fecha_solicitud'])->toBeString()->not->toBeEmpty();
});

it('L4 returns the remaining solicitud on page 2', function () {
    $unidad = crearUnidadParaSolicitud();

    foreach (range(1, 11) as $numero) {
        $this->postJson('/api/solicitudes', payloadSolicitud($unidad, [
            'titulo' => 'Solicitud '.$numero,
        ]))->assertCreated();
    }

    $this->getJson('/api/solicitudes?page=2')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.titulo', 'Solicitud 1')
        ->assertJsonPath('meta.current_page', 2)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonPath('meta.total', 11);
});

it('L5 accepts per_page 25 and 50', function () {
    $unidad = crearUnidadParaSolicitud();
    $this->postJson('/api/solicitudes', payloadSolicitud($unidad))->assertCreated();

    $this->getJson('/api/solicitudes?per_page=25')
        ->assertOk()
        ->assertJsonPath('meta.per_page', 25);

    $this->getJson('/api/solicitudes?per_page=50')
        ->assertOk()
        ->assertJsonPath('meta.per_page', 50);
});

it('L6 lists every estado when the filter is todas or omitted', function () {
    $unidad = crearUnidadParaSolicitud();
    $pendiente = $this->postJson('/api/solicitudes', payloadSolicitud($unidad, [
        'titulo' => 'Pendiente',
    ]))->json('data.id');
    $enProceso = $this->postJson('/api/solicitudes', payloadSolicitud($unidad, [
        'titulo' => 'En proceso',
    ]))->json('data.id');
    $cerrada = $this->postJson('/api/solicitudes', payloadSolicitud($unidad, [
        'titulo' => 'Cerrada',
    ]))->json('data.id');

    $this->patchJson('/api/solicitudes/'.$enProceso.'/estado', ['estado' => 'en_proceso'])->assertOk();
    $this->patchJson('/api/solicitudes/'.$cerrada.'/estado', ['estado' => 'en_proceso'])->assertOk();
    $this->patchJson('/api/solicitudes/'.$cerrada.'/estado', ['estado' => 'cerrada'])->assertOk();

    $this->getJson('/api/solicitudes')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('meta.total', 3);

    $this->getJson('/api/solicitudes?estado=todas')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('data.0.id', $cerrada)
        ->assertJsonPath('data.1.id', $enProceso)
        ->assertJsonPath('data.2.id', $pendiente);
});

it('L7 filters by estado before paginating', function () {
    $unidad = crearUnidadParaSolicitud();

    foreach (range(1, 11) as $numero) {
        $this->postJson('/api/solicitudes', payloadSolicitud($unidad, [
            'titulo' => 'Pendiente '.$numero,
        ]))->assertCreated();
    }

    $otra = $this->postJson('/api/solicitudes', payloadSolicitud($unidad, [
        'titulo' => 'En proceso',
    ]))->json('data.id');
    $this->patchJson('/api/solicitudes/'.$otra.'/estado', ['estado' => 'en_proceso'])->assertOk();

    $cerrada = $this->postJson('/api/solicitudes', payloadSolicitud($unidad, [
        'titulo' => 'Cerrada',
    ]))->json('data.id');
    $this->patchJson('/api/solicitudes/'.$cerrada.'/estado', ['estado' => 'en_proceso'])->assertOk();
    $this->patchJson('/api/solicitudes/'.$cerrada.'/estado', ['estado' => 'cerrada'])->assertOk();

    $this->getJson('/api/solicitudes?estado=pendiente')
        ->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('meta.total', 11)
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson('/api/solicitudes?estado=pendiente&page=2')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.estado', 'pendiente');

    $this->getJson('/api/solicitudes?estado=cerrada')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $cerrada);
});

it('L8 returns an empty page when the estado filter has no matches', function () {
    $unidad = crearUnidadParaSolicitud();
    $this->postJson('/api/solicitudes', payloadSolicitud($unidad))->assertCreated();

    $this->getJson('/api/solicitudes?estado=cerrada')
        ->assertOk()
        ->assertJsonPath('data', [])
        ->assertJsonPath('meta.total', 0)
        ->assertJsonPath('meta.last_page', 1);
});

it('L10 rejects a non integer page with the invalid list message', function () {
    $this->getJson('/api/solicitudes?page=abc')
        ->assertNotFound()
        ->assertExactJson(['message' => 'Listado no válido.']);

    $this->getJson('/api/solicitudes?page=0')
        ->assertExactJson(['message' => 'Listado no válido.']);

    $this->getJson('/api/solicitudes?per_page=15')
        ->assertExactJson(['message' => 'Listado no válido.']);
});

it('C5 builds the folio of a later id with at least six digits', function () {
    $unidad = crearUnidadParaSolicitud();
    $this->postJson('/api/solicitudes', payloadSolicitud($unidad))->assertCreated();

    $this->postJson('/api/solicitudes', payloadSolicitud($unidad, [
        'titulo' => 'Segunda solicitud',
    ]))
        ->assertCreated()
        ->assertJsonPath('data.id', 2)
        ->assertJsonPath('data.folio', 'SOL-000002');
});

it('C8 rejects a missing unidad_id', function () {
    $unidad = crearUnidadParaSolicitud();
    $payload = payloadSolicitud($unidad);
    unset($payload['unidad_id']);

    $this->postJson('/api/solicitudes', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['unidad_id']);

    expect(Solicitud::query()->count())->toBe(0);
});

it('C9 rejects a missing or invalid tipo', function () {
    $unidad = crearUnidadParaSolicitud();
    $sinTipo = payloadSolicitud($unidad);
    unset($sinTipo['tipo']);

    $this->postJson('/api/solicitudes', $sinTipo)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['tipo']);

    $this->postJson('/api/solicitudes', payloadSolicitud($unidad, [
        'tipo' => 'compra',
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['tipo']);

    expect(Solicitud::query()->count())->toBe(0);
});

it('C10 rejects a missing empty or spaces-only titulo', function () {
    $unidad = crearUnidadParaSolicitud();
    $sinTitulo = payloadSolicitud($unidad);
    unset($sinTitulo['titulo']);

    $this->postJson('/api/solicitudes', $sinTitulo)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['titulo']);

    $this->postJson('/api/solicitudes', payloadSolicitud($unidad, ['titulo' => '']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['titulo']);

    $this->postJson('/api/solicitudes', payloadSolicitud($unidad, ['titulo' => '   ']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['titulo']);

    expect(Solicitud::query()->count())->toBe(0);
});

it('C11 accepts a titulo of 50 characters after trim', function () {
    $unidad = crearUnidadParaSolicitud();
    $titulo = str_repeat('A', 50);

    $this->postJson('/api/solicitudes', payloadSolicitud($unidad, [
        'titulo' => '  '.$titulo.'  ',
    ]))
        ->assertCreated()
        ->assertJsonPath('data.titulo', $titulo);
});

it('C12 rejects a titulo of 51 characters after trim', function () {
    $unidad = crearUnidadParaSolicitud();

    $this->postJson('/api/solicitudes', payloadSolicitud($unidad, [
        'titulo' => '  '.str_repeat('A', 51).'  ',
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['titulo']);

    expect(Solicitud::query()->count())->toBe(0);
});

it('C13 rejects a missing empty or spaces-only descripcion', function () {
    $unidad = crearUnidadParaSolicitud();
    $sinDescripcion = payloadSolicitud($unidad);
    unset($sinDescripcion['descripcion']);

    $this->postJson('/api/solicitudes', $sinDescripcion)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['descripcion']);

    $this->postJson('/api/solicitudes', payloadSolicitud($unidad, ['descripcion' => '']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['descripcion']);

    $this->postJson('/api/solicitudes', payloadSolicitud($unidad, ['descripcion' => '   ']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['descripcion']);

    expect(Solicitud::query()->count())->toBe(0);
});

it('C14 accepts a descripcion of 255 characters after trim', function () {
    $unidad = crearUnidadParaSolicitud();
    $descripcion = str_repeat('B', 255);

    $this->postJson('/api/solicitudes', payloadSolicitud($unidad, [
        'descripcion' => '  '.$descripcion.'  ',
    ]))
        ->assertCreated()
        ->assertJsonPath('data.descripcion', $descripcion);
});

it('C15 rejects a descripcion of 256 characters after trim', function () {
    $unidad = crearUnidadParaSolicitud();

    $this->postJson('/api/solicitudes', payloadSolicitud($unidad, [
        'descripcion' => '  '.str_repeat('B', 256).'  ',
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['descripcion']);

    expect(Solicitud::query()->count())->toBe(0);
});

it('C17 rejects a negative or decimal cantidad for insumos', function () {
    $unidad = crearUnidadParaSolicitud();

    $this->postJson('/api/solicitudes', payloadSolicitud($unidad, [
        'tipo' => 'insumos',
        'cantidad' => -1,
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['cantidad']);

    $this->postJson('/api/solicitudes', payloadSolicitud($unidad, [
        'tipo' => 'insumos',
        'cantidad' => 1.5,
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['cantidad']);

    expect(Solicitud::query()->count())->toBe(0);
});

it('T6 rejects a missing or invalid estado on transition', function () {
    $unidad = crearUnidadParaSolicitud();
    $id = $this->postJson('/api/solicitudes', payloadSolicitud($unidad))->json('data.id');

    $this->patchJson('/api/solicitudes/'.$id.'/estado', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['estado']);

    $this->patchJson('/api/solicitudes/'.$id.'/estado', ['estado' => 'otro'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['estado']);

    expect(Solicitud::query()->find($id)?->estado)->toBe('pendiente');
});

it('T7 returns 404 when transitioning a missing solicitud', function () {
    $this->patchJson('/api/solicitudes/999/estado', ['estado' => 'en_proceso'])
        ->assertNotFound()
        ->assertExactJson(['message' => 'Solicitud no encontrada.']);
});

it('R1 does not edit or delete a solicitud with PUT or DELETE', function () {
    $unidad = crearUnidadParaSolicitud();
    $creada = $this->postJson('/api/solicitudes', payloadSolicitud($unidad))
        ->assertCreated()
        ->json('data');

    $this->putJson('/api/solicitudes/'.$creada['id'], [
        'titulo' => 'Titulo cambiado',
    ]);
    $this->deleteJson('/api/solicitudes/'.$creada['id']);

    $this->getJson('/api/solicitudes/'.$creada['id'])
        ->assertOk()
        ->assertJsonPath('data.titulo', 'Cambio de luminaria')
        ->assertJsonPath('data.folio', $creada['folio'])
        ->assertJsonPath('data.fecha_solicitud', $creada['fecha_solicitud']);

    expect(Solicitud::query()->count())->toBe(1);
});
