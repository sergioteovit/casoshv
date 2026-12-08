-- Alta de los retos de inmunología de Edilberto (juego: cs:327–329, integrados con el menú «Retos > 11») y sus insignias.
-- Generado desde el proyecto del juego (ConstructorFlujoReto.cs: insignias y accesos de los mapas de retos).
-- No contiene títulos de casos clínicos. Se puede ejecutar de nuevo: actualiza tipo, sistema, título, nombres y descripciones.
-- Antes de ejecutarlo: respaldar EstRetos y EstInsignias (phpMyAdmin > Exportar).

USE myhvirtual;
SET NAMES utf8mb4;

-- Retos: 2 minijuegos (IdReto = nombre de la escena, el mismo que envía el juego)
INSERT INTO EstRetos (IdReto, Tipo, Sistema, Titulo) VALUES
('InmunoBuilder', 'minijuego', 'linfatico', 'ImmunoBuilder'),
('MurallaAlveolar', 'minijuego', 'respiratorio', 'Muralla alveolar')
ON DUPLICATE KEY UPDATE Tipo = VALUES(Tipo), Sistema = VALUES(Sistema), Titulo = VALUES(Titulo);

-- Insignias: 6 nuevas del CatalogoInsignias.asset
INSERT INTO EstInsignias (IdInsignia, Nombre, Descripcion, IdReto) VALUES
('INMUNOBUILDER_SinErrores', 'Ensamblaje impecable', 'Ensamblar las 7 inmunoglobulinas sin errores', 'InmunoBuilder'),
('INMUNOBUILDER_EnsambladorVeloz', 'Ensamblador veloz', 'Ganar en 3 minutos o menos', 'InmunoBuilder'),
('INMUNOBUILDER_AnticuerpoPerfecto', 'Anticuerpo perfecto', 'Ganar sin errores en 3 minutos o menos', 'InmunoBuilder'),
('MURALLA_Erudito', 'Inmunólogo respiratorio', 'Responder bien las 8 preguntas y ganar', 'MurallaAlveolar'),
('MURALLA_RachaInmune', 'Racha inmune', 'Ganar con una racha de 5 aciertos seguidos o más', 'MurallaAlveolar'),
('MURALLA_EpitelioIntacto', 'Epitelio intacto', 'Ganar con el avance bacteriano en 30 % o menos', 'MurallaAlveolar')
ON DUPLICATE KEY UPDATE Nombre = VALUES(Nombre), Descripcion = VALUES(Descripcion), IdReto = VALUES(IdReto);

-- Verificación: deben aparecer 2 retos y 3 insignias por reto
SELECT IdReto, Tipo, Sistema, Titulo, Activo FROM EstRetos
WHERE IdReto IN ('InmunoBuilder', 'MurallaAlveolar');

SELECT IdReto, COUNT(*) AS Insignias FROM EstInsignias
WHERE IdReto IN ('InmunoBuilder', 'MurallaAlveolar')
GROUP BY IdReto;

-- Total de minijuegos y casos dados de alta (deben ser 20 minijuegos y 107 casos)
SELECT Tipo, COUNT(*) AS Retos FROM EstRetos GROUP BY Tipo;
