-- Alta de las 4 insignias por etapa del razonamiento del caso clínico (juego: cs:300, fase F4).
-- Mismos id, nombre y descripción que el menú «Hospital Virtual > Caso clínico > Agregar insignias de razonamiento (F4)»
-- (level/Editor/ConstructorInsigniasCaso.cs); IdReto 'level', como las demás insignias CASO_*.
-- No contiene títulos de casos clínicos. Se puede ejecutar de nuevo: actualiza nombres y descripciones.
-- Antes de ejecutarlo: respaldar EstInsignias (phpMyAdmin > Exportar).

USE myhvirtual;
SET NAMES utf8mb4;

INSERT INTO EstInsignias (IdInsignia, Nombre, Descripcion, IdReto) VALUES
('CASO_UnaLineaPrecisa', 'Una línea precisa', 'Gana un caso con un resumen en una línea que coincide con el del experto: quién es el paciente y sus datos clave.', 'level'),
('CASO_EstudiosDirigidos', 'Estudios dirigidos', 'Gana un caso pidiendo los estudios pertinentes sin pedir de más (85 % o más en Estudios).', 'level'),
('CASO_BienCalibrado', 'Bien calibrado', 'Gana un caso con la seguridad declarada acorde con tu primer intento (alta y acierto, media y acierto o baja y fallo).', 'level'),
('CASO_DiferencialCompleto', 'Diferencial completo', 'Gana un caso con el diagnóstico y al menos 2 diferenciales del caso entre tus hipótesis.', 'level')
ON DUPLICATE KEY UPDATE Nombre = VALUES(Nombre), Descripcion = VALUES(Descripcion), IdReto = VALUES(IdReto);

-- Verificación: deben aparecer las 4 insignias
SELECT IdInsignia, Nombre, IdReto FROM EstInsignias
WHERE IdInsignia IN ('CASO_UnaLineaPrecisa', 'CASO_EstudiosDirigidos', 'CASO_BienCalibrado', 'CASO_DiferencialCompleto');

-- Total de insignias de casos clínicos (antes 22; ahora 26)
SELECT COUNT(*) AS InsigniasCaso FROM EstInsignias WHERE IdInsignia LIKE 'CASO\_%';
