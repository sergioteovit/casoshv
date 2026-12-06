<?php
// Descarga del juego: solo se muestra con sesión iniciada (Mi panel).

// Versión publicada de una plataforma ('windows' o 'mac'), leída de builds/<plataforma>/version.json.
// En Windows es el mismo archivo que consulta el juego para actualizarse. Devuelve null si falta.
function hv_info_descarga_plataforma($plataforma)
{
    $carpeta = __DIR__ . '/../builds/' . $plataforma . '/';
    $infoVersion = is_readable($carpeta . 'version.json')
        ? json_decode((string)file_get_contents($carpeta . 'version.json'), true)
        : null;
    if (!is_array($infoVersion) || empty($infoVersion['version']) || empty($infoVersion['download_url'])) {
        return null;
    }
    $archivoZip = $carpeta . basename((string)parse_url($infoVersion['download_url'], PHP_URL_PATH));
    $bytesZip = is_file($archivoZip) ? (float)filesize($archivoZip) : 0;
    return [
        'version' => (string)$infoVersion['version'],
        'url'     => (string)$infoVersion['download_url'],
        'archivo' => basename((string)parse_url($infoVersion['download_url'], PHP_URL_PATH)),
        'tamano'  => $bytesZip > 0 ? number_format($bytesZip / 1073741824, 1) . ' GB' : '',
    ];
}

// Versiones para descargar: ['windows' => …, 'mac' => …]; null si no hay ninguna publicada.
function hv_info_descarga()
{
    $descarga = [
        'windows' => hv_info_descarga_plataforma('windows'),
        'mac'     => hv_info_descarga_plataforma('mac'),
    ];
    return ($descarga['windows'] || $descarga['mac']) ? $descarga : null;
}

// Línea con versión y tamaño bajo cada botón
function hv_detalle_descarga($info, $sistema)
{
    echo 'Versión ' . h($info['version']) . ($info['tamano'] !== '' ? ' · ' . h($info['tamano']) : '') . ' · ' . h($sistema);
}

// Sección con los botones, los pasos de instalación de cada sistema y los requisitos
function hv_seccion_descarga($descarga)
{
    if (!$descarga) {
        return;
    }
    $windows = $descarga['windows'];
    $mac = $descarga['mac'];
    $primera = $windows ? 'windows' : 'mac';
    ?>
    <section id="descargar" class="mt-5 pt-2">
        <div class="hv-tarjeta overflow-hidden">
            <div class="row g-0">
                <div class="col-lg-5 hv-panel-oscuro p-4 p-md-5 d-flex flex-column">
                    <span class="hv-etiqueta align-self-start"><i class="bi bi-stars"></i> ¿Es tu primera vez?</span>
                    <h2 class="mt-3">Descarga el juego</h2>
                    <p class="mb-4" style="color: rgba(255,255,255,.85)">
                        Instálalo una sola vez. Elige tu sistema y sigue los pasos.
                    </p>
                    <?php if ($windows): ?>
                        <div>
                            <a href="<?php echo h($windows['url']); ?>" class="btn btn-oro btn-lg">
                                <i class="bi bi-windows me-2"></i>Descargar para Windows
                            </a>
                        </div>
                        <div class="small mt-2 mb-3" style="color: rgba(255,255,255,.8)">
                            <?php hv_detalle_descarga($windows, 'Windows 10 u 11 de 64 bits'); ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($mac): ?>
                        <div>
                            <a href="<?php echo h($mac['url']); ?>" class="btn btn-oro btn-lg">
                                <i class="bi bi-apple me-2"></i>Descargar para macOS
                            </a>
                        </div>
                        <div class="small mt-2 mb-3" style="color: rgba(255,255,255,.8)">
                            <?php hv_detalle_descarga($mac, 'macOS 12 o posterior'); ?>
                        </div>
                    <?php endif; ?>
                    <img class="hv-figura-descarga d-none d-lg-block mt-auto mx-auto" src="assets/img/ilustracion-acceso.png" alt="">
                </div>

                <div class="col-lg-7 p-4 p-md-5">
                    <h3 class="h5 mb-3"><i class="bi bi-list-ol me-2 text-primary"></i>Instalación paso a paso</h3>
                    <?php if ($windows && $mac): ?>
                        <ul class="nav hv-pestanas mb-3" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button type="button" class="nav-link active" id="pestana-instalar-windows" data-bs-toggle="tab"
                                        data-bs-target="#instalar-windows" role="tab" aria-controls="instalar-windows" aria-selected="true">
                                    <i class="bi bi-windows me-1"></i>Windows
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button type="button" class="nav-link" id="pestana-instalar-mac" data-bs-toggle="tab"
                                        data-bs-target="#instalar-mac" role="tab" aria-controls="instalar-mac" aria-selected="false">
                                    <i class="bi bi-apple me-1"></i>macOS
                                </button>
                            </li>
                        </ul>
                    <?php endif; ?>

                    <div class="tab-content">
                        <?php if ($windows): ?>
                            <div class="tab-pane fade<?php echo $primera === 'windows' ? ' show active' : ''; ?>" id="instalar-windows"
                                 role="tabpanel" aria-labelledby="pestana-instalar-windows" tabindex="0">
                                <ol class="hv-pasos">
                                    <li>
                                        <strong>Descarga el archivo</strong> <code><?php echo h($windows['archivo']); ?></code> con el botón.
                                        Es grande porque incluye el paciente virtual con inteligencia artificial; conviene usar una buena conexión.
                                    </li>
                                    <li>
                                        <strong>Extráelo:</strong> haz clic derecho sobre el archivo y elige <em>Extraer todo…</em>.
                                        Elige una carpeta fija, por ejemplo <code>C:\HospitalVirtual</code>, de preferencia sin acentos ni espacios en la ruta.
                                        No lo abras desde dentro del zip.
                                    </li>
                                    <li>
                                        <strong>Abre el juego:</strong> en esa carpeta, haz doble clic en <code>HospitalVirtualChallenge.exe</code>.
                                        Si Windows muestra <em>«Windows protegió su PC»</em>, elige <em>Más información</em> y luego <em>Ejecutar de todas formas</em>.
                                    </li>
                                    <li>
                                        <strong>Inicia sesión</strong> con la misma cuenta que usas en esta página.
                                    </li>
                                    <li>
                                        <strong>Listo.</strong> Tu avance se guarda solo. Cuando haya una versión nueva, el juego te lo avisará al abrirlo:
                                        acepta y no cierres la ventana negra que aparece mientras se instala.
                                    </li>
                                </ol>

                                <div class="row g-3 mt-2 small">
                                    <div class="col-sm-6">
                                        <div class="d-flex gap-2">
                                            <span class="hv-icono hv-icono-turquesa" style="width:2.2rem;height:2.2rem;font-size:1rem"><i class="bi bi-hdd"></i></span>
                                            <div><strong>Espacio libre:</strong> unos 7 GB para descargar y extraer.</div>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="d-flex gap-2">
                                            <span class="hv-icono hv-icono-oro" style="width:2.2rem;height:2.2rem;font-size:1rem"><i class="bi bi-gpu-card"></i></span>
                                            <div><strong>Recomendado:</strong> tarjeta gráfica NVIDIA, para que el paciente virtual responda más rápido.</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($mac): ?>
                            <div class="tab-pane fade<?php echo $primera === 'mac' ? ' show active' : ''; ?>" id="instalar-mac"
                                 role="tabpanel" aria-labelledby="pestana-instalar-mac" tabindex="0">
                                <ol class="hv-pasos">
                                    <li>
                                        <strong>Descarga el archivo</strong> <code><?php echo h($mac['archivo']); ?></code> con el botón.
                                        Es grande porque incluye el paciente virtual con inteligencia artificial; conviene usar una buena conexión.
                                    </li>
                                    <li>
                                        <strong>Descomprímelo</strong> con doble clic (queda <code>HospitalVirtual.app</code>) y
                                        arrástralo a la carpeta <em>Aplicaciones</em>.
                                    </li>
                                    <li>
                                        <strong>Ábrelo con doble clic.</strong> La primera vez macOS avisa que no puede verificar la app:
                                        elige <em>Aceptar</em>, abre <em>Configuración del Sistema &gt; Privacidad y seguridad</em>,
                                        baja hasta el aviso de Hospital Virtual, elige <em>Abrir de todos modos</em> y confirma con tu contraseña.
                                        Solo se hace una vez.
                                    </li>
                                    <li>
                                        <strong>Permite el micrófono</strong> cuando el juego lo pida, para conversar por voz con el paciente.
                                    </li>
                                    <li>
                                        <strong>Inicia sesión</strong> con la misma cuenta que usas en esta página. Tu avance se guarda solo.
                                    </li>
                                    <li>
                                        <strong>Versiones nuevas:</strong> en Mac el juego no se actualiza solo. Cuando haya una versión nueva,
                                        descárgala aquí y reemplaza la app en <em>Aplicaciones</em>; tu avance está en el servidor y no se pierde.
                                    </li>
                                </ol>

                                <div class="row g-3 mt-2 small">
                                    <div class="col-sm-6">
                                        <div class="d-flex gap-2">
                                            <span class="hv-icono hv-icono-turquesa" style="width:2.2rem;height:2.2rem;font-size:1rem"><i class="bi bi-hdd"></i></span>
                                            <div><strong>Espacio libre:</strong> unos 8 GB para descargar y descomprimir.</div>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="d-flex gap-2">
                                            <span class="hv-icono hv-icono-oro" style="width:2.2rem;height:2.2rem;font-size:1rem"><i class="bi bi-cpu"></i></span>
                                            <div><strong>Recomendado:</strong> Mac con chip de Apple (M1 o posterior). En Mac con procesador Intel aún no se ha probado.</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php
}
