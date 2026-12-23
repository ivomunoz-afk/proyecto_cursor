<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;

class UpdateSolicitudResponsableRequest extends SolicitudFormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'responsable_id' => ['required', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'responsable_id.required' => 'El responsable es obligatorio.',
            'responsable_id.integer' => 'El responsable debe ser un identificador numérico.',
        ];
    }
}
