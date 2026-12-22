<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexSolicitudRequest;
use App\Http\Requests\StoreSolicitudRequest;
use App\Http\Requests\UpdateSolicitudEstadoRequest;
use App\Http\Resources\SolicitudResource;
use App\Models\Solicitud;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class SolicitudController extends Controller
{
    public function index(IndexSolicitudRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $estado = $datos['estado'] ?? 'todas';
        $pagina = (int) ($datos['page'] ?? 1);
        $porPagina = (int) ($datos['per_page'] ?? 10);

        $consulta = Solicitud::query()
            ->with('unidad')
            ->when($estado !== 'todas', function ($query) use ($estado): void {
                $query->where('estado', $estado);
            })
            ->orderByDesc('id');

        $resultado = $consulta->paginate(
            perPage: $porPagina,
            page: $pagina,
        );

        return response()->json([
            'data' => SolicitudResource::collection($resultado->items())->resolve(),
            'meta' => [
                'current_page' => $resultado->currentPage(),
                'last_page' => max($resultado->lastPage(), 1),
                'per_page' => $resultado->perPage(),
                'total' => $resultado->total(),
            ],
        ]);
    }

    public function store(StoreSolicitudRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $tipo = $datos['tipo'];

        $solicitud = DB::transaction(function () use ($datos, $tipo): Solicitud {
            $solicitud = Solicitud::query()->create([
                'unidad_id' => $datos['unidad_id'],
                'tipo' => $tipo,
                'titulo' => $datos['titulo'],
                'descripcion' => $datos['descripcion'],
                'cantidad' => $tipo === Solicitud::TIPO_INSUMOS ? $datos['cantidad'] : null,
                'estado' => Solicitud::ESTADO_PENDIENTE,
                'folio' => 'TMP-'.uniqid(),
            ]);

            $solicitud->update([
                'folio' => Solicitud::folioPara($solicitud->id),
            ]);

            return $solicitud->refresh()->load('unidad');
        });

        return response()->json([
            'data' => (new SolicitudResource($solicitud))->resolve(),
        ], 201);
    }

    public function show(string $solicitud): JsonResponse
    {
        $registro = Solicitud::buscar($solicitud);

        if ($registro === null) {
            return $this->solicitudNoEncontrada();
        }

        return response()->json([
            'data' => (new SolicitudResource($registro))->resolve(),
        ]);
    }

    public function updateEstado(UpdateSolicitudEstadoRequest $request, string $solicitud): JsonResponse
    {
        $registro = Solicitud::buscar($solicitud);

        if ($registro === null) {
            return $this->solicitudNoEncontrada();
        }

        $estado = $request->validated('estado');

        if (! $registro->puedeTransicionarA($estado)) {
            return response()->json([
                'message' => 'Los datos enviados no son válidos.',
                'errors' => [
                    'estado' => ['La transición de estado no está permitida.'],
                ],
            ], 422);
        }

        $registro->update([
            'estado' => $estado,
        ]);

        return response()->json([
            'data' => (new SolicitudResource($registro->refresh()->load('unidad')))->resolve(),
        ]);
    }

    private function solicitudNoEncontrada(): JsonResponse
    {
        return response()->json(['message' => 'Solicitud no encontrada.'], 404);
    }
}
