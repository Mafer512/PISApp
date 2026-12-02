@extends('layouts.app')

@section('title', 'PISApp - Editar instructor')

@section('page-title', 'Editar instructor')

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

    .required {
        color: #b91c1c;
    }

    .hidden {
        display: none;
    }

    .help-text {
        color: #6b7280;
        font-size: 12px;
    }

    .error-box {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
        border-radius: 9px;
        padding: 16px 20px;
        margin-bottom: 22px;
    }

    .authorization-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        margin-bottom: 15px;
    }

    .authorization-row {
        display: grid;
        grid-template-columns: 2fr 1fr 1fr auto auto;
        gap: 12px;
        align-items: end;
        border: 1px solid #e5e7eb;
        background: #f9fafb;
        border-radius: 9px;
        padding: 15px;
        margin-bottom: 12px;
    }

    .checkbox-field {
        display: flex;
        align-items: center;
        gap: 7px;
        height: 42px;
    }

    .checkbox-field input {
        width: auto;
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
    }

@endpush


@section('content')

@php
    $personaSeleccionada = old(
        'persona_id',
        $instructor->persona_id
    );

    $origenActual = $personaSeleccionada
        ? 'persona'
        : 'externo';

    $autorizaciones = old('autorizaciones');

    if ($autorizaciones === null) {
        $autorizaciones = $instructor
            ->autorizacionesCurso
            ->map(function ($autorizacion) {
                return [
                    'curso_id' =>
                        $autorizacion->curso_id,

                    'fecha_autorizacion' =>
                        $autorizacion->fecha_autorizacion
                            ? \Illuminate\Support\Carbon::parse(
                                $autorizacion->fecha_autorizacion
                            )->format('Y-m-d')
                            : null,

                    'fecha_vencimiento' =>
                        $autorizacion->fecha_vencimiento
                            ? \Illuminate\Support\Carbon::parse(
                                $autorizacion->fecha_vencimiento
                            )->format('Y-m-d')
                            : null,

                    'activo' =>
                        $autorizacion->activo ? 1 : 0,
                ];
            })
            ->values()
            ->all();
    }
@endphp


<div class="page-heading">

    <div>
        <h2>Editar instructor</h2>

        <p>
            Modifica los datos generales y los cursos
            autorizados del instructor.
        </p>
    </div>

    <a
        href="{{ route('instructores.show', $instructor) }}"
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
                <li>{{ $error }}</li>
            @endforeach
        </ul>

    </div>

@endif


<form
    method="POST"
    action="{{ route('instructores.update', $instructor) }}"
    class="form-card"
>

    @csrf
    @method('PUT')


    {{-- DATOS DEL INSTRUCTOR --}}
    <div class="form-section">

        <div class="section-title">
            Datos del instructor
        </div>

        <div class="grid">

            <div class="field">

                <label for="origen">
                    Tipo de instructor
                    <span class="required">*</span>
                </label>

                <select id="origen">

                    <option
                        value="persona"
                        @selected($origenActual === 'persona')
                    >
                        Persona registrada
                    </option>

                    <option
                        value="externo"
                        @selected($origenActual === 'externo')
                    >
                        Instructor externo
                    </option>

                </select>

            </div>


            <div
                class="field"
                id="campo_persona"
            >

                <label for="persona_id">
                    Persona
                    <span class="required">*</span>
                </label>

                <select
                    id="persona_id"
                    name="persona_id"
                >

                    <option value="">
                        Selecciona una persona
                    </option>

                    @foreach ($personas as $persona)

                        <option
                            value="{{ $persona->id }}"
                            @selected(
                                (string) $personaSeleccionada
                                ===
                                (string) $persona->id
                            )
                        >
                            {{ $persona->nombre_completo }}

                            @if ($persona->tipoPersonal)
                                -
                                {{ $persona->tipoPersonal->nombre }}
                            @endif
                        </option>

                    @endforeach

                </select>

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
                    value="{{
                        old(
                            'nombre_externo',
                            $instructor->nombre_externo
                        )
                    }}"
                    maxlength="255"
                >

            </div>


            <div class="field">

                <label>
                    Estado del instructor
                </label>

                <input
                    type="hidden"
                    name="activo"
                    value="0"
                >

                <div class="checkbox-field">

                    <input
                        id="activo"
                        type="checkbox"
                        name="activo"
                        value="1"
                        @checked(
                            (bool) old(
                                'activo',
                                $instructor->activo
                            )
                        )
                    >

                    <label for="activo">
                        Instructor activo
                    </label>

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
                Modifica los cursos que el instructor
                tiene autorizado impartir.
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
                Este instructor no tiene cursos autorizados.
            </div>


            @foreach ($autorizaciones as $indice => $autorizacion)

                <div class="authorization-row">

                    <div class="field">

                        <label>
                            Curso
                            <span class="required">*</span>
                        </label>

                        <select
                            name="autorizaciones[{{ $indice }}][curso_id]"
                            required
                        >

                            <option value="">
                                Selecciona un curso
                            </option>

                            @foreach ($cursos as $curso)

                                <option
                                    value="{{ $curso->id }}"
                                    @selected(
                                        (string) (
                                            $autorizacion['curso_id']
                                            ?? ''
                                        )
                                        ===
                                        (string) $curso->id
                                    )
                                >
                                    {{ $curso->nombre }}
                                </option>

                            @endforeach

                        </select>

                    </div>


                    <div class="field">

                        <label>
                            Fecha de autorización
                        </label>

                        <input
                            type="date"
                            name="autorizaciones[{{ $indice }}][fecha_autorizacion]"
                            value="{{
                                $autorizacion[
                                    'fecha_autorizacion'
                                ] ?? ''
                            }}"
                            required
                        >

                    </div>


                    <div class="field">

                        <label>
                            Vencimiento
                        </label>

                        <input
                            type="date"
                            name="autorizaciones[{{ $indice }}][fecha_vencimiento]"
                            value="{{
                                $autorizacion[
                                    'fecha_vencimiento'
                                ] ?? ''
                            }}"
                            required
                        >

                    </div>


                    <div class="checkbox-field">

                        <input
                            type="hidden"
                            name="autorizaciones[{{ $indice }}][activo]"
                            value="0"
                        >

                        <input
                            id="autorizacion_activa_{{ $indice }}"
                            type="checkbox"
                            name="autorizaciones[{{ $indice }}][activo]"
                            value="1"
                            @checked(
                                (bool) (
                                    $autorizacion['activo']
                                    ?? true
                                )
                            )
                        >

                        <label
                            for="autorizacion_activa_{{ $indice }}"
                        >
                            Activa
                        </label>

                    </div>


                    <button
                        type="button"
                        class="remove-button"
                    >
                        Quitar
                    </button>

                </div>

            @endforeach

        </div>

    </div>


    <div class="form-actions">

        <a
            href="{{ route('instructores.show', $instructor) }}"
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


{{-- PLANTILLA DE NUEVA AUTORIZACIÓN --}}
<template id="plantilla_autorizacion">

    <div class="authorization-row">

        <div class="field">

            <label>
                Curso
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
            </label>

            <input
                type="date"
                name="autorizaciones[__INDEX__][fecha_autorizacion]"
                required
            >

        </div>


        <div class="field">

            <label>
                Vencimiento
            </label>

            <input
                type="date"
                name="autorizaciones[__INDEX__][fecha_vencimiento]"
                required
            >

        </div>


        <div class="checkbox-field">

            <input
                type="hidden"
                name="autorizaciones[__INDEX__][activo]"
                value="0"
            >

            <input
                id="autorizacion_activa___INDEX__"
                type="checkbox"
                name="autorizaciones[__INDEX__][activo]"
                value="1"
                checked
            >

            <label
                for="autorizacion_activa___INDEX__"
            >
                Activa
            </label>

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
    | Instructor interno / externo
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

            campoPersona.classList.add('hidden');
            campoExterno.classList.remove('hidden');

            persona.value = '';
            persona.required = false;

            nombreExterno.required = true;

        } else {

            campoPersona.classList.remove('hidden');
            campoExterno.classList.add('hidden');

            nombreExterno.value = '';
            nombreExterno.required = false;

            persona.required = true;
        }
    }


    origen.addEventListener(
        'change',
        actualizarOrigen
    );

    actualizarOrigen();


    /*
    |--------------------------------------------------------------------------
    | Cursos autorizados
    |--------------------------------------------------------------------------
    */

    const contenedor =
        document.getElementById('autorizaciones');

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

    let indice = {{ count($autorizaciones) }};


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


    function agregarAutorizacion() {

        const html =
            plantilla.innerHTML.replaceAll(
                '__INDEX__',
                indice
            );

        contenedor.insertAdjacentHTML(
            'beforeend',
            html
        );

        indice++;

        actualizarMensajeVacio();
    }


    botonAgregar.addEventListener(
        'click',
        agregarAutorizacion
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
                    .closest('.authorization-row')
                    .remove();

                actualizarMensajeVacio();
            }
        }
    );


    actualizarMensajeVacio();
</script>
@endpush