/* ============================================================================
   SELECTOR DE FECHA PROPIO
   Sustituye al calendario nativo del navegador (distinto en cada sistema, en el
   idioma del navegador y fuera del estilo de la web). Mejora cualquier
   <input type="date" data-datepicker>: el input pasa a ser hidden (sigue enviando
   YYYY-MM-DD y respeta min/max) y se añade un botón que despliega, bajo el campo,
   un calendario en español con semana que empieza en lunes.

   Si cambias input.value desde JS, lanza después input.dispatchEvent(new Event("change"))
   para que el botón muestre la fecha nueva.
   ============================================================================ */
const MESES = ["Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"];
const pad = (n) => String(n).padStart(2, "0");
const clave = (y, m, d) => `${y}-${pad(m + 1)}-${pad(d)}`;

function el(tag, clase, texto) {
    const e = document.createElement(tag);
    if (clase) e.className = clase;
    if (texto != null) e.textContent = texto;
    return e;
}

const aFecha = (k) => {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(k || "");
    return m ? new Date(+m[1], +m[2] - 1, +m[3]) : null;
};

const legible = (k) => {
    const f = aFecha(k);
    return f ? f.toLocaleDateString("es-ES", { weekday: "short", day: "numeric", month: "long", year: "numeric" }) : "";
};

let contador = 0;

function montar(input) {
    if (input.dataset.dpListo) return;
    input.dataset.dpListo = "1";
    const id = input.id || `dp-${++contador}`;
    const min = input.min || null;
    const max = input.max || null;
    input.type = "hidden";

    const raiz = el("div", "dp");
    const boton = el("button", "control dp-boton");
    boton.type = "button";
    boton.id = `${id}-boton`;
    boton.setAttribute("aria-expanded", "false");
    boton.setAttribute("aria-controls", `${id}-panel`);
    const textoBoton = el("span", "dp-valor");
    boton.append(textoBoton, el("span", "dp-flecha", "▾"));

    const panel = el("div", "dp-panel");
    panel.id = `${id}-panel`;
    panel.hidden = true;
    panel.setAttribute("role", "group");
    panel.setAttribute("aria-label", "Elegir fecha");

    const cab = el("div", "dp-cab");
    const prev = el("button", "dp-nav", "‹");
    const next = el("button", "dp-nav", "›");
    prev.type = next.type = "button";
    prev.setAttribute("aria-label", "Mes anterior");
    next.setAttribute("aria-label", "Mes siguiente");
    const titulo = el("strong", "dp-titulo");
    titulo.setAttribute("aria-live", "polite");
    cab.append(prev, titulo, next);

    const semana = el("div", "dp-semana");
    semana.setAttribute("aria-hidden", "true");
    for (const d of ["L", "M", "X", "J", "V", "S", "D"]) semana.append(el("span", null, d));

    const grid = el("div", "dp-grid");
    const pie = el("div", "dp-pie");
    const hoyBtn = el("button", "dp-accion", "Hoy");
    const borrar = el("button", "dp-accion", "Borrar");
    hoyBtn.type = borrar.type = "button";
    pie.append(hoyBtn, borrar);

    panel.append(cab, semana, grid, pie);
    raiz.append(boton, panel);
    input.after(raiz);

    // La etiqueta del campo apunta ahora al botón visible
    const etiqueta = id && document.querySelector(`label[for="${CSS.escape(id)}"]`);
    if (etiqueta) etiqueta.htmlFor = boton.id;

    let vista = aFecha(input.value) || new Date();
    vista = new Date(vista.getFullYear(), vista.getMonth(), 1);

    const fueraDeRango = (k) => (min && k < min) || (max && k > max);

    function pintarBoton() {
        const t = legible(input.value);
        textoBoton.textContent = t || "Elegir fecha…";
        textoBoton.classList.toggle("dp-vacio", !t);
    }

    function pintar() {
        titulo.textContent = `${MESES[vista.getMonth()]} ${vista.getFullYear()}`;
        grid.replaceChildren();
        const y = vista.getFullYear();
        const m = vista.getMonth();
        const offset = (new Date(y, m, 1).getDay() + 6) % 7;
        const dias = new Date(y, m + 1, 0).getDate();
        const hoy = new Date();
        const hoyK = clave(hoy.getFullYear(), hoy.getMonth(), hoy.getDate());

        for (let i = 0; i < offset; i++) grid.append(el("span"));
        for (let d = 1; d <= dias; d++) {
            const k = clave(y, m, d);
            const b = el("button", "dp-dia", d);
            b.type = "button";
            b.dataset.fecha = k;
            if (k === hoyK) b.classList.add("dp-hoy");
            if (k === input.value) {
                b.classList.add("dp-sel");
                b.setAttribute("aria-pressed", "true");
            }
            if (fueraDeRango(k)) b.disabled = true;
            b.setAttribute("aria-label", legible(k));
            grid.append(b);
        }
    }

    function abrir(si) {
        panel.hidden = !si;
        boton.setAttribute("aria-expanded", String(si));
        if (si) {
            const f = aFecha(input.value);
            if (f) vista = new Date(f.getFullYear(), f.getMonth(), 1);
            pintar();
        }
    }

    function elegir(k) {
        input.value = k;
        pintarBoton();
        // "input" y "change" por si otra parte de la página escucha el campo
        input.dispatchEvent(new Event("input", { bubbles: true }));
        abrir(false);
        boton.focus();
    }

    boton.addEventListener("click", () => abrir(panel.hidden));
    prev.addEventListener("click", () => { vista = new Date(vista.getFullYear(), vista.getMonth() - 1, 1); pintar(); });
    next.addEventListener("click", () => { vista = new Date(vista.getFullYear(), vista.getMonth() + 1, 1); pintar(); });
    grid.addEventListener("click", (e) => {
        const d = e.target.closest(".dp-dia");
        if (d && !d.disabled) elegir(d.dataset.fecha);
    });
    hoyBtn.addEventListener("click", () => {
        const h = new Date();
        const k = clave(h.getFullYear(), h.getMonth(), h.getDate());
        if (!fueraDeRango(k)) elegir(k);
    });
    borrar.addEventListener("click", () => elegir(""));
    raiz.addEventListener("keydown", (e) => {
        if (e.key === "Escape" && !panel.hidden) {
            e.stopPropagation(); // que no cierre también el modal que lo contiene
            e.preventDefault();
            abrir(false);
            boton.focus();
        }
    });
    // Valor cambiado desde fuera (rellenar un formulario de edición, reset…)
    input.addEventListener("change", pintarBoton);
    input.form?.addEventListener("reset", () => setTimeout(pintarBoton));

    pintarBoton();
}

export function iniciarDatepickers(ambito = document) {
    ambito.querySelectorAll('input[type="date"][data-datepicker]').forEach(montar);
}

iniciarDatepickers();
