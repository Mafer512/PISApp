@if ($errors->any())

    <div class="error-box">

        <strong>
            No fue posible guardar el plan de formación.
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


@php

    $filasCursos = old('cursos');

    if ($filasCursos === null) {

        if (isset($plan)) {

            $filasCursos = $plan
                ->cursosDelPlan
                ->sortBy('orden')
                ->map(function ($detalle) {
                    return [
                        'curso_id' =>
                            $detalle->curso_id,

                        'orden' =>
                            $detalle->orden,

                        'dia_habil_inicio' =>
                            $detalle->dia_habil_inicio,

                        'duracion_dias_habiles' =>
                            $detalle->duracion_dias_habiles,

                        'duracion_horas' =>
                            $detalle->duracion_horas,

                        'obligatorio' =>
                            $detalle->obligatorio,

                        'observaciones' =>
                            $detalle->observaciones,
                    ];
                })
                ->values()
                ->all();

        } else {

            $filasCursos = [
                [
                    'curso_id' => '',
                    'orden' => 1,
                    'dia_habil_inicio' => 1,
                    'duracion_dias_habiles' => '',
                    'duracion_horas' => '',
                    'obligatorio' => true,
                    'observaciones' => '',
                ],
            ];

        }
    }

@endphp


<div class="form-grid">

    <div class="form-group">

        <label for="codigo">
            Código *
        </label>

        <input
            type="text"
            id="codigo"
            name="codigo"
            maxlength="50"
            value="{{ old('codigo', $plan->codigo ?? '') }}"
            required
        >

    </div>


    <div class="form-group">

        <label for="nombre">
            Nombre del plan *
        </label>

        <input
            type="text"
            id="nombre"
            name="nombre"
            maxlength="150"
            value="{{ old('nombre', $plan->nombre ?? '') }}"
            required
        >

    </div>


    <div class="form-group">

        <label for="perfil_id">
            Perfil *
        </label>

        <select
            id="perfil_id"
            name="perfil_id"
            required
        >

            <option value="">
                Selecciona un perfil
            </option>

            @foreach ($perfiles as $perfil)

                <option
                    value="{{ $perfil->id }}"
                    @selected(
                        old(
                            'perfil_id',
                            $plan->perfil_id ?? null
                        ) == $perfil->id
                    )
                >
                    {{ $perfil->nombre }}
                </option>

            @endforeach

        </select>

    </div>


    <div class="form-group">

        <label for="modalidad_capacitacion_id">
            Modalidad de capacitación *
        </label>

        <select
            id="modalidad_capacitacion_id"
            name="modalidad_capacitacion_id"
            required
        >

            <option value="">
                Selecciona una modalidad
            </option>

            @foreach ($modalidades as $modalidad)

                <option
                    value="{{ $modalidad->id }}"
                    @selected(
                        old(
                            'modalidad_capacitacion_id',
                            $plan->modalidad_capacitacion_id ?? null
                        ) == $modalidad->id
                    )
                >
                    {{ $modalidad->nombre }}
                </option>

            @endforeach

        </select>

    </div>


    <div class="form-group">

        <label for="version">
            Versión
        </label>

        <input
            type="text"
            id="version"
            name="version"
            maxlength="30"
            placeholder="Ej. 2026.1"
            value="{{ old('version', $plan->version ?? '') }}"
        >

    </div>


    <div class="form-group">

        <label for="cupo_minimo">
            Cupo mínimo *
        </label>

        <input
            type="number"
            id="cupo_minimo"
            name="cupo_minimo"
            min="1"
            max="25"
            value="{{ old('cupo_minimo', $plan->cupo_minimo ?? 1) }}"
            required
        >

    </div>


    <div class="form-group">

        <label for="cupo_maximo">
            Cupo máximo *
        </label>

        <input
            type="number"
            id="cupo_maximo"
            name="cupo_maximo"
            min="1"
            max="25"
            value="{{ old('cupo_maximo', $plan->cupo_maximo ?? 25) }}"
            required
        >

    </div>

</div>


<div class="form-group full-width">

    <label for="descripcion">
        Descripción
    </label>

    <textarea
        id="descripcion"
        name="descripcion"
        rows="3"
        maxlength="255"
    >{{ old('descripcion', $plan->descripcion ?? '') }}</textarea>

</div>


@if (isset($plan))

    <div class="form-group checkbox-group">

        <input
            type="checkbox"
            id="activo"
            name="activo"
            value="1"
            @checked(
                old(
                    'activo',
                    $plan->activo
                )
            )
        >

        <label for="activo">
            Plan activo
        </label>

    </div>

@endif


<div class="courses-section">

    <div class="courses-header">

        <div>

            <h3>
                Cursos del plan
            </h3>

            <p>
                Define el orden y la programación académica
                de los cursos que forman parte del plan.
            </p>

        </div>


        <button
            type="button"
            id="agregar-curso"
            class="btn btn-secondary"
        >
            Agregar curso
        </button>

    </div>


    <div
        id="lista-cursos"
        class="courses-list"
    >

        @foreach ($filasCursos as $indice => $fila)

            <div
                class="course-row"
                data-index="{{ $indice }}"
            >

                <div class="course-row-header">

                    <strong>
                        Curso
                        <span class="course-number">
                            {{ $indice + 1 }}
                        </span>
                    </strong>


                    <button
                        type="button"
                        class="remove-course"
                    >
                        Quitar
                    </button>

                </div>


                <div class="course-grid">

                    <div class="form-group course-select-group">

                        <label>
                            Curso *
                        </label>

                        <select
                            name="cursos[{{ $indice }}][curso_id]"
                            class="curso-select"
                            required
                        >

                            <option value="">
                                Selecciona un curso
                            </option>

                            @foreach ($cursos as $curso)

                                <option
                                    value="{{ $curso->id }}"
                                    data-horas="{{ $curso->duracion_horas }}"
                                    data-dias="{{ $curso->duracion_dias }}"
                                    @selected(
                                        ($fila['curso_id'] ?? null)
                                        == $curso->id
                                    )
                                >
                                    {{ $curso->codigo }}
                                    -
                                    {{ $curso->nombre }}

                                    @if ($curso->tipoCurso)

                                        ({{ $curso->tipoCurso->nombre }})

                                    @endif
                                </option>

                            @endforeach

                        </select>

                    </div>


                    <div class="form-group">

                        <label>
                            Orden *
                        </label>

                        <input
                            type="number"
                            name="cursos[{{ $indice }}][orden]"
                            class="curso-orden"
                            min="1"
                            value="{{ $fila['orden'] ?? ($indice + 1) }}"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label>
                            Día hábil de inicio
                        </label>

                        <input
                            type="number"
                            name="cursos[{{ $indice }}][dia_habil_inicio]"
                            class="curso-dia"
                            min="1"
                            value="{{ $fila['dia_habil_inicio'] ?? '' }}"
                        >

                    </div>


                    <div class="form-group">

                        <label>
                            Duración días hábiles
                        </label>

                        <input
                            type="number"
                            name="cursos[{{ $indice }}][duracion_dias_habiles]"
                            class="curso-dias"
                            min="0.5"
                            step="0.5"
                            value="{{ $fila['duracion_dias_habiles'] ?? '' }}"
                        >

                    </div>


                    <div class="form-group">

                        <label>
                            Duración horas
                        </label>

                        <input
                            type="number"
                            name="cursos[{{ $indice }}][duracion_horas]"
                            class="curso-horas"
                            min="0.01"
                            step="0.01"
                            value="{{ $fila['duracion_horas'] ?? '' }}"
                        >

                    </div>


                    <div class="form-group checkbox-group course-required">

                        <input
                            type="hidden"
                            name="cursos[{{ $indice }}][obligatorio]"
                            value="0"
                        >

                        <input
                            type="checkbox"
                            name="cursos[{{ $indice }}][obligatorio]"
                            value="1"
                            @checked(
                                (bool) (
                                    $fila['obligatorio']
                                    ?? true
                                )
                            )
                        >

                        <label>
                            Curso obligatorio
                        </label>

                    </div>

                </div>


                <div class="form-group full-width">

                    <label>
                        Observaciones del curso
                    </label>

                    <input
                        type="text"
                        name="cursos[{{ $indice }}][observaciones]"
                        maxlength="255"
                        value="{{ $fila['observaciones'] ?? '' }}"
                        placeholder="Observaciones opcionales"
                    >

                </div>

            </div>

        @endforeach

    </div>

</div>


@push('scripts')

<script>
document.addEventListener(
    'DOMContentLoaded',
    function () {

        const lista =
            document.getElementById('lista-cursos');

        const botonAgregar =
            document.getElementById('agregar-curso');


        if (!lista || !botonAgregar) {
            return;
        }


        function renumerar() {

            const filas =
                lista.querySelectorAll('.course-row');

            filas.forEach(
                function (fila, indice) {

                    fila.dataset.index = indice;

                    const numero =
                        fila.querySelector('.course-number');

                    if (numero) {
                        numero.textContent = indice + 1;
                    }


                    fila
                        .querySelectorAll(
                            'input, select'
                        )
                        .forEach(
                            function (campo) {

                                if (!campo.name) {
                                    return;
                                }

                                campo.name =
                                    campo.name.replace(
                                        /cursos\[\d+\]/,
                                        'cursos['
                                            + indice
                                            + ']'
                                    );
                            }
                        );


                    const orden =
                        fila.querySelector('.curso-orden');

                    if (orden) {
                        orden.value = indice + 1;
                    }
                }
            );
        }


        function vincularFila(fila) {

            const quitar =
                fila.querySelector('.remove-course');

            const select =
                fila.querySelector('.curso-select');

            const horas =
                fila.querySelector('.curso-horas');

            const dias =
                fila.querySelector('.curso-dias');


            if (quitar) {

                quitar.addEventListener(
                    'click',
                    function () {

                        const filas =
                            lista.querySelectorAll(
                                '.course-row'
                            );

                        if (filas.length <= 1) {

                            alert(
                                'El plan debe contener al menos un curso.'
                            );

                            return;
                        }

                        fila.remove();

                        renumerar();
                    }
                );
            }


            if (select) {

                select.addEventListener(
                    'change',
                    function () {

                        const opcion =
                            select.options[
                                select.selectedIndex
                            ];

                        if (!opcion) {
                            return;
                        }

                        if (
                            horas
                            && !horas.value
                            && opcion.dataset.horas
                        ) {
                            horas.value =
                                opcion.dataset.horas;
                        }

                        if (
                            dias
                            && !dias.value
                            && opcion.dataset.dias
                        ) {
                            dias.value =
                                opcion.dataset.dias;
                        }
                    }
                );
            }
        }


        lista
            .querySelectorAll('.course-row')
            .forEach(vincularFila);


        botonAgregar.addEventListener(
            'click',
            function () {

                const primera =
                    lista.querySelector('.course-row');

                if (!primera) {
                    return;
                }

                const nueva =
                    primera.cloneNode(true);

                nueva
                    .querySelectorAll(
                        'input, select'
                    )
                    .forEach(
                        function (campo) {

                            if (
                                campo.type
                                === 'hidden'
                            ) {
                                return;
                            }

                            if (
                                campo.type
                                === 'checkbox'
                            ) {
                                campo.checked = true;
                            } else {
                                campo.value = '';
                            }
                        }
                    );


                lista.appendChild(nueva);

                vincularFila(nueva);

                renumerar();

                const dia =
                    nueva.querySelector('.curso-dia');

                if (dia) {
                    dia.value = 1;
                }
            }
        );


        renumerar();
    }
);
</script>

@endpush