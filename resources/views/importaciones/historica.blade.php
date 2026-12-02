@extends('layouts.app')

@section('title', 'PISApp - Importar concentrado')

@section('page-title', 'Importar concentrado')

@push('styles')

    .import-header {
        margin-bottom: 24px;
    }

    .import-header h2 {
        margin-bottom: 7px;
        font-size: 27px;
    }

    .import-header p {
        color: var(--muted);
        line-height: 1.6;
    }

    .card {
        margin-bottom: 22px;
        overflow: hidden;
        border: 1px solid var(--border);
        border-radius: 12px;
        background: white;
    }

    .card-header {
        padding: 17px 20px;
        border-bottom: 1px solid var(--border);
        background: #fafbfc;
    }

    .card-header h3 {
        margin: 0;
        font-size: 17px;
    }

    .card-body {
        padding: 22px;
    }

    .upload-box {
        padding: 28px;
        border: 2px dashed #cbd5e1;
        border-radius: 10px;
        background: #fafafa;
    }

    .upload-box label {
        display: block;
        margin-bottom: 10px;
        font-weight: 700;
    }

    .upload-box input[type="file"] {
        display: block;
        width: 100%;
        margin-bottom: 15px;
        padding: 11px;
        border: 1px solid #d1d5db;
        border-radius: 7px;
        background: white;
    }

    .help {
        margin-bottom: 18px;
        color: var(--muted);
        font-size: 13px;
        line-height: 1.5;
    }

    .button-primary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 11px 18px;
        border: none;
        border-radius: 7px;
        background: var(--sidebar-bg);
        color: white;
        cursor: pointer;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
    }

    .button-primary:hover {
        background: var(--sidebar-active);
        color: white;
        text-decoration: none;
    }

    .summary-grid {
        display: grid;
        grid-template-columns:
            repeat(auto-fit, minmax(170px, 1fr));
        gap: 14px;
    }

    .summary-item {
        padding: 17px;
        border: 1px solid var(--border);
        border-radius: 9px;
        background: #fafbfc;
    }

    .summary-item.success {
        border-color: #bbf7d0;
        background: #f0fdf4;
    }

    .summary-item.warning {
        border-color: #fde68a;
        background: #fffbeb;
    }

    .summary-item.danger {
        border-color: #fecaca;
        background: #fef2f2;
    }

    .summary-item.info {
        border-color: #bfdbfe;
        background: #eff6ff;
    }

    .summary-number {
        display: block;
        margin-bottom: 5px;
        color: #111827;
        font-size: 25px;
        font-weight: 700;
    }

    .summary-label {
        color: var(--muted);
        font-size: 12px;
        line-height: 1.4;
    }

    .file-name {
        display: inline-block;
        margin-bottom: 18px;
        padding: 7px 11px;
        border-radius: 7px;
        background: #f3f4f6;
        font-size: 13px;
        font-weight: 600;
    }

    .safe-notice,
    .warning-notice,
    .error-box,
    .success-box {
        margin-top: 18px;
        padding: 14px 16px;
        border-radius: 8px;
        line-height: 1.55;
    }

    .safe-notice {
        border: 1px solid #bfdbfe;
        background: #eff6ff;
        color: #1e40af;
    }

    .warning-notice {
        border: 1px solid #fde68a;
        background: #fffbeb;
        color: #78350f;
    }

    .error-box {
        margin-top: 0;
        margin-bottom: 20px;
        border: 1px solid #fecaca;
        background: #fef2f2;
        color: #991b1b;
    }

    .success-box {
        margin-top: 0;
        margin-bottom: 20px;
        border: 1px solid #bbf7d0;
        background: #f0fdf4;
        color: #166534;
    }

    .error-box ul {
        margin: 8px 0 0 20px;
    }

    .table-responsive {
        width: 100%;
        overflow-x: auto;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    th {
        padding: 12px 14px;
        text-align: left;
        border-bottom: 1px solid var(--border);
        background: #f9fafb;
        color: #4b5563;
        font-size: 12px;
    }

    td {
        padding: 13px 14px;
        border-bottom: 1px solid #eef0f3;
        font-size: 13px;
    }

    tbody tr:last-child td {
        border-bottom: none;
    }

    .section-note {
        margin-bottom: 18px;
        color: var(--muted);
        font-size: 13px;
        line-height: 1.6;
    }

    .confirm-actions,
    .group-actions {
        margin-top: 20px;
    }

    @media (max-width: 800px) {
        .summary-grid {
            grid-template-columns:
                repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 520px) {
        .summary-grid {
            grid-template-columns: 1fr;
        }
    }

@endpush


@section('content')

    <div class="import-header">

        <h2>
            Importar concentrado de personal
        </h2>

        <p>
            Selecciona el concentrado maestro utilizado por PISApp.
            El sistema leerá el personal operativo,
            personal no operativo, bajas y capacitación histórica
            antes de realizar cualquier modificación.
        </p>

    </div>


    {{-- =========================================================
        ERRORES
    ========================================================== --}}

    @if ($errors->any())

        <div class="error-box">

            <strong>
                No fue posible completar la operación.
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


    {{-- =========================================================
        MENSAJE DE ÉXITO
    ========================================================== --}}

    @if (session('success'))

        <div class="success-box">
            {{ session('success') }}
        </div>

    @endif


    {{-- =========================================================
        RESULTADO DE IMPORTACIÓN CONFIRMADA
    ========================================================== --}}

    @if (session('importacion_resultado'))

        @php
            $importacion =
                session('importacion_resultado');

            $grupos =
                $importacion[
                    'grupos'
                ]
                ?? [];

            $gruposSugeridos =
                (int) (
                    $grupos[
                        'grupos_sugeridos'
                    ]
                    ?? 0
                );

            $personasPendientes =
                (int) (
                    $grupos[
                        'personas_pendientes'
                    ]
                    ?? 0
                );
        @endphp


        <div class="card">

            <div class="card-header">

                <h3>
                    Importación terminada
                </h3>

            </div>

            <div class="card-body">

                <div class="summary-grid">

                    <div class="summary-item success">

                        <span class="summary-number">
                            {{
                                $importacion[
                                    'personas_creadas'
                                ]
                                ?? 0
                            }}
                        </span>

                        <span class="summary-label">
                            Personas nuevas
                        </span>

                    </div>


                    <div class="summary-item info">

                        <span class="summary-number">
                            {{
                                $importacion[
                                    'personas_existentes'
                                ]
                                ?? 0
                            }}
                        </span>

                        <span class="summary-label">
                            Personas ya registradas
                        </span>

                    </div>


                    <div class="summary-item success">

                        <span class="summary-number">
                            {{
                                $importacion[
                                    'capacitaciones_creadas'
                                ]
                                ?? 0
                            }}
                        </span>

                        <span class="summary-label">
                            Capacitaciones incorporadas
                        </span>

                    </div>


                    <div class="summary-item info">

                        <span class="summary-number">
                            {{ $gruposSugeridos }}
                        </span>

                        <span class="summary-label">
                            Grupos sugeridos
                        </span>

                    </div>

                </div>


                @if ($personasPendientes > 0)

                    <div class="warning-notice">

                        <strong>
                            {{ $personasPendientes }}
                        </strong>

                        persona{{ $personasPendientes === 1 ? '' : 's' }}
                        quedó{{ $personasPendientes === 1 ? '' : 'aron' }}
                        pendiente{{ $personasPendientes === 1 ? '' : 's' }}
                        de agrupación.

                    </div>

                @endif


                @if ($gruposSugeridos > 0)

                    <div class="safe-notice">

                        <strong>
                            Siguiente módulo:
                        </strong>

                        PISApp ya preparó las sugerencias de grupos.
                        Revísalas antes de crear los grupos reales.

                    </div>


                    <div class="group-actions">

                        <a
                            href="{{
                                route(
                                    'grupos.index',
                                    [
                                        'sugerencias' => 1,
                                    ]
                                )
                            }}"
                            class="button-primary"
                        >
                            Revisar grupos sugeridos
                        </a>

                    </div>

                @endif

            </div>

        </div>

    @endif


    {{-- =========================================================
        SELECCIONAR CONCENTRADO
    ========================================================== --}}

    <div class="card">

        <div class="card-header">

            <h3>
                Seleccionar concentrado
            </h3>

        </div>

        <div class="card-body">

            <form
                method="POST"
                action="{{ route('importaciones.historica.previsualizar') }}"
                enctype="multipart/form-data"
            >

                @csrf

                <div class="upload-box">

                    <label for="archivo">
                        Concentrado Excel
                    </label>

                    <input
                        id="archivo"
                        type="file"
                        name="archivo"
                        accept=".xlsx,.xls"
                        required
                    >

                    <div class="help">
                        Selecciona el archivo maestro que contiene
                        P. Operativo, Personal no operativo y Bajas.
                        Formatos permitidos: XLSX y XLS.
                    </div>

                    <button
                        type="submit"
                        class="button-primary"
                    >
                        Analizar concentrado
                    </button>

                </div>

            </form>

            <div class="safe-notice">

                <strong>
                    Primero se realiza una revisión.
                </strong>

                Analizar el archivo no modifica la base de datos.
                Los cambios ocurren únicamente al confirmar
                la importación.

            </div>

        </div>

    </div>


    {{-- =========================================================
        PREVISUALIZACIÓN
    ========================================================== --}}

    @if (
        isset($resultado)
        &&
        is_array($resultado)
    )

        @php
            $resumen =
                $resultado[
                    'resumen'
                ]
                ?? [];

            $hojas =
                $resultado[
                    'hojas'
                ]
                ?? [];

            $errores =
                $resultado[
                    'errores'
                ]
                ?? [];

            $advertencias =
                $resultado[
                    'advertencias'
                ]
                ?? [];

            $totalErrores =
                (int) (
                    $resumen[
                        'errores'
                    ]
                    ?? count(
                        $errores
                    )
                );

            $totalAdvertencias =
                count(
                    $advertencias
                );

            $personasDetectadas =
                (int) (
                    $resumen[
                        'personas_detectadas'
                    ]
                    ?? 0
                );

            $capacitacionesDetectadas =
                (int) (
                    $resumen[
                        'capacitaciones_detectadas'
                    ]
                    ?? 0
                );
        @endphp


        <div class="card">

            <div class="card-header">

                <h3>
                    Concentrado reconocido
                </h3>

            </div>

            <div class="card-body">

                @isset($nombreArchivo)

                    <div class="file-name">
                        {{ $nombreArchivo }}
                    </div>

                @endisset


                <div class="summary-grid">

                    <div class="summary-item success">

                        <span class="summary-number">
                            {{ $personasDetectadas }}
                        </span>

                        <span class="summary-label">
                            Registros de personas detectados
                        </span>

                    </div>


                    <div class="summary-item info">

                        <span class="summary-number">
                            {{ $capacitacionesDetectadas }}
                        </span>

                        <span class="summary-label">
                            Registros de capacitación detectados
                        </span>

                    </div>


                    <div class="summary-item">

                        <span class="summary-number">
                            {{
                                $resumen[
                                    'hojas_analizadas'
                                ]
                                ?? count(
                                    $hojas
                                )
                            }}
                        </span>

                        <span class="summary-label">
                            Hojas analizadas
                        </span>

                    </div>


                    <div
                        class="summary-item
                        {{ $totalErrores > 0 ? 'danger' : 'success' }}"
                    >

                        <span class="summary-number">
                            {{ $totalErrores }}
                        </span>

                        <span class="summary-label">
                            Errores que bloquean la importación
                        </span>

                    </div>

                </div>

            </div>

        </div>


        {{-- =====================================================
            RESUMEN POR HOJA
        ====================================================== --}}

        @if (count($hojas) > 0)

            <div class="card">

                <div class="card-header">

                    <h3>
                        Personal encontrado
                    </h3>

                </div>

                <div class="card-body">

                    <div class="table-responsive">

                        <table>

                            <thead>
                                <tr>
                                    <th>
                                        Sección
                                    </th>

                                    <th>
                                        Personas
                                    </th>

                                    <th>
                                        Capacitaciones
                                    </th>
                                </tr>
                            </thead>

                            <tbody>

                                @foreach ($hojas as $hoja)

                                    <tr>

                                        <td>
                                            <strong>
                                                {{
                                                    $hoja[
                                                        'nombre'
                                                    ]
                                                    ?? '—'
                                                }}
                                            </strong>
                                        </td>

                                        <td>
                                            {{
                                                $hoja[
                                                    'personas'
                                                ]
                                                ?? 0
                                            }}
                                        </td>

                                        <td>
                                            {{
                                                $hoja[
                                                    'capacitaciones'
                                                ]
                                                ?? 0
                                            }}
                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        @endif


        {{-- =====================================================
            ADVERTENCIAS RESUMIDAS
        ====================================================== --}}

        @if (
            $totalAdvertencias > 0
            &&
            $totalErrores === 0
        )

            <div class="warning-notice">

                PISApp encontró

                <strong>
                    {{ $totalAdvertencias }}
                </strong>

                advertencia{{ $totalAdvertencias === 1 ? '' : 's' }}
                durante la lectura.

                Estas advertencias no bloquean la importación.
                Los registros que no puedan utilizarse correctamente
                serán tratados conforme a las reglas del importador.

            </div>

        @endif


        {{-- =====================================================
            ERRORES REALES
        ====================================================== --}}

        @if ($totalErrores > 0)

            <div class="card">

                <div class="card-header">

                    <h3>
                        El archivo necesita correcciones
                    </h3>

                </div>

                <div class="card-body">

                    <div class="error-box">

                        Se encontraron

                        <strong>
                            {{ $totalErrores }}
                        </strong>

                        error{{ $totalErrores === 1 ? '' : 'es' }}
                        que impide{{ $totalErrores === 1 ? '' : 'n' }}
                        realizar la importación.

                    </div>


                    @if (count($errores) > 0)

                        <div class="table-responsive">

                            <table>

                                <thead>
                                    <tr>
                                        <th>
                                            Hoja
                                        </th>

                                        <th>
                                            Fila
                                        </th>

                                        <th>
                                            Problema
                                        </th>
                                    </tr>
                                </thead>

                                <tbody>

                                    @foreach (
                                        array_slice(
                                            $errores,
                                            0,
                                            50
                                        )
                                        as $error
                                    )

                                        <tr>

                                            <td>
                                                {{
                                                    $error[
                                                        'hoja'
                                                    ]
                                                    ?? '—'
                                                }}
                                            </td>

                                            <td>
                                                {{
                                                    $error[
                                                        'fila'
                                                    ]
                                                    ?? '—'
                                                }}
                                            </td>

                                            <td>
                                                {{
                                                    $error[
                                                        'mensaje'
                                                    ]
                                                    ?? 'Error sin descripción.'
                                                }}
                                            </td>

                                        </tr>

                                    @endforeach

                                </tbody>

                            </table>

                        </div>

                    @endif

                </div>

            </div>

        @else

            {{-- =================================================
                CONFIRMAR
            ================================================== --}}

            <div class="card">

                <div class="card-header">

                    <h3>
                        Confirmar importación
                    </h3>

                </div>

                <div class="card-body">

                    <p class="section-note">
                        El concentrado fue leído correctamente.
                        Al continuar, PISApp actualizará la información
                        de personal e incorporará el historial de
                        capacitación correspondiente.
                    </p>


                    <div class="safe-notice">

                        <strong>
                            Después de importar,
                        </strong>

                        PISApp utilizará únicamente al personal activo
                        para preparar automáticamente las sugerencias
                        de grupos conforme a perfil, modalidad,
                        vigencia y plan de formación.

                        Los grupos reales todavía tendrán que ser
                        revisados antes de crearse.

                    </div>


                    <div class="confirm-actions">

                        <form
                            method="POST"
                            action="{{ route('importaciones.historica.confirmar') }}"
                            onsubmit="return confirm('¿Confirmas que deseas importar este concentrado en PISApp?');"
                        >

                            @csrf
                        <input
    type="hidden"
    name="previsualizacion_id"
    value="{{ $idPrevisualizacion ?? '' }}"
>
                            <button
                                type="submit"
                                class="button-primary"
                            >
                                Confirmar importación y preparar grupos
                            </button>

                        </form>

                    </div>

                </div>

            </div>

        @endif

    @endif

@endsection