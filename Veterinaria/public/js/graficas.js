// Gráficas sencillas en SVG: líneas y barras agrupadas, con detalle al pasar el cursor o con el teclado
window.graficas = (() => {
    const e = (v) => window.escaparHtml(v);
    const ANCHO = 560;
    const ALTO = 200;
    const M = { izq: 48, der: 20, sup: 20, inf: 26 };
    const numero = (v) => Number(v).toLocaleString('es-MX', { maximumFractionDigits: 2 });

    // Límites y marcas del eje en números redondos
    function escala(valores, desdeCero) {
        let min = Math.min(...valores);
        let max = Math.max(...valores);
        if (desdeCero) min = Math.min(0, min);
        if (min === max) max = min + 1;
        const bruto = (max - min) / 3;
        const potencia = 10 ** Math.floor(Math.log10(bruto));
        let paso = [1, 2, 2.5, 5, 10].map((n) => n * potencia).find((n) => n >= bruto);
        // Los conteos no tienen decimales
        if (desdeCero && valores.every(Number.isInteger)) paso = Math.max(1, Math.ceil(paso));
        const abajo = Math.floor(min / paso) * paso;
        const arriba = Math.ceil(max / paso) * paso;
        const marcas = [];
        for (let v = abajo; v <= arriba + paso / 2; v += paso) marcas.push(Number(v.toFixed(6)));
        return { marcas, y: (v) => ALTO - M.inf - ((v - abajo) / (arriba - abajo)) * (ALTO - M.inf - M.sup) };
    }

    function montar(zona, etiquetas, series, opciones, dibujar) {
        const { antes = '', unidad = '', desdeCero = true } = opciones;
        const { marcas, y } = escala(series.flatMap((s) => s.valores), desdeCero);
        const banda = (ANCHO - M.izq - M.der) / etiquetas.length;
        const x = (i) => M.izq + banda * (i + 0.5);
        const formato = (v) => `${v < 0 ? '−' : ''}${antes}${numero(Math.abs(v))}${unidad}`;

        zona.innerHTML = `
            ${series.length > 1 ? `<div class="leyenda">${series.map((s) => `<span><i style="background:${s.color}"></i>${e(s.nombre)}</span>`).join('')}</div>` : ''}
            <svg viewBox="0 0 ${ANCHO} ${ALTO}" role="group" aria-label="${e(series.map((s) => s.nombre).join(' y '))}">
                ${marcas.map((v) => `<line class="guia" x1="${M.izq}" x2="${ANCHO - M.der}" y1="${y(v)}" y2="${y(v)}"/><text x="${M.izq - 8}" y="${y(v) + 4}" text-anchor="end">${antes}${numero(v)}</text>`).join('')}
                ${etiquetas.map((t, i) => `<text x="${x(i)}" y="${ALTO - 6}" text-anchor="middle">${e(t)}</text>`).join('')}
                ${dibujar({ x, y, banda, formato })}
                ${etiquetas.map((t, i) => `<rect class="zona" data-i="${i}" tabindex="0" role="img" aria-label="${e(`${t}: ${series.map((s) => `${s.nombre} ${formato(s.valores[i])}`).join(', ')}`)}" x="${M.izq + banda * i}" y="${M.sup}" width="${banda}" height="${ALTO - M.sup - M.inf}" fill="transparent"/>`).join('')}
            </svg>
            <div class="grafica-detalle" hidden></div>`;

        const detalle = zona.querySelector('.grafica-detalle');
        const svg = zona.querySelector('svg');
        zona.querySelectorAll('.zona').forEach((rect) => {
            const mostrar = () => {
                const i = Number(rect.dataset.i);
                detalle.textContent = `${etiquetas[i]}\n${series.map((s) => `${s.nombre}: ${formato(s.valores[i])}`).join('\n')}`;
                detalle.style.left = `${(x(i) / ANCHO) * svg.clientWidth}px`;
                detalle.style.top = `${svg.offsetTop + (Math.min(...series.map((s) => y(s.valores[i]))) / ALTO) * svg.clientHeight}px`;
                detalle.hidden = false;
            };
            const ocultar = () => { detalle.hidden = true; };
            rect.addEventListener('pointerenter', mostrar);
            rect.addEventListener('focus', mostrar);
            rect.addEventListener('pointerleave', ocultar);
            rect.addEventListener('blur', ocultar);
        });
    }

    function lineas(zona, etiquetas, series, opciones = {}) {
        montar(zona, etiquetas, series, opciones, ({ x, y, formato }) => series.map((s) => {
            const fin = s.valores.length - 1;
            const trazo = s.valores.map((v, i) => `${i ? 'L' : 'M'}${x(i)},${y(v)}`).join('');
            return `
                ${series.length === 1 ? `<path d="${trazo}L${x(fin)},${ALTO - M.inf}L${x(0)},${ALTO - M.inf}Z" style="fill:${s.color}" fill-opacity=".1"/>` : ''}
                <path d="${trazo}" fill="none" style="stroke:${s.color}" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>
                ${s.valores.map((v, i) => `<circle cx="${x(i)}" cy="${y(v)}" r="4" style="fill:${s.color}" stroke="#fff" stroke-width="2"/>`).join('')}
                ${series.length === 1 ? `<text class="valor" x="${x(fin)}" y="${y(s.valores[fin]) - 10}" text-anchor="middle">${formato(s.valores[fin])}</text>` : ''}`;
        }).join(''));
    }

    function barras(zona, etiquetas, series, opciones = {}) {
        montar(zona, etiquetas, series, opciones, ({ x, y, banda }) => {
            const ancho = Math.min(20, (banda * 0.7) / series.length);
            return series.map((s, n) => s.valores.map((v, i) => {
                const alto = y(0) - y(v);
                if (alto <= 0) return '';
                const izq = x(i) + (n - series.length / 2) * (ancho + 2) + 1;
                const r = Math.min(4, alto);
                return `<path style="fill:${s.color}" d="M${izq},${y(0)}V${y(v) + r}q0,${-r} ${r},${-r}h${ancho - 2 * r}q${r},0 ${r},${r}V${y(0)}Z"/>`;
            }).join('')).join('');
        });
    }

    return { lineas, barras };
})();
