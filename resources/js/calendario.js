/* ============================================================================
   CALENDARIO DE SESIONES (Inicio)
   Los datos llegan en `data-sesiones` (JSON escapado por Blade). Todo el texto
   de usuario (campaña, título) se inserta con textContent: nunca como HTML.
   ============================================================================ */
const MESES = [
    "Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio",
    "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre",
];

const pad = (n) => String(n).padStart(2, "0");
/** YYYY-MM-DD en hora LOCAL (toISOString usa UTC y marcaba mal el "hoy"). */
const clave = (y, m, d) => `${y}-${pad(m + 1)}-${pad(d)}`;

function el(tag, clase, texto) {
    const e = document.createElement(tag);
    if (clase) e.className = clase;
    if (texto != null) e.textContent = texto;
    return e;
}

export function iniciarCalendario(raiz) {
    let sesiones = {};
    try {
        sesiones = JSON.parse(raiz.dataset.sesiones || "{}");
    } catch {
        sesiones = {};
    }

    const titulo = raiz.querySelector("[data-cal-titulo]");
    const grid = raiz.querySelector("[data-cal-grid]");
    // El panel de detalle es hermano del calendario, dentro de la misma sección
    const detalle = (raiz.closest("section") ?? document).querySelector("[data-cal-detalle]");
    let fecha = new Date();
    fecha.setDate(1);
    let seleccionado = null;

    const plantilla = (raiz.closest("section") ?? document).querySelector("[data-cal-plantilla-asignar]");
    const hoyClave = () => {
        const h = new Date();
        return clave(h.getFullYear(), h.getMonth(), h.getDate());
    };

    function mostrarDia(k) {
        seleccionado = k;
        detalle.replaceChildren();
        const lista = sesiones[k] || [];
        const pasado = k < hoyClave();

        const f = new Date(`${k}T00:00:00`);
        detalle.append(
            el(
                "h3",
                "cal-detalle-titulo",
                f.toLocaleDateString("es-ES", { weekday: "long", day: "numeric", month: "long" }),
            ),
        );
        for (const s of lista) {
            const fila = el("a", "cal-sesion-item" + (s.finalizada ? " cal-sesion-item--fin" : ""));
            fila.href = `/campanyas/${encodeURIComponent(s.campana_id)}`;
            fila.append(
                el("strong", null, s.campana),
                el("span", "cal-sesion-txt", `Sesión ${s.numero}: ${s.titulo}`),
                el("span", "cal-sesion-hora", s.hora && s.hora !== "00:00" ? s.hora : ""),
            );
            if (s.finalizada) fila.append(el("span", "cal-fin-etiqueta", "Finalizada"));
            detalle.append(fila);
        }
        if (!lista.length) detalle.append(el("p", "cal-dia-vacio", "No hay sesiones este día."));

        // Asignar el día a una campaña existente (solo hoy y futuro)
        if (plantilla && !pasado) {
            const caja = plantilla.content.firstElementChild.cloneNode(true);
            const campo = caja.querySelector('[name="fecha"]');
            if (campo) campo.value = k;
            detalle.append(caja);
        }

        grid.querySelectorAll(".cal-celda").forEach((c) =>
            c.classList.toggle("cal-activa", c.dataset.fecha === k),
        );
    }

    function render() {
        const year = fecha.getFullYear();
        const month = fecha.getMonth();
        titulo.textContent = `${MESES[month]} ${year}`;
        grid.replaceChildren();

        // Lunes = 0
        const offset = (new Date(year, month, 1).getDay() + 6) % 7;
        const dias = new Date(year, month + 1, 0).getDate();
        const hoy = new Date();
        const hoyK = clave(hoy.getFullYear(), hoy.getMonth(), hoy.getDate());

        for (let i = 0; i < offset; i++) grid.append(el("div", "cal-celda cal-vacia"));

        for (let dia = 1; dia <= dias; dia++) {
            const k = clave(year, month, dia);
            const delDia = sesiones[k];
            const esHoy = k === hoyK;
            const pasado = k < hoyK;
            const hayPendiente = delDia?.some((x) => !x.finalizada);
            const celda = el("button", "cal-celda");
            celda.type = "button";
            celda.addEventListener("click", () => mostrarDia(k));
            if (delDia) celda.classList.add("cal-con-sesion");
            if (delDia && !hayPendiente) celda.classList.add("cal-finalizada");
            if (pasado) celda.classList.add("cal-pasada");
            celda.dataset.fecha = k;
            if (esHoy) {
                celda.classList.add("cal-hoy");
                celda.setAttribute("aria-current", "date");
            }
            celda.append(el("span", "cal-numero", dia));
            // Nombre accesible = texto visible + detalle oculto (WCAG 2.5.3, sin aria-label que lo contradiga)
            const detalle = delDia
                ? ` de ${MESES[month]}: ${delDia.length} sesión(es)${hayPendiente ? "" : ", finalizada"}. `
                : ` de ${MESES[month]}${pasado ? "" : ": asignar a una campaña"}`;
            celda.append(el("span", "sr-only", detalle));
            // Con varias sesiones, el resto de campañas también se lee
            if (delDia?.length > 1) celda.append(el("span", "sr-only", delDia.slice(1).map((x) => x.campana).join(", ") + ". "));

            if (delDia) {
                const etiqueta = el("span", "cal-campana-label", delDia[0].campana);
                celda.append(etiqueta);
                if (!hayPendiente) {
                    const marca = el("span", "cal-fin-marca", "✓");
                    marca.setAttribute("aria-hidden", "true");
                    celda.append(marca);
                }
                celda.append(el("span", "cal-punto"));
                if (delDia.length > 1) {
                    const mas = el("span", "cal-mas", `+${delDia.length - 1}`);
                    mas.setAttribute("aria-hidden", "true");
                    celda.append(mas);
                }
            }
            grid.append(celda);
        }

        // Al cambiar de mes se limpia el detalle salvo que el día elegido siga visible
        if (!seleccionado || !seleccionado.startsWith(`${year}-${pad(month + 1)}`)) {
            detalle.replaceChildren();
            seleccionado = null;
        } else {
            mostrarDia(seleccionado);
        }
    }

    function cambiarMes(delta) {
        fecha = new Date(fecha.getFullYear(), fecha.getMonth() + delta, 1);
        render();
    }

    raiz.querySelector("[data-cal-prev]").addEventListener("click", () => cambiarMes(-1));
    raiz.querySelector("[data-cal-next]").addEventListener("click", () => cambiarMes(1));
    raiz.querySelector("[data-cal-hoy]").addEventListener("click", () => {
        fecha = new Date();
        fecha.setDate(1);
        render();
    });

    render();
}
