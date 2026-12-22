<?php

use App\Http\Requests\StoreUnidadRequest;
use App\Http\Resources\UnidadResource;
use App\Models\Unidad;
use App\Support\ReglasUnidad;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

function normalizarAlta(array $datos): StoreUnidadRequest
{
    $request = StoreUnidadRequest::create('/api/unidades', 'POST', $datos);
    $request->setContainer(app());

    $method = new ReflectionMethod($request, 'prepareForValidation');
    $method->invoke($request);

    return $request;
}

it('U1 normalizes codigo with trim and uppercase before validation', function () {
    $request = normalizarAlta([
        'codigo' => ' adm-01 ',
        'nombre' => 'Mesa de entrada',
    ]);

    expect($request->input('codigo'))->toBe('ADM-01');
});

it('U2 trims nombre and turns a spaces-only nombre into an empty value', function () {
    $recortado = normalizarAlta([
        'codigo' => 'ADM-01',
        'nombre' => '  Mesa de entrada  ',
    ]);
    $soloEspacios = normalizarAlta([
        'codigo' => 'ADM-02',
        'nombre' => '   ',
    ]);

    expect($recortado->input('nombre'))->toBe('Mesa de entrada')
        ->and($soloEspacios->input('nombre'))->toBe('');
});

it('U3 applies codigo and nombre limits after normalization', function () {
    $valido = normalizarAlta([
        'codigo' => '  '.str_repeat('A', Unidad::LONGITUD_CODIGO).'  ',
        'nombre' => '  '.str_repeat('A', Unidad::LONGITUD_NOMBRE).'  ',
    ]);
    $invalido = normalizarAlta([
        'codigo' => '  '.str_repeat('A', Unidad::LONGITUD_CODIGO + 1).'  ',
        'nombre' => '  '.str_repeat('A', Unidad::LONGITUD_NOMBRE + 1).'  ',
    ]);

    $reglas = ReglasUnidad::campos();

    expect(Validator::make($valido->all(), $reglas)->passes())->toBeTrue()
        ->and(Validator::make($invalido->all(), $reglas)->fails())->toBeTrue()
        ->and(Validator::make($invalido->all(), $reglas)->errors()->has('codigo'))->toBeTrue()
        ->and(Validator::make($invalido->all(), $reglas)->errors()->has('nombre'))->toBeTrue();
});

it('U4 exposes the unidad resource fields', function () {
    $unidad = new Unidad([
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa de entrada',
        'activa' => true,
    ]);
    $unidad->id = 1;
    $unidad->created_at = Carbon::parse('2026-12-21T13:00:00.000000Z');
    $unidad->updated_at = Carbon::parse('2026-12-21T13:00:00.000000Z');

    $data = (new UnidadResource($unidad))->resolve(Request::create('/api/unidades'));

    expect($data)->toHaveKeys(['id', 'codigo', 'nombre', 'activa', 'created_at', 'updated_at'])
        ->and($data['id'])->toBe(1)
        ->and($data['codigo'])->toBe('ADM-01')
        ->and($data['nombre'])->toBe('Mesa de entrada')
        ->and($data['activa'])->toBeTrue();
});
