@extends('layouts.app')

@section('title', 'PISApp - Nuevo grupo')
@section('page-title', 'Nuevo grupo')

@push('styles')
    .form-card {
        padding: 25px;
    }

    .form-section {
        margin-bottom: 28px;
    }

    .section-title {
        margin-bottom: 18px;
        padding-bottom: 10px;
        border-bottom: 1px solid #e5e7eb;
        font-size: 17px;
        font-weight: 700;
        color: #17233c;
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
    }

    .field {
        display: flex;
        flex-direction: column;
        gap: 7px;
    }

    .field.full {
        grid-column: 1 / -1;
    }

    label {
        font-size: 14px;
        font-weight: 600;
        color: #374151;
    }

    input,
    select,
    textarea {
        width: 100%;
        padding: 11px 12px;
        border: 1px solid #d1d5db;
        border-radius: 7px;
        background: white;
        color: #1f2937;
        font-size: 14px;
    }

    textarea {
        min-height: 100px;
        resize: vertical;
    }

    input:focus,
    select:focus,
    textarea:focus {
        outline: none;
        border-color: #475569;
        box-shadow: 0 0 0 2px rgba(71, 85, 105, 0.12);
    }

    .required {
        color: #b91c1c;
    }

    .help {
        font-size: 12px;
        color: #6b7280;
    }

    .error {
        font-size: 12px;
        color: #b91c1c;
    }

    .error-box {
        margin-bottom: 22px;
        padding: 16px 18px;
        border: 1px solid #fecaca;
        border-radius: 9px;
        background: #fef2f2;
        color: #991b1b;
    }

    .error-box strong {
        display: block;
        margin-bottom: 7px;
    }

    .error-box ul {
        padding-left: 20px;
    }

    .info-box {
        margin-bottom: 22px;
        padding: 14px 16px;
        border: 1px solid #bfdbfe;
        border-radius: 8px;
        background: #eff6ff;
        color: #1e40af;
        font-size: 13px;
        line-height: 1.5;
    }

    .actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        padding-top: 22px;
        border-top: 1px solid #e5e7eb;
    }

    @media (max-width: 800px) {
        .form-grid {
            grid-template-columns: 1fr;
        }

        .field.full {
            grid-column: auto;
        }
    }
@endpush


@section('content')

<div class="page-header">

    <div>

        <h2>
            Crear grupo de capacitación
        </h2>

        <p>
            Define el perfil, modalidad, plan y fecha
            de inicio del grupo.
        </p>

    </div>

    <a
        href="{{ route('grupos.index') }}"
        class="btn btn-secondary"
    >
        Volver
    </a>

</div>


@if ($errors->any())

    <div class="error-box">

        <strong>
            Revisa la información del formulario.
        </strong>

        <ul>

            @foreach ($errors->all() as $error)

                <li>
                    {{ $error }}
                </li>

            @endforeach

        </ul>

    </div>

@endif


<div class="info-box">

    El cupo mínimo y máximo se tomarán automáticamente
    del plan de formación seleccionado.

    Los cursos configurados en el plan también se
    agregarán automáticamente al grupo.

</div>


<form
    method="POST"
    action="{{ route('grupos.store') }}"
    class="card form-card"
>

    @csrf


    {{-- CONFIGURACIÓN ACADÉMICA --}}

    <div class="form-section">

        <div class="section-title">
            Configuración académica
        </div>


        <div class="form-grid">


            {{-- PERFIL --}}

            <div class="field">

                <label for="perfil_grupo_id">

                    Perfil

                    <span class="required">
                        *
                    </span>

                </label>


                <select
                    id="perfil_grupo_id"
                    name="perfil_grupo_id"
                    required
                >

                    <option value="">
                        Selecciona un perfil
                    </option>


                    @foreach ($perfiles as $perfil)

                        <option
                            value="{{ $perfil->id }}"

                            @selected(
                                old('perfil_grupo_id')
                                == $perfil->id
                            )
                        >
                            {{ $perfil->nombre }}
                        </option>

                    @endforeach

                </select>


                @error('perfil_grupo_id')

                    <div class="error">
                        {{ $message }}
                    </div>

                @enderror

            </div>


            {{-- MODALIDAD DE CAPACITACIÓN --}}

            <div class="field">

                <label for="modalidad_capacitacion_id">

                    Modalidad de capacitación

                    <span class="required">
                        *
                    </span>

                </label>


                <select
                    id="modalidad_capacitacion_id"
                    name="modalidad_capacitacion_id"
                    required
                >

                    <option value="">
                        Selecciona una modalidad
                    </option>


                    @foreach (
                        $modalidadesCapacitacion
                        as $modalidad
                    )

                        <option
                            value="{{ $modalidad->id }}"
                            data-modalidad-codigo="{{ strtoupper(trim((string) $modalidad->codigo)) }}"

                            @selected(
                                old(
                                    'modalidad_capacitacion_id'
                                ) == $modalidad->id
                            )
                        >
                            {{ $modalidad->nombre }}
                        </option>

                    @endforeach

                </select>


                @error('modalidad_capacitacion_id')

                    <div class="error">
                        {{ $message }}
                    </div>

                @enderror

            </div>


            {{-- PLAN DE FORMACIÓN --}}

            <div class="field full">

                <label for="plan_formacion_id">

                    Plan de formación

                    <span class="required">
                        *
                    </span>

                </label>


                <select
                    id="plan_formacion_id"
                    name="plan_formacion_id"
                    required
                >

                    <option value="">
                        Selecciona primero perfil y modalidad
                    </option>

                </select>


                <div class="help">

                    Solo se mostrarán planes activos que
                    correspondan al perfil y modalidad
                    seleccionados.

                </div>


                @error('plan_formacion_id')

                    <div class="error">
                        {{ $message }}
                    </div>

                @enderror

            </div>


            {{-- MODALIDAD DE IMPARTICIÓN --}}

            <div class="field">

                <label for="modalidad_imparticion_id">
                    Modalidad de impartición
                </label>


                <select
                    id="modalidad_imparticion_id"
                    name="modalidad_imparticion_id"
                >

                    <option value="">
                        Sin especificar
                    </option>


                    @foreach (
                        $modalidadesImparticion
                        as $modalidad
                    )

                        <option
                            value="{{ $modalidad->id }}"

                            @selected(
                                old(
                                    'modalidad_imparticion_id'
                                ) == $modalidad->id
                            )
                        >
                            {{ $modalidad->nombre }}
                        </option>

                    @endforeach

                </select>


                @error('modalidad_imparticion_id')

                    <div class="error">
                        {{ $message }}
                    </div>

                @enderror

            </div>

        </div>

    </div>


    {{-- DATOS DE PROGRAMACIÓN --}}

    <div class="form-section">

        <div class="section-title">
            Datos de programación
        </div>


        <div class="form-grid">


            {{-- CÓDIGO INSTITUCIONAL AUTOMÁTICO --}}

            <div class="field">
                <label>Código del grupo</label>
                <div
                    id="codigo-grupo-vista-previa"
                    role="status"
                    aria-live="polite"
                    style="border: 1px solid #cbd5e1; border-radius: 9px; padding: 14px 16px; background: #f8fafc; color: #17233c; font-size: 16px; font-weight: 700; overflow-wrap: anywhere;"
                >
                    Selecciona una modalidad para ver el próximo código.
                </div>
                <div class="help" style="line-height: 1.6;">
                    Vista previa sin reservar folio. REC e INI tienen numeración independiente.
                    El código definitivo se asigna al guardar y puede cambiar si otro usuario crea un grupo antes.
                    La fecha corresponde a la creación del grupo, no al inicio del curso.
                </div>
                @error('codigo')
                    <div class="error">{{ $message }}</div>
                @enderror
            </div>


            {{-- FECHA DE INICIO --}}

            <div class="field">

                <label for="fecha_inicio">

                    Fecha de inicio

                    <span class="required">
                        *
                    </span>

                </label>


                <input
                    id="fecha_inicio"
                    type="date"
                    name="fecha_inicio"
                    value="{{ old('fecha_inicio') }}"
                    required
                >


                @error('fecha_inicio')

                    <div class="error">
                        {{ $message }}
                    </div>

                @enderror

            </div>


            {{-- LUGAR --}}

            <div class="field full">

                <label for="lugar">
                    Lugar
                </label>


                <input
                    id="lugar"
                    type="text"
                    name="lugar"
                    value="{{ old('lugar') }}"
                    maxlength="180"
                    autocomplete="off"
                >


                @error('lugar')

                    <div class="error">
                        {{ $message }}
                    </div>

                @enderror

            </div>


            {{-- OBSERVACIONES --}}

            <div class="field full">

                <label for="observaciones">
                    Observaciones
                </label>


                <textarea
                    id="observaciones"
                    name="observaciones"
                >{{ old('observaciones') }}</textarea>


                @error('observaciones')

                    <div class="error">
                        {{ $message }}
                    </div>

                @enderror

            </div>

        </div>

    </div>


    {{-- ACCIONES --}}

    <div class="actions">

        <a
            href="{{ route('grupos.index') }}"
            class="btn btn-secondary"
        >
            Cancelar
        </a>


        <button
            type="submit"
            class="btn btn-primary"
        >
            Crear grupo
        </button>

    </div>

</form>

@endsection


{{-- PREPARAMOS LOS PLANES PARA JAVASCRIPT --}}

@php

    $planesParaJs = $planesFormacion
        ->map(function ($plan) {

            return [
                'id' => $plan->id,

                'nombre' => $plan->nombre,

                'codigo' => $plan->codigo,

                'perfil_id' => $plan->perfil_id,

                'modalidad_capacitacion_id' =>
                    $plan->modalidad_capacitacion_id,
            ];

        })
        ->values()
        ->all();

    $planAnterior = old('plan_formacion_id');

@endphp


@push('scripts')

<script>

    const planes =
        @json($planesParaJs);

    const planAnterior =
        @json($planAnterior);

    const vistasPreviasCodigoGrupo =
        @json($vistasPreviasCodigoGrupo);


    const perfilSelect =
        document.getElementById(
            'perfil_grupo_id'
        );


    const modalidadSelect =
        document.getElementById(
            'modalidad_capacitacion_id'
        );


    const planSelect =
        document.getElementById(
            'plan_formacion_id'
        );


    function actualizarPlanes() {

        const perfilId =
            Number(perfilSelect.value);

        const modalidadId =
            Number(modalidadSelect.value);


        planSelect.innerHTML = '';


        const opcionInicial =
            document.createElement(
                'option'
            );

        opcionInicial.value = '';


        /*
         * Si todavía no seleccionaron perfil
         * o modalidad, no mostramos planes.
         */
        if (!perfilId || !modalidadId) {

            opcionInicial.textContent =
                'Selecciona primero perfil y modalidad';

            planSelect.appendChild(
                opcionInicial
            );

            return;
        }


        /*
         * Buscar únicamente los planes
         * compatibles.
         */
        const compatibles =
            planes.filter(function (plan) {

                return (
                    Number(plan.perfil_id)
                        === perfilId
                    &&
                    Number(
                        plan.modalidad_capacitacion_id
                    ) === modalidadId
                );

            });


        /*
         * Si no existe un plan configurado
         * para esta combinación.
         */
        if (compatibles.length === 0) {

            opcionInicial.textContent =
                'No existen planes compatibles';

            planSelect.appendChild(
                opcionInicial
            );

            return;
        }


        opcionInicial.textContent =
            'Selecciona un plan';

        planSelect.appendChild(
            opcionInicial
        );


        /*
         * Agregar planes compatibles.
         */
        compatibles.forEach(
            function (plan) {

                const option =
                    document.createElement(
                        'option'
                    );

                option.value =
                    plan.id;


                if (plan.codigo) {

                    option.textContent =
                        plan.codigo
                        + ' - '
                        + plan.nombre;

                } else {

                    option.textContent =
                        plan.nombre;
                }


                /*
                 * Recuperar selección anterior
                 * cuando existe un error
                 * de validación.
                 */
                if (
                    String(plan.id)
                    === String(planAnterior)
                ) {
                    option.selected = true;
                }


                planSelect.appendChild(
                    option
                );

            }
        );

    }


    perfilSelect.addEventListener(
        'change',
        actualizarPlanes
    );


    modalidadSelect.addEventListener(
        'change',
        actualizarPlanes
    );

    function actualizarVistaPreviaCodigoGrupo() {
        const salida = document.getElementById('codigo-grupo-vista-previa');
        const seleccionada = modalidadSelect.selectedOptions[0];
        const codigoModalidad = seleccionada
            ? seleccionada.dataset.modalidadCodigo
            : '';
        const codigo = codigoModalidad
            ? vistasPreviasCodigoGrupo[codigoModalidad]
            : null;

        if (!codigoModalidad) {
            salida.textContent = 'Selecciona una modalidad para ver el próximo código.';
        } else if (codigo) {
            salida.textContent = codigo;
        } else {
            salida.textContent = 'Consecutivo no disponible: revisa la configuración institucional.';
        }
    }

    modalidadSelect.addEventListener(
        'change',
        actualizarVistaPreviaCodigoGrupo
    );


    /*
     * Ejecutar también al cargar
     * la página.
     */
    actualizarPlanes();
    actualizarVistaPreviaCodigoGrupo();

</script>

@endpush