<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CertificacionInstructorController;
use App\Http\Controllers\ConstanciaController;
use App\Http\Controllers\CursoController;
use App\Http\Controllers\CursoProgramadoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GrupoController;
use App\Http\Controllers\GrupoSugeridoController;
use App\Http\Controllers\ImportacionHistoricaController;
use App\Http\Controllers\ImportacionListaGrupoController;
use App\Http\Controllers\InstructorController;
use App\Http\Controllers\ListaAsistenciaController;
use App\Http\Controllers\ParticipanteGrupoController;
use App\Http\Controllers\PersonaController;
use App\Http\Controllers\PlanFormacionController;
use App\Http\Controllers\PlanificacionAutomaticaController;
use App\Http\Controllers\PortalInstructorController;
use App\Http\Controllers\PortalInstructorResultadoController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\ResultadoCapacitacionController;
use App\Http\Controllers\VigenciaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Autenticación
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get(
        '/login',
        [AuthController::class, 'showLogin']
    )->name('login');

    Route::post(
        '/login',
        [AuthController::class, 'login']
    )->name('login.store');
});

Route::post(
    '/logout',
    [AuthController::class, 'logout']
)
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Administración
|--------------------------------------------------------------------------
|
| Todas las rutas de este grupo requieren autenticación
| y el middleware de rol administrador.
|
*/

Route::middleware(['auth', 'rol:administrador'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/', function () {
        return redirect()->route('dashboard');
    });

    Route::get(
        '/dashboard',
        [DashboardController::class, 'index']
    )->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | Personas
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/personas',
        [PersonaController::class, 'index']
    )->name('personas.index');

    Route::get(
        '/personas/crear',
        [PersonaController::class, 'create']
    )->name('personas.create');

    Route::post(
        '/personas',
        [PersonaController::class, 'store']
    )->name('personas.store');

    Route::get(
        '/personas/{persona}/editar',
        [PersonaController::class, 'edit']
    )->name('personas.edit');

    Route::put(
        '/personas/{persona}',
        [PersonaController::class, 'update']
    )->name('personas.update');

    Route::get(
        '/personas/{persona}',
        [PersonaController::class, 'show']
    )->name('personas.show');

    /*
    |--------------------------------------------------------------------------
    | Certificaciones de instructores
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/certificaciones-instructor/{certificacion}/constancia',
        [CertificacionInstructorController::class, 'constancia']
    )->name('instructores.certificaciones.constancia');

    /*
    |--------------------------------------------------------------------------
    | Instructores
    |--------------------------------------------------------------------------
    */

    Route::resource(
        'instructores',
        InstructorController::class
    )->parameters([
        'instructores' => 'instructor',
    ]);

    /*
    |--------------------------------------------------------------------------
    | Cursos
    |--------------------------------------------------------------------------
    */

    Route::patch(
        '/cursos/{curso}/estado',
        [CursoController::class, 'cambiarEstado']
    )->name('cursos.estado');

        require __DIR__ . '/cursos_operacion.php';

    Route::resource(
        'cursos',
        CursoController::class
    )
        ->parameters([
            'cursos' => 'curso',
        ])
        ->except([
            'destroy',
        ]);

    /*
    |--------------------------------------------------------------------------
    | Planes de formación
    |--------------------------------------------------------------------------
    */

    Route::patch(
        '/planes-formacion/{plan}/estado',
        [PlanFormacionController::class, 'cambiarEstado']
    )->name('planes-formacion.estado');

    Route::resource(
        'planes-formacion',
        PlanFormacionController::class
    )
        ->parameters([
            'planes-formacion' => 'plan',
        ])
        ->except([
            'destroy',
        ]);

    /*
    |--------------------------------------------------------------------------
    | Importación de lista de capacitación
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/admin/importar-lista-grupo',
        [ImportacionListaGrupoController::class, 'index']
    )->name('grupos.lista.index');

    Route::post(
        '/admin/importar-lista-grupo/previsualizar',
        [ImportacionListaGrupoController::class, 'previsualizar']
    )->name('grupos.lista.previsualizar');

    Route::post(
        '/admin/importar-lista-grupo/crear',
        [ImportacionListaGrupoController::class, 'crear']
    )->name('grupos.lista.crear');

    /*
    |--------------------------------------------------------------------------
    | Grupos
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/grupos',
        [GrupoController::class, 'index']
    )->name('grupos.index');

    Route::get(
        '/grupos/crear',
        [GrupoController::class, 'create']
    )->name('grupos.create');

    Route::post(
        '/grupos',
        [GrupoController::class, 'store']
    )->name('grupos.store');

    /*
    |--------------------------------------------------------------------------
    | Grupos sugeridos
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/grupos/sugeridos/{indice}/crear',
        [GrupoController::class, 'crearDesdeSugerencia']
    )
        ->whereNumber('indice')
        ->name('grupos.sugeridos.crear');

    Route::delete(
        '/grupos/sugeridos/{indice}/participantes/{persona}',
        [GrupoSugeridoController::class, 'quitar']
    )
        ->whereNumber('indice')
        ->whereNumber('persona')
        ->name('grupos.sugeridos.participantes.quitar');

    Route::post(
        '/grupos/sugeridos/{indice}/participantes',
        [GrupoSugeridoController::class, 'agregar']
    )
        ->whereNumber('indice')
        ->name('grupos.sugeridos.participantes.agregar');

    Route::get(
        '/grupos/sugeridos/{indice}/candidatos',
        [GrupoSugeridoController::class, 'buscarCandidatos']
    )
        ->whereNumber('indice')
        ->name('grupos.sugeridos.candidatos.buscar');

    Route::post(
        '/grupos/sugeridos/{indice}/reasignar',
        [GrupoSugeridoController::class, 'reasignar']
    )
        ->whereNumber('indice')
        ->name('grupos.sugeridos.participantes.reasignar');

    Route::post(
        '/grupos/sugeridos/restaurar',
        [GrupoSugeridoController::class, 'restaurar']
    )->name('grupos.sugeridos.restaurar');

    /*
    |--------------------------------------------------------------------------
    | Participantes de grupos reales
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/grupos/{grupo}/participantes',
        [ParticipanteGrupoController::class, 'store']
    )->name('grupos.participantes.store')->middleware(\App\Http\Middleware\VerificarAltasGrupo::class);

    Route::patch(
        '/grupos/{grupo}/participantes/{participante}/retirar',
        [ParticipanteGrupoController::class, 'retirar']
    )->name('grupos.participantes.retirar');

    /*
    |--------------------------------------------------------------------------
    | Calendario del grupo
    |--------------------------------------------------------------------------
    */

    Route::patch(
        '/grupos/{grupo}/calendario',
        [GrupoController::class, 'generarCalendario']
    )->name('grupos.calendario');

    /*
    |--------------------------------------------------------------------------
    | Pantalla de asignación de instructores
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/grupos/{grupo}/instructores',
        [GrupoController::class, 'instructores']
    )->name('grupos.instructores');

    /*
    |--------------------------------------------------------------------------
    | Guardar horario de curso programado
    |--------------------------------------------------------------------------
    */

    /* Horarios automaticos del grupo; solo administradores por el middleware existente. */
    Route::post(
        '/grupos/{grupo}/horarios/automaticos',
        [\App\Http\Controllers\HorariosAutomaticosGrupoController::class, 'generar']
    )->name('grupos.horarios.automaticos');

    Route::patch(
        '/grupos/{grupo}/cursos/{cursoProgramado}/horario',
        [CursoProgramadoController::class, 'guardarHorario']
    )->name('grupos.cursos.horario');

    /*
    |--------------------------------------------------------------------------
    | Asignación manual de instructor
    |--------------------------------------------------------------------------
    */

    Route::patch(
        '/grupos/{grupo}/cursos/{cursoProgramado}/instructor',
        [CursoProgramadoController::class, 'asignarInstructor']
    )->name('grupos.cursos.instructor');

    /*
    |--------------------------------------------------------------------------
    | Habilitación administrativa interna de instructor
    |--------------------------------------------------------------------------
    |
    | NUEVA RUTA.
    |
    | Se utiliza para confirmar una habilitación interna
    | desde la pantalla de asignación de instructores.
    |
    | El controlador verifica nuevamente:
    | - usuario administrador activo;
    | - pertenencia del curso al grupo;
    | - estado del curso y del grupo;
    | - elegibilidad previa del instructor;
    | - confirmación administrativa explícita.
    |
    */

    Route::post(
        '/grupos/{grupo}/cursos/{cursoProgramado}/habilitacion-interna',
        [
            CursoProgramadoController::class,
            'aprobarHabilitacionInstructor',
        ]
    )
        ->whereNumber('grupo')
        ->whereNumber('cursoProgramado')
        ->name('grupos.cursos.habilitacion-interna');

    /*
    |--------------------------------------------------------------------------
    | Asignación automática de instructor
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/grupos/{grupo}/cursos/{cursoProgramado}/instructor/automatico',
        [
            \App\Http\Controllers\AsignacionAutomaticaInstructorController::class,
            'asignar',
        ]
    )
        ->whereNumber('grupo')
        ->whereNumber('cursoProgramado')
        ->name('grupos.cursos.instructor.automatico');

    /*
    |--------------------------------------------------------------------------
    | Lista de asistencia - Anexo E
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/cursos-programados/{cursoProgramado}/lista-asistencia/preview',
        [ListaAsistenciaController::class, 'preview']
    )->name('listas-asistencia.preview');

    /*
    |--------------------------------------------------------------------------
    | Comunicado del curso
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/cursos-programados/{cursoProgramado}/comunicado/preview',
        [ListaAsistenciaController::class, 'comunicado']
    )->name('listas-asistencia.comunicado');

    /*
    |--------------------------------------------------------------------------
    | Lista vertical
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/cursos-programados/{cursoProgramado}/lista-vertical/preview',
        [ListaAsistenciaController::class, 'listaVertical']
    )->name('listas-asistencia.lista-vertical');

    /*
    |--------------------------------------------------------------------------
    | Confirmación de folio
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/cursos-programados/{cursoProgramado}/folio/confirmar',
        [ListaAsistenciaController::class, 'confirmar']
    )->name('listas-asistencia.confirmar');

    /*
    |--------------------------------------------------------------------------
    | PDF definitivo Anexo E
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/cursos-programados/{cursoProgramado}/lista-asistencia/pdf',
        [ListaAsistenciaController::class, 'pdf']
    )->name('listas-asistencia.pdf');

    /*
    |--------------------------------------------------------------------------
    | Resultados de capacitación
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/grupos/{grupo}/cursos/{cursoProgramado}/resultados',
        [ResultadoCapacitacionController::class, 'storeBulk']
    )->name('grupos.cursos.resultados.bulk');

    Route::post(
        '/grupos/{grupo}/cursos/{cursoProgramado}/inscripciones/{inscripcion}/resultado',
        [ResultadoCapacitacionController::class, 'store']
    )->name('grupos.cursos.resultados.store');

    /*
    |--------------------------------------------------------------------------
    | Constancias de capacitación
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/grupos/{grupo}/cursos/{cursoProgramado}/inscripciones/{inscripcion}/constancia',
        [ConstanciaController::class, 'show']
    )
        ->middleware('auth')
        ->whereNumber('grupo')
        ->whereNumber('cursoProgramado')
        ->whereNumber('inscripcion')
        ->name('constancias.show');

    /*
    |--------------------------------------------------------------------------
    | Borrador de planificación automática
    |--------------------------------------------------------------------------
    |
    | Ruta duplicada eliminada.
    | Se conserva una única definición.
    |
    */

    Route::get(
        '/grupos/{grupo}/planificacion-automatica',
        [PlanificacionAutomaticaController::class, 'show']
    )
        ->whereNumber('grupo')
        ->name('grupos.planificacion-automatica');

    /*
    |--------------------------------------------------------------------------
    | Documentación por grupo
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/grupos/{grupo}/documentacion',
        [
            \App\Http\Controllers\DocumentacionGrupoController::class,
            'index',
        ]
    )
        ->whereNumber('grupo')
        ->name('grupos.documentacion.index');

    Route::get(
        '/grupos/{grupo}/cursos/{cursoProgramado}/documentacion/anexo-a/word',
        [
            \App\Http\Controllers\DocumentacionGrupoController::class,
            'descargarAnexoA',
        ]
    )
        ->whereNumber('grupo')
        ->whereNumber('cursoProgramado')
        ->name('grupos.documentacion.anexo-a.word');

    Route::get(
        '/grupos/{grupo}/cursos/{cursoProgramado}/documentacion/oficio-inicio',
        [
            \App\Http\Controllers\DocumentacionGrupoController::class,
            'oficioInicio',
        ]
    )
        ->whereNumber('grupo')
        ->whereNumber('cursoProgramado')
        ->name('grupos.documentacion.oficio-inicio');

    Route::get(
        '/grupos/{grupo}/cursos/{cursoProgramado}/documentacion/anexo-a',
        [
            \App\Http\Controllers\DocumentacionGrupoController::class,
            'anexoA',
        ]
    )
        ->whereNumber('grupo')
        ->whereNumber('cursoProgramado')
        ->name('grupos.documentacion.anexo-a');

    /*
    |--------------------------------------------------------------------------
    | Detalle del grupo
    |--------------------------------------------------------------------------
    |
    | Ruta duplicada eliminada.
    | Se conserva una única definición.
    |
    */

    Route::get(
        '/grupos/{grupo}',
        [GrupoController::class, 'show']
    )->name('grupos.show');

    /*
    |--------------------------------------------------------------------------
    | Vigencias
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/vigencias',
        [VigenciaController::class, 'index']
    )->name('vigencias.index');

    /*
    |--------------------------------------------------------------------------
    | Reportes
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/reportes',
        [ReporteController::class, 'index']
    )->name('reportes.index');

    /*
    |--------------------------------------------------------------------------
    | Importación histórica
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/importaciones/historica',
        [ImportacionHistoricaController::class, 'index']
    )->name('importaciones.historica.index');

    Route::post(
        '/importaciones/historica/previsualizar',
        [ImportacionHistoricaController::class, 'previsualizar']
    )->name('importaciones.historica.previsualizar');

    Route::post(
        '/importaciones/historica/confirmar',
        [ImportacionHistoricaController::class, 'confirmar']
    )->name('importaciones.historica.confirmar');

});

/*
|--------------------------------------------------------------------------
| Portal del Instructor
|--------------------------------------------------------------------------
|
| Se conserva separado del grupo administrativo.
| El controlador verifica el acceso del instructor
| a sus cursos y calificaciones.
|
*/

Route::middleware('auth')
    ->prefix('portal-instructor')
    ->name('portal-instructor.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Mis cursos
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/',
            [
                PortalInstructorController::class,
                'index',
            ]
        )->name('index');

        /*
        |--------------------------------------------------------------------------
        | Detalle de curso asignado
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/cursos/{cursoProgramado}',
            [
                PortalInstructorController::class,
                'show',
            ]
        )
            ->whereNumber('cursoProgramado')
            ->name('show');

        /*
        |--------------------------------------------------------------------------
        | Guardar calificaciones
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/cursos/{cursoProgramado}/calificaciones',
            [
                PortalInstructorResultadoController::class,
                'storeBulk',
            ]
        )
            ->whereNumber('cursoProgramado')
            ->name('calificaciones.store');
    });

require_once __DIR__ . '/referencias_constancias.php';

// PISAPP_AUDITORIA_EXPORTACION_V1
require __DIR__ . '/reportes_auditoria.php';

// PISAPP_LISTAS_EXCEL_V1: Vista previa de listas y confirmacion mediante alta oficial.
\Illuminate\Support\Facades\Route::middleware(['auth', 'rol:administrador'])->group(function () {
    \Illuminate\Support\Facades\Route::get('/admin/grupos/excel', [\App\Http\Controllers\ImportadorListaGrupoExcelController::class, 'index'])
        ->name('grupos.excel.index');
    \Illuminate\Support\Facades\Route::post('/admin/grupos/excel/previsualizar', [\App\Http\Controllers\ImportadorListaGrupoExcelController::class, 'previsualizar'])
        ->name('grupos.excel.previsualizar');
    // PISAPP_EXCEL_AUTOMATICO_V3: analizar solo archivo, confirmar propuesta sin adivinar.
    \Illuminate\Support\Facades\Route::post('/admin/grupos/excel/analizar-automatico', [\App\Http\Controllers\ImportadorListaGrupoExcelController::class, 'analizarAutomatico'])
        ->name('grupos.excel.analizar-automatico');
    \Illuminate\Support\Facades\Route::post('/admin/grupos/excel/preparar-automatico', [\App\Http\Controllers\ImportadorListaGrupoExcelController::class, 'prepararAutomatico'])
        ->name('grupos.excel.preparar-automatico');
    \Illuminate\Support\Facades\Route::post('/admin/grupos/excel/previsualizar-nuevo', [\App\Http\Controllers\ImportadorListaGrupoExcelController::class, 'previsualizarNuevo'])
        ->name('grupos.excel.previsualizar-nuevo');
    \Illuminate\Support\Facades\Route::get('/admin/grupos/excel/revisar/{grupo}', [\App\Http\Controllers\ImportadorListaGrupoExcelController::class, 'revisarCreado'])
        ->whereNumber('grupo')->name('grupos.excel.revisar');
    // V5: lista institucional ya autorizada, inscripcion idempotente desde Excel privado.
    \Illuminate\Support\Facades\Route::post('/admin/grupos/excel/inscribir/{grupo}', [\App\Http\Controllers\ImportadorListaGrupoExcelController::class, 'inscribirListaGuardada'])
        ->whereNumber('grupo')->name('grupos.excel.inscribir-guardada');
});