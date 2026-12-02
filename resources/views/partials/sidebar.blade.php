
@php
    $usuarioMenu = auth()->user();

    $esInstructorMenu = $usuarioMenu
        && $usuarioMenu->esInstructor();

    $esAdministradorMenu = $usuarioMenu
        && $usuarioMenu->esAdministrador();
@endphp

<aside
    class="sidebar"
    id="appSidebar"
    aria-label="Navegación principal"
>

    <a
        href="{{ $esInstructorMenu ? route('portal-instructor.index') : route('dashboard') }}"
        class="sidebar-brand"
        aria-label="Ir al inicio de PISApp"
    >

        <span class="brand-mark" aria-hidden="true">
            <span class="brand-mark-line"></span>
            <span class="brand-mark-text">PIS</span>
        </span>

        <span class="brand-copy">
            <strong>PISApp</strong>
            <small>Plataforma Integral de Seguridad</small>
        </span>

    </a>

    <div class="sidebar-context">
        <span class="sidebar-context-label">
            {{ $esInstructorMenu ? 'INSTRUCTOR' : 'AIFA' }}
        </span>

        <span>
            {{ $esInstructorMenu
                ? 'Portal de capacitación'
                : 'Capacitación y seguridad aeroportuaria' }}
        </span>
    </div>

    <nav class="menu">

        @if ($esInstructorMenu)

            {{-- NAVEGACIÓN DEL INSTRUCTOR --}}

            <div class="nav-section">

                <div class="nav-section-label">
                    Mi capacitación
                </div>

                <a
                    href="{{ route('portal-instructor.index') }}"
                    class="nav-link {{ request()->routeIs('portal-instructor.*') ? 'active' : '' }}"
                >
                    <span class="nav-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5v-16Zm0 0v16M8 7h8M8 11h6" />
                        </svg>
                    </span>
                    <span>Mis cursos</span>
                </a>

            </div>

        @elseif ($esAdministradorMenu)

            {{-- NAVEGACIÓN ADMINISTRATIVA ORIGINAL --}}

            <div class="nav-section">

                <div class="nav-section-label">
                    Inicio
                </div>

                <a
                    href="{{ route('dashboard') }}"
                    class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"
                >
                    <span class="nav-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M4 13h6V4H4v9Zm0 7h6v-4H4v4Zm10 0h6v-9h-6v9Zm0-16v4h6V4h-6Z" />
                        </svg>
                    </span>
                    <span>Resumen</span>
                </a>

            </div>

            <div class="nav-section">

                <div class="nav-section-label">
                    Operación
                </div>

                <a
                    href="{{ route('importaciones.historica.index') }}"
                    class="nav-link {{ request()->routeIs('importaciones.*') ? 'active' : '' }}"
                >
                    <span class="nav-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M12 3v12m0 0 4-4m-4 4-4-4M5 17v3h14v-3" />
                        </svg>
                    </span>
                    <span>Importar concentrado</span>
                </a>

                <a
                    href="{{ route('grupos.index') }}"
                    class="nav-link {{ request()->routeIs('grupos.*') ? 'active' : '' }}"
                >
                    <span class="nav-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M8 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm8-1a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5ZM3 20v-2a4 4 0 0 1 4-4h2a4 4 0 0 1 4 4v2m1-7h1a4 4 0 0 1 4 4v3" />
                        </svg>
                    </span>
                    <span>Grupos</span>
                </a>
<a href="{{ route('grupos.excel.index') }}" class="pisapp-excel-menu-link" style="display:block;padding:10px 15px 10px 54px;color:#f5e7ec;text-decoration:none;font-size:13px;">Crear grupo desde Excel</a><!-- PISAPP_LISTAS_EXCEL_V1_MENU -->


                <a
                    href="{{ route('vigencias.index') }}"
                    class="nav-link {{ request()->routeIs('vigencias.*') ? 'active' : '' }}"
                >
                    <span class="nav-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M7 3v3m10-3v3M4 9h16M5 5h14a1 1 0 0 1 1 1v14H4V6a1 1 0 0 1 1-1Zm4 9 2 2 4-4" />
                        </svg>
                    </span>
                    <span>Vigencias</span>
                </a>

            </div>

            <div class="nav-section">

                <div class="nav-section-label">
                    Gestión
                </div>

                <a
                    href="{{ route('personas.index') }}"
                    class="nav-link {{ request()->routeIs('personas.*') ? 'active' : '' }}"
                >
                    <span class="nav-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 8a7 7 0 0 1 14 0" />
                        </svg>
                    </span>
                    <span>Personal</span>
                </a>

                <a
                    href="{{ route('cursos.index') }}"
                    class="nav-link {{ request()->routeIs('cursos.*') ? 'active' : '' }}"
                >
                    <span class="nav-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5v-16Zm0 0v16M8 7h8M8 11h6" />
                        </svg>
                    </span>
                    <span>Cursos</span>
                </a>
{{-- PISAPP_MENU_CURSOS_DOS_OPCIONES_V2 --}}
<div class="pisapp-submenu-cursos" aria-label="Opciones de cursos"
     style="margin:3px 8px 11px 26px; padding-left:11px; border-left:2px solid rgba(255,255,255,.23);">
    <a href="{{ route('cursos.index') }}"
       @if(request()->routeIs('cursos.index', 'cursos.create', 'cursos.show', 'cursos.edit')) aria-current="page" @endif
       style="display:block; padding:9px 10px; color:#f6e7ee; text-decoration:none; font-size:13px; line-height:1.35; border-radius:7px;">
        Catálogo de cursos
    </a>
    @if(auth()->check() && auth()->user()->esAdministrador())
        <a href="{{ route('cursos.operacion.index') }}"
           @if(request()->routeIs('cursos.operacion.*')) aria-current="page" @endif
           style="display:block; padding:9px 10px; color:#f6e7ee; text-decoration:none; font-size:13px; line-height:1.35; border-radius:7px;">
            Cursos programados y resultados
        </a>
    @endif
</div>
{{-- /PISAPP_MENU_CURSOS_DOS_OPCIONES_V2 --}}


                <a
                    href="{{ route('planes-formacion.index') }}"
                    class="nav-link {{ request()->routeIs('planes-formacion.*') ? 'active' : '' }}"
                >
                    <span class="nav-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M4 6h16M4 12h10M4 18h7m6-3v6m-3-3h6" />
                        </svg>
                    </span>
                    <span>Planes de formación</span>
                </a>

                <a
                    href="{{ route('instructores.index') }}"
                    class="nav-link {{ request()->routeIs('instructores.*') ? 'active' : '' }}"
                >
                    <span class="nav-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M3 7 12 3l9 4-9 4-9-4Zm3 3v5c0 2 3 4 6 4s6-2 6-4v-5M21 8v6" />
                        </svg>
                    </span>
                    <span>Instructores</span>
                </a>

            </div>

            <div class="nav-section">

                <div class="nav-section-label">
                    Consulta
                </div>

                <a
                    href="{{ route('reportes.index') }}"
                    class="nav-link {{ request()->routeIs('reportes.*') ? 'active' : '' }}"
                >
                    <span class="nav-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M5 20V10m7 10V4m7 16v-7M3 20h18" />
                        </svg>
                    </span>
                    <span>Reportes</span>
                </a>

            </div>

        @else

            {{-- USUARIO SIN ROL ADMINISTRATIVO --}}

            <div class="nav-section">
                <div class="nav-section-label">
                    Cuenta
                </div>

                <a
                    href="{{ route('login') }}"
                    class="nav-link"
                >
                    Iniciar sesión
                </a>
            </div>

        @endif

    </nav>

    <div class="sidebar-footer">
        <span class="sidebar-footer-dot"></span>
        <span>Sistema interno PISApp</span>
    </div>

</aside>
