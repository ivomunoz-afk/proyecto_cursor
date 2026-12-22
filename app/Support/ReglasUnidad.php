<?php

namespace App\Support;

use App\Models\Unidad;

class ReglasUnidad
{
    /**
     * @return array{codigo: list<string>, nombre: list<string>}
     */
    public static function campos(): array
    {
        return [
            'codigo' => ['required', 'string', 'max:'.Unidad::LONGITUD_CODIGO],
            'nombre' => ['required', 'string', 'max:'.Unidad::LONGITUD_NOMBRE],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function mensajes(): array
    {
        return [
            'codigo.required' => 'El código es obligatorio.',
            'codigo.max' => 'El código no puede superar '.Unidad::LONGITUD_CODIGO.' caracteres.',
            'codigo.unique' => 'El código ya está en uso.',
            'nombre.required' => 'El nombre es obligatorio.',
            'nombre.max' => 'El nombre no puede superar '.Unidad::LONGITUD_NOMBRE.' caracteres.',
        ];
    }
}
