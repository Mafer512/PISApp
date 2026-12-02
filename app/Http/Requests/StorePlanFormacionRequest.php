<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePlanFormacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $cursos = collect($this->input('cursos', []))
            ->map(function ($curso) {
                return [
                    'curso_id' =>
                        $curso['curso_id'] ?? null,

                    'orden' =>
                        $curso['orden'] ?? null,

                    'dia_habil_inicio' =>
                        ($curso['dia_habil_inicio'] ?? '') !== ''
                            ? $curso['dia_habil_inicio']
                            : null,

                    'duracion_dias_habiles' =>
                        ($curso['duracion_dias_habiles'] ?? '') !== ''
                            ? $curso['duracion_dias_habiles']
                            : null,

                    'duracion_horas' =>
                        ($curso['duracion_horas'] ?? '') !== ''
                            ? $curso['duracion_horas']
                            : null,

                    'obligatorio' =>
                        filter_var(
                            $curso['obligatorio'] ?? false,
                            FILTER_VALIDATE_BOOLEAN
                        ),

                    'observaciones' =>
                        filled($curso['observaciones'] ?? null)
                            ? trim($curso['observaciones'])
                            : null,
                ];
            })
            ->values()
            ->all();

        $this->merge([
            'codigo' =>
                strtoupper(
                    trim((string) $this->codigo)
                ),

            'nombre' =>
                trim((string) $this->nombre),

            'descripcion' =>
                filled($this->descripcion)
                    ? trim((string) $this->descripcion)
                    : null,

            'version' =>
                filled($this->version)
                    ? trim((string) $this->version)
                    : null,

            'activo' => true,

            'cursos' => $cursos,
        ]);
    }

    public function rules(): array
    {
        return [
            'perfil_id' => [
                'required',
                'integer',
                Rule::exists('perfiles', 'id')
                    ->where(
                        fn ($query) =>
                            $query->where('activo', true)
                    ),
            ],

            'modalidad_capacitacion_id' => [
                'required',
                'integer',
                Rule::exists(
                    'modalidades_capacitacion',
                    'id'
                )->where(
                    fn ($query) =>
                        $query->where('activo', true)
                ),
            ],

            'codigo' => [
                'required',
                'string',
                'max:50',
                Rule::unique(
                    'planes_formacion',
                    'codigo'
                ),
            ],

            'nombre' => [
                'required',
                'string',
                'max:150',
            ],

            'descripcion' => [
                'nullable',
                'string',
                'max:255',
            ],

            'version' => [
                'nullable',
                'string',
                'max:30',
            ],

            'cupo_minimo' => [
                'required',
                'integer',
                'min:1',
                'max:25',
            ],

            'cupo_maximo' => [
                'required',
                'integer',
                'min:1',
                'max:25',
                'gte:cupo_minimo',
            ],

            'activo' => [
                'required',
                'boolean',
            ],

            'cursos' => [
                'required',
                'array',
                'min:1',
            ],

            'cursos.*.curso_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('cursos', 'id')
                    ->where(
                        fn ($query) =>
                            $query->where('activo', true)
                    ),
            ],

            'cursos.*.orden' => [
                'required',
                'integer',
                'min:1',
                'distinct',
            ],

            'cursos.*.dia_habil_inicio' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'cursos.*.duracion_dias_habiles' => [
                'nullable',
                'numeric',
                'min:0.5',
            ],

            'cursos.*.duracion_horas' => [
                'nullable',
                'numeric',
                'min:0.01',
            ],

            'cursos.*.obligatorio' => [
                'required',
                'boolean',
            ],

            'cursos.*.observaciones' => [
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'perfil_id.required' =>
                'Selecciona el perfil del plan.',

            'perfil_id.exists' =>
                'El perfil seleccionado no está disponible.',

            'modalidad_capacitacion_id.required' =>
                'Selecciona la modalidad de capacitación.',

            'modalidad_capacitacion_id.exists' =>
                'La modalidad seleccionada no está disponible.',

            'codigo.required' =>
                'El código del plan es obligatorio.',

            'codigo.unique' =>
                'Ya existe un plan con ese código.',

            'nombre.required' =>
                'El nombre del plan es obligatorio.',

            'cupo_minimo.required' =>
                'El cupo mínimo es obligatorio.',

            'cupo_minimo.max' =>
                'El cupo mínimo no puede exceder 25 participantes.',

            'cupo_maximo.required' =>
                'El cupo máximo es obligatorio.',

            'cupo_maximo.max' =>
                'El cupo máximo no puede exceder 25 participantes.',

            'cupo_maximo.gte' =>
                'El cupo máximo debe ser igual o mayor al cupo mínimo.',

            'cursos.required' =>
                'El plan debe contener al menos un curso.',

            'cursos.min' =>
                'El plan debe contener al menos un curso.',

            'cursos.*.curso_id.required' =>
                'Selecciona el curso.',

            'cursos.*.curso_id.distinct' =>
                'Un curso no puede repetirse dentro del mismo plan.',

            'cursos.*.curso_id.exists' =>
                'Uno de los cursos seleccionados no está disponible.',

            'cursos.*.orden.required' =>
                'Todos los cursos deben tener un orden.',

            'cursos.*.orden.distinct' =>
                'No puede haber dos cursos con el mismo orden.',

            'cursos.*.dia_habil_inicio.min' =>
                'El día hábil de inicio debe comenzar en 1.',

            'cursos.*.duracion_dias_habiles.min' =>
                'La duración mínima es de 0.5 días hábiles.',

            'cursos.*.duracion_horas.min' =>
                'La duración en horas debe ser mayor que cero.',
        ];
    }
}
