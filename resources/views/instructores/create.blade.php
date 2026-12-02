@extends('layouts.app')

@section('title', 'PISApp - Registrar instructor')

@section('page-title', 'Registrar instructor')


@push('styles')

    .page-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 20px;
        margin-bottom: 24px;
    }

    .page-heading h2 {
        margin: 0 0 6px 0;
        font-size: 26px;
    }

    .page-heading p {
        margin: 0;
        color: #6b7280;
    }

    .form-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 28px;
        max-width: 1200px;
    }

    .form-section {
        margin-bottom: 32px;
    }

    .section-title {
        font-size: 17px;
        font-weight: 700;
        color: #17233c;
        border-bottom: 1px solid #e5e7eb;
        padding-bottom: 10px;
        margin-bottom: 20px;
    }

    .grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
    }

    .field {
        display: flex;
        flex-direction: column;
        gap: 7px;
    }

    .field label {
        font-size: 14px;
        font-weight: 600;
        color: #374151;
    }

    .field input,
    .field select {
        width: 100%;
        box-sizing: border-box;
        padding: 11px 12px;
        border: 1px solid #d1d5db;
        border-radius: 7px;
        background: #ffffff;
        font-size: 14px;
    }

    .field input:focus,
    .field select:focus {
        outline: none;
        border-color: #17233c;
    }

    .required {
        color: #b91c1c;
    }

    .hidden {
        display: none;
    }

    .help-text {
        margin-top: 5px;
        color: #6b7280;
        font-size: 12px;
        line-height: 1.5;
    }

    .info-box {
        grid-column: 1 / -1;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e3a5f;
        border-radius: 9px;
        padding: 14px 16px;
        font-size: 13px;
        line-height: 1.5;
    }

    .error-box {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
        border-radius: 9px;
        padding: 16px 20px;
        margin-bottom: 22px;
    }

    .error-box ul {
        margin: 8px 0 0 20px;
    }

    .authorization-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        margin-bottom: 15px;
    }

    .authorization-header p {
        margin: 0;
        color: #6b7280;
        font-size: 13px;
    }

    .authorization-row {
        display: grid;
        grid-template-columns: 2fr 1fr 1fr auto;
        gap: 12px;
        align-items: end;
        border: 1px solid #e5e7eb;
        background: #f9fafb;
        border-radius: 9px;
        padding: 15px;
        margin-bottom: 12px;
    }

    .remove-button {
        height: 42px;
        border: 1px solid #fecaca;
        background: #ffffff;
        color: #991b1b;
        border-radius: 7px;
        padding: 0 14px;
        cursor: pointer;
        font-weight: 600;
    }

    .remove-button:hover {
        background: #fef2f2;
    }

    .empty-authorizations {
        border: 1px dashed #d1d5db;
        border-radius: 9px;
        padding: 24px;
        text-align: center;
        color: #6b7280;
        margin-bottom: 15px;
    }

    .form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        padding-top: 22px;
        margin-top: 20px;
        border-top: 1px solid #e5e7eb;
    }

    @media (max-width: 900px) {
        .page-heading {
            flex-direction: column;
            align-items: flex-start;
        }

        .grid,
        .authorization-row {
            grid-template-columns: 1fr;
        }

        .authorization-header {
            flex-direction: column;
            align-items: flex-start;
        }
    }

@endpush


@section('content')

<div class="page-heading">

    <div>
        <h2>Nuevo instructor</h2>

        <p>
            Registra únicamente a personas que realmente
            desempeñan funciones como instructor.
        </p>
    </div>

    <a
        href="{{ route('instructores.index') }}"
        class="btn btn-secondary"
    >
        Volver
    </a>

</div>


@if ($errors->any())

    <div class="error-box">

        <strong>
            Revisa los datos capturados:
        </strong>

        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>

    </div>

@endif


<form
    method="POST"
    action="{{ route('instructores.store') }}"
    class="form-card"
>

    @csrf


    {{-- DATOS DEL INSTRUCTOR --}}
    <div class="form-section">

        <div class="section-title">
            Datos del instructor
        </div>

        <div class="grid">

            <div class="info-box">
                El catálogo de Personal y el catálogo de Instructores
                son independientes. Seleccionar una persona aquí significa
                que esa persona también desempeña formalmente funciones
                como instructor.
            </div>


            <div class="field">

                <label for="origen">
                    Origen del instructor
                    <span class="required">*</span>
                </label>

                <select id="origen">

                    <option
                        value="persona"
                        @selected(!old('nombre_externo'))
                    >
                        Personal registrado que también funge como instructor
                    </option>

                    <option
                        value="externo"
                        @selected(old('nombre_externo'))
                    >
                        Instructor externo
                    </option>

                </select>

                <div class="help-text">
                    Elige si el instructor ya existe en el catálogo
                    de Personal o si es una persona externa.
                </div>

            </div>


            <div
                class="field"
                id="campo_persona"
            >

                <label for="persona_id">
                    Persona que funge como instructor
                    <span class="required">*</span>
                </label>

                <select
                    id="persona_id"
                    name="persona_id"
                >

                    <option value="">
                        Selecciona a la persona
                    </option>

                    @foreach ($personas as $persona)

                        <option
                            value="{{ $persona->id }}"
                            @selected(
                                old('persona_id') == $persona->id
                            )
                        >
                            {{ $persona->nombre_completo }}

                            —
                            {{
                                $persona->tipoPersonal?->nombre
                                ?? 'Sin tipo'
                            }}

                            @if (
                                $persona
                                    ->adscripcionActual
                                    ?->organizacion
                            )

                                —
                                {{
                                    $persona
                                        ->adscripcionActual
                                        ->organizacion
                                        ->nombre
                                }}

                            @endif

                        </option>

                    @endforeach

                </select>

                <div class="help-text">
                    Selecciona solamente a una persona que efectivamente
                    tenga funciones como instructor.
                </div>

            </div>


            <div
                class="field hidden"
                id="campo_externo"
            >

                <label for="nombre_externo">
                    Nombre del instructor externo
                    <span class="required">*</span>
                </label>

                <input
                    id="nombre_externo"
                    type="text"
                    name="nombre_externo"
                    value="{{ old('nombre_externo') }}"
                    maxlength="255"
                    placeholder="Nombre completo del instructor"
                >

                <div class="help-text">
                    Utiliza esta opción cuando el instructor no forme
                    parte del catálogo de Personal.
                </div>

            </div>

        </div>

    </div>


    {{-- CURSOS AUTORIZADOS --}}
    <div class="form-section">

        <div class="section-title">
            Cursos autorizados
        </div>

        <div class="authorization-header">

            <p>
                Registra los cursos que el instructor tiene autorización
                para impartir y la vigencia de cada permiso.
            </p>

            <button
                type="button"
                id="agregar_autorizacion"
                class="btn btn-secondary"
            >
                + Agregar autorización
            </button>

        </div>


        <div id="autorizaciones">

            <div
                class="empty-authorizations"
                id="mensaje_sin_autorizaciones"
            >
                Todavía no se han agregado cursos autorizados.
            </div>

        </div>

    </div>


    <div class="form-actions">

        <a
            href="{{ route('instructores.index') }}"
            class="btn btn-secondary"
        >
            Cancelar
        </a>

        <button
            type="submit"
            class="btn btn-primary"
        >
            Guardar instructor
        </button>

    </div>

</form>


{{-- PLANTILLA DE AUTORIZACIÓN --}}
<template id="plantilla_autorizacion">

    <div class="authorization-row">

        <div class="field">

            <label>
                Curso autorizado
                <span class="required">*</span>
            </label>

            <select
                name="autorizaciones[__INDEX__][curso_id]"
                required
            >

                <option value="">
                    Selecciona un curso
                </option>

                @foreach ($cursos as $curso)

                    <option value="{{ $curso->id }}">
                        {{ $curso->nombre }}
                    </option>

                @endforeach

            </select>

        </div>


        <div class="field">

            <label>
                Fecha de autorización
                <span class="required">*</span>
            </label>

            <input
                type="date"
                name="autorizaciones[__INDEX__][fecha_autorizacion]"
                required
            >

        </div>


        <div class="field">

            <label>
                Fecha de vencimiento
                <span class="required">*</span>
            </label>

            <input
                type="date"
                name="autorizaciones[__INDEX__][fecha_vencimiento]"
                required
            >

        </div>


        <button
            type="button"
            class="remove-button"
        >
            Quitar
        </button>

    </div>

</template>

@endsection


@push('scripts')
<script>
    /*
    |--------------------------------------------------------------------------
    | Personal registrado / Instructor externo
    |--------------------------------------------------------------------------
    */

    const origen =
        document.getElementById('origen');

    const campoPersona =
        document.getElementById('campo_persona');

    const campoExterno =
        document.getElementById('campo_externo');

    const persona =
        document.getElementById('persona_id');

    const nombreExterno =
        document.getElementById('nombre_externo');


    function actualizarOrigen() {

        if (origen.value === 'externo') {

            campoPersona.classList.add(
                'hidden'
            );

            campoExterno.classList.remove(
                'hidden'
            );

            persona.required = false;
            nombreExterno.required = true;

        } else {

            campoPersona.classList.remove(
                'hidden'
            );

            campoExterno.classList.add(
                'hidden'
            );

            persona.required = true;
            nombreExterno.required = false;
        }
    }


    origen.addEventListener(
        'change',
        function () {

            if (origen.value === 'externo') {
                persona.value = '';
            } else {
                nombreExterno.value = '';
            }

            actualizarOrigen();
        }
    );


    actualizarOrigen();


    /*
    |--------------------------------------------------------------------------
    | Cursos autorizados
    |--------------------------------------------------------------------------
    */

    const contenedor =
        document.getElementById(
            'autorizaciones'
        );

    const plantilla =
        document.getElementById(
            'plantilla_autorizacion'
        );

    const botonAgregar =
        document.getElementById(
            'agregar_autorizacion'
        );

    const mensajeVacio =
        document.getElementById(
            'mensaje_sin_autorizaciones'
        );

    let indice = 0;


    function actualizarMensajeVacio() {

        const filas =
            contenedor.querySelectorAll(
                '.authorization-row'
            );

        mensajeVacio.style.display =
            filas.length === 0
                ? 'block'
                : 'none';
    }


    function agregarAutorizacion(
        datos = null
    ) {

        const html =
            plantilla.innerHTML.replaceAll(
                '__INDEX__',
                indice
            );

        contenedor.insertAdjacentHTML(
            'beforeend',
            html
        );

        const nuevaFila =
            contenedor.querySelector(
                '.authorization-row:last-child'
            );

        if (datos) {

            const curso =
                nuevaFila.querySelector(
                    'select'
                );

            const fechas =
                nuevaFila.querySelectorAll(
                    'input[type="date"]'
                );

            curso.value =
                datos.curso_id ?? '';

            fechas[0].value =
                datos.fecha_autorizacion ?? '';

            fechas[1].value =
                datos.fecha_vencimiento ?? '';
        }

        indice++;

        actualizarMensajeVacio();
    }


    botonAgregar.addEventListener(
        'click',
        function () {
            agregarAutorizacion();
        }
    );


    contenedor.addEventListener(
        'click',
        function (event) {

            if (
                event.target.classList.contains(
                    'remove-button'
                )
            ) {

                event.target
                    .closest(
                        '.authorization-row'
                    )
                    .remove();

                actualizarMensajeVacio();
            }
        }
    );


    /*
    |--------------------------------------------------------------------------
    | Recuperar datos si Laravel devuelve errores
    |--------------------------------------------------------------------------
    */

    const autorizacionesAnteriores =
        @json(
            old(
                'autorizaciones',
                []
            )
        );


    autorizacionesAnteriores.forEach(
        function (autorizacion) {

            agregarAutorizacion(
                autorizacion
            );
        }
    );


    actualizarMensajeVacio();
</script>
@endpush