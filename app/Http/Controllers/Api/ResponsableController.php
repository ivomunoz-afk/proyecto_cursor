<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexResponsableRequest;
use App\Http\Requests\StoreResponsableRequest;
use App\Http\Requests\UpdateResponsableEstadoRequest;
use App\Http\Resources\ResponsableResource;
use App\Models\Responsable;
use Illuminate\Http\JsonResponse;

class ResponsableController extends Controller
{
    public function index(IndexResponsableRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $termino = trim((string) ($datos['q'] ?? ''));
        $activo = $datos['activo'] ?? 'todos';
        $pagina = (int) ($datos['page'] ?? 1);
        $porPagina = (int) ($datos['per_page'] ?? 10);

        $consulta = Responsable::query()
            ->when($termino !== '', function ($query) use ($termino): void {
                $like = '%'.$this->escaparLike(mb_strtolower($termino)).'%';

                $query->whereRaw('LOWER(nombre) LIKE ? ESCAPE ?', [$like, '\\']);
            })
            ->when($activo === 'activos', function ($query): void {
                $query->where('activo', true);
            })
            ->when($activo === 'inactivos', function ($query): void {
                $query->where('activo', false);
            })
            ->orderBy('nombre')
            ->orderBy('id');

        $resultado = $consulta->paginate(
            perPage: $porPagina,
            page: $pagina,
        );

        return response()->json([
            'data' => ResponsableResource::collection($resultado->items())->resolve(),
            'meta' => [
                'current_page' => $resultado->currentPage(),
                'last_page' => max($resultado->lastPage(), 1),
                'per_page' => $resultado->perPage(),
                'total' => $resultado->total(),
            ],
        ]);
    }

    public function store(StoreResponsableRequest $request): JsonResponse
    {
        $responsable = Responsable::query()->create([
            'nombre' => $request->validated('nombre'),
            'activo' => true,
        ]);

        return response()->json([
            'data' => (new ResponsableResource($responsable))->resolve(),
        ], 201);
    }

    public function updateEstado(UpdateResponsableEstadoRequest $request, string $responsable): JsonResponse
    {
        $registro = Responsable::buscar($responsable);

        if ($registro === null) {
            return $this->responsableNoEncontrado();
        }

        $registro->update([
            'activo' => $request->boolean('activo'),
        ]);

        return response()->json([
            'data' => (new ResponsableResource($registro->refresh()))->resolve(),
        ]);
    }

    private function responsableNoEncontrado(): JsonResponse
    {
        return response()->json(['message' => 'Responsable no encontrado.'], 404);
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
