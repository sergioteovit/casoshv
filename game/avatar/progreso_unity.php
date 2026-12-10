<?php
declare(strict_types=1);

function avatar_modelo_cliente($progress): string
{
    $modelo = json_decode((string)$progress)->gender ?? '';
    return in_array($modelo, ['Masculino', 'Femenino', 'Neutro'], true) ? $modelo : '';
}

// Se invoca dentro de la transacción del guardado. El valor de la sesión
// recuerda lo que vio Unity, incluso si el jugador cambió su modelo en la web.
function avatar_conservar_modelo(PDO $conn, string $userId, string $token, string $progress): bool
{
    $hash = hash('sha256', $token);
    $leer = $conn->prepare('SELECT UltimoModeloCliente FROM EstSesionesJuego
        WHERE TokenHash = ? AND UserId = ? FOR UPDATE');
    $leer->execute([$hash, $userId]);
    $anterior = $leer->fetchColumn();
    $recibido = avatar_modelo_cliente($progress);
    if ($anterior === false || $recibido === '') {
        return true;
    }
    $guardar = $conn->prepare('UPDATE EstSesionesJuego SET UltimoModeloCliente = ?
        WHERE TokenHash = ? AND UserId = ?');
    $guardar->execute([$recibido, $hash, $userId]);
    // Un token anterior a la migración aprende su referencia en el primer guardado.
    return $anterior === null || $anterior === $recibido;
}

// Opciones para volver a escribir el JSON de la partida sin cambiar su contenido.
const AVATAR_JSON = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION;

// Huella de Progress.avatar.apariencia (sin el número de versión y sin importar el orden de las claves);
// cadena vacía si la partida no tiene apariencia.
function avatar_apariencia_huella($progress): string
{
    $datos = json_decode((string)$progress, true);
    $apariencia = is_array($datos) ? ($datos['avatar']['apariencia'] ?? null) : null;
    if (!is_array($apariencia)) {
        return '';
    }
    unset($apariencia['version']);
    ksort($apariencia);
    return hash('sha256', json_encode($apariencia, AVATAR_JSON));
}

// Al iniciar sesión el juego carga la apariencia guardada: se recuerda cuál vio. Sin la columna (antes de
// ejecutar sql/014) no hace nada.
function avatar_recordar_apariencia(PDO $conn, string $tokenHash, $progress): void
{
    try {
        $huella = avatar_apariencia_huella($progress);
        $stmt = $conn->prepare('UPDATE EstSesionesJuego SET UltimaAparienciaCliente = ? WHERE TokenHash = ?');
        $stmt->execute([$huella !== '' ? $huella : null, $tokenHash]);
    } catch (Throwable $e) {
        error_log('[avatar] Recordar apariencia: ' . $e->getMessage());
    }
}

// Como con el modelo: si el juego envía la misma apariencia que vio la última vez, el jugador no la cambió en
// el juego y se conserva la del servidor (que pudo cambiar en el vestidor web). Si la cambió en el juego, gana
// la del juego. Dentro de la transacción del guardado; ante cualquier falla se guarda lo que envía el juego.
function avatar_conservar_apariencia(PDO $conn, string $userId, string $token, string $progress): bool
{
    try {
        $hash = hash('sha256', $token);
        $leer = $conn->prepare('SELECT UltimaAparienciaCliente FROM EstSesionesJuego
            WHERE TokenHash = ? AND UserId = ? FOR UPDATE');
        $leer->execute([$hash, $userId]);
        $anterior = $leer->fetchColumn();
        $recibido = avatar_apariencia_huella($progress);
        if ($anterior === false || $recibido === '') {
            return false;
        }
        $guardar = $conn->prepare('UPDATE EstSesionesJuego SET UltimaAparienciaCliente = ?
            WHERE TokenHash = ? AND UserId = ?');
        $guardar->execute([$recibido, $hash, $userId]);
        return $anterior !== null && $anterior === $recibido;
    } catch (Throwable $e) {
        error_log('[avatar] Conservar apariencia: ' . $e->getMessage());
        return false;
    }
}

// Copia en el Progress que envía el juego la apariencia guardada en el servidor (si la hay).
// Devuelve el Progress recibido sin cambios si alguno de los dos no se puede leer.
function avatar_progreso_con_apariencia_del_servidor(PDO $conn, string $userId, string $progress): string
{
    $leer = $conn->prepare('SELECT Progress FROM PlayerData WHERE UserId = ? FOR UPDATE');
    $leer->execute([$userId]);
    $actual = json_decode((string)$leer->fetchColumn());
    $recibido = json_decode($progress);
    if (!is_object($actual) || !is_object($recibido) || !isset($actual->avatar->apariencia)
        || !isset($recibido->avatar) || !is_object($recibido->avatar)) {
        return $progress;
    }
    $recibido->avatar->apariencia = $actual->avatar->apariencia;
    $json = json_encode($recibido, AVATAR_JSON);
    return $json === false ? $progress : $json;
}
