// Mascotas, Finanzas, Inventario, Configuración, Reportes y buscador del panel
document.addEventListener('DOMContentLoaded', () => {
    const { pedir, escapar: e, moneda, fecha } = window.panelApi;
    const $ = (id) => document.getElementById(id);
    const avisar = (modulo, texto, tipo) => window.panelApi.mensaje(document.querySelector(`#mod-${modulo} .mensajes`), texto, tipo);
    const vacia = (columnas, texto) => `<tr><td colspan="${columnas}" style="text-align: center; padding: 20px;">${e(texto)}</td></tr>`;
    const insignia = (texto, clase) => `<span class="status-badge status-${clase}">${e(texto)}</span>`;

    // Ejecuta una acción con el botón bloqueado y muestra el resultado
    async function ejecutar(modulo, boton, accion) {
        if (boton) boton.disabled = true;
        try {
            const json = await accion();
            if (json?.message) avisar(modulo, json.message, 'success');
            return true;
        } catch (error) {
            avisar(modulo, error.message, 'error');
            return false;
        } finally {
            if (boton) boton.disabled = false;
        }
    }

    document.querySelectorAll('[data-mostrar]').forEach((b) => b.addEventListener('click', () => { $(b.dataset.mostrar).hidden = false; }));
    document.querySelectorAll('[data-ocultar]').forEach((b) => b.addEventListener('click', () => {
        $(b.dataset.ocultar).reset();
        $(b.dataset.ocultar).hidden = true;
    }));

    // ── Mascotas ─────────────────────────────────────────────────────
    let mascotas = [];
    let propietarios = [];
    let mascotaId = null;
    const SIN_REGISTRO = 'Sin registro';

    async function cargarMascotas() {
        await ejecutar('mascotas', null, async () => {
            const datos = await pedir('/admin/mascotas');
            mascotas = datos.mascotas;
            propietarios = datos.propietarios;
            const personas = [...new Set(mascotas.map((m) => m.registrado_por || SIN_REGISTRO))].sort();
            const filtro = $('mascotasPersona');
            const elegida = filtro.value;
            filtro.replaceChildren(new Option('Registradas por cualquier persona', ''), ...personas.map((p) => new Option(p, p)));
            filtro.value = personas.includes(elegida) ? elegida : '';
            pintarMascotas();
        });
    }

    function pintarMascotas() {
        const texto = $('mascotasTexto').value.trim().toLowerCase();
        const persona = $('mascotasPersona').value;
        const visibles = mascotas.filter((m) =>
            (!persona || (m.registrado_por || SIN_REGISTRO) === persona)
            && [m.nombre, m.especie, m.raza, m.propietario].some((v) => String(v ?? '').toLowerCase().includes(texto)));

        $('mascotasTabla').innerHTML = visibles.map((m) => `
            <tr>
                <td>${e(m.nombre)}</td>
                <td>${e(m.especie || '—')}</td>
                <td>${e(m.raza || '—')}</td>
                <td>${e(m.propietario || '—')}</td>
                <td>${m.registrado_por ? `<strong>${e(m.registrado_por)}</strong><br><small>${e(m.rol)}</small>` : SIN_REGISTRO}</td>
                <td>${fecha(m.fecha_registro)}</td>
                <td>${m.estado === 'activo' ? insignia('Activa', 'active') : insignia('Inactiva', 'inactive')}</td>
                <td>
                    <button type="button" class="btn-outline" data-accion="ver" data-id="${Number(m.id_mascota)}">Ver</button>
                    <button type="button" class="btn-outline" data-accion="editar" data-id="${Number(m.id_mascota)}">Editar</button>
                    <button type="button" class="btn-secondary" data-accion="eliminar" data-id="${Number(m.id_mascota)}">Eliminar</button>
                </td>
            </tr>`).join('') || vacia(8, mascotas.length ? 'Ninguna mascota coincide con el filtro' : 'No hay mascotas registradas');
    }

    function abrirMascota(mascota = null) {
        const form = $('mascotaForm');
        form.reset();
        mascotaId = mascota?.id_mascota ?? null;
        $('mascotaDetalle').hidden = true;
        $('mascotaTitulo').textContent = mascota ? 'Editar Mascota' : 'Nueva Mascota';
        $('mascPropietario').replaceChildren(new Option('Seleccionar propietario', ''), ...propietarios.map((p) => new Option(p.nombre, p.id_propietario)));
        if (mascota) {
            ['nombre', 'id_propietario', 'raza', 'edad', 'peso', 'estado', 'historial_medico'].forEach((c) => { form.elements[c].value = mascota[c] ?? ''; });
            ['especie', 'sexo'].forEach((c) => { form.elements[c].value = String(mascota[c] ?? '').toLowerCase(); });
        }
        form.hidden = false;
        form.scrollIntoView({ behavior: 'smooth', block: 'center' });
        form.elements.nombre.focus({ preventScroll: true });
    }

    function verMascota(m) {
        const datos = {
            Propietario: m.propietario?.nombre, Teléfono: m.propietario?.telefono, Correo: m.propietario?.correo,
            Especie: m.especie, Raza: m.raza, Sexo: m.sexo,
            Edad: m.edad === null ? null : `${m.edad} años`, Peso: m.peso === null ? null : `${m.peso} kg`,
            Estado: m.estado === 'activo' ? 'Activa' : 'Inactiva',
            'Registrada por': m.registrada_por || SIN_REGISTRO, 'Fecha de registro': fecha(m.fecha_registro),
            'Total de citas': m.total_citas, 'Última visita': fecha(m.ultima_visita), 'Historial médico': m.historial_medico,
        };
        $('mascotaForm').hidden = true;
        $('detalleTitulo').textContent = m.nombre;
        $('detalleDatos').innerHTML = Object.entries(datos).map(([k, v]) => `<div><dt>${e(k)}</dt><dd>${e(v ?? '—')}</dd></div>`).join('');
        $('mascotaDetalle').hidden = false;
        $('mascotaDetalle').scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    $('nuevaMascota').addEventListener('click', () => abrirMascota());
    $('cerrarDetalle').addEventListener('click', () => { $('mascotaDetalle').hidden = true; });
    $('mascotasTabla').addEventListener('click', async (ev) => {
        const boton = ev.target.closest('[data-accion]');
        if (!boton) return;
        const url = `/admin/mascotas/${boton.dataset.id}`;

        if (boton.dataset.accion === 'eliminar') {
            if (!confirm('¿Eliminar esta mascota? No se puede deshacer.')) return;
            if (await ejecutar('mascotas', boton, () => pedir(url, null, 'DELETE'))) {
                $('mascotaForm').hidden = true;
                $('mascotaDetalle').hidden = true;
                cargarMascotas();
            }
            return;
        }
        await ejecutar('mascotas', boton, async () => {
            const mascota = await pedir(url);
            (boton.dataset.accion === 'editar' ? abrirMascota : verMascota)(mascota);
        });
    });
    $('mascotaForm').addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const form = ev.target;
        const url = mascotaId ? `/admin/mascotas/${mascotaId}` : '/admin/mascotas';
        if (await ejecutar('mascotas', ev.submitter, () => pedir(url, new FormData(form), mascotaId ? 'PUT' : 'POST'))) {
            form.hidden = true;
            cargarMascotas();
        }
    });
    $('mascotasTexto').addEventListener('input', pintarMascotas);
    $('mascotasPersona').addEventListener('change', pintarMascotas);

    // ── Finanzas ─────────────────────────────────────────────────────
    async function cargarFinanzas() {
        const mes = $('finanzasMes').value;
        if (!mes) return;
        await ejecutar('finanzas', null, async () => {
            const { totales, movimientos } = await pedir(`/admin/finanzas?mes=${encodeURIComponent(mes)}`);
            if (mes !== $('finanzasMes').value) return;
            document.querySelectorAll('[data-total]').forEach((el) => { el.textContent = moneda(totales[el.dataset.total]); });
            $('finanzasTabla').innerHTML = movimientos.map((m) => `
                <tr>
                    <td>${fecha(m.fecha)}</td>
                    <td>${e(m.concepto)}</td>
                    <td>${e(m.categoria)}</td>
                    <td>${moneda(m.monto)}</td>
                    <td>${m.tipo === 'ingreso' ? insignia('Ingreso', 'active') : insignia('Gasto', 'inactive')}</td>
                    <td>${e(m.registrado_por || '—')}</td>
                    <td>${m.id ? `<button type="button" class="btn-secondary" data-eliminar="${Number(m.id)}">Eliminar</button>` : '<a class="btn-outline" href="/recepcion/honorarios">Ver</a>'}</td>
                </tr>`).join('') || vacia(7, 'No hay movimientos en este mes');
        });
    }

    $('finanzasMes').addEventListener('change', cargarFinanzas);
    $('finanzasForm').addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const form = ev.target;
        const datos = new FormData(form);
        if (await ejecutar('finanzas', ev.submitter, () => pedir('/admin/finanzas', datos, 'POST'))) {
            $('finanzasMes').value = datos.get('fecha').substring(0, 7);
            form.reset();
            form.hidden = true;
            cargarFinanzas();
        }
    });
    $('finanzasTabla').addEventListener('click', async (ev) => {
        const boton = ev.target.closest('[data-eliminar]');
        if (!boton || !confirm('¿Eliminar este movimiento? No se puede deshacer.')) return;
        if (await ejecutar('finanzas', boton, () => pedir(`/admin/finanzas/${boton.dataset.eliminar}`, null, 'DELETE'))) cargarFinanzas();
    });

    // ── Inventario ───────────────────────────────────────────────────
    let productos = [];
    let productoId = null;

    async function cargarInventario() {
        await ejecutar('inventario', null, async () => {
            productos = await pedir('/admin/inventario');
            $('inventarioTabla').innerHTML = productos.map((p) => {
                const estado = !p.activo ? insignia('Inactivo', 'inactive')
                    : p.stock <= p.stock_minimo ? insignia('Stock bajo', 'pending') : insignia('Disponible', 'active');
                const id = Number(p.id_producto);
                return `
                <tr>
                    <td>${e(p.nombre)}</td>
                    <td>${e(p.categoria)}</td>
                    <td>${Number(p.stock)}</td>
                    <td>${Number(p.stock_minimo)}</td>
                    <td>${moneda(p.precio)}</td>
                    <td>${estado}</td>
                    <td>
                        <button type="button" class="btn-outline" data-accion="editar" data-id="${id}">Editar</button>
                        <button type="button" class="btn-outline" data-accion="stock" data-id="${id}">Ajustar stock</button>
                        <button type="button" class="${p.activo ? 'btn-secondary' : 'btn-outline'}" data-accion="estado" data-id="${id}">${p.activo ? 'Desactivar' : 'Activar'}</button>
                    </td>
                </tr>`;
            }).join('') || vacia(7, 'No hay productos registrados');
        });
    }

    function abrirProducto(producto = null) {
        const form = $('productoForm');
        form.reset();
        $('stockForm').hidden = true;
        productoId = producto?.id_producto ?? null;
        $('productoTitulo').textContent = producto ? 'Editar Producto' : 'Nuevo Producto';
        $('prodStockGrupo').hidden = Boolean(producto);
        form.elements.stock.disabled = Boolean(producto);
        if (producto) ['nombre', 'categoria', 'stock_minimo', 'precio'].forEach((c) => { form.elements[c].value = producto[c]; });
        form.hidden = false;
        form.elements.nombre.focus();
    }

    $('nuevoProducto').addEventListener('click', () => abrirProducto());
    $('productoForm').addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const form = ev.target;
        const url = productoId ? `/admin/inventario/${productoId}` : '/admin/inventario';
        if (await ejecutar('inventario', ev.submitter, () => pedir(url, new FormData(form), productoId ? 'PUT' : 'POST'))) {
            form.hidden = true;
            cargarInventario();
        }
    });
    $('inventarioTabla').addEventListener('click', async (ev) => {
        const boton = ev.target.closest('[data-accion]');
        const producto = boton && productos.find((p) => String(p.id_producto) === boton.dataset.id);
        if (!producto) return;

        if (boton.dataset.accion === 'editar') {
            abrirProducto(producto);
        } else if (boton.dataset.accion === 'stock') {
            productoId = producto.id_producto;
            $('productoForm').hidden = true;
            $('stockForm').reset();
            $('stockTitulo').textContent = `Ajustar stock de ${producto.nombre} (actual: ${producto.stock})`;
            $('stockForm').hidden = false;
            $('stockCantidad').focus();
        } else {
            const datos = new FormData();
            datos.set('estado', producto.activo ? 'inactivo' : 'activo');
            if (await ejecutar('inventario', boton, () => pedir(`/admin/inventario/${producto.id_producto}/estado`, datos, 'PATCH'))) cargarInventario();
        }
    });
    $('stockForm').addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const datos = new FormData();
        datos.set('cantidad', Number($('stockCantidad').value) * Number($('stockTipo').value));
        if (await ejecutar('inventario', ev.submitter, () => pedir(`/admin/inventario/${productoId}/stock`, datos, 'PATCH'))) {
            ev.target.hidden = true;
            cargarInventario();
        }
    });

    // ── Configuración ────────────────────────────────────────────────
    $('configuracionForm').addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const datos = new FormData(ev.target);
        if (await ejecutar('configuracion', ev.submitter, () => pedir(ev.target.action, datos, 'PUT'))) {
            document.querySelector('.brand-name').textContent = datos.get('nombre');
        }
    });

    // ── Reportes ─────────────────────────────────────────────────────
    document.querySelectorAll('[data-reporte]').forEach((enlace) => enlace.addEventListener('click', (ev) => {
        ev.preventDefault();
        const desde = $('repDesde').value;
        const hasta = $('repHasta').value;
        if (!desde || !hasta || desde > hasta) {
            avisar('reportes', 'Elige un período válido: la fecha final no puede ser anterior a la inicial.', 'error');
            return;
        }
        window.location.href = `/admin/reportes/${enlace.dataset.reporte}?desde=${desde}&hasta=${hasta}`;
    }));

    // ── Buscador ─────────────────────────────────────────────────────
    const buscador = $('panelBuscar');
    const resultados = $('panelResultados');
    let espera;
    buscador.addEventListener('input', () => {
        clearTimeout(espera);
        const texto = buscador.value.trim();
        resultados.hidden = true;
        if (texto.length < 2) return;
        espera = setTimeout(async () => {
            try {
                const { grupos } = await pedir(`/recepcion/buscar?q=${encodeURIComponent(texto)}`);
                if (texto !== buscador.value.trim()) return;
                resultados.innerHTML = grupos.map((g) => `<strong>${e(g.modulo)}</strong>${g.items.map((i) =>
                    `<a href="${e(i.url)}"${g.modulo === 'Mascotas' ? ' data-mascotas' : ''}>${e(i.titulo)}<small>${e(i.subtitulo)}</small></a>`).join('')}`).join('')
                    || '<p>Sin resultados</p>';
            } catch (error) {
                resultados.textContent = error.message;
            }
            resultados.hidden = false;
        }, 300);
    });
    // Las mascotas se abren en el propio panel, no en la pantalla de recepción
    resultados.addEventListener('click', (ev) => {
        if (!ev.target.closest('[data-mascotas]')) return;
        ev.preventDefault();
        resultados.hidden = true;
        $('mascotasPersona').value = '';
        $('mascotasTexto').value = buscador.value.trim();
        document.querySelector('.nav-item[data-target="mascotas"]').click();
    });
    buscador.addEventListener('keydown', (ev) => { if (ev.key === 'Escape') resultados.hidden = true; });
    document.addEventListener('click', (ev) => { if (!ev.target.closest('.search-container')) resultados.hidden = true; });

    // Cada módulo se carga al abrirlo, para mostrar siempre lo último registrado
    const cargas = { mascotas: cargarMascotas, finanzas: cargarFinanzas, inventario: cargarInventario };
    document.querySelectorAll('.nav-item[data-target]').forEach((item) => item.addEventListener('click', () => cargas[item.dataset.target]?.()));
});
