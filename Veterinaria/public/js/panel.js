// Mascotas, Finanzas, Inventario, Configuración, Reportes y buscador del panel
document.addEventListener('DOMContentLoaded', () => {
    const { pedir, escapar: e, moneda, fecha } = window.panelApi;
    const $ = (id) => document.getElementById(id);
    const avisar = window.avisar;
    const vacia = (columnas, texto) => `<tr><td colspan="${columnas}" style="text-align: center; padding: 20px;">${e(texto)}</td></tr>`;
    const insignia = (texto, clase) => `<span class="status-badge status-${clase}">${e(texto)}</span>`;

    // Ejecuta una acción con el botón bloqueado y muestra el resultado
    async function ejecutar(boton, accion) {
        const form = boton?.form;
        if (form) window.erroresFormulario.limpiar(form);
        if (boton) boton.disabled = true;
        try {
            const json = await accion();
            if (json?.message) avisar(json.message, 'success');
            return true;
        } catch (error) {
            if (form) window.mostrarErrorGuardar(form, error);
            else avisar(error.message, 'error');
            return false;
        } finally {
            if (boton) boton.disabled = false;
        }
    }

    // Los errores se marcan en cada campo, como en las demás secciones, y no con la burbuja del navegador
    document.querySelectorAll('.module form').forEach((form) => {
        form.noValidate = true;
        form.addEventListener('submit', (ev) => {
            if (window.erroresFormulario.validar(form)) return;
            ev.preventDefault();
            ev.stopImmediatePropagation();
        }, true);
        form.addEventListener('reset', () => window.erroresFormulario.limpiar(form));
    });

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
        await ejecutar(null, async () => {
            const datos = await pedir('/admin/mascotas');
            mascotas = datos.mascotas;
            propietarios = datos.propietarios;
            const personas = [...new Set(mascotas.map((m) => m.registrado_por || SIN_REGISTRO))].sort();
            const filtro = $('mascotasPersona');
            const elegida = filtro.value;
            filtro.replaceChildren(new Option('Registradas por cualquier persona', ''), ...personas.map((p) => new Option(p, p)));
            filtro.value = personas.includes(elegida) ? elegida : '';
            const mes = new Date().toLocaleDateString('sv-SE').slice(0, 7);
            $('mascotasTotal').textContent = mascotas.length;
            $('mascotasActivas').textContent = mascotas.filter((m) => m.estado === 'activo').length;
            $('mascotasNuevas').textContent = mascotas.filter((m) => String(m.fecha_registro ?? '').startsWith(mes)).length;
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
                <td><span class="dato">${e(m.nombre)}</span></td>
                <td>${e(m.especie || '—')}</td>
                <td>${e(m.raza || '—')}</td>
                <td>${e(m.propietario || '—')}</td>
                <td>${m.registrado_por ? `<strong>${e(m.registrado_por)}</strong><br><small>${e(m.rol)}</small>` : SIN_REGISTRO}</td>
                <td>${fecha(m.fecha_registro)}</td>
                <td>${m.estado === 'activo' ? insignia('Activa', 'active') : insignia('Inactiva', 'inactive')}</td>
                <td>
                    <button type="button" class="btn-outline" data-accion="ver" data-id="${Number(m.id_mascota)}">Ver</button>
                    <button type="button" class="btn-secondary" data-accion="editar" data-id="${Number(m.id_mascota)}">Editar</button>
                    <button type="button" class="btn-danger" data-accion="eliminar" data-id="${Number(m.id_mascota)}">Eliminar</button>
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
            if (!await window.confirmar('¿Eliminar esta mascota? No se puede deshacer.', { accion: 'Eliminar', peligro: true })) return;
            if (await ejecutar(boton, () => pedir(url, null, 'DELETE'))) {
                $('mascotaForm').hidden = true;
                $('mascotaDetalle').hidden = true;
                cargarMascotas();
            }
            return;
        }
        await ejecutar(boton, async () => {
            const mascota = await pedir(url);
            (boton.dataset.accion === 'editar' ? abrirMascota : verMascota)(mascota);
        });
    });
    $('mascotaForm').addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const form = ev.target;
        const url = mascotaId ? `/admin/mascotas/${mascotaId}` : '/admin/mascotas';
        if (await ejecutar(ev.submitter, () => pedir(url, new FormData(form), mascotaId ? 'PUT' : 'POST'))) {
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
        await ejecutar(null, async () => {
            const { totales, movimientos } = await pedir(`/admin/finanzas?mes=${encodeURIComponent(mes)}`);
            if (mes !== $('finanzasMes').value) return;
            document.querySelectorAll('[data-total]').forEach((el) => { el.textContent = moneda(totales[el.dataset.total]); });
            $('finanzasTabla').innerHTML = movimientos.map((m) => `
                <tr>
                    <td>${fecha(m.fecha)}</td>
                    <td>${e(m.concepto)}</td>
                    <td>${e(m.categoria)}</td>
                    <td class="num"><span class="dato">${moneda(m.monto)}</span></td>
                    <td>${m.tipo === 'ingreso' ? insignia('Ingreso', 'active') : insignia('Gasto', 'inactive')}</td>
                    <td>${e(m.registrado_por || '—')}</td>
                    <td>${m.id ? `<button type="button" class="btn-danger" data-eliminar="${Number(m.id)}">Eliminar</button>` : '<a class="btn-outline" href="/admin/honorarios">Ver</a>'}</td>
                </tr>`).join('') || vacia(7, 'No hay movimientos en este mes');
        });
    }

    $('finanzasMes').addEventListener('change', cargarFinanzas);
    $('finanzasForm').addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const form = ev.target;
        const datos = new FormData(form);
        if (await ejecutar(ev.submitter, () => pedir('/admin/finanzas', datos, 'POST'))) {
            $('finanzasMes').value = datos.get('fecha').substring(0, 7);
            form.reset();
            form.hidden = true;
            cargarFinanzas();
        }
    });
    $('finanzasTabla').addEventListener('click', async (ev) => {
        const boton = ev.target.closest('[data-eliminar]');
        if (!boton || !await window.confirmar('¿Eliminar este movimiento? No se puede deshacer.', { accion: 'Eliminar', peligro: true })) return;
        if (await ejecutar(boton, () => pedir(`/admin/finanzas/${boton.dataset.eliminar}`, null, 'DELETE'))) cargarFinanzas();
    });

    // ── Inventario ───────────────────────────────────────────────────
    let productos = [];
    let productoId = null;

    async function cargarInventario() {
        await ejecutar(null, async () => {
            productos = await pedir('/admin/inventario');
            const activos = productos.filter((p) => p.activo);
            $('inventarioActivos').textContent = activos.length;
            $('inventarioBajo').textContent = activos.filter((p) => p.stock <= p.stock_minimo).length;
            $('inventarioValor').textContent = moneda(activos.reduce((suma, p) => suma + p.stock * p.precio, 0));
            $('inventarioTabla').innerHTML = productos.map((p) => {
                const estado = !p.activo ? insignia('Inactivo', 'inactive')
                    : p.stock <= p.stock_minimo ? insignia('Stock bajo', 'pending') : insignia('Disponible', 'active');
                const id = Number(p.id_producto);
                return `
                <tr>
                    <td><span class="dato">${e(p.nombre)}</span></td>
                    <td>${e(p.categoria)}</td>
                    <td>${Number(p.stock)}</td>
                    <td>${Number(p.stock_minimo)}</td>
                    <td>${moneda(p.precio)}</td>
                    <td>${estado}</td>
                    <td>
                        <button type="button" class="btn-secondary" data-accion="editar" data-id="${id}">Editar</button>
                        <button type="button" class="btn-secondary" data-accion="stock" data-id="${id}">Ajustar stock</button>
                        <button type="button" class="${p.activo ? 'btn-danger' : 'btn-outline'}" data-accion="estado" data-id="${id}">${p.activo ? 'Desactivar' : 'Activar'}</button>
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
        if (await ejecutar(ev.submitter, () => pedir(url, new FormData(form), productoId ? 'PUT' : 'POST'))) {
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
            if (producto.activo && !await window.confirmar(`¿Desactivar ${producto.nombre}? Podrás activarlo de nuevo.`, { accion: 'Desactivar', peligro: true })) return;
            const datos = new FormData();
            datos.set('estado', producto.activo ? 'inactivo' : 'activo');
            if (await ejecutar(boton, () => pedir(`/admin/inventario/${producto.id_producto}/estado`, datos, 'PATCH'))) cargarInventario();
        }
    });
    $('stockForm').addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const datos = new FormData();
        datos.set('cantidad', Number($('stockCantidad').value) * Number($('stockTipo').value));
        if (await ejecutar(ev.submitter, () => pedir(`/admin/inventario/${productoId}/stock`, datos, 'PATCH'))) {
            ev.target.hidden = true;
            cargarInventario();
        }
    });

    // ── Configuración ────────────────────────────────────────────────
    $('configuracionForm').addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const datos = new FormData(ev.target);
        if (await ejecutar(ev.submitter, () => pedir(ev.target.action, datos, 'PUT'))) {
            document.querySelector('.brand-name').textContent = datos.get('nombre');
        }
    });

    // ── Reportes ─────────────────────────────────────────────────────
    const periodoValido = () => {
        const [desde, hasta] = [$('repDesde').value, $('repHasta').value];
        return desde && hasta && desde <= hasta ? `desde=${desde}&hasta=${hasta}` : null;
    };
    const avisoPeriodo = () => avisar('Elige un período válido: la fecha final no puede ser anterior a la inicial.', 'error');

    document.querySelectorAll('[data-reporte]').forEach((enlace) => enlace.addEventListener('click', (ev) => {
        ev.preventDefault();
        const periodo = periodoValido();
        if (!periodo) return avisoPeriodo();
        window.location.href = `/admin/reportes/${enlace.dataset.reporte}?${periodo}`;
    }));

    const barra = (texto, valor, maximo, { cifra = valor, tono = 'marca', minimo = null } = {}) => `
        <div class="barra">
            <div class="barra-texto"><span>${e(texto)}</span><span class="mono">${e(cifra)}</span></div>
            <div class="barra-fondo"><span class="barra-valor tono-${tono}" style="width:${maximo ? Math.min(100, (valor / maximo) * 100) : 0}%"></span>${minimo === null ? '' : `<span class="barra-minimo" style="left:${Math.min(100, (minimo / maximo) * 100)}%"></span>`}</div>
        </div>`;
    const barras = (datos, vacio) => {
        const filas = Object.entries(datos);
        const maximo = Math.max(...filas.map(([, v]) => v), 1);
        return filas.map(([k, v]) => barra(k, v, maximo)).join('') || `<p class="empty-state">${e(vacio)}</p>`;
    };

    async function cargarReportes() {
        const periodo = periodoValido();
        if (!periodo) return avisoPeriodo();
        await ejecutar(null, async () => {
            const r = await pedir(`/admin/reportes/resumen?${periodo}`);
            if (periodo !== periodoValido()) return;
            const suma = (datos) => Object.values(datos).reduce((a, b) => a + b, 0);
            const cifras = {
                consultas: r.consultas.total, balance: moneda(r.finanzas.balance), alertas: r.inventario.alertas,
                procedimientos: suma(r.procedimientos), usuarios: suma(r.usuarios), ingresos: moneda(r.finanzas.ingresos), medicos: suma(r.medicos),
            };
            document.querySelectorAll('[data-cifra]').forEach((el) => { el.textContent = cifras[el.dataset.cifra]; });

            window.graficas.lineas($('repConsultas'), r.consultas.dias.map((d) => d.dia), [
                { nombre: 'Consultas y otras', color: 'var(--serie-1)', valores: r.consultas.dias.map((d) => d.general) },
                { nombre: 'Urgencias', color: 'var(--serie-2)', valores: r.consultas.dias.map((d) => d.urgencias) },
            ]);
            window.graficas.barras($('repFinanzas'), r.finanzas.meses.map((m) => m.mes), [
                { nombre: 'Ingresos', color: 'var(--serie-2)', valores: r.finanzas.meses.map((m) => m.ingresos) },
                { nombre: 'Gastos', color: 'var(--serie-gasto)', valores: r.finanzas.meses.map((m) => m.gastos) },
            ], { antes: '$' });
            $('repUsuarios').innerHTML = barras(r.usuarios, 'No hay usuarios');
            $('repMedicos').innerHTML = barras(r.medicos, 'Sin consultas completadas en el período');
            $('repProcedimientos').innerHTML = barras(r.procedimientos, 'Sin atenciones completadas en el período');
            $('repInventario').innerHTML = r.inventario.productos.map((p) => {
                const bajo = p.stock <= p.stock_minimo;
                return barra(p.nombre, p.stock, Math.max(p.stock, p.stock_minimo * 2, 1), {
                    cifra: `${p.stock} uds. (mín. ${p.stock_minimo})${bajo ? ' · bajo' : ''}`, tono: bajo ? 'rojo' : 'marca', minimo: p.stock_minimo,
                });
            }).join('') || '<p class="empty-state">No hay productos activos</p>';
        });
    }

    $('repPeriodos').addEventListener('click', (ev) => {
        const boton = ev.target.closest('button');
        if (!boton) return;
        const dia = (n) => { const f = new Date(); f.setDate(f.getDate() - n); return f.toLocaleDateString('sv-SE'); };
        $('repDesde').value = dia(Number(boton.dataset.dias) - 1);
        $('repHasta').value = dia(0);
        $('repPeriodos').querySelectorAll('button').forEach((b) => b.setAttribute('aria-pressed', String(b === boton)));
        cargarReportes();
    });
    ['repDesde', 'repHasta'].forEach((id) => $(id).addEventListener('change', () => {
        $('repPeriodos').querySelectorAll('button').forEach((b) => b.setAttribute('aria-pressed', 'false'));
        cargarReportes();
    }));

    // Al llegar desde el buscador, la lista de mascotas ya sale filtrada
    const buscada = new URLSearchParams(window.location.search).get('q');
    if (buscada) {
        $('mascotasTexto').value = buscada;
        window.history.replaceState(null, '', window.location.pathname + window.location.hash);
    }

    // Cada módulo se carga al abrirlo, para mostrar siempre lo último registrado
    const cargas = { mascotas: cargarMascotas, finanzas: cargarFinanzas, inventario: cargarInventario, reportes: cargarReportes };
    document.addEventListener('panel:modulo', (ev) => cargas[ev.detail]?.());
    cargas[window.location.hash.slice(1)]?.();
});
