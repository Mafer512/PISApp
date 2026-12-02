<?php

namespace App\Http\Requests;

use App\Models\TipoPersonal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePersonaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $tipo = TipoPersonal::query()
            ->find($this->input('tipo_personal_id'));

        $numeroEmpleado = $this->limpiarNullable(
            $this->input('numero_empleado')
        );

        $matriculaGn = $this->limpiarNullable(
            $this->input('matricula_gn')
        );

        /*
        |--------------------------------------------------------------------------
        | Campos que no aplican según el tipo de personal
        |--------------------------------------------------------------------------
        */

        if (
            $tipo
            && !$tipo->requiere_numero_empleado
        ) {
            $numeroEmpleado = null;
        }

        if (
            $tipo
            && !$tipo->requiere_matricula
        ) {
            $matriculaGn = null;
        }

        $curp = $this->limpiarNullable(
            $this->input('curp')
        );

        $this->merge([
            'nombres' => trim(
                (string) $this->input('nombres', '')
            ),

            'apellido_paterno' => trim(
                (string) $this->input(
                    'apellido_paterno',
                    ''
                )
            ),

            'apellido_materno' =>
                $this->limpiarNullable(
                    $this->input('apellido_materno')
                ),

            'curp' =>
                $curp !== null
                    ? strtoupper($curp)
                    : null,

            'numero_empleado' =>
                $numeroEmpleado,

            'matricula_gn' =>
                $matriculaGn,

            'puesto' =>
                $this->limpiarNullable(
                    $this->input('puesto')
                ),
        ]);
    }

    public function rules(): array
    {
        $tipo = TipoPersonal::query()
            ->find($this->input('tipo_personal_id'));

        $requiereCurp =
            $tipo?->requiere_curp ?? false;

        $requiereEmpleado =
            $tipo?->requiere_numero_empleado
            ?? false;

        $requiereMatricula =
            $tipo?->requiere_matricula
            ?? false;

        return [
            'tipo_personal_id' => [
                'required',
                'integer',
                'exists:tipos_personal,id',
            ],

            'clasificacion_personal_id' => [
                'required',
                'integer',
                'exists:clasificaciones_personal,id',
            ],

            'escolaridad_id' => [
                'required',
                'integer',
                'exists:escolaridades,id',
            ],

            'organizacion_id' => [
                'required',
                'integer',
                'exists:organizaciones,id',
            ],

            'area_id' => [
                'nullable',
                'integer',
                'exists:areas,id',
            ],

            'perfil_id' => [
                'required',
                'integer',
                'exists:perfiles,id',
            ],

            'nombres' => [
                'required',
                'string',
                'max:150',
            ],

            'apellido_paterno' => [
                'required',
                'string',
                'max:100',
            ],

            'apellido_materno' => [
                'nullable',
                'string',
                'max:100',
            ],

            'curp' => [
                $requiereCurp
                    ? 'required'
                    : 'nullable',

                'string',
                'size:18',

                Rule::unique(
                    'personas',
                    'curp'
                ),
            ],

            'numero_empleado' => [
                $requiereEmpleado
                    ? 'required'
                    : 'nullable',

                'string',
                'max:50',

                Rule::unique(
                    'personas',
                    'numero_empleado'
                ),
            ],

            'matricula_gn' => [
                $requiereMatricula
                    ? 'required'
                    : 'nullable',

                'string',
                'max:50',

                Rule::unique(
                    'personas',
                    'matricula_gn'
                ),
            ],

            'puesto' => [
                'nullable',
                'string',
                'max:150',
            ],

            'continuar_duplicado' => [
                'nullable',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'required' =>
                'Este campo es obligatorio.',

            'curp.size' =>
                'La CURP debe contener exactamente 18 caracteres.',

            'curp.unique' =>
                'Ya existe una persona registrada con esta CURP.',

            'numero_empleado.unique' =>
                'Este número de empleado ya está registrado.',

            'matricula_gn.unique' =>
                'Esta matrícula ya está registrada.',
        ];
    }

    private function limpiarNullable(
        mixed $valor
    ): ?string {
        $valor = trim(
            (string) ($valor ?? '')
        );

        return $valor !== ''
            ? $valor
            : null;
    }
}