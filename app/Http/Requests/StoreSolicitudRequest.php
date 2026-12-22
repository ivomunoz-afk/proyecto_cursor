<?php

namespace App\Http\Requests;

use App\Models\Solicitud;
use App\Models\Unidad;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSolicitudRequest extends SolicitudFormRequest
{
    protected function prepareForValidation(): void
    {
        $titulo = $this->input('titulo');
        $descripcion = $this->input('descripcion');

        $this->merge([
            'titulo' => is_string($titulo) ? trim($titulo) : $titulo,
            'descripcion' => is_string($descripcion) ? trim($descripcion) : $descripcion,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $reglasCantidad = $this->input('tipo') === Solicitud::TIPO_INSUMOS
            ? ['required', 'integer', 'min:1']
            : ['nullable'];

        return [
            'unidad_id' => ['required', 'integer', Rule::exists('unidades', 'id')],
            'tipo' => ['required', 'string', Rule::in(Solicitud::tipos())],
            'titulo' => ['required', 'string', 'max:'.Solicitud::LONGITUD_TITULO],
            'descripcion' => ['required', 'string', 'max:'.Solicitud::LONGITUD_DESCRIPCION],
            'cantidad' => $reglasCantidad,
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('unidad_id')) {
                return;
            }

            $unidad = Unidad::buscar($this->integer('unidad_id'));

            if ($unidad === null) {
                $validator->errors()->add('unidad_id', 'La unidad no existe.');

                return;
            }

            if (! $unidad->activa) {
                $validator->errors()->add('unidad_id', 'La unidad no está activa.');
            }

            if (
                $this->input('tipo') === Solicitud::TIPO_MANTENIMIENTO
                && $this->exists('cantidad')
                && $this->input('cantidad') !== null
            ) {
                $validator->errors()->add(
                    'cantidad',
                    'La cantidad debe omitirse o ser nula en mantenimiento.',
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'unidad_id.required' => 'La unidad es obligatoria.',
            'unidad_id.integer' => 'La unidad debe ser un identificador numérico.',
            'unidad_id.exists' => 'La unidad no existe.',
            'tipo.required' => 'El tipo es obligatorio.',
            'tipo.in' => 'El tipo debe ser mantenimiento o insumos.',
            'titulo.required' => 'El título es obligatorio.',
            'titulo.max' => 'El título no puede superar 50 caracteres.',
            'descripcion.required' => 'La descripción es obligatoria.',
            'descripcion.max' => 'La descripción no puede superar 255 caracteres.',
            'cantidad.required' => 'La cantidad es obligatoria para insumos.',
            'cantidad.integer' => 'La cantidad debe ser un entero.',
            'cantidad.min' => 'La cantidad debe ser mayor que 0.',
        ];
    }
}
