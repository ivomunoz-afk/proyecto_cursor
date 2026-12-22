<?php

namespace App\Http\Requests\Concerns;

use App\Support\ReglasUnidad;

trait NormalizaCamposUnidad
{
    protected function prepareForValidation(): void
    {
        $codigo = $this->input('codigo');
        $nombre = $this->input('nombre');

        $this->merge([
            'codigo' => is_string($codigo) ? mb_strtoupper(trim($codigo)) : $codigo,
            'nombre' => is_string($nombre) ? trim($nombre) : $nombre,
        ]);
    }

    /**
     * @return array{codigo: list<string>, nombre: list<string>}
     */
    protected function reglasCamposUnidad(): array
    {
        return ReglasUnidad::campos();
    }

    /**
     * @return array<string, string>
     */
    protected function mensajesCamposUnidad(): array
    {
        return ReglasUnidad::mensajes();
    }
}
