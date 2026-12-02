@if ($errors->any())

    <div class="error-box">

        <strong>
            No fue posible guardar el curso.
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


<div class="form-grid">

    <div class="form-group">

        <label for="codigo">
            Código *
        </label>

        <input
            type="text"
            id="codigo"
            name="codigo"
            maxlength="30"
            value="{{ old('codigo', $curso->codigo ?? '') }}"
            required
        >

    </div>


    <div class="form-group">

        <label for="nombre">
            Nombre del curso *
        </label>

        <input
            type="text"
            id="nombre"
            name="nombre"
            maxlength="180"
            value="{{ old('nombre', $curso->nombre ?? '') }}"
            required
        >

    </div>


    <div class="form-group">

        <label for="tipo_curso_id">
            Tipo de curso *
        </label>

        <select
            id="tipo_curso_id"
            name="tipo_curso_id"
            required
        >

            <option value="">
                Selecciona una opción
            </option>

            @foreach ($tiposCurso as $tipo)

                <option
                    value="{{ $tipo->id }}"
                    @selected(
                        old(
                            'tipo_curso_id',
                            $curso->tipo_curso_id ?? null
                        ) == $tipo->id
                    )
                >
                    {{ $tipo->nombre }}
                </option>

            @endforeach

        </select>

    </div>


    <div class="form-group">

        <label for="formato_constancia_id">
            Formato de constancia
        </label>

        <select
            id="formato_constancia_id"
            name="formato_constancia_id"
        >

            <option value="">
                Sin formato asignado
            </option>

            @foreach ($formatosConstancia as $formato)

                <option
                    value="{{ $formato->id }}"
                    @selected(
                        old(
                            'formato_constancia_id',
                            $curso->formato_constancia_id ?? null
                        ) == $formato->id
                    )
                >
                    {{ $formato->nombre }}
                </option>

            @endforeach

        </select>

    </div>


    <div class="form-group">

        <label for="escolaridad_minima_id">
            Escolaridad mínima
        </label>

        <select
            id="escolaridad_minima_id"
            name="escolaridad_minima_id"
        >

            <option value="">
                Sin requisito
            </option>

            @foreach ($escolaridades as $escolaridad)

                <option
                    value="{{ $escolaridad->id }}"
                    @selected(
                        old(
                            'escolaridad_minima_id',
                            $curso->escolaridad_minima_id ?? null
                        ) == $escolaridad->id
                    )
                >
                    {{ $escolaridad->nombre }}
                </option>

            @endforeach

        </select>

    </div>


    <div class="form-group">

        <label for="vigencia_meses">
            Vigencia en meses
        </label>

        <input
            type="number"
            id="vigencia_meses"
            name="vigencia_meses"
            min="0"
            value="{{
                old(
                    'vigencia_meses',
                    $curso->vigencia_meses ?? ''
                )
            }}"
        >

    </div>


    <div class="form-group">

        <label for="calificacion_minima">
            Calificación mínima *
        </label>

        <input
            type="number"
            id="calificacion_minima"
            name="calificacion_minima"
            min="0"
            max="100"
            step="0.01"
            value="{{
                old(
                    'calificacion_minima',
                    $curso->calificacion_minima ?? '80.00'
                )
            }}"
            required
        >

    </div>


    <div class="form-group">

        <label for="duracion_horas">
            Duración en horas
        </label>

        <input
            type="number"
            id="duracion_horas"
            name="duracion_horas"
            min="0"
            step="0.01"
            value="{{
                old(
                    'duracion_horas',
                    $curso->duracion_horas ?? ''
                )
            }}"
        >

    </div>


    <div class="form-group">

        <label for="duracion_dias">
            Duración en días
        </label>

        <input
            type="number"
            id="duracion_dias"
            name="duracion_dias"
            min="0"
            value="{{
                old(
                    'duracion_dias',
                    $curso->duracion_dias ?? ''
                )
            }}"
        >

    </div>


    <div class="form-group">

        <label for="tipo_contenido">
            Tipo de contenido
        </label>

        <input
            type="text"
            id="tipo_contenido"
            name="tipo_contenido"
            maxlength="30"
            placeholder="Ej. Teórico, práctico, mixto"
            value="{{
                old(
                    'tipo_contenido',
                    $curso->tipo_contenido ?? ''
                )
            }}"
        >

    </div>


    <div class="form-group">

        <label for="version_programa">
            Versión del programa
        </label>

        <input
            type="text"
            id="version_programa"
            name="version_programa"
            maxlength="50"
            placeholder="Ej. 2026.1"
            value="{{
                old(
                    'version_programa',
                    $curso->version_programa ?? ''
                )
            }}"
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
        rows="4"
    >{{ old('descripcion', $curso->descripcion ?? '') }}</textarea>

</div>


<div class="form-group full-width">

    <label for="observaciones">
        Observaciones
    </label>

    <textarea
        id="observaciones"
        name="observaciones"
        rows="4"
    >{{ old('observaciones', $curso->observaciones ?? '') }}</textarea>

</div>


@if (isset($curso))

    <div class="form-group checkbox-group">

        <input
            type="checkbox"
            id="activo"
            name="activo"
            value="1"
            @checked(
                old(
                    'activo',
                    $curso->activo
                )
            )
        >

        <label for="activo">
            Curso activo
        </label>

    </div>

@endif