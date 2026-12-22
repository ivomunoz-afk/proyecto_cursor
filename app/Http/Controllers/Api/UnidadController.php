<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexUnidadRequest;
use App\Http\Requests\StoreUnidadRequest;
use App\Http\Requests\UpdateUnidadEstadoRequest;
use App\Http\Requests\UpdateUnidadRequest;
use App\Http\Resources\UnidadResource;
use App\Models\Unidad;
use Illuminate\Http\JsonResponse;

class UnidadController extends Controller
{
    public function index(IndexUnidadRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $termino = trim((string) ($datos['q'] ?? ''));
        $estado = $datos['estado'] ?? 'todas';
        $pagina = (int) ($datos['page'] ?? 1);
        $porPagina = (int) ($datos['per_page'] ?? 10);

        $consulta = Unidad::query()
            ->when($termino !== '', function ($query) use ($termino): void {
                $like = '%'.$this->escaparLike(mb_strtolower($termino)).'%';

                $query->where(function ($inner) use ($like): void {
                    $inner->whereRaw('LOWER(codigo) LIKE ? ESCAPE ?', [$like, '\\'])
                        ->orWhereRaw('LOWER(nombre) LIKE ? ESCAPE ?', [$like, '\\']);
                });
            })
            ->when($estado === 'activas', function ($query): void {
                $query->where('activa', true);
            })
            ->when($estado === 'inactivas', function ($query): void {
                $query->where('activa', false);
            })
            ->orderBy('codigo')
            ->orderBy('id');

        $resultado = $consulta->paginate(
            perPage: $porPagina,
            page: $pagina,
        );

        return response()->json([
            'data' => UnidadResource::collection($resultado->items())->resolve(),
            'meta' => [
                'current_page' => $resultado->currentPage(),
                'last_page' => max($resultado->lastPage(), 1),
                'per_page' => $resultado->perPage(),
                'total' => $resultado->total(),
            ],
        ]);
    }

    public function store(StoreUnidadRequest $request): JsonResponse
    {
        $unidad = Unidad::query()->create([
            'codigo' => $request->validated('codigo'),
            'nombre' => $request->validated('nombre'),
            'activa' => true,
        ]);

        return response()->json([
            'data' => (new UnidadResource($unidad))->resolve(),
        ], 201);
    }

    public function update(UpdateUnidadRequest $request, string $unidad): JsonResponse
    {
        $registro = $request->registro();

        if ($registro === null) {
            return $this->unidadNoEncontrada();
        }

        $registro->update([
            'codigo' => $request->validated('codigo'),
            'nombre' => $request->validated('nombre'),
        ]);

        return response()->json([
            'data' => (new UnidadResource($registro->refresh()))->resolve(),
        ]);
    }

    public function updateEstado(UpdateUnidadEstadoRequest $request, string $unidad): JsonResponse
    {
        $registro = Unidad::buscar($unidad);

        if ($registro === null) {
            return $this->unidadNoEncontrada();
        }

        $registro->update([
            'activa' => $request->boolean('activa'),
        ]);

        return response()->json([
            'data' => (new UnidadResource($registro->refresh()))->resolve(),
        ]);
    }

    private function unidadNoEncontrada(): JsonResponse
    {
        return response()->json(['message' => 'Unidad no encontrada.'], 404);
    }

    private function escaparLike(string $termino): string
    {
        return str_replace(
            ['\\', '%', '_'],
            ['\\\\', '\\%', '\\_'],
            $termino,
        );
    }
}
