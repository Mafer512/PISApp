
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="theme-color"
        content="#4b1830"
    >

    <title>
        @yield('title', 'PISApp - Portal del Instructor')
    </title>

    <style>
        /*
        |--------------------------------------------------------------------------
        | Estilos del Portal del Instructor
        |--------------------------------------------------------------------------
        |
        | El menú lateral y el encabezado utilizan la
        | estructura institucional de PISApp.
        |
        | Se conservan los estilos de los componentes
        | existentes para no afectar los cursos,
        | formularios ni las calificaciones.
        |
        */

        .portal-instructor-page {
            --primary: #4b1830;
            --primary-light: #682741;
            --background: #f4f6f9;
            --card: #ffffff;
            --text: #1f2937;
            --muted: #6b7280;
            --border: #e5e7eb;
            --success: #166534;
            --success-bg: #dcfce7;
            --warning: #92400e;
            --warning-bg: #fef3c7;
            --danger: #991b1b;
            --danger-bg: #fee2e2;
            --info: #1e40af;
            --info-bg: #dbeafe;

            width: 100%;
            min-width: 0;
            color: var(--text);
        }

        .portal-instructor-page,
        .portal-instructor-page * {
            box-sizing: border-box;
        }

        .portal-instructor-page .page-header {
            margin-bottom: 24px;
        }

        .portal-instructor-page .page-header h1 {
            margin: 0 0 6px;
            color: var(--primary);
            font-size: 25px;
            font-weight: 800;
        }

        .portal-instructor-page .page-header p {
            margin: 0;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.5;
        }

        .portal-instructor-page .card {
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--card);
            box-shadow:
                0 1px 2px rgba(15, 23, 42, 0.03);
        }

        .portal-instructor-page .alert-success {
            margin-bottom: 20px;
            padding: 13px 15px;
            border: 1px solid #bbf7d0;
            border-radius: 8px;
            background: var(--success-bg);
            color: var(--success);
            font-size: 13px;
        }

        .portal-instructor-page .alert-danger {
            margin-bottom: 20px;
            padding: 13px 15px;
            border: 1px solid #fecaca;
            border-radius: 8px;
            background: var(--danger-bg);
            color: var(--danger);
            font-size: 13px;
        }

        .portal-instructor-page .badge {
            display: inline-flex;
            align-items: center;
            padding: 5px 9px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
        }

        .portal-instructor-page .badge-success {
            background: var(--success-bg);
            color: var(--success);
        }

        .portal-instructor-page .badge-warning {
            background: var(--warning-bg);
            color: var(--warning);
        }

        .portal-instructor-page .badge-info {
            background: var(--info-bg);
            color: var(--info);
        }

        .portal-instructor-page .badge-gray {
            background: #f3f4f6;
            color: #4b5563;
        }

        .portal-instructor-page .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 9px 14px;
            border: 0;
            border-radius: 7px;
            background: var(--primary);
            color: #ffffff;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }

        .portal-instructor-page .button:hover {
            background: var(--primary-light);
            color: #ffffff;
        }

        .portal-instructor-page .button-secondary {
            border: 1px solid #d1d5db;
            background: #ffffff;
            color: #374151;
        }

        .portal-instructor-page .button-secondary:hover {
            background: #f9fafb;
            color: #374151;
        }

        .portal-instructor-page .empty-state {
            padding: 32px;
            color: var(--muted);
            font-size: 13px;
            text-align: center;
        }

        .portal-instructor-page .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        .portal-instructor-page input,
        .portal-instructor-page select,
        .portal-instructor-page textarea {
            max-width: 100%;
        }

        /*
        |--------------------------------------------------------------------------
        | Perfil de usuario
        |--------------------------------------------------------------------------
        */

        .pisapp-user-menu {
            position: relative;
            flex-shrink: 0;
        }

        .pisapp-user-menu summary {
            list-style: none;
        }

        .pisapp-user-menu summary::-webkit-details-marker {
            display: none;
        }

        .pisapp-user-avatar {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 42px;
            height: 42px;
            border: 2px solid rgba(75, 24, 48, 0.12);
            border-radius: 50%;
            background: #4b1830;
            color: #ffffff;
            font-size: 16px;
            font-weight: 800;
            cursor: pointer;
            user-select: none;
        }

        .pisapp-user-avatar:hover,
        .pisapp-user-menu[open] .pisapp-user-avatar {
            background: #682741;
        }

        .pisapp-user-avatar:focus-visible {
            outline: 3px solid #a86681;
            outline-offset: 3px;
        }

        .pisapp-user-dropdown {
            position: absolute;
            top: calc(100% + 12px);
            right: 0;
            z-index: 1000;
            width: 275px;
            max-width: calc(100vw - 24px);
            padding: 16px;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            background: #ffffff;
            color: #1f2937;
            box-shadow:
                0 12px 32px rgba(15, 23, 42, 0.16);
        }

        .pisapp-user-name {
            font-size: 14px;
            font-weight: 800;
            overflow-wrap: anywhere;
        }

        .pisapp-user-email {
            margin-top: 5px;
            color: #64748b;
            font-size: 12px;
            overflow-wrap: anywhere;
        }

        .pisapp-user-role {
            display: inline-block;
            margin-top: 12px;
            padding: 6px 10px;
            border-radius: 20px;
            background: #f4e8ed;
            color: #4b1830;
            font-size: 11px;
            font-weight: 800;
        }

        .pisapp-user-divider {
            height: 1px;
            margin: 16px 0;
            background: #e5e7eb;
        }

        .pisapp-user-logout {
            display: block;
            width: 100%;
            padding: 11px 12px;
            border: 0;
            border-radius: 8px;
            background: #f8fafc;
            color: #991b1b;
            font-size: 13px;
            font-weight: 700;
            text-align: left;
            cursor: pointer;
        }

        .pisapp-user-logout:hover {
            background: #fef2f2;
        }

        .pisapp-login-link {
            padding: 9px 13px;
            border-radius: 8px;
            background: #4b1830;
            color: #ffffff;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
        }

        .pisapp-login-link:hover {
            background: #682741;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        @media (max-width: 720px) {

            .portal-instructor-page .page-header h1 {
                font-size: 22px;
            }

            .topbar-right .system-status {
                display: none;
            }
        }

        @stack('styles')
    </style>

    <link
        rel="stylesheet"
        href="{{ asset('css/pisapp-ui.css') }}"
    >

</head>

<body>

<div class="app-shell">

    {{-- MENÚ LATERAL INSTITUCIONAL --}}

    @include('partials.sidebar')

    <div
        class="sidebar-backdrop"
        id="sidebarBackdrop"
        aria-hidden="true"
    ></div>

    <section class="main-area">

        {{-- ENCABEZADO INSTITUCIONAL --}}

        <header class="topbar">

            <div class="topbar-left">

                <button
                    type="button"
                    class="mobile-menu-button"
                    id="sidebarToggle"
                    aria-label="Abrir menú principal"
                    aria-controls="appSidebar"
                    aria-expanded="false"
                >
                    <svg
                        viewBox="0 0 24 24"
                        aria-hidden="true"
                    >
                        <path d="M4 7h16M4 12h16M4 17h16" />
                    </svg>
                </button>

                <div class="topbar-heading">

                    <div class="topbar-kicker">
                        Sistema integral de capacitación
                    </div>

                    <h1>
                        @yield(
                            'page-title',
                            'Portal del Instructor'
                        )
                    </h1>

                </div>

            </div>

            <div class="topbar-right">

                <div
                    class="system-status"
                    title="Plataforma operativa"
                >
                    <span class="system-status-dot"></span>
                    Operación interna
                </div>

                {{-- PERFIL DE USUARIO --}}

                @auth

                    @php
                        $usuarioActual = auth()->user();

                        $nombreUsuario = $usuarioActual->name
                            ?: 'Instructor PISApp';

                        $inicialUsuario = mb_strtoupper(
                            mb_substr(
                                trim($nombreUsuario),
                                0,
                                1
                            )
                        );

                        $rolUsuario = $usuarioActual->esInstructor()
                            ? 'Instructor'
                            : (
                                $usuarioActual->esAdministrador()
                                    ? 'Administrador'
                                    : 'Usuario'
                            );
                    @endphp

                    <details class="pisapp-user-menu">

                        <summary
                            class="pisapp-user-avatar"
                            aria-label="Abrir menú de usuario: {{ $nombreUsuario }}"
                            title="{{ $nombreUsuario }}"
                        >
                            {{ $inicialUsuario }}
                        </summary>

                        <div class="pisapp-user-dropdown">

                            <div class="pisapp-user-name">
                                {{ $nombreUsuario }}
                            </div>

                            <div class="pisapp-user-email">
                                {{ $usuarioActual->email }}
                            </div>

                            <div class="pisapp-user-role">
                                {{ $rolUsuario }}
                            </div>

                            <div class="pisapp-user-divider"></div>

                            <form
                                method="POST"
                                action="{{ route('logout') }}"
                            >
                                @csrf

                                <button
                                    type="submit"
                                    class="pisapp-user-logout"
                                >
                                    Cerrar sesión
                                </button>

                            </form>

                        </div>

                    </details>

                @else

                    <a
                        href="{{ route('login') }}"
                        class="pisapp-login-link"
                    >
                        Iniciar sesión
                    </a>

                @endauth

            </div>

        </header>

        {{-- CONTENIDO DEL PORTAL DEL INSTRUCTOR --}}

        <main class="page-content">

            <div class="content-shell">

                <div class="portal-instructor-page">

                    @if (session('success'))

                        <div
                            class="alert-success"
                            role="status"
                        >
                            {{ session('success') }}
                        </div>

                    @endif

                    @if ($errors->any())

                        <div
                            class="alert-danger"
                            role="alert"
                        >

                            @foreach ($errors->all() as $error)

                                <div>
                                    {{ $error }}
                                </div>

                            @endforeach

                        </div>

                    @endif

                    {{-- SE CONSERVA LA SECCIÓN ORIGINAL --}}

                    @yield('content')

                </div>

            </div>

        </main>

    </section>

</div>

{{-- JAVASCRIPT INSTITUCIONAL --}}

<script src="{{ asset('js/pisapp-ui.js') }}"></script>

{{-- SCRIPTS ORIGINALES DEL PORTAL --}}

@stack('scripts')

</body>

</html>
