<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $codigo
 * @property string $nombre
 * @property bool $activa
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['codigo', 'nombre', 'activa'])]
class Unidad extends Model
{
    public const LONGITUD_CODIGO = 12;

    public const LONGITUD_NOMBRE = 80;

    protected $table = 'unidades';

    public static function buscar(mixed $identificador): ?self
    {
        if (! is_string($identificador) && ! is_int($identificador)) {
            return null;
        }

        return static::query()->find($identificador);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
        ];
    }
}
