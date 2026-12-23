<?php

namespace App\Http\Requests;

use App\Models\Responsable;
use Illuminate\Contracts\Validation\ValidationRule;

class StoreResponsableRequest extends ResponsableFormRequest
{
    protected function prepareForValidation(): void
    {
        $nombre = $this->input('nombre');

        $this->merge([
            'nombre' => is_string($nombre) ? trim($nombre) : $nombre,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:'.Responsable::LONGITUD_NOMBRE],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre es obligatorio.',
            'nombre.string' => 'El nombre debe ser texto.',
            'nombre.max' => 'El nombre no puede superar 100 caracteres.',
        ];
    }
}
