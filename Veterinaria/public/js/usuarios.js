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
        document.getElementById('cancelarUsuario').addEventListener('click', () => this.cerrarFormulario());
        this.tbody.addEventListener('click', (e) => {
            const boton = e.target.closest('button[data-accion]');
            if (!boton) return;
            const usuario = this.usuarios.find((u) => String(u.id_usuario) === boton.dataset.id);
            if (!usuario) return;
            if (boton.dataset.accion === 'editar') this.abrirFormulario(usuario);
            else this.cambiarEstado(usuario, boton);
        });

        this.cargar();
    }

    // Algunos hostings bloquean PUT y PATCH: se envían como POST con _method
    async pedir(url, datos = null, metodo = 'GET') {
        const opciones = {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
        };
        if (datos) {
            if (metodo !== 'POST') datos.set('_method', metodo);
            opciones.method = 'POST';
            opciones.body = datos;
        }

        const respuesta = await fetch(url, opciones);
        if (respuesta.status === 401 || respuesta.status === 419) {
            throw new Error('Tu sesión terminó. Recarga la página e inicia sesión de nuevo.');
        }
        const json = await respuesta.json().catch(() => ({}));
        if (!respuesta.ok) {
            throw new Error(json.errors
                ? Object.values(json.errors).flat().join(' ')
                : 'No se pudo completar la operación.');
        }
        return json;
    }

    async cargar() {
        try {
            this.usuarios = await this.pedir(this.urlBase);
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

        const e = UserManager.escapar;
        this.tbody.innerHTML = this.usuarios.map((u) => {
            const activo = u.estado === 'activo';
            const id = Number(u.id_usuario);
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
                        <button type="button" class="btn-outline" data-accion="editar" data-id="${id}">Editar</button>
                        <button type="button" class="${activo ? 'btn-secondary' : 'btn-outline'}" data-accion="estado" data-id="${id}">${activo ? 'Desactivar' : 'Activar'}</button>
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
        campos.password.required = !usuario;
        campos.password_confirmation.required = !usuario;
        document.getElementById('userFormTitle').textContent = usuario ? 'Editar Usuario' : 'Nuevo Usuario';
        document.getElementById('passwordLabel').textContent = usuario
            ? 'Nueva contraseña (déjala vacía para no cambiarla)'
            : 'Contraseña *';
        document.getElementById('passwordConfirmationLabel').textContent = usuario
            ? 'Confirmar nueva contraseña'
            : 'Confirmar Contraseña *';

        const contenedor = document.getElementById('userFormContainer');
        contenedor.style.display = 'block';
        contenedor.scrollIntoView({ behavior: 'smooth', block: 'center' });
        campos.nombre_usuario.focus({ preventScroll: true });
    }

    cerrarFormulario() {
        this.form.reset();
        this.editandoId = null;
        document.getElementById('userFormContainer').style.display = 'none';
    }

    async guardar() {
        const boton = this.form.querySelector('button[type="submit"]');
        boton.disabled = true;
        try {
            const datos = new FormData(this.form);
            const json = this.editandoId
                ? await this.pedir(`${this.urlBase}/${this.editandoId}`, datos, 'PUT')
                : await this.pedir(this.urlBase, datos, 'POST');
            this.cerrarFormulario();
            this.mostrarMensaje(json.message, 'success');
            await this.cargar();
        } catch (error) {
            this.mostrarMensaje(error.message, 'error');
        } finally {
            boton.disabled = false;
        }
    }

    async cambiarEstado(usuario, boton) {
        const estado = usuario.estado === 'activo' ? 'inactivo' : 'activo';
        if (estado === 'inactivo' && !confirm(`¿Desactivar a ${usuario.nombre_usuario}? No podrá iniciar sesión hasta que lo actives de nuevo.`)) {
            return;
        }

        boton.disabled = true;
        try {
            const datos = new FormData();
            datos.set('estado', estado);
            const json = await this.pedir(`${this.urlBase}/${usuario.id_usuario}/estado`, datos, 'PATCH');
            this.mostrarMensaje(json.message, 'success');
            await this.cargar();
        } catch (error) {
            this.mostrarMensaje(error.message, 'error');
            boton.disabled = false;
        }
    }

    mostrarMensaje(mensaje, tipo) {
        const contenedor = document.getElementById('messageContainer');
        const alerta = document.createElement('div');
        alerta.className = `alert ${tipo === 'success' ? 'alert-success' : 'alert-error'}`;
        alerta.setAttribute('role', 'alert');
        alerta.textContent = mensaje;
        contenedor.replaceChildren(alerta);
        alerta.scrollIntoView({ behavior: 'smooth', block: 'center' });
        setTimeout(() => alerta.remove(), 8000);
    }

    static escapar(texto) {
        const mapa = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
        return String(texto ?? '').replace(/[&<>"']/g, (c) => mapa[c]);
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
