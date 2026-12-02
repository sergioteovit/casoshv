-- Alta de los últimos 5 retos gamificados (juego: cs:292) y sus insignias.
-- Generado desde el proyecto del juego (CatalogoInsignias.asset y los LevelData de los mapas de retos).
-- No contiene títulos de casos clínicos. Se puede ejecutar de nuevo: actualiza tipo, sistema, título, nombres y descripciones.
-- Antes de ejecutarlo: respaldar EstRetos y EstInsignias (phpMyAdmin > Exportar).

USE myhvirtual;
SET NAMES utf8mb4;

-- Retos: 5 minijuegos (IdReto = nombre de la escena, el mismo que envía el juego)
INSERT INTO EstRetos (IdReto, Tipo, Sistema, Titulo) VALUES
('InhibicionEnzimatica', 'minijuego', 'linfatico', 'Inhibición enzimática'),
('ControlEsfinteres', 'minijuego', 'urinario', 'Control de esfínteres'),
('SignalFlow', 'minijuego', 'endocrino', 'Señalización de la insulina'),
('ProtonBalance', 'minijuego', 'urinario', 'Balance de protones'),
('HospitalCrush', 'minijuego', 'circulatorio', 'Hospital Crush')
ON DUPLICATE KEY UPDATE Tipo = VALUES(Tipo), Sistema = VALUES(Sistema), Titulo = VALUES(Titulo);

-- Insignias: 15 nuevas del CatalogoInsignias.asset
INSERT INTO EstInsignias (IdInsignia, Nombre, Descripcion, IdReto) VALUES
('INHIBICION_InhibidorCompetitivo', 'Inhibidor competitivo', 'Ganar sin colocar PABA en el sitio activo', 'InhibicionEnzimatica'),
('INHIBICION_InfeccionControlada', 'Infección controlada', 'Ganar sin que la infección pase de 50 %', 'InhibicionEnzimatica'),
('INHIBICION_Farmacologo', 'Farmacólogo', 'Ganar sin colocar PABA ni desperdiciar sulfametoxazol', 'InhibicionEnzimatica'),
('ESFINTER_ControlTotal', 'Control total', 'Ganar sin que la presión vesical llegue a 90', 'ControlEsfinteres'),
('ESFINTER_MiccionOportuna', 'Micción oportuna', 'Ganar con todas las micciones iniciadas con la vejiga al 50 % o más', 'ControlEsfinteres'),
('ESFINTER_RitmoVesical', 'Ritmo vesical', 'Ganar con 3 micciones completas o más', 'ControlEsfinteres'),
('SIGFLOW_CascadaPerfecta', 'Cascada perfecta', 'Ganar sin errores al armar la vía de señalización', 'SignalFlow'),
('SIGFLOW_InsulinaCorrecta', 'Insulina correcta', 'Ganar eligiendo la insulina del caso clínico sin errores', 'SignalFlow'),
('SIGFLOW_Endocrinologo', 'Endocrinólogo', 'Ganar conservando las 3 vidas', 'SignalFlow'),
('PROTON_HomeostasisExpress', 'Homeostasis exprés', 'Recuperar el pH y ganar en 50 segundos o menos', 'ProtonBalance'),
('PROTON_SinCrisis', 'Sin crisis', 'Ganar sin entrar nunca en estado crítico', 'ProtonBalance'),
('PROTON_PulsoFirme', 'Pulso firme', 'Ganar con el pH en rango al menos 70 % del tiempo', 'ProtonBalance'),
('CRUSH_Cascada', 'Cascada', 'Encadenar 3 combinaciones o más en un movimiento y ganar', 'HospitalCrush'),
('CRUSH_Eficiente', 'Eficiente', 'Ganar con 8 movimientos o más de sobra', 'HospitalCrush'),
('CRUSH_RetornoVenoso', 'Retorno venoso', 'Ganar con una cascada de 3 o más y 8 movimientos de sobra', 'HospitalCrush')
ON DUPLICATE KEY UPDATE Nombre = VALUES(Nombre), Descripcion = VALUES(Descripcion), IdReto = VALUES(IdReto);

-- Verificación: deben aparecer 5 retos y 3 insignias por reto
SELECT IdReto, Tipo, Sistema, Titulo, Activo FROM EstRetos
WHERE IdReto IN ('InhibicionEnzimatica', 'ControlEsfinteres', 'SignalFlow', 'ProtonBalance', 'HospitalCrush');

SELECT IdReto, COUNT(*) AS Insignias FROM EstInsignias
WHERE IdReto IN ('InhibicionEnzimatica', 'ControlEsfinteres', 'SignalFlow', 'ProtonBalance', 'HospitalCrush')
GROUP BY IdReto;

-- Total de minijuegos y casos dados de alta (deben ser 18 minijuegos y 107 casos)
SELECT Tipo, COUNT(*) AS Retos FROM EstRetos GROUP BY Tipo;