<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $solicitud_id
 * @property int $responsable_id
 * @property int|null $responsable_anterior_id
 * @property Carbon|null $asignado_en
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Solicitud $solicitud
 * @property-read Responsable $responsable
 * @property-read Responsable|null $responsableAnterior
 */
#[Fillable(['solicitud_id', 'responsable_id', 'responsable_anterior_id', 'asignado_en'])]
class Asignacion extends Model
{
    protected $table = 'asignaciones';

    /**
     * @return BelongsTo<Solicitud, $this>
     */
    public function solicitud(): BelongsTo
    {
        return $this->belongsTo(Solicitud::class);
    }

    /**
     * @return BelongsTo<Responsable, $this>
     */
    public function responsable(): BelongsTo
    {
        return $this->belongsTo(Responsable::class);
    }

    /**
     * @return BelongsTo<Responsable, $this>
     */
    public function responsableAnterior(): BelongsTo
    {
        return $this->belongsTo(Responsable::class, 'responsable_anterior_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'solicitud_id' => 'integer',
            'responsable_id' => 'integer',
            'responsable_anterior_id' => 'integer',
            'asignado_en' => 'datetime',
        ];
    }
}
