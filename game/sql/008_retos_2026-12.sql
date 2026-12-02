-- Alta de los retos gamificados el 2026-12-02 (juego: cs:289 y cs:290) y sus insignias.
-- Generado desde el proyecto del juego (CatalogoInsignias.asset). No contiene títulos de casos clínicos.
-- Se puede ejecutar de nuevo: actualiza tipo, sistema, título, nombres y descripciones.
-- Antes de ejecutarlo: respaldar EstRetos y EstInsignias (phpMyAdmin > Exportar).

USE myhvirtual;
SET NAMES utf8mb4;

-- Retos: 5 minijuegos (IdReto = nombre de la escena, el mismo que envía el juego)
INSERT INTO EstRetos (IdReto, Tipo, Sistema, Titulo) VALUES
('NefroReto', 'minijuego', 'urinario', 'NefroReto'),
('Memoria', 'minijuego', 'circulatorio', 'Memoria del retorno venoso'),
('2DPuzzle', 'minijuego', 'circulatorio', 'Rompecabezas de la pared vascular'),
('Pacman', 'minijuego', 'linfatico', 'Macro-Pac'),
('AgentesMyP', 'minijuego', 'tegumentario', 'Agentes infecciosos')
ON DUPLICATE KEY UPDATE Tipo = VALUES(Tipo), Sistema = VALUES(Sistema), Titulo = VALUES(Titulo);

-- Insignias: 15 nuevas del CatalogoInsignias.asset
INSERT INTO EstInsignias (IdInsignia, Nombre, Descripcion, IdReto) VALUES
('NEFRORETO_Pleno', 'Pleno renal', 'Superar las 5 rondas de NefroReto', 'NefroReto'),
('NEFRORETO_Autorregulacion', 'Autorregulación', 'Ganar superando cada ronda con ambas resistencias en rango normal', 'NefroReto'),
('NEFRORETO_ManoRapida', 'Mano rápida', 'Ganar superando cada ronda con 8 s o más de sobra', 'NefroReto'),
('MEMORIA_SinErrores', 'Memoria perfecta', 'Ganar sin ningún par fallido', 'Memoria'),
('MEMORIA_MemoriaDeTrabajo', 'Memoria de trabajo', 'Ganar sin fallar con una carta cuya pareja ya habías visto', 'Memoria'),
('MEMORIA_RetornoVeloz', 'Retorno veloz', 'Ganar en 25 segundos o menos', 'Memoria'),
('PUZZLE2D_CambiosMinimos', 'Cambios mínimos', 'Ganar con el mínimo de intercambios posible', '2DPuzzle'),
('PUZZLE2D_Restaurador', 'Restaurador', 'Ganar en 60 segundos o menos', '2DPuzzle'),
('PUZZLE2D_HistologoVascular', 'Histólogo vascular', 'Ganar con el mínimo de intercambios en 60 segundos o menos', '2DPuzzle'),
('MACROPAC_RespuestaRapida', 'Respuesta rápida', 'Ganar Macro-Pac en 75 segundos o menos', 'Pacman'),
('MACROPAC_DistanciaSegura', 'Distancia segura', 'Ganar sin que ninguna bacteria se acerque a menos de 2 casillas', 'Pacman'),
('MACROPAC_MacrofagoElite', 'Macrófago de élite', 'Ganar en 75 segundos o menos sin que ninguna bacteria se acerque', 'Pacman'),
('AGENTESMYP_Infectologo', 'Infectólogo', 'Resolver correctamente los 6 casos (agente y prueba)', 'AgentesMyP'),
('AGENTESMYP_LaboratorioPreciso', 'Laboratorio preciso', 'Ganar eligiendo la prueba diagnóstica correcta en los 6 casos', 'AgentesMyP'),
('AGENTESMYP_DiagnosticoRapido', 'Diagnóstico rápido', 'Ganar resolviendo cada caso correcto con 15 s o más de sobra', 'AgentesMyP')
ON DUPLICATE KEY UPDATE Nombre = VALUES(Nombre), Descripcion = VALUES(Descripcion), IdReto = VALUES(IdReto);

-- Corrección: BombaVenosa otorga estas insignias con 15 s y 120 ml desde el ajuste de umbrales (2026-11-21);
-- la descripción decía 30 s y 150 ml.
UPDATE EstInsignias SET Descripcion = 'Llegar a la meta con 15 s o más en el reloj' WHERE IdInsignia = 'BOMBAVENOSA_RetornoRapido';
UPDATE EstInsignias SET Descripcion = 'Flujo de 120 ml o más' WHERE IdInsignia = 'BOMBAVENOSA_FlujoAbundante';

-- Verificación: deben aparecer 5 retos y 15 insignias (más las 2 de BombaVenosa corregidas)
SELECT IdReto, Tipo, Sistema, Titulo, Activo FROM EstRetos
WHERE IdReto IN ('NefroReto', 'Memoria', '2DPuzzle', 'Pacman', 'AgentesMyP');

SELECT IdReto, COUNT(*) AS Insignias FROM EstInsignias
WHERE IdReto IN ('NefroReto', 'Memoria', '2DPuzzle', 'Pacman', 'AgentesMyP')
GROUP BY IdReto;

SELECT IdInsignia, Descripcion FROM EstInsignias WHERE IdReto = 'BombaVenosa';
