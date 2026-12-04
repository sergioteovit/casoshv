<?php
// Lugar del jugador en las tablas de posiciones, para el juego (acción mi_posicion de auth_api.php).
// Usa el mismo orden y los mismos filtros que posiciones.php: solo cuentan los alumnos públicos.
// Si el jugador está oculto, excluido o no es alumno, se calcula el lugar que tendría entre ellos.
// No devuelve nombres de otros jugadores ni títulos de casos.

require_once __DIR__ . '/estadisticas_comun.php';

/** Lugar del jugador en una lista ya ordenada (la de los públicos más él). */
function pos_lugar_en_lista(array $filas, string $userId): array
{
    $publicos = 0;
    $lugar = null;
    $puntos = 0;
    $puntosArriba = null;
    $anterior = null;   // último público antes del jugador
    foreach ($filas as $f) {
        if ($f['UserId'] === $userId) {
            $lugar = $publicos + 1;
            $puntos = (int)$f['puntos'];
            $puntosArriba = $anterior !== null ? (int)$anterior['puntos'] : null;
            continue;
        }
        if ((int)$f['publico'] === 1) {
            $publicos++;
            if ($lugar === null) {
                $anterior = $f;
            }
        }
    }
    return [
        'lugar'        => $lugar ?? 0,                 // 0: aún sin puntos en esta tabla
        'puntos'       => $puntos,
        'total'        => $publicos + ($lugar !== null ? 1 : 0),
        'puntosArriba' => $puntosArriba ?? 0,          // puntos del lugar anterior (0 si es el primero)
    ];
}

function pos_mi_posicion(PDO $conn, string $userId): array
{
    $stmt = $conn->prepare("
        SELECT r.RoleName,
               COALESCE(pf.MostrarEnPosiciones, 1) AS Mostrar,
               COALESCE(pf.ExcluirDePosiciones, 0) AS Excluir
        FROM Users u
        JOIN Roles r ON r.RoleId = u.RoleId
        LEFT JOIN EstPerfiles pf ON pf.UserId = u.UserId
        WHERE u.UserId = ?
    ");
    $stmt->execute([$userId]);
    $perfil = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$perfil) {
        return ['success' => false, 'error' => 'Cuenta no encontrada.'];
    }

    $motivo = null;
    if ($perfil['RoleName'] !== 'Player') {
        $motivo = 'rol';
    } elseif ((int)$perfil['Excluir'] === 1) {
        $motivo = 'excluido';
    } elseif ((int)$perfil['Mostrar'] === 0) {
        $motivo = 'oculto';
    }

    // Los públicos más el jugador, en el orden de posiciones.php
    $publico = "(ro.RoleName = 'Player' AND COALESCE(pf.MostrarEnPosiciones, 1) = 1 AND COALESCE(pf.ExcluirDePosiciones, 0) = 0)";
    $unir = "
        JOIN Users u ON u.UserId = %s
        JOIN Roles ro ON ro.RoleId = u.RoleId
        LEFT JOIN EstPerfiles pf ON pf.UserId = u.UserId
    ";

    $stmt = $conn->prepare("
        SELECT s.UserId, s.TotalPuntos AS puntos, $publico AS publico
        FROM EstResumenJugador s
        " . sprintf($unir, 's.UserId') . "
        WHERE s.TotalPuntos > 0 AND ($publico OR s.UserId = :yo)
        ORDER BY s.TotalPuntos DESC, s.TotalEstrellas DESC, s.PuntajeAlcanzadoEn ASC, u.Username
    ");
    $stmt->execute([':yo' => $userId]);
    $general = pos_lugar_en_lista($stmt->fetchAll(PDO::FETCH_ASSOC), $userId);

    $stmt = $conn->prepare("
        SELECT m.UserId, SUM(m.PuntosGanados) AS puntos, $publico AS publico
        FROM EstMejoras m
        " . sprintf($unir, 'm.UserId') . "
        WHERE m.Fecha >= DATE_FORMAT(NOW(), '%Y-%m-01') AND ($publico OR m.UserId = :yo)
        GROUP BY m.UserId, u.Username, publico
        HAVING puntos > 0
        ORDER BY puntos DESC, COUNT(DISTINCT m.IdReto) DESC, MAX(m.Fecha) ASC, u.Username
    ");
    $stmt->execute([':yo' => $userId]);
    $mes = pos_lugar_en_lista($stmt->fetchAll(PDO::FETCH_ASSOC), $userId);

    // Por sistema: los mismos desempates que la portada (estrellas y la mejora más antigua)
    $porSistema = [];
    $stmt = $conn->prepare("
        SELECT t.Sistema, r.UserId,
               SUM(r.MejorPuntaje) AS puntos,
               SUM(r.MejorEstrellas) AS estrellas,
               (SELECT MAX(m.Fecha)
                FROM EstMejoras m
                JOIN EstRetos t2 ON t2.IdReto = m.IdReto
                WHERE m.UserId = r.UserId AND t2.Sistema = t.Sistema) AS ultimaMejora,
               $publico AS publico
        FROM EstResultadosReto r
        JOIN EstRetos t ON t.IdReto = r.IdReto
        " . sprintf($unir, 'r.UserId') . "
        WHERE t.Activo = 1 AND t.Sistema IS NOT NULL AND ($publico OR r.UserId = :yo)
        GROUP BY t.Sistema, r.UserId, u.Username, publico
        HAVING puntos > 0
        ORDER BY t.Sistema, puntos DESC, estrellas DESC, ultimaMejora ASC, u.Username
    ");
    $stmt->execute([':yo' => $userId]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $f) {
        $porSistema[$f['Sistema']][] = $f;
    }

    $sistemas = [];
    foreach ($conn->query("SELECT DISTINCT Sistema FROM EstRetos WHERE Activo = 1 AND Sistema IS NOT NULL ORDER BY Sistema")
             ->fetchAll(PDO::FETCH_COLUMN) as $clave) {
        $sistemas[] = ['clave' => $clave, 'nombre' => est_nombre_sistema($clave)]
            + pos_lugar_en_lista($porSistema[$clave] ?? [], $userId);
    }

    return [
        'success'  => true,
        'publico'  => $motivo === null,
        'motivo'   => $motivo,               // null, 'oculto', 'excluido' o 'rol'
        'puedeCambiar' => $motivo === null || $motivo === 'oculto',
        'general'  => $general,
        'mes'      => $mes,
        'sistemas' => $sistemas,
    ];
}
