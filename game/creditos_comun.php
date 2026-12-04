<?php
// Créditos del juego: lectura, validación y publicación de builds/creditos.json.
// El formato es el que lee CreditsBuilder.cs en el juego (credits/Resources/creditos.json):
// { revision, titulo, subtitulo, apoyo, lugarFecha, secciones: [ { id, titulo, glifo, tipo, nota,
//   personas: [ {nombre, cargo, revisar} ], grupos: [ {titulo, personas} ],
//   minijuegos: [ {reto, nombre, sistema, autores: [persona]} ] } ] }

// Tipos de sección que entiende el juego
const CRED_TIPOS = [
    'autoridades' => 'Autoridades (nombre y cargo en dos columnas)',
    'equipo'      => 'Equipo (tarjetas con nombre y cargo)',
    'grupos'      => 'Grupos (tarjetas con lista de nombres)',
    'casos'       => 'Casos clínicos (autores automáticos + nombres extra por departamento)',
    'minijuegos'  => 'Minijuegos (autores de cada reto)',
];

// Glifos que existen en el juego (Assets/Scenes/Tema/Iconos/glifo_*.png)
const CRED_GLIFOS = [
    'arrow_back', 'arrow_forward', 'assignment', 'back_hand', 'backspace', 'biotech', 'bloodtype', 'body_system',
    'bolt', 'cardiology', 'chat', 'check', 'checkroom', 'chevron_left', 'chevron_right', 'close',
    'collections_bookmark', 'delete', 'dermatology', 'description', 'done_all', 'ecg_heart', 'edit', 'emoji_events',
    'endocrinology', 'error', 'expand_less', 'expand_more', 'eyeglasses', 'favorite', 'flashlight_on',
    'gastroenterology', 'gavel', 'group', 'health_and_safety', 'hearing', 'help', 'home', 'hourglass_top', 'info',
    'keyboard', 'leaderboard', 'lightbulb', 'lock', 'lock_open', 'logout', 'medical_mask', 'medical_services', 'menu',
    'mic', 'mic_off', 'military_tech', 'monitor_heart', 'music_note', 'nephrology', 'neurology', 'orthopedics',
    'pause', 'person', 'play_arrow', 'power_settings_new', 'psychology', 'pulmonology', 'quiz', 'refresh', 'replay',
    'save', 'schedule', 'school', 'science', 'search', 'send', 'sentiment_dissatisfied', 'sentiment_satisfied',
    'settings', 'shield', 'skip_next', 'spo2', 'star', 'stethoscope', 'straighten', 'style', 'swipe', 'target',
    'thermometer', 'thumb_up', 'timer', 'touch_app', 'trophy', 'tune', 'visibility', 'visibility_off', 'volume_off',
    'volume_up', 'warning', 'workspace_premium',
];

const CRED_TAMANO_MAXIMO = 300000;   // bytes del JSON

function cred_ruta_archivo()
{
    return dirname(__DIR__) . '/builds/creditos.json';
}

/** Lee builds/creditos.json; null si no existe o no es válido. */
function cred_leer_archivo()
{
    $ruta = cred_ruta_archivo();
    if (!is_file($ruta)) {
        return null;
    }
    $datos = json_decode((string)file_get_contents($ruta), true);
    return is_array($datos) ? $datos : null;
}

function cred_texto($valor, $maximo)
{
    if (!is_string($valor) && !is_numeric($valor)) {
        return '';
    }
    $t = trim(preg_replace('/\s+/u', ' ', (string)$valor));
    return mb_substr($t, 0, $maximo, 'UTF-8');
}

function cred_personas($lista, $ruta, &$errores)
{
    $salida = [];
    if (!is_array($lista)) {
        return $salida;
    }
    foreach ($lista as $p) {
        if (!is_array($p)) {
            continue;
        }
        $nombre = cred_texto($p['nombre'] ?? '', 150);
        if ($nombre === '') {
            continue;   // los renglones vacíos se descartan
        }
        $persona = ['nombre' => $nombre];
        $cargo = cred_texto($p['cargo'] ?? '', 200);
        if ($cargo !== '') {
            $persona['cargo'] = $cargo;
        }
        $revisar = cred_texto($p['revisar'] ?? '', 300);
        if ($revisar !== '') {
            $persona['revisar'] = $revisar;
        }
        $salida[] = $persona;
    }
    if (count($salida) > 400) {
        $errores[] = "$ruta: más de 400 personas.";
    }
    return $salida;
}

/**
 * Limpia y valida los créditos recibidos del editor. Devuelve [créditos, errores].
 * Solo conserva las claves que entiende el juego; los textos se recortan y los renglones vacíos se quitan.
 */
function cred_normalizar($datos)
{
    $errores = [];
    if (!is_array($datos)) {
        return [null, ['El contenido no es un objeto JSON.']];
    }

    $c = [
        'revision'   => max(0, (int)($datos['revision'] ?? 0)),
        'titulo'     => cred_texto($datos['titulo'] ?? '', 120),
        'subtitulo'  => cred_texto($datos['subtitulo'] ?? '', 120),
        'apoyo'      => cred_texto($datos['apoyo'] ?? '', 600),
        'lugarFecha' => cred_texto($datos['lugarFecha'] ?? '', 120),
        'secciones'  => [],
    ];
    if ($c['titulo'] === '') {
        $errores[] = 'Falta el título.';
    }

    $ids = [];
    foreach (($datos['secciones'] ?? []) as $i => $s) {
        if (!is_array($s)) {
            continue;
        }
        $titulo = cred_texto($s['titulo'] ?? '', 150);
        $numero = $i + 1;
        if ($titulo === '') {
            $errores[] = "La sección $numero no tiene título.";
            continue;
        }
        $tipo = (string)($s['tipo'] ?? '');
        if (!isset(CRED_TIPOS[$tipo])) {
            $errores[] = "Sección «{$titulo}»: tipo no válido.";
            continue;
        }
        $id = strtolower(preg_replace('/[^a-z0-9_]+/i', '_', cred_texto($s['id'] ?? '', 40)));
        $id = trim($id, '_');
        if ($id === '') {
            $id = 'seccion' . $numero;
        }
        while (isset($ids[$id])) {
            $id .= '_' . $numero;
        }
        $ids[$id] = true;

        $glifo = (string)($s['glifo'] ?? '');
        $seccion = [
            'id'     => $id,
            'titulo' => $titulo,
            'glifo'  => in_array($glifo, CRED_GLIFOS, true) ? $glifo : 'star',
            'tipo'   => $tipo,
        ];
        $nota = cred_texto($s['nota'] ?? '', 400);
        if ($nota !== '') {
            $seccion['nota'] = $nota;
        }

        if ($tipo === 'autoridades' || $tipo === 'equipo') {
            $seccion['personas'] = cred_personas($s['personas'] ?? [], "«{$titulo}»", $errores);
        } elseif ($tipo === 'grupos' || $tipo === 'casos') {
            $seccion['grupos'] = [];
            foreach (($s['grupos'] ?? []) as $g) {
                if (!is_array($g)) {
                    continue;
                }
                $tituloGrupo = cred_texto($g['titulo'] ?? '', 150);
                $personas = cred_personas($g['personas'] ?? [], "«{$titulo}» / «{$tituloGrupo}»", $errores);
                if ($tituloGrupo === '' && !$personas) {
                    continue;
                }
                if ($tituloGrupo === '') {
                    $errores[] = "Sección «{$titulo}»: hay un grupo con nombres pero sin título.";
                    continue;
                }
                $seccion['grupos'][] = ['titulo' => $tituloGrupo, 'personas' => $personas];
            }
        } elseif ($tipo === 'minijuegos') {
            $seccion['minijuegos'] = [];
            $retos = [];
            foreach (($s['minijuegos'] ?? []) as $m) {
                if (!is_array($m)) {
                    continue;
                }
                $reto = cred_texto($m['reto'] ?? '', 100);
                if ($reto === '' || isset($retos[$reto])) {
                    continue;
                }
                $retos[$reto] = true;
                $nombre = cred_texto($m['nombre'] ?? '', 120);
                $seccion['minijuegos'][] = [
                    'reto'    => $reto,
                    'nombre'  => $nombre !== '' ? $nombre : $reto,
                    'sistema' => cred_texto($m['sistema'] ?? '', 60),
                    'autores' => cred_personas($m['autores'] ?? [], "«{$reto}»", $errores),
                ];
            }
        }
        $c['secciones'][] = $seccion;
    }

    if (!$c['secciones']) {
        $errores[] = 'Los créditos necesitan al menos una sección.';
    }
    if (strlen(cred_json($c)) > CRED_TAMANO_MAXIMO) {
        $errores[] = 'Los créditos son demasiado grandes.';
    }
    return [$c, $errores];
}

/** JSON con el formato del juego (UTF-8 legible, saltos de línea LF). */
function cred_json($creditos)
{
    return json_encode($creditos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
}

/**
 * Escribe builds/creditos.json. Si la carpeta permite escribir, por un archivo temporal y rename
 * (el juego nunca descarga un archivo a medias); si no, directo sobre el archivo (requiere permiso 666).
 * Devuelve null si se escribió o el motivo del error.
 */
function cred_escribir_archivo($json)
{
    $ruta = cred_ruta_archivo();
    $carpeta = dirname($ruta);
    if (is_dir($carpeta) && is_writable($carpeta)) {
        $temporal = $carpeta . '/.creditos_' . bin2hex(random_bytes(6)) . '.tmp';
        if (@file_put_contents($temporal, $json, LOCK_EX) === strlen($json)) {
            @chmod($temporal, 0644);
            if (@rename($temporal, $ruta)) {
                return null;
            }
        }
        @unlink($temporal);
    }
    if (is_file($ruta) && is_writable($ruta)) {
        if (@file_put_contents($ruta, $json, LOCK_EX) === strlen($json)) {
            return null;
        }
        return 'No se pudo escribir builds/creditos.json.';
    }
    return 'El servidor no permite escribir builds/creditos.json (dale permiso 666 al archivo en FileZilla).';
}

/** Minijuegos activos de EstRetos: [IdReto => ['nombre' => ..., 'sistema' => ...]]. */
function cred_minijuegos_bd($conn)
{
    $lista = [];
    $filas = $conn->query("
        SELECT IdReto, Titulo, Sistema FROM EstRetos
        WHERE Tipo = 'minijuego' AND Activo = 1
        ORDER BY Sistema, Titulo
    ")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($filas as $f) {
        $lista[$f['IdReto']] = [
            'nombre'  => $f['Titulo'] ?: $f['IdReto'],
            'sistema' => $f['Sistema'] ? est_nombre_sistema($f['Sistema']) : '',
        ];
    }
    return $lista;
}
