@extends('layouts.app')

@section('title', 'PISApp - Grupos desde Excel')
@section('page-title', 'Grupos desde Excel')

@push('styles')
    .excel-grupos { max-width: 1450px; margin: 0 auto; color:#233044; }
    .excel-grupos h2 { font-size:23px; margin:0 0 9px; color:#251a25; }
    .excel-grupos h3 { font-size:18px; margin:0 0 15px; color:#251a25; }
    .excel-grupos .sub { font-size:14px; line-height:1.6; color:#64748b; }
    .excel-grupos .panel { background:#fff; border:1px solid #e5e7eb; border-radius:15px; padding:23px; margin:16px 0; }
    .excel-grupos .grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(205px,1fr)); gap:14px; }
    .excel-grupos .field { display:flex; flex-direction:column; gap:7px; font-size:13px; font-weight:700; }
    .excel-grupos .field input,.excel-grupos .field select,.excel-grupos .field textarea { box-sizing:border-box; width:100%; background:#fff; color:#1f2937; border:1px solid #cbd5e1; border-radius:9px; padding:11px; }
    .excel-grupos .field textarea { min-height:75px; resize:vertical; }
    .excel-grupos .actions { margin-top:16px; display:flex; flex-wrap:wrap; gap:10px; align-items:center; }
    .excel-grupos .btn { display:inline-block; text-decoration:none; cursor:pointer; font-size:13px; font-weight:700; padding:11px 16px; background:#4b1830; color:#fff; border:1px solid #4b1830; border-radius:9px; }
    .excel-grupos .btn.alt { background:#fff; color:#4b1830; border-color:#dacbd1; }
    .excel-grupos .btn:disabled { cursor:not-allowed; opacity:.5; }
    .excel-grupos .metrics { display:grid; grid-template-columns:repeat(auto-fit,minmax(190px,1fr)); gap:12px; }
    .excel-grupos .metric { border:1px solid #e5e7eb; border-radius:10px; background:#f8fafc; padding:14px; }
    .excel-grupos .metric strong { font-size:26px; color:#4b1830; display:block; }
    .excel-grupos .metric span { color:#64748b; font-size:12px; }
    .excel-grupos .notice { background:#fff8e8; border:1px solid #f5dfa9; color:#805100; border-radius:10px; padding:13px 16px; margin:14px 0; font-size:13px; line-height:1.65; }
    .excel-grupos .error { color:#9b1c1c; background:#fff1f2; border:1px solid #fecaca; border-radius:10px; padding:13px 16px; margin:12px 0; }
    .excel-grupos .success { color:#14532d; background:#f0fdf4; border:1px solid #bbf7d0; border-radius:10px; padding:13px 16px; margin:12px 0; }
    .excel-grupos .small { color:#64748b; font-size:12px; line-height:1.5; }
    .excel-grupos .tags span { display:inline-block; background:#f5e9ee; color:#4b1830; padding:6px 10px; margin:3px 5px 3px 0; border-radius:8px; font-size:12px; font-weight:700; }
    .excel-grupos .scroll { overflow-x:auto; }
    .excel-grupos table { border-collapse:collapse; width:100%; min-width:940px; font-size:13px; }
    .excel-grupos th,.excel-grupos td { padding:12px 9px; text-align:left; border-bottom:1px solid #ede7eb; vertical-align:top; }
    .excel-grupos th { background:#f9f5f6; color:#5e5660; }
    .excel-grupos .ok { color:#166534; font-weight:750; }
    .excel-grupos .warn { color:#92400e; font-weight:650; }
    .excel-grupos .divider { height:1px; background:#ece7eb; margin:20px 0; }
    .excel-grupos .step { display:inline-block; background:#f4e8ed; color:#4b1830; border-radius:6px; padding:4px 9px; font-size:12px; font-weight:800; }
    .excel-grupos .preview-info { display:flex; flex-wrap:wrap; gap:12px; background:#f8fafc; border-radius:9px; padding:12px; margin:10px 0; }
    .excel-grupos .preview-info > span { font-size:13px; }
@endpush

@section('content')
<div class="excel-grupos">
    <h2>Crear grupos a partir de la lista Excel</h2>
    <p class="sub">El Excel será la fuente de la <strong>lista propuesta de cada grupo</strong>. PISApp detectará perfil, plan, modalidad y fechas; después comprobará qué personas pueden inscribirse. <strong>Programar el grupo y confirmar inscripciones son dos pasos distintos.</strong></p>

    <?php if ($errors->any()): ?>
        <div class="error" role="alert">
            <strong>Se necesita corregir lo siguiente:</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    <?php endif; ?>
    <?php if (session('success')): ?>
        <div class="success" role="status">{{ session('success') }}</div>
    <?php endif; ?>

    <section class="panel" id="excel-automatico">
        <h3><span class="step">1</span> Creación automática: solo sube tu Excel</h3>
        <p class="sub">PISApp detecta los perfiles, modalidad y planes disponibles, propone una fecha conforme a la regla de los 10 días y verifica identidades, cursos y cupos. <strong>El análisis no crea grupos.</strong></p>
        <form method="POST" action="{{ route('grupos.excel.analizar-automatico') }}" enctype="multipart/form-data">
            @csrf
            <div class="grid">
                <label class="field">Lista Excel (.xlsx)
                    <input type="file" name="archivo" accept=".xlsx" required>
                </label>
            </div>
            <div class="actions"><button type="submit" class="btn">Analizar y proponer grupos automáticamente</button></div>
        </form>
        <p class="small">La lista enviada por la empresa autoriza a sus integrantes. PISApp puede dar de alta personas nuevas e inscribirlas sin exigir historial previo. El mínimo es 1 participante; solo se separan conflictos de identidad y duplicados.</p>
    </section>

    <?php if ($propuestasAuto !== null): ?>
        <section class="panel" id="propuestas-automaticas">
            <h3><span class="step">2</span> Propuestas automáticas — {{ $archivoAutomatico }}</h3>
            <p class="sub">Una propuesta por perfil identificado en el Excel. Revisa antes de generar un grupo con folio oficial.</p>
            @foreach ($propuestasAuto as $propuesta)
                <div class="panel" style="background:#fcfafb; margin:14px 0; padding:18px">
                    <h3>{{ $propuesta['perfil_excel'] }} — {{ $propuesta['resumen']['total'] }} personas en Excel</h3>
                    <div class="preview-info">
                        <span><strong>Perfil:</strong> {{ $propuesta['perfil']?->nombre ?? 'Pendiente de verificar' }}</span>
                        <span><strong>Modalidad:</strong> {{ $propuesta['modalidad']?->nombre ?? 'Pendiente' }}</span>
                        <span><strong>Plan:</strong> {{ $propuesta['plan']?->nombre ?? 'Pendiente' }}</span>
                        <span><strong>Inicio propuesto:</strong> {{ $propuesta['fecha'] }}</span>
                    </div>
                    <?php if ($propuesta['plan']): ?>
                        <p class="small"><strong>Cursos del plan:</strong> {{ $propuesta['plan']->cursosDelPlan->pluck('curso.nombre')->filter()->implode(', ') }}</p>
                    <?php endif; ?>
                    <div class="metrics">
                        <div class="metric"><strong>{{ $propuesta['resumen']['identificados'] }}</strong><span>Coincidencias de persona</span></div>
                        <div class="metric"><strong>{{ $propuesta['resumen']['elegibles'] }}</strong><span>Autorizados según la lista</span></div>
                        <div class="metric"><strong>{{ $propuesta['resumen']['seleccionados'] }}</strong><span>Preseleccionados dentro del cupo</span></div>
                        <div class="metric"><strong>{{ $propuesta['minimo'] }}</strong><span>Mínimo de personas permitido</span></div>
                    </div>
                    @foreach ($propuesta['notas'] as $nota)
                        <div class="notice">{{ $nota }}</div>
                    @endforeach
                    <?php if ($propuesta['puede_crear']): ?>
                        <form method="POST" action="{{ route('grupos.excel.preparar-automatico') }}">
                            @csrf
                            <input type="hidden" name="clave" value="{{ $propuesta['clave'] }}">
                            <input type="hidden" name="token" value="{{ $propuesta['token'] }}">
                            <div class="actions">
                                <button class="btn" type="submit">Crear grupo desde esta lista de {{ $propuesta['perfil_excel'] }}</button>
                            </div>
                        </form>
                    <?php else: ?>
                        <p class="warn" style="margin-top:12px">Esta propuesta necesita un perfil y plan activos, una fecha válida y al menos una persona. No se generará un folio hasta resolverlo.</p>
                    <?php endif; ?>
                    <?php if (count($propuesta['filas']) > 0): ?>
                        <details style="margin-top:15px">
                            <summary style="cursor:pointer;font-weight:700;color:#4b1830">Ver revisión por persona</summary>
                            <div class="scroll"><table>
                                <thead><tr><th>Fila</th><th>Nombre</th><th>Perfil</th><th>Motivo</th></tr></thead>
                                <tbody>
                                    @foreach ($propuesta['filas'] as $fila)
                                        <tr><td>{{ $fila['fila'] }}</td><td>{{ $fila['nombre'] }}</td><td>{{ $fila['perfil'] }}</td>
                                        <td><?php if ($fila['motivos']): ?> <span class="warn">{{ implode(' · ', $fila['motivos']) }}</span> <?php else: ?> <span class="ok">Autorizado por la lista institucional</span> <?php endif; ?></td></tr>
                                    @endforeach
                                </tbody>
                            </table></div>
                        </details>
                    <?php endif; ?>
                </div>
            @endforeach
        </section>
    <?php endif; ?>

    <?php if (!empty($gruposDesdeExcel) && $gruposDesdeExcel->isNotEmpty()): ?>
        <section class="panel" id="listas-guardadas">
            <h3>Listas Excel vinculadas a grupos existentes</h3>
            <p class="sub">Puedes volver a consultar las personas propuestas y completar su revisión sin volver a subir el archivo.</p>
            <div class="scroll"><table>
                <thead><tr><th>Grupo oficial</th><th>Estado</th><th>Lista y revisión</th></tr></thead>
                <tbody>
                    @foreach ($gruposDesdeExcel as $grupoExcel)
                        <tr>
                            <td>{{ $grupoExcel->codigo }}</td>
                            <td>{{ $grupoExcel->estado }}</td>
                            <td><a class="btn alt" href="{{ route('grupos.excel.revisar', $grupoExcel) }}">Revisar lista asociada</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        </section>
    <?php endif; ?>

    <details class="panel" id="excel-manual" style="margin-top:16px">
        <summary style="cursor:pointer;font-size:17px;font-weight:750;color:#4b1830">Configuración manual (solo casos especiales)</summary>
    <section class="panel">
        <h3><span class="step">1</span> Crear grupo nuevo con la lista</h3>
        <p class="sub">Elige un solo perfil (por ejemplo, Inspector), un plan de formación compatible y fecha de inicio. Puedes revisar la lista antes de guardar el grupo oficial.</p>
        <form method="POST" action="{{ route('grupos.excel.previsualizar-nuevo') }}" enctype="multipart/form-data">
            @csrf
            <div class="grid">
                <label class="field">Lista Excel (.xlsx)
                    <input type="file" name="archivo" accept=".xlsx" required>
                </label>
                <label class="field">Perfil del grupo
                    <select name="perfil_grupo_id" id="excelPerfil" required>
                        <option value="">Selecciona un perfil</option>
                        @foreach ($perfiles as $perfil)
                            <option value="{{ $perfil->id }}" @selected((string) old('perfil_grupo_id', $datosNuevo['perfil_grupo_id'] ?? '') === (string) $perfil->id)>{{ $perfil->nombre }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field">Modalidad de capacitación
                    <select name="modalidad_capacitacion_id" id="excelModalidad" required>
                        <option value="">Elige INICIAL o RECURRENTE</option>
                        @foreach ($modalidadesCapacitacion as $modalidad)
                            <option value="{{ $modalidad->id }}" @selected((string) old('modalidad_capacitacion_id', $datosNuevo['modalidad_capacitacion_id'] ?? '') === (string) $modalidad->id)>{{ $modalidad->nombre }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field">Plan de formación
                    <select name="plan_formacion_id" id="excelPlan" required>
                        <option value="">Selecciona un plan compatible</option>
                        @foreach ($planesFormacion as $plan)
                            <option value="{{ $plan->id }}" data-perfil="{{ $plan->perfil_id }}" data-modalidad="{{ $plan->modalidad_capacitacion_id }}" @selected((string) old('plan_formacion_id', $datosNuevo['plan_formacion_id'] ?? '') === (string) $plan->id)>{{ $plan->nombre }} — {{ $plan->perfil?->nombre ?? '' }} / {{ $plan->modalidadCapacitacion?->nombre ?? '' }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field">Fecha de inicio (mínimo 10 días de anticipación)
                    <input type="date" name="fecha_inicio" value="{{ old('fecha_inicio', $datosNuevo['fecha_inicio'] ?? '') }}" required>
                </label>
                <label class="field">Modalidad de impartición
                    <select name="modalidad_imparticion_id">
                        <option value="">Sin definir</option>
                        @foreach ($modalidadesImparticion as $modalidad)
                            <option value="{{ $modalidad->id }}" @selected((string) old('modalidad_imparticion_id', $datosNuevo['modalidad_imparticion_id'] ?? '') === (string) $modalidad->id)>{{ $modalidad->nombre }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field">Lugar
                    <input name="lugar" maxlength="180" value="{{ old('lugar', $datosNuevo['lugar'] ?? 'AIFA') }}">
                </label>
                <label class="field">Observaciones (opcional)
                    <input name="observaciones" maxlength="2000" value="{{ old('observaciones', $datosNuevo['observaciones'] ?? '') }}">
                </label>
            </div>
            <div class="actions">
                <button class="btn" type="submit">Analizar lista y comprobar si pueden tomar los cursos</button>
                <a href="{{ route('grupos.create') }}" class="btn alt">Crear grupo sin lista</a>
            </div>
        </form>
        <div class="notice">Si el Excel contiene Inspectores, Supervisores y Coordinador, debes crear grupos por separado. Se utilizará el <strong>folio oficial AIFA</strong>, no códigos provisionales. Las fechas y el cupo se verifican antes de guardar.</div>
    </section>

    <section class="panel">
        <h3>Agregar una lista a un grupo existente</h3>
        <p class="sub">Esta opción mantiene el funcionamiento que ya tenías instalado.</p>
        <form method="POST" action="{{ route('grupos.excel.previsualizar') }}" enctype="multipart/form-data">
            @csrf
            <div class="grid">
                <label class="field">Lista Excel (.xlsx)
                    <input type="file" name="archivo" accept=".xlsx" required>
                </label>
                <label class="field">Grupo programado
                    <select name="grupo_id" required>
                        <option value="">Selecciona un grupo</option>
                        @foreach ($grupos as $opcion)
                            <option value="{{ $opcion->id }}" @selected((int) $grupoElegido === (int) $opcion->id)>{{ $opcion->codigo }} — {{ $opcion->perfilGrupo?->nombre ?? 'Sin perfil' }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <div class="actions"><button class="btn alt" type="submit">Revisar lista para este grupo</button></div>
        </form>
    </section>

    </details>

    <?php if ($filas !== null && $resumen !== null): ?>
        <section class="panel" id="resultado-excel">
            <h3><span class="step">2</span> Revisión del archivo {{ $nombreArchivo ?? '' }}</h3>
            <div class="metrics">
                <div class="metric"><strong>{{ $resumen['total'] }}</strong><span>Personas detectadas</span></div>
                <div class="metric"><strong>{{ $resumen['identificados'] }}</strong><span>Con alguna coincidencia</span></div>
                <div class="metric"><strong>{{ $resumen['elegibles'] }}</strong><span>Autorizadas según el Excel</span></div>
                <div class="metric"><strong>{{ $resumen['seleccionados'] }}</strong><span>Para inscribir dentro del cupo</span></div>
            </div>
            <div class="tags" style="margin-top:12px">
                @foreach ($resumen['perfiles'] as $perfilExcel => $totalPerfil)
                    <span>{{ $perfilExcel }}: {{ $totalPerfil }}</span>
                @endforeach
            </div>

            <?php if ($grupo !== null): ?>
                <div class="preview-info">
                    <span><strong>Perfil:</strong> {{ $grupo->perfilGrupo?->nombre ?? 'No definido' }}</span>
                    <span><strong>Modalidad:</strong> {{ $grupo->modalidadCapacitacion?->nombre ?? 'No definida' }}</span>
                    <span><strong>Inicio:</strong> {{ $grupo->fecha_inicio?->format('d/m/Y') }}</span>
                    <span><strong>Cursos:</strong> {{ $grupo->cursosProgramados->pluck('curso.nombre')->filter()->implode(', ') }}</span>
                </div>
            <?php endif; ?>
            <?php if ($vistaNuevo): ?>
                <div class="success"><strong>Lista institucional autorizada.</strong> Al confirmar, PISApp creará el grupo oficial e inscribirá automáticamente a las personas de la lista (dando de alta las que aún no existan en el sistema). No se exige historial anterior. Únicamente identidades en conflicto, datos indispensables faltantes, duplicados o exceso de cupo quedarán en revisión.</div>
                <?php if ($resumen['seleccionados'] === 0): ?>
                    <div class="notice">Ninguna fila está lista para inscripción automática. Se guardará la lista; revisa los motivos de identidad y datos faltantes antes de confirmar el grupo.</div>
                <?php endif; ?>
                    <form method="POST" action="{{ route('grupos.store') }}">
                        @csrf
                        <input type="hidden" name="token_lista_excel" value="{{ $nuevoToken }}">
                        @foreach (['perfil_grupo_id','modalidad_capacitacion_id','plan_formacion_id','modalidad_imparticion_id','fecha_inicio','lugar','observaciones'] as $campo)
                            <input type="hidden" name="{{ $campo }}" value="{{ $datosNuevo[$campo] ?? '' }}">
                        @endforeach
                        <div class="actions">
                            <button type="submit" class="btn"><?php if ($resumen['seleccionados'] > 0): ?>Crear grupo e inscribir {{ $resumen['seleccionados'] }} desde Excel<?php else: ?> Crear grupo y guardar pendientes<?php endif; ?></button>
                            <span class="small">Crear guarda el grupo, los cursos y la lista; registra las inscripciones autorizadas automáticamente. Los casos con identidad contradictoria quedan pendientes.</span>
                        </div>
                    </form>
            <?php elseif ($recienCreado): ?>
                <div class="success"><strong>Grupo creado desde el Excel:</strong> {{ $grupo->codigo }}. La lista institucional de {{ $resumen['total'] }} personas está vinculada al grupo. <strong>{{ $resumen['inscritos'] ?? 0 }} ya figuran inscritas</strong>. El historial anterior no se usa para impedir su inscripción. Los cursos e instructores se gestionan desde el grupo.</div>
            <?php elseif ($grupo === null): ?>
                <div class="notice">No has elegido grupo. La lista autoriza las inscripciones, que se efectuarán en el grupo programado.</div>
            <?php endif; ?>

            <?php if ($grupo !== null && $grupo->exists): ?>
                <div class="actions" style="margin:12px 0">
                    <form method="POST" action="{{ route('grupos.excel.inscribir-guardada', $grupo) }}">
                        @csrf
                        <button type="submit" class="btn">Inscribir / reintentar desde lista autorizada</button>
                    </form>
                    <span class="small">No duplica las inscripciones existentes. Procesa altas nuevas y reporta inconsistencias.</span>
                </div>

            <?php endif; ?>
            <div class="scroll">
                <table>
                    <thead><tr><th>Estado</th><th>Fila</th><th>Nombre en Excel</th><th>Matrícula</th><th>Perfil Excel</th><th>Perfil PISApp</th><th>Resultado de la revisión</th></tr></thead>
                    <tbody>
                        @foreach ($filas as $fila)
                            <tr>
                                <td>
                                    <?php if (in_array('Ya inscrita en este grupo', $fila['motivos'] ?? [], true)): ?>
                                        <span class="ok">Inscrita</span>
                                    <?php elseif ($fila['seleccionado']): ?>
                                        <span class="ok">Autorizada</span>
                                    <?php else: ?>
                                        <span class="warn">Revisar</span>
                                    <?php endif; ?>
                                </td>
                                <td>{{ $fila['fila'] }}</td>
                                <td>{{ $fila['nombre'] }}</td>
                                <td>{{ $fila['matricula'] }}</td>
                                <td>{{ $fila['perfil'] }}</td>
                                <td>{{ $fila['perfil_bd'] ?? 'No localizado' }}</td>
                                <td>
                                    <?php if ($fila['motivos']): ?>
                                        <span class="warn">{{ implode(' · ', $fila['motivos']) }}</span>
                                    <?php elseif ($grupo !== null): ?>
                                        <span class="ok">Autorizada por lista de la empresa</span>
                                    <?php else: ?>
                                        <span class="ok">Autorizada por lista de la empresa</span>
                                    <?php endif; ?>
                                    <?php if (!empty($fila['antecedentes'])): ?><div class="small">{{ $fila['antecedentes'] }}</div><?php endif; ?>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <?php if ($grupo !== null && $grupo->exists): ?>
                <div class="actions">
                    <a class="btn alt" href="{{ route('grupos.show', $grupo) }}">Ver grupo y asignar instructores</a>
                    <?php if ($recienCreado): ?><a class="btn alt" href="{{ route('grupos.excel.revisar', $grupo) }}">Actualizar revisión</a><?php endif; ?>
                </div>
                <p class="small">Inscripciones desde la lista autorizada; la falta de historial previo no bloquea. Los conflictos de identidad permanecen pendientes.</p>
            <?php endif; ?>
        </section>
    <?php endif; ?>
    <p class="small">La lista oficial autoriza la inscripción, sin acreditar cursos previamente realizados. Si alguien falta en PISApp, se registra con los datos aportados por la empresa; las discrepancias de identidad requieren revisión.</p>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const perfil = document.getElementById('excelPerfil');
    const modalidad = document.getElementById('excelModalidad');
    const plan = document.getElementById('excelPlan');
    if (perfil && modalidad && plan) {
        const actualizar = () => {
            const opciones = Array.from(plan.options).slice(1);
            let actualOculta = false;
            opciones.forEach(option => {
                const valido = (!perfil.value || option.dataset.perfil === perfil.value)
                    && (!modalidad.value || option.dataset.modalidad === modalidad.value);
                option.hidden = !valido;
                option.disabled = !valido;
                if (!valido && option.selected) actualOculta = true;
            });
            if (actualOculta) plan.value = '';
        };
        perfil.addEventListener('change', actualizar);
        modalidad.addEventListener('change', actualizar);
        actualizar();
    }

})();
</script>
@endpush
