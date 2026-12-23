<?php

namespace App\Http\Controllers\Api;

use App\Actions\AsignarResponsableSolicitud;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexSolicitudRequest;
use App\Http\Requests\StoreSolicitudRequest;
use App\Http\Requests\UpdateSolicitudEstadoRequest;
use App\Http\Requests\UpdateSolicitudResponsableRequest;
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
        $responsable = $datos['responsable'] ?? 'todos';
        $pagina = (int) ($datos['page'] ?? 1);
        $porPagina = (int) ($datos['per_page'] ?? 10);

        $consulta = Solicitud::query()
            ->with(['unidad', 'responsable'])
            ->when($estado !== 'todas', function ($query) use ($estado): void {
                $query->where('estado', $estado);
            })
            ->when($responsable === 'sin_asignar', function ($query): void {
                $query->whereNull('responsable_id');
            })
            ->when(
                $responsable !== 'todos' && $responsable !== 'sin_asignar',
                function ($query) use ($responsable): void {
                    $query->where('responsable_id', (int) $responsable);
                },
            )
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
                'fecha_solicitud' => now(),
            ]);

            $solicitud->update([
                'folio' => Solicitud::folioPara($solicitud->id),
            ]);

            return $solicitud->refresh()->load(['unidad', 'responsable']);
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
            'data' => (new SolicitudResource($registro->refresh()->load(['unidad', 'responsable'])))->resolve(),
        ]);
    }

    public function updateResponsable(
        UpdateSolicitudResponsableRequest $request,
        string $solicitud,
        AsignarResponsableSolicitud $asignar,
    ): JsonResponse {
        $registro = Solicitud::buscar($solicitud);

        if ($registro === null) {
            return $this->solicitudNoEncontrada();
        }

        $resultado = $asignar->ejecutar($registro, $request->integer('responsable_id'));

        if ($resultado['ok'] === false) {
            return response()->json([
                'message' => 'Los datos enviados no son válidos.',
                'errors' => $resultado['errors'],
            ], 422);
        }

        return response()->json([
            'data' => (new SolicitudResource($resultado['solicitud']))->resolve(),
        ]);
    }

    private function solicitudNoEncontrada(): JsonResponse
    {
        return response()->json(['message' => 'Solicitud no encontrada.'], 404);
    }
}
