<?php

/*
|--------------------------------------------------------------------------
| Pruebas de humo del flujo principal de PISApp
|--------------------------------------------------------------------------
|
| Verifican, sobre una base de datos limpia con los catálogos iniciales,
| que las pantallas principales cargan y que el flujo administrativo
| básico funciona de punta a punta:
|
|   login → persona → instructor → grupo → participantes → horarios
|   → instructor asignado → resultados → documentos del grupo.
|
| Ejecutar con:  php artisan test
|
*/

use App\Models\CursoProgramado;
use App\Models\Grupo;
use App\Models\Inscripcion;
use App\Models\Instructor;
use App\Models\Persona;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);

    Artisan::call('pisapp:grupos:configurar-consecutivo', [
        'recurrente' => 1,
        'inicial' => 1,
    ]);

    $this->admin = User::create([
        'name' => 'Administrador de pruebas',
        'email' => 'admin@pruebas.local',
        'password' => 'secreto-de-prueba',
        'rol' => 'administrador',
        'activo' => true,
    ]);
});

/**
 * Lunes hábil al menos 14 días después de hoy (cumple los 10 días mínimos).
 */
function fechaInicioValida(): string
{
    return CarbonImmutable::now('America/Mexico_City')
        ->addDays(14)
        ->next(CarbonImmutable::MONDAY)
        ->toDateString();
}

function datosPersona(int $n, array $extra = []): array
{
    return array_merge([
        'tipo_personal_id' => 1,
        'clasificacion_personal_id' => 1,
        'escolaridad_id' => 3,
        'organizacion_id' => 1,
        'perfil_id' => 1,
        'nombres' => 'Persona' . chr(64 + $n),
        'apellido_paterno' => 'Prueba',
        'apellido_materno' => 'Sistema',
        'curp' => sprintf('PUSP9001%02dHDFRRN%02d', $n, $n),
        'numero_empleado' => 'EMP-' . str_pad((string) $n, 4, '0', STR_PAD_LEFT),
        'puesto' => 'Guardia',
        'continuar_duplicado' => 1,
    ], $extra);
}

test('la pantalla de inicio de sesión carga y el administrador puede entrar', function () {
    $this->get('/login')->assertOk()->assertSee('PISApp', false);

    $this->post('/login', [
        'email' => 'admin@pruebas.local',
        'password' => 'secreto-de-prueba',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($this->admin);
});

test('credenciales incorrectas son rechazadas', function () {
    $this->from('/login')->post('/login', [
        'email' => 'admin@pruebas.local',
        'password' => 'incorrecta',
    ])->assertRedirect('/login')->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('las rutas protegidas exigen sesión', function () {
    $this->get('/dashboard')->assertRedirect('/login');
    $this->get('/grupos')->assertRedirect('/login');
});

test('las pantallas administrativas cargan sin errores', function (string $uri) {
    $this->actingAs($this->admin)->get($uri)->assertOk();
})->with([
    '/dashboard',
    '/personas',
    '/personas/crear',
    '/instructores',
    '/instructores/create',
    '/cursos',
    '/cursos/create',
    '/cursos/operacion',
    '/planes-formacion',
    '/planes-formacion/create',
    '/grupos',
    '/grupos/crear',
    '/admin/grupos/excel',
    '/admin/importar-lista-grupo',
    '/vigencias',
    '/reportes',
    '/importaciones/historica',
    '/cursos/1',
    '/planes-formacion/1',
    '/planes-formacion/1/edit',
    '/cursos/1/edit',
]);

test('flujo completo: persona, instructor, grupo, participantes y documentos', function () {
    $this->actingAs($this->admin);

    /* ---------- Personas ---------- */
    for ($n = 1; $n <= 3; $n++) {
        $this->post('/personas', datosPersona($n))
            ->assertSessionHasNoErrors()
            ->assertRedirect();
    }
    expect(Persona::count())->toBe(3);

    $persona = Persona::first();
    $this->get("/personas/{$persona->id}")->assertOk()->assertSee('PersonaA');
    $this->get("/personas/{$persona->id}/editar")->assertOk();
    $this->get('/personas?buscar=personaa')->assertOk()->assertSee('PersonaA');

    /* ---------- Instructor externo autorizado para todos los cursos del plan ---------- */
    $autorizaciones = collect(range(1, 9))->map(fn ($curso) => [
        'curso_id' => $curso,
        'fecha_autorizacion' => now()->subYear()->toDateString(),
        'fecha_vencimiento' => now()->addYears(2)->toDateString(),
        'activo' => 1,
    ])->all();

    $this->post('/instructores', [
        'nombre_externo' => 'Instructor Externo de Prueba',
        'activo' => 1,
        'autorizaciones' => $autorizaciones,
    ])->assertSessionHasNoErrors()->assertRedirect();

    $instructor = Instructor::firstOrFail();
    $this->get("/instructores/{$instructor->id}")->assertOk();
    $this->get("/instructores/{$instructor->id}/edit")->assertOk();

    /* ---------- Grupo: Guardia de Seguridad, inicial ---------- */
    $this->post('/grupos', [
        'perfil_grupo_id' => 1,
        'modalidad_capacitacion_id' => 1,
        'plan_formacion_id' => 1,
        'modalidad_imparticion_id' => 1,
        'fecha_inicio' => fechaInicioValida(),
        'lugar' => 'Aula de pruebas',
    ])->assertSessionHasNoErrors()->assertRedirect();

    $grupo = Grupo::firstOrFail();
    expect($grupo->codigo)->toStartWith('AIFA/1/INI/')
        ->and($grupo->cursosProgramados()->count())->toBeGreaterThan(0);

    $this->get("/grupos/{$grupo->id}")->assertOk()->assertSee($grupo->codigo);
    // Ruta heredada: redirige a la sección de instructores del detalle del grupo.
    $this->get("/grupos/{$grupo->id}/instructores")
        ->assertRedirect(route('grupos.show', $grupo) . '#gestion-instructores');
    $this->get("/grupos/{$grupo->id}/planificacion-automatica")->assertOk();
    $this->get("/grupos/{$grupo->id}/documentacion")->assertOk();

    /* ---------- Participantes ---------- */
    $this->post("/grupos/{$grupo->id}/participantes", [
        'personas' => Persona::pluck('id')->all(),
    ])->assertSessionHasNoErrors()->assertRedirect();

    expect($grupo->participantes()->where('estado', 'activo')->count())->toBe(3)
        ->and(Inscripcion::count())->toBeGreaterThan(0);

    $this->get("/grupos/{$grupo->id}")->assertOk()->assertSee('PersonaA');

    /* ---------- Horarios capturados manualmente ---------- */
    // El generador automático usa una jornada fija 08:00–16:00; con las
    // duraciones oficiales configuradas algunos cursos no caben en sus días
    // hábiles, así que aquí se usa la captura manual, que reparte la duración
    // oficial exacta entre los días hábiles de cada curso.
    $ocupadoHasta = [];
    foreach ($grupo->cursosProgramados()->orderBy('orden')->get() as $cp) {
        $minutos = (int) config(
            "duraciones_capacitacion.modalidades.{$grupo->modalidad_capacitacion_id}.{$cp->curso_id}"
        );
        $fechas = collect(\Carbon\CarbonPeriod::create($cp->fecha_inicio, $cp->fecha_fin))
            ->filter(fn ($d) => $d->isWeekday())
            ->map(fn ($d) => $d->toDateString())
            ->values();

        $porDia = intdiv(intdiv($minutos, 5), $fechas->count()) * 5;
        $sobrante = $minutos - $porDia * $fechas->count();

        $sesiones = $fechas->map(function ($fecha, $i) use (&$ocupadoHasta, $porDia, $sobrante) {
            $inicio = $ocupadoHasta[$fecha] ?? 8 * 60;
            $fin = $inicio + $porDia + ($i === 0 ? $sobrante : 0);
            $ocupadoHasta[$fecha] = $fin;

            return [
                'fecha' => $fecha,
                'hora_inicio' => sprintf('%02d:%02d', intdiv($inicio, 60), $inicio % 60),
                'hora_fin' => sprintf('%02d:%02d', intdiv($fin, 60), $fin % 60),
            ];
        })->all();

        $this->patch("/grupos/{$grupo->id}/cursos/{$cp->id}/horario", ['sesiones' => $sesiones])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
    }

    expect(\App\Models\SesionCurso::count())->toBeGreaterThan(0);

    // Sin cursos pendientes, el generador automático debe responder con un aviso, no con error.
    $this->post("/grupos/{$grupo->id}/horarios/automaticos")->assertRedirect();

    /* ---------- Sin clasificación AVSEC no se permite asignar instructor ---------- */
    $primerCurso = $grupo->cursosProgramados()->orderBy('orden')->firstOrFail();
    $this->patch(
        "/grupos/{$grupo->id}/cursos/{$primerCurso->id}/instructor",
        ['instructor_id' => $instructor->id]
    )->assertSessionHasErrors('instructor_id');

    /*
     * Datos AVSEC SIMULADOS solo para esta prueba (la entrega exige que
     * provengan del catálogo institucional): nivel, clasificación de los
     * cursos y certificación vigente del instructor.
     */
    $nivelId = \Illuminate\Support\Facades\DB::table('niveles_avsec')->insertGetId([
        'codigo' => 'NIVEL_PRUEBA', 'nombre' => 'Nivel de prueba', 'activo' => true,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    foreach (range(1, 9) as $cursoId) {
        \Illuminate\Support\Facades\DB::table('curso_nivel_avsec')->insert([
            'curso_id' => $cursoId, 'nivel_avsec_id' => $nivelId, 'activo' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
    \App\Models\CertificacionInstructor::create([
        'instructor_id' => $instructor->id,
        'numero_certificacion' => 'CERT-PRUEBA-1',
        'nivel_avsec' => 'NIVEL_PRUEBA',
        'fecha_emision' => now()->subYear()->toDateString(),
        'fecha_vencimiento' => now()->addYears(2)->toDateString(),
        'activo' => true,
    ])->forceFill(['fecha_inicio_vigencia' => now()->subYear()->toDateString()])->save();

    /* ---------- Habilitación interna + asignación de instructor ---------- */
    foreach ($grupo->cursosProgramados()->get() as $cursoProgramado) {
        $this->post(
            "/grupos/{$grupo->id}/cursos/{$cursoProgramado->id}/habilitacion-interna",
            ['instructor_id' => $instructor->id, 'confirmacion' => 1]
        )->assertSessionHasNoErrors()->assertRedirect();

        if ($cursoProgramado->fresh()->instructor_id) {
            continue; // ya lo asignó el proceso automático
        }

        $this->patch(
            "/grupos/{$grupo->id}/cursos/{$cursoProgramado->id}/instructor",
            ['instructor_id' => $instructor->id]
        )->assertSessionHasNoErrors()->assertRedirect();
    }

    expect($grupo->cursosProgramados()->whereNull('instructor_id')->count())->toBe(0);

    /* ---------- Documentos por curso programado ---------- */
    $cursoProgramado = CursoProgramado::where('grupo_id', $grupo->id)->orderBy('orden')->firstOrFail();

    // Sin serie de folios del año la lista de asistencia no puede generarse.
    $this->get("/cursos-programados/{$cursoProgramado->id}/lista-asistencia/preview")
        ->assertRedirect()
        ->assertSessionHasErrors();

    $this->artisan('pisapp:folios:configurar-serie', [
        'anio' => CarbonImmutable::parse($cursoProgramado->fecha_inicio)->year,
        'inicial' => 1,
        'recurrente' => 1,
    ])->assertSuccessful();

    foreach ([
        "/cursos-programados/{$cursoProgramado->id}/lista-asistencia/preview",
        "/cursos-programados/{$cursoProgramado->id}/comunicado/preview",
        "/cursos-programados/{$cursoProgramado->id}/lista-vertical/preview",
    ] as $uri) {
        $this->get($uri)->assertOk();
    }

    // Anexo A en Word: debe descargarse un .docx (archivo ZIP, firma "PK").
    $anexo = $this->get("/grupos/{$grupo->id}/cursos/{$cursoProgramado->id}/documentacion/anexo-a/word");
    $anexo->assertOk();
    expect(substr($anexo->streamedContent(), 0, 2))->toBe('PK');

    /* ---------- Folio de la lista de asistencia (Anexo E) y PDF ---------- */
    $this->post("/cursos-programados/{$cursoProgramado->id}/folio/confirmar")
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect(\App\Models\FolioListaAsistencia::where('curso_programado_id', $cursoProgramado->id)->exists())
        ->toBeTrue();

    $pdf = $this->get("/cursos-programados/{$cursoProgramado->id}/lista-asistencia/pdf");
    $pdf->assertOk();
    expect($pdf->headers->get('Content-Type'))->toContain('pdf');

    /* ---------- Calificaciones: se capturan cuando el curso ya terminó ---------- */
    $this->travelTo(CarbonImmutable::parse($cursoProgramado->fresh()->fecha_fin)->addDay()->setTime(10, 0));

    $calificaciones = Inscripcion::where('curso_programado_id', $cursoProgramado->id)
        ->pluck('id')
        ->mapWithKeys(fn ($id, $i) => [$id => ['calificacion' => $i === 0 ? 65 : 95]])
        ->all();

    $this->post(
        "/grupos/{$grupo->id}/cursos/{$cursoProgramado->id}/resultados",
        ['calificaciones' => $calificaciones]
    )->assertSessionHasNoErrors()->assertRedirect();

    expect(\App\Models\ResultadoCapacitacion::where('acreditado', true)->count())->toBe(2)
        ->and(\App\Models\ResultadoCapacitacion::where('acreditado', false)->count())->toBe(1);

    /* ---------- Constancia de una persona acreditada ---------- */
    $acreditada = \App\Models\ResultadoCapacitacion::where('acreditado', true)->firstOrFail();
    $this->get("/grupos/{$grupo->id}/cursos/{$cursoProgramado->id}/inscripciones/{$acreditada->inscripcion_id}/constancia")
        ->assertOk();

    /* ---------- Pantallas de consulta con datos ---------- */
    foreach ([
        '/dashboard',
        '/grupos',
        "/grupos/{$grupo->id}",
        '/vigencias',
        '/reportes',
        '/reportes/auditoria/exportar',
        '/cursos/operacion',
        "/personas/{$persona->id}",
    ] as $uri) {
        $respuesta = $this->get($uri);
        expect($respuesta->getStatusCode())->toBe(
            200,
            "Falla en {$uri}: " . data_get($respuesta->baseResponse, 'exception.message', '')
        );
    }
});

test('portal del instructor: acceso propio y sin acceso administrativo', function () {
    $instructor = Instructor::create([
        'nombre_externo' => 'Instructora Portal',
        'activo' => true,
    ]);

    $this->artisan('pisapp:instructor-acceso', [
        'instructor_id' => $instructor->id,
        'email' => 'instructora@pruebas.local',
        '--password' => 'portal-de-prueba',
    ])->assertSuccessful();

    $this->post('/login', [
        'email' => 'instructora@pruebas.local',
        'password' => 'portal-de-prueba',
    ])->assertRedirect(route('portal-instructor.index'));

    $this->get('/portal-instructor')->assertOk();
    $this->get('/dashboard')->assertForbidden();
    $this->get('/personas')->assertForbidden();
});

test('comando de administrador es idempotente', function () {
    $this->artisan('pisapp:admin', [
        'email' => 'admin@pruebas.local',
        '--password' => 'otra-contrasena',
    ])->assertSuccessful();

    // Sin --actualizar no cambia la contraseña existente.
    $this->post('/login', [
        'email' => 'admin@pruebas.local',
        'password' => 'secreto-de-prueba',
    ])->assertRedirect(route('dashboard'));
});
