<?php

namespace App\Http\Resources;

use App\Models\Asignacion;
use App\Models\Responsable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Asignacion
 */
class AsignacionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'asignado_en' => $this->asignado_en,
            'solicitud' => [
                'id' => $this->solicitud->id,
                'folio' => $this->solicitud->folio,
                'titulo' => $this->solicitud->titulo,
            ],
            'responsable' => $this->datosResponsable($this->responsable),
            'responsable_anterior' => $this->responsableAnterior === null
                ? null
                : $this->datosResponsable($this->responsableAnterior),
        ];
    }

    /**
     * @return array{id: int, nombre: string, activo: bool}
     */
    private function datosResponsable(Responsable $responsable): array
    {
        return [
            'id' => $responsable->id,
            'nombre' => $responsable->nombre,
            'activo' => $responsable->activo,
        ];
    }
}
