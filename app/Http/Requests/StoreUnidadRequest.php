<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizaCamposUnidad;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreUnidadRequest extends UnidadFormRequest
{
    use NormalizaCamposUnidad;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $reglas = $this->reglasCamposUnidad();
        $reglas['codigo'][] = Rule::unique('unidades', 'codigo');

        return $reglas;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->mensajesCamposUnidad();
    }
}
