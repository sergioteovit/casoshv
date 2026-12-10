<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/seguridad.php';
hv_iniciar_sesion();
header('Cache-Control: no-store');

$userId = $_SESSION['UserId'] ?? null;
if (!is_string($userId) || $userId === '') {
    header('Location: ../acceso.php');
    exit;
}

require_once dirname(__DIR__) . '/config_bd.php';
require_once __DIR__ . '/progreso_unity.php';

// Opciones del juego (mismas claves que PlayerData.Progress.avatar.apariencia) y objetos coleccionables.
$catalogoAvatar = require __DIR__ . '/catalogo_avatar.php';
$campos = $catalogoAvatar['campos'];
$objetos = require dirname(__DIR__) . '/catalogo_objetos_avatar.php';
$modelos = ['Masculino' => 'Masculino', 'Femenino' => 'Femenino', 'Neutro' => 'Neutro'];
// Versión de los modelos 3D (subirla al volver a exportar los GLB de modelos3d/).
const AVATAR_MODELOS_VERSION = '2';

$avatar = array_map(fn($c) => $c['predeterminado'], $campos);
$obtenidos = [];
$mensaje = '';
$error = '';
$esPost = $_SERVER['REQUEST_METHOD'] === 'POST';

if ($esPost && !hv_csrf_valido($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('La sesión del formulario caducó. Recarga la página e inténtalo de nuevo.');
}

// Una opción con objeto solo se puede elegir si el jugador ya lo obtuvo en el juego.
function avatar_disponible(array $opcion, array $obtenidos): bool
{
    return !isset($opcion['objeto']) || isset($obtenidos[$opcion['objeto']]);
}

try {
    $conn = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_FOUND_ROWS => true,
    ]);
    $stmt = $conn->prepare('SELECT u.Username, a.Configuracion, p.Progress, p.UserId AS ConPartida
        FROM Users u LEFT JOIN WebAvatares a ON a.UserId = u.UserId
        LEFT JOIN PlayerData p ON p.UserId = u.UserId WHERE u.UserId = ?');
    $stmt->execute([$userId]);
    $perfil = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$perfil) {
        header('Location: ../logout.php');
        exit;
    }

    $progreso = json_decode($perfil['Progress'] ?? '', true);
    $progreso = is_array($progreso) ? $progreso : [];
    foreach (($progreso['avatar']['objetos'] ?? []) as $o) {
        if (is_array($o) && !empty($o['obtenido']) && is_string($o['id'] ?? null)) {
            $obtenidos[$o['id']] = true;
        }
    }

    // La apariencia es la de la partida (la comparte el juego). Si la partida aún no la tiene, se usa la que
    // se guardó antes en el vestidor web (tabla WebAvatares).
    $origen = $progreso['avatar']['apariencia'] ?? null;
    if (!is_array($origen)) {
        $origen = json_decode($perfil['Configuracion'] ?? '', true);
        if (is_array($origen) && isset($origen['accesorio'])) {
            if ($origen['accesorio'] === 'lentes') $origen['rostro'] = 'lentes';
            if ($origen['accesorio'] === 'estetoscopio') $origen['cuello'] = 'estetoscopio';
        }
    }
    foreach ($campos as $campo => $datos) {
        $valor = is_array($origen) ? ($origen[$campo] ?? null) : null;
        if (is_string($valor) && isset($datos['opciones'][$valor]) && avatar_disponible($datos['opciones'][$valor], $obtenidos)) {
            $avatar[$campo] = $valor;
        }
    }
    $modelo = $progreso['gender'] ?? null;
    // Una partida antigua se previsualiza como neutra hasta elegir un modelo.
    $avatar['modelo'] = is_string($modelo) && isset($modelos[$modelo]) ? $modelo : '';
    $guardado = $avatar;

    if ($esPost) {
        $valor = $_POST['modelo'] ?? null;
        if ($valor !== null && (!is_string($valor) || !isset($modelos[$valor]))) {
            $error = 'Revisa las opciones seleccionadas e inténtalo de nuevo.';
        } elseif ($valor !== null) {
            $avatar['modelo'] = $valor;
        }
        foreach ($campos as $campo => $datos) {
            $valor = $_POST[$campo] ?? null;
            if (!is_string($valor) || !isset($datos['opciones'][$valor])) {
                $error = 'Revisa las opciones seleccionadas e inténtalo de nuevo.';
                continue;
            }
            if (!avatar_disponible($datos['opciones'][$valor], $obtenidos)) {
                $error = 'Ese aditamento todavía no está en tu maletín: gánalo en el juego.';
                continue;
            }
            $avatar[$campo] = $valor;
        }
        if ($error === '') {
            $apariencia = $avatar;
            unset($apariencia['modelo']);
            $conn->beginTransaction();
            if ($perfil['ConPartida'] !== null) {
                // Se reescribe la partida leyéndola dentro de la transacción: solo cambian gender (si el jugador
                // eligió otro modelo) y avatar.apariencia; los objetos y lo demás quedan igual.
                $leer = $conn->prepare('SELECT Progress FROM PlayerData WHERE UserId = ? FOR UPDATE');
                $leer->execute([$userId]);
                $texto = (string)$leer->fetchColumn();
                $partida = $texto === '' ? new stdClass() : json_decode($texto);
                if (!is_object($partida)) {
                    $conn->rollBack();
                    $error = 'No se pudo actualizar la partida. Comprueba el progreso de esta cuenta.';
                } else {
                    // Comparar con lo que se mostró al abrir el formulario, no con una
                    // selección más reciente de otra pestaña o plataforma.
                    if ($avatar['modelo'] !== '' && $avatar['modelo'] !== ($_POST['modelo_inicial'] ?? '')) {
                        $partida->gender = $avatar['modelo'];
                    }
                    if (!isset($partida->avatar) || !is_object($partida->avatar)) {
                        $partida->avatar = (object)['version' => 1, 'apariencia' => new stdClass(), 'objetos' => []];
                    }
                    if (empty($partida->avatar->version)) {
                        $partida->avatar->version = 1;
                    }
                    if (!isset($partida->avatar->apariencia) || !is_object($partida->avatar->apariencia)) {
                        $partida->avatar->apariencia = new stdClass();
                    }
                    if (empty($partida->avatar->apariencia->version)) {
                        $partida->avatar->apariencia->version = 1;
                    }
                    foreach ($apariencia as $campo => $valor) {
                        $partida->avatar->apariencia->$campo = $valor;
                    }
                    $stmt = $conn->prepare('UPDATE PlayerData SET Progress = ? WHERE UserId = ?');
                    $stmt->execute([json_encode($partida, AVATAR_JSON | JSON_THROW_ON_ERROR), $userId]);
                }
            }
            if ($error === '') {
                // Copia en WebAvatares para las cuentas que aún no tienen partida.
                $stmt = $conn->prepare('INSERT INTO WebAvatares (UserId, Configuracion) VALUES (?, ?)
                    ON DUPLICATE KEY UPDATE Configuracion = VALUES(Configuracion)');
                $stmt->execute([$userId, json_encode($apariencia, JSON_THROW_ON_ERROR)]);
                $conn->commit();
                $_SESSION['avatar_guardado'] = true;
                header('Location: ./', true, 303);
                exit;
            }
        }
        http_response_code(422);
    } elseif (!empty($_SESSION['avatar_guardado'])) {
        unset($_SESSION['avatar_guardado']);
        $mensaje = 'Avatar guardado. En el juego lo verás la próxima vez que inicies sesión.';
    }
} catch (Throwable $e) {
    if (isset($conn) && $conn->inTransaction()) $conn->rollBack();
    error_log('[avatar web] Error: ' . $e->getMessage());
    http_response_code(503);
    if (!isset($perfil) || !$perfil) {
        exit('El editor de avatar no está disponible temporalmente.');
    }
    $error = 'No se pudo guardar el avatar. Inténtalo de nuevo.';
}

function avatar_html(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
// Aditamentos que se ven en el avatar (los demás objetos solo van al maletín).
$conObjeto = [];
foreach ($campos as $datos) {
    foreach ($datos['opciones'] as $opcion) {
        if (isset($opcion['objeto'])) $conObjeto[$opcion['objeto']] = true;
    }
}
$enMaletin = count(array_intersect_key($conObjeto, $obtenidos));
require_once dirname(__DIR__) . '/plantilla.php';
ob_start();
hv_encabezado('Vestidor de avatar', 'avance');
$encabezado = ob_get_clean();
// Los enlaces del portal son relativos al directorio game/.
echo str_replace('<head>', '<head><base href="../"><link rel="stylesheet" href="avatar/avatar.css?v=' . HV_VERSION_ESTILOS . '">', $encabezado);
$grupos = $catalogoAvatar['grupos'];
array_unshift($grupos['Apariencia'], 'modelo');
?>
<main class="container vestidor py-4">
    <a href="mi_avance.php" class="small"><i class="bi bi-chevron-left"></i> Mi avance</a>
    <h1 class="mt-2 mb-4">Vestidor de avatar</h1>
    <div class="row g-4">
        <div class="col-lg-7 escenario-col">
            <figure class="escenario">
                <figcaption><i class="bi bi-person-circle"></i> <?= avatar_html($perfil['Username']) ?></figcaption>
                <div id="estudio" data-modelos="avatar/modelos3d/" data-version="<?= AVATAR_MODELOS_VERSION ?>">
                    <canvas id="retrato" width="660" height="660" role="img" aria-label="Retrato del avatar"></canvas>
                </div>
                <p id="cargando" class="cargando" role="status" hidden><span class="spinner-border spinner-border-sm"></span> Cargando el avatar…</p>
                <div class="camara" id="camara" hidden>
                    <button type="button" data-vista="izquierda" aria-label="Girar a la izquierda">↶</button>
                    <button type="button" data-vista="zoom">Ver rostro</button>
                    <button type="button" data-vista="derecha" aria-label="Girar a la derecha">↷</button>
                </div>
            </figure>
            <div id="ensayo" class="ensayo" hidden>
                <label for="movimiento">Probar movimiento</label>
                <select id="movimiento" class="form-select form-select-sm">
                    <option value="reposo">En reposo</option>
                    <option value="caminar">Caminar</option>
                    <option value="correr">Correr</option>
                    <option value="saltar">Saltar</option>
                    <option value="bailar">Bailar</option>
                    <option value="celebrar">Celebrar</option>
                </select>
                <button type="button" id="pausa" class="btn btn-outline-secondary btn-sm" disabled>Pausar</button>
            </div>
        </div>
        <div class="col-lg-5">
            <form id="configuracion" method="post" action="avatar/" data-guardado="<?= avatar_html(json_encode($guardado)) ?>">
                <input type="hidden" name="csrf_token" value="<?= avatar_html(hv_token_csrf()) ?>">
                <input type="hidden" name="modelo_inicial" value="<?= avatar_html($guardado['modelo']) ?>">
                <div class="secciones" hidden>
                <?php foreach ($grupos as $titulo => $lista): ?>
                    <button type="button" data-seccion="<?= $titulo ?>" aria-controls="grupo-<?= $titulo ?>"><?= $titulo ?></button>
                <?php endforeach; ?>
                </div>
                <?php foreach ($grupos as $titulo => $lista): ?>
                <section id="grupo-<?= $titulo ?>" data-grupo="<?= $titulo ?>">
                    <h2 class="h5"><?= $titulo ?></h2>
                    <?php if ($titulo === 'Aditamentos'): ?>
                    <p class="maletin"><i class="bi bi-briefcase"></i> Tienes <?= $enMaletin ?> de <?= count($conObjeto) ?> aditamentos. Los demás se ganan en el juego: en retos, casos clínicos y recorriendo el hospital.</p>
                    <?php endif; ?>
                    <?php foreach ($lista as $campo): ?>
                    <fieldset>
                    <?php if ($campo === 'modelo'): ?>
                        <legend>Modelo de avatar</legend>
                        <div class="opciones">
                        <?php foreach ($modelos as $clave => $texto): ?>
                            <label>
                                <input type="radio" name="modelo" value="<?= $clave ?>" <?= $avatar['modelo'] === $clave ? 'checked' : '' ?>>
                                <span><img src="avatar/modelos/<?= $clave ?>.png" width="70" height="70" alt=""><?= $texto ?></span>
                            </label>
                        <?php endforeach; ?>
                        </div>
                        <?php if ($avatar['modelo'] === ''): ?>
                        <small>Vista previa neutra. Elige un modelo para guardarlo en tu partida.</small>
                        <?php endif; ?>
                    <?php else: ?>
                        <legend><?= avatar_html($campos[$campo]['titulo']) ?></legend>
                        <div class="opciones">
                        <?php foreach ($campos[$campo]['opciones'] as $clave => $opcion):
                            $libre = avatar_disponible($opcion, $obtenidos);
                            $pista = isset($opcion['objeto']) ? ($objetos[$opcion['objeto']]['pista'] ?? '') : ''; ?>
                            <label<?= $libre ? '' : ' class="bloqueada" title="' . avatar_html('Por encontrar: ' . $pista) . '"' ?>>
                                <input type="radio" name="<?= $campo ?>" value="<?= $clave ?>" <?= $avatar[$campo] === $clave ? 'checked' : '' ?> <?= $libre ? '' : 'disabled' ?> required>
                                <span><?php if (isset($opcion['color'])): ?><b style="--muestra:<?= $opcion['color'] ?>"></b><?php endif; ?><?php if ($campo === 'piel'): ?><em class="visually-hidden"><?= avatar_html($opcion['nombre']) ?></em><?php else: ?><?= avatar_html($opcion['nombre']) ?><?php endif; ?><?php if (!$libre): ?> <i class="bi bi-lock-fill" aria-hidden="true"></i><em class="visually-hidden">, por encontrar: <?= avatar_html($pista) ?></em><?php endif; ?></span>
                            </label>
                        <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    </fieldset>
                    <?php endforeach; ?>
                </section>
                <?php endforeach; ?>
                <footer class="acciones">
                    <span id="estado" role="status"><?= avatar_html($mensaje) ?></span>
                    <?php if ($error): ?><p class="text-danger" role="alert"><?= avatar_html($error) ?></p><?php endif; ?>
                    <button class="btn btn-oro" type="submit">Guardar avatar</button>
                    <button id="restaurar" class="btn btn-link" type="button" hidden>Restaurar</button>
                </footer>
            </form>
        </div>
    </div>
</main>
<script type="importmap">{"imports": {"three": "./avatar/lib/three.module.min.js"}}</script>
<script src="avatar/avatar.js?v=<?= filemtime(__DIR__ . '/avatar.js') ?>" defer></script>
<script type="module" src="avatar/estudio.js?v=<?= filemtime(__DIR__ . '/estudio.js') ?>"></script>
<?php hv_pie(); ?>
</body></html>
