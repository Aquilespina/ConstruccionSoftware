// Menú lateral: se contrae en escritorio y se desliza en móvil
document.addEventListener('DOMContentLoaded', () => {
    const menu = document.getElementById('sidebar');
    const fondo = document.getElementById('overlay');
    const movil = window.matchMedia('(max-width: 1024px)');
    const cerrar = () => { menu.classList.remove('open'); fondo.classList.remove('active'); };

    let contraido = false;
    try { contraido = localStorage.getItem('menuContraido') === '1'; } catch { /* sin almacenamiento */ }
    menu.classList.toggle('collapsed', contraido);

    document.getElementById('toggleSidebar').addEventListener('click', () => {
        if (movil.matches) {
            fondo.classList.toggle('active', menu.classList.toggle('open'));
            return;
        }
        contraido = menu.classList.toggle('collapsed');
        try { localStorage.setItem('menuContraido', contraido ? '1' : '0'); } catch { /* sin almacenamiento */ }
    });
    fondo.addEventListener('click', cerrar);
    document.addEventListener('keydown', (ev) => { if (ev.key === 'Escape') cerrar(); });
    menu.addEventListener('click', (ev) => { if (ev.target.closest('.nav-item')) cerrar(); });
    movil.addEventListener('change', cerrar);
    menu.querySelector('.nav-item.active')?.scrollIntoView({ block: 'nearest' });
});

// Un acceso directo con ?nueva=1 abre el formulario de alta de la sección
window.addEventListener('load', () => {
    const parametros = new URLSearchParams(window.location.search);
    if (!parametros.has('nueva')) return;
    parametros.delete('nueva');
    const resto = parametros.toString();
    window.history.replaceState(null, '', window.location.pathname + (resto ? `?${resto}` : '') + window.location.hash);
    document.querySelector('.module.active .module-actions button.btn-primary')?.click();
});
