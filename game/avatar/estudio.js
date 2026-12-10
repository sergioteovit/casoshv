// Estudio del vestidor: el avatar 3D del juego (modelos de Meshy exportados a GLB desde Blender con
// .claude/tools/blender/exportar_web_avatar.py). El retrato 2D (avatar.js) queda si WebGL o los modelos fallan.
import * as THREE from 'three';
import { GLTFLoader } from './lib/loaders/GLTFLoader.js';
import { MeshoptDecoder } from './lib/libs/meshopt_decoder.module.js';

const host = document.querySelector('#estudio');
const form = document.querySelector('#configuracion');
const retrato = document.querySelector('#retrato');
const aviso = document.querySelector('#cargando');
const controles = document.querySelector('#camara');
const ensayo = document.querySelector('#ensayo');
const selector = document.querySelector('#movimiento');
const pausa = document.querySelector('#pausa');
const pestanas = document.querySelectorAll('[data-seccion]');
const carpeta = new URL(host.dataset.modelos, document.baseURI);
const version = host.dataset.version || '1';
const menosMovimiento = window.matchMedia('(prefers-reduced-motion: reduce)');

// Colores de las opciones (los mismos que el juego; ver catalogo_avatar.php).
const colores = {
    piel: {clara:'#f3c8af', tono5:'#e6b593', media:'#d69a72', tono6:'#c2835c', morena:'#ae714d', tono7:'#93603f', oscura:'#78503e', tono8:'#5a3b2e'},
    cabello: {negro:'#282325', castano:'#553428', cobrizo:'#9b4931', gris:'#a4a09b'},
    uniforme: {verde:'#287565', azul:'#345f96', vino:'#84546e', blanco:'#fcfcf7'},
};
// Hueso del que cuelga cada objeto (como ConstructorAditamentosMeshy en el juego).
const huesoDe = {
    peinado:'Head', lentes:'Head', gorro:'Head', cubrebocas:'Head',
    estetoscopio:'Spine2', cinta_metrica:'Spine2',
    lampara:'Spine2', termometro:'Spine2', abatelenguas:'Spine2', martillo_reflejos:'Spine2',
    esfigmomanometro:'Hips', reloj:'LeftForeArm', oximetro:'LeftHand',
};
const ranuras = ['rostro', 'cabeza', 'boca', 'cuello', 'bolsillo', 'cintura', 'muneca'];
// El avatar mide unos 1.9 m; se agranda para conservar la cámara y la tarima del estudio anterior.
const ESCALA = 1.75;

let renderer;
try {
    renderer = new THREE.WebGLRenderer({alpha:true, antialias:true});
} catch {
    renderer = null;
}

if (renderer) iniciar();

function iniciar() {
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    const escena = new THREE.Scene();
    const camara = new THREE.PerspectiveCamera(29, 1, 0.1, 40);
    escena.add(new THREE.HemisphereLight(0xfff4e4, 0xb9a399, 2.2));
    for (const [x, y, z, intensidad] of [[-3, 6, 5, 2.4], [2, 3, -4, 2.2], [3, 2, 4, 1]]) {
        const luz = new THREE.DirectionalLight(0xfff3de, intensidad);
        luz.position.set(x, y, z);
        escena.add(luz);
    }
    const tarima = new THREE.Mesh(new THREE.CylinderGeometry(1.05, 1.12, .12, 64),
        new THREE.MeshStandardMaterial({color:'#c49974', roughness:.6}));
    tarima.position.y = -.06;
    escena.add(tarima);
    const figura = new THREE.Group();
    figura.rotation.y = -.18;
    escena.add(figura);

    const cargador = new GLTFLoader().setMeshoptDecoder(MeshoptDecoder);
    const cache = new Map();
    function cargar(nombre) {
        if (!cache.has(nombre)) {
            const url = new URL(nombre + '.glb?v=' + version, carpeta).href;
            cache.set(nombre, cargador.loadAsync(url).catch(e => { cache.delete(nombre); throw e; }));
        }
        return cache.get(nombre);
    }

    const reloj = new THREE.Clock();
    let avatar = null;          // {modelo, raiz, huesos, reposo, mezclador, acciones, mallas}
    let animaciones = null;     // GLTF de animaciones.glb
    const montados = new Map(); // ranura -> {id, objeto}
    let accion = 'reposo';
    let reproduciendo = false;
    let cerca = false;
    let alturaCabeza = 2.95;
    let ultimaPeticion = 0;

    function render() {
        const ancho = host.clientWidth, alto = host.clientHeight;
        if (!ancho || !alto) return;
        const px = renderer.getPixelRatio();
        if (renderer.domElement.width !== Math.floor(ancho * px) || renderer.domElement.height !== Math.floor(alto * px)) {
            renderer.setSize(ancho, alto, false);
        }
        camara.aspect = ancho / alto;
        const centro = cerca ? alturaCabeza : 1.68;
        camara.position.set(0, centro + .22, (cerca ? 3.6 : 8.3) / Math.min(camara.aspect, 1));
        camara.lookAt(0, centro, 0);
        camara.updateProjectionMatrix();
        renderer.render(escena, camara);
    }

    function datos() {
        const d = new FormData(form);
        return {
            modelo: (d.get('modelo') || 'Neutro').toLowerCase(),
            piel: d.get('piel'), peinado: d.get('peinado'), cabello: d.get('cabello'),
            uniforme: d.get('uniforme'), bata: d.get('bata'),
            ...Object.fromEntries(ranuras.map(r => [r, d.get(r)])),
        };
    }

    // Prepara el avatar recién cargado: materiales propios (para teñirlos), huesos por nombre y su matriz en
    // la pose de reposo (para colgar las piezas, que se modelaron en esa pose).
    function prepararAvatar(gltf, modelo) {
        const raiz = gltf.scene;
        raiz.scale.setScalar(ESCALA);
        const huesos = {}, mallas = [];
        raiz.traverse(o => {
            if (o.isBone) {
                huesos[o.name.replace(/^mixamorig:?/, '')] = o;
                // La misma escena se reutiliza al volver a este modelo: se regresa a la pose de reposo.
                if (!o.userData.reposo) o.userData.reposo = [o.position.clone(), o.quaternion.clone(), o.scale.clone()];
                o.position.copy(o.userData.reposo[0]);
                o.quaternion.copy(o.userData.reposo[1]);
                o.scale.copy(o.userData.reposo[2]);
            }
            if (o.isMesh && !o.userData.preparada) {
                o.userData.preparada = true;
                o.material = o.material.clone();
                o.frustumCulled = false;
                const nombre = o.material.name.toLowerCase();
                if (nombre.startsWith('ojo')) {
                    o.material.transparent = true;
                    o.material.depthWrite = false;
                    o.material.alphaTest = 0;
                    o.renderOrder = 1;
                }
            }
            if (o.isMesh) mallas.push(o);
        });
        figura.add(raiz);
        figura.updateMatrixWorld(true);
        const inversaFigura = figura.matrixWorld.clone().invert();
        const reposo = {};
        for (const [nombre, hueso] of Object.entries(huesos)) {
            reposo[nombre] = inversaFigura.clone().multiply(hueso.matrixWorld);
        }
        const cabeza = huesos.Head ? huesos.Head.getWorldPosition(new THREE.Vector3()).y : 2.6;
        alturaCabeza = cabeza + .2;
        return {modelo, raiz, huesos, reposo, mallas, mezclador:new THREE.AnimationMixer(raiz), acciones:{}};
    }

    // Las animaciones de Mixamo traen rotaciones absolutas de cada hueso (como las aplica Unity con Generic):
    // se usan tal cual. La posición de la cadera se escala a la del avatar y se le quita el avance (el avatar
    // camina en su lugar); las demás posiciones y escalas se descartan (cambiarían las proporciones).
    function adaptarClip(clip, origen) {
        const caderaAvatar = avatar.huesos.Hips;
        const caderaOrigen = origen.getObjectByName(caderaAvatar.name);
        const pistas = [];
        for (const pista of clip.tracks) {
            const [nodo, propiedad] = pista.name.split('.');
            if (!avatar.raiz.getObjectByName(nodo)) continue;
            if (propiedad === 'quaternion') {
                pistas.push(pista.clone());
            } else if (propiedad === 'position' && nodo === caderaAvatar.name && caderaOrigen) {
                const p = pista.clone();
                const factor = caderaAvatar.position.length() / caderaOrigen.position.length();
                const reposo = caderaAvatar.position.toArray();
                const arriba = reposo.map(Math.abs).indexOf(Math.max(...reposo.map(Math.abs)));
                const v = p.values, n = v.length / 3;
                for (let eje = 0; eje < 3; eje++) {
                    const inicio = v[eje], fin = v[(n - 1) * 3 + eje];
                    for (let i = 0; i < n; i++) {
                        const k = i * 3 + eje;
                        v[k] = eje === arriba
                            ? v[k] * factor
                            : (v[k] - (inicio + (fin - inicio) * i / Math.max(1, n - 1))) * factor + reposo[eje];
                    }
                }
                pistas.push(p);
            }
        }
        return new THREE.AnimationClip(clip.name, clip.duration, pistas);
    }

    function ponerMovimiento(nombre, inmediato) {
        if (!avatar || !animaciones) return;
        let a = avatar.acciones[nombre];
        if (!a) {
            const clip = animaciones.animations.find(c => c.name === nombre);
            if (!clip) return;
            a = avatar.mezclador.clipAction(adaptarClip(clip, animaciones.scene));
            if (nombre === 'saltar') a.setLoop(THREE.LoopRepeat);
            avatar.acciones[nombre] = a;
        }
        const anterior = Object.values(avatar.acciones).find(x => x !== a && x.isRunning());
        a.reset().play();
        if (anterior && !inmediato) a.crossFadeFrom(anterior, .35, false);
        else if (anterior) anterior.stop();
    }

    // Cuelga una pieza (peinado o aditamento) de su hueso conservando su lugar en la pose de reposo.
    function colgar(gltf, objeto) {
        const nombreHueso = huesoDe[objeto];
        const hueso = avatar.huesos[nombreHueso];
        if (!hueso) return null;
        const pieza = gltf.scene.clone(true);
        pieza.traverse(o => {
            if (!o.isMesh) return;
            o.material = o.material.clone();
            o.frustumCulled = false;
            if (o.material.name.toLowerCase().startsWith('mica')) {
                o.material.transparent = true;
                o.material.opacity = .18;
                o.material.depthWrite = false;
                o.material.color.set('#dfe8ee');
                o.material.map = null;
            }
        });
        const enFigura = new THREE.Matrix4().makeScale(ESCALA, ESCALA, ESCALA).multiply(pieza.matrix);
        const local = avatar.reposo[nombreHueso].clone().invert().multiply(enFigura);
        local.decompose(pieza.position, pieza.quaternion, pieza.scale);
        hueso.add(pieza);
        return pieza;
    }

    async function montar(ranura, id, archivo, objeto) {
        const actual = montados.get(ranura);
        if (actual && actual.id === id && actual.modelo === avatar.modelo) return actual.objeto;
        if (actual) {
            actual.objeto?.removeFromParent();
            montados.delete(ranura);
        }
        if (!id) return null;
        const modelo = avatar.modelo;
        const gltf = await cargar(archivo + '_' + modelo);
        if (!avatar || avatar.modelo !== modelo) return null;
        const repetido = montados.get(ranura);
        if (repetido) repetido.objeto?.removeFromParent();
        const pieza = colgar(gltf, objeto);
        montados.set(ranura, {id, modelo, objeto:pieza});
        return pieza;
    }

    // Pinta con un color plano las mallas cuyo material empieza con alguno de los prefijos (todas, sin
    // prefijos), como el juego (MaterialPropertyBlock sobre un material sin textura de color).
    function tenir(raiz, prefijos, color) {
        raiz?.traverse(o => {
            if (!o.isMesh) return;
            const nombre = o.material.name.toLowerCase();
            if (prefijos && !prefijos.some(z => nombre.startsWith(z))) return;
            o.material.color.set(color);
            if (o.material.map) {
                o.material.map = null;
                o.material.needsUpdate = true;
            }
        });
    }

    async function vestir() {
        const peticion = ++ultimaPeticion;
        const d = datos();
        aviso.hidden = false;
        try {
            if (!avatar || avatar.modelo !== d.modelo) {
                const [gltf, anim] = await Promise.all([cargar('avatar_' + d.modelo), cargar('animaciones')]);
                if (peticion !== ultimaPeticion) return;
                if (avatar) {
                    avatar.mezclador.stopAllAction();
                    avatar.raiz.removeFromParent();
                }
                for (const m of montados.values()) m.objeto?.removeFromParent();
                montados.clear();
                animaciones = anim;
                avatar = prepararAvatar(gltf, d.modelo);
                ponerMovimiento(accion, true);
            }
            tenir(avatar.raiz, ['piel', 'cara'], colores.piel[d.piel]);
            tenir(avatar.raiz, ['pecho', 'piernas'], colores.uniforme[d.uniforme]);
            for (const malla of avatar.mallas) {
                if (malla.material.name.toLowerCase().startsWith('bata')) malla.visible = d.bata !== 'ninguna';
            }
            const tareas = [montar('peinado', d.peinado, 'peinado_' + d.peinado, 'peinado')];
            for (const ranura of ranuras) {
                const id = d[ranura] && d[ranura] !== 'ninguno' ? d[ranura] : null;
                tareas.push(montar(ranura, id, id, id));
            }
            await Promise.all(tareas);
            if (peticion !== ultimaPeticion) return;
            const pelo = montados.get('peinado')?.objeto;
            if (pelo) {
                tenir(pelo, null, colores.cabello[d.cabello]);
                pelo.visible = !montados.get('cabeza')?.objeto;
            }
            mostrar3D();
        } catch (e) {
            console.error('[Vestidor] No se pudo cargar el modelo 3D', e);
            if (!avatar) volverAl2D();
        } finally {
            if (peticion === ultimaPeticion) aviso.hidden = true;
            render();
        }
    }

    let visible3D = false;
    function mostrar3D() {
        if (visible3D) return;
        visible3D = true;
        renderer.domElement.setAttribute('role', 'img');
        renderer.domElement.setAttribute('aria-label', 'Vista tridimensional del avatar');
        host.append(renderer.domElement);
        retrato.hidden = true;
        controles.hidden = false;
        ensayo.hidden = false;
        reproducir(!menosMovimiento.matches);
    }
    function volverAl2D() {
        reproducir(false);
        renderer.domElement.remove();
        retrato.hidden = false;
        controles.hidden = true;
        ensayo.hidden = true;
        visible3D = false;
    }

    let cuadro = 0;
    function tic() {
        const dt = Math.min(reloj.getDelta(), .08);
        avatar?.mezclador.update(dt);
        render();
        cuadro = requestAnimationFrame(tic);
    }
    function reproducir(iniciar) {
        reproduciendo = iniciar;
        cancelAnimationFrame(cuadro);
        reloj.getDelta();
        if (iniciar && !document.hidden) cuadro = requestAnimationFrame(tic);
        else render();
        pausa.disabled = false;
        pausa.textContent = iniciar ? 'Pausar' : 'Reproducir';
    }

    selector.addEventListener('change', () => {
        accion = selector.value;
        ponerMovimiento(accion);
        zoom(false);
        if (menosMovimiento.matches) {
            avatar?.mezclador.update(.5);
            render();
        } else {
            reproducir(true);
        }
    });
    pausa.addEventListener('click', () => reproducir(!reproduciendo));
    document.addEventListener('visibilitychange', () => reproducir(reproduciendo));
    function zoom(valor) {
        cerca = valor;
        controles.querySelector('[data-vista="zoom"]').textContent = cerca ? 'Ver cuerpo' : 'Ver rostro';
        render();
    }
    controles.addEventListener('click', evento => {
        const vista = evento.target.dataset.vista;
        if (vista === 'zoom') zoom(!cerca);
        if (vista === 'izquierda' || vista === 'derecha') {
            figura.rotation.y += (vista === 'izquierda' ? -1 : 1) * Math.PI / 6;
            render();
        }
    });
    for (const pestana of pestanas) pestana.addEventListener('click', () => zoom(pestana.dataset.seccion === 'Apariencia'));
    let xAnterior;
    const lienzo = renderer.domElement;
    lienzo.style.touchAction = 'pan-y';
    lienzo.addEventListener('pointerdown', e => { xAnterior = e.clientX; lienzo.setPointerCapture(e.pointerId); });
    lienzo.addEventListener('lostpointercapture', () => { xAnterior = undefined; });
    lienzo.addEventListener('pointermove', e => {
        if (xAnterior === undefined) return;
        figura.rotation.y += (e.clientX - xAnterior) * .012;
        xAnterior = e.clientX;
        render();
    });
    lienzo.addEventListener('webglcontextlost', volverAl2D);
    form.addEventListener('change', vestir);
    new ResizeObserver(render).observe(host);
    vestir();
}
