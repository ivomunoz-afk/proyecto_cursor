<?php

use App\Models\Asignacion;
use App\Models\Responsable;
use App\Models\Solicitud;
use App\Models\Unidad;
use Inertia\Testing\AssertableInertia as Assert;

function crearUnidadParaAsignacion(string $codigo = 'ADM-01'): Unidad
{
    return Unidad::query()->create([
        'codigo' => $codigo,
        'nombre' => 'Mesa de entrada',
        'activa' => true,
    ]);
}

function crearSolicitudParaAsignacion(Unidad $unidad): Solicitud
{
    $id = test()->postJson('/api/solicitudes', [
        'unidad_id' => $unidad->id,
        'tipo' => 'mantenimiento',
        'titulo' => 'Cambio de luminaria',
        'descripcion' => 'Reemplazar tubo del pasillo',
    ])->json('data.id');

    return Solicitud::query()->findOrFail($id);
}

function crearResponsableParaAsignacion(string $nombre, bool $activo = true): Responsable
{
    return Responsable::query()->create([
        'nombre' => $nombre,
        'activo' => $activo,
    ]);
}

it('HL1 lists an empty assignment history', function () {
    $this->getJson('/api/asignaciones')
        ->assertOk()
        ->assertJsonPath('data', [])
        ->assertJsonPath('meta.total', 0)
        ->assertJsonPath('meta.last_page', 1)
        ->assertJsonPath('meta.per_page', 10);
});

it('HA1 and HL2 records the first assignment in the history', function () {
    $unidad = crearUnidadParaAsignacion();
    $solicitud = crearSolicitudParaAsignacion($unidad);
    $responsable = crearResponsableParaAsignacion('Ana');

    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/responsable', [
        'responsable_id' => $responsable->id,
    ])->assertOk();

    $this->getJson('/api/asignaciones')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.solicitud.id', $solicitud->id)
        ->assertJsonPath('data.0.solicitud.folio', $solicitud->folio)
        ->assertJsonPath('data.0.responsable.id', $responsable->id)
        ->assertJsonPath('data.0.responsable.nombre', 'Ana')
        ->assertJsonPath('data.0.responsable_anterior', null);

    $this->getJson('/api/solicitudes/'.$solicitud->id.'/asignaciones')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.responsable.id', $responsable->id);
});

it('HA2 and HL3 records a reassignment with the previous responsable', function () {
    $unidad = crearUnidadParaAsignacion();
    $solicitud = crearSolicitudParaAsignacion($unidad);
    $ana = crearResponsableParaAsignacion('Ana');
    $bruno = crearResponsableParaAsignacion('Bruno');

    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/responsable', [
        'responsable_id' => $ana->id,
    ])->assertOk();
    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/responsable', [
        'responsable_id' => $bruno->id,
    ])->assertOk();

    $this->getJson('/api/asignaciones')
        ->assertOk()
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('data.0.responsable.id', $bruno->id)
        ->assertJsonPath('data.0.responsable_anterior.id', $ana->id)
        ->assertJsonPath('data.1.responsable.id', $ana->id)
        ->assertJsonPath('data.1.responsable_anterior', null);
});

it('HA3 and HL4 does not add history when repeating the same responsable', function () {
    $unidad = crearUnidadParaAsignacion();
    $solicitud = crearSolicitudParaAsignacion($unidad);
    $responsable = crearResponsableParaAsignacion('Ana');

    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/responsable', [
        'responsable_id' => $responsable->id,
    ])->assertOk();
    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/responsable', [
        'responsable_id' => $responsable->id,
    ])->assertOk();

    expect(Asignacion::query()->count())->toBe(1);
});

it('HA4 and HL5 does not add history when assignment is rejected', function () {
    $unidad = crearUnidadParaAsignacion();
    $solicitud = crearSolicitudParaAsignacion($unidad);
    $inactivo = crearResponsableParaAsignacion('Inactivo', false);
    $activo = crearResponsableParaAsignacion('Ana');

    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/responsable', [
        'responsable_id' => $inactivo->id,
    ])->assertUnprocessable();

    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/estado', [
        'estado' => 'en_proceso',
    ])->assertOk();
    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/estado', [
        'estado' => 'cerrada',
    ])->assertOk();
    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/responsable', [
        'responsable_id' => $activo->id,
    ])->assertUnprocessable();

    expect(Asignacion::query()->count())->toBe(0)
        ->and($solicitud->refresh()->responsable_id)->toBeNull();
});

it('HA5 and HL6 orders newest first and paginates', function () {
    $unidad = crearUnidadParaAsignacion();
    $responsable = crearResponsableParaAsignacion('Ana');

    foreach (range(1, 11) as $indice) {
        $solicitud = crearSolicitudParaAsignacion($unidad);
        $this->patchJson('/api/solicitudes/'.$solicitud->id.'/responsable', [
            'responsable_id' => $responsable->id,
        ])->assertOk();
    }

    $this->getJson('/api/asignaciones?per_page=10')
        ->assertOk()
        ->assertJsonPath('meta.total', 11)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonCount(10, 'data');

    $primera = $this->getJson('/api/asignaciones?per_page=10')->json('data.0.id');
    $ultima = Asignacion::query()->orderByDesc('asignado_en')->orderByDesc('id')->value('id');

    expect($primera)->toBe($ultima);

    $this->getJson('/api/asignaciones?page=2&per_page=10')
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

it('HA6 and HL7 filters history by responsable as new or previous', function () {
    $unidad = crearUnidadParaAsignacion();
    $solicitud = crearSolicitudParaAsignacion($unidad);
    $otra = crearSolicitudParaAsignacion($unidad);
    $ana = crearResponsableParaAsignacion('Ana');
    $bruno = crearResponsableParaAsignacion('Bruno');
    $carla = crearResponsableParaAsignacion('Carla');

    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/responsable', [
        'responsable_id' => $ana->id,
    ])->assertOk();
    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/responsable', [
        'responsable_id' => $bruno->id,
    ])->assertOk();
    $this->patchJson('/api/solicitudes/'.$otra->id.'/responsable', [
        'responsable_id' => $carla->id,
    ])->assertOk();

    $this->getJson('/api/asignaciones?responsable='.$ana->id)
        ->assertOk()
        ->assertJsonPath('meta.total', 2);

    $this->getJson('/api/asignaciones?responsable='.$carla->id)
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.responsable.id', $carla->id);
});

it('HL8 rejects invalid history filters and pagination', function () {
    $this->getJson('/api/asignaciones?responsable=999')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['responsable']);

    $this->getJson('/api/asignaciones?solicitud=999')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['solicitud']);

    $this->getJson('/api/asignaciones?page=0')
        ->assertNotFound()
        ->assertExactJson(['message' => 'Listado no válido.']);

    $this->getJson('/api/asignaciones?per_page=15')->assertNotFound();
});

it('HL9 lists history of one solicitud and returns 404 when missing', function () {
    $unidad = crearUnidadParaAsignacion();
    $solicitud = crearSolicitudParaAsignacion($unidad);
    $otra = crearSolicitudParaAsignacion($unidad);
    $responsable = crearResponsableParaAsignacion('Ana');

    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/responsable', [
        'responsable_id' => $responsable->id,
    ])->assertOk();
    $this->patchJson('/api/solicitudes/'.$otra->id.'/responsable', [
        'responsable_id' => $responsable->id,
    ])->assertOk();

    $this->getJson('/api/solicitudes/'.$solicitud->id.'/asignaciones')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.solicitud.id', $solicitud->id);

    $this->getJson('/api/solicitudes/999/asignaciones')
        ->assertNotFound()
        ->assertExactJson(['message' => 'Solicitud no encontrada.']);
});

it('HA7 and HL10 keeps inactive responsables visible in history', function () {
    $unidad = crearUnidadParaAsignacion();
    $solicitud = crearSolicitudParaAsignacion($unidad);
    $responsable = crearResponsableParaAsignacion('Ana');

    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/responsable', [
        'responsable_id' => $responsable->id,
    ])->assertOk();
    $this->patchJson('/api/responsables/'.$responsable->id.'/estado', [
        'activo' => false,
    ])->assertOk();

    $this->getJson('/api/asignaciones')
        ->assertOk()
        ->assertJsonPath('data.0.responsable.activo', false)
        ->assertJsonPath('data.0.responsable.nombre', 'Ana');
});

it('HA8 and HL11 keeps history readable after closing the solicitud', function () {
    $unidad = crearUnidadParaAsignacion();
    $solicitud = crearSolicitudParaAsignacion($unidad);
    $responsable = crearResponsableParaAsignacion('Ana');

    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/responsable', [
        'responsable_id' => $responsable->id,
    ])->assertOk();
    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/estado', [
        'estado' => 'en_proceso',
    ])->assertOk();
    $this->patchJson('/api/solicitudes/'.$solicitud->id.'/estado', [
        'estado' => 'cerrada',
    ])->assertOk();

    $this->getJson('/api/solicitudes/'.$solicitud->id.'/asignaciones')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.responsable.id', $responsable->id);
});

it('HA10 opens the history page', function () {
    $this->get('/historial')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Historial'));
});
