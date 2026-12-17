import { defineConfig } from "@playwright/test";

// Pruebas de extremo a extremo. Solo contra local o una preview, nunca contra producción.
export default defineConfig({
    testDir: "tests/e2e",
    timeout: 60_000,
    use: { baseURL: process.env.E2E_BASE_URL ?? "http://127.0.0.1:8000" },
});
