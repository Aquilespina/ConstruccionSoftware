// Módulos del panel. El abierto va en la dirección (/admin#finanzas),
// así que recargar, volver atrás y los enlaces directos funcionan.
document.addEventListener('DOMContentLoaded', () => {
    const enlaces = [...document.querySelectorAll('.nav-item[data-target]')];

    const mostrar = () => {
        const enlace = enlaces.find((a) => a.dataset.target === window.location.hash.slice(1)) || enlaces[0];
        const modulo = enlace.dataset.target;

        enlaces.forEach((a) => {
            a.classList.toggle('active', a === enlace);
            a.toggleAttribute('aria-current', a === enlace);
        });
        document.querySelectorAll('.module').forEach((m) => m.classList.toggle('active', m.id === `mod-${modulo}`));

        const titulo = enlace.querySelector('.nav-label').textContent;
        document.title = document.title.replace(document.getElementById('pageTitle').textContent.trim(), titulo);
        document.getElementById('pageTitle').textContent = titulo;
        window.scrollTo(0, 0);
        document.dispatchEvent(new CustomEvent('panel:modulo', { detail: modulo }));
    };

    window.addEventListener('hashchange', mostrar);
    document.querySelectorAll('[data-abrir]').forEach((boton) => {
        boton.addEventListener('click', () => { window.location.hash = boton.dataset.abrir; });
    });
    mostrar();
});
