<?php

use App\Http\Requests\StoreSolicitudRequest;
use App\Http\Resources\SolicitudResource;
use App\Models\Solicitud;
use App\Models\Unidad;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

function normalizarAltaSolicitud(array $datos): StoreSolicitudRequest
{
    $request = StoreSolicitudRequest::create('/api/solicitudes', 'POST', $datos);
    $request->setContainer(app());

    $method = new ReflectionMethod($request, 'prepareForValidation');
    $method->invoke($request);

    return $request;
}

it('SU1 trims titulo and descripcion and turns spaces-only values into empty strings', function () {
    $recortado = normalizarAltaSolicitud([
        'titulo' => '  Cambio de luminaria  ',
        'descripcion' => '  Reemplazar tubo del pasillo  ',
    ]);
    $soloEspacios = normalizarAltaSolicitud([
        'titulo' => '   ',
        'descripcion' => '   ',
    ]);

    expect($recortado->input('titulo'))->toBe('Cambio de luminaria')
        ->and($recortado->input('descripcion'))->toBe('Reemplazar tubo del pasillo')
        ->and($soloEspacios->input('titulo'))->toBe('')
        ->and($soloEspacios->input('descripcion'))->toBe('');
});

it('SU2 applies titulo and descripcion limits after trim', function () {
    $valido = normalizarAltaSolicitud([
        'unidad_id' => 1,
        'tipo' => 'mantenimiento',
        'titulo' => '  '.str_repeat('A', Solicitud::LONGITUD_TITULO).'  ',
        'descripcion' => '  '.str_repeat('B', Solicitud::LONGITUD_DESCRIPCION).'  ',
    ]);
    $invalido = normalizarAltaSolicitud([
        'unidad_id' => 1,
        'tipo' => 'mantenimiento',
        'titulo' => '  '.str_repeat('A', Solicitud::LONGITUD_TITULO + 1).'  ',
        'descripcion' => '  '.str_repeat('B', Solicitud::LONGITUD_DESCRIPCION + 1).'  ',
    ]);

    $reglasValidas = [
        'titulo' => ['required', 'string', 'max:'.Solicitud::LONGITUD_TITULO],
        'descripcion' => ['required', 'string', 'max:'.Solicitud::LONGITUD_DESCRIPCION],
    ];

    expect(Validator::make($valido->all(), $reglasValidas)->passes())->toBeTrue()
        ->and(Validator::make($invalido->all(), $reglasValidas)->fails())->toBeTrue()
        ->and(Validator::make($invalido->all(), $reglasValidas)->errors()->has('titulo'))->toBeTrue()
        ->and(Validator::make($invalido->all(), $reglasValidas)->errors()->has('descripcion'))->toBeTrue();
});

it('SU3 builds the folio from the id with at least six digits', function () {
    expect(Solicitud::folioPara(1))->toBe('SOL-000001')
        ->and(Solicitud::folioPara(12))->toBe('SOL-000012')
        ->and(Solicitud::folioPara(1000000))->toBe('SOL-1000000');
});

it('SU4 allows only the defined state transitions', function () {
    $pendiente = new Solicitud(['estado' => Solicitud::ESTADO_PENDIENTE]);
    $enProceso = new Solicitud(['estado' => Solicitud::ESTADO_EN_PROCESO]);
    $cerrada = new Solicitud(['estado' => Solicitud::ESTADO_CERRADA]);

    expect($pendiente->puedeTransicionarA(Solicitud::ESTADO_EN_PROCESO))->toBeTrue()
        ->and($pendiente->puedeTransicionarA(Solicitud::ESTADO_CERRADA))->toBeFalse()
        ->and($pendiente->puedeTransicionarA(Solicitud::ESTADO_PENDIENTE))->toBeFalse()
        ->and($enProceso->puedeTransicionarA(Solicitud::ESTADO_CERRADA))->toBeTrue()
        ->and($enProceso->puedeTransicionarA(Solicitud::ESTADO_PENDIENTE))->toBeFalse()
        ->and($enProceso->puedeTransicionarA(Solicitud::ESTADO_EN_PROCESO))->toBeFalse()
        ->and($cerrada->puedeTransicionarA(Solicitud::ESTADO_EN_PROCESO))->toBeFalse()
        ->and($cerrada->puedeTransicionarA(Solicitud::ESTADO_CERRADA))->toBeFalse();
});

it('SU5 exposes solicitud fields and the associated unidad', function () {
    $unidad = new Unidad([
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
        'activa' => true,
    ]);
    $unidad->id = 7;

    $solicitud = new Solicitud([
        'unidad_id' => 7,
        'tipo' => 'mantenimiento',
        'titulo' => 'Cambio de luminaria',
        'descripcion' => 'Reemplazar tubo del pasillo',
        'cantidad' => null,
        'estado' => 'pendiente',
        'folio' => 'SOL-000001',
        'fecha_solicitud' => '2026-12-22T13:00:00.000000Z',
    ]);
    $solicitud->id = 1;
    $solicitud->created_at = Carbon::parse('2026-12-22T13:00:00.000000Z');
    $solicitud->updated_at = Carbon::parse('2026-12-22T13:00:00.000000Z');
    $solicitud->setRelation('unidad', $unidad);
    $solicitud->setRelation('responsable', null);

    $data = (new SolicitudResource($solicitud))->resolve(Request::create('/api/solicitudes/1'));

    expect($data)->toHaveKeys([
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
        'unidad',
        'responsable',
        'created_at',
        'updated_at',
    ])
        ->and($data['folio'])->toBe('SOL-000001')
        ->and($data['fecha_solicitud'])->not->toBeNull()
        ->and(Carbon::parse($data['fecha_solicitud'])->equalTo(Carbon::parse('2026-12-22T13:00:00.000000Z')))->toBeTrue()
        ->and($data['unidad'])->toBe([
            'id' => 7,
            'codigo' => 'ADM-01',
            'nombre' => 'Mesa de entrada',
        ])
        ->and($data['responsable'])->toBeNull();
});

it('SU15 keeps fecha_solicitud out of the create validation rules', function () {
    $request = normalizarAltaSolicitud([
        'unidad_id' => 1,
        'tipo' => 'mantenimiento',
        'titulo' => 'Cambio de luminaria',
        'descripcion' => 'Reemplazar tubo del pasillo',
        'fecha_solicitud' => '2020-01-01T00:00:00.000000Z',
    ]);

    expect($request->rules())->not->toHaveKey('fecha_solicitud');
});
