// Avisos, confirmaciones y errores de formulario, iguales en todas las pantallas
(() => {
    const PENDIENTE = 'aviso-pendiente';
    const ES_ERROR = /^(error|no se p|no fue|revis|debe|el monto|❌|la librer|no hay)/i;

    function contenedor() {
        let zona = document.getElementById('zona-avisos');
        if (!zona) {
            zona = document.createElement('div');
            zona.id = 'zona-avisos';
            zona.setAttribute('aria-live', 'polite');
            document.body.appendChild(zona);
        }
        return zona;
    }

    // tipo: 'success', 'error' o 'warning'. Sin tipo se deduce del texto.
    // El navegador da los cortes de conexión en inglés
    const enEspanol = (texto) => (/failed to fetch|networkerror|load failed/i.test(texto)
        ? 'No hay conexión con el servidor. Comprueba tu internet e inténtalo de nuevo.' : String(texto ?? ''));

    window.avisar = (mensaje, tipo) => {
        const texto = enEspanol(mensaje).replace(/^[✅❌]\s*/u, '');
        const clase = tipo || (ES_ERROR.test(String(mensaje)) ? 'error' : 'success');
        const aviso = document.createElement('div');
        aviso.className = `aviso aviso-${clase}`;
        aviso.setAttribute('role', clase === 'success' ? 'status' : 'alert');

        const parrafo = document.createElement('p');
        parrafo.textContent = texto;
        const cerrar = document.createElement('button');
        cerrar.type = 'button';
        cerrar.setAttribute('aria-label', 'Cerrar aviso');
        cerrar.textContent = '×';
        cerrar.addEventListener('click', () => aviso.remove());
        aviso.append(parrafo, cerrar);

        contenedor().appendChild(aviso);
        setTimeout(() => aviso.remove(), clase === 'success' ? 5000 : 9000);
    };

    // Recarga la página y muestra el aviso ya en la página nueva
    window.recargarConAviso = (mensaje) => {
        try {
            sessionStorage.setItem(PENDIENTE, mensaje);
        } catch (_) { /* sin almacenamiento solo se pierde el aviso */ }
        window.location.reload();
    };

    // Sustituye a confirm(): devuelve una promesa con true o false
    window.confirmar = (mensaje, { accion = 'Aceptar', peligro = false } = {}) => new Promise((resolver) => {
        const dialogo = document.createElement('dialog');
        dialogo.className = 'dialogo-confirmar';
        const texto = document.createElement('p');
        texto.textContent = mensaje;
        const botones = document.createElement('div');
        const no = document.createElement('button');
        no.type = 'button';
        no.className = 'btn-secondary';
        no.textContent = 'Volver';
        const si = document.createElement('button');
        si.type = 'button';
        si.className = peligro ? 'btn-danger' : 'btn-primary';
        si.textContent = accion;
        botones.append(no, si);
        dialogo.append(texto, botones);
        document.body.appendChild(dialogo);

        no.addEventListener('click', () => dialogo.close());
        si.addEventListener('click', () => dialogo.close('si'));
        dialogo.addEventListener('close', () => {
            dialogo.remove();
            resolver(dialogo.returnValue === 'si');
        });
        dialogo.showModal();
    });

    // «2026-12-24 18:13:43» o «2026-12-24» → «24/12/2026»
    window.fechaCorta = (valor) => {
        const partes = /^(\d{4})-(\d{2})-(\d{2})/.exec(valor ?? '');
        return partes ? `${partes[3]}/${partes[2]}/${partes[1]}` : '—';
    };

    window.escaparHtml = (texto) => {
        const mapa = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
        return String(texto ?? '').replace(/[&<>"']/g, (c) => mapa[c]);
    };

    // 'detalles.0.concepto' (Laravel) → 'detalles[0][concepto]' (formulario)
    const nombreHtml = (campo) => campo.split('.').map((p, i) => (i ? `[${p}]` : p)).join('');

    function buscarControl(form, campo) {
        const nombre = nombreHtml(campo);
        const raiz = campo.split('.')[0];
        const control = form.elements[nombre] || form.elements[`${nombre}[]`] || form.elements[`${raiz}[]`];
        const primero = control instanceof RadioNodeList ? control[0] : control;
        return primero && primero.type !== 'hidden' ? primero : null;
    }

    function zonaError(control) {
        const propia = control.id && document.getElementById(`error-${control.id}`);
        if (propia) return propia;
        const siguiente = control.parentElement.querySelector(':scope > .field-error');
        if (siguiente) return siguiente;
        const nueva = document.createElement('small');
        nueva.className = 'field-error';
        control.insertAdjacentElement('afterend', nueva);
        return nueva;
    }

    function limpiarControl(control) {
        control.classList.remove('is-invalid');
        control.removeAttribute('aria-invalid');
        const zona = zonaError(control);
        zona.textContent = '';
        zona.style.display = 'none';
    }

    window.erroresFormulario = {
        limpiar(form) {
            form.querySelectorAll('.is-invalid').forEach((c) => c.name !== undefined && limpiarControl(c));
            form.querySelector(':scope > .resumen-errores')?.remove();
        },

        // Marca cada campo con su mensaje; lo que no corresponda a un campo va en el resumen
        mostrar(form, errores = {}, mensaje = '') {
            this.limpiar(form);
            const sueltos = [];
            const marcados = [];

            Object.entries(errores).forEach(([campo, textos]) => {
                const texto = Array.isArray(textos) ? textos[0] : textos;
                const control = buscarControl(form, campo);
                if (!control) {
                    sueltos.push(texto);
                    return;
                }
                control.classList.add('is-invalid');
                control.setAttribute('aria-invalid', 'true');
                const zona = zonaError(control);
                zona.textContent = texto;
                zona.style.display = 'block';
                const quitar = () => {
                    limpiarControl(control);
                    if (!form.querySelector('.is-invalid')) form.querySelector(':scope > .resumen-errores')?.remove();
                };
                control.addEventListener('input', quitar, { once: true });
                marcados.push(control);
            });

            const resumen = document.createElement('div');
            resumen.className = 'resumen-errores';
            resumen.setAttribute('role', 'alert');
            resumen.textContent = sueltos.join(' ') || mensaje
                || (marcados.length > 1 ? 'Revisa los campos marcados.' : 'Revisa el campo marcado.');
            form.prepend(resumen);

            if (marcados.length) {
                marcados[0].focus({ preventScroll: true });
                marcados[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
            } else {
                resumen.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        },

        // Comprueba required, min, max… con los mensajes del navegador, sin enviar nada
        validar(form) {
            const errores = {};
            [...form.elements].forEach((c) => {
                if (c.name && c.willValidate && !c.checkValidity()) {
                    errores[c.name.replace(/\[(.*?)\]/g, '.$1')] = c.validity.valueMissing ? 'Este campo es obligatorio.' : c.validationMessage;
                }
            });
            if (!Object.keys(errores).length) return true;
            this.mostrar(form, errores);
            return false;
        },
    };

    // Lee la respuesta; si no es correcta lanza un Error con .errores por campo
    window.leerRespuesta = async (respuesta) => {
        if (respuesta.status === 401 || respuesta.status === 419) {
            throw new Error('Tu sesión terminó. Recarga la página e inicia sesión de nuevo.');
        }
        const json = await respuesta.json().catch(() => null);
        if (respuesta.ok && json) return json;

        const error = new Error((respuesta.status < 500 && (json?.message || json?.error)) || 'No se pudo completar la operación. Inténtalo de nuevo.');
        if (json?.errors) {
            error.errores = json.errors;
            error.message = Object.values(json.errors).flat().join(' ');
        }
        throw error;
    };

    // Un error del servidor: en su campo si lo tiene; si no, como resumen del formulario
    window.mostrarErrorGuardar = (form, error) => {
        console.error(error);
        window.erroresFormulario.mostrar(form, error.errores || {}, enEspanol(error.message));
    };

    document.addEventListener('DOMContentLoaded', () => {
        try {
            const pendiente = sessionStorage.getItem(PENDIENTE);
            sessionStorage.removeItem(PENDIENTE);
            if (pendiente) window.avisar(pendiente, 'success');
        } catch (_) { /* sin almacenamiento */ }
    });
})();
