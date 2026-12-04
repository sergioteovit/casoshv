<?php
// Administración > Créditos del juego: editor de los créditos, borradores, publicación e historial.
// Publicar escribe builds/creditos.json con una revisión mayor; el juego lo descarga al abrir los créditos
// y lo usa si su revisión es mayor que la que trae incluida (sin publicar una versión nueva del juego).
// Los autores de los casos clínicos los calcula el juego desde los expedientes; aquí solo se agregan
// nombres extra por departamento. Solo para administradores.

require_once __DIR__ . '/seguridad.php';
hv_iniciar_sesion();

if (!isset($_SESSION['UserId'])) {
    header('Location: acceso.php');
    exit();
}

require_once __DIR__ . '/config_bd.php';
require_once __DIR__ . '/estadisticas_comun.php';
require_once __DIR__ . '/creditos_comun.php';

header('Cache-Control: no-store');

$userId = $_SESSION['UserId'];
$errores = [];
$contenidoEnviado = null;   // si falla la validación, el editor vuelve con lo que se envió

try {
    $conn = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8mb4", $user, $pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $conn->prepare("
        SELECT r.RoleName FROM Users u JOIN Roles r ON r.RoleId = u.RoleId WHERE u.UserId = ?
    ");
    $stmt->execute([$userId]);
    if ($stmt->fetchColumn() !== 'Administrator') {
        http_response_code(403);
        exit('Acceso no autorizado.');
    }

    // Descarga de una versión guardada
    if (isset($_GET['descargar'])) {
        $stmt = $conn->prepare("SELECT Contenido, Revision, VersionId FROM EstCreditosVersiones WHERE VersionId = ?");
        $stmt->execute([(int)$_GET['descargar']]);
        $v = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$v) {
            http_response_code(404);
            exit('Versión no encontrada.');
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="creditos' .
            ($v['Revision'] !== null ? '_revision' . (int)$v['Revision'] : '_borrador' . (int)$v['VersionId']) . '.json"');
        echo $v['Contenido'];
        exit();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hv_csrf_valido($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            exit('Solicitud no válida. Recarga la página.');
        }
        $accion = $_POST['accion'] ?? '';
        $comentario = cred_texto($_POST['comentario'] ?? '', 255);

        if ($accion === 'restaurar') {
            $stmt = $conn->prepare("SELECT Contenido, Revision, VersionId FROM EstCreditosVersiones WHERE VersionId = ?");
            $stmt->execute([(int)($_POST['version'] ?? 0)]);
            $v = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($v) {
                $origen = $v['Revision'] !== null ? 'revisión ' . (int)$v['Revision'] : 'borrador ' . (int)$v['VersionId'];
                $stmt = $conn->prepare("
                    INSERT INTO EstCreditosVersiones (Publicada, Contenido, Comentario, UserId) VALUES (0, ?, ?, ?)
                ");
                $stmt->execute([$v['Contenido'], 'Restaurado de la ' . $origen, $userId]);
                est_bitacora($conn, $userId, 'restaurar_creditos', 'creditos', $v['VersionId'], $origen);
            }
            header('Location: admin_creditos.php?aviso=restaurado');
            exit();
        }

        if ($accion === 'guardar' || $accion === 'publicar') {
            $recibido = json_decode((string)($_POST['contenido'] ?? ''), true);
            [$creditos, $errores] = cred_normalizar($recibido);
            if ($errores) {
                $contenidoEnviado = is_array($recibido) ? $recibido : null;
            } elseif ($accion === 'guardar') {
                $creditos['revision'] = 0;   // un borrador no tiene revisión: se asigna al publicar
                $stmt = $conn->prepare("
                    INSERT INTO EstCreditosVersiones (Publicada, Contenido, Comentario, UserId) VALUES (0, ?, ?, ?)
                ");
                $stmt->execute([cred_json($creditos), $comentario ?: null, $userId]);
                est_bitacora($conn, $userId, 'guardar_creditos', 'creditos', $conn->lastInsertId(), $comentario);
                header('Location: admin_creditos.php?aviso=guardado');
                exit();
            } else {
                // La revisión nueva supera a la publicada aquí y a la del archivo del servidor
                $conn->beginTransaction();
                $maxima = (int)$conn->query("SELECT COALESCE(MAX(Revision), 0) FROM EstCreditosVersiones FOR UPDATE")->fetchColumn();
                $archivo = cred_leer_archivo();
                $revision = max($maxima, (int)($archivo['revision'] ?? 0)) + 1;
                $creditos['revision'] = $revision;
                $json = cred_json($creditos);
                $stmt = $conn->prepare("
                    INSERT INTO EstCreditosVersiones (Publicada, Revision, Contenido, Comentario, UserId) VALUES (1, ?, ?, ?, ?)
                ");
                $stmt->execute([$revision, $json, $comentario ?: null, $userId]);
                $versionId = (int)$conn->lastInsertId();
                $conn->commit();

                $fallo = cred_escribir_archivo($json);
                est_bitacora($conn, $userId, 'publicar_creditos', 'creditos', $versionId,
                    "Revisión $revision" . ($fallo ? " (sin escribir el archivo: $fallo)" : '') . ($comentario ? " · $comentario" : ''));
                if ($fallo) {
                    error_log('[admin_creditos] ' . $fallo);
                    header('Location: admin_creditos.php?aviso=sin_archivo&version=' . $versionId);
                } else {
                    header('Location: admin_creditos.php?aviso=publicado&revision=' . $revision);
                }
                exit();
            }
        } else {
            http_response_code(403);
            exit('Acción no permitida.');
        }
    }

    // Lo que se edita: lo enviado (si falló la validación), la última versión guardada o el archivo publicado
    $ultima = $conn->query("
        SELECT v.VersionId, v.Publicada, v.Revision, v.Contenido, v.Fecha, u.Username
        FROM EstCreditosVersiones v LEFT JOIN Users u ON u.UserId = v.UserId
        ORDER BY v.VersionId DESC LIMIT 1
    ")->fetch(PDO::FETCH_ASSOC) ?: null;
    $archivo = cred_leer_archivo();
    $ultimaPublicada = (int)$conn->query("SELECT COALESCE(MAX(Revision), 0) FROM EstCreditosVersiones")->fetchColumn();

    if ($contenidoEnviado !== null) {
        $editar = $contenidoEnviado;
        $origenEditor = 'Los cambios que enviaste (no se guardaron).';
    } elseif ($ultima) {
        $editar = json_decode($ultima['Contenido'], true) ?: [];
        $origenEditor = ($ultima['Publicada'] ? 'Revisión ' . (int)$ultima['Revision'] . ' publicada' : 'Borrador guardado')
            . ' el ' . date('d/m/Y H:i', strtotime($ultima['Fecha'])) . ($ultima['Username'] ? ' por ' . $ultima['Username'] : '') . '.';
    } elseif ($archivo) {
        $editar = $archivo;
        $origenEditor = 'Archivo publicado en el servidor (builds/creditos.json, revisión ' . (int)($archivo['revision'] ?? 0) . '). Aún no hay versiones guardadas aquí.';
    } else {
        $editar = ['titulo' => 'Hospital Virtual FacMed', 'secciones' => []];
        $origenEditor = 'No hay créditos guardados ni publicados: empieza desde cero.';
    }

    // Los minijuegos dados de alta en EstRetos que faltan se agregan a cada sección de minijuegos
    $minijuegosBd = cred_minijuegos_bd($conn);
    $nuevos = [];
    foreach (($editar['secciones'] ?? []) as $i => $s) {
        if (($s['tipo'] ?? '') !== 'minijuegos') {
            continue;
        }
        $presentes = [];
        foreach (($s['minijuegos'] ?? []) as $m) {
            $presentes[(string)($m['reto'] ?? '')] = true;
        }
        foreach ($minijuegosBd as $reto => $info) {
            if (!isset($presentes[$reto])) {
                $editar['secciones'][$i]['minijuegos'][] = [
                    'reto' => (string)$reto, 'nombre' => $info['nombre'], 'sistema' => $info['sistema'], 'autores' => [],
                ];
                $nuevos[] = (string)$reto;
            }
        }
    }

    $historial = $conn->query("
        SELECT v.VersionId, v.Publicada, v.Revision, v.Comentario, v.Fecha, LENGTH(v.Contenido) AS Bytes, u.Username
        FROM EstCreditosVersiones v LEFT JOIN Users u ON u.UserId = v.UserId
        ORDER BY v.VersionId DESC LIMIT 50
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log('[admin_creditos] ' . $e->getMessage());
    http_response_code(500);
    exit('No se pudieron cargar los créditos. Inténtalo más tarde.');
}

$csrf = h(hv_token_csrf());
$aviso = (string)($_GET['aviso'] ?? '');
$datosEditor = [
    'creditos'   => $editar,
    'tipos'      => CRED_TIPOS,
    'glifos'     => CRED_GLIFOS,
    'enBd'       => array_keys($minijuegosBd),
    'nuevos'     => $nuevos,
];

require_once __DIR__ . '/plantilla.php';
hv_encabezado('Créditos del juego', 'admin');
hv_cabecera('Créditos del juego', 'Edita las autoridades, el equipo y los autores; al publicar, el juego toma los créditos nuevos sin instalar otra versión.', 'bi-stars');
?>
<style>
    .cred-revisar { background: #fff6dc; border: 1px solid #f5b93e; }
    .hv-barra-creditos { position: sticky; bottom: 12px; z-index: 5; box-shadow: 0 6px 24px rgba(43, 34, 61, .18); }
</style>
<main class="container position-relative">
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
        <a class="btn btn-light btn-sm shadow-sm" href="administracion.php"><i class="bi bi-arrow-left me-1"></i>Volver a Administración</a>
        <span class="hv-chip">Última revisión publicada: <?php echo $ultimaPublicada ?: '—'; ?></span>
        <span class="hv-chip hv-chip-turquesa">Archivo en el servidor: <?php echo $archivo ? 'revisión ' . (int)($archivo['revision'] ?? 0) : 'no existe'; ?></span>
    </div>

    <?php if ($aviso === 'guardado'): ?>
        <div class="alert alert-success">Borrador guardado. El juego no lo verá hasta que lo publiques.</div>
    <?php elseif ($aviso === 'publicado'): ?>
        <div class="alert alert-success">Créditos publicados como revisión <?php echo (int)($_GET['revision'] ?? 0); ?>. Los jugadores los verán la próxima vez que abran los créditos.</div>
    <?php elseif ($aviso === 'restaurado'): ?>
        <div class="alert alert-info">Versión restaurada como borrador. Revísala y publícala si quieres que llegue al juego.</div>
    <?php elseif ($aviso === 'sin_archivo'): ?>
        <div class="alert alert-warning">
            La versión se guardó como publicada, pero el servidor no permitió escribir <code>builds/creditos.json</code>.
            Dale permiso 666 a ese archivo en FileZilla y vuelve a publicar, o
            <a href="admin_creditos.php?descargar=<?php echo (int)($_GET['version'] ?? 0); ?>">descarga el JSON</a> y súbelo a mano a <code>builds/</code>.
        </div>
    <?php endif; ?>
    <?php if ($errores): ?>
        <div class="alert alert-danger">
            <div class="fw-bold mb-1">No se guardó: corrige lo siguiente.</div>
            <ul class="mb-0"><?php foreach ($errores as $e): ?><li><?php echo h($e); ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <p class="text-muted small mb-3"><i class="bi bi-info-circle me-1"></i>Editando: <?php echo h($origenEditor); ?>
        Los autores de los casos clínicos los calcula el juego a partir de cada expediente; en «Casos clínicos» solo se agregan nombres extra por departamento.</p>

    <div id="editor-creditos" class="mb-4"></div>

    <form method="POST" id="form-creditos" class="hv-tarjeta p-3 mb-4 hv-barra-creditos">
        <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
        <input type="hidden" name="contenido" id="campo-contenido">
        <div class="row g-2 align-items-center">
            <div class="col-md">
                <input type="text" class="form-control" name="comentario" maxlength="255" placeholder="Comentario (opcional): qué cambiaste">
            </div>
            <div class="col-md-auto d-flex gap-2">
                <button type="button" class="btn btn-outline-secondary" id="btn-vista-previa"><i class="bi bi-eye me-1"></i>Vista previa</button>
                <button type="submit" class="btn btn-outline-primary" name="accion" value="guardar"><i class="bi bi-save me-1"></i>Guardar borrador</button>
                <button type="submit" class="btn btn-primary" name="accion" value="publicar"><i class="bi bi-send me-1"></i>Publicar en el juego</button>
            </div>
        </div>
        <div class="small text-muted mt-2" id="estado-cambios"></div>
    </form>

    <section class="hv-tarjeta p-3 mb-4 d-none" id="vista-previa"></section>

    <section class="hv-tarjeta mb-4">
        <div class="p-3 pb-0"><h2 class="h5 mb-0"><i class="bi bi-clock-history me-1"></i>Historial</h2></div>
        <?php if (!$historial): ?>
            <div class="hv-vacio"><i class="bi bi-clock-history"></i><div class="fw-bold">Aún no hay versiones guardadas.</div></div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle hv-tabla">
                    <thead><tr><th>Fecha</th><th>Quién</th><th>Estado</th><th>Comentario</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($historial as $v): ?>
                            <tr>
                                <td class="text-muted small"><?php echo h(date('d/m/Y H:i', strtotime($v['Fecha']))); ?></td>
                                <td><?php echo h($v['Username'] ?? '(cuenta eliminada)'); ?></td>
                                <td>
                                    <?php if ((int)$v['Publicada']): ?>
                                        <span class="hv-chip hv-chip-turquesa">Revisión <?php echo (int)$v['Revision']; ?></span>
                                    <?php else: ?>
                                        <span class="hv-chip">Borrador</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-break"><?php echo h($v['Comentario']); ?></td>
                                <td class="text-end text-nowrap">
                                    <a class="btn btn-outline-secondary btn-sm" href="admin_creditos.php?descargar=<?php echo (int)$v['VersionId']; ?>" title="Descargar JSON"><i class="bi bi-download"></i></a>
                                    <form method="POST" class="d-inline form-restaurar">
                                        <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
                                        <input type="hidden" name="accion" value="restaurar">
                                        <input type="hidden" name="version" value="<?php echo (int)$v['VersionId']; ?>">
                                        <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-counterclockwise me-1"></i>Restaurar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>
<script>
window.HV_CREDITOS = <?php echo json_encode($datosEditor, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
</script>
<script src="assets/js/admin_creditos.js?v=<?php echo h(HV_VERSION_ESTILOS); ?>"></script>
<?php hv_pie(); ?>
</body>
</html>
