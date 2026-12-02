<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCursoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'codigo' => strtoupper(trim((string) $this->codigo)),
            'nombre' => trim((string) $this->nombre),

            'formato_constancia_id' =>
                $this->formato_constancia_id ?: null,

            'escolaridad_minima_id' =>
                $this->escolaridad_minima_id ?: null,

            'descripcion' =>
                $this->descripcion !== null
                    ? trim((string) $this->descripcion)
                    : null,

            'tipo_contenido' =>
                $this->tipo_contenido !== null
                    ? trim((string) $this->tipo_contenido)
                    : null,

            'version_programa' =>
                $this->version_programa !== null
                    ? trim((string) $this->version_programa)
                    : null,

            'observaciones' =>
                $this->observaciones !== null
                    ? trim((string) $this->observaciones)
                    : null,

            'activo' => $this->has('activo')
                ? $this->boolean('activo')
                : true,
        ]);
    }

    public function rules(): array
    {
        return [
            'tipo_curso_id' => [
                'required',
                'integer',
                Rule::exists('tipos_curso', 'id'),
            ],

            'formato_constancia_id' => [
                'nullable',
                'integer',
                Rule::exists('formatos_constancia', 'id'),
            ],

            'escolaridad_minima_id' => [
                'nullable',
                'integer',
                Rule::exists('escolaridades', 'id'),
            ],

            'codigo' => [
                'required',
                'string',
                'max:30',
                Rule::unique('cursos', 'codigo'),
            ],

            'nombre' => [
                'required',
                'string',
                'max:180',
            ],

            'descripcion' => [
                'nullable',
                'string',
            ],

            'vigencia_meses' => [
                'nullable',
                'integer',
                'min:0',
                'max:65535',
            ],

            'calificacion_minima' => [
                'required',
                'numeric',
                'min:0',
                'max:100',
            ],

            'duracion_horas' => [
                'nullable',
                'numeric',
                'min:0',
                'max:9999.99',
            ],

            'duracion_dias' => [
                'nullable',
                'integer',
                'min:0',
                'max:65535',
            ],

            'tipo_contenido' => [
                'nullable',
                'string',
                'max:30',
            ],

            'version_programa' => [
                'nullable',
                'string',
                'max:50',
            ],

            'observaciones' => [
                'nullable',
                'string',
            ],

            'activo' => [
                'required',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'tipo_curso_id.required' =>
                'Selecciona el tipo de curso.',

            'tipo_curso_id.exists' =>
                'El tipo de curso seleccionado no existe.',

            'formato_constancia_id.exists' =>
                'El formato de constancia seleccionado no existe.',

            'escolaridad_minima_id.exists' =>
                'La escolaridad seleccionada no existe.',

            'codigo.required' =>
                'El código del curso es obligatorio.',

            'codigo.unique' =>
                'Ya existe un curso con ese código.',

            'codigo.max' =>
                'El código no puede exceder 30 caracteres.',

            'nombre.required' =>
                'El nombre del curso es obligatorio.',

            'nombre.max' =>
                'El nombre no puede exceder 180 caracteres.',

            'calificacion_minima.required' =>
                'La calificación mínima es obligatoria.',

            'calificacion_minima.numeric' =>
                'La calificación mínima debe ser numérica.',

            'calificacion_minima.min' =>
                'La calificación mínima no puede ser menor que 0.',

            'calificacion_minima.max' =>
                'La calificación mínima no puede ser mayor que 100.',

            'vigencia_meses.integer' =>
                'La vigencia debe expresarse en meses enteros.',

            'duracion_horas.numeric' =>
                'La duración en horas debe ser numérica.',

            'duracion_dias.integer' =>
                'La duración en días debe ser un número entero.',
        ];
    }
}