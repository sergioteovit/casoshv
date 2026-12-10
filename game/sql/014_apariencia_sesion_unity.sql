-- Vestidor web con los modelos 3D del juego (2026-12-09).
-- La web guarda la apariencia del avatar en PlayerData.Progress.avatar.apariencia, igual que el juego.
-- Para que un guardado del juego no borre un cambio hecho en la web, cada sesión del juego recuerda la huella
-- (SHA-256) de la apariencia que vio: si el juego vuelve a enviar esa misma apariencia, se conserva la del
-- servidor (ver game/avatar/progreso_unity.php). Mismo mecanismo que UltimoModeloCliente (005).
-- Ejecutar antes de subir auth_api.php, avatar/progreso_unity.php y avatar/index.php.

ALTER TABLE EstSesionesJuego
    ADD COLUMN IF NOT EXISTS UltimaAparienciaCliente CHAR(64) NULL AFTER UltimoModeloCliente;

-- Verificación: debe aparecer la columna nueva.
SHOW COLUMNS FROM EstSesionesJuego LIKE 'UltimaAparienciaCliente';
