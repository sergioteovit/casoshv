// Editor de los créditos del juego (admin_creditos.php).
// El estado es el JSON de los créditos (mismo formato que lee el juego). Cada campo guarda su ruta
// (data-ruta="secciones.2.personas.0.nombre"); los botones de lista mueven, quitan o agregan elementos y
// vuelven a dibujar. Todo el texto se inserta con textContent/value (nunca como HTML).
(function () {
    'use strict';

    const datos = window.HV_CREDITOS || {};
    const estado = datos.creditos || {};
    const tipos = datos.tipos || {};
    const glifos = datos.glifos || [];
    const enBd = new Set(datos.enBd || []);
    const nuevos = new Set(datos.nuevos || []);
    estado.secciones = Array.isArray(estado.secciones) ? estado.secciones : [];

    const editor = document.getElementById('editor-creditos');
    const formulario = document.getElementById('form-creditos');
    const campoContenido = document.getElementById('campo-contenido');
    const estadoCambios = document.getElementById('estado-cambios');
    const vistaPrevia = document.getElementById('vista-previa');
    let hayCambios = nuevos.size > 0;
    const abiertas = new Set();   // secciones desplegadas (por índice)

    // ---------- utilidades ----------

    function el(etiqueta, atributos, hijos) {
        const e = document.createElement(etiqueta);
        Object.entries(atributos || {}).forEach(([k, v]) => {
            if (v === null || v === undefined || v === false) return;
            if (k === 'texto') e.textContent = v;
            else if (k === 'clase') e.className = v;
            else if (k === 'valor') e.value = v;
            else e.setAttribute(k, v === true ? '' : v);
        });
        (hijos || []).forEach(h => { if (h) e.appendChild(typeof h === 'string' ? document.createTextNode(h) : h); });
        return e;
    }

    function obtener(ruta) {
        return ruta.split('.').reduce((o, k) => (o == null ? undefined : o[k]), estado);
    }

    function asignar(ruta, valor) {
        const partes = ruta.split('.');
        const ultimo = partes.pop();
        const padre = partes.reduce((o, k) => o[k], estado);
        padre[ultimo] = valor;
    }

    function marcarCambios() {
        hayCambios = true;
        estadoCambios.textContent = 'Hay cambios sin guardar.';
    }

    function icono(nombre) {
        return el('i', { clase: 'bi ' + nombre });
    }

    function botonLista(accion, ruta, indice, iconoBs, titulo, extraClase) {
        return el('button', {
            type: 'button', clase: 'btn btn-sm ' + (extraClase || 'btn-outline-secondary'),
            'data-accion': accion, 'data-lista': ruta, 'data-indice': indice, title: titulo, 'aria-label': titulo,
        }, [icono(iconoBs)]);
    }

    function botonesOrden(ruta, indice, total) {
        return el('div', { clase: 'btn-group' }, [
            indice > 0 ? botonLista('subir', ruta, indice, 'bi-arrow-up', 'Subir') : null,
            indice < total - 1 ? botonLista('bajar', ruta, indice, 'bi-arrow-down', 'Bajar') : null,
            botonLista('quitar', ruta, indice, 'bi-trash', 'Quitar', 'btn-outline-danger'),
        ]);
    }

    function campo(ruta, etiqueta, opciones) {
        const o = opciones || {};
        const id = 'c_' + ruta.replace(/\./g, '_');
        const valor = obtener(ruta) ?? '';
        const control = o.area
            ? el('textarea', { clase: 'form-control form-control-sm', id, rows: o.filas || 2, 'data-ruta': ruta, maxlength: o.max, placeholder: o.ayuda })
            : el('input', { type: 'text', clase: 'form-control form-control-sm', id, 'data-ruta': ruta, maxlength: o.max, placeholder: o.ayuda, readonly: o.soloLectura });
        control.value = valor;
        if (!etiqueta) return control;
        return el('div', { clase: o.clase || '' }, [el('label', { clase: 'form-label small mb-1', for: id, texto: etiqueta }), control]);
    }

    function selector(ruta, etiqueta, opciones) {
        const id = 'c_' + ruta.replace(/\./g, '_');
        const valor = obtener(ruta) ?? '';
        const s = el('select', { clase: 'form-select form-select-sm', id, 'data-ruta': ruta });
        opciones.forEach(([v, t]) => {
            const o = el('option', { value: v, texto: t });
            if (v === valor) o.selected = true;
            s.appendChild(o);
        });
        return el('div', {}, [el('label', { clase: 'form-label small mb-1', for: id, texto: etiqueta }), s]);
    }

    // ---------- personas ----------

    function tablaPersonas(ruta, conCargo, etiquetaCargo) {
        const lista = obtener(ruta) || [];
        if (!Array.isArray(obtener(ruta))) asignar(ruta, lista);
        const filas = lista.map((p, i) => {
            const rp = ruta + '.' + i;
            const columnas = [
                el('div', { clase: 'col-md' }, [campo(rp + '.nombre', null, { max: 150, ayuda: 'Nombre (con título: Dr., Dra., Mtro.…)' })]),
                conCargo ? el('div', { clase: 'col-md' }, [campo(rp + '.cargo', null, { max: 200, ayuda: etiquetaCargo || 'Cargo o función' })]) : null,
                el('div', { clase: 'col-md-auto text-end' }, [botonesOrden(ruta, i, lista.length)]),
            ];
            const fila = el('div', { clase: 'row g-2 align-items-center mb-1' }, columnas);
            if (p.revisar) {
                return el('div', { clase: 'cred-revisar rounded p-2 mb-2' }, [
                    fila,
                    el('div', { clase: 'small d-flex flex-wrap align-items-center gap-2 mt-1' }, [
                        icono('bi-exclamation-triangle-fill text-warning'),
                        el('span', { texto: 'Por revisar: ' + p.revisar }),
                        el('button', { type: 'button', clase: 'btn btn-sm btn-outline-success py-0', 'data-accion': 'revisado', 'data-ruta': rp + '.revisar', texto: 'Ya está revisado' }),
                    ]),
                ]);
            }
            return fila;
        });
        return el('div', {}, filas.concat([
            el('button', { type: 'button', clase: 'btn btn-sm btn-outline-primary mt-1', 'data-accion': 'agregar-persona', 'data-lista': ruta },
                [icono('bi-person-plus me-1'), 'Agregar persona']),
        ]));
    }

    // ---------- secciones ----------

    function cuerpoSeccion(s, i) {
        const ruta = 'secciones.' + i;
        const partes = [];
        if (s.tipo === 'autoridades' || s.tipo === 'equipo') {
            partes.push(tablaPersonas(ruta + '.personas', true));
        } else if (s.tipo === 'grupos' || s.tipo === 'casos') {
            if (!Array.isArray(s.grupos)) s.grupos = [];
            if (s.tipo === 'casos') {
                partes.push(el('p', { clase: 'small text-muted', texto: 'El juego arma esta sección con los autores y departamentos de cada expediente. Aquí agrega solo a quien no aparezca en los expedientes; escribe el departamento igual que en los casos (p. ej. «Departamento de Anatomía») para que se junte con él.' }));
            }
            s.grupos.forEach((g, j) => {
                const rg = ruta + '.grupos.' + j;
                partes.push(el('div', { clase: 'border rounded p-2 mb-2 bg-light' }, [
                    el('div', { clase: 'row g-2 align-items-end mb-2' }, [
                        el('div', { clase: 'col' }, [campo(rg + '.titulo', s.tipo === 'casos' ? 'Departamento' : 'Nombre del grupo', { max: 150 })]),
                        el('div', { clase: 'col-auto' }, [botonesOrden(ruta + '.grupos', j, s.grupos.length)]),
                    ]),
                    tablaPersonas(rg + '.personas', s.tipo !== 'casos', 'Función (opcional)'),
                ]));
            });
            partes.push(el('button', { type: 'button', clase: 'btn btn-sm btn-outline-primary', 'data-accion': 'agregar-grupo', 'data-lista': ruta + '.grupos' },
                [icono('bi-plus-lg me-1'), s.tipo === 'casos' ? 'Agregar departamento' : 'Agregar grupo']));
        } else if (s.tipo === 'minijuegos') {
            if (!Array.isArray(s.minijuegos)) s.minijuegos = [];
            partes.push(el('p', { clase: 'small text-muted', texto: 'Los minijuegos dados de alta en el catálogo de retos (EstRetos) se agregan solos. Escribe sus autores y su función (p. ej. Diseño, Desarrollo, Contenido médico).' }));
            s.minijuegos.forEach((m, j) => {
                const rm = ruta + '.minijuegos.' + j;
                const etiquetas = [];
                if (nuevos.has(m.reto)) etiquetas.push(el('span', { clase: 'hv-chip hv-chip-turquesa ms-2', texto: 'Nuevo en el catálogo' }));
                if (!enBd.has(m.reto)) etiquetas.push(el('span', { clase: 'hv-chip ms-2', texto: 'No está en el catálogo de retos' }));
                partes.push(el('div', { clase: 'border rounded p-2 mb-2' }, [
                    el('div', { clase: 'small text-muted mb-1' }, [el('code', { texto: m.reto })].concat(etiquetas)),
                    el('div', { clase: 'row g-2 align-items-end mb-2' }, [
                        el('div', { clase: 'col-md' }, [campo(rm + '.nombre', 'Nombre en el juego', { max: 120 })]),
                        el('div', { clase: 'col-md' }, [campo(rm + '.sistema', 'Sistema', { max: 60 })]),
                        el('div', { clase: 'col-md-auto' }, [botonesOrden(ruta + '.minijuegos', j, s.minijuegos.length)]),
                    ]),
                    tablaPersonas(rm + '.autores', true, 'Función (Diseño, Desarrollo…)'),
                ]));
            });
        }
        return partes;
    }

    function tarjetaSeccion(s, i) {
        const ruta = 'secciones.' + i;
        const abierta = abiertas.has(i);
        const total = conteo(s);
        const cabeza = el('div', { clase: 'd-flex flex-wrap align-items-center gap-2' }, [
            el('button', { type: 'button', clase: 'btn btn-link text-decoration-none p-0 fw-bold flex-grow-1 text-start', 'data-accion': 'plegar', 'data-indice': i },
                [icono((abierta ? 'bi-chevron-down' : 'bi-chevron-right') + ' me-2'), s.titulo || '(sin título)',
                    el('span', { clase: 'hv-chip ms-2', texto: (tipos[s.tipo] || s.tipo).split(' (')[0] }),
                    el('span', { clase: 'small text-muted ms-2', texto: total })]),
            botonesOrden('secciones', i, estado.secciones.length),
        ]);
        const hijos = [cabeza];
        if (abierta) {
            hijos.push(el('div', { clase: 'row g-2 mt-2' }, [
                el('div', { clase: 'col-md-5' }, [campo(ruta + '.titulo', 'Título', { max: 150 })]),
                el('div', { clase: 'col-md-3' }, [selector(ruta + '.tipo', 'Tipo', Object.entries(tipos).map(([k, t]) => [k, t.split(' (')[0]]))]),
                el('div', { clase: 'col-md-2' }, [selector(ruta + '.glifo', 'Ícono en el juego', glifos.map(g => [g, g]))]),
                el('div', { clase: 'col-md-2' }, [campo(ruta + '.id', 'Clave', { max: 40, ayuda: 'sin espacios' })]),
                el('div', { clase: 'col-12' }, [campo(ruta + '.nota', 'Nota bajo el título (opcional)', { area: true, max: 400 })]),
            ]));
            hijos.push(el('div', { clase: 'small text-muted my-2', texto: tipos[s.tipo] || '' }));
            hijos.push(el('div', {}, cuerpoSeccion(s, i)));
        }
        return el('div', { clase: 'hv-tarjeta p-3 mb-3' }, hijos);
    }

    function conteo(s) {
        const n = (l) => (Array.isArray(l) ? l.filter(p => p && (p.nombre || '').trim()).length : 0);
        if (s.tipo === 'autoridades' || s.tipo === 'equipo') return n(s.personas) + ' personas';
        if (s.tipo === 'grupos' || s.tipo === 'casos') {
            const g = s.grupos || [];
            return g.length + (s.tipo === 'casos' ? ' departamentos extra' : ' grupos') + ', ' + g.reduce((a, x) => a + n(x.personas), 0) + ' personas';
        }
        if (s.tipo === 'minijuegos') {
            const m = s.minijuegos || [];
            return m.length + ' minijuegos, ' + m.filter(x => n(x.autores) > 0).length + ' con autores';
        }
        return '';
    }

    function dibujar() {
        const pendientes = [];
        estado.secciones.forEach(s => {
            const revisar = (l) => (l || []).forEach(p => { if (p && p.revisar) pendientes.push(p.nombre); });
            revisar(s.personas);
            (s.grupos || []).forEach(g => revisar(g.personas));
            (s.minijuegos || []).forEach(m => revisar(m.autores));
        });

        const general = el('div', { clase: 'hv-tarjeta p-3 mb-3' }, [
            el('h2', { clase: 'h5', texto: 'Portada' }),
            el('div', { clase: 'row g-2' }, [
                el('div', { clase: 'col-md-6' }, [campo('titulo', 'Título', { max: 120 })]),
                el('div', { clase: 'col-md-3' }, [campo('subtitulo', 'Subtítulo', { max: 120 })]),
                el('div', { clase: 'col-md-3' }, [campo('lugarFecha', 'Lugar y fecha (al final)', { max: 120 })]),
                el('div', { clase: 'col-12' }, [campo('apoyo', 'Apoyo y financiamiento', { area: true, max: 600 })]),
            ]),
        ]);

        const aviso = pendientes.length
            ? el('div', { clase: 'alert alert-warning small' }, [icono('bi-exclamation-triangle me-1'),
                pendientes.length + ' nombres marcados para revisar (resaltados en amarillo): ' + pendientes.join(', ') + '.'])
            : null;

        const agregar = el('div', { clase: 'd-flex flex-wrap gap-2 align-items-center mb-2' }, [
            el('span', { clase: 'small text-muted', texto: 'Agregar sección:' }),
        ].concat(Object.entries(tipos).map(([k, t]) =>
            el('button', { type: 'button', clase: 'btn btn-sm btn-outline-primary', 'data-accion': 'agregar-seccion', 'data-tipo': k }, [icono('bi-plus-lg me-1'), t.split(' (')[0]]))));

        editor.replaceChildren(general, aviso || document.createTextNode(''),
            el('h2', { clase: 'h5 mt-4 mb-2', texto: 'Secciones (en el orden del juego)' }),
            ...estado.secciones.map(tarjetaSeccion), agregar);
        if (!vistaPrevia.classList.contains('d-none')) dibujarVistaPrevia();
    }

    // ---------- vista previa ----------

    function dibujarVistaPrevia() {
        const bloques = [
            el('div', { clase: 'text-center mb-3' }, [
                el('div', { clase: 'h3 fw-bold text-primary mb-0', texto: estado.titulo || '' }),
                el('div', { clase: 'text-success', texto: estado.subtitulo || '' }),
                el('div', { clase: 'small text-muted mt-1', texto: estado.apoyo || '' }),
            ]),
        ];
        const nombres = (l) => (l || []).filter(p => p && (p.nombre || '').trim());
        estado.secciones.forEach(s => {
            bloques.push(el('h3', { clase: 'h5 text-primary mt-4' }, [icono('bi-circle-fill me-2 small'), s.titulo || '']));
            if (s.nota) bloques.push(el('p', { clase: 'small text-muted', texto: s.nota }));
            if (s.tipo === 'autoridades' || s.tipo === 'equipo') {
                bloques.push(el('div', { clase: 'row g-2' }, nombres(s.personas).map(p =>
                    el('div', { clase: 'col-md-6' }, [el('div', { clase: 'fw-bold', texto: p.nombre }), el('div', { clase: 'small text-muted', texto: p.cargo || '' })]))));
            } else if (s.tipo === 'grupos' || s.tipo === 'casos') {
                if (s.tipo === 'casos') bloques.push(el('p', { clase: 'small fst-italic', texto: '(Aquí el juego agrega los departamentos y autores de los expedientes, con su número de casos.)' }));
                (s.grupos || []).forEach(g => bloques.push(el('div', { clase: 'border rounded p-2 mb-2' }, [
                    el('div', { clase: 'fw-bold text-primary', texto: g.titulo || '' }),
                    el('div', { clase: 'small', texto: nombres(g.personas).map(p => p.nombre + (p.cargo ? ' (' + p.cargo + ')' : '')).join(' · ') }),
                ])));
            } else if (s.tipo === 'minijuegos') {
                bloques.push(el('div', { clase: 'row g-2' }, (s.minijuegos || []).map(m =>
                    el('div', { clase: 'col-md-4' }, [el('div', { clase: 'border rounded p-2 h-100' }, [
                        el('div', { clase: 'fw-bold text-primary', texto: m.nombre || m.reto }),
                        el('div', { clase: 'small text-success', texto: m.sistema || '' }),
                        el('div', { clase: 'small', texto: nombres(m.autores).map(p => p.nombre + (p.cargo ? ' (' + p.cargo + ')' : '')).join('\n') }),
                    ])]))));
            }
        });
        bloques.push(el('div', { clase: 'text-center text-muted mt-4', texto: estado.lugarFecha || '' }));
        vistaPrevia.replaceChildren(el('h2', { clase: 'h5', texto: 'Vista previa (aproximada; el juego usa su propio diseño)' }), ...bloques);
    }

    // ---------- eventos ----------

    editor.addEventListener('input', (e) => {
        const ruta = e.target.dataset.ruta;
        if (!ruta) return;
        asignar(ruta, e.target.value);
        marcarCambios();
    });

    editor.addEventListener('change', (e) => {
        const ruta = e.target.dataset.ruta;
        if (!ruta || e.target.tagName !== 'SELECT') return;
        asignar(ruta, e.target.value);
        marcarCambios();
        if (ruta.endsWith('.tipo')) dibujar();   // cambia el cuerpo de la sección
    });

    editor.addEventListener('click', (e) => {
        const b = e.target.closest('button[data-accion]');
        if (!b) return;
        const accion = b.dataset.accion;
        const i = parseInt(b.dataset.indice, 10);
        const lista = b.dataset.lista ? obtener(b.dataset.lista) : null;

        if (accion === 'plegar') {
            if (abiertas.has(i)) abiertas.delete(i); else abiertas.add(i);
            dibujar();
            return;
        }
        if (accion === 'subir' || accion === 'bajar') {
            const j = accion === 'subir' ? i - 1 : i + 1;
            [lista[i], lista[j]] = [lista[j], lista[i]];
            if (b.dataset.lista === 'secciones') {
                const ai = abiertas.has(i), aj = abiertas.has(j);
                abiertas.delete(i); abiertas.delete(j);
                if (ai) abiertas.add(j);
                if (aj) abiertas.add(i);
            }
        } else if (accion === 'quitar') {
            const elemento = lista[i] || {};
            const nombre = elemento.titulo || elemento.nombre || elemento.reto || '';
            if (!confirm('¿Quitar «' + nombre + '»?')) return;
            lista.splice(i, 1);
            if (b.dataset.lista === 'secciones') {
                const nuevasAbiertas = [...abiertas].filter(x => x !== i).map(x => (x > i ? x - 1 : x));
                abiertas.clear();
                nuevasAbiertas.forEach(x => abiertas.add(x));
            }
        } else if (accion === 'agregar-persona') {
            lista.push({ nombre: '', cargo: '' });
        } else if (accion === 'agregar-grupo') {
            lista.push({ titulo: '', personas: [{ nombre: '' }] });
        } else if (accion === 'agregar-seccion') {
            const tipo = b.dataset.tipo;
            const s = { id: '', titulo: '', glifo: 'star', tipo };
            if (tipo === 'grupos' || tipo === 'casos') s.grupos = [];
            else if (tipo === 'minijuegos') s.minijuegos = [];
            else s.personas = [{ nombre: '', cargo: '' }];
            estado.secciones.push(s);
            abiertas.add(estado.secciones.length - 1);
        } else if (accion === 'revisado') {
            asignar(b.dataset.ruta, '');
        } else {
            return;
        }
        marcarCambios();
        dibujar();
    });

    document.getElementById('btn-vista-previa').addEventListener('click', () => {
        vistaPrevia.classList.toggle('d-none');
        if (!vistaPrevia.classList.contains('d-none')) {
            dibujarVistaPrevia();
            vistaPrevia.scrollIntoView({ behavior: 'smooth' });
        }
    });

    formulario.addEventListener('submit', (e) => {
        const boton = e.submitter;
        if (boton && boton.value === 'publicar' &&
            !confirm('¿Publicar los créditos? Los jugadores los verán la próxima vez que abran los créditos del juego.')) {
            e.preventDefault();
            return;
        }
        campoContenido.value = JSON.stringify(estado);
        hayCambios = false;
    });

    document.querySelectorAll('.form-restaurar').forEach(f => f.addEventListener('submit', (e) => {
        if (!confirm('¿Restaurar esta versión como borrador?' + (hayCambios ? ' Se perderán los cambios sin guardar del editor.' : ''))) {
            e.preventDefault();
            return;
        }
        hayCambios = false;
    }));

    window.addEventListener('beforeunload', (e) => {
        if (hayCambios) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    if (nuevos.size) {
        estadoCambios.textContent = 'Se agregaron minijuegos nuevos del catálogo: ' + [...nuevos].join(', ') + '. Guarda o publica para conservarlos.';
    }
    dibujar();
})();
