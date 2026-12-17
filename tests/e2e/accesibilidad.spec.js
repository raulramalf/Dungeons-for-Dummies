import { test, expect } from "@playwright/test";
import AxeBuilder from "@axe-core/playwright";

// Escaneo WCAG 2.2 AA (axe) de las pantallas principales en cada tema.
const TEMAS = ["burdeos", "taberna", "chimenea", "tesoro", "cobre"];
const RUTAS = ["/inicio", "/personajes", "/campanas", "/bestiario", "/calendario", "/tablon", "/perfil"];
const EMAIL = process.env.E2E_EMAIL ?? "admin@dnd.com";
const CLAVE = process.env.E2E_PASSWORD ?? "password";

test.beforeEach(async ({ page }) => {
    await page.goto("/login");
    await page.fill("input[name=email]", EMAIL);
    await page.fill("input[name=password]", CLAVE);
    await page.click("button[type=submit]");
    await page.waitForURL((u) => !u.pathname.startsWith("/login"));
});

for (const tema of TEMAS) {
    test(`sin infracciones WCAG AA — tema ${tema}`, async ({ page }) => {
        // Cobre: acento #b4623f con texto blanco da 4,41:1 (< 4,5). Pendiente de decidir
        // el ajuste de paleta; cuando se corrija, este test avisará y habrá que quitar la marca.
        test.fail(tema === "cobre", "Contraste del acento de cobre pendiente (ver informe)");
        // El tema se elige como lo haría el usuario: con el formulario del perfil
        await page.goto("/perfil");
        await page.evaluate((t) => {
            const f = document.querySelector("form[data-temas]");
            f.querySelector(`input[name=tema][value="${t}"]`).checked = true;
            f.submit();
        }, tema);
        await page.waitForLoadState("networkidle");
        const fallos = [];
        for (const ruta of RUTAS) {
            await page.goto(ruta);
            const r = await new AxeBuilder({ page }).withTags(["wcag2a", "wcag2aa", "wcag21aa", "wcag22aa"]).analyze();
            for (const v of r.violations) fallos.push(`${ruta}: ${v.id} (${v.nodes.length})`);
        }
        expect(fallos).toEqual([]);
    });
}
