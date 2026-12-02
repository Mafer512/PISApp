<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreParticipanteGrupoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $personas = $this->input('personas', []);

        if (!is_array($personas)) {
            $personas = [$personas];
        }

        $personas = array_values(
            array_filter(
                $personas,
                fn ($id) =>
                    $id !== null
                    && $id !== ''
            )
        );

        $this->merge([
            'personas' => $personas,
        ]);
    }

    public function rules(): array
    {
        return [
            'personas' => [
                'required',
                'array',
                'min:1',
            ],

            'personas.*' => [
                'required',
                'integer',
                'distinct',

                Rule::exists(
                    'personas',
                    'id'
                )->where(
                    fn ($query) =>
                        $query->where(
                            'activo',
                            true
                        )
                ),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'personas.required' =>
                'Selecciona al menos una persona.',

            'personas.array' =>
                'La selección de participantes no es válida.',

            'personas.min' =>
                'Selecciona al menos una persona.',

            'personas.*.required' =>
                'La persona seleccionada no es válida.',

            'personas.*.integer' =>
                'La persona seleccionada no es válida.',

            'personas.*.distinct' =>
                'Una persona fue seleccionada más de una vez.',

            'personas.*.exists' =>
                'Una de las personas seleccionadas no existe o está inactiva.',
        ];
    }

    public function attributes(): array
    {
        return [
            'personas' =>
                'participantes',

            'personas.*' =>
                'participante',
        ];
    }
}