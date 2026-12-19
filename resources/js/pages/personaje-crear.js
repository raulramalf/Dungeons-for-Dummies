/* ============================================================================
   PÁGINA: CREAR PERSONAJE — asistente por pasos
   · Cada opción (especie, clase, trasfondo, subclase) muestra su información al elegirla.
   · Características: conjunto estándar, compra de puntos o tiradas 4d6, con sugerencia
     según la clase y la mejora de característica del trasfondo.
   · Ficha en vivo a un lado con modificadores, PG, CA, etc.
   Mejora progresiva: sin JS el formulario completo se ve de una vez y se envía igual
   (el servidor valida todo y calcula PG/CA/velocidad).

   SEGURIDAD: el catálogo viene de la base de datos y todo texto se inserta con
   textContent. La única excepción son las descripciones, que traen formato (tablas,
   títulos): el servidor las limpia con HtmlSeguro (solo etiquetas de formato, sin atributos).
   ============================================================================ */

const $ = (sel, raiz = document) => raiz.querySelector(sel);
const $$ = (sel, raiz = document) => [...raiz.querySelectorAll(sel)];

const raiz = $("[data-asistente]");
if (raiz) iniciar();

function iniciar() {
    const catalogo = JSON.parse($("#pc-catalogo").textContent || "{}");
    const form = $("[data-form]", raiz);
    const secciones = $$("[data-paso]", raiz);
    const ULTIMO = secciones.length - 1;

    const CLAVES = ["fuerza", "destreza", "constitucion", "inteligencia", "sabiduria", "carisma"];
    const ABREV = { fuerza: "FUE", destreza: "DES", constitucion: "CON", inteligencia: "INT", sabiduria: "SAB", carisma: "CAR" };
    const NOMBRE = { fuerza: "Fuerza", destreza: "Destreza", constitucion: "Constitución", inteligencia: "Inteligencia", sabiduria: "Sabiduría", carisma: "Carisma" };

    const norm = (t) => String(t ?? "").toLowerCase().normalize("NFD").replace(/\p{Diacritic}/gu, "").trim();
    const mod = (v) => Math.floor((v - 10) / 2);
    const signo = (n) => (n >= 0 ? "+" : "−") + Math.abs(n);

    function el(tag, clase, texto) {
        const e = document.createElement(tag);
        if (clase) e.className = clase;
        if (texto != null && texto !== "") e.textContent = texto;
        return e;
    }

    /* ------------------------------------------------------------------ estado */
    const estado = {
        paso: 0,
        raza: null, clase: null, subclase: null, trasfondo: null,
        metodo: "estandar",
        base: {}, tiradas: [],
        tocado: false, // ¿el jugador ha tocado el reparto a mano? (si no, se sugiere solo)
        bono: { modo: "21", dos: null, uno: null },
    };
    const porId = (lista, id) => (catalogo[lista] || []).find((x) => String(x.id) === String(id)) || null;

    /* ------------------------------------------------------- prioridad por clase */
    // Orden de importancia de las características para cada clase (guía habitual de 5e)
    const PRIORIDAD = {
        barbaro: "fuerza constitucion destreza sabiduria carisma inteligencia",
        bardo: "carisma destreza constitucion sabiduria inteligencia fuerza",
        clerigo: "sabiduria constitucion fuerza carisma destreza inteligencia",
        druida: "sabiduria constitucion destreza inteligencia carisma fuerza",
        guerrero: "fuerza constitucion destreza sabiduria inteligencia carisma",
        monje: "destreza sabiduria constitucion fuerza inteligencia carisma",
        paladin: "fuerza carisma constitucion sabiduria destreza inteligencia",
        explorador: "destreza sabiduria constitucion fuerza inteligencia carisma",
        picaro: "destreza constitucion inteligencia sabiduria carisma fuerza",
        hechicero: "carisma constitucion destreza sabiduria inteligencia fuerza",
        brujo: "carisma constitucion destreza sabiduria inteligencia fuerza",
        mago: "inteligencia constitucion destreza sabiduria carisma fuerza",
        barbarian: "barbaro", bard: "bardo", cleric: "clerigo", druid: "druida", fighter: "guerrero",
        monk: "monje", ranger: "explorador", rogue: "picaro", sorcerer: "hechicero", warlock: "brujo", wizard: "mago",
    };

    function prioridadClase(clase) {
        if (!clase) return [...CLAVES];
        for (const n of [clase.nombre, clase.nombre_en]) {
            let k = PRIORIDAD[norm(n)];
            if (k && PRIORIDAD[k]) k = PRIORIDAD[k]; // alias inglés → español
            if (k) return k.split(" ");
        }
        // Clase personalizada: su característica principal, CON, DES y el resto
        const orden = [norm(clase.principal), "constitucion", "destreza", ...CLAVES].filter((c) => CLAVES.includes(c));
        return [...new Set(orden)];
    }

    /* ---------------------------------------------------------- tarjetas de opción */
    const metros = (v) => String(v).replace(".", ",");
    const SUB = {
        razas: (r) => [r.tamano, r.velocidad ? `${metros(r.velocidad)} m` : ""].filter(Boolean).join(" · "),
        clases: (c) => [c.dado, c.principal ? `Principal: ${c.principal}` : ""].filter(Boolean).join(" · "),
        trasfondos: (t) => (t.habilidades || []).join(", "),
    };
    const SELECCION = { razas: "raza", clases: "clase", trasfondos: "trasfondo" };

    function pintarOpciones(lista) {
        const caja = $(`[data-opciones="${lista}"]`, raiz);
        const campo = caja.dataset.campo;
        const actual = $(`[data-valor="${campo}"]`, raiz).value;
        const items = catalogo[lista] || [];
        if (!items.length) caja.append(el("p", "pc-info-vacio", "No hay opciones disponibles todavía."));

        for (const it of items) {
            const lab = el("label", "pc-card");
            const radio = document.createElement("input");
            radio.type = "radio";
            radio.name = `_${lista}`;
            radio.value = it.id;
            radio.className = "sr-only";
            radio.checked = String(it.id) === String(actual);
            lab.append(radio, el("span", "pc-card-nombre", it.nombre));
            const sub = SUB[lista](it);
            if (sub) lab.append(el("span", "pc-card-sub", sub));
            if (it.origen && it.origen !== "Oficiales") lab.append(el("span", "pc-card-etq", it.origen));
            caja.append(lab);
        }

        caja.addEventListener("change", (e) => {
            if (e.target.type !== "radio") return;
            elegir(lista, e.target.value);
        });
        if (actual) elegir(lista, actual, true);
    }

    function elegir(lista, id, inicial = false) {
        const clave = SELECCION[lista];
        estado[clave] = porId(lista, id);
        $(`[data-valor="${clave}_id"]`, raiz).value = estado[clave]?.id ?? "";
        pintarInfo(lista);
        if (lista === "clases") {
            estado.subclase = null;
            pintarSubclases();
            if (!estado.tocado && !inicial) aplicarSugerencia(true);
            pintarRecomendacion();
            if (estado.trasfondo && !estado.tocado && !inicial) prepararBonos(); // reordena el +2/+1 según la clase
        }
        if (lista === "trasfondos") prepararBonos();
        refrescar();
    }

    /* ---------------------------------------------------------- paneles de info */
    function fila(etiqueta, valor) {
        const v = Array.isArray(valor) ? valor.join(", ") : valor;
        if (!v) return null;
        const f = el("div", "pc-info-fila");
        f.append(el("dt", null, etiqueta), el("dd", null, v));
        return f;
    }

    /* Descripción con formato: el HTML ya viene limpio del servidor. */
    function descripcion(html) {
        const d = el("div", "pc-info-desc");
        d.innerHTML = html;
        return d;
    }

    function pintarInfo(lista) {
        const caja = $(`[data-info="${lista}"]`, raiz);
        caja.replaceChildren();
        const it = estado[SELECCION[lista]];
        if (!it) return caja.append(el("p", "pc-info-vacio", "Selecciona una opción para ver sus detalles."));

        caja.append(el("h4", null, it.nombre));
        if (it.descripcion) caja.append(descripcion(it.descripcion));
        const dl = el("dl", "pc-info-lista");

        if (lista === "razas") {
            dl.append(...[
                fila("Tamaño", it.tamano),
                fila("Velocidad", it.velocidad ? `${metros(it.velocidad)} m` : ""),
                fila("Rasgos", it.rasgos),
                fila("Idiomas", it.idiomas),
            ].filter(Boolean));
        } else if (lista === "clases") {
            const pg1 = parseInt(String(it.dado).replace(/\D/g, ""), 10);
            dl.append(...[
                fila("Dado de golpe", it.dado ? `${it.dado} (PG a nivel 1: ${pg1 || "?"} + mod. CON)` : ""),
                fila("Característica principal", it.principal),
                fila("Salvaciones", it.salvaciones),
                fila("Armaduras", it.armaduras),
                fila("Armas", it.armas),
                fila("Herramientas", it.herramientas),
                fila("Te conviene subir", prioridadClase(it).slice(0, 3).map((c) => NOMBRE[c])),
            ].filter(Boolean));
        } else {
            const m = it.mejora || {};
            dl.append(...[
                fila("Habilidades", it.habilidades),
                fila("Herramientas", it.herramientas),
                fila("Mejora de característica", m.opciones ? `${m.opciones.join(", ")} (+2/+1 o +1/+1/+1)` : ""),
                fila("Dote de origen", it.dote),
            ].filter(Boolean));
        }
        if (dl.children.length) caja.append(dl);
    }

    function pintarSubclases() {
        const caja = $("[data-subclase-caja]", raiz);
        const sel = $("[data-subclase]", raiz);
        const lista = (catalogo.subclases || []).filter((s) => String(s.clase_id) === String(estado.clase?.id));
        sel.replaceChildren(new Option("Sin subclase todavía", ""));
        for (const s of lista) sel.append(new Option(s.nombre, s.id));
        caja.hidden = !lista.length;
        pintarSubInfo();
    }

    function pintarSubInfo() {
        const caja = $('[data-info="subclases"]', raiz);
        caja.replaceChildren();
        const s = estado.subclase;
        if (!s) return;
        caja.append(el("h4", null, s.nombre));
        if (s.descripcion) caja.append(descripcion(s.descripcion));
        const dl = el("dl", "pc-info-lista");
        dl.append(...[fila("Disponible a nivel", s.nivel), fila("Rasgos", s.rasgos)].filter(Boolean));
        if (dl.children.length) caja.append(dl);
    }

    $("[data-subclase]", raiz).addEventListener("change", (e) => {
        estado.subclase = porId("subclases", e.target.value);
        pintarSubInfo();
        refrescar();
    });

    /* --------------------------------------------------------------- alineamiento */
    const selAlin = $("[data-alineamiento]", raiz);
    selAlin.addEventListener("change", () => {
        const o = selAlin.selectedOptions[0];
        $("[data-alineamiento-desc]", raiz).textContent =
            o?.dataset.desc || "Cómo se comporta tu personaje ante la ley y la moral.";
        refrescar();
    });

    /* ------------------------------------------------------------ características */
    const COSTE = { 8: 0, 9: 1, 10: 2, 11: 3, 12: 4, 13: 5, 14: 7, 15: 9 };
    const ESTANDAR = [15, 14, 13, 12, 10, 8];
    const COMPRA_SUGERIDA = [15, 15, 13, 10, 10, 8];
    const PUNTOS = 27;
    const filas = Object.fromEntries(CLAVES.map((k) => [k, $(`[data-stat="${k}"]`, raiz)]));

    const gastados = () => CLAVES.reduce((s, k) => s + (COSTE[estado.base[k]] ?? 0), 0);

    function repartir(valores) {
        const orden = prioridadClase(estado.clase);
        orden.forEach((k, i) => (estado.base[k] = valores[i]));
    }

    function aplicarSugerencia(silencioso = false) {
        if (estado.metodo === "estandar") repartir(ESTANDAR);
        else if (estado.metodo === "compra") repartir(COMPRA_SUGERIDA);
        else if (estado.tiradas.length === 6) repartir([...estado.tiradas].sort((a, b) => b - a));
        else if (!silencioso) return mostrarError("Primero tira los dados.");
        if (!silencioso) estado.tocado = false;
        pintarStats();
    }

    function pintarRecomendacion() {
        const p = $("[data-recomendacion]", raiz);
        p.hidden = !estado.clase;
        if (estado.clase) {
            const top = prioridadClase(estado.clase).slice(0, 3).map((c) => NOMBRE[c]).join(", ");
            p.textContent = `Para ${estado.clase.nombre} suelen ser más importantes: ${top}.`;
        }
    }

    function rellenarSelects() {
        for (const k of CLAVES) {
            const sel = $("[data-base]", filas[k]);
            const valores = estado.metodo === "estandar" ? ESTANDAR : estado.metodo === "compra" ? [8, 9, 10, 11, 12, 13, 14, 15] : Array.from({ length: 16 }, (_, i) => i + 3);
            sel.replaceChildren(...[...valores].sort((a, b) => b - a).map((v) => new Option(v, v)));
            sel.disabled = estado.metodo === "compra";
        }
    }

    function reiniciarBase() {
        estado.base = {};
        if (estado.metodo === "estandar") repartir(ESTANDAR);
        else if (estado.metodo === "compra") CLAVES.forEach((k) => (estado.base[k] = 8));
        else if (estado.tiradas.length === 6) repartir([...estado.tiradas].sort((a, b) => b - a));
        else CLAVES.forEach((k) => (estado.base[k] = 10));
        estado.tocado = false;
    }

    function bonoDe(k) {
        const b = estado.bono;
        const m = estado.trasfondo?.mejora;
        if (!m?.opciones || estado.sinBonos) return 0;
        const opciones = m.opciones.map(norm);
        if (!opciones.includes(k)) return 0;
        if (b.modo === "111") return 1;
        return (b.dos === k ? 2 : 0) + (b.uno === k ? 1 : 0);
    }
    const finalDe = (k) => Math.min(20, (estado.base[k] ?? 10) + bonoDe(k));

    function pintarStats() {
        const restantes = PUNTOS - gastados();
        for (const k of CLAVES) {
            const f = filas[k];
            const sel = $("[data-base]", f);
            sel.value = String(estado.base[k]);
            const b = bonoDe(k);
            $("[data-bono]", f).textContent = b ? `+${b} trasfondo` : "";
            const fin = finalDe(k);
            $("[data-final]", f).textContent = fin;
            $("[data-mod]", f).textContent = signo(mod(fin));
            $("[data-final-input]", f).value = fin;
            if (estado.metodo === "compra") {
                $("[data-menos]", f).disabled = estado.base[k] <= 8;
                $("[data-mas]", f).disabled = estado.base[k] >= 15 || (COSTE[estado.base[k] + 1] - COSTE[estado.base[k]]) > restantes;
            }
        }
        const pt = $("[data-puntos]", raiz);
        pt.hidden = estado.metodo !== "compra";
        pt.textContent = `Puntos restantes: ${restantes} / ${PUNTOS}`;
        pt.classList.toggle("pc-puntos--cero", restantes === 0);
        refrescar();
    }

    function ponerMetodo(m) {
        estado.metodo = m;
        $("[data-tirar]", raiz).hidden = m !== "tiradas";
        $$("[data-menos], [data-mas]", raiz).forEach((b) => (b.hidden = m !== "compra"));
        rellenarSelects();
        reiniciarBase();
        pintarStats();
    }

    // Cambio manual de una característica
    raiz.addEventListener("change", (e) => {
        const sel = e.target.closest("[data-base]");
        if (!sel) return;
        const k = sel.closest("[data-stat]").dataset.stat;
        const nuevo = parseInt(sel.value, 10);
        if (estado.metodo === "estandar") {
            // Intercambia con la característica que tenía ese valor (cada valor se usa una vez)
            const otra = CLAVES.find((c) => c !== k && estado.base[c] === nuevo);
            if (otra) estado.base[otra] = estado.base[k];
        }
        estado.base[k] = nuevo;
        estado.tocado = true;
        pintarStats();
    });

    raiz.addEventListener("click", (e) => {
        const mas = e.target.closest("[data-mas]");
        const menos = e.target.closest("[data-menos]");
        if (mas || menos) {
            const k = (mas || menos).closest("[data-stat]").dataset.stat;
            estado.base[k] += mas ? 1 : -1;
            estado.tocado = true;
            pintarStats();
        }
    });

    $$('input[name="_metodo"]', raiz).forEach((r) => r.addEventListener("change", () => r.checked && ponerMetodo(r.value)));
    $("[data-recomendar]", raiz).addEventListener("click", () => { limpiarError(); aplicarSugerencia(); });
    $("[data-tirar]", raiz).addEventListener("click", () => {
        // 4d6 descartando el más bajo, seis veces
        estado.tiradas = Array.from({ length: 6 }, () => {
            const d = Array.from({ length: 4 }, () => 1 + Math.floor(Math.random() * 6)).sort((a, b) => a - b);
            return d[1] + d[2] + d[3];
        });
        repartir([...estado.tiradas].sort((a, b) => b - a));
        estado.tocado = false;
        const p = $("[data-recomendacion]", raiz);
        p.hidden = false;
        p.textContent = `Has sacado: ${estado.tiradas.join(", ")}. Se han asignado según tu clase; cámbialos si quieres.`;
        pintarStats();
    });

    /* ----------------------------------------------- mejora de característica */
    function prepararBonos() {
        const caja = $("[data-bonos-caja]", raiz);
        const m = estado.trasfondo?.mejora;
        // Las opciones se ordenan por lo que más le conviene a la clase: la primera lleva el +2
        const prio = prioridadClase(estado.clase);
        const opciones = (m?.opciones || []).map(norm).filter((c) => CLAVES.includes(c))
            .sort((a, b) => prio.indexOf(a) - prio.indexOf(b));
        caja.hidden = !opciones.length || estado.sinBonos;
        if (!opciones.length || estado.sinBonos) {
            estado.bono = { modo: "21", dos: null, uno: null };
            return pintarStats();
        }
        $("[data-bonos-ayuda]", raiz).textContent =
            `${estado.trasfondo.nombre} permite mejorar: ${opciones.map((c) => NOMBRE[c]).join(", ")}.`;
        const dos = $("[data-bono-dos]", raiz);
        const uno = $("[data-bono-uno]", raiz);
        for (const s of [dos, uno]) s.replaceChildren(...opciones.map((c) => new Option(NOMBRE[c], c)));
        estado.bono.dos = opciones[0];
        estado.bono.uno = opciones[1] ?? opciones[0];
        dos.value = estado.bono.dos;
        uno.value = estado.bono.uno;
        // Con solo 2 opciones no cabe el reparto +1/+1/+1
        $('input[name="_bono_modo"][value="111"]', raiz).closest("label").hidden = opciones.length < 3;
        estado.bono.modo = "21";
        $('input[name="_bono_modo"][value="21"]', raiz).checked = true;
        sincronizarBonos();
    }

    function sincronizarBonos() {
        const dos = $("[data-bono-dos]", raiz);
        const uno = $("[data-bono-uno]", raiz);
        estado.bono.dos = dos.value;
        // +2 y +1 no pueden ir a la misma característica
        if (uno.value === dos.value) uno.value = [...uno.options].find((o) => o.value !== dos.value)?.value ?? uno.value;
        estado.bono.uno = uno.value;
        $(".pc-bonos-sel", raiz).hidden = estado.bono.modo === "111";
        pintarStats();
    }
    $("[data-bono-dos]", raiz).addEventListener("change", sincronizarBonos);
    $("[data-bono-uno]", raiz).addEventListener("change", sincronizarBonos);
    $$('input[name="_bono_modo"]', raiz).forEach((r) =>
        r.addEventListener("change", () => { if (r.checked) { estado.bono.modo = r.value; sincronizarBonos(); } }),
    );

    /* ----------------------------------------------------------- ficha en vivo */
    const nombreIn = $("[data-nombre]", raiz);
    const nivelIn = $("[data-nivel]", raiz);
    const avatarIn = $("[data-avatar]", raiz);
    const vivoImg = $("[data-vivo-img]", raiz);

    function datosDerivados() {
        const nivel = Math.min(20, Math.max(1, parseInt(nivelIn.value, 10) || 1));
        const dado = parseInt(String(estado.clase?.dado || "").replace(/\D/g, ""), 10) || 0;
        const con = mod(finalDe("constitucion"));
        const pg = dado ? Math.max(1, dado + con + (nivel - 1) * (Math.floor(dado / 2) + 1 + con)) : null;
        return {
            nivel, dado, pg,
            ca: 10 + mod(finalDe("destreza")),
            ini: mod(finalDe("destreza")),
            comp: 2 + Math.floor((nivel - 1) / 4),
            vel: parseFloat(estado.raza?.velocidad) || (estado.raza ? 9 : null),
        };
    }

    function refrescar() {
        const d = datosDerivados();
        $("[data-vivo-nombre]", raiz).textContent = nombreIn.value.trim() || "Sin nombre";
        const partes = [estado.raza?.nombre, estado.clase?.nombre, estado.subclase?.nombre].filter(Boolean);
        $("[data-vivo-sub]", raiz).textContent = partes.length ? `${partes.join(" · ")} · Nivel ${d.nivel}` : "Elige especie y clase";

        const url = avatarIn.value.trim();
        vivoImg.hidden = !/^https?:\/\//i.test(url);
        if (!vivoImg.hidden && vivoImg.dataset.url !== url) {
            vivoImg.dataset.url = url;
            vivoImg.src = url;
        }

        const stats = $("[data-vivo-stats]", raiz);
        stats.replaceChildren();
        for (const k of CLAVES) {
            const c = el("div", "pc-vivo-stat");
            c.append(el("dt", null, ABREV[k]), el("dd", null, String(finalDe(k))), el("dd", "pc-vivo-mod", signo(mod(finalDe(k)))));
            stats.append(c);
        }
        const datos = $("[data-vivo-datos]", raiz);
        datos.replaceChildren();
        for (const [et, val] of [
            ["PG", d.pg ?? "—"], ["CA", d.ca], ["Iniciativa", signo(d.ini)],
            ["Competencia", `+${d.comp}`], ["Velocidad", d.vel ? `${metros(d.vel)} m` : "—"], ["Dado de golpe", estado.clase?.dado || "—"],
        ]) {
            const f = el("div", "pc-vivo-dato");
            f.append(el("dt", null, et), el("dd", null, String(val)));
            datos.append(f);
        }
        if (estado.paso === ULTIMO) pintarResumen(d);
    }
    [nombreIn, nivelIn, avatarIn].forEach((i) => i.addEventListener("input", refrescar));
    vivoImg.addEventListener("error", () => (vivoImg.hidden = true));

    function pintarResumen(d) {
        const caja = $("[data-resumen]", raiz);
        caja.replaceChildren();
        const dl = el("dl", "pc-info-lista");
        const filasR = [
            fila("Nombre", nombreIn.value.trim()),
            fila("Nivel", String(d.nivel)),
            fila("Alineamiento", selAlin.value),
            fila("Especie", estado.raza?.nombre),
            fila("Clase", [estado.clase?.nombre, estado.subclase?.nombre].filter(Boolean).join(" — ")),
            fila("Trasfondo", estado.trasfondo?.nombre),
            fila("Salvaciones", estado.clase?.salvaciones),
            fila("Habilidades", estado.trasfondo?.habilidades),
            fila("Dote de origen", estado.trasfondo?.dote),
            fila("Puntos de golpe", d.pg ? String(d.pg) : ""),
            fila("Clase de armadura", `${d.ca} (sin armadura)`),
        ].filter(Boolean);
        dl.append(...filasR);
        caja.append(dl, el("p", "pc-mini", "PG y CA son valores iniciales; podrás ajustarlos en la ficha (armadura, objetos, etc.)."));
    }

    /* ------------------------------------------------------------------ pasos */
    const errorEl = $("[data-error]", raiz);
    function mostrarError(t) { errorEl.textContent = t; errorEl.hidden = false; }
    function limpiarError() { errorEl.hidden = true; }

    function validarPaso(i) {
        if (i === 0) {
            if (!nombreIn.value.trim()) return nombreIn.focus(), "Ponle un nombre a tu personaje.";
            const n = parseInt(nivelIn.value, 10);
            if (!(n >= 1 && n <= 20)) return nivelIn.focus(), "El nivel debe estar entre 1 y 20.";
        }
        if (i === 1 && !estado.raza) return "Elige una especie para continuar.";
        if (i === 2 && !estado.clase) return "Elige una clase para continuar.";
        if (i === 4 && estado.metodo === "compra" && gastados() > PUNTOS) return "Te has pasado de los 27 puntos.";
        return null;
    }

    function irA(destino) {
        limpiarError();
        // Hacia delante solo si los pasos intermedios son válidos
        for (let i = estado.paso; i < destino; i++) {
            const err = validarPaso(i);
            if (err) { destino = i; mostrarError(err); break; }
        }
        estado.paso = Math.max(0, Math.min(ULTIMO, destino));
        secciones.forEach((s, i) => (s.hidden = i !== estado.paso));
        $$("[data-ir]", raiz).forEach((b) => {
            const i = parseInt(b.dataset.ir, 10);
            b.closest("li").classList.toggle("activo", i === estado.paso);
            b.closest("li").classList.toggle("hecho", i < estado.paso);
            b.toggleAttribute("aria-current", i === estado.paso);
            if (i === estado.paso) b.setAttribute("aria-current", "step");
        });
        $("[data-atras]", raiz).hidden = estado.paso === 0;
        $("[data-adelante]", raiz).hidden = estado.paso === ULTIMO;
        $("[data-crear]", raiz).hidden = estado.paso !== ULTIMO;
        refrescar();
        if (!errorEl.hidden) return;
        $(".pc-pasos", raiz).scrollIntoView({ block: "start", behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth" });
    }

    $("[data-adelante]", raiz).addEventListener("click", () => irA(estado.paso + 1));
    $("[data-atras]", raiz).addEventListener("click", () => irA(estado.paso - 1));
    $$("[data-ir]", raiz).forEach((b) => b.addEventListener("click", () => irA(parseInt(b.dataset.ir, 10))));

    form.addEventListener("submit", (e) => {
        // Enter en un paso intermedio avanza en vez de enviar
        if (estado.paso < ULTIMO) {
            e.preventDefault();
            return irA(estado.paso + 1);
        }
        for (let i = 0; i <= ULTIMO; i++) {
            const err = validarPaso(i);
            if (err) { e.preventDefault(); irA(i); return mostrarError(err); }
        }
    });

    /* ----------------------------------------------------------------- borrador */
    // Autoguardado: el asistente no crea nada en el servidor hasta el final, así que el borrador
    // vive en este navegador (localStorage) y se recupera si se cierra o se recarga la página.
    const CLAVE_BORRADOR = "dfd-borrador-personaje";
    const CAMPOS_BORRADOR = ["nombre", "nivel", "alineamiento", "avatar", "raza_id", "clase_id", "trasfondo_id", "historia", ...CLAVES];
    const avisoBorrador = $("[data-borrador]", raiz);
    const textoBorrador = $("[data-borrador-texto]", avisoBorrador);
    const campo = (n) => form.elements[n];

    function leerBorrador() {
        try {
            const b = JSON.parse(localStorage.getItem(CLAVE_BORRADOR) || "null");
            return b && typeof b === "object" && b.valores ? b : null;
        } catch { return null; }
    }
    function borrarBorrador() {
        try { localStorage.removeItem(CLAVE_BORRADOR); } catch { /* sin almacenamiento */ }
    }
    function mostrarBorrador(texto) {
        textoBorrador.textContent = texto;
        avisoBorrador.hidden = false;
    }

    let temporizadorBorrador = null;
    function guardarBorrador() {
        const valores = {};
        for (const n of CAMPOS_BORRADOR) if (campo(n)) valores[n] = campo(n).value;
        valores.subclase_id = $("[data-subclase]", raiz).value;
        // Un formulario sin tocar no es un borrador
        const vacio = !valores.nombre?.trim() && !valores.raza_id && !valores.clase_id && !valores.trasfondo_id && !valores.historia?.trim();
        if (vacio) return borrarBorrador();
        try {
            localStorage.setItem(CLAVE_BORRADOR, JSON.stringify({ valores, paso: estado.paso, hora: new Date().toISOString() }));
            mostrarBorrador("Borrador guardado en este dispositivo a las " + new Date().toLocaleTimeString("es-ES", { hour: "2-digit", minute: "2-digit" }));
        } catch { /* sin almacenamiento: el asistente funciona igual */ }
    }
    function programarBorrador() {
        clearTimeout(temporizadorBorrador);
        temporizadorBorrador = setTimeout(guardarBorrador, 800);
    }
    form.addEventListener("input", programarBorrador);
    form.addEventListener("change", programarBorrador);
    $("[data-adelante]", raiz).addEventListener("click", programarBorrador);
    $("[data-atras]", raiz).addEventListener("click", programarBorrador);
    // Al enviar o cancelar ya no hace falta (si el servidor devuelve errores, devuelve también lo escrito)
    form.addEventListener("submit", () => { clearTimeout(temporizadorBorrador); borrarBorrador(); });
    $("[data-cancelar]", raiz)?.addEventListener("click", () => { clearTimeout(temporizadorBorrador); borrarBorrador(); });
    $("[data-borrador-descartar]", raiz).addEventListener("click", () => { borrarBorrador(); location.reload(); });

    // Si el servidor no devuelve valores (no venimos de un error de validación), se recupera el borrador
    let borradorRecuperado = null;
    if (!nombreIn.value && !campo("raza_id").value && !campo("clase_id").value) {
        const b = leerBorrador();
        if (b) {
            borradorRecuperado = b;
            for (const n of CAMPOS_BORRADOR) if (campo(n) && b.valores[n] != null) campo(n).value = b.valores[n];
        }
    }

    /* ------------------------------------------------------------------ inicio */
    const hayValoresPrevios = CLAVES.some((k) => parseInt($(`[data-stat="${k}"] [data-final-input]`, raiz).value, 10) !== 10);

    pintarOpciones("razas");
    pintarOpciones("clases");
    pintarOpciones("trasfondos");

    if (hayValoresPrevios) {
        // Se vuelve de un error de validación: se respetan los valores enviados
        estado.metodo = "tiradas";
        $('input[name="_metodo"][value="tiradas"]', raiz).checked = true;
        rellenarSelects();
        $("[data-tirar]", raiz).hidden = false;
        CLAVES.forEach((k) => (estado.base[k] = parseInt($(`[data-stat="${k}"] [data-final-input]`, raiz).value, 10) || 10));
        estado.tocado = true;
        // Los valores enviados ya incluían la mejora del trasfondo: no se vuelve a sumar
        estado.sinBonos = true;
        $("[data-bonos-caja]", raiz).hidden = true;
        pintarStats();
    } else {
        ponerMetodo("estandar");
    }

    raiz.classList.add("pc--js");
    irA(0);
    selAlin.dispatchEvent(new Event("change"));

    if (borradorRecuperado) {
        const sub = $("[data-subclase]", raiz);
        if (borradorRecuperado.valores.subclase_id && [...sub.options].some((o) => o.value === borradorRecuperado.valores.subclase_id)) {
            sub.value = borradorRecuperado.valores.subclase_id;
            sub.dispatchEvent(new Event("change"));
        }
        irA(Math.min(Number(borradorRecuperado.paso) || 0, ULTIMO));
        mostrarBorrador("Hemos recuperado tu borrador");
    }
}
