document.addEventListener('DOMContentLoaded', function () {

    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    // ── Fecha de ingreso: readonly + valor actual ──────────────────────
    const fechaInput = document.getElementById('hospitalizacion-fecha-ingreso');
    if (fechaInput) {
        const ahora = new Date();
        const pad   = n => String(n).padStart(2, '0');
        fechaInput.value = `${ahora.getFullYear()}-${pad(ahora.getMonth()+1)}-${pad(ahora.getDate())}T${pad(ahora.getHours())}:${pad(ahora.getMinutes())}`;
        fechaInput.readOnly = true;
    }

    // ── Abrir modal nueva hospitalización ─────────────────────────────
    const btnNueva = document.getElementById('btn-nueva-hospitalizacion');
    if (btnNueva) btnNueva.addEventListener('click', abrirModalHospitalizacion);

    // ── Filtros automáticos ───────────────────────────────────────────
    const inputBuscar = document.getElementById('search-hospitalizaciones');
    const selectEstado = document.getElementById('filter-estado-hospitalizacion');
    if (inputBuscar)   inputBuscar.addEventListener('input', filtrarTabla);
    if (selectEstado)  selectEstado.addEventListener('change', filtrarTabla);

    // Actualizar label de cambio de estado al cambiar el select
    const editarEstadoSel = document.getElementById('editar-estado');
    if (editarEstadoSel) {
        editarEstadoSel.addEventListener('change', actualizarLabelCambio);
    }
});

// ── Filtro de tabla ────────────────────────────────────────────────────
function filtrarTabla() {
    const busqueda = (document.getElementById('search-hospitalizaciones')?.value ?? '').toLowerCase().trim();
    const estado   = document.getElementById('filter-estado-hospitalizacion')?.value ?? '';
    const filas    = document.querySelectorAll('#tabla-hospitalizaciones tbody tr:not(#hosp-sin-resultados)');
    let visibles   = 0;

    filas.forEach(fila => {
        const texto    = fila.textContent.toLowerCase();
        const estadoFila = fila.dataset.estado ?? '';
        const ok = (!busqueda || texto.includes(busqueda)) && (!estado || estadoFila === estado);
        fila.style.display = ok ? '' : 'none';
        if (ok) visibles++;
    });

    const sinResultados = document.getElementById('hosp-sin-resultados');
    if (sinResultados) sinResultados.style.display = visibles === 0 ? '' : 'none';
}

// ── Modal nueva hospitalización ────────────────────────────────────────
function abrirModalHospitalizacion() {
    // Actualizar la fecha al momento de abrir el modal
    const fechaInput = document.getElementById('hospitalizacion-fecha-ingreso');
    if (fechaInput) {
        const ahora = new Date();
        const pad   = n => String(n).padStart(2, '0');
        fechaInput.value = `${ahora.getFullYear()}-${pad(ahora.getMonth()+1)}-${pad(ahora.getDate())}T${pad(ahora.getHours())}:${pad(ahora.getMinutes())}`;
    }
    document.getElementById('modal-hospitalizacion').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function cerrarModalHospitalizacion() {
    document.getElementById('modal-hospitalizacion').style.display = 'none';
    document.getElementById('form-hospitalizacion').reset();
    window.erroresFormulario.limpiar(document.getElementById('form-hospitalizacion'));
    document.body.style.overflow = 'auto';
}

async function guardarHospitalizacion() {
    const form = document.getElementById('form-hospitalizacion');
    if (!window.erroresFormulario.validar(form)) return;

    const btn = document.querySelector('#modal-hospitalizacion .btn-primary');
    const txtOriginal = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Guardando...';

    try {
        const formData = new FormData(form);
        const res  = await fetch('/recepcion/hospitalizaciones', {
            method: 'POST',
            body:   formData,
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '', 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await window.leerRespuesta(res);
        window.recargarConAviso(data.message);
    } catch (e) {
        window.mostrarErrorGuardar(form, e);
    } finally {
        btn.disabled = false;
        btn.textContent = txtOriginal;
    }
}

// ── Modal Editar ───────────────────────────────────────────────────────
// Con «estado» la ventana se abre con ese estado ya elegido (botón «Dar alta»)
async function editarHospitalizacion(id, estado = null) {
    try {
        const res  = await fetch(`/recepcion/hospitalizaciones/${id}/editar`, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '' }
        });
        const data = await window.leerRespuesta(res);

        const h = data.hospitalizacion;

        document.getElementById('editar-hosp-id').value         = h.id_hospitalizacion;
        document.getElementById('editar-estado-anterior').value = h.estado;
        document.getElementById('editar-mascota-display').value = h.mascota_nombre + ' — ' + h.propietario_nombre;
        document.getElementById('editar-estado').value          = estado || h.estado;
        document.getElementById('editar-nuevo-comentario').value = '';

        // Mostrar historial existente
        const historialDiv = document.getElementById('editar-historial');
        historialDiv.textContent = h.observaciones
            ? h.observaciones
            : '(Sin observaciones previas)';

        // La fecha de egreso se asigna automáticamente si ya tenía una previa (conservar)
        const fechaEgresoInput = document.getElementById('editar-fecha-egreso');
        if (h.fecha_egreso) {
            const d   = new Date(h.fecha_egreso);
            const pad = n => String(n).padStart(2, '0');
            fechaEgresoInput.value = `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
        } else {
            fechaEgresoInput.value = '';
        }

        window.erroresFormulario.limpiar(document.getElementById('form-editar-hospitalizacion'));
        actualizarLabelCambio();

        document.getElementById('modal-editar-hospitalizacion').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    } catch (e) {
        mostrarAlerta(e.message, 'error');
    }
}

function cerrarModalEditar() {
    document.getElementById('modal-editar-hospitalizacion').style.display = 'none';
    document.body.style.overflow = 'auto';
}

// Muestra junto al label el cambio de estado que se va a registrar
function actualizarLabelCambio() {
    const anterior = document.getElementById('editar-estado-anterior')?.value ?? '';
    const nuevo    = document.getElementById('editar-estado')?.value ?? '';
    const lbl      = document.getElementById('lbl-cambio-estado');
    if (!lbl) return;

    if (anterior && nuevo && anterior !== nuevo) {
        lbl.textContent = `(${anterior} → ${nuevo})`;
        lbl.style.color = '#2563eb';
    } else if (anterior) {
        lbl.textContent = `(sin cambio de estado)`;
        lbl.style.color = '#94a3b8';
    }
}


async function guardarEdicionHospitalizacion() {
    const id          = document.getElementById('editar-hosp-id').value;
    const estadoAntes = document.getElementById('editar-estado-anterior').value;
    const estadoNuevo = document.getElementById('editar-estado').value;
    const comentario  = document.getElementById('editar-nuevo-comentario');

    const form = document.getElementById('form-editar-hospitalizacion');
    if (!comentario.value.trim()) {
        window.erroresFormulario.mostrar(form, { nuevo_comentario: 'Escribe un comentario para registrar el cambio.' });
        return;
    }

    // Construir la entrada del log: [fecha] EstadoAntes → EstadoNuevo: comentario
    const ahora = new Date();
    const pad   = n => String(n).padStart(2, '0');
    const fecha = `${pad(ahora.getDate())}/${pad(ahora.getMonth()+1)}/${ahora.getFullYear()} ${pad(ahora.getHours())}:${pad(ahora.getMinutes())}`;

    let encabezado = `[${fecha}]`;
    encabezado += estadoAntes !== estadoNuevo
        ? ` ${estadoAntes} → ${estadoNuevo}`
        : ` ${estadoNuevo}`;
    const entradaLog = `${encabezado}: ${comentario.value.trim()}`;

    // Si el nuevo estado es Alta, asignar fecha de egreso = ahora (con segundos para evitar
    // problemas de validación en el backend con el formato datetime-local)
    const fechaEgresoInput = document.getElementById('editar-fecha-egreso');
    if (estadoNuevo === 'Alta' && !fechaEgresoInput.value) {
        fechaEgresoInput.value = `${ahora.getFullYear()}-${pad(ahora.getMonth()+1)}-${pad(ahora.getDate())} ${pad(ahora.getHours())}:${pad(ahora.getMinutes())}:${pad(ahora.getSeconds())}`;
    }

    const btn = document.getElementById('btn-guardar-editar');
    const txtOriginal = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Guardando...';

    try {
        const body = new URLSearchParams({
            _method:          'PUT',
            _token:           document.querySelector('meta[name="csrf-token"]')?.content ?? '',
            estado:           estadoNuevo,
            nuevo_comentario: entradaLog,
            fecha_egreso:     fechaEgresoInput.value ?? '',
        });

        const res  = await fetch(`/recepcion/hospitalizaciones/${id}`, {
            method:  'POST',
            body:    body,
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '', 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await window.leerRespuesta(res);
        window.recargarConAviso(data.message);
    } catch (e) {
        window.mostrarErrorGuardar(form, e);
    } finally {
        btn.disabled = false;
        btn.textContent = txtOriginal;
    }
}

// ── Utilidades ─────────────────────────────────────────────────────────
function mostrarAlerta(mensaje, tipo) {
    window.avisar(mensaje, tipo);
}
