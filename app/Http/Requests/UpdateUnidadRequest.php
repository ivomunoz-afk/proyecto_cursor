<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizaCamposUnidad;
use App\Models\Unidad;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateUnidadRequest extends UnidadFormRequest
{
    use NormalizaCamposUnidad;

    private bool $registroConsultado = false;

    private ?Unidad $registro = null;

    public function registro(): ?Unidad
    {
        if (! $this->registroConsultado) {
            $this->registro = Unidad::buscar($this->route('unidad'));
            $this->registroConsultado = true;
        }

        return $this->registro;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $registro = $this->registro();

        $reglas = $this->reglasCamposUnidad();

        if ($registro !== null) {
            $reglas['codigo'][] = Rule::in([$registro->codigo]);
        }

        $reglas['codigo'][] = Rule::unique('unidades', 'codigo')->ignore($this->route('unidad'));

        return $reglas;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->mensajesCamposUnidad(),
            'codigo.in' => 'El código no puede modificarse.',
        ];
    }
}
