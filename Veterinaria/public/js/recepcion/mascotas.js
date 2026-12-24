document.addEventListener('DOMContentLoaded', function() {
    // Inicializar módulo de mascotas si está activo
    const mascotasModule = document.getElementById('mod-mascotas');
    if (mascotasModule && mascotasModule.classList.contains('active')) {
        initModuloMascotas();
    }
    
    // Observar cambios en caso de que el módulo se active después
    const observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.type === 'attributes' && mutation.attributeName === 'class') {
                if (mutation.target.id === 'mod-mascotas' && mutation.target.classList.contains('active')) {
                    initModuloMascotas();
                }
            }
        });
    });
    
    if (mascotasModule) {
        observer.observe(mascotasModule, {
            attributes: true,
            attributeFilter: ['class']
        });
    }
});

let mascotaDetalleActualId = null;

function normalizarTextoMascota(valor, fallback = '-') {
    if (valor === null || valor === undefined || valor === '') {
        return fallback;
    }

    return String(valor);
}

function obtenerAvatarMascota(especie) {
    const especieNormalizada = String(especie || '').toLowerCase();

    if (especieNormalizada.includes('gat')) {
        return 'pets';
    }

    if (especieNormalizada.includes('ave')) {
        return 'flutter_dash';
    }

    if (especieNormalizada.includes('rep')) {
        return 'pets';
    }

    if (especieNormalizada.includes('rod')) {
        return 'pets';
    }

    return 'sound_detection_dog_barking';
}

function mostrarTextoDetalleMascota(id, valor, fallback = '-') {
    const elemento = document.getElementById(id);
    if (elemento) {
        elemento.textContent = normalizarTextoMascota(valor, fallback);
    }
}

function mostrarEtiquetaDetalleMascota(id, texto) {
    const elemento = document.getElementById(id);
    if (elemento) {
        elemento.textContent = texto;
    }
}

function normalizarSexoMascota(sexo) {
    const valor = String(sexo || '').trim().toLowerCase();

    if (valor === 'm' || valor === 'macho' || valor === 'masculino') {
        return 'macho';
    }

    if (valor === 'f' || valor === 'hembra' || valor === 'femenino') {
        return 'hembra';
    }

    return '';
}

function normalizarEstadoMascota(estado) {
    if (estado === true || estado === 1 || estado === '1') {
        return 'activo';
    }

    if (estado === false || estado === 0 || estado === '0') {
        return 'inactivo';
    }

    const valor = String(estado || '').trim().toLowerCase();

    if (valor === 'activo' || valor === 'active') {
        return 'activo';
    }

    if (valor === 'inactivo' || valor === 'inactive') {
        return 'inactivo';
    }

    return 'activo';
}

const MASCOTA_CAMPOS_VALIDACION = [
    'mascota-nombre',
    'mascota-especie',
    'mascota-raza',
    'mascota-propietario',
    'mascota-edad',
    'mascota-peso',
    'mascota-sexo',
    'mascota-estado',
];

const MASCOTA_NOMBRE_PATTERN = /^[A-Za-zÁÉÍÓÚáéíóúÑñÜü0-9][A-Za-zÁÉÍÓÚáéíóúÑñÜü0-9\s\.\-]{1,49}$/;
const MASCOTA_RAZA_PATTERN = /^[A-Za-zÁÉÍÓÚáéíóúÑñÜü][A-Za-zÁÉÍÓÚáéíóúÑñÜü\s\-]{1,49}$/;

function limpiarErroresMascota() {
    if (typeof FormValidation !== 'undefined') {
        FormValidation.limpiarErrores(MASCOTA_CAMPOS_VALIDACION);
    }
}

function validarCampoMascotaNombre(input) {
    const valor = input.value.trim();
    if (!valor) {
        FormValidation.mostrarErrorCampo('mascota-nombre', 'El nombre es obligatorio.');
        return false;
    }
    if (!MASCOTA_NOMBRE_PATTERN.test(valor)) {
        FormValidation.mostrarErrorCampo('mascota-nombre', 'Use letras, números, espacios, puntos o guiones (mín. 2 caracteres).');
        return false;
    }
    FormValidation.limpiarErrorCampo('mascota-nombre');
    return true;
}

function validarCampoMascotaEspecie(select) {
    if (!select.value) {
        FormValidation.mostrarErrorCampo('mascota-especie', 'Seleccione una especie.');
        return false;
    }
    FormValidation.limpiarErrorCampo('mascota-especie');
    return true;
}

function validarCampoMascotaRaza(input) {
    const valor = input.value.trim();
    if (!valor) {
        FormValidation.mostrarErrorCampo('mascota-raza', 'La raza es obligatoria.');
        return false;
    }
    if (!MASCOTA_RAZA_PATTERN.test(valor)) {
        FormValidation.mostrarErrorCampo('mascota-raza', 'Solo letras, espacios y guiones (mín. 2 caracteres).');
        return false;
    }
    FormValidation.limpiarErrorCampo('mascota-raza');
    return true;
}

function validarCampoMascotaPropietario(select) {
    if (!select.value) {
        FormValidation.mostrarErrorCampo('mascota-propietario', 'Seleccione un propietario.');
        return false;
    }
    FormValidation.limpiarErrorCampo('mascota-propietario');
    return true;
}

function validarCampoMascotaEdad(input) {
    const valor = input.value.trim();
    if (valor === '') {
        FormValidation.limpiarErrorCampo('mascota-edad');
        return true;
    }
    const edad = Number(valor);
    if (!Number.isInteger(edad) || edad < 0 || edad > 50) {
        FormValidation.mostrarErrorCampo('mascota-edad', 'La edad debe ser un número entre 0 y 50.');
        return false;
    }
    FormValidation.limpiarErrorCampo('mascota-edad');
    return true;
}

function validarCampoMascotaPeso(input) {
    const valor = input.value.trim();
    if (valor === '') {
        FormValidation.limpiarErrorCampo('mascota-peso');
        return true;
    }
    const peso = Number(valor);
    if (Number.isNaN(peso) || peso < 0 || peso > 100) {
        FormValidation.mostrarErrorCampo('mascota-peso', 'El peso debe estar entre 0 y 100 kg.');
        return false;
    }
    FormValidation.limpiarErrorCampo('mascota-peso');
    return true;
}

function validarFormularioMascota() {
    const nombreOk = validarCampoMascotaNombre(document.getElementById('mascota-nombre'));
    const especieOk = validarCampoMascotaEspecie(document.getElementById('mascota-especie'));
    const razaOk = validarCampoMascotaRaza(document.getElementById('mascota-raza'));
    const propietarioOk = validarCampoMascotaPropietario(document.getElementById('mascota-propietario'));
    const edadOk = validarCampoMascotaEdad(document.getElementById('mascota-edad'));
    const pesoOk = validarCampoMascotaPeso(document.getElementById('mascota-peso'));
    const form = document.getElementById('form-mascota');

    return nombreOk && especieOk && razaOk && propietarioOk && edadOk && pesoOk
        && (form ? form.checkValidity() : false);
}

function inicializarValidacionMascota() {
    const nombre = document.getElementById('mascota-nombre');
    const especie = document.getElementById('mascota-especie');
    const raza = document.getElementById('mascota-raza');
    const propietario = document.getElementById('mascota-propietario');
    const edad = document.getElementById('mascota-edad');
    const peso = document.getElementById('mascota-peso');

    if (nombre && !nombre.dataset.validacionAsignada) {
        nombre.addEventListener('blur', () => validarCampoMascotaNombre(nombre));
        nombre.dataset.validacionAsignada = '1';
    }
    if (especie && !especie.dataset.validacionAsignada) {
        especie.addEventListener('change', () => validarCampoMascotaEspecie(especie));
        especie.dataset.validacionAsignada = '1';
    }
    if (raza && !raza.dataset.validacionAsignada) {
        raza.addEventListener('blur', () => validarCampoMascotaRaza(raza));
        raza.dataset.validacionAsignada = '1';
    }
    if (propietario && !propietario.dataset.validacionAsignada) {
        propietario.addEventListener('change', () => validarCampoMascotaPropietario(propietario));
        propietario.dataset.validacionAsignada = '1';
    }
    if (edad && !edad.dataset.validacionAsignada) {
        edad.addEventListener('blur', () => validarCampoMascotaEdad(edad));
        edad.dataset.validacionAsignada = '1';
    }
    if (peso && !peso.dataset.validacionAsignada) {
        peso.addEventListener('blur', () => validarCampoMascotaPeso(peso));
        peso.dataset.validacionAsignada = '1';
    }
}

function normalizarTextoFiltroMascota(valor) {
    return String(valor || '').trim().toLowerCase();
}

function obtenerFilaMascotaHtml(mascota) {
        return `
                <tr data-especie="${escaparHtml(normalizarTextoFiltroMascota(mascota.especie))}" data-estado="${escaparHtml(normalizarTextoFiltroMascota(mascota.estado))}" data-nombre="${escaparHtml(normalizarTextoFiltroMascota(mascota.nombre))}">
                    <td>
                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                            <div class="pet-avatar"><span class="icono" aria-hidden="true">${mascota.avatar || 'pets'}</span></div>
                            <div>
                                <div style="font-weight: 600;">${escaparHtml(mascota.nombre ?? '-')}</div>
                                <div style="font-size: 0.75rem; color: var(--gray-500);">ID: ${mascota.id_mascota ?? ''}</div>
                            </div>
                        </div>
                    </td>
                    <td>${escaparHtml(mascota.especie ?? '-')}</td>
                    <td>${escaparHtml(mascota.raza ?? '-')}</td>
                    <td>${escaparHtml(mascota.propietario ?? '-')}</td>
                    <td>${mascota.edad ?? '-'}</td>
                    <td>${fechaCorta(mascota.ultima_visita)}</td>
                    <td>
                        <div style="display: flex; gap: 0.5rem;">
                            <button class="btn-outline" onclick="verMascota('${mascota.id_mascota}')">Ver</button>
                            <button class="btn-secondary" onclick="editarMascota('${mascota.id_mascota}')">Editar</button>
                        </div>
                    </td>
                </tr>
        `;
}

function actualizarTablaMascotas(mascotas) {
        const tbody = document.getElementById('tabla-mascotas');
        if (!tbody) {
                return;
        }

        tbody.innerHTML = '';

        if (!Array.isArray(mascotas) || mascotas.length === 0) {
                tbody.innerHTML = `
                        <tr>
                                <td colspan="7" style="text-align:center; padding:1.5rem; color:var(--gray-600);">No se encontraron resultados</td>
                        </tr>
                `;
                return;
        }

        tbody.innerHTML = mascotas.map(obtenerFilaMascotaHtml).join('');
}

function cargarDetalleMascotaEnVista(mascota) {
    const propietarioNombre = mascota?.propietario?.nombre || mascota?.propietario_nombre || 'Sin propietario';
    const especie = mascota?.especie || '-';
    const estado = mascota?.estado || '-';
    const sexo = mascota?.sexo || '-';
    const avatar = obtenerAvatarMascota(especie);

    mostrarTextoDetalleMascota('ver-mascota-nombre', mascota?.nombre || 'Detalle de Mascota');
    mostrarTextoDetalleMascota('ver-mascota-id', `ID: ${mascota?.id_mascota || mascota?.id || '-'}`);
    mostrarTextoDetalleMascota('ver-mascota-especie', `Especie: ${especie}`);
    mostrarTextoDetalleMascota('ver-mascota-estado', `Estado: ${estado}`);
    mostrarTextoDetalleMascota('ver-mascota-raza', `Raza: ${mascota?.raza || '-'}`);
    mostrarTextoDetalleMascota('ver-mascota-propietario', `Propietario: ${propietarioNombre}`);
    mostrarTextoDetalleMascota('ver-mascota-sexo', sexo);
    mostrarTextoDetalleMascota('ver-mascota-edad', mascota?.edad ?? '-');
    mostrarTextoDetalleMascota('ver-mascota-peso', mascota?.peso !== null && mascota?.peso !== undefined && mascota?.peso !== '' ? `${mascota.peso} kg` : '-');
    mostrarTextoDetalleMascota('ver-mascota-ultima-visita', fechaCorta(mascota?.ultima_visita));
    mostrarTextoDetalleMascota('ver-mascota-created-at', fechaCorta(mascota?.fecha_registro));
    mostrarTextoDetalleMascota('ver-mascota-registrada-por', mascota?.registrada_por || 'Sin registro');
    mostrarTextoDetalleMascota('ver-mascota-historial', mascota?.historial_medico || 'Sin historial médico registrado.');
    mostrarTextoDetalleMascota('ver-mascota-total-citas', mascota?.total_citas ?? 0);
    mostrarTextoDetalleMascota('ver-mascota-avatar', avatar);

    mostrarEtiquetaDetalleMascota('ver-mascota-estado', `Estado: ${estado}`);
}

function abrirModalVerMascota() {
    const modal = document.getElementById('modal-ver-mascota');
    if (modal) {
        modal.style.display = 'flex';
    }
}

function cerrarModalVerMascota() {
    const modal = document.getElementById('modal-ver-mascota');
    if (modal) {
        modal.style.display = 'none';
    }
}

function limpiarModalVerMascota() {
    mostrarTextoDetalleMascota('ver-mascota-nombre', 'Detalle de Mascota');
    mostrarTextoDetalleMascota('ver-mascota-id', 'ID: -');
    mostrarTextoDetalleMascota('ver-mascota-especie', 'Especie: -');
    mostrarTextoDetalleMascota('ver-mascota-estado', 'Estado: -');
    mostrarTextoDetalleMascota('ver-mascota-raza', 'Raza: -');
    mostrarTextoDetalleMascota('ver-mascota-propietario', 'Propietario: -');
    mostrarTextoDetalleMascota('ver-mascota-sexo', '-');
    mostrarTextoDetalleMascota('ver-mascota-edad', '-');
    mostrarTextoDetalleMascota('ver-mascota-peso', '-');
    mostrarTextoDetalleMascota('ver-mascota-ultima-visita', '-');
    mostrarTextoDetalleMascota('ver-mascota-created-at', '-');
    mostrarTextoDetalleMascota('ver-mascota-registrada-por', '-');
    mostrarTextoDetalleMascota('ver-mascota-historial', 'Sin historial médico registrado.');
    mostrarTextoDetalleMascota('ver-mascota-total-citas', '0');
}

async function verMascota(id) {
    mascotaDetalleActualId = id;
    abrirModalVerMascota();
    limpiarModalVerMascota();
    mostrarTextoDetalleMascota('ver-mascota-nombre', 'Cargando...');
    mostrarTextoDetalleMascota('ver-mascota-id', `ID: ${id}`);

    try {
        const response = await fetch(`/api/mascotas/${id}`, {
            headers: {
                'Accept': 'application/json'
            }
        });

        if (!response.ok) {
            throw new Error('No se pudo cargar el detalle de la mascota');
        }

        const mascota = await response.json();
        cargarDetalleMascotaEnVista(mascota);
    } catch (error) {
        console.error('Error cargando detalle de mascota:', error);
        mostrarTextoDetalleMascota('ver-mascota-nombre', 'Error al cargar detalle');
        mostrarTextoDetalleMascota('ver-mascota-historial', 'No fue posible obtener la información de la mascota.');
        window.avisar('No se pudo cargar el detalle de la mascota.');
    }
}

function editarMascotaDesdeDetalle() {
    if (!mascotaDetalleActualId) {
        return;
    }

    cerrarModalVerMascota();
    editarMascota(mascotaDetalleActualId);
}

// Funcionalidades específicas para módulo de mascotas
function initModuloMascotas() {
    
    const btnNueva = document.getElementById('btn-nueva-mascota');
    if (btnNueva) {
        btnNueva.addEventListener('click', () => abrirModalMascota());
    } else {
    }
    
    // Agregar funcionalidad de búsqueda
    const searchInput = document.getElementById('search-mascotas');
    if (searchInput) {
        let searchTimeout = null;

        const buscarMascotas = async () => {
            const searchTerm = searchInput.value.trim();
            const especie = document.getElementById('filter-especie')?.value || '';
            const estado = document.getElementById('filter-estado-mascota')?.value || '';

            const params = new URLSearchParams();
            if (searchTerm) params.set('q', searchTerm);
            if (especie) params.set('especie', especie);
            if (estado) params.set('estado', estado);

            try {
                const response = await fetch(`/recepcion/mascotas/buscar?${params.toString()}`, {
                    credentials: 'include',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!response.ok) {
                    throw new Error('No se pudieron cargar las mascotas filtradas');
                }

                const mascotas = await response.json();
                actualizarTablaMascotas(mascotas);
            } catch (error) {
                console.error('Error filtrando mascotas:', error);
                window.avisar('No se pudieron filtrar las mascotas: ' + error.message);
            }
        };

        searchInput.addEventListener('input', function() {
            if (searchTimeout) {
                clearTimeout(searchTimeout);
            }

            searchTimeout = setTimeout(buscarMascotas, 350);
        });

        searchInput.addEventListener('keydown', function(event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                if (searchTimeout) {
                    clearTimeout(searchTimeout);
                }
                buscarMascotas();
            }
        });
    }
    
    // Agregar funcionalidad de filtros
    const filterEspecie = document.getElementById('filter-especie');
    const filterEstado = document.getElementById('filter-estado-mascota');
    
    if (filterEspecie && filterEstado) {
        [filterEspecie, filterEstado].forEach(select => {
            select.addEventListener('change', function() {
                aplicarFiltros();
            });
        });
    }
    
    // Cerrar modal al hacer clic fuera del contenido
    document.addEventListener('click', function(event) {
        const modalMascota = document.getElementById('modal-mascota');
        const modalVerMascota = document.getElementById('modal-ver-mascota');

        if (modalMascota && event.target === modalMascota) {
            cerrarModalMascota();
        }

        if (modalVerMascota && event.target === modalVerMascota) {
            cerrarModalVerMascota();
        }
    });
    
    // Cerrar modal con tecla Escape
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            cerrarModalMascota();
            cerrarModalVerMascota();
        }
    });

    inicializarValidacionMascota();
}

function aplicarFiltros() {
    const searchInput = document.getElementById('search-mascotas');
    const searchTerm = searchInput ? searchInput.value.trim() : '';
    const especie = document.getElementById('filter-especie')?.value || '';
    const estado = document.getElementById('filter-estado-mascota')?.value || '';

    const params = new URLSearchParams();
    if (searchTerm) params.set('q', searchTerm);
    if (especie) params.set('especie', especie);
    if (estado) params.set('estado', estado);

    fetch(`/recepcion/mascotas/buscar?${params.toString()}`, {
        credentials: 'include',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('No se pudieron cargar las mascotas filtradas');
        }

        return response.json();
    })
    .then(actualizarTablaMascotas)
    .catch(error => {
        console.error('Error filtrando mascotas:', error);
        window.avisar('No se pudieron filtrar las mascotas: ' + error.message);
    });
}

// Función para cargar propietarios desde la API
async function cargarPropietarios() {
    try {
        // Intentar múltiples endpoints por compatibilidad con distintas rutas de la API.
        const endpoints = [
            '/api/propietarios'
        ];

        let response = null;
        let propietarios = null;

        for (const url of endpoints) {
            try {
                response = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (response && response.ok) {
                    propietarios = await response.json();
                    break;
                }
            } catch (err) {
                console.warn(`Fallo al llamar ${url}:`, err.message || err);
            }
        }

        if (!propietarios) {
            throw new Error('No se pudo obtener la lista de propietarios desde los endpoints configurados.');
        }
        
        const selectPropietario = document.getElementById('mascota-propietario');
        if (!selectPropietario) {
            console.error('No se encontró el elemento mascota-propietario');
            return [];
        }
        
        // Limpiar opciones existentes excepto la primera
        while (selectPropietario.children.length > 1) {
            selectPropietario.removeChild(selectPropietario.lastChild);
        }
        
        // Agregar propietarios al select
        // Manejar distintos shapes: {id,nombre} o {id_propietario,nombre_propietario}
        propietarios.forEach(propietario => {
            const option = document.createElement('option');
            option.value = propietario.id ?? propietario.id_propietario ?? propietario.idPropietario ?? propietario.ID ?? '';
            option.textContent = propietario.nombre ?? propietario.nombre_propietario ?? propietario.nombreCompleto ?? propietario.name ?? JSON.stringify(propietario);
            selectPropietario.appendChild(option);
        });
        return propietarios;
    } catch (error) {
        console.error('Error cargando propietarios:', error);
        window.avisar('Error al cargar la lista de propietarios');
        return [];
    }
}

function poblarEspeciesSelect() {
    const especieSelect = document.getElementById('mascota-especie');
    if (!especieSelect) return;

    if (especieSelect.options.length <= 1) {
        const especies = window.ESPECIES_DISPONIBLES || ['perro', 'gato', 'ave', 'roedor', 'reptil'];
        especies.forEach(esp => {
            const opt = document.createElement('option');
            opt.value = esp;
            opt.textContent = esp.charAt(0).toUpperCase() + esp.slice(1);
            especieSelect.appendChild(opt);
        });
    }
}

// Siempre empieza en blanco: así un alta nunca hereda el identificador de la última edición
async function abrirModalMascota() {
    const form = document.getElementById('form-mascota');
    form.reset();
    delete form.dataset.mascotaId;
    window.erroresFormulario.limpiar(form);
    limpiarErroresMascota();
    poblarEspeciesSelect();
    document.getElementById('modal-mascota-titulo').textContent = 'Nueva Mascota';
    document.getElementById('mascota-estado').value = '1';
    document.getElementById('btn-eliminar-mascota').style.display = 'none';
    document.getElementById('modal-mascota').style.display = 'flex';

    await cargarPropietarios();
}

function cabecerasMascota(metodo = 'GET') {
    return {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        // Algunos hostings bloquean PUT y DELETE: viajan como POST
        ...(metodo === 'GET' ? {} : { 'X-HTTP-Method-Override': metodo }),
    };
}

function cerrarModalMascota() {
    const modal = document.getElementById('modal-mascota');
    if (modal) {
        modal.style.display = 'none';
    }
}

async function guardarMascota() {
    const form = document.getElementById('form-mascota');
    window.erroresFormulario.limpiar(form);
    if (!validarFormularioMascota()) {
        form.querySelector('.is-invalid')?.focus();
        return;
    }

    const valor = (campo) => document.getElementById(`mascota-${campo}`).value.trim();
    const numero = (campo) => (valor(campo) === '' ? null : Number(valor(campo)));
    const datos = {
        nombre: valor('nombre'),
        especie: valor('especie'),
        raza: valor('raza'),
        edad: numero('edad'),
        peso: numero('peso'),
        sexo: valor('sexo'),
        estado: valor('estado'),
        id_propietario: numero('propietario'),
    };

    const id = form.dataset.mascotaId;
    const boton = document.querySelector('#modal-mascota [onclick="guardarMascota()"]');
    if (boton) boton.disabled = true;
    try {
        const json = await window.leerRespuesta(await fetch(id ? `/api/mascotas/${id}` : '/api/mascotas', {
            method: 'POST',
            headers: cabecerasMascota(id ? 'PUT' : 'POST'),
            body: JSON.stringify(datos),
        }));
        window.recargarConAviso(json.message);
    } catch (error) {
        // En el formulario ese campo se llama distinto
        if (error.errores?.id_propietario) error.errores.propietario_id = error.errores.id_propietario;
        if (error.errores) delete error.errores.id_propietario;
        window.mostrarErrorGuardar(form, error);
        if (boton) boton.disabled = false;
    }
}

async function editarMascota(id) {
    await abrirModalMascota();
    document.getElementById('modal-mascota-titulo').textContent = 'Editar Mascota';

    try {
        const mascota = await window.leerRespuesta(await fetch(`/api/mascotas/${id}`, { headers: cabecerasMascota() }));
        const poner = (campo, valor) => { document.getElementById(`mascota-${campo}`).value = valor ?? ''; };
        poner('nombre', mascota.nombre);
        poner('especie', String(mascota.especie || '').toLowerCase());
        poner('raza', mascota.raza);
        poner('propietario', mascota.id_propietario);
        poner('edad', mascota.edad);
        poner('peso', mascota.peso);
        poner('sexo', normalizarSexoMascota(mascota.sexo));
        poner('estado', normalizarEstadoMascota(mascota.estado) === 'inactivo' ? '0' : '1');
        document.getElementById('form-mascota').dataset.mascotaId = id;
        document.getElementById('btn-eliminar-mascota').style.display = 'inline-flex';
    } catch (error) {
        cerrarModalMascota();
        window.avisar(error.message, 'error');
    }
}

async function eliminarMascota(id) {
    if (!id || !await window.confirmar('¿Eliminar esta mascota? No se puede deshacer.', { accion: 'Eliminar', peligro: true })) {
        return;
    }

    try {
        const json = await window.leerRespuesta(await fetch(`/api/mascotas/${id}`, {
            method: 'POST',
            headers: cabecerasMascota('DELETE'),
        }));
        window.recargarConAviso(json.message);
    } catch (error) {
        window.avisar(error.message, 'error');
    }
}
