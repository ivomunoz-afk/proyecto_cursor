<?php

namespace App\Http\Requests;

use App\Models\Solicitud;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class IndexSolicitudRequest extends SolicitudFormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'estado' => ['sometimes', 'string', Rule::in(['todas', ...Solicitud::estados()])],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', Rule::in([10, 25, 50])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'estado.in' => 'El estado debe ser todas, pendiente, en_proceso o cerrada.',
            'page.integer' => 'La página debe ser un entero.',
            'page.min' => 'La página debe ser mayor o igual que 1.',
            'per_page.integer' => 'La cantidad por página debe ser un entero.',
            'per_page.in' => 'La cantidad por página debe ser 10, 25 o 50.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Listado no válido.',
        ], 404));
    }
}
