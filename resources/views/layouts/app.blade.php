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

    <title>@yield('title', 'PISApp')</title>

    <style>
        @stack('styles')

        /* Perfil de usuario PISApp */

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
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.16);
            color: #1f2937;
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

        @media (max-width: 640px) {
            .topbar-right .system-status {
                display: none;
            }
        }
    </style>

    <link
        rel="stylesheet"
        href="{{ asset('css/pisapp-ui.css') }}"
    >
</head>

<body>

<div class="app-shell">

    @include('partials.sidebar')

    <div
        class="sidebar-backdrop"
        id="sidebarBackdrop"
        aria-hidden="true"
    ></div>

    <section class="main-area">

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
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M4 7h16M4 12h16M4 17h16" />
                    </svg>
                </button>

                <div class="topbar-heading">

                    <div class="topbar-kicker">
                        Sistema integral de capacitación
                    </div>

                    <h1>
                        @yield('page-title', 'PISApp')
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

                @auth

                    @php
                        $usuarioActual = auth()->user();

                        $nombreUsuario = $usuarioActual->name
                            ?: 'Usuario PISApp';

                        $inicialUsuario = mb_strtoupper(
                            mb_substr(
                                trim($nombreUsuario),
                                0,
                                1
                            )
                        );

                        $rolUsuario = $usuarioActual->esAdministrador()
                            ? 'Administrador'
                            : (
                                $usuarioActual->esInstructor()
                                    ? 'Instructor'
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

        <main class="page-content">

            <div class="content-shell">

                @if (session('success'))

                    <div
                        class="flash-message flash-success"
                        role="status"
                    >

                        <div
                            class="flash-icon"
                            aria-hidden="true"
                        >
                            <svg viewBox="0 0 24 24">
                                <path d="m5 12 4 4L19 6" />
                            </svg>
                        </div>

                        <div>
                            {{ session('success') }}
                        </div>

                    </div>

                @endif

                @yield('content')

            </div>

        </main>

    </section>

</div>

<script src="{{ asset('js/pisapp-ui.js') }}"></script>

@stack('scripts')

</body>

</html>
