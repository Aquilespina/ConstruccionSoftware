// Gestión de Usuarios (panel de administración)
class UserManager {
    constructor() {
        this.form = document.getElementById('userForm');
        this.tbody = document.getElementById('usersTableBody');
        this.urlBase = this.form.action;
        this.usuarios = [];
        this.editandoId = null;

        this.form.addEventListener('submit', (e) => {
            e.preventDefault();
            this.guardar();
        });
        document.getElementById('nuevoUsuario').addEventListener('click', () => this.abrirFormulario());
        this.form.elements.tipo_permiso.addEventListener('change', () => this.ajustarEstado());
        document.getElementById('cancelarUsuario').addEventListener('click', () => this.cerrarFormulario());
        this.tbody.addEventListener('click', (e) => {
            const boton = e.target.closest('button[data-accion]');
            if (!boton) return;
            const usuario = this.usuarios.find((u) => String(u.id_usuario) === boton.dataset.id);
            if (!usuario) return;
            if (boton.dataset.accion === 'editar') this.abrirFormulario(usuario);
            else if (boton.dataset.accion === 'enlace') this.abrirEnlace(usuario);
            else this.cambiarEstado(usuario, boton);
        });

        this.dialogo = document.getElementById('enlaceDialogo');
        this.dialogo.addEventListener('click', (e) => {
            const accion = e.target.closest('button[data-enlace]')?.dataset.enlace;
            if (accion === 'cerrar') this.dialogo.close();
            else if (accion) this.crearEnlace(accion === 'enviar');
        });

        this.cargar();
    }

    async cargar() {
        try {
            this.usuarios = await window.panelApi.pedir(this.urlBase);
            this.pintar();
        } catch (error) {
            this.tbody.innerHTML = '<tr><td colspan="6" style="text-align: center;">No se pudieron cargar los usuarios</td></tr>';
            this.mostrarMensaje(error.message, 'error');
        }
    }

    pintar() {
        if (this.usuarios.length === 0) {
            this.tbody.innerHTML = '<tr><td colspan="6" style="text-align: center;">No hay usuarios registrados</td></tr>';
            return;
        }

        const e = window.panelApi.escapar;
        this.tbody.innerHTML = this.usuarios.map((u) => {
            const activo = u.estado === 'activo';
            const id = Number(u.id_usuario);
            // Una cuenta de administrador no se desactiva; si ya estaba inactiva, sí se puede activar
            const conEstado = !activo || u.tipo_permiso !== 'administrador';
            return `
                <tr>
                    <td>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <div class="user-avatar" style="width: 32px; height: 32px; font-size: 12px;">${e(this.iniciales(u.nombre_usuario))}</div>
                            ${e(u.nombre_usuario)}
                        </div>
                    </td>
                    <td>${e(u.correo_electronico)}</td>
                    <td>${e(this.textoRol(u.tipo_permiso))}</td>
                    <td>${e(this.formatearFecha(u.created_at))}</td>
                    <td><span class="status-badge ${activo ? 'status-active' : 'status-inactive'}">${activo ? 'Activo' : 'Inactivo'}</span></td>
                    <td>
                        <button type="button" class="btn-secondary" data-accion="editar" data-id="${id}">Editar</button>
                        ${activo ? `<button type="button" class="btn-secondary" data-accion="enlace" data-id="${id}">Crear contraseña</button>` : ''}
                        ${conEstado ? `<button type="button" class="${activo ? 'btn-danger' : 'btn-outline'}" data-accion="estado" data-id="${id}">${activo ? 'Desactivar' : 'Activar'}</button>` : ''}
                    </td>
                </tr>`;
        }).join('');
    }

    abrirFormulario(usuario = null) {
        this.form.reset();
        this.editandoId = usuario ? usuario.id_usuario : null;
        const campos = this.form.elements;

        if (usuario) {
            campos.nombre_usuario.value = usuario.nombre_usuario;
            campos.correo_electronico.value = usuario.correo_electronico;
            campos.tipo_permiso.value = usuario.tipo_permiso || '';
            campos.estado.value = usuario.estado;
        }
        this.ajustarEstado();
        document.getElementById('userFormTitle').textContent = usuario ? 'Editar Usuario' : 'Nuevo Usuario';
        document.getElementById('passwordLabel').textContent = usuario
            ? 'Nueva contraseña (déjala vacía para no cambiarla)'
            : 'Contraseña (vacía: la crea la persona con un enlace)';
        document.getElementById('passwordConfirmationLabel').textContent = usuario
            ? 'Confirmar nueva contraseña'
            : 'Confirmar contraseña';

        const contenedor = document.getElementById('userFormContainer');
        contenedor.style.display = 'block';
        contenedor.scrollIntoView({ behavior: 'smooth', block: 'center' });
        campos.nombre_usuario.focus({ preventScroll: true });
    }

    // El rol Administrador solo admite el estado «Activo»
    ajustarEstado() {
        const { tipo_permiso: rol, estado } = this.form.elements;
        const esAdministrador = rol.value === 'administrador';
        estado.querySelector('option[value="inactivo"]').disabled = esAdministrador;
        if (esAdministrador) estado.value = 'activo';
    }

    cerrarFormulario() {
        this.form.reset();
        window.erroresFormulario.limpiar(this.form);
        this.editandoId = null;
        document.getElementById('userFormContainer').style.display = 'none';
    }

    async guardar() {
        const boton = this.form.querySelector('button[type="submit"]');
        boton.disabled = true;
        try {
            const datos = new FormData(this.form);
            const sinContrasena = !this.editandoId && !datos.get('password');
            const json = this.editandoId
                ? await window.panelApi.pedir(`${this.urlBase}/${this.editandoId}`, datos, 'PUT')
                : await window.panelApi.pedir(this.urlBase, datos, 'POST');
            this.cerrarFormulario();
            this.mostrarMensaje(json.message, 'success');
            if (sinContrasena && json.usuario.estado === 'activo') this.abrirEnlace(json.usuario);
            await this.cargar();
        } catch (error) {
            window.mostrarErrorGuardar(this.form, error);
        } finally {
            boton.disabled = false;
        }
    }

    abrirEnlace(usuario) {
        this.usuarioEnlace = usuario;
        document.getElementById('enlaceTexto').textContent = `${usuario.nombre_usuario} podrá elegir su contraseña con un enlace. Correo de la cuenta: ${usuario.correo_electronico}. Cada enlace nuevo anula el anterior.`;
        document.getElementById('enlaceEstado').hidden = true;
        document.getElementById('enlaceCampo').hidden = true;
        document.getElementById('enlaceUrl').value = '';
        this.dialogo.showModal();
    }

    // Los avisos flotantes quedan detrás de la ventana: el resultado se muestra dentro
    async crearEnlace(enviar) {
        const usuario = this.usuarioEnlace;
        const estado = document.getElementById('enlaceEstado');
        const campo = document.getElementById('enlaceUrl');
        const botones = this.dialogo.querySelectorAll('button:not([data-enlace="cerrar"])');
        const mostrar = (texto) => {
            estado.textContent = texto;
            estado.hidden = false;
        };

        botones.forEach((b) => { b.disabled = true; });
        mostrar(enviar ? 'Enviando…' : 'Creando el enlace…');
        try {
            // Un enlace que ya está a la vista se vuelve a copiar sin anularlo
            let enlace = enviar ? '' : campo.value;
            let mensaje = '';
            if (!enlace) {
                const datos = new FormData();
                datos.set('enviar', enviar ? '1' : '0');
                const json = await window.panelApi.pedir(`${this.urlBase}/${usuario.id_usuario}/enlace-contrasena`, datos, 'POST');
                if (usuario !== this.usuarioEnlace) return;
                if (json.enviado) {
                    this.dialogo.close();
                    this.mostrarMensaje(json.message, 'success');
                    return;
                }
                enlace = json.enlace;
                mensaje = json.message;
            }
            campo.value = enlace;
            document.getElementById('enlaceCampo').hidden = false;
            mostrar(enviar ? mensaje : await this.copiar(campo));
        } catch (error) {
            mostrar(error.message);
        } finally {
            botones.forEach((b) => { b.disabled = false; });
        }
    }

    async copiar(campo) {
        campo.select();
        try {
            await navigator.clipboard.writeText(campo.value);
            return 'Enlace copiado.';
        } catch (_) {
            // Sin HTTPS o sin permiso: queda seleccionado para copiarlo a mano
            return document.execCommand('copy') ? 'Enlace copiado.' : 'Enlace creado. Selecciónalo y cópialo.';
        }
    }

    async cambiarEstado(usuario, boton) {
        const estado = usuario.estado === 'activo' ? 'inactivo' : 'activo';
        if (estado === 'inactivo' && !await window.confirmar(`¿Desactivar a ${usuario.nombre_usuario}? No podrá iniciar sesión hasta que lo actives de nuevo.`, { accion: 'Desactivar', peligro: true })) {
            return;
        }

        boton.disabled = true;
        try {
            const datos = new FormData();
            datos.set('estado', estado);
            const json = await window.panelApi.pedir(`${this.urlBase}/${usuario.id_usuario}/estado`, datos, 'PATCH');
            this.mostrarMensaje(json.message, 'success');
            await this.cargar();
        } catch (error) {
            this.mostrarMensaje(error.message, 'error');
            boton.disabled = false;
        }
    }

    mostrarMensaje(mensaje, tipo) {
        window.avisar(mensaje, tipo);
    }

    iniciales(nombre) {
        return (nombre || '??').split(' ').map((p) => p.charAt(0)).join('').toUpperCase().substring(0, 2);
    }

    formatearFecha(fecha) {
        return fecha
            ? new Date(fecha).toLocaleDateString('es-MX', { day: 'numeric', month: 'short', year: 'numeric' })
            : 'Sin registro';
    }

    textoRol(rol) {
        return { administrador: 'Administrador', medico: 'Médico', recepcionista: 'Recepcionista' }[rol] || 'Sin rol';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    window.userManager = new UserManager();
});
