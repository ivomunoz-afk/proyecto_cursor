<?php

namespace App\Http\Requests;

use App\Models\Responsable;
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
            'responsable' => ['sometimes', 'string'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', Rule::in([10, 25, 50])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (! $this->exists('responsable') || $validator->errors()->has('responsable')) {
                return;
            }

            $valor = $this->input('responsable');

            if (! is_string($valor)) {
                $validator->errors()->add('responsable', 'El filtro de responsable no es válido.');

                return;
            }

            if (in_array($valor, ['todos', 'sin_asignar'], true)) {
                return;
            }

            if (
                ! ctype_digit($valor)
                || (int) $valor < 1
                || ! Responsable::query()->whereKey((int) $valor)->exists()
            ) {
                $validator->errors()->add('responsable', 'El filtro de responsable no es válido.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'estado.in' => 'El estado debe ser todas, pendiente, en_proceso o cerrada.',
            'responsable.string' => 'El filtro de responsable no es válido.',
            'page.integer' => 'La página debe ser un entero.',
            'page.min' => 'La página debe ser mayor o igual que 1.',
            'per_page.integer' => 'La cantidad por página debe ser un entero.',
            'per_page.in' => 'La cantidad por página debe ser 10, 25 o 50.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $errores = $validator->errors();

        if ($errores->has('responsable') && ! $errores->hasAny(['estado', 'page', 'per_page'])) {
            throw new HttpResponseException(response()->json([
                'message' => 'Los datos enviados no son válidos.',
                'errors' => $errores,
            ], 422));
        }

        throw new HttpResponseException(response()->json([
            'message' => 'Listado no válido.',
        ], 404));
    }
}
