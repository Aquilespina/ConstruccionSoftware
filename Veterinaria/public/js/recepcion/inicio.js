// Inicio de recepción: cifras, flujo del día y pacientes hospitalizados
document.addEventListener('DOMContentLoaded', () => {
    const $ = (id) => document.getElementById(id);
    const e = window.escaparHtml;
    const filtro = $('flujo-filtro');
    const estados = {
        Programada: ['En espera', 'status-pending'],
        Completada: ['Completada', 'status-completed'],
        Cancelada: ['Cancelada', 'status-cancelled'],
    };
    let citas = [];
    let elegido = '';

    function pintarFlujo() {
        filtro.querySelectorAll('button').forEach((b) => {
            const estado = b.dataset.estado;
            b.setAttribute('aria-pressed', String(estado === elegido));
            b.querySelector('span').textContent = `(${citas.filter((c) => !estado || c.estado === estado).length})`;
        });
        const visibles = citas.filter((c) => !elegido || c.estado === elegido);
        $('flujo-diario').innerHTML = visibles.map((c) => {
            const [texto, clase] = estados[c.estado] || [c.estado, ''];
            return `
            <tr>
                <td class="mono">${e(c.hora || '—')}</td>
                <td><span class="dato">${e(c.paciente)}</span><br><small>${e([c.especie, c.tipo_cita].filter(Boolean).join(' · '))}</small></td>
                <td>${e(c.propietario)}${c.telefono ? `<br><small>Tel. ${e(c.telefono)}</small>` : ''}</td>
                <td>${e(c.profesional)}</td>
                <td><span class="status-badge ${clase}">${e(texto)}</span></td>
                <td>${c.estado === 'Programada'
                    ? `<button type="button" class="btn-outline" data-completar="${Number(c.id_cita)}">Completar</button>`
                    : `<a class="btn-secondary" href="${window.INICIO.citas}">Ver</a>`}</td>
            </tr>`;
        }).join('') || `<tr><td colspan="6" class="empty-state">${citas.length ? 'No hay citas en ese estado' : 'No hay citas registradas para hoy'}</td></tr>`;
    }

    async function cargar() {
        try {
            const respuesta = await fetch('/api/dashboard/recepcion', { headers: { Accept: 'application/json' }, cache: 'no-store' });
            const datos = await window.leerRespuesta(respuesta);
            $('citas-hoy').textContent = datos.citas_hoy;
            $('pacientes-nuevos').textContent = datos.pacientes_nuevos;
            $('consultas-pendientes').textContent = datos.consultas_pendientes;
            $('hospitalizaciones').textContent = datos.hospitalizaciones;

            citas = datos.flujo_diario;
            pintarFlujo();

            $('profesionales-hoy').innerHTML = datos.profesionales.map((p) => `
                <div class="fila">
                    <span class="stat-icon tono-marca"><span class="icono" aria-hidden="true">stethoscope</span></span>
                    <div class="fila-cuerpo"><div class="fila-titulo">${e(p.nombre)}</div><p class="fila-texto">${e(p.detalle || '—')}</p></div>
                    <span class="status-badge ${p.citas ? 'status-pending' : 'status-active'}">${p.citas ? `${Number(p.citas)} en espera` : 'Sin citas en espera'}</span>
                </div>`).join('') || '<p class="empty-state">No hay profesionales activos</p>';

            $('hospitalizaciones-activas').innerHTML = datos.hospitalizaciones_activas.map((h) => `
                <a class="fila" href="${window.INICIO.hospitalizaciones}/${Number(h.id)}">
                    <div class="fila-cuerpo">
                        <div class="fila-titulo">${e(h.paciente)}${h.especie ? ` · ${e(h.especie)}` : ''} <span class="status-badge status-${e(h.estado.toLowerCase())}">${e(h.estado)}</span></div>
                        <p class="fila-texto">Prop. ${e(h.propietario)}\nIngreso: ${e(h.fecha_ingreso)}</p>
                    </div>
                </a>`).join('') || '<p class="empty-state">No hay pacientes hospitalizados</p>';
        } catch (error) {
            console.error('Inicio:', error);
        }
    }

    filtro.addEventListener('click', (ev) => {
        const boton = ev.target.closest('button');
        if (!boton) return;
        elegido = boton.dataset.estado;
        pintarFlujo();
    });

    $('flujo-diario').addEventListener('click', async (ev) => {
        const boton = ev.target.closest('[data-completar]');
        if (!boton || !await window.confirmar('¿Marcar esta cita como completada?', { accion: 'Completar' })) return;
        boton.disabled = true;
        try {
            const respuesta = await fetch(`${window.INICIO.citas}/${boton.dataset.completar}/estado`, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: new URLSearchParams({ _method: 'PATCH', estado: 'Completada' }),
            });
            const datos = await window.leerRespuesta(respuesta);
            window.avisar(datos.message, 'success');
            cargar();
        } catch (error) {
            window.avisar(error.message, 'error');
            boton.disabled = false;
        }
    });

    cargar();
    setInterval(() => { if (!document.hidden) cargar(); }, 15000);
});
