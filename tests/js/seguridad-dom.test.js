// Los textos de usuario llegan al DOM como texto, nunca como HTML (README: textContent / data-confirm).
import { beforeEach, describe, expect, it } from "vitest";

const MALICIOSO = '<img src=x onerror="window.__xss=1">';

beforeEach(() => {
    // El diálogo de confirmar se crea una vez y se reutiliza: no se vacía el body entre tests
    document.querySelectorAll(".toast").forEach((t) => t.remove());
    if (!document.getElementById("toasts")) document.body.insertAdjacentHTML("beforeend", '<div id="toasts"></div>');
    window.__xss = undefined;
    // jsdom no implementa <dialog>.showModal
    HTMLDialogElement.prototype.showModal ??= function () { this.open = true; };
    HTMLDialogElement.prototype.close ??= function (v) { this.returnValue = v ?? this.returnValue; this.open = false; this.dispatchEvent(new Event("close")); };
});

describe("toast", () => {
    it("inserta el mensaje como texto y anuncia según el tipo", async () => {
        const { toast } = await import("../../resources/js/ui.js");
        toast(MALICIOSO, "error");
        const el = document.querySelector(".toast");
        expect(el.querySelector(".toast-texto").textContent).toBe(MALICIOSO);
        expect(el.querySelector("img")).toBeNull();
        expect(el.getAttribute("role")).toBe("alert");
        toast("Guardado");
        expect(document.querySelectorAll(".toast")[1].getAttribute("role")).toBe("status");
    });
});

describe("confirmar", () => {
    it("muestra el mensaje como texto y resuelve según el botón", async () => {
        const { confirmar } = await import("../../resources/js/confirm.js");
        const promesa = confirmar(MALICIOSO, { aceptar: "Borrar" });
        const dialogo = document.querySelector("dialog.confirm");
        expect(dialogo.querySelector("#confirm-msg").textContent).toBe(MALICIOSO);
        expect(dialogo.querySelector("img")).toBeNull();
        expect(dialogo.querySelector("[data-ok]").textContent).toBe("Borrar");
        dialogo.close("ok");
        await expect(promesa).resolves.toBe(true);
    });

    it("cancelar devuelve false", async () => {
        const { confirmar } = await import("../../resources/js/confirm.js");
        const promesa = confirmar("¿Seguro?");
        document.querySelector("dialog.confirm").close("cancel");
        await expect(promesa).resolves.toBe(false);
    });
});

describe("aviso de cookies", () => {
    for (const respuesta of ["aceptado", "rechazado"]) {
        it(`se muestra hasta pulsar ${respuesta} y no vuelve a salir`, async () => {
            localStorage.clear();
            document.querySelector("[data-aviso-cookies]")?.remove();
            document.body.insertAdjacentHTML(
                "beforeend",
                '<section data-aviso-cookies hidden><button data-aviso-cookies-respuesta="rechazado">Rechazar</button><button data-aviso-cookies-respuesta="aceptado">Aceptar</button></section>',
            );
            await import("../../resources/js/aviso-cookies.js");
            document.dispatchEvent(new Event("DOMContentLoaded"));
            const aviso = document.querySelector("[data-aviso-cookies]");
            expect(aviso.hidden).toBe(false);
            aviso.querySelector(`[data-aviso-cookies-respuesta="${respuesta}"]`).click();
            expect(aviso.hidden).toBe(true);
            expect(localStorage.getItem("aviso-cookies")).toBe(respuesta);
        });
    }

    it("respeta la aceptación guardada con la clave antigua", async () => {
        localStorage.clear();
        localStorage.setItem("aviso-cookies-aceptado", "2026-12-17");
        document.querySelector("[data-aviso-cookies]")?.remove();
        document.body.insertAdjacentHTML("beforeend", "<section data-aviso-cookies hidden></section>");
        await import("../../resources/js/aviso-cookies.js");
        document.dispatchEvent(new Event("DOMContentLoaded"));
        expect(document.querySelector("[data-aviso-cookies]").hidden).toBe(true);
    });
});
