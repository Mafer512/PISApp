<?php

namespace App\Http\Requests;

use App\Models\PlanFormacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreGrupoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'lugar' => $this->lugar
                ? trim($this->lugar)
                : null,

            'observaciones' => $this->observaciones
                ? trim($this->observaciones)
                : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'perfil_grupo_id' => [
                'required',
                'integer',
                Rule::exists('perfiles', 'id'),
            ],

            'modalidad_capacitacion_id' => [
                'required',
                'integer',
                Rule::exists(
                    'modalidades_capacitacion',
                    'id'
                )->where('activo', true),
            ],

            'plan_formacion_id' => [
                'required',
                'integer',
                Rule::exists(
                    'planes_formacion',
                    'id'
                )->where('activo', true),
            ],

            'modalidad_imparticion_id' => [
                'nullable',
                'integer',
                Rule::exists(
                    'modalidades_imparticion',
                    'id'
                )->where('activo', true),
            ],

            'codigo' => [
                'prohibited',
            ],

            'fecha_inicio' => [
                'required',
                'date',
            ],

            'lugar' => [
                'nullable',
                'string',
                'max:180',
            ],

            'observaciones' => [
                'nullable',
                'string',
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (
                    !$this->filled('plan_formacion_id') ||
                    !$this->filled('perfil_grupo_id') ||
                    !$this->filled('modalidad_capacitacion_id')
                ) {
                    return;
                }

                $plan = PlanFormacion::query()
                    ->find($this->input('plan_formacion_id'));

                if (!$plan) {
                    return;
                }

                if (
                    (int) $plan->perfil_id !==
                    (int) $this->input('perfil_grupo_id')
                ) {
                    $validator->errors()->add(
                        'plan_formacion_id',
                        'El plan de formación seleccionado no corresponde al perfil del grupo.'
                    );
                }

                if (
                    (int) $plan->modalidad_capacitacion_id !==
                    (int) $this->input(
                        'modalidad_capacitacion_id'
                    )
                ) {
                    $validator->errors()->add(
                        'plan_formacion_id',
                        'El plan de formación seleccionado no corresponde a la modalidad de capacitación elegida.'
                    );
                }

                if (!$plan->activo) {
                    $validator->errors()->add(
                        'plan_formacion_id',
                        'El plan de formación seleccionado está inactivo.'
                    );
                }

                // Norma institucional: mínimo 10 días naturales antes del inicio.
                // Se valida tanto en creación normal como desde lista Excel.
                if ($this->filled('fecha_inicio') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $this->input('fecha_inicio'))) {
                    try {
                        $minimo = \Carbon\CarbonImmutable::now('America/Mexico_City')
                            ->startOfDay()->addDays(10);
                        if (\Carbon\CarbonImmutable::parse($this->input('fecha_inicio'), 'America/Mexico_City')->lt($minimo)) {
                            $validator->errors()->add(
                                'fecha_inicio',
                                'La programación exige al menos 10 días de anticipación. Primera fecha permitida: '.$minimo->format('d/m/Y').'.'
                            );
                        }
                    } catch (\Throwable $e) {
                        // La regla estándar de fecha reporta los formatos inválidos.
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'perfil_grupo_id.required' =>
                'Selecciona el perfil del grupo.',

            'perfil_grupo_id.exists' =>
                'El perfil seleccionado no es válido.',

            'modalidad_capacitacion_id.required' =>
                'Selecciona la modalidad de capacitación.',

            'modalidad_capacitacion_id.exists' =>
                'La modalidad de capacitación seleccionada no es válida o está inactiva.',

            'plan_formacion_id.required' =>
                'Selecciona un plan de formación.',

            'plan_formacion_id.exists' =>
                'El plan de formación seleccionado no es válido o está inactivo.',

            'modalidad_imparticion_id.exists' =>
                'La modalidad de impartición seleccionada no es válida o está inactiva.',

            'codigo.prohibited' =>
                'El código se asigna automáticamente. Actualiza el formulario.',

            'fecha_inicio.required' =>
                'Selecciona la fecha de inicio del grupo.',

            'fecha_inicio.date' =>
                'La fecha de inicio no es válida.',

            'lugar.max' =>
                'El lugar no puede superar los 180 caracteres.',
        ];
    }
}
