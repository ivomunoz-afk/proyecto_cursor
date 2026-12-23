<?php

namespace App\Http\Requests;

use App\Models\Responsable;
use App\Models\Solicitud;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class IndexAsignacionRequest extends AsignacionFormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'solicitud' => ['sometimes', 'nullable', 'string'],
            'responsable' => ['sometimes', 'string'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', Rule::in([10, 25, 50])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $this->validarSolicitud($validator);
            $this->validarResponsable($validator);
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'solicitud.string' => 'El filtro de solicitud no es válido.',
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

        if (
            $errores->hasAny(['solicitud', 'responsable'])
            && ! $errores->hasAny(['page', 'per_page'])
        ) {
            throw new HttpResponseException(response()->json([
                'message' => 'Los datos enviados no son válidos.',
                'errors' => $errores,
            ], 422));
        }

        throw new HttpResponseException(response()->json([
            'message' => 'Listado no válido.',
        ], 404));
    }

    private function validarSolicitud(Validator $validator): void
    {
        if (! $this->exists('solicitud') || $validator->errors()->has('solicitud')) {
            return;
        }

        $valor = $this->input('solicitud');

        if ($valor === null || $valor === '') {
            return;
        }

        if (
            ! is_string($valor)
            || ! ctype_digit($valor)
            || (int) $valor < 1
            || ! Solicitud::query()->whereKey((int) $valor)->exists()
        ) {
            $validator->errors()->add('solicitud', 'El filtro de solicitud no es válido.');
        }
    }

    private function validarResponsable(Validator $validator): void
    {
        if (! $this->exists('responsable') || $validator->errors()->has('responsable')) {
            return;
        }

        $valor = $this->input('responsable');

        if (! is_string($valor)) {
            $validator->errors()->add('responsable', 'El filtro de responsable no es válido.');

            return;
        }

        if ($valor === 'todos') {
            return;
        }

        if (
            ! ctype_digit($valor)
            || (int) $valor < 1
            || ! Responsable::query()->whereKey((int) $valor)->exists()
        ) {
            $validator->errors()->add('responsable', 'El filtro de responsable no es válido.');
        }
    }
}
