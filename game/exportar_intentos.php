<?php
// Exportación en CSV del registro por intento de los casos clínicos (EstIntentosCaso), para que los
// docentes analicen el razonamiento clínico de sus alumnos en Excel, R, SPSS o Python.
// El revisor exporta los alumnos de sus grupos; el administrador, un grupo o todos los jugadores.
// Dos archivos: una fila por intento (cifras, detalle e indicadores) y una fila por evento (línea de tiempo).

require_once __DIR__ . '/seguridad.php';
hv_iniciar_sesion();

if (!isset($_SESSION['UserId'])) {
    header('Location: acceso.php');
    exit();
}

require_once __DIR__ . '/config_bd.php';
require_once __DIR__ . '/estadisticas_comun.php';

header('Cache-Control: no-store');

$userId = $_SESSION['UserId'];

// Etapas del puntaje (mismos nombres que el juego) y paneles cuyo tiempo se registra
const EXP_ETAPAS = [
    'Interrogatorio', 'Exploración física', 'Representación e hipótesis', 'Estudios paraclínicos', 'Diagnóstico',
    'Calibración de la seguridad', 'Razonamiento clínico (ART-R)', 'Preguntas de conocimiento', 'Metacognición',
];
const EXP_PANELES = [
    'Interrogatorio', 'Exploración', 'Presentación', 'Paraclínicos', 'Diagnóstico', 'Conocimiento',
    'Metacognición', 'Evaluación ART-R', 'Diagnóstico y tratamiento',
];

// Minúsculas, sin acentos ni signos, para comparar textos escritos por el alumno
function exp_normalizar($texto)
{
    $texto = mb_strtolower((string)$texto, 'UTF-8');
    $texto = strtr($texto, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    return trim(preg_replace('/[^a-z0-9]+/', ' ', $texto));
}

function exp_coinciden($a, $b)
{
    $a = exp_normalizar($a);
    $b = exp_normalizar($b);
    if ($a === '' || $b === '') {
        return false;
    }
    return $a === $b || strpos($a, $b) !== false || strpos($b, $a) !== false;
}

// Una celda de texto que empieza con = + - @ se abre como fórmula en Excel: se antepone un apóstrofo
function exp_celda($valor)
{
    if ($valor === null) {
        return '';
    }
    if (is_bool($valor)) {
        return $valor ? 1 : 0;
    }
    if (is_string($valor) && $valor !== '' && strpos("=+-@\t\r", $valor[0]) !== false) {
        return "'" . $valor;
    }
    return $valor;
}

function exp_fila($salida, $fila)
{
    fputcsv($salida, array_map('exp_celda', $fila));
}

// Fracción 0-1 del juego como porcentaje; −1 (no aplica) queda vacío
function exp_porcentaje($valor)
{
    return (is_numeric($valor) && $valor >= 0) ? round($valor * 100, 1) : null;
}

function exp_lista($valor)
{
    return is_array($valor) ? implode('; ', array_map('strval', $valor)) : '';
}

/**
 * Indicadores derivados de la línea de tiempo y del detalle (ver la descripción en la página).
 */
function exp_indicadores($d)
{
    $eventos = is_array($d['eventos'] ?? null) ? $d['eventos'] : [];
    $primero = ['hipotesis' => null, 'estudio' => null, 'diagnostico' => null, 'region' => null, 'pregunta' => null];
    $dominiosAntesDx = [];
    $regionesAntesDx = 0;
    $estudiosAntesHipotesis = 0;
    $preguntasDespuesDx = 0;

    foreach ($eventos as $e) {
        if (!is_array($e)) {
            continue;
        }
        $tipo = (string)($e['tipo'] ?? '');
        $s = (int)($e['s'] ?? 0);
        $dato = (string)($e['dato'] ?? '');
        if ($tipo === 'hipotesis' && strpos($dato, '(borrada)') !== false) {
            continue;
        }
        if (array_key_exists($tipo, $primero) && $primero[$tipo] === null) {
            $primero[$tipo] = $s;
        }
        if ($tipo === 'estudio' && $primero['hipotesis'] === null) {
            $estudiosAntesHipotesis++;
        }
        if ($tipo === 'pregunta') {
            if ($primero['diagnostico'] === null) {
                foreach (explode(',', $dato) as $dominio) {
                    if (trim($dominio) !== '') {
                        $dominiosAntesDx[trim($dominio)] = true;
                    }
                }
            } else {
                $preguntasDespuesDx++;
            }
        }
        if ($tipo === 'region' && $primero['diagnostico'] === null) {
            $regionesAntesDx++;
        }
    }

    $aplicables = (int)($d['dominiosAplicables'] ?? 0);
    $coberturaAntesDx = $aplicables > 0 ? count($dominiosAntesDx) / $aplicables : null;

    $diagnostico = is_array($d['diagnostico'] ?? null) ? $d['diagnostico'] : [];
    usort($diagnostico, function ($a, $b) {
        return ((int)($a['intento'] ?? 0)) <=> ((int)($b['intento'] ?? 0));
    });
    $primerDx = $diagnostico[0] ?? null;

    $hipotesis = is_array($d['hipotesis'] ?? null) ? $d['hipotesis'] : [];
    $hipotesis1 = null;
    foreach ($hipotesis as $h) {
        if ((int)($h['posicion'] ?? 0) === 1) {
            $hipotesis1 = $h;
        }
    }

    $ind = [
        'segPrimeraPregunta'    => $primero['pregunta'],
        'segPrimeraRegion'      => $primero['region'],
        'segPrimeraHipotesis'   => $primero['hipotesis'],
        'segPrimerEstudio'      => $primero['estudio'],
        'segPrimerDiagnostico'  => $primero['diagnostico'],
        'estudiosAntesHipotesis' => $estudiosAntesHipotesis,
        'coberturaAntesDx'      => $coberturaAntesDx !== null ? round($coberturaAntesDx * 100, 1) : null,
        'regionesAntesDx'       => $primerDx ? $regionesAntesDx : null,
        'preguntasDespuesDx'    => $primerDx ? $preguntasDespuesDx : null,
        'primerDxOpcion'        => $primerDx['opcion'] ?? null,
        'primerDxClase'         => $primerDx['clase'] ?? null,
        'primerDxSeguridad'     => $primerDx['seguridad'] ?? null,
        'cierrePrematuro'       => null,
        'sobreconfianza'        => null,
        'subconfianza'          => null,
        'confusionDiferencial'  => null,
        'anclajeHipotesis1'     => null,
    ];

    if ($primerDx) {
        $correcto = !empty($primerDx['correcta']);
        $seguridad = (string)($primerDx['seguridad'] ?? '');
        $sinDiferenciales = (int)($d['diferencialesPlanteados'] ?? 0) === 0 && (int)($d['posicionCorrecto'] ?? 0) === 0;
        $ind['cierrePrematuro'] = (($coberturaAntesDx !== null && $coberturaAntesDx < 0.5) || $sinDiferenciales) ? 1 : 0;
        $ind['sobreconfianza'] = (!$correcto && $seguridad === 'alta') ? 1 : 0;
        $ind['subconfianza'] = ($correcto && $seguridad === 'baja') ? 1 : 0;
        $ind['confusionDiferencial'] = (!$correcto && ($primerDx['clase'] ?? '') === 'diferencial') ? 1 : 0;
        $ind['anclajeHipotesis1'] = (!$correcto && $hipotesis1 && ($hipotesis1['clase'] ?? '') !== 'correcto'
            && exp_coinciden($hipotesis1['nombre'] ?? '', $primerDx['opcion'] ?? '')) ? 1 : 0;
    }
    return $ind;
}

try {
    $conn = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8mb4", $user, $pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $conn->prepare("SELECT r.RoleName FROM Users u JOIN Roles r ON r.RoleId = u.RoleId WHERE u.UserId = ?");
    $stmt->execute([$userId]);
    $rol = $stmt->fetchColumn();
    $esAdmin = $rol === 'Administrator';
    if (!$esAdmin && $rol !== 'Revisor') {
        http_response_code(403);
        exit('Acceso no autorizado.');
    }

    // Grupos que puede exportar
    $stmt = $conn->prepare("
        SELECT g.GrupoId, g.Nombre, g.Activo,
               (SELECT COUNT(*) FROM EstGrupoAlumnos ga WHERE ga.GrupoId = g.GrupoId) AS Alumnos
        FROM EstGrupos g
        WHERE ? = 1 OR EXISTS (SELECT 1 FROM EstGrupoRevisores r WHERE r.GrupoId = g.GrupoId AND r.UserId = ?)
        ORDER BY g.Activo DESC, g.Nombre
    ");
    $stmt->execute([$esAdmin ? 1 : 0, $userId]);
    $grupos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $gruposPorId = [];
    foreach ($grupos as $g) {
        $gruposPorId[(int)$g['GrupoId']] = $g;
    }

    $grupoId = (int)($_GET['grupo'] ?? 0);
    $tipo = ($_GET['tipo'] ?? '') === 'eventos' ? 'eventos' : 'intentos';
    $desde = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['desde'] ?? '') ? $_GET['desde'] : '';
    $hasta = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['hasta'] ?? '') ? $_GET['hasta'] : '';
    $soloTerminados = ($_GET['terminados'] ?? '') === '1';
    $conExcluidas = $esAdmin && ($_GET['excluidas'] ?? '') === '1';

    if (($_GET['descargar'] ?? '') === '1') {
        // El revisor siempre elige uno de sus grupos; el administrador puede exportar todos (grupo 0)
        if ($grupoId !== 0 && !isset($gruposPorId[$grupoId])) {
            http_response_code(403);
            exit('No tienes acceso a este grupo.');
        }
        if ($grupoId === 0 && !$esAdmin) {
            http_response_code(400);
            exit('Elige un grupo.');
        }

        $condiciones = [];
        $parametros = [];
        if ($grupoId !== 0) {
            $condiciones[] = 'EXISTS (SELECT 1 FROM EstGrupoAlumnos ga WHERE ga.GrupoId = ? AND ga.UserId = i.UserId)';
            $parametros[] = $grupoId;
        } elseif (!$conExcluidas) {
            $condiciones[] = 'NOT EXISTS (SELECT 1 FROM EstPerfiles pf WHERE pf.UserId = i.UserId AND pf.ExcluirDePosiciones = 1)';
        }
        if ($desde !== '') {
            $condiciones[] = 'i.Inicio >= ?';
            $parametros[] = $desde . ' 00:00:00';
        }
        if ($hasta !== '') {
            $condiciones[] = 'i.Inicio < DATE_ADD(?, INTERVAL 1 DAY)';
            $parametros[] = $hasta;
        }
        if ($soloTerminados) {
            $condiciones[] = 'i.Terminado = 1';
        }
        $where = $condiciones ? 'WHERE ' . implode(' AND ', $condiciones) : '';

        $stmt = $conn->prepare("
            SELECT i.*, u.Username, t.Titulo,
                   (SELECT GROUP_CONCAT(g.Nombre ORDER BY g.Nombre SEPARATOR '; ')
                    FROM EstGrupoAlumnos ga JOIN EstGrupos g ON g.GrupoId = ga.GrupoId
                    WHERE ga.UserId = i.UserId) AS Grupos
            FROM EstIntentosCaso i
            JOIN Users u ON u.UserId = i.UserId
            LEFT JOIN EstRetos t ON t.IdReto = CONCAT('Caso_', i.NumeroExpediente)
            $where
            ORDER BY u.Username, i.Inicio
        ");
        $stmt->execute($parametros);

        $nombreGrupo = $grupoId !== 0 ? $gruposPorId[$grupoId]['Nombre'] : 'todos';
        est_bitacora($conn, $userId, 'exportar_intentos', 'grupo', $grupoId,
            "CSV de $tipo: $nombreGrupo" . ($desde !== '' ? " desde $desde" : '') . ($hasta !== '' ? " hasta $hasta" : '')
            . ($soloTerminados ? ', solo terminados' : '') . ($conExcluidas ? ', con cuentas excluidas' : ''));

        $archivo = 'intentos_' . ($tipo === 'eventos' ? 'eventos_' : '')
            . preg_replace('/[^A-Za-z0-9_-]+/', '_', $nombreGrupo) . '_' . $conn->query('SELECT DATE(NOW())')->fetchColumn() . '.csv';   // fecha local (reloj de MySQL), no la de PHP
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $archivo . '"');
        $salida = fopen('php://output', 'w');
        fwrite($salida, "\xEF\xBB\xBF");   // BOM: Excel reconoce los acentos

        if ($tipo === 'eventos') {
            exp_fila($salida, ['Alumno', 'IdIntento', 'Expediente', 'Inicio', 'Terminado', 'Victoria', 'Segundo', 'Tipo', 'Dato']);
            while ($i = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode($i['Detalle'], true);
                foreach ((is_array($d['eventos'] ?? null) ? $d['eventos'] : []) as $e) {
                    if (!is_array($e)) {
                        continue;
                    }
                    exp_fila($salida, [
                        $i['Username'], $i['IdIntento'], $i['NumeroExpediente'], $i['Inicio'],
                        (int)$i['Terminado'], (int)$i['Victoria'],
                        (int)($e['s'] ?? 0), (string)($e['tipo'] ?? ''), (string)($e['dato'] ?? ''),
                    ]);
                }
            }
            fclose($salida);
            exit();
        }

        $encabezado = [
            'Alumno', 'Grupos', 'IdIntento', 'Expediente', 'Caso', 'Sistema', 'Complejidad', 'Modo', 'VersionJuego',
            'Inicio', 'Fin', 'Minutos', 'Sesiones', 'Terminado', 'Victoria', 'Puntaje', 'Estrellas',
            'Pistas', 'PuntosPistas', 'TiposPistas',
            'Mensajes', 'DominiosCubiertos', 'DominiosAplicables', 'CoberturaInterrogatorioPct', 'DominiosFaltantes',
            'RegionesExploradas', 'RegionesDescritas', 'RegionesDescritasExploradas', 'Regiones',
            'EstudiosPedidos', 'EstudiosPertinentes', 'EstudiosPertinentesPedidos', 'PrecisionEstudiosPct', 'Estudios',
            'AnotacionesLibreta', 'UnaLineaPct', 'PalabrasUnaLinea',
            'Hipotesis', 'HipotesisDetalle', 'PosicionCorrecto', 'DiferencialesPlanteados', 'DiferencialesDelCaso',
            'IntentosDiagnostico', 'IntentoAcierto', 'PrimerDxOpcion', 'PrimerDxClase', 'PrimerDxSeguridad', 'DiagnosticoDetalle',
            'CalibracionPct', 'ArtDimensiones', 'ArtPromedio',
        ];
        for ($n = 1; $n <= 15; $n++) {
            $encabezado[] = 'ART_' . $n;
        }
        $encabezado = array_merge($encabezado, ['ConocimientoPct', 'MetacognicionPct', 'AbrioCierre', 'PestanasCierre']);
        foreach (EXP_ETAPAS as $etapa) {
            $encabezado[] = 'Etapa: ' . $etapa . ' (%)';
        }
        foreach (EXP_PANELES as $panel) {
            $encabezado[] = 'Segundos: ' . $panel;
        }
        $encabezado = array_merge($encabezado, [
            'SegPrimeraPregunta', 'SegPrimeraRegion', 'SegPrimeraHipotesis', 'SegPrimerEstudio', 'SegPrimerDiagnostico',
            'EstudiosAntesDeHipotesis', 'CoberturaAntesDxPct', 'RegionesAntesDx', 'PreguntasDespuesDx',
            'CierrePrematuro', 'Sobreconfianza', 'Subconfianza', 'ConfusionDiferencial', 'AnclajeHipotesis1',
        ]);
        exp_fila($salida, $encabezado);

        while ($i = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $d = json_decode($i['Detalle'], true);
            if (!is_array($d)) {
                $d = [];
            }
            $ind = exp_indicadores($d);

            $hipotesis = [];
            foreach ((is_array($d['hipotesis'] ?? null) ? $d['hipotesis'] : []) as $h) {
                $hipotesis[] = (int)($h['posicion'] ?? 0) . ': ' . ($h['nombre'] ?? '') . ' (' . ($h['clase'] ?? '')
                    . ', +' . (int)($h['aFavor'] ?? 0) . '/-' . (int)($h['enContra'] ?? 0) . ')';
            }
            $diagnosticos = [];
            foreach ((is_array($d['diagnostico'] ?? null) ? $d['diagnostico'] : []) as $x) {
                $diagnosticos[] = (int)($x['intento'] ?? 0) . ': ' . ($x['opcion'] ?? '') . ' (' . ($x['clase'] ?? '')
                    . ', ' . (!empty($x['correcta']) ? 'correcto' : 'incorrecto') . ', seguridad ' . ($x['seguridad'] ?? '')
                    . ', ' . (int)($x['segundo'] ?? 0) . ' s)';
            }
            $pedidos = (int)$i['EstudiosPedidos'];
            $etapas = [];
            foreach ((is_array($d['etapas'] ?? null) ? $d['etapas'] : []) as $e) {
                $etapas[(string)($e['etapa'] ?? '')] = $e['fraccion'] ?? null;
            }
            $paneles = [];
            foreach ((is_array($d['paneles'] ?? null) ? $d['paneles'] : []) as $p) {
                $paneles[(string)($p['panel'] ?? '')] = (int)($p['segundos'] ?? 0);
            }
            $art = is_array($d['artItems'] ?? null) ? array_values($d['artItems']) : [];

            $fila = [
                $i['Username'], $i['Grupos'], $i['IdIntento'], $i['NumeroExpediente'], $i['Titulo'],
                est_nombre_sistema($i['Sistema']), $i['Complejidad'] ?: null, $i['Modo'], $i['VersionJuego'],
                $i['Inicio'], $i['Fin'], round((int)$i['Segundos'] / 60, 1), (int)$i['Sesiones'],
                (int)$i['Terminado'], (int)$i['Victoria'], (int)$i['Puntaje'], (int)$i['Estrellas'],
                (int)$i['Pistas'], (int)($d['puntosPistas'] ?? 0), exp_lista($d['pistasTipos'] ?? null),
                (int)$i['Mensajes'], (int)$i['DominiosCubiertos'], (int)$i['DominiosAplicables'],
                (int)$i['DominiosAplicables'] > 0 ? round(100 * $i['DominiosCubiertos'] / $i['DominiosAplicables'], 1) : null,
                exp_lista($d['dominiosFaltantes'] ?? null),
                (int)$i['RegionesExploradas'], (int)$i['RegionesDescritas'], (int)($d['regionesDescritasExploradas'] ?? 0),
                exp_lista($d['regiones'] ?? null),
                $pedidos, (int)$i['EstudiosPertinentes'], (int)$i['EstudiosPertinentesPedidos'],
                $pedidos > 0 ? round(100 * $i['EstudiosPertinentesPedidos'] / $pedidos, 1) : null,
                exp_lista($d['estudios'] ?? null),
                (int)$i['AnotacionesLibreta'], exp_porcentaje($i['UnaLinea']), (int)($d['palabrasUnaLinea'] ?? 0),
                (int)$i['Hipotesis'], implode(' | ', $hipotesis), (int)$i['PosicionCorrecto'],
                (int)$i['DiferencialesPlanteados'], (int)($d['diferencialesDelCaso'] ?? 0),
                (int)$i['IntentosDiagnostico'], (int)$i['IntentoAcierto'],
                $ind['primerDxOpcion'], $ind['primerDxClase'], $ind['primerDxSeguridad'], implode(' | ', $diagnosticos),
                exp_porcentaje($i['Calibracion']), (int)$i['ArtDimensiones'], $i['ArtPromedio'],
            ];
            for ($n = 0; $n < 15; $n++) {
                $valor = isset($art[$n]) ? (int)$art[$n] : 0;
                $fila[] = $valor > 0 ? $valor : null;
            }
            $fila[] = exp_porcentaje($d['conocimiento'] ?? null);
            $fila[] = exp_porcentaje($d['metacognicion'] ?? null);
            $fila[] = (int)$i['AbrioCierre'];
            $fila[] = exp_lista($d['pestanasCierre'] ?? null);
            foreach (EXP_ETAPAS as $etapa) {
                $fila[] = isset($etapas[$etapa]) ? exp_porcentaje($etapas[$etapa]) : null;
            }
            foreach (EXP_PANELES as $panel) {
                $fila[] = $paneles[$panel] ?? null;
            }
            foreach (['segPrimeraPregunta', 'segPrimeraRegion', 'segPrimeraHipotesis', 'segPrimerEstudio', 'segPrimerDiagnostico',
                      'estudiosAntesHipotesis', 'coberturaAntesDx', 'regionesAntesDx', 'preguntasDespuesDx',
                      'cierrePrematuro', 'sobreconfianza', 'subconfianza', 'confusionDiferencial', 'anclajeHipotesis1'] as $clave) {
                $fila[] = $ind[$clave];
            }
            exp_fila($salida, $fila);
        }
        fclose($salida);
        exit();
    }

    // Página con los filtros: cuántos intentos hay en cada grupo
    $stmt = $conn->query("
        SELECT ga.GrupoId, COUNT(*) AS Intentos
        FROM EstIntentosCaso i JOIN EstGrupoAlumnos ga ON ga.UserId = i.UserId
        GROUP BY ga.GrupoId
    ");
    $intentosPorGrupo = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $f) {
        $intentosPorGrupo[(int)$f['GrupoId']] = (int)$f['Intentos'];
    }
    $totalIntentos = $esAdmin ? (int)$conn->query("SELECT COUNT(*) FROM EstIntentosCaso")->fetchColumn() : 0;
} catch (Throwable $e) {
    error_log('[exportar_intentos] ' . $e->getMessage());
    http_response_code(500);
    exit('No se pudo completar la exportación. Inténtalo más tarde.');
}

require_once __DIR__ . '/plantilla.php';
hv_encabezado('Exportar intentos', $esAdmin ? 'admin' : 'grupos');
hv_cabecera('Exportar intentos de casos clínicos', 'Descarga en CSV cada intento de tus alumnos para analizar su razonamiento clínico.', 'bi-filetype-csv');
?>
<main class="container position-relative">
    <a href="<?php echo $esAdmin ? 'administracion.php' : 'mis_grupos.php'; ?>" class="btn btn-light btn-sm mb-3 shadow-sm"><i class="bi bi-arrow-left me-1"></i>Volver</a>

    <div class="row g-4">
        <div class="col-lg-5">
            <section class="hv-tarjeta p-3 p-md-4 h-100">
                <div class="hv-tarjeta-encabezado px-0 pt-0"><i class="bi bi-funnel me-2 text-primary"></i>Qué exportar</div>
                <?php if (!$grupos && !$esAdmin): ?>
                    <div class="hv-vacio">
                        <i class="bi bi-people"></i>
                        <div class="fw-bold">No tienes grupos asignados.</div>
                        <div class="small">Crea un grupo en la página Grupos para exportar los intentos de sus alumnos.</div>
                    </div>
                <?php else: ?>
                    <form method="GET" action="exportar_intentos.php">
                        <input type="hidden" name="descargar" value="1">
                        <div class="mb-3">
                            <label for="grupo" class="form-label fw-semibold">Grupo</label>
                            <select id="grupo" name="grupo" class="form-select">
                                <?php if ($esAdmin): ?>
                                    <option value="0"<?php echo $grupoId === 0 ? ' selected' : ''; ?>>Todos los jugadores (<?php echo number_format($totalIntentos); ?> intentos)</option>
                                <?php endif; ?>
                                <?php foreach ($grupos as $g): ?>
                                    <option value="<?php echo (int)$g['GrupoId']; ?>"<?php echo $grupoId === (int)$g['GrupoId'] ? ' selected' : ''; ?>>
                                        <?php echo h($g['Nombre']); ?><?php echo (int)$g['Activo'] ? '' : ' (inactivo)'; ?>
                                        · <?php echo (int)$g['Alumnos']; ?> alumnos · <?php echo number_format($intentosPorGrupo[(int)$g['GrupoId']] ?? 0); ?> intentos
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label for="desde" class="form-label fw-semibold">Desde</label>
                                <input type="date" id="desde" name="desde" class="form-control" value="<?php echo h($desde); ?>">
                            </div>
                            <div class="col-6">
                                <label for="hasta" class="form-label fw-semibold">Hasta</label>
                                <input type="date" id="hasta" name="hasta" class="form-control" value="<?php echo h($hasta); ?>">
                            </div>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" id="terminados" name="terminados" value="1"<?php echo $soloTerminados ? ' checked' : ''; ?>>
                            <label class="form-check-label" for="terminados">Solo casos terminados (sin los abandonados)</label>
                        </div>
                        <?php if ($esAdmin): ?>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="excluidas" name="excluidas" value="1"<?php echo $conExcluidas ? ' checked' : ''; ?>>
                                <label class="form-check-label" for="excluidas">Con «Todos», incluir las cuentas excluidas de las posiciones (cuentas de prueba)</label>
                            </div>
                        <?php endif; ?>
                        <div class="d-flex flex-wrap gap-2 mt-4">
                            <button type="submit" name="tipo" value="intentos" class="btn btn-primary"><i class="bi bi-download me-1"></i>Un renglón por intento</button>
                            <button type="submit" name="tipo" value="eventos" class="btn btn-outline-primary"><i class="bi bi-clock-history me-1"></i>Línea de tiempo (un renglón por evento)</button>
                        </div>
                        <p class="small text-muted mt-3 mb-0">
                            Archivo CSV separado por comas, en UTF-8. Se abre en Excel con doble clic; también en R, SPSS o Python.
                            Contiene nombres de usuario y respuestas de los alumnos: guárdalo con cuidado.
                        </p>
                    </form>
                <?php endif; ?>
            </section>
        </div>
        <div class="col-lg-7">
            <section class="hv-tarjeta p-3 p-md-4 h-100">
                <div class="hv-tarjeta-encabezado px-0 pt-0"><i class="bi bi-info-circle me-2 text-primary"></i>Qué contiene</div>
                <p>Cada intento de un caso clínico, terminado o abandonado (si el alumno lo continúa después, es el mismo intento). Las columnas principales:</p>
                <ul class="small">
                    <li><strong>Contexto y resultado:</strong> caso, sistema, complejidad (1-4), modo Interno, Residente o Adscrito, minutos, sesiones, victoria, puntaje, estrellas y pistas.</li>
                    <li><strong>Recolección de datos:</strong> dominios de la anamnesis cubiertos y faltantes, regiones exploradas, estudios pedidos y cuántos eran pertinentes, anotaciones de la libreta.</li>
                    <li><strong>Representación del problema:</strong> calidad del resumen en una línea, hipótesis (posición, si es el diagnóstico correcto, un diferencial del caso u otra, datos a favor y en contra).</li>
                    <li><strong>Diagnóstico:</strong> cada intento con la opción elegida, si fue un diferencial del caso o un distractor, la seguridad declarada y la calibración.</li>
                    <li><strong>Evaluación:</strong> los 15 ítems del ART-R (vacío si no se evaluó), porcentaje de cada etapa del puntaje, conocimiento y metacognición, y si revisó el cierre del experto.</li>
                    <li><strong>Tiempo:</strong> segundos en cada panel y el segundo de la primera pregunta, región, hipótesis, estudio y diagnóstico.</li>
                </ul>
                <p class="mb-1 fw-semibold">Indicadores (1 = sí, 0 = no; vacío si no respondió el diagnóstico)</p>
                <ul class="small mb-3">
                    <li><strong>EstudiosAntesDeHipotesis:</strong> estudios pedidos antes de plantear la primera hipótesis.</li>
                    <li><strong>CoberturaAntesDxPct:</strong> porcentaje de los dominios de la anamnesis que cubrió antes del primer diagnóstico.</li>
                    <li><strong>CierrePrematuro:</strong> diagnosticó con menos de la mitad de la anamnesis cubierta o sin el diagnóstico ni ningún diferencial del caso entre sus hipótesis.</li>
                    <li><strong>Sobreconfianza / Subconfianza:</strong> primer intento incorrecto con seguridad alta / correcto con seguridad baja.</li>
                    <li><strong>ConfusionDiferencial:</strong> el primer intento incorrecto fue un diferencial del caso (no un distractor).</li>
                    <li><strong>AnclajeHipotesis1:</strong> el primer intento incorrecto coincide con su hipótesis más probable.</li>
                </ul>
                <p class="small text-muted mb-0">
                    La línea de tiempo trae cada acción con su segundo: <code>panel</code>, <code>pregunta</code> (dominios nuevos que cubre; no el texto),
                    <code>region</code>, <code>estudio</code>, <code>libreta</code>, <code>hipotesis</code>, <code>pista</code>, <code>diagnostico</code>,
                    <code>resultado</code>, <code>cierre</code> y <code>sesion</code>. Los indicadores son orientativos: revísalos junto con las respuestas del alumno.
                </p>
            </section>
        </div>
    </div>
</main>
<?php hv_pie(); ?>
</body>
</html>
