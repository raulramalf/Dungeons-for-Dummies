// k6 — carga ligera de navegación. SOLO local o preview:
//   k6 run -e BASE_URL=http://127.0.0.1:8000 tests/carga/navegacion.js
// Nunca contra producción (reglas de la auditoría).
import http from "k6/http";
import { check, sleep } from "k6";

export const options = {
    vus: 10,
    duration: "1m",
    thresholds: { http_req_failed: ["rate<0.01"], http_req_duration: ["p(95)<1500"] },
};

const BASE = __ENV.BASE_URL;
if (!BASE || BASE.includes("dungeons-for-dummies.vercel.app")) throw new Error("BASE_URL debe ser local o una preview");

export default function () {
    for (const ruta of ["/", "/login", "/aviso-legal", "/privacidad"]) {
        const r = http.get(`${BASE}${ruta}`);
        check(r, { "2xx/3xx": (x) => x.status < 400 });
    }
    sleep(1);
}
