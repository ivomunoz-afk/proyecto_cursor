<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexAsignacionRequest;
use App\Http\Requests\IndexAsignacionSolicitudRequest;
use App\Http\Resources\AsignacionResource;
use App\Models\Asignacion;
use App\Models\Solicitud;
use App\Queries\ListarAsignaciones;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

class AsignacionController extends Controller
{
    public function index(
        IndexAsignacionRequest $request,
        ListarAsignaciones $listar,
    ): JsonResponse {
        return $this->respuestaListado($listar->ejecutar($request->validated()));
    }

    public function porSolicitud(
        IndexAsignacionSolicitudRequest $request,
        string $solicitud,
        ListarAsignaciones $listar,
    ): JsonResponse {
        $registro = Solicitud::buscar($solicitud);

        if ($registro === null) {
            return response()->json(['message' => 'Solicitud no encontrada.'], 404);
        }

        return $this->respuestaListado(
            $listar->ejecutar($request->validated(), $registro->id),
        );
    }

    /**
     * @param  LengthAwarePaginator<int, Asignacion>  $resultado
     */
    private function respuestaListado(LengthAwarePaginator $resultado): JsonResponse
    {
        return response()->json([
            'data' => AsignacionResource::collection($resultado->items())->resolve(),
            'meta' => [
                'current_page' => $resultado->currentPage(),
                'last_page' => max($resultado->lastPage(), 1),
                'per_page' => $resultado->perPage(),
                'total' => $resultado->total(),
            ],
        ]);
    }
}
