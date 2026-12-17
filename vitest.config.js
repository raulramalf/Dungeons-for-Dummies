// Tests de JavaScript del navegador (jsdom). npm run test:js
import { defineConfig } from "vitest/config";

export default defineConfig({
    test: {
        environment: "jsdom",
        include: ["tests/js/**/*.test.js"],
    },
});
