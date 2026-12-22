<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;

class UpdateUnidadEstadoRequest extends UnidadFormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'activa' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'activa.required' => 'El estado es obligatorio.',
            'activa.boolean' => 'El estado debe ser verdadero o falso.',
        ];
    }
}
