-- Plataforma de estadisticas: registro estructurado de cada intento de caso clinico, para analizar
-- el razonamiento clinico (no solo el mejor resultado). El juego lo envia desde la version que sigue
-- a la 26.12.02 en Statistics.intentosCaso; estadisticas_sync.php lo copia aqui y responde al juego
-- que intentos recibio ("idIntento:revision") para que los quite de su cola.
-- Un intento abandonado llega con Terminado = 0; si el alumno lo continua desde el borrador, se
-- actualiza la misma fila (mismo IdIntento, revision mayor).
-- Las columnas son las cifras para filtrar y comparar; el registro completo (hipotesis, intentos de
-- diagnostico, paneles y linea de tiempo) queda en Detalle (JSON).
-- Ejecutar ANTES de publicar el estadisticas_sync.php que la usa. Se puede ejecutar de nuevo.

USE myhvirtual;

CREATE TABLE IF NOT EXISTS EstIntentosCaso (
    IdIntento CHAR(32) NOT NULL,
    UserId CHAR(36) NOT NULL,
    Revision INT NOT NULL DEFAULT 0,
    NumeroExpediente VARCHAR(40) NOT NULL,
    Sistema VARCHAR(40) NULL,
    Complejidad TINYINT NULL,
    Modo VARCHAR(20) NULL,
    VersionJuego VARCHAR(20) NULL,
    Inicio DATETIME NULL,
    Fin DATETIME NULL,
    Segundos INT NOT NULL DEFAULT 0,
    Sesiones TINYINT NOT NULL DEFAULT 1,
    Terminado TINYINT(1) NOT NULL DEFAULT 0,
    Victoria TINYINT(1) NOT NULL DEFAULT 0,
    Puntaje INT NOT NULL DEFAULT 0,
    Estrellas TINYINT NOT NULL DEFAULT 0,
    Pistas TINYINT NOT NULL DEFAULT 0,
    Mensajes INT NOT NULL DEFAULT 0,
    DominiosCubiertos TINYINT NOT NULL DEFAULT 0,
    DominiosAplicables TINYINT NOT NULL DEFAULT 0,
    RegionesExploradas TINYINT NOT NULL DEFAULT 0,
    RegionesDescritas TINYINT NOT NULL DEFAULT 0,
    EstudiosPedidos TINYINT NOT NULL DEFAULT 0,
    EstudiosPertinentes TINYINT NOT NULL DEFAULT 0,
    EstudiosPertinentesPedidos TINYINT NOT NULL DEFAULT 0,
    AnotacionesLibreta INT NOT NULL DEFAULT 0,
    Hipotesis TINYINT NOT NULL DEFAULT 0,
    PosicionCorrecto TINYINT NOT NULL DEFAULT 0,
    DiferencialesPlanteados TINYINT NOT NULL DEFAULT 0,
    UnaLinea DECIMAL(4,3) NULL,
    IntentosDiagnostico TINYINT NOT NULL DEFAULT 0,
    IntentoAcierto TINYINT NOT NULL DEFAULT 0,
    SeguridadPrimerIntento VARCHAR(12) NULL,
    Calibracion DECIMAL(4,3) NULL,
    ArtDimensiones TINYINT NOT NULL DEFAULT 0,
    ArtPromedio DECIMAL(4,2) NULL,
    AbrioCierre TINYINT(1) NOT NULL DEFAULT 0,
    Detalle LONGTEXT NOT NULL CHECK (JSON_VALID(Detalle)),
    CreadoEn DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ActualizadoEn DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (IdIntento),
    KEY ix_est_intentos_usuario (UserId, Inicio),
    KEY ix_est_intentos_caso (NumeroExpediente, Terminado),
    CONSTRAINT fk_est_intentos_usuario FOREIGN KEY (UserId) REFERENCES Users (UserId) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Verificacion
SHOW CREATE TABLE EstIntentosCaso;
SELECT COUNT(*) AS Intentos FROM EstIntentosCaso;
