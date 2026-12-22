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
            'unidad' => [
                'id' => $this->unidad->id,
                'codigo' => $this->unidad->codigo,
                'nombre' => $this->unidad->nombre,
            ],
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
