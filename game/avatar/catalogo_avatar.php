<?php
declare(strict_types=1);

// Opciones del vestidor, iguales a las del juego (Assets/Scenes/avatar/Resources/CatalogoAparienciaAvatar.asset,
// cs:348): mismas claves y valores que PlayerData.Progress.avatar.apariencia. Volver a revisarlo si cambia
// el catálogo del juego.
// - 'color': muestra de la opción (el visor 3D tiñe con ella la piel, el cabello o el uniforme).
// - 'objeto': la opción solo se puede elegir si el jugador ya obtuvo ese objeto en el juego
//   (Progress.avatar.objetos[] con obtenido = true).
// - 'hueso' (en estudio.js): dónde se cuelga el modelo de cada objeto.
return [
    'campos' => [
        'piel' => ['titulo' => 'Tono de piel', 'predeterminado' => 'media', 'opciones' => [
            // De claro a oscuro; se muestran solo como color (el texto es para lectores de pantalla).
            'clara' => ['nombre' => 'Tono 1 de 8', 'color' => '#f3c8af'],
            'tono5' => ['nombre' => 'Tono 2 de 8', 'color' => '#e6b593'],
            'media' => ['nombre' => 'Tono 3 de 8', 'color' => '#d69a72'],
            'tono6' => ['nombre' => 'Tono 4 de 8', 'color' => '#c2835c'],
            'morena' => ['nombre' => 'Tono 5 de 8', 'color' => '#ae714d'],
            'tono7' => ['nombre' => 'Tono 6 de 8', 'color' => '#93603f'],
            'oscura' => ['nombre' => 'Tono 7 de 8', 'color' => '#78503e'],
            'tono8' => ['nombre' => 'Tono 8 de 8', 'color' => '#5a3b2e'],
        ]],
        'peinado' => ['titulo' => 'Peinado', 'predeterminado' => 'corto', 'opciones' => [
            'corto' => ['nombre' => 'Corto'],
            'ondulado' => ['nombre' => 'Ondulado'],
            'largo' => ['nombre' => 'Largo'],
            'rapado' => ['nombre' => 'Rapado'],
            'recogido' => ['nombre' => 'Recogido bajo'],
        ]],
        'cabello' => ['titulo' => 'Color de cabello', 'predeterminado' => 'negro', 'opciones' => [
            'negro' => ['nombre' => 'Negro', 'color' => '#282325'],
            'castano' => ['nombre' => 'Castaño', 'color' => '#553428'],
            'cobrizo' => ['nombre' => 'Cobrizo', 'color' => '#9b4931'],
            'gris' => ['nombre' => 'Gris', 'color' => '#a4a09b'],
        ]],
        'uniforme' => ['titulo' => 'Uniforme', 'predeterminado' => 'verde', 'opciones' => [
            'verde' => ['nombre' => 'Verde', 'color' => '#287565'],
            'azul' => ['nombre' => 'Azul', 'color' => '#345f96'],
            'vino' => ['nombre' => 'Vino', 'color' => '#84546e'],
            'blanco' => ['nombre' => 'Blanco', 'color' => '#fcfcf7'],
        ]],
        'bata' => ['titulo' => 'Bata', 'predeterminado' => 'ninguna', 'opciones' => [
            'ninguna' => ['nombre' => 'Sin bata'],
            'blanca' => ['nombre' => 'Bata blanca', 'objeto' => 'bata'],
        ]],
        'rostro' => ['titulo' => 'Rostro', 'predeterminado' => 'ninguno', 'opciones' => [
            'ninguno' => ['nombre' => 'Sin lentes'],
            'lentes' => ['nombre' => 'Lentes', 'objeto' => 'lentes'],
        ]],
        'cabeza' => ['titulo' => 'Cabeza', 'predeterminado' => 'ninguno', 'opciones' => [
            'ninguno' => ['nombre' => 'Nada'],
            'gorro' => ['nombre' => 'Gorro quirúrgico', 'objeto' => 'gorro'],
        ]],
        'boca' => ['titulo' => 'Boca', 'predeterminado' => 'ninguno', 'opciones' => [
            'ninguno' => ['nombre' => 'Nada'],
            'cubrebocas' => ['nombre' => 'Cubrebocas', 'objeto' => 'cubrebocas'],
        ]],
        'cuello' => ['titulo' => 'Cuello', 'predeterminado' => 'ninguno', 'opciones' => [
            'ninguno' => ['nombre' => 'Sin accesorio'],
            'estetoscopio' => ['nombre' => 'Estetoscopio', 'objeto' => 'estetoscopio'],
            'cinta_metrica' => ['nombre' => 'Cinta métrica', 'objeto' => 'cinta_metrica'],
        ]],
        'bolsillo' => ['titulo' => 'Bolsillo', 'predeterminado' => 'ninguno', 'opciones' => [
            'ninguno' => ['nombre' => 'Vacío'],
            'lampara' => ['nombre' => 'Lámpara de exploración', 'objeto' => 'lampara'],
            'termometro' => ['nombre' => 'Termómetro', 'objeto' => 'termometro'],
            'abatelenguas' => ['nombre' => 'Abatelenguas', 'objeto' => 'abatelenguas'],
            'martillo_reflejos' => ['nombre' => 'Martillo de reflejos', 'objeto' => 'martillo_reflejos'],
        ]],
        'cintura' => ['titulo' => 'Cintura', 'predeterminado' => 'ninguno', 'opciones' => [
            'ninguno' => ['nombre' => 'Nada'],
            'esfigmomanometro' => ['nombre' => 'Esfigmomanómetro', 'objeto' => 'esfigmomanometro'],
        ]],
        'muneca' => ['titulo' => 'Muñeca', 'predeterminado' => 'ninguno', 'opciones' => [
            'ninguno' => ['nombre' => 'Nada'],
            'reloj' => ['nombre' => 'Reloj con segundero', 'objeto' => 'reloj'],
            'oximetro' => ['nombre' => 'Oxímetro de pulso', 'objeto' => 'oximetro'],
        ]],
    ],
    'grupos' => [
        'Apariencia' => ['piel', 'peinado', 'cabello'],
        'Uniforme' => ['uniforme', 'bata'],
        'Aditamentos' => ['rostro', 'cabeza', 'boca', 'cuello', 'bolsillo', 'cintura', 'muneca'],
    ],
];
