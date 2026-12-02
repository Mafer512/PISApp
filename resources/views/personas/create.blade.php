@extends('layouts.app')

@section('title', 'PISApp - Registrar persona')

@section('page-title', 'Registrar persona')

@push('styles')
    .form-card {
        background: white;
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 28px;
        max-width: 1200px;
    }

    .form-section {
        margin-bottom: 30px;
    }

    .section-title {
        font-size: 17px;
        font-weight: 700;
        margin-bottom: 18px;
        padding-bottom: 10px;
        border-bottom: 1px solid var(--border);
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
    }

    .form-grid-three {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 20px;
    }

    .field {
        display: flex;
        flex-direction: column;
        gap: 7px;
    }

    .field-full {
        grid-column: 1 / -1;
    }

    .field label {
        font-size: 14px;
        font-weight: 600;
        color: #374151;
    }

    .required {
        color: #b91c1c;
    }

    .optional {
        color: var(--muted);
        font-size: 12px;
        font-weight: 400;
    }

    .field input,
    .field select {
        width: 100%;
        padding: 11px 12px;
        border: 1px solid #d1d5db;
        border-radius: 7px;
        background: white;
        color: var(--text);
        font-size: 14px;
    }

    .field input:focus,
    .field select:focus {
        outline: none;
        border-color: #475569;
        box-shadow:
            0 0 0 2px rgba(71, 85, 105, 0.12);
    }

    .help-text {
        color: var(--muted);
        font-size: 12px;
    }

    .field-error {
        color: #b91c1c;
        font-size: 12px;
    }

    .error-box {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
        border-radius: 9px;
        padding: 16px 18px;
        margin-bottom: 22px;
    }

    .error-box strong {
        display: block;
        margin-bottom: 8px;
    }

    .error-box ul {
        padding-left: 20px;
    }

    .warning-box {
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #92400e;
        padding: 16px 18px;
        border-radius: 9px;
        margin-bottom: 22px;
    }

    .warning-box strong {
        display: block;
        margin-bottom: 7px;
        font-size: 16px;
    }

    .warning-box p {
        margin: 0;
        line-height: 1.5;
    }

    .warning-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 15px;
    }

    .form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        padding-top: 22px;
        border-top: 1px solid var(--border);
    }

    .hidden {
        display: none;
    }

    @media (max-width: 900px) {
        .form-grid,
        .form-grid-three {
            grid-template-columns: 1fr;
        }

        .field-full {
            grid-column: auto;
        }
    }
@endpush


@section('content')

    <div class="page-header">

        <div>
            <h2>Nueva persona</h2>

            <p>
                Registra los datos personales, académicos
                y de adscripción.
            </p>
        </div>

        <a
            href="{{ route('personas.index') }}"
            class="btn btn-secondary"
        >
            Volver
        </a>

    </div>


    @php
        $erroresGenerales = collect(
            $errors->getMessages()
        )
            ->except('posible_duplicado')
            ->flatten();
    @endphp


    @if ($erroresGenerales->isNotEmpty())

        <div class="error-box">

            <strong>
                Revisa la información del formulario.
            </strong>

            <ul>
                @foreach ($erroresGenerales as $error)
                    <li>
                        {{ $error }}
                    </li>
                @endforeach
            </ul>

        </div>

    @endif


    @error('posible_duplicado')

        <div class="warning-box">

            <strong>
                Posible registro duplicado
            </strong>

            <p>
                {{ $message }}
            </p>

            <div class="warning-actions">

                <a
                    href="{{ route(
                        'personas.index',
                        [
                            'buscar' => old('nombres')
                        ]
                    ) }}"
                    class="btn btn-secondary"
                    target="_blank"
                    rel="noopener"
                >
                    Revisar personal registrado
                </a>

                <button
                    type="button"
                    class="btn btn-primary"
                    id="confirmar_duplicado"
                >
                    Confirmar que es otra persona
                </button>

            </div>

        </div>

    @enderror


    <form
        method="POST"
        action="{{ route('personas.store') }}"
        class="form-card"
        id="form_persona"
    >

        @csrf

        <input
            type="hidden"
            name="continuar_duplicado"
            id="continuar_duplicado"
            value="{{ old('continuar_duplicado', 0) }}"
        >


        {{-- IDENTIFICACIÓN --}}

        <div class="form-section">

            <div class="section-title">
                Identificación
            </div>

            <div class="form-grid-three">

                <div class="field">

                    <label for="nombres">
                        Nombre(s)
                        <span class="required">*</span>
                    </label>

                    <input
                        id="nombres"
                        type="text"
                        name="nombres"
                        value="{{ old('nombres') }}"
                        maxlength="150"
                        autocomplete="off"
                        required
                    >

                    @error('nombres')
                        <div class="field-error">
                            {{ $message }}
                        </div>
                    @enderror

                </div>


                <div class="field">

                    <label for="apellido_paterno">
                        Apellido paterno
                        <span class="required">*</span>
                    </label>

                    <input
                        id="apellido_paterno"
                        type="text"
                        name="apellido_paterno"
                        value="{{ old('apellido_paterno') }}"
                        maxlength="100"
                        autocomplete="off"
                        required
                    >

                    @error('apellido_paterno')
                        <div class="field-error">
                            {{ $message }}
                        </div>
                    @enderror

                </div>


                <div class="field">

                    <label for="apellido_materno">

                        Apellido materno

                        <span class="optional">
                            (opcional)
                        </span>

                    </label>

                    <input
                        id="apellido_materno"
                        type="text"
                        name="apellido_materno"
                        value="{{ old('apellido_materno') }}"
                        maxlength="100"
                        autocomplete="off"
                    >

                    @error('apellido_materno')
                        <div class="field-error">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

            </div>

        </div>


        {{-- TIPO DE PERSONAL --}}

        <div class="form-section">

            <div class="section-title">
                Tipo de personal
            </div>

            <div class="form-grid">

                <div class="field">

                    <label for="tipo_personal_id">
                        Tipo de personal
                        <span class="required">*</span>
                    </label>

                    <select
                        id="tipo_personal_id"
                        name="tipo_personal_id"
                        required
                    >

                        <option value="">
                            Selecciona una opción
                        </option>

                        @foreach ($tiposPersonal as $tipo)

                            <option
                                value="{{ $tipo->id }}"

                                data-requiere-curp="{{
                                    $tipo->requiere_curp
                                        ? '1'
                                        : '0'
                                }}"

                                data-requiere-empleado="{{
                                    $tipo->requiere_numero_empleado
                                        ? '1'
                                        : '0'
                                }}"

                                data-requiere-matricula="{{
                                    $tipo->requiere_matricula
                                        ? '1'
                                        : '0'
                                }}"

                                @selected(
                                    old('tipo_personal_id')
                                    == $tipo->id
                                )
                            >
                                {{ $tipo->nombre }}
                            </option>

                        @endforeach

                    </select>

                    @error('tipo_personal_id')
                        <div class="field-error">
                            {{ $message }}
                        </div>
                    @enderror

                </div>


                <div class="field">

                    <label for="clasificacion_personal_id">
                        Clasificación
                        <span class="required">*</span>
                    </label>

                    <select
                        id="clasificacion_personal_id"
                        name="clasificacion_personal_id"
                        required
                    >

                        <option value="">
                            Selecciona una opción
                        </option>

                        @foreach ($clasificaciones as $clasificacion)

                            <option
                                value="{{ $clasificacion->id }}"

                                @selected(
                                    old(
                                        'clasificacion_personal_id'
                                    )
                                    == $clasificacion->id
                                )
                            >
                                {{ $clasificacion->nombre }}
                            </option>

                        @endforeach

                    </select>

                    @error('clasificacion_personal_id')
                        <div class="field-error">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

            </div>


            <div
                class="form-grid-three"
                style="margin-top: 20px;"
            >

                <div class="field">

                    <label for="curp">

                        CURP

                        <span
                            id="curp_estado"
                            class="optional"
                        >
                            (opcional)
                        </span>

                    </label>

                    <input
                        id="curp"
                        type="text"
                        name="curp"
                        value="{{ old('curp') }}"
                        maxlength="18"
                        autocomplete="off"
                        style="text-transform: uppercase;"
                    >

                    <div class="help-text">
                        Cuando aplique, debe contener exactamente
                        18 caracteres.
                    </div>

                    @error('curp')
                        <div class="field-error">
                            {{ $message }}
                        </div>
                    @enderror

                </div>


                <div
                    class="field hidden"
                    id="campo_numero_empleado"
                >

                    <label for="numero_empleado">

                        Número de empleado AIFA

                        <span class="required">*</span>

                    </label>

                    <input
                        id="numero_empleado"
                        type="text"
                        name="numero_empleado"
                        value="{{ old('numero_empleado') }}"
                        maxlength="50"
                        autocomplete="off"
                    >

                    @error('numero_empleado')
                        <div class="field-error">
                            {{ $message }}
                        </div>
                    @enderror

                </div>


                <div
                    class="field hidden"
                    id="campo_matricula"
                >

                    <label for="matricula_gn">

                        Matrícula GN

                        <span class="required">*</span>

                    </label>

                    <input
                        id="matricula_gn"
                        type="text"
                        name="matricula_gn"
                        value="{{ old('matricula_gn') }}"
                        maxlength="50"
                        autocomplete="off"
                    >

                    @error('matricula_gn')
                        <div class="field-error">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

            </div>

        </div>


        {{-- ESCOLARIDAD Y PERFIL --}}

        <div class="form-section">

            <div class="section-title">
                Escolaridad y perfil
            </div>

            <div class="form-grid">

                <div class="field">

                    <label for="escolaridad_id">
                        Escolaridad
                        <span class="required">*</span>
                    </label>

                    <select
                        id="escolaridad_id"
                        name="escolaridad_id"
                        required
                    >

                        <option value="">
                            Selecciona una opción
                        </option>

                        @foreach ($escolaridades as $escolaridad)

                            <option
                                value="{{ $escolaridad->id }}"

                                @selected(
                                    old('escolaridad_id')
                                    == $escolaridad->id
                                )
                            >
                                {{ $escolaridad->nombre }}
                            </option>

                        @endforeach

                    </select>

                    @error('escolaridad_id')
                        <div class="field-error">
                            {{ $message }}
                        </div>
                    @enderror

                </div>


                <div class="field">

                    <label for="perfil_id">
                        Perfil
                        <span class="required">*</span>
                    </label>

                    <select
                        id="perfil_id"
                        name="perfil_id"
                        required
                    >

                        <option value="">
                            Selecciona una opción
                        </option>

                        @foreach ($perfiles as $perfil)

                            <option
                                value="{{ $perfil->id }}"

                                @selected(
                                    old('perfil_id')
                                    == $perfil->id
                                )
                            >
                                {{ $perfil->nombre }}
                            </option>

                        @endforeach

                    </select>

                    @error('perfil_id')
                        <div class="field-error">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

            </div>

        </div>


        {{-- ADSCRIPCIÓN --}}

        <div class="form-section">

            <div class="section-title">
                Adscripción
            </div>

            <div class="form-grid">

                <div class="field">

                    <label for="organizacion_id">
                        Organización
                        <span class="required">*</span>
                    </label>

                    <select
                        id="organizacion_id"
                        name="organizacion_id"
                        required
                    >

                        <option value="">
                            Selecciona una organización
                        </option>

                        @foreach ($organizaciones as $organizacion)

                            <option
                                value="{{ $organizacion->id }}"

                                @selected(
                                    old('organizacion_id')
                                    == $organizacion->id
                                )
                            >
                                {{ $organizacion->nombre }}
                            </option>

                        @endforeach

                    </select>

                    @error('organizacion_id')
                        <div class="field-error">
                            {{ $message }}
                        </div>
                    @enderror

                </div>


                <div class="field">

                    <label for="area_id">

                        Área

                        <span class="optional">
                            (cuando corresponda)
                        </span>

                    </label>

                    <select
                        id="area_id"
                        name="area_id"
                    >

                        <option value="">
                            Selecciona primero una organización
                        </option>

                    </select>

                    @error('area_id')
                        <div class="field-error">
                            {{ $message }}
                        </div>
                    @enderror

                </div>


                <div class="field field-full">

                    <label for="puesto">

                        Puesto

                        <span class="optional">
                            (opcional)
                        </span>

                    </label>

                    <input
                        id="puesto"
                        type="text"
                        name="puesto"
                        value="{{ old('puesto') }}"
                        maxlength="150"
                        autocomplete="off"
                    >

                    @error('puesto')
                        <div class="field-error">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

            </div>

        </div>


        <div class="form-actions">

            <a
                href="{{ route('personas.index') }}"
                class="btn btn-secondary"
            >
                Cancelar
            </a>

            <button
                type="submit"
                class="btn btn-primary"
            >
                Guardar persona
            </button>

        </div>

    </form>

@endsection


@push('scripts')

<script>
    /*
    |--------------------------------------------------------------------------
    | Tipo de personal
    |--------------------------------------------------------------------------
    */

    const tipoPersonal =
        document.getElementById('tipo_personal_id');

    const curp =
        document.getElementById('curp');

    const curpEstado =
        document.getElementById('curp_estado');

    const campoEmpleado =
        document.getElementById('campo_numero_empleado');

    const numeroEmpleado =
        document.getElementById('numero_empleado');

    const campoMatricula =
        document.getElementById('campo_matricula');

    const matriculaGn =
        document.getElementById('matricula_gn');


    function actualizarTipoPersonal() {

        const opcion =
            tipoPersonal.options[
                tipoPersonal.selectedIndex
            ];

        if (!opcion || !opcion.value) {

            curp.required = false;

            curpEstado.textContent =
                '(opcional)';

            campoEmpleado.classList.add(
                'hidden'
            );

            numeroEmpleado.required = false;

            campoMatricula.classList.add(
                'hidden'
            );

            matriculaGn.required = false;

            return;
        }


        const requiereCurp =
            opcion.dataset.requiereCurp === '1';

        const requiereEmpleado =
            opcion.dataset.requiereEmpleado === '1';

        const requiereMatricula =
            opcion.dataset.requiereMatricula === '1';


        curp.required =
            requiereCurp;

        curpEstado.textContent =
            requiereCurp
                ? '(obligatoria)'
                : '(opcional)';


        if (requiereEmpleado) {

            campoEmpleado.classList.remove(
                'hidden'
            );

            numeroEmpleado.required = true;

        } else {

            campoEmpleado.classList.add(
                'hidden'
            );

            numeroEmpleado.required = false;
            numeroEmpleado.value = '';
        }


        if (requiereMatricula) {

            campoMatricula.classList.remove(
                'hidden'
            );

            matriculaGn.required = true;

        } else {

            campoMatricula.classList.add(
                'hidden'
            );

            matriculaGn.required = false;
            matriculaGn.value = '';
        }
    }


    tipoPersonal.addEventListener(
        'change',
        actualizarTipoPersonal
    );


    /*
    |--------------------------------------------------------------------------
    | Áreas por organización
    |--------------------------------------------------------------------------
    */

    const organizacion =
        document.getElementById(
            'organizacion_id'
        );

    const area =
        document.getElementById(
            'area_id'
        );

    const areas =
        @json($areasParaJs);

    const areaAnterior =
        @json(old('area_id'));


    function actualizarAreas() {

        const organizacionId =
            organizacion.value;

        area.innerHTML = '';

        const opcionInicial =
            document.createElement(
                'option'
            );

        opcionInicial.value = '';

        opcionInicial.textContent =
            organizacionId
                ? 'Sin área / Selecciona un área'
                : 'Selecciona primero una organización';

        area.appendChild(
            opcionInicial
        );


        if (!organizacionId) {
            return;
        }


        areas
            .filter(function (item) {

                return String(
                    item.organizacion_id
                ) === String(
                    organizacionId
                );

            })
            .forEach(function (item) {

                const opcion =
                    document.createElement(
                        'option'
                    );

                opcion.value =
                    item.id;

                opcion.textContent =
                    item.nombre;


                if (
                    String(item.id)
                    === String(areaAnterior)
                ) {
                    opcion.selected = true;
                }


                area.appendChild(
                    opcion
                );
            });
    }


    organizacion.addEventListener(
        'change',
        actualizarAreas
    );


    /*
    |--------------------------------------------------------------------------
    | CURP en mayúsculas
    |--------------------------------------------------------------------------
    */

    curp.addEventListener(
        'input',
        function () {

            this.value =
                this.value.toUpperCase();
        }
    );


    /*
    |--------------------------------------------------------------------------
    | Confirmación de posible duplicado
    |--------------------------------------------------------------------------
    */

    const confirmarDuplicado =
        document.getElementById(
            'confirmar_duplicado'
        );

    if (confirmarDuplicado) {

        confirmarDuplicado.addEventListener(
            'click',
            function () {

                document.getElementById(
                    'continuar_duplicado'
                ).value = '1';

                document.getElementById(
                    'form_persona'
                ).requestSubmit();
            }
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Inicialización
    |--------------------------------------------------------------------------
    */

    actualizarTipoPersonal();
    actualizarAreas();
</script>

@endpush