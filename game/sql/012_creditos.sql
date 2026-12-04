-- Plataforma de estadisticas: creditos del juego editables desde Administracion > Creditos del juego.
-- Cada guardado es una fila con el JSON completo (el mismo formato que lee el juego en creditos.json).
-- Publicar = fila con Publicada = 1 y Revision asignada; ademas se escribe builds/creditos.json, que el
-- juego descarga al abrir los creditos y usa si su "revision" es mayor que la que trae incluida.
-- Los borradores (Publicada = 0) no tienen revision y no llegan al juego.
-- Ejecutar ANTES de subir admin_creditos.php. Se puede ejecutar de nuevo.

USE myhvirtual;

CREATE TABLE IF NOT EXISTS EstCreditosVersiones (
    VersionId INT NOT NULL AUTO_INCREMENT,
    Publicada TINYINT(1) NOT NULL DEFAULT 0,
    Revision INT NULL,
    Contenido MEDIUMTEXT NOT NULL,
    Comentario VARCHAR(255) NULL,
    UserId CHAR(36) NULL,
    Fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (VersionId),
    KEY ix_est_creditos_publicada (Publicada, Revision),
    CONSTRAINT fk_est_creditos_usuario FOREIGN KEY (UserId) REFERENCES Users (UserId) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Verificacion
SELECT COUNT(*) AS Versiones, MAX(Revision) AS UltimaRevision FROM EstCreditosVersiones;
