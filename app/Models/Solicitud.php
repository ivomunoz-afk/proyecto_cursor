<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $unidad_id
 * @property string $tipo
 * @property string $titulo
 * @property string $descripcion
 * @property int|null $cantidad
 * @property string $estado
 * @property string $folio
 * @property Carbon|null $fecha_solicitud
 * @property int|null $responsable_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Unidad $unidad
 * @property-read Responsable|null $responsable
 * @property-read Collection<int, Asignacion> $asignaciones
 */
#[Fillable(['unidad_id', 'tipo', 'titulo', 'descripcion', 'cantidad', 'estado', 'folio', 'fecha_solicitud', 'responsable_id'])]
class Solicitud extends Model
{
    public const TIPO_MANTENIMIENTO = 'mantenimiento';

    public const TIPO_INSUMOS = 'insumos';

    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_EN_PROCESO = 'en_proceso';

    public const ESTADO_CERRADA = 'cerrada';

    public const LONGITUD_TITULO = 50;

    public const LONGITUD_DESCRIPCION = 255;

    protected $table = 'solicitudes';

    /**
     * @return list<string>
     */
    public static function tipos(): array
    {
        return [self::TIPO_MANTENIMIENTO, self::TIPO_INSUMOS];
    }

    /**
     * @return list<string>
     */
    public static function estados(): array
    {
        return [self::ESTADO_PENDIENTE, self::ESTADO_EN_PROCESO, self::ESTADO_CERRADA];
    }

    public static function buscar(mixed $identificador): ?self
    {
        if (! is_string($identificador) && ! is_int($identificador)) {
            return null;
        }

        return static::query()->with(['unidad', 'responsable'])->find($identificador);
    }

    public static function folioPara(int $id): string
    {
        return 'SOL-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * @return BelongsTo<Unidad, $this>
     */
    public function unidad(): BelongsTo
    {
        return $this->belongsTo(Unidad::class);
    }

    /**
     * @return BelongsTo<Responsable, $this>
     */
    public function responsable(): BelongsTo
    {
        return $this->belongsTo(Responsable::class);
    }

    /**
     * @return HasMany<Asignacion, $this>
     */
    public function asignaciones(): HasMany
    {
        return $this->hasMany(Asignacion::class);
    }

    public function puedeTransicionarA(string $estado): bool
    {
        return match ($this->estado) {
            self::ESTADO_PENDIENTE => $estado === self::ESTADO_EN_PROCESO,
            self::ESTADO_EN_PROCESO => $estado === self::ESTADO_CERRADA,
            default => false,
        };
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
            'fecha_solicitud' => 'datetime',
            'responsable_id' => 'integer',
        ];
    }
}
