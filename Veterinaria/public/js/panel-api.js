// Utilidades compartidas por los módulos del panel de administración
window.panelApi = {
    // Algunos hostings bloquean PUT, PATCH y DELETE: se envían como POST con _method
    async pedir(url, datos = null, metodo = 'GET') {
        const opciones = {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
        };
        if (metodo !== 'GET') {
            const cuerpo = datos || new FormData();
            if (metodo !== 'POST') cuerpo.set('_method', metodo);
            opciones.method = 'POST';
            opciones.body = cuerpo;
        }

        const respuesta = await fetch(url, opciones);
        return window.leerRespuesta(respuesta);
    },

    escapar: (texto) => window.escaparHtml(texto),

    mensaje(contenedor, texto, tipo) {
        const alerta = document.createElement('div');
        alerta.className = `alert ${tipo === 'success' ? 'alert-success' : 'alert-error'}`;
        alerta.setAttribute('role', 'alert');
        alerta.textContent = texto;
        contenedor.replaceChildren(alerta);
        alerta.scrollIntoView({ behavior: 'smooth', block: 'center' });
        setTimeout(() => alerta.remove(), 8000);
    },

    moneda(valor) {
        return Number(valor).toLocaleString('es-MX', { style: 'currency', currency: 'MXN' });
    },

    // Las fechas llegan como AAAA-MM-DD: se muestran sin convertir la zona horaria
    fecha(valor) {
        const [anio, mes, dia] = String(valor || '').substring(0, 10).split('-');
        return dia ? `${dia}/${mes}/${anio}` : '—';
    },
};
