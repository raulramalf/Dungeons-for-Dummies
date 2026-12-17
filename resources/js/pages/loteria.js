/* Tragaperras de dados: el servidor decide el resultado y aquí solo se anima. */
const VUELTAS = [18, 24, 30]; // dados que pasan por cada rodillo antes de pararse
const DURACION = [1500, 2000, 2500]; // ms; se paran de izquierda a derecha

function dado(nombre) {
    const plantilla = document.querySelector(`template[data-dado="${nombre}"]`);
    return plantilla.content.firstElementChild.cloneNode(true);
}

function dadoAlAzar(nombres) {
    return nombres[Math.floor(Math.random() * nombres.length)];
}

function chispas(maquina, n = 26) {
    const caja = maquina.getBoundingClientRect();
    for (let i = 0; i < n; i++) {
        const c = document.createElement("span");
        c.className = "lot-chispa";
        const ang = Math.random() * Math.PI * 2;
        const dist = 80 + Math.random() * 160;
        c.style.left = `${caja.width / 2}px`;
        c.style.top = `${caja.height * 0.42}px`;
        c.style.setProperty("--dx", `${Math.cos(ang) * dist}px`);
        c.style.setProperty("--dy", `${Math.sin(ang) * dist}px`);
        maquina.append(c);
        setTimeout(() => c.remove(), 1100);
    }
}

/** Gira un rodillo y lo deja con `final` en el centro (y dos dados al azar arriba y abajo). */
function girarRodillo(rodillo, final, vueltas, duracion, nombres, sinMovimiento) {
    const tira = rodillo.querySelector("[data-tira]");
    const etiqueta = rodillo.querySelector("[data-etiqueta]");
    const visibles = [...tira.children].slice(-3);
    const ultimos = [dado(dadoAlAzar(nombres)), dado(final), dado(dadoAlAzar(nombres))];
    const terminar = () => {
        tira.replaceChildren(...ultimos.map((d) => d.cloneNode(true)));
        if (etiqueta) etiqueta.textContent = final;
    };
    if (sinMovimiento) {
        terminar();
        return Promise.resolve();
    }
    tira.replaceChildren(...visibles);
    for (let i = 0; i < vueltas; i++) tira.append(dado(dadoAlAzar(nombres)));
    tira.append(...ultimos);
    const s = rodillo.clientHeight / 3;
    const destino = -(tira.children.length - 3) * s;

    rodillo.classList.add("girando");
    const anim = tira.animate(
        [
            { transform: "translateY(0)" },
            { transform: `translateY(${destino - s * 0.22}px)`, offset: 0.9 },
            { transform: `translateY(${destino}px)` },
        ],
        { duration: duracion, easing: "cubic-bezier(.15,.65,.25,1)", fill: "forwards" },
    );
    return anim.finished.then(() => {
        rodillo.classList.remove("girando");
        anim.cancel();
        terminar();
    });
}

/** Enseña el marco que ha tocado y lo marca en la colección. */
function mostrarPremio(marco, nombreRareza, reducir) {
    const premio = document.querySelector("[data-premio]");
    if (!premio) return;
    const $ = (sel) => premio.querySelector(sel);
    premio.className = `tarjeta lot-premio rareza--${marco.rareza}`;
    $("[data-premio-muestra]").classList.toggle("es-personaje", marco.tipo === "personaje");
    $("[data-premio-img]").src = marco.url;
    $("[data-premio-rareza]").textContent = nombreRareza;
    $("[data-premio-nombre]").textContent = marco.nombre;
    const estado = $("[data-premio-estado]");
    estado.textContent = marco.nuevo ? "¡Nuevo en tu colección!" : "Repetido: ya lo tenías.";
    estado.classList.toggle("nuevo", marco.nuevo);
    $("[data-premio-tipo]").textContent = marco.tipo === "perfil" ? "Marco redondo para tu foto de perfil." : "Marco rectangular para un personaje.";
    const usar = $("[data-premio-usar]");
    usar.href = marco.tipo === "perfil" ? usar.dataset.perfil : usar.dataset.personajes;
    usar.textContent = marco.tipo === "perfil" ? "Ponerlo en mi perfil" : "Elegir personaje";
    premio.hidden = false;
    void premio.offsetWidth;
    premio.classList.add("aparece");
    if (!reducir) premio.scrollIntoView({ behavior: "smooth", block: "nearest" });

    const celda = document.querySelector(`[data-col-marco="${CSS.escape(marco.id)}"]`);
    if (!celda) return;
    if (!celda.classList.contains("tengo")) {
        celda.classList.add("tengo");
        celda.replaceChildren(
            Object.assign(document.createElement("img"), { src: celda.dataset.src, alt: "", decoding: "async" }),
            Object.assign(document.createElement("span"), { className: "lot-col-nombre", textContent: celda.dataset.nombre }),
        );
        const cuenta = document.querySelector(`[data-col-cuenta="${marco.rareza}"]`);
        const total = document.querySelector("[data-col-total]");
        if (cuenta) cuenta.textContent = String(Number(cuenta.textContent) + 1);
        if (total) total.textContent = String(Number(total.textContent) + 1);
    } else {
        let veces = celda.querySelector(".lot-col-veces");
        if (!veces) {
            veces = Object.assign(document.createElement("span"), { className: "lot-col-veces", textContent: "×1" });
            celda.append(veces);
        }
        veces.textContent = `×${Number(veces.textContent.slice(1)) + 1}`;
    }
    celda.classList.remove("recien");
    void celda.offsetWidth;
    celda.classList.add("recien");
}

function iniciar(maquina) {
    const boton = maquina.querySelector("[data-tirar]");
    const brazo = maquina.querySelector("[data-tirar-palanca]");
    const ventana = maquina.querySelector("[data-ventana]");
    const lienzo = maquina.querySelector("[data-dados3d]");
    const rodillos = [...maquina.querySelectorAll("[data-rodillo]")];
    const resultado = maquina.querySelector("[data-resultado]");
    const restantes = maquina.querySelector("[data-restantes]");
    const historial = document.querySelector("[data-historial]");
    const nombres = [...document.querySelectorAll("template[data-dado]")].map((t) => t.dataset.dado);
    const reducir = window.matchMedia("(prefers-reduced-motion: reduce)");
    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    let ocupado = false;
    let dados3d = null;

    // Dados 3D del centro: three.js solo se descarga en esta página
    import("../loteria-dados3d.js")
        .then(({ crearDados3d }) => {
            dados3d = crearDados3d(lienzo, rodillos);
            if (!dados3d) return;
            ventana.classList.add("con-3d");
            rodillos.forEach((r, i) => dados3d.mostrar(i, r.querySelector("[data-etiqueta]").textContent.trim(), false));
        })
        .catch(() => {
            /* sin 3D: se quedan los dados planos */
        });

    const tirar = async () => {
        if (ocupado || boton.disabled) return;
        ocupado = true;
        boton.disabled = true;
        boton.classList.add("pulsada");
        brazo?.classList.add("tirada");
        setTimeout(() => {
            boton.classList.remove("pulsada");
            brazo?.classList.remove("tirada");
        }, 420);
        maquina.classList.add("girando");
        maquina.classList.remove("premio", ...[...maquina.classList].filter((c) => c.startsWith("rareza--")));
        rodillos.forEach((r) => r.classList.remove("ganador"));
        resultado.textContent = "Girando…";

        let datos;
        try {
            const r = await fetch(maquina.dataset.url, {
                method: "POST",
                headers: { "X-CSRF-TOKEN": token, Accept: "application/json" },
            });
            datos = await r.json();
            if (!r.ok) throw new Error(datos.mensaje || "No se pudo tirar.");
        } catch (e) {
            resultado.textContent = e.message || "No se pudo tirar. Inténtalo de nuevo.";
            maquina.classList.remove("girando");
            ocupado = false;
            boton.disabled = datos?.restantes === 0;
            return;
        }

        dados3d?.calmar?.();
        rodillos.forEach((_, i) => dados3d?.ocultar(i));
        await Promise.all(
            rodillos.map((r, i) =>
                girarRodillo(r, datos.dados[i], VUELTAS[i], DURACION[i], nombres, reducir.matches).then(() =>
                    dados3d?.mostrar(i, datos.dados[i]),
                ),
            ),
        );
        maquina.classList.remove("girando");

        // Premio: color de la rareza, rodillos ganadores y chispas
        maquina.classList.add(`rareza--${datos.rareza}`, "premio");
        const repetido = datos.dados.find((d, i) => datos.dados.indexOf(d) !== i);
        rodillos.forEach((r, i) => {
            if (repetido && datos.dados[i] === repetido) r.classList.add("ganador");
        });
        if (datos.rareza !== "comun") {
            const ganadores = datos.dados.map((d, i) => (d === repetido ? i : -1)).filter((i) => i >= 0);
            const color = getComputedStyle(maquina).getPropertyValue("--rareza").trim() || "gold";
            setTimeout(() => dados3d?.celebrar(ganadores, color), reducir.matches ? 0 : 950);
        }
        if (!reducir.matches && datos.rareza !== "comun") chispas(maquina, datos.rareza === "ultrararo" ? 48 : 26);
        resultado.innerHTML = "";
        resultado.append("¡Marco ", Object.assign(document.createElement("strong"), { textContent: datos.nombre }), "!");
        if (datos.marco) mostrarPremio(datos.marco, datos.nombre, reducir.matches);

        if (datos.restantes === null) restantes.textContent = "Tiradas ilimitadas (modo pruebas)";
        else {
            restantes.replaceChildren("Te quedan ", Object.assign(document.createElement("strong"), { textContent: String(datos.restantes) }), " tiradas hoy");
        }

        if (historial) {
            historial.querySelector("[data-vacio]")?.remove();
            const li = document.createElement("li");
            li.className = `rareza--${datos.rareza}`;
            li.append(Object.assign(document.createElement("span"), { className: "lot-chip", textContent: datos.nombre }), ` ${datos.marco?.nombre ?? datos.dados.join(" · ")}`);
            historial.prepend(li);
            while (historial.children.length > 8) historial.lastElementChild.remove();
        }

        ocupado = false;
        boton.disabled = datos.restantes === 0;
    };
    boton.addEventListener("click", tirar);
    brazo?.addEventListener("click", tirar);
}

document.querySelectorAll("[data-loteria]").forEach(iniciar);
