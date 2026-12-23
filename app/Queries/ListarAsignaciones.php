<?php

namespace App\Queries;

use App\Models\Asignacion;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListarAsignaciones
{
    /**
     * @param  array{solicitud?: string|null, responsable?: string, page?: int|string, per_page?: int|string}  $datos
     * @return LengthAwarePaginator<int, Asignacion>
     */
    public function ejecutar(array $datos, ?int $solicitudId = null): LengthAwarePaginator
    {
        $responsable = $datos['responsable'] ?? 'todos';
        $pagina = (int) ($datos['page'] ?? 1);
        $porPagina = (int) ($datos['per_page'] ?? 10);
        $solicitudFiltro = $datos['solicitud'] ?? null;
        $filtroSolicitud = $solicitudId ?? (
            is_string($solicitudFiltro) && $solicitudFiltro !== ''
                ? (int) $solicitudFiltro
                : null
        );

        return Asignacion::query()
            ->with(['solicitud', 'responsable', 'responsableAnterior'])
            ->when($filtroSolicitud !== null, function ($query) use ($filtroSolicitud): void {
                $query->where('solicitud_id', $filtroSolicitud);
            })
            ->when(
                $responsable !== 'todos' && $responsable !== '',
                function ($query) use ($responsable): void {
                    $id = (int) $responsable;

                    $query->where(function ($consulta) use ($id): void {
                        $consulta->where('responsable_id', $id)
                            ->orWhere('responsable_anterior_id', $id);
                    });
                },
            )
            ->orderByDesc('asignado_en')
            ->orderByDesc('id')
            ->paginate(
                perPage: $porPagina,
                page: $pagina,
            );
    }
}
