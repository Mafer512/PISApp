@extends('layouts.app')

@section('title', 'PISApp - Editar persona')

@section('page-title', 'Editar persona')

@push('styles')
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin-bottom: 25px;
}

.page-header h2 {
    font-size: 26px;
    margin-bottom: 6px;
}

.page-header p {
    color: #6b7280;
}

.btn {
    display: inline-block;
    border: none;
    text-decoration: none;
    border-radius: 8px;
    padding: 11px 18px;
    font-size: 14px;
    cursor: pointer;
}

.btn-primary {
    background: #17233c;
    color: white;
}

.btn-secondary {
    background: white;
    color: #374151;
    border: 1px solid #d1d5db;
}

.form-card {
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 28px;
    max-width: 1200px;
}

.section-title {
    font-size: 17px;
    font-weight: bold;
    margin-bottom: 18px;
    padding-bottom: 10px;
    border-bottom: 1px solid #e5e7eb;
}

.form-section {
    margin-bottom: 30px;
}

.grid {
    display: grid;
    grid-template-columns:
        repeat(2, minmax(0, 1fr));
    gap: 20px;
}

.grid-three {
    display: grid;
    grid-template-columns:
        repeat(3, minmax(0, 1fr));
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

.required {
    color: #b91c1c;
}

.optional {
    color: #6b7280;
    font-weight: normal;
    font-size: 12px;
}

input,
select {
    width: 100%;
    padding: 11px 12px;
    border: 1px solid #d1d5db;
    border-radius: 7px;
    font-size: 14px;
    background: white;
    color: #1f2937;
}

input:focus,
select:focus {
    outline: none;
    border-color: #475569;
    box-shadow:
        0 0 0 2px rgba(71, 85, 105, 0.12);
}

.checkbox-row {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 14px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    background: #f9fafb;
}

.checkbox-row input {
    width: auto;
}

.checkbox-row label {
    margin: 0;
    cursor: pointer;
}

.error {
    color: #b91c1c;
    font-size: 12px;
}

.error-box {
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #991b1b;
    padding: 16px 18px;
    border-radius: 9px;
    margin-bottom: 22px;
}

.error-box strong {
    display: block;
    margin-bottom: 7px;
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
}

.warning-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 14px;
}

.info-box {
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1e40af;
    padding: 14px 16px;
    border-radius: 8px;
    font-size: 13px;
    margin-bottom: 20px;
}

.actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    border-top: 1px solid #e5e7eb;
    padding-top: 22px;
}

.hidden {
    display: none;
}

.help {
    font-size: 12px;
    color: #6b7280;
}


@media (max-width: 900px) {
    .grid,
    .grid-three {
        grid-template-columns: 1fr;
    }

    .page-header {
        align-items: flex-start;
        flex-direction: column;
    }
}
@endpush

@section('content')

            <div class="page-header">

                <div>

                    <h2>
                        {{ $persona->nombre_completo }}
                    </h2>

                    <p>
                        Actualiza los datos personales,
                        académicos y de adscripción.
                    </p>

                </div>

                <a
                    href="{{ route('personas.show', $persona) }}"
                    class="btn btn-secondary"
                >
                    Volver al expediente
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


            @error('posible_duplicado')

                <div class="warning-box">

                    <strong>
                        Posible registro duplicado
                    </strong>

                    <div>
                        {{ $message }}
                    </div>

                    <div class="warning-actions">

                        <a
                            href="{{ route(
                                'personas.index',
                                [
                                    'buscar' =>
                                        old(
                                            'nombres',
                                            $persona->nombres
                                        )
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
                action="{{ route(
                    'personas.update',
                    $persona
                ) }}"
                class="form-card"
                id="form_persona"
            >

                @csrf
                @method('PUT')

                <input
                    type="hidden"
                    name="continuar_duplicado"
                    id="continuar_duplicado"
                    value="{{ old(
                        'continuar_duplicado',
                        0
                    ) }}"
                >


                {{-- IDENTIFICACIÓN --}}

                <div class="form-section">

                    <div class="section-title">
                        Identificación
                    </div>

                    <div class="grid-three">

                        <div class="field">

                            <label for="nombres">
                                Nombre(s)
                                <span class="required">*</span>
                            </label>

                            <input
                                id="nombres"
                                type="text"
                                name="nombres"
                                value="{{ old(
                                    'nombres',
                                    $persona->nombres
                                ) }}"
                                maxlength="150"
                                required
                            >

                            @error('nombres')
                                <div class="error">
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
                                value="{{ old(
                                    'apellido_paterno',
                                    $persona->apellido_paterno
                                ) }}"
                                maxlength="100"
                                required
                            >

                            @error('apellido_paterno')
                                <div class="error">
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
                                value="{{ old(
                                    'apellido_materno',
                                    $persona->apellido_materno
                                ) }}"
                                maxlength="100"
                            >

                            @error('apellido_materno')
                                <div class="error">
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

                    <div class="grid">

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
                                            old(
                                                'tipo_personal_id',
                                                $persona
                                                    ->tipo_personal_id
                                            )
                                            == $tipo->id
                                        )
                                    >
                                        {{ $tipo->nombre }}
                                    </option>

                                @endforeach

                            </select>

                            @error('tipo_personal_id')
                                <div class="error">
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
                                                'clasificacion_personal_id',
                                                $persona
                                                    ->clasificacion_personal_id
                                            )
                                            == $clasificacion->id
                                        )
                                    >
                                        {{ $clasificacion->nombre }}
                                    </option>

                                @endforeach

                            </select>

                            @error('clasificacion_personal_id')
                                <div class="error">
                                    {{ $message }}
                                </div>
                            @enderror

                        </div>

                    </div>


                    <div
                        class="grid-three"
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
                                value="{{ old(
                                    'curp',
                                    $persona->curp
                                ) }}"
                                maxlength="18"
                                style="text-transform: uppercase;"
                            >

                            <div class="help">
                                Cuando aplique, debe contener
                                18 caracteres.
                            </div>

                            @error('curp')
                                <div class="error">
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
                                value="{{ old(
                                    'numero_empleado',
                                    $persona->numero_empleado
                                ) }}"
                                maxlength="50"
                            >

                            @error('numero_empleado')
                                <div class="error">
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
                                value="{{ old(
                                    'matricula_gn',
                                    $persona->matricula_gn
                                ) }}"
                                maxlength="50"
                            >

                            @error('matricula_gn')
                                <div class="error">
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

                    <div class="grid">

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
                                            old(
                                                'escolaridad_id',
                                                $persona
                                                    ->escolaridad_id
                                            )
                                            == $escolaridad->id
                                        )
                                    >
                                        {{ $escolaridad->nombre }}
                                    </option>

                                @endforeach

                            </select>

                            @error('escolaridad_id')
                                <div class="error">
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
                                            old(
                                                'perfil_id',
                                                $persona
                                                    ->adscripcionActual
                                                    ?->perfil_id
                                            )
                                            == $perfil->id
                                        )
                                    >
                                        {{ $perfil->nombre }}
                                    </option>

                                @endforeach

                            </select>

                            @error('perfil_id')
                                <div class="error">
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

                    <div class="info-box">
                        Si cambias la organización, área,
                        perfil o puesto, PISApp conservará
                        la adscripción anterior en el historial
                        y creará una nueva.
                    </div>

                    <div class="grid">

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
                                            old(
                                                'organizacion_id',
                                                $persona
                                                    ->adscripcionActual
                                                    ?->organizacion_id
                                            )
                                            == $organizacion->id
                                        )
                                    >
                                        {{ $organizacion->nombre }}
                                    </option>

                                @endforeach

                            </select>

                            @error('organizacion_id')
                                <div class="error">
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
                                    Selecciona primero
                                    una organización
                                </option>
                            </select>

                            @error('area_id')
                                <div class="error">
                                    {{ $message }}
                                </div>
                            @enderror

                        </div>


                        <div class="field full">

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
                                value="{{ old(
                                    'puesto',
                                    $persona
                                        ->adscripcionActual
                                        ?->puesto
                                ) }}"
                                maxlength="150"
                            >

                            @error('puesto')
                                <div class="error">
                                    {{ $message }}
                                </div>
                            @enderror

                        </div>

                    </div>

                </div>


                {{-- ESTADO --}}

                <div class="form-section">

                    <div class="section-title">
                        Estado
                    </div>

                    <input
                        type="hidden"
                        name="activo"
                        value="0"
                    >

                    <div class="checkbox-row">

                        <input
                            id="activo"
                            type="checkbox"
                            name="activo"
                            value="1"

                            @checked(
                                (bool) old(
                                    'activo',
                                    $persona->activo
                                )
                            )
                        >

                        <label for="activo">
                            Persona activa
                        </label>

                    </div>

                    <div
                        class="help"
                        style="margin-top: 8px;"
                    >
                        Si se desactiva, la persona se conserva
                        en el sistema y mantiene su historial.
                    </div>

                </div>


                {{-- ACCIONES --}}

                <div class="actions">

                    <a
                        href="{{ route(
                            'personas.show',
                            $persona
                        ) }}"
                        class="btn btn-secondary"
                    >
                        Cancelar
                    </a>

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Guardar cambios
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
        document.getElementById(
            'tipo_personal_id'
        );

    const curp =
        document.getElementById('curp');

    const curpEstado =
        document.getElementById(
            'curp_estado'
        );

    const campoEmpleado =
        document.getElementById(
            'campo_numero_empleado'
        );

    const numeroEmpleado =
        document.getElementById(
            'numero_empleado'
        );

    const campoMatricula =
        document.getElementById(
            'campo_matricula'
        );

    const matriculaGn =
        document.getElementById(
            'matricula_gn'
        );


    function actualizarTipoPersonal() {

        const opcion =
            tipoPersonal.options[
                tipoPersonal.selectedIndex
            ];

        if (
            !opcion
            || !opcion.value
        ) {

            curp.required = false;

            curpEstado.textContent =
                '(opcional)';

            campoEmpleado
                .classList
                .add('hidden');

            numeroEmpleado.required =
                false;

            campoMatricula
                .classList
                .add('hidden');

            matriculaGn.required =
                false;

            return;
        }


        const requiereCurp =
            opcion.dataset.requiereCurp
            === '1';

        const requiereEmpleado =
            opcion.dataset.requiereEmpleado
            === '1';

        const requiereMatricula =
            opcion.dataset.requiereMatricula
            === '1';


        curp.required =
            requiereCurp;

        curpEstado.textContent =
            requiereCurp
                ? '(obligatoria)'
                : '(opcional)';


        if (requiereEmpleado) {

            campoEmpleado
                .classList
                .remove('hidden');

            numeroEmpleado.required =
                true;

        } else {

            campoEmpleado
                .classList
                .add('hidden');

            numeroEmpleado.required =
                false;
        }


        if (requiereMatricula) {

            campoMatricula
                .classList
                .remove('hidden');

            matriculaGn.required =
                true;

        } else {

            campoMatricula
                .classList
                .add('hidden');

            matriculaGn.required =
                false;
        }
    }


    tipoPersonal.addEventListener(
        'change',
        actualizarTipoPersonal
    );


    /*
    |--------------------------------------------------------------------------
    | Áreas según organización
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
        @json(
            old(
                'area_id',
                $persona
                    ->adscripcionActual
                    ?->area_id
            )
        );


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
            .filter(
                item =>
                    String(
                        item.organizacion_id
                    )
                    ===
                    String(
                        organizacionId
                    )
            )
            .forEach(
                function (item) {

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
                        ===
                        String(areaAnterior)
                    ) {
                        opcion.selected =
                            true;
                    }

                    area.appendChild(
                        opcion
                    );
                }
            );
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
    | Confirmar posible duplicado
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

                document
                    .getElementById(
                        'continuar_duplicado'
                    )
                    .value = '1';

                document
                    .getElementById(
                        'form_persona'
                    )
                    .submit();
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
