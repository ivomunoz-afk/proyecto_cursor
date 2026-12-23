<?php

namespace App\Actions;

use App\Models\Asignacion;
use App\Models\Responsable;
use App\Models\Solicitud;
use Illuminate\Support\Facades\DB;

class AsignarResponsableSolicitud
{
    /**
     * @return array{ok: true, solicitud: Solicitud}|array{ok: false, errors: array<string, list<string>>}
     */
    public function ejecutar(Solicitud $solicitud, int $responsableId): array
    {
        return DB::transaction(function () use ($solicitud, $responsableId): array {
            $registro = Solicitud::query()->lockForUpdate()->find($solicitud->id);

            if ($registro === null) {
                return [
                    'ok' => false,
                    'errors' => [
                        'responsable_id' => ['La solicitud no existe.'],
                    ],
                ];
            }

            if ($registro->estado === Solicitud::ESTADO_CERRADA) {
                return [
                    'ok' => false,
                    'errors' => [
                        'responsable_id' => ['La solicitud cerrada no admite cambios de asignación.'],
                    ],
                ];
            }

            $responsable = Responsable::query()->lockForUpdate()->find($responsableId);

            if ($responsable === null) {
                return [
                    'ok' => false,
                    'errors' => [
                        'responsable_id' => ['El responsable no existe.'],
                    ],
                ];
            }

            if (! $responsable->activo) {
                return [
                    'ok' => false,
                    'errors' => [
                        'responsable_id' => ['El responsable no está activo.'],
                    ],
                ];
            }

            if ((int) $registro->responsable_id !== $responsable->id) {
                $anteriorId = $registro->responsable_id;

                $registro->update([
                    'responsable_id' => $responsable->id,
                ]);

                Asignacion::query()->create([
                    'solicitud_id' => $registro->id,
                    'responsable_id' => $responsable->id,
                    'responsable_anterior_id' => $anteriorId,
                    'asignado_en' => now(),
                ]);
            }

            return [
                'ok' => true,
                'solicitud' => $registro->refresh()->load(['unidad', 'responsable']),
            ];
        });
    }
}
