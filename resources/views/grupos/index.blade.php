@extends('layouts.app')

@section('title', 'PISApp - Grupos')
@section('page-title', 'Grupos')


@push('styles')

    .groups-page .page-actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: 10px;
    }

    .groups-card {
        overflow: hidden;
        margin-bottom: 24px;
    }

    .section-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 18px;
        padding: 20px 22px;
        border-bottom: 1px solid #e5e7eb;
    }

    .section-header h3 {
        margin: 0 0 5px;
        color: #17233c;
        font-size: 18px;
    }

    .section-header p {
        margin: 0;
        color: #6b7280;
        font-size: 13px;
    }

    .simulation-box,
    .draft-box,
    .success-box,
    .error-box {
        margin-bottom: 22px;
        padding: 14px 16px;
        border-radius: 9px;
        font-size: 13px;
        line-height: 1.5;
    }

    .simulation-box {
        border: 1px solid #bfdbfe;
        background: #eff6ff;
        color: #1e40af;
    }

    .draft-box {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        border: 1px solid #93c5fd;
        background: #eff6ff;
        color: #1e40af;
    }

    .success-box {
        border: 1px solid #bbf7d0;
        background: #f0fdf4;
        color: #166534;
    }

    .error-box {
        border: 1px solid #fecaca;
        background: #fef2f2;
        color: #991b1b;
    }

    .summary-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 22px;
    }

    .summary-card {
        padding: 18px;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        background: #ffffff;
    }

    .summary-card.warning {
        border-color: #fde68a;
        background: #fffbeb;
    }

    .summary-number {
        margin-bottom: 5px;
        color: #17233c;
        font-size: 28px;
        font-weight: 800;
    }

    .summary-card.warning .summary-number {
        color: #92400e;
    }

    .summary-label {
        color: #6b7280;
        font-size: 12px;
        font-weight: 600;
        line-height: 1.4;
    }


    /*
    |--------------------------------------------------------------------------
    | Grupo recomendado
    |--------------------------------------------------------------------------
    */

    .recommended-card {
        margin-bottom: 24px;
        overflow: hidden;
        border: 2px solid #7a274d;
        border-radius: 14px;
        background: linear-gradient(
            135deg,
            #fffafb 0%,
            #ffffff 60%,
            #fbf4e8 100%
        );
        box-shadow: 0 12px 28px rgba(74, 20, 47, 0.08);
    }

    .recommended-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 18px 20px;
        border-bottom: 1px solid #ead8df;
        background: rgba(122, 39, 77, 0.04);
    }

    .recommended-eyebrow {
        margin-bottom: 4px;
        color: #7a274d;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .recommended-card-header h3 {
        margin: 0;
        color: #2a1620;
        font-size: 21px;
    }

    .recommended-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 12px;
        border-radius: 999px;
        background: #7a274d;
        color: #ffffff;
        font-size: 12px;
        font-weight: 800;
        white-space: nowrap;
    }

    .recommended-body {
        padding: 20px;
    }

    .recommended-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 16px;
    }

    .recommended-metric {
        padding: 13px 14px;
        border: 1px solid #eadfe4;
        border-radius: 9px;
        background: rgba(255, 255, 255, 0.86);
    }

    .recommended-metric-label {
        display: block;
        margin-bottom: 5px;
        color: #7b6e74;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
    }

    .recommended-metric-value {
        color: #2a1620;
        font-size: 14px;
        font-weight: 800;
        line-height: 1.35;
    }

    .recommended-reason {
        margin-bottom: 16px;
        padding: 14px 16px;
        border-left: 4px solid #c59b52;
        border-radius: 7px;
        background: #fffaf0;
        color: #5e4a26;
        font-size: 13px;
        line-height: 1.55;
    }

    .recommended-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }

    .recommended-primary-button,
    .action-button-primary {
        border-color: #7a274d !important;
        background: #7a274d !important;
        color: #ffffff !important;
    }

    .recommended-primary-button:hover,
    .action-button-primary:hover {
        border-color: #5c1838 !important;
        background: #5c1838 !important;
        color: #ffffff !important;
    }

    .recommended-secondary-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 8px 12px;
        border: 1px solid #d7c5cc;
        border-radius: 7px;
        background: #ffffff;
        color: #5c1838;
        font-size: 12px;
        font-weight: 800;
        text-decoration: none;
    }

    .recommended-secondary-link:hover {
        background: #fff7fa;
    }

    .recommended-group-row {
        background: #fff9fb;
        box-shadow: inset 4px 0 0 #7a274d;
    }

    .recommended-group-row:hover {
        background: #fff4f8 !important;
    }

    .recommended-row-label {
        display: block;
        width: fit-content;
        margin-top: 6px;
        padding: 4px 7px;
        border-radius: 999px;
        background: #f5e8ed;
        color: #7a274d;
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
        white-space: nowrap;
    }


    /*
    |--------------------------------------------------------------------------
    | Tablas
    |--------------------------------------------------------------------------
    */

    .table-responsive {
        overflow-x: auto;
    }

    .groups-table {
        width: 100%;
        border-collapse: collapse;
    }

    .groups-table th {
        padding: 14px 16px;
        border-bottom: 1px solid #d1d5db;
        background: #fafafa;
        color: #374151;
        font-size: 12px;
        text-align: left;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .groups-table td {
        padding: 15px 16px;
        border-bottom: 1px solid #eef0f3;
        font-size: 14px;
        vertical-align: top;
    }

    .groups-table tbody tr.group-row:hover {
        background: #fafbfc;
    }

    .group-code {
        color: #17233c;
        font-weight: 700;
        white-space: nowrap;
    }

    .secondary {
        margin-top: 4px;
        color: #6b7280;
        font-size: 12px;
        line-height: 1.4;
    }

    .capacity {
        white-space: nowrap;
    }

    .minimum-warning {
        margin-top: 5px;
        color: #b45309;
        font-size: 11px;
        font-weight: 700;
        white-space: normal;
    }


    /*
    |--------------------------------------------------------------------------
    | Badges
    |--------------------------------------------------------------------------
    */

    .badge {
        display: inline-block;
        padding: 5px 9px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .badge-blue {
        background: #dbeafe;
        color: #1e40af;
    }

    .badge-green {
        background: #dcfce7;
        color: #166534;
    }

    .badge-yellow {
        background: #fef3c7;
        color: #92400e;
    }

    .badge-orange {
        background: #ffedd5;
        color: #9a3412;
    }

    .badge-red {
        background: #fee2e2;
        color: #991b1b;
    }

    .badge-gray {
        background: #f3f4f6;
        color: #4b5563;
    }


    /*
    |--------------------------------------------------------------------------
    | Botones
    |--------------------------------------------------------------------------
    */

    .action-link {
        display: inline-block;
        color: #17233c;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
    }

    .action-link:hover {
        text-decoration: underline;
    }

    .row-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 7px;
    }

    .action-button {
        display: inline-block;
        padding: 7px 11px;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        background: #ffffff;
        color: #17233c;
        cursor: pointer;
        font-family: inherit;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .action-button:hover {
        background: #f8fafc;
    }

    .action-button.active {
        border-color: #93c5fd;
        background: #eff6ff;
        color: #1d4ed8;
    }

    .not-ready-label {
        display: inline-block;
        padding: 6px 9px;
        border-radius: 7px;
        background: #fff7ed;
        color: #9a3412;
        font-size: 11px;
        font-weight: 800;
    }

    .participant-remove-button {
        padding: 6px 10px;
        border: 1px solid #fecaca;
        border-radius: 7px;
        background: #ffffff;
        color: #b91c1c;
        cursor: pointer;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .participant-remove-button:hover {
        background: #fef2f2;
    }


    /*
    |--------------------------------------------------------------------------
    | Estados
    |--------------------------------------------------------------------------
    */

    .review-message {
        padding: 16px 20px;
        border-top: 1px solid #fde68a;
        background: #fffbeb;
        color: #92400e;
        font-size: 13px;
        line-height: 1.5;
    }

    .pending-message {
        padding: 16px 20px;
        border-top: 1px solid #bfdbfe;
        background: #eff6ff;
        color: #1e40af;
        font-size: 13px;
        line-height: 1.5;
    }

    .empty-state {
        padding: 55px 25px;
        color: #6b7280;
        text-align: center;
    }

    .empty-state strong {
        display: block;
        margin-bottom: 7px;
        color: #374151;
    }


    /*
    |--------------------------------------------------------------------------
    | Participantes sugeridos
    |--------------------------------------------------------------------------
    */

    .participants-detail-row > td {
        padding: 0 !important;
        background: #f8fafc;
    }

    .participants-detail {
        padding: 20px;
        border-top: 1px solid #dbeafe;
        border-bottom: 1px solid #dbeafe;
    }

    .participants-detail-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 20px;
        margin-bottom: 16px;
    }

    .participants-detail-header h4 {
        margin: 0 0 5px;
        color: #17233c;
        font-size: 16px;
    }

    .participants-detail-header p {
        margin: 0;
        color: #6b7280;
        font-size: 13px;
    }

    .participants-count {
        display: inline-block;
        padding: 6px 10px;
        border-radius: 20px;
        background: #dbeafe;
        color: #1e40af;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .participants-count.warning {
        background: #fef3c7;
        color: #92400e;
    }

    .participants-table-wrapper {
        overflow-x: auto;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        background: #ffffff;
    }

    .participants-table {
        width: 100%;
        border-collapse: collapse;
    }

    .participants-table th {
        padding: 11px 13px;
        border-bottom: 1px solid #d1d5db;
        background: #f8fafc;
        color: #4b5563;
        font-size: 11px;
        text-align: left;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .participants-table td {
        padding: 12px 13px;
        border-bottom: 1px solid #eef0f3;
        background: #ffffff;
        font-size: 13px;
        vertical-align: middle;
    }

    .participants-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .participant-name {
        color: #17233c;
        font-weight: 700;
    }

    .participant-id {
        margin-top: 3px;
        color: #9ca3af;
        font-size: 11px;
    }

    .participant-course {
        color: #374151;
        font-weight: 600;
    }


    /*
    |--------------------------------------------------------------------------
    | Crear grupo desde sugerencia
    |--------------------------------------------------------------------------
    */

    .suggested-create-box {
        margin-top: 18px;
        padding: 18px;
        border: 1px solid #bbf7d0;
        border-radius: 9px;
        background: #f0fdf4;
    }

    .suggested-create-box.warning {
        border-color: #fde68a;
        background: #fffbeb;
    }

    .suggested-create-box h5 {
        margin: 0 0 5px;
        color: #166534;
        font-size: 15px;
    }

    .suggested-create-box.warning h5 {
        color: #92400e;
    }

    .suggested-create-description {
        margin: 0 0 15px;
        color: #4b5563;
        font-size: 12px;
        line-height: 1.5;
    }

    .suggested-create-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }

    .suggested-create-field {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .suggested-create-field.full {
        grid-column: 1 / -1;
    }

    .suggested-create-field label {
        color: #374151;
        font-size: 12px;
        font-weight: 700;
    }

    .suggested-create-field input,
    .suggested-create-field select,
    .suggested-create-field textarea {
        width: 100%;
        padding: 9px 11px;
        border: 1px solid #d1d5db;
        border-radius: 7px;
        background: #ffffff;
        color: #17233c;
        font-family: inherit;
        font-size: 13px;
        box-sizing: border-box;
    }

    .suggested-create-field textarea {
        min-height: 78px;
        resize: vertical;
    }

    .suggested-create-field input:focus,
    .suggested-create-field select:focus,
    .suggested-create-field textarea:focus {
        border-color: #93c5fd;
        outline: 2px solid #dbeafe;
        outline-offset: 0;
    }

    .suggested-create-actions {
        display: flex;
        justify-content: flex-end;
        grid-column: 1 / -1;
        margin-top: 3px;
    }

    .suggested-create-button {
        padding: 9px 15px;
        border: 1px solid #15803d;
        border-radius: 7px;
        background: #15803d;
        color: #ffffff;
        cursor: pointer;
        font-family: inherit;
        font-size: 13px;
        font-weight: 700;
    }

    .suggested-create-button:hover {
        background: #166534;
    }


    /*
    |--------------------------------------------------------------------------
    | Reasignación
    |--------------------------------------------------------------------------
    */

    .reassignment-box {
        margin-top: 16px;
        padding: 16px;
        border: 1px solid #dbeafe;
        border-radius: 8px;
        background: #ffffff;
    }

    .reassignment-box h5 {
        margin: 0 0 5px;
        color: #17233c;
        font-size: 14px;
    }

    .reassignment-box p {
        margin: 0 0 12px;
    }

    .reassignment-select {
        width: 100%;
        min-height: 40px;
        padding: 9px 11px;
        border: 1px solid #d1d5db;
        border-radius: 7px;
        background: #ffffff;
        color: #17233c;
        font-family: inherit;
    }

    .reassignment-select:focus {
        border-color: #93c5fd;
        outline: 2px solid #dbeafe;
    }

    .participant-search-status {
        margin: 9px 0 0;
    }

    .participant-search-results {
        display: grid;
        gap: 7px;
        margin-top: 10px;
    }

    .participant-search-result {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid #e5e7eb;
        border-radius: 7px;
        background: #ffffff;
        color: #17233c;
        cursor: pointer;
        font-family: inherit;
        text-align: left;
    }

    .participant-search-result:hover,
    .participant-search-result:focus {
        border-color: #93c5fd;
        background: #eff6ff;
        outline: none;
    }

    .participant-search-result strong {
        display: block;
        margin-bottom: 3px;
    }

    .participant-search-result small {
        display: block;
        color: #6b7280;
        font-size: 12px;
        line-height: 1.5;
    }

    .participant-reassignment-form {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-top: 14px;
    }

    .selected-participant-box {
        flex: 1;
        padding: 10px 12px;
        border: 1px solid #bfdbfe;
        border-radius: 7px;
        background: #eff6ff;
        color: #1e40af;
        font-size: 12px;
    }

    .participant-selected-text {
        margin-top: 4px;
        color: #17233c;
        font-weight: 600;
    }


    /*
    |--------------------------------------------------------------------------
    | Paginación
    |--------------------------------------------------------------------------
    */

    .pagination-wrapper {
        padding: 18px;
    }

    .pagination-simple {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
    }

    .pagination-simple a,
    .pagination-disabled {
        padding: 8px 13px;
        border: 1px solid #d1d5db;
        border-radius: 7px;
        background: #ffffff;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
    }

    .pagination-simple a {
        color: #17233c;
    }

    .pagination-simple a:hover {
        background: #f8fafc;
    }

    .pagination-disabled {
        border-color: #e5e7eb;
        background: #f9fafb;
        color: #9ca3af;
    }

    .pagination-info {
        color: #6b7280;
        font-size: 13px;
    }


    /*
    |--------------------------------------------------------------------------
    | Responsive
    |--------------------------------------------------------------------------
    */

    @media (max-width: 1000px) {
        .summary-grid,
        .recommended-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 850px) {
        .suggested-create-grid {
            grid-template-columns: 1fr;
        }

        .suggested-create-field.full,
        .suggested-create-actions {
            grid-column: auto;
        }

        .suggested-create-actions {
            justify-content: stretch;
        }

        .suggested-create-button {
            width: 100%;
        }
    }

    @media (max-width: 700px) {
        .groups-page .page-header,
        .recommended-card-header,
        .section-header,
        .participants-detail-header,
        .draft-box,
        .participant-reassignment-form {
            align-items: stretch;
            flex-direction: column;
        }

        .groups-page .page-actions {
            width: 100%;
            justify-content: flex-start;
        }

        .summary-grid,
        .recommended-grid {
            grid-template-columns: 1fr;
        }

        .pagination-simple {
            align-items: stretch;
            flex-direction: column;
            text-align: center;
        }
    }

@endpush


@section('content')

@php
    $mostrarSugerencias =
        $mostrarSugerencias
        ?? false;

    $sugerencias =
        $sugerencias
        ?? null;

    $errorSugerencias =
        $errorSugerencias
        ?? null;

    $modalidadesImparticion =
        $modalidadesImparticion
        ?? collect();
@endphp


<div class="groups-page">

    {{-- =========================================================
        MENSAJES
    ========================================================== --}}

    @if (session('success'))

        <div class="success-box">
            {{ session('success') }}
        </div>

    @endif


    @if (session('error'))

        <div class="error-box">
            {{ session('error') }}
        </div>

    @endif


    @if ($errors->any())

        <div class="error-box">

            <strong>
                No fue posible realizar la operación.
            </strong>

            <br>

            {{ $errors->first() }}

        </div>

    @endif


    {{-- =========================================================
        ENCABEZADO
    ========================================================== --}}

    <div class="page-header">

        <div>

            <h2>
                Grupos de capacitación
            </h2>

            <p>
                Revisa las propuestas automáticas,
                prepara el siguiente grupo prioritario
                y consulta los grupos ya registrados.
            </p>

        </div>


        <div class="page-actions">

            @if ($mostrarSugerencias)

                <a
                    href="{{ route('grupos.index') }}"
                    class="btn btn-secondary"
                >
                    Ocultar sugerencias
                </a>


                <a
                    href="{{
                        route(
                            'grupos.index',
                            [
                                'sugerencias' => 1,
                                'actualizar' => 1,
                            ]
                        )
                    }}"
                    class="btn btn-secondary"
                >
                    Actualizar análisis
                </a>

            @else

                <a
                    href="{{
                        route(
                            'grupos.index',
                            [
                                'sugerencias' => 1,
                            ]
                        )
                    }}"
                    class="btn btn-secondary"
                >
                    Analizar grupos sugeridos
                </a>

            @endif


            <a
                href="{{ route('grupos.create') }}"
                class="btn btn-primary"
            >
                Nuevo grupo
            </a>

        </div>

    </div>


    {{-- =========================================================
        SUGERENCIAS
    ========================================================== --}}

    @if ($mostrarSugerencias)

        @if ($errorSugerencias)

            <div class="error-box">

                <strong>
                    No fue posible generar las sugerencias.
                </strong>

                <br>

                {{ $errorSugerencias }}

            </div>

        @elseif ($sugerencias)

            @php
                $resumen =
                    data_get(
                        $sugerencias,
                        'resumen',
                        []
                    );

                $gruposSugeridos =
                    collect(
                        data_get(
                            $sugerencias,
                            'grupos',
                            []
                        )
                    );

                $pendientes =
                    collect(
                        data_get(
                            $sugerencias,
                            'pendientes',
                            []
                        )
                    );

                $totalGruposSugeridos =
                    (int) data_get(
                        $resumen,
                        'grupos_sugeridos',
                        0
                    );

                $personasEnGrupos =
                    (int) data_get(
                        $resumen,
                        'personas_en_grupos',
                        0
                    );

                $requierenRevision =
                    (int) data_get(
                        $resumen,
                        'no_elegible_escolaridad',
                        0
                    );

                $personasOcupadas =
                    (int) data_get(
                        $resumen,
                        'personas_ocupadas_excluidas',
                        0
                    );

                $personasPendientes =
                    (int) data_get(
                        $resumen,
                        'personas_pendientes',
                        0
                    );

                $borradorModificado =
                    (bool) data_get(
                        $sugerencias,
                        'borrador_modificado',
                        false
                    );

                $disponiblesReasignacion =
                    collect(
                        data_get(
                            $sugerencias,
                            'borrador_disponibles',
                            []
                        )
                    );

                $totalDisponiblesReasignacion =
                    $disponiblesReasignacion
                        ->count();


                /*
                |--------------------------------------------------------------------------
                | Grupo recomendado
                |--------------------------------------------------------------------------
                |
                | No altera el MotorGruposService.
                |
                | La vista toma únicamente los grupos que ya cumplen
                | el cupo mínimo y los compara así:
                |
                | 1. Prioridad:
                |    No cursado
                |    No acreditado
                |    Vencido
                |    Próximo a vencer
                |    Vigente
                |
                | 2. Mejor aprovechamiento del cupo.
                |
                | 3. Vencimiento más urgente.
                |
                */

                $pesosPrioridad = [
                    'No cursado' => 1,
                    'No acreditado' => 2,
                    'Vencido' => 3,
                    'Próximo a vencer' => 4,
                    'Vigente' => 5,
                ];

                $gruposRecomendables =
                    $gruposSugeridos
                        ->map(
                            function (
                                array $grupo,
                                $indice
                            ) use (
                                $pesosPrioridad
                            ) {
                                $participantes =
                                    collect(
                                        data_get(
                                            $grupo,
                                            'participantes',
                                            []
                                        )
                                    );

                                $cupoMinimo =
                                    max(
                                        1,
                                        (int) data_get(
                                            $grupo,
                                            'cupo_minimo',
                                            1
                                        )
                                    );

                                $cupoMaximo =
                                    max(
                                        $cupoMinimo,
                                        (int) data_get(
                                            $grupo,
                                            'cupo_maximo',
                                            25
                                        )
                                    );

                                $cantidad =
                                    $participantes
                                        ->count();

                                $prioridad =
                                    (string) data_get(
                                        $grupo,
                                        'prioridad_inicial',
                                        'Sin prioridad'
                                    );

                                $vencimiento =
                                    data_get(
                                        $grupo,
                                        'vencimiento_inicial'
                                    );

                                $fechaOrden =
                                    $vencimiento
                                        ? (
                                            strtotime(
                                                (string) $vencimiento
                                            )
                                            ?: PHP_INT_MAX
                                        )
                                        : PHP_INT_MAX;

                                return [
                                    'indice' =>
                                        (int) $indice,

                                    'grupo' =>
                                        $grupo,

                                    'cantidad' =>
                                        $cantidad,

                                    'cupo_minimo' =>
                                        $cupoMinimo,

                                    'cupo_maximo' =>
                                        $cupoMaximo,

                                    'peso_prioridad' =>
                                        $pesosPrioridad[
                                            $prioridad
                                        ]
                                        ?? 99,

                                    'ocupacion' =>
                                        $cupoMaximo > 0
                                            ? $cantidad / $cupoMaximo
                                            : 0,

                                    'fecha_orden' =>
                                        $fechaOrden,
                                ];
                            }
                        )
                        ->filter(
                            fn (array $grupo) =>
                                $grupo['cantidad']
                                >=
                                $grupo['cupo_minimo']
                        )
                        ->sort(
                            function (
                                array $a,
                                array $b
                            ) {
                                $comparacionPrioridad =
                                    $a['peso_prioridad']
                                    <=>
                                    $b['peso_prioridad'];

                                if (
                                    $comparacionPrioridad
                                    !== 0
                                ) {
                                    return
                                        $comparacionPrioridad;
                                }

                                $comparacionOcupacion =
                                    $b['ocupacion']
                                    <=>
                                    $a['ocupacion'];

                                if (
                                    $comparacionOcupacion
                                    !== 0
                                ) {
                                    return
                                        $comparacionOcupacion;
                                }

                                $comparacionFecha =
                                    $a['fecha_orden']
                                    <=>
                                    $b['fecha_orden'];

                                if (
                                    $comparacionFecha
                                    !== 0
                                ) {
                                    return
                                        $comparacionFecha;
                                }

                                return
                                    $a['indice']
                                    <=>
                                    $b['indice'];
                            }
                        )
                        ->values();

                $recomendacionPrincipal =
                    $gruposRecomendables
                        ->first();

                $indiceRecomendado =
                    $recomendacionPrincipal[
                        'indice'
                    ]
                    ?? null;

                $grupoRecomendado =
                    $recomendacionPrincipal[
                        'grupo'
                    ]
                    ?? null;
            @endphp


            <div class="simulation-box">

                <strong>
                    Modo simulación.
                </strong>

                Las propuestas siguientes todavía
                no son grupos reales.

                PISApp solamente está recomendando
                cómo organizar al personal disponible.

            </div>


            {{-- =================================================
                BORRADOR MODIFICADO
            ================================================== --}}

            @if ($borradorModificado)

                <div class="draft-box">

                    <div>

                        <strong>
                            Borrador modificado manualmente.
                        </strong>

                        <br>

                        Hay

                        <strong>
                            {{ $totalDisponiblesReasignacion }}
                        </strong>

                        persona(s) disponibles para reasignar.

                        Estos cambios todavía no afectan
                        la base de datos.

                    </div>


                    <form
                        method="POST"
                        action="{{
                            route(
                                'grupos.sugeridos.restaurar'
                            )
                        }}"
                        onsubmit="
                            return confirm(
                                '¿Restaurar la distribución automática original?'
                            );
                        "
                    >

                        @csrf

                        <button
                            type="submit"
                            class="action-button"
                        >
                            Restaurar distribución automática
                        </button>

                    </form>

                </div>

            @endif


            {{-- =================================================
                RESUMEN
            ================================================== --}}

            <div class="summary-grid">

                <div class="summary-card">

                    <div class="summary-number">
                        {{ $totalGruposSugeridos }}
                    </div>

                    <div class="summary-label">
                        Grupos sugeridos
                    </div>

                </div>


                <div class="summary-card">

                    <div class="summary-number">
                        {{ $personasEnGrupos }}
                    </div>

                    <div class="summary-label">
                        Personas actualmente dentro del borrador
                    </div>

                </div>


                <div class="summary-card warning">

                    <div class="summary-number">
                        {{ $requierenRevision }}
                    </div>

                    <div class="summary-label">
                        Requieren revisión por escolaridad
                    </div>

                </div>


                <div class="summary-card">

                    <div class="summary-number">
                        {{ $personasOcupadas }}
                    </div>

                    <div class="summary-label">
                        Ya ocupadas en otros grupos
                    </div>

                </div>

            </div>


            {{-- =================================================
                RECOMENDACIÓN PRINCIPAL
            ================================================== --}}

            @if (
                is_array($grupoRecomendado)
                &&
                $indiceRecomendado !== null
            )

                @php
                    $prioridadRecomendada =
                        data_get(
                            $grupoRecomendado,
                            'prioridad_inicial',
                            'Sin prioridad'
                        );

                    $vencimientoRecomendado =
                        data_get(
                            $grupoRecomendado,
                            'vencimiento_inicial'
                        );

                    $cantidadRecomendada =
                        collect(
                            data_get(
                                $grupoRecomendado,
                                'participantes',
                                []
                            )
                        )->count();

                    $cupoMinimoRecomendado =
                        max(
                            1,
                            (int) data_get(
                                $grupoRecomendado,
                                'cupo_minimo',
                                1
                            )
                        );

                    $cupoMaximoRecomendado =
                        max(
                            $cupoMinimoRecomendado,
                            (int) data_get(
                                $grupoRecomendado,
                                'cupo_maximo',
                                25
                            )
                        );
                @endphp


                <div class="recommended-card">

                    <div class="recommended-card-header">

                        <div>

                            <div class="recommended-eyebrow">
                                Siguiente acción recomendada
                            </div>

                            <h3>
                                {{
                                    data_get(
                                        $grupoRecomendado,
                                        'plan_nombre',
                                        'Grupo sugerido'
                                    )
                                }}
                            </h3>

                        </div>


                        <span class="recommended-badge">
                            ★ Recomendado para preparar ahora
                        </span>

                    </div>


                    <div class="recommended-body">

                        <div class="recommended-grid">

                            <div class="recommended-metric">

                                <span class="recommended-metric-label">
                                    Grupo
                                </span>

                                <span class="recommended-metric-value">
                                    #{{ $indiceRecomendado + 1 }}
                                </span>

                            </div>


                            <div class="recommended-metric">

                                <span class="recommended-metric-label">
                                    Perfil
                                </span>

                                <span class="recommended-metric-value">
                                    {{
                                        data_get(
                                            $grupoRecomendado,
                                            'perfil',
                                            'Sin perfil'
                                        )
                                    }}
                                </span>

                            </div>


                            <div class="recommended-metric">

                                <span class="recommended-metric-label">
                                    Modalidad
                                </span>

                                <span class="recommended-metric-value">
                                    {{
                                        data_get(
                                            $grupoRecomendado,
                                            'modalidad',
                                            'Sin modalidad'
                                        )
                                    }}
                                </span>

                            </div>


                            <div class="recommended-metric">

                                <span class="recommended-metric-label">
                                    Participantes
                                </span>

                                <span class="recommended-metric-value">
                                    {{ $cantidadRecomendada }}
                                    /
                                    {{ $cupoMaximoRecomendado }}
                                </span>

                            </div>


                            <div class="recommended-metric">

                                <span class="recommended-metric-label">
                                    Prioridad
                                </span>

                                <span class="recommended-metric-value">
                                    {{ $prioridadRecomendada }}
                                </span>

                            </div>

                        </div>


                        <div class="recommended-reason">

                            <strong>
                                ¿Por qué PISApp recomienda este grupo?
                            </strong>

                            Esta propuesta ya cumple su cupo mínimo
                            de {{ $cupoMinimoRecomendado }} participante(s).

                            PISApp prioriza primero la necesidad
                            de capacitación, después el aprovechamiento
                            del cupo y finalmente la fecha de vencimiento.

                            @if ($vencimientoRecomendado)

                                La referencia de vencimiento más urgente
                                dentro de la propuesta es

                                <strong>
                                    {{
                                        \Illuminate\Support\Carbon::parse(
                                            $vencimientoRecomendado
                                        )->format('d/m/Y')
                                    }}
                                </strong>.

                            @endif

                        </div>


                        <div class="recommended-actions">

                            <button
                                type="button"
                                class="
                                    action-button
                                    recommended-primary-button
                                "
                                data-prepare-group
                                data-index="{{ $indiceRecomendado }}"
                            >
                                Preparar este grupo
                            </button>


                            <a
                                href="#sugerencia-{{ $indiceRecomendado }}"
                                class="recommended-secondary-link"
                            >
                                Verlo en la lista
                            </a>

                        </div>

                    </div>

                </div>

            @endif


            {{-- =================================================
                TABLA DE SUGERENCIAS
            ================================================== --}}

            <div class="card groups-card">

                <div class="section-header">

                    <div>

                        <h3>
                            Grupos sugeridos automáticamente
                        </h3>

                        <p>
                            Orden de prioridad:
                            No cursado →
                            No acreditado →
                            Vencido →
                            Próximo a vencer →
                            Vigente.
                        </p>

                    </div>

                </div>


                @if ($gruposSugeridos->isNotEmpty())

                    <div class="table-responsive">

                        <table class="groups-table">

                            <thead>

                                <tr>
                                    <th>#</th>
                                    <th>Plan</th>
                                    <th>Perfil</th>
                                    <th>Modalidad</th>
                                    <th>Personas</th>
                                    <th>Prioridad</th>
                                    <th>Vencimiento</th>
                                    <th>Acciones</th>
                                </tr>

                            </thead>


                            <tbody>

                                @foreach (
                                    $gruposSugeridos
                                    as $indice => $sugerencia
                                )

                                    @php
                                        $prioridad =
                                            data_get(
                                                $sugerencia,
                                                'prioridad_inicial',
                                                'Sin prioridad'
                                            );

                                        $clasePrioridad =
                                            match ($prioridad) {
                                                'No cursado' =>
                                                    'badge-red',

                                                'No acreditado' =>
                                                    'badge-orange',

                                                'Vencido' =>
                                                    'badge-red',

                                                'Próximo a vencer' =>
                                                    'badge-yellow',

                                                'Vigente' =>
                                                    'badge-green',

                                                default =>
                                                    'badge-gray',
                                            };

                                        $vencimientoInicial =
                                            data_get(
                                                $sugerencia,
                                                'vencimiento_inicial'
                                            );

                                        $participantesSugeridos =
                                            collect(
                                                data_get(
                                                    $sugerencia,
                                                    'participantes',
                                                    []
                                                )
                                            );

                                        $cupoMinimo =
                                            max(
                                                1,
                                                (int) data_get(
                                                    $sugerencia,
                                                    'cupo_minimo',
                                                    1
                                                )
                                            );

                                        $cupoMaximo =
                                            max(
                                                $cupoMinimo,
                                                (int) data_get(
                                                    $sugerencia,
                                                    'cupo_maximo',
                                                    25
                                                )
                                            );

                                        $cantidadActual =
                                            $participantesSugeridos
                                                ->count();

                                        $debajoDelMinimo =
                                            $cantidadActual
                                            <
                                            $cupoMinimo;

                                        $detalleId =
                                            'participantes-sugerencia-'
                                            . $indice;
                                    @endphp


                                    <tr
                                        id="sugerencia-{{ $indice }}"
                                        class="
                                            group-row
                                            {{
                                                $indiceRecomendado === $indice
                                                    ? 'recommended-group-row'
                                                    : ''
                                            }}
                                        "
                                    >

                                        <td>

                                            {{ $indice + 1 }}

                                            @if (
                                                $indiceRecomendado
                                                ===
                                                $indice
                                            )

                                                <span class="recommended-row-label">
                                                    Recomendado
                                                </span>

                                            @endif

                                        </td>


                                        <td>

                                            <div class="group-code">

                                                {{
                                                    data_get(
                                                        $sugerencia,
                                                        'plan_codigo',
                                                        'Sin código'
                                                    )
                                                }}

                                            </div>

                                            <div class="secondary">

                                                {{
                                                    data_get(
                                                        $sugerencia,
                                                        'plan_nombre',
                                                        'Sin nombre'
                                                    )
                                                }}

                                            </div>

                                        </td>


                                        <td>

                                            {{
                                                data_get(
                                                    $sugerencia,
                                                    'perfil',
                                                    'Sin perfil'
                                                )
                                            }}

                                        </td>


                                        <td>

                                            <span class="badge badge-blue">

                                                {{
                                                    data_get(
                                                        $sugerencia,
                                                        'modalidad',
                                                        'Sin modalidad'
                                                    )
                                                }}

                                            </span>

                                        </td>


                                        <td class="capacity">

                                            <strong>
                                                {{ $cantidadActual }}
                                            </strong>

                                            /

                                            {{ $cupoMaximo }}

                                            @if ($debajoDelMinimo)

                                                <div class="minimum-warning">
                                                    Mínimo:
                                                    {{ $cupoMinimo }}
                                                </div>

                                            @endif

                                        </td>


                                        <td>

                                            <span
                                                class="badge {{ $clasePrioridad }}"
                                            >
                                                {{ $prioridad }}
                                            </span>

                                        </td>


                                        <td>

                                            @if ($vencimientoInicial)

                                                {{
                                                    \Illuminate\Support\Carbon::parse(
                                                        $vencimientoInicial
                                                    )->format('d/m/Y')
                                                }}

                                            @else

                                                —

                                            @endif

                                        </td>


                                        <td>

                                            <div class="row-actions">

                                                <button
                                                    type="button"
                                                    class="action-button"
                                                    data-toggle-participants
                                                    data-target="{{ $detalleId }}"
                                                    aria-expanded="false"
                                                >
                                                    Ver participantes
                                                </button>


                                                @if (!$debajoDelMinimo)

                                                    <button
                                                        type="button"
                                                        class="
                                                            action-button
                                                            action-button-primary
                                                        "
                                                        data-prepare-group
                                                        data-index="{{ $indice }}"
                                                    >
                                                        Preparar grupo
                                                    </button>

                                                @else

                                                    <span class="not-ready-label">
                                                        Falta cupo mínimo
                                                    </span>

                                                @endif

                                            </div>

                                        </td>

                                    </tr>


                                    {{-- =============================================
                                        DETALLE DEL GRUPO
                                    ============================================== --}}

                                    <tr
                                        id="{{ $detalleId }}"
                                        class="participants-detail-row"
                                        hidden
                                    >

                                        <td colspan="8">

                                            <div class="participants-detail">

                                                <div class="participants-detail-header">

                                                    <div>

                                                        <h4>
                                                            Participantes del grupo sugerido
                                                            #{{ $indice + 1 }}
                                                        </h4>

                                                        <p>

                                                            {{
                                                                data_get(
                                                                    $sugerencia,
                                                                    'plan_codigo',
                                                                    'Sin plan'
                                                                )
                                                            }}

                                                            ·

                                                            {{
                                                                data_get(
                                                                    $sugerencia,
                                                                    'modalidad',
                                                                    'Sin modalidad'
                                                                )
                                                            }}

                                                            · mínimo
                                                            {{ $cupoMinimo }}

                                                            · máximo
                                                            {{ $cupoMaximo }}

                                                        </p>

                                                    </div>


                                                    <span
                                                        class="
                                                            participants-count
                                                            {{
                                                                $debajoDelMinimo
                                                                    ? 'warning'
                                                                    : ''
                                                            }}
                                                        "
                                                    >
                                                        {{ $cantidadActual }}
                                                        participante(s)
                                                    </span>

                                                </div>


                                                {{-- PARTICIPANTES --}}

                                                @if (
                                                    $participantesSugeridos
                                                        ->isNotEmpty()
                                                )

                                                    <div class="participants-table-wrapper">

                                                        <table class="participants-table">

                                                            <thead>

                                                                <tr>
                                                                    <th>#</th>
                                                                    <th>Matrícula</th>
                                                                    <th>Nombre</th>
                                                                    <th>Perfil</th>
                                                                    <th>Prioridad</th>
                                                                    <th>Curso crítico</th>
                                                                    <th>Vencimiento</th>
                                                                    <th>Acción</th>
                                                                </tr>

                                                            </thead>


                                                            <tbody>

                                                                @foreach (
                                                                    $participantesSugeridos
                                                                    as $indiceParticipante
                                                                        => $participante
                                                                )

                                                                    @php
                                                                        $estadoParticipante =
                                                                            data_get(
                                                                                $participante,
                                                                                'estado_prioritario',
                                                                                'Sin prioridad'
                                                                            );

                                                                        $claseEstadoParticipante =
                                                                            match ($estadoParticipante) {
                                                                                'No cursado' =>
                                                                                    'badge-red',

                                                                                'No acreditado' =>
                                                                                    'badge-orange',

                                                                                'Vencido' =>
                                                                                    'badge-red',

                                                                                'Próximo a vencer' =>
                                                                                    'badge-yellow',

                                                                                'Vigente' =>
                                                                                    'badge-green',

                                                                                default =>
                                                                                    'badge-gray',
                                                                            };

                                                                        $fechaParticipante =
                                                                            data_get(
                                                                                $participante,
                                                                                'fecha_vencimiento'
                                                                            );

                                                                        $personaId =
                                                                            (int) data_get(
                                                                                $participante,
                                                                                'persona_id',
                                                                                0
                                                                            );
                                                                    @endphp


                                                                    <tr>

                                                                        <td>
                                                                            {{ $indiceParticipante + 1 }}
                                                                        </td>


                                                                        <td>

                                                                            {{
                                                                                data_get(
                                                                                    $participante,
                                                                                    'matricula_gn'
                                                                                )
                                                                                ?: '—'
                                                                            }}

                                                                        </td>


                                                                        <td>

                                                                            <div class="participant-name">

                                                                                {{
                                                                                    data_get(
                                                                                        $participante,
                                                                                        'nombre',
                                                                                        'Sin nombre'
                                                                                    )
                                                                                }}

                                                                            </div>

                                                                            <div class="participant-id">
                                                                                ID:
                                                                                {{ $personaId ?: '—' }}
                                                                            </div>

                                                                        </td>


                                                                        <td>

                                                                            {{
                                                                                data_get(
                                                                                    $participante,
                                                                                    'perfil_codigo',
                                                                                    'Sin perfil'
                                                                                )
                                                                            }}

                                                                        </td>


                                                                        <td>

                                                                            <span
                                                                                class="
                                                                                    badge
                                                                                    {{ $claseEstadoParticipante }}
                                                                                "
                                                                            >
                                                                                {{ $estadoParticipante }}
                                                                            </span>

                                                                        </td>


                                                                        <td>

                                                                            <div class="participant-course">

                                                                                {{
                                                                                    data_get(
                                                                                        $participante,
                                                                                        'curso_prioritario',
                                                                                        '—'
                                                                                    )
                                                                                }}

                                                                            </div>

                                                                            <div class="secondary">

                                                                                {{
                                                                                    data_get(
                                                                                        $participante,
                                                                                        'curso_prioritario_codigo'
                                                                                    )
                                                                                    ?: ''
                                                                                }}

                                                                            </div>

                                                                        </td>


                                                                        <td>

                                                                            @if (
                                                                                $fechaParticipante
                                                                            )

                                                                                {{
                                                                                    \Illuminate\Support\Carbon::parse(
                                                                                        $fechaParticipante
                                                                                    )->format('d/m/Y')
                                                                                }}

                                                                            @else

                                                                                —

                                                                            @endif

                                                                        </td>


                                                                        <td>

                                                                            @if ($personaId > 0)

                                                                                <form
                                                                                    method="POST"
                                                                                    action="{{
                                                                                        route(
                                                                                            'grupos.sugeridos.participantes.quitar',
                                                                                            [
                                                                                                'indice' =>
                                                                                                    $indice,

                                                                                                'persona' =>
                                                                                                    $personaId,
                                                                                            ]
                                                                                        )
                                                                                    }}"
                                                                                    onsubmit="
                                                                                        return confirm(
                                                                                            '¿Quitar a esta persona del borrador del grupo?'
                                                                                        );
                                                                                    "
                                                                                >

                                                                                    @csrf
                                                                                    @method('DELETE')

                                                                                    <button
                                                                                        type="submit"
                                                                                        class="participant-remove-button"
                                                                                    >
                                                                                        Quitar
                                                                                    </button>

                                                                                </form>

                                                                            @else

                                                                                —

                                                                            @endif

                                                                        </td>

                                                                    </tr>

                                                                @endforeach

                                                            </tbody>

                                                        </table>

                                                    </div>

                                                @else

                                                    <div class="empty-state">

                                                        <strong>
                                                            Sin participantes.
                                                        </strong>

                                                        Esta sugerencia no contiene
                                                        personas asignadas.

                                                    </div>

                                                @endif


                                                {{-- =================================
                                                    CREAR GRUPO REAL
                                                ================================== --}}

                                                @if ($debajoDelMinimo)

                                                    <div
                                                        id="crear-grupo-{{ $indice }}"
                                                        class="
                                                            suggested-create-box
                                                            warning
                                                        "
                                                    >

                                                        <h5>
                                                            Grupo todavía no disponible para creación
                                                        </h5>

                                                        <p class="suggested-create-description">

                                                            Esta propuesta tiene

                                                            <strong>
                                                                {{ $cantidadActual }}
                                                            </strong>

                                                            participante(s), pero necesita
                                                            al menos

                                                            <strong>
                                                                {{ $cupoMinimo }}
                                                            </strong>.

                                                            Reasigna participantes antes
                                                            de crear el grupo real.

                                                        </p>

                                                    </div>

                                                @else

                                                    <div
                                                        id="crear-grupo-{{ $indice }}"
                                                        class="suggested-create-box"
                                                    >

                                                        <h5>
                                                            Preparar y crear este grupo
                                                        </h5>

                                                        <p class="suggested-create-description">

                                                            PISApp volverá a validar
                                                            participantes, perfil,
                                                            escolaridad, cupo y capacitación
                                                            antes de guardar.

                                                            Ningún grupo se crea hasta que
                                                            confirmes este formulario.

                                                        </p>


                                                        <form
                                                            method="POST"
                                                            action="{{
                                                                route(
                                                                    'grupos.sugeridos.crear',
                                                                    [
                                                                        'indice' =>
                                                                            $indice,
                                                                    ]
                                                                )
                                                            }}"
                                                            onsubmit="
                                                                return confirm(
                                                                    '¿Crear este grupo y registrar sus participantes e inscripciones?'
                                                                );
                                                            "
                                                        >

                                                            @csrf


                                                            <div class="suggested-create-grid">

                                                                <div class="suggested-create-field">

                                                                    <label
                                                                        for="fecha_inicio_{{ $indice }}"
                                                                    >
                                                                        Fecha de inicio *
                                                                    </label>

                                                                    <input
                                                                        type="date"
                                                                        id="fecha_inicio_{{ $indice }}"
                                                                        name="fecha_inicio"
                                                                        value="{{
                                                                            old(
                                                                                'fecha_inicio'
                                                                            )
                                                                        }}"
                                                                        required
                                                                    >

                                                                </div>


                                                                <div class="suggested-create-field">

                                                                    <label
                                                                        for="modalidad_imparticion_{{ $indice }}"
                                                                    >
                                                                        Modalidad de impartición
                                                                    </label>

                                                                    <select
                                                                        id="modalidad_imparticion_{{ $indice }}"
                                                                        name="modalidad_imparticion_id"
                                                                    >

                                                                        <option value="">
                                                                            Por definir
                                                                        </option>


                                                                        @foreach (
                                                                            $modalidadesImparticion
                                                                            as $modalidadImparticion
                                                                        )

                                                                            <option
                                                                                value="{{
                                                                                    $modalidadImparticion
                                                                                        ->id
                                                                                }}"
                                                                                @selected(
                                                                                    (string) old(
                                                                                        'modalidad_imparticion_id'
                                                                                    )
                                                                                    ===
                                                                                    (string) $modalidadImparticion
                                                                                        ->id
                                                                                )
                                                                            >

                                                                                {{
                                                                                    $modalidadImparticion
                                                                                        ->nombre
                                                                                }}

                                                                            </option>

                                                                        @endforeach

                                                                    </select>

                                                                </div>


                                                                <div class="suggested-create-field">

                                                                    <label
                                                                        for="lugar_{{ $indice }}"
                                                                    >
                                                                        Lugar
                                                                    </label>

                                                                    <input
                                                                        type="text"
                                                                        id="lugar_{{ $indice }}"
                                                                        name="lugar"
                                                                        maxlength="180"
                                                                        value="{{
                                                                            old(
                                                                                'lugar'
                                                                            )
                                                                        }}"
                                                                        placeholder="Ej. Aula de capacitación"
                                                                    >

                                                                </div>


                                                                <div
                                                                    class="
                                                                        suggested-create-field
                                                                        full
                                                                    "
                                                                >

                                                                    <label
                                                                        for="observaciones_{{ $indice }}"
                                                                    >
                                                                        Observaciones
                                                                    </label>

                                                                    <textarea
                                                                        id="observaciones_{{ $indice }}"
                                                                        name="observaciones"
                                                                        maxlength="2000"
                                                                        placeholder="Observaciones opcionales..."
                                                                    >{{ old('observaciones') }}</textarea>

                                                                </div>


                                                                <div class="suggested-create-actions">

                                                                    <button
                                                                        type="submit"
                                                                        class="suggested-create-button"
                                                                    >
                                                                        Crear este grupo
                                                                    </button>

                                                                </div>

                                                            </div>

                                                        </form>

                                                    </div>

                                                @endif


                                                {{-- =================================
                                                    REASIGNAR PARTICIPANTES
                                                ================================== --}}

                                                <div
                                                    class="reassignment-box"
                                                    data-participant-search
                                                    data-search-url="{{
                                                        route(
                                                            'grupos.sugeridos.candidatos.buscar',
                                                            [
                                                                'indice' =>
                                                                    $indice,
                                                            ]
                                                        )
                                                    }}"
                                                >

                                                    <h5>
                                                        Buscar y reasignar participante
                                                    </h5>

                                                    <p class="secondary">

                                                        Busca por matrícula o nombre.

                                                        Solo se mostrarán personas
                                                        compatibles con el mismo
                                                        plan de formación.

                                                    </p>


                                                    @if (
                                                        $cantidadActual
                                                        >=
                                                        $cupoMaximo
                                                    )

                                                        <p class="secondary">

                                                            Este grupo ya alcanzó
                                                            su cupo máximo.

                                                            Quita un participante
                                                            antes de reasignar otro.

                                                        </p>

                                                    @else

                                                        <input
                                                            type="search"
                                                            class="
                                                                reassignment-select
                                                                participant-search-input
                                                            "
                                                            placeholder="Escribe matrícula o nombre..."
                                                            autocomplete="off"
                                                            aria-label="Buscar participante por matrícula o nombre"
                                                        >


                                                        <div
                                                            class="
                                                                participant-search-status
                                                                secondary
                                                            "
                                                            aria-live="polite"
                                                        >
                                                            Escribe al menos
                                                            2 caracteres para buscar.
                                                        </div>


                                                        <div
                                                            class="participant-search-results"
                                                        ></div>


                                                        <form
                                                            method="POST"
                                                            action="{{
                                                                route(
                                                                    'grupos.sugeridos.participantes.reasignar',
                                                                    [
                                                                        'indice' =>
                                                                            $indice,
                                                                    ]
                                                                )
                                                            }}"
                                                            class="participant-reassignment-form"
                                                            hidden
                                                            onsubmit="
                                                                return confirm(
                                                                    '¿Reasignar a esta persona al grupo sugerido seleccionado?'
                                                                );
                                                            "
                                                        >

                                                            @csrf


                                                            <input
                                                                type="hidden"
                                                                name="persona_id"
                                                                class="participant-selected-id"
                                                                required
                                                            >


                                                            <div class="selected-participant-box">

                                                                <strong>
                                                                    Participante seleccionado:
                                                                </strong>

                                                                <div
                                                                    class="participant-selected-text"
                                                                ></div>

                                                            </div>


                                                            <button
                                                                type="submit"
                                                                class="action-button"
                                                            >
                                                                Reasignar a este grupo
                                                            </button>

                                                        </form>

                                                    @endif

                                                </div>

                                            </div>

                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                @else

                    <div class="empty-state">

                        <strong>
                            No hay grupos sugeridos.
                        </strong>

                        Actualmente no existen suficientes
                        candidatos compatibles para generar
                        propuestas.

                    </div>

                @endif


                @if ($requierenRevision > 0)

                    <div class="review-message">

                        <strong>
                            {{ $requierenRevision }}
                            persona(s) requieren revisión manual.
                        </strong>

                        Su escolaridad registrada es inferior
                        a la mínima requerida por uno o más
                        cursos de su perfil.

                        Por esa razón no fueron incluidas
                        automáticamente.

                    </div>

                @endif


                @if ($personasPendientes > 0)

                    <div class="pending-message">

                        <strong>
                            {{ $personasPendientes }}
                            persona(s) quedaron pendientes.
                        </strong>

                        Todavía no alcanzan el cupo mínimo
                        necesario para formar un grupo.

                    </div>

                @endif

            </div>


            {{-- =================================================
                PENDIENTES POR CUPO
            ================================================== --}}

            @if ($pendientes->isNotEmpty())

                <div class="card groups-card">

                    <div class="section-header">

                        <div>

                            <h3>
                                Pendientes por cupo mínimo
                            </h3>

                            <p>
                                Personas que todavía no pueden
                                formar un nuevo grupo completo.
                            </p>

                        </div>

                    </div>


                    <div class="table-responsive">

                        <table class="groups-table">

                            <thead>

                                <tr>
                                    <th>Plan</th>
                                    <th>Perfil</th>
                                    <th>Modalidad</th>
                                    <th>Personas</th>
                                    <th>Cupo mínimo</th>
                                    <th>Faltan</th>
                                </tr>

                            </thead>


                            <tbody>

                                @foreach (
                                    $pendientes
                                    as $pendiente
                                )

                                    <tr>

                                        <td>

                                            <div class="group-code">

                                                {{
                                                    data_get(
                                                        $pendiente,
                                                        'plan_codigo',
                                                        'Sin código'
                                                    )
                                                }}

                                            </div>

                                            <div class="secondary">

                                                {{
                                                    data_get(
                                                        $pendiente,
                                                        'plan_nombre',
                                                        'Sin nombre'
                                                    )
                                                }}

                                            </div>

                                        </td>


                                        <td>

                                            {{
                                                data_get(
                                                    $pendiente,
                                                    'perfil',
                                                    'Sin perfil'
                                                )
                                            }}

                                        </td>


                                        <td>

                                            {{
                                                data_get(
                                                    $pendiente,
                                                    'modalidad',
                                                    'Sin modalidad'
                                                )
                                            }}

                                        </td>


                                        <td>

                                            {{
                                                data_get(
                                                    $pendiente,
                                                    'cantidad',
                                                    0
                                                )
                                            }}

                                        </td>


                                        <td>

                                            {{
                                                data_get(
                                                    $pendiente,
                                                    'cupo_minimo',
                                                    0
                                                )
                                            }}

                                        </td>


                                        <td>

                                            {{
                                                data_get(
                                                    $pendiente,
                                                    'faltan_para_minimo',
                                                    0
                                                )
                                            }}

                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                </div>

            @endif

        @endif

    @endif


    {{-- =========================================================
        GRUPOS REALES
    ========================================================== --}}

    <div class="card groups-card">

        <div class="section-header">

            <div>

                <h3>
                    Grupos registrados
                </h3>

                <p>
                    Estos grupos sí existen actualmente
                    en la base de datos.
                </p>

            </div>

        </div>


        @if ($grupos->count() > 0)

            <div class="table-responsive">

                <table class="groups-table">

                    <thead>

                        <tr>
                            <th>Grupo</th>
                            <th>Perfil</th>
                            <th>Modalidad</th>
                            <th>Plan</th>
                            <th>Inicio</th>
                            <th>Participantes</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>

                    </thead>


                    <tbody>

                        @foreach ($grupos as $grupo)

                            @php
                                $estado =
                                    mb_strtolower(
                                        str_replace(
                                            '_',
                                            ' ',
                                            $grupo->estado
                                            ?? ''
                                        )
                                    );

                                $claseEstado =
                                    match ($estado) {
                                        'programado' =>
                                            'badge-blue',

                                        'en curso' =>
                                            'badge-green',

                                        'finalizado' =>
                                            'badge-gray',

                                        default =>
                                            'badge-gray',
                                    };
                            @endphp


                            <tr class="group-row">

                                <td>

                                    <div class="group-code">

                                        {{
                                            $grupo->codigo
                                            ?? 'Sin código'
                                        }}

                                    </div>

                                    <div class="secondary">

                                        {{
                                            $grupo->lugar
                                            ?: 'Lugar pendiente'
                                        }}

                                    </div>

                                </td>


                                <td>

                                    {{
                                        $grupo
                                            ->perfilGrupo
                                            ?->nombre
                                        ?? 'Sin perfil'
                                    }}

                                </td>


                                <td>

                                    {{
                                        $grupo
                                            ->modalidadCapacitacion
                                            ?->nombre
                                        ?? 'Sin modalidad'
                                    }}

                                </td>


                                <td>

                                    {{
                                        $grupo
                                            ->planFormacion
                                            ?->nombre
                                        ?? 'Sin plan'
                                    }}

                                </td>


                                <td>

                                    {{
                                        $grupo
                                            ->fecha_inicio
                                            ?->format('d/m/Y')
                                        ?? '—'
                                    }}

                                </td>


                                <td class="capacity">

                                    {{
                                        $grupo
                                            ->participantes_activos_count
                                        ?? 0
                                    }}

                                    /

                                    {{
                                        $grupo
                                            ->cupo_maximo
                                        ?? 0
                                    }}

                                </td>


                                <td>

                                    <span
                                        class="badge {{ $claseEstado }}"
                                    >
                                        {{
                                            ucfirst(
                                                $estado
                                                ?: 'sin estado'
                                            )
                                        }}
                                    </span>

                                </td>


                                <td>

                                    <a
                                        href="{{
                                            route(
                                                'grupos.show',
                                                $grupo
                                            )
                                        }}"
                                        class="action-link"
                                    >
                                        Ver grupo
                                    </a>

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>


            {{-- PAGINACIÓN --}}

            @if ($grupos->hasPages())

                @php
                    $parametrosPaginacion =
                        request()->except([
                            'page',
                            'actualizar',
                            'abierto',
                        ]);
                @endphp


                <div class="pagination-wrapper">

                    <div class="pagination-simple">

                        @if ($grupos->onFirstPage())

                            <span class="pagination-disabled">
                                Anterior
                            </span>

                        @else

                            <a
                                href="{{
                                    route(
                                        'grupos.index',
                                        array_merge(
                                            $parametrosPaginacion,
                                            [
                                                'page' =>
                                                    $grupos
                                                        ->currentPage()
                                                    - 1,
                                            ]
                                        )
                                    )
                                }}"
                            >
                                Anterior
                            </a>

                        @endif


                        <span class="pagination-info">

                            Página
                            {{ $grupos->currentPage() }}
                            de
                            {{ $grupos->lastPage() }}

                        </span>


                        @if ($grupos->hasMorePages())

                            <a
                                href="{{
                                    route(
                                        'grupos.index',
                                        array_merge(
                                            $parametrosPaginacion,
                                            [
                                                'page' =>
                                                    $grupos
                                                        ->currentPage()
                                                    + 1,
                                            ]
                                        )
                                    )
                                }}"
                            >
                                Siguiente
                            </a>

                        @else

                            <span class="pagination-disabled">
                                Siguiente
                            </span>

                        @endif

                    </div>

                </div>

            @endif

        @else

            <div class="empty-state">

                <strong>
                    No hay grupos registrados todavía.
                </strong>

                Puedes crear un grupo manualmente
                o utilizar las sugerencias automáticas.

            </div>

        @endif

    </div>

</div>

@endsection


@push('scripts')

<script>
    document.addEventListener(
        'DOMContentLoaded',
        function () {

            /*
            |--------------------------------------------------------------------------
            | Abrir / cerrar participantes
            |--------------------------------------------------------------------------
            */

            const botonesParticipantes =
                document.querySelectorAll(
                    '[data-toggle-participants]'
                );

            botonesParticipantes.forEach(
                function (boton) {

                    boton.addEventListener(
                        'click',
                        function () {

                            const targetId =
                                boton.dataset.target;

                            const detalle =
                                document.getElementById(
                                    targetId
                                );

                            if (!detalle) {
                                return;
                            }

                            const estabaOculto =
                                detalle.hidden;

                            detalle.hidden =
                                !estabaOculto;

                            boton.classList.toggle(
                                'active',
                                estabaOculto
                            );

                            boton.setAttribute(
                                'aria-expanded',
                                estabaOculto
                                    ? 'true'
                                    : 'false'
                            );

                            boton.textContent =
                                estabaOculto
                                    ? 'Ocultar participantes'
                                    : 'Ver participantes';
                        }
                    );
                }
            );


            /*
            |--------------------------------------------------------------------------
            | Preparar grupo recomendado o cualquier grupo válido
            |--------------------------------------------------------------------------
            */

            const botonesPreparar =
                document.querySelectorAll(
                    '[data-prepare-group]'
                );

            botonesPreparar.forEach(
                function (botonPreparar) {

                    botonPreparar.addEventListener(
                        'click',
                        function () {

                            const indice =
                                botonPreparar.dataset.index;

                            const detalleId =
                                'participantes-sugerencia-'
                                + indice;

                            const detalle =
                                document.getElementById(
                                    detalleId
                                );

                            if (!detalle) {
                                return;
                            }

                            if (detalle.hidden) {

                                const botonParticipantes =
                                    document.querySelector(
                                        '[data-toggle-participants]'
                                        + '[data-target="'
                                        + detalleId
                                        + '"]'
                                    );

                                if (botonParticipantes) {

                                    botonParticipantes.click();

                                } else {

                                    detalle.hidden =
                                        false;
                                }
                            }

                            const bloqueCrear =
                                document.getElementById(
                                    'crear-grupo-'
                                    + indice
                                );

                            window.setTimeout(
                                function () {

                                    (
                                        bloqueCrear
                                        || detalle
                                    ).scrollIntoView({
                                        behavior: 'smooth',
                                        block: 'center',
                                    });

                                },
                                100
                            );
                        }
                    );
                }
            );


            /*
            |--------------------------------------------------------------------------
            | Reabrir grupo después de quitar o reasignar
            |--------------------------------------------------------------------------
            */

            const grupoAbierto =
                @json(
                    request('abierto')
                );

            if (
                grupoAbierto !== null
                &&
                grupoAbierto !== ''
            ) {

                const boton =
                    document.querySelector(
                        '[data-target="participantes-sugerencia-'
                        + grupoAbierto
                        + '"]'
                    );

                if (boton) {

                    boton.click();

                    const fila =
                        document.getElementById(
                            'sugerencia-'
                            + grupoAbierto
                        );

                    if (fila) {

                        fila.scrollIntoView({
                            behavior: 'smooth',
                            block: 'center',
                        });
                    }
                }
            }


            /*
            |--------------------------------------------------------------------------
            | Buscar participantes para reasignar
            |--------------------------------------------------------------------------
            */

            const buscadores =
                document.querySelectorAll(
                    '[data-participant-search]'
                );

            buscadores.forEach(
                function (contenedor) {

                    const input =
                        contenedor.querySelector(
                            '.participant-search-input'
                        );

                    if (!input) {
                        return;
                    }

                    const status =
                        contenedor.querySelector(
                            '.participant-search-status'
                        );

                    const resultados =
                        contenedor.querySelector(
                            '.participant-search-results'
                        );

                    const formulario =
                        contenedor.querySelector(
                            '.participant-reassignment-form'
                        );

                    const inputId =
                        contenedor.querySelector(
                            '.participant-selected-id'
                        );

                    const textoSeleccionado =
                        contenedor.querySelector(
                            '.participant-selected-text'
                        );

                    const searchUrl =
                        contenedor.dataset.searchUrl;

                    let timer =
                        null;

                    let controlador =
                        null;


                    const limpiarSeleccion =
                        function () {

                            if (inputId) {
                                inputId.value = '';
                            }

                            if (textoSeleccionado) {
                                textoSeleccionado.textContent = '';
                            }

                            if (formulario) {
                                formulario.hidden = true;
                            }
                        };


                    input.addEventListener(
                        'input',
                        function () {

                            clearTimeout(
                                timer
                            );

                            if (controlador) {

                                controlador.abort();

                                controlador =
                                    null;
                            }

                            limpiarSeleccion();

                            resultados.innerHTML =
                                '';

                            const termino =
                                input.value.trim();


                            if (termino.length < 2) {

                                status.textContent =
                                    'Escribe al menos 2 caracteres para buscar.';

                                return;
                            }


                            status.textContent =
                                'Buscando...';


                            timer =
                                setTimeout(
                                    async function () {

                                        controlador =
                                            new AbortController();


                                        try {

                                            const response =
                                                await fetch(
                                                    searchUrl
                                                    + '?q='
                                                    + encodeURIComponent(
                                                        termino
                                                    ),
                                                    {
                                                        headers: {
                                                            'Accept':
                                                                'application/json',

                                                            'X-Requested-With':
                                                                'XMLHttpRequest',
                                                        },

                                                        signal:
                                                            controlador.signal,
                                                    }
                                                );


                                            if (!response.ok) {

                                                let mensaje =
                                                    'No fue posible realizar la búsqueda.';


                                                try {

                                                    const errorJson =
                                                        await response.json();

                                                    if (
                                                        errorJson.message
                                                    ) {
                                                        mensaje =
                                                            errorJson.message;
                                                    }

                                                } catch (
                                                    errorLectura
                                                ) {
                                                    // Mantener mensaje genérico.
                                                }


                                                throw new Error(
                                                    mensaje
                                                );
                                            }


                                            const json =
                                                await response.json();

                                            const personas =
                                                Array.isArray(
                                                    json.data
                                                )
                                                    ? json.data
                                                    : [];


                                            resultados.innerHTML =
                                                '';


                                            if (
                                                personas.length
                                                === 0
                                            ) {

                                                status.textContent =
                                                    'No se encontraron personas compatibles.';

                                                return;
                                            }


                                            status.textContent =
                                                personas.length
                                                + ' resultado(s). '
                                                + 'Selecciona una persona.';


                                            personas.forEach(
                                                function (
                                                    persona
                                                ) {

                                                    const botonResultado =
                                                        document.createElement(
                                                            'button'
                                                        );

                                                    botonResultado.type =
                                                        'button';

                                                    botonResultado.className =
                                                        'participant-search-result';


                                                    const principal =
                                                        document.createElement(
                                                            'strong'
                                                        );

                                                    principal.textContent =
                                                        (
                                                            persona.matricula_gn
                                                            || 'Sin matrícula'
                                                        )
                                                        + ' · '
                                                        + (
                                                            persona.nombre
                                                            || 'Sin nombre'
                                                        );


                                                    const detalleResultado =
                                                        document.createElement(
                                                            'small'
                                                        );


                                                    let origen =
                                                        'Disponible para reasignar';


                                                    if (
                                                        persona.grupo_origen_numero
                                                        !== null
                                                        &&
                                                        persona.grupo_origen_numero
                                                        !== undefined
                                                    ) {

                                                        origen =
                                                            'Actualmente en grupo sugerido #'
                                                            + persona.grupo_origen_numero;
                                                    }


                                                    detalleResultado.textContent =
                                                        (
                                                            persona.perfil_codigo
                                                            || 'Sin perfil'
                                                        )
                                                        + ' · '
                                                        + (
                                                            persona.estado_prioritario
                                                            || 'Sin prioridad'
                                                        )
                                                        + ' · '
                                                        + origen;


                                                    botonResultado.appendChild(
                                                        principal
                                                    );

                                                    botonResultado.appendChild(
                                                        detalleResultado
                                                    );


                                                    botonResultado.addEventListener(
                                                        'click',
                                                        function () {

                                                            if (
                                                                !formulario
                                                                ||
                                                                !inputId
                                                                ||
                                                                !textoSeleccionado
                                                            ) {
                                                                return;
                                                            }


                                                            inputId.value =
                                                                persona.persona_id;


                                                            textoSeleccionado.textContent =
                                                                (
                                                                    persona.matricula_gn
                                                                    || 'Sin matrícula'
                                                                )
                                                                + ' · '
                                                                + (
                                                                    persona.nombre
                                                                    || 'Sin nombre'
                                                                )
                                                                + ' · '
                                                                + origen;


                                                            formulario.hidden =
                                                                false;
                                                        }
                                                    );


                                                    resultados.appendChild(
                                                        botonResultado
                                                    );
                                                }
                                            );

                                        } catch (error) {

                                            if (
                                                error.name
                                                === 'AbortError'
                                            ) {
                                                return;
                                            }

                                            resultados.innerHTML =
                                                '';

                                            status.textContent =
                                                error.message
                                                ||
                                                'No fue posible realizar la búsqueda.';

                                        } finally {

                                            controlador =
                                                null;
                                        }
                                    },
                                    300
                                );
                        }
                    );
                }
            );
        }
    );
</script>

@endpush