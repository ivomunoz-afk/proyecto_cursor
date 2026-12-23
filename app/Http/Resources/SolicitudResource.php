<?php

namespace App\Http\Resources;

use App\Models\Solicitud;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Solicitud
 */
class SolicitudResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'unidad_id' => $this->unidad_id,
            'tipo' => $this->tipo,
            'titulo' => $this->titulo,
            'descripcion' => $this->descripcion,
            'cantidad' => $this->cantidad,
            'estado' => $this->estado,
            'folio' => $this->folio,
            'fecha_solicitud' => $this->fecha_solicitud,
            'responsable_id' => $this->responsable_id,
            'unidad' => [
                'id' => $this->unidad->id,
                'codigo' => $this->unidad->codigo,
                'nombre' => $this->unidad->nombre,
            ],
            'responsable' => $this->responsable === null ? null : [
                'id' => $this->responsable->id,
                'nombre' => $this->responsable->nombre,
                'activo' => $this->responsable->activo,
            ],
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
