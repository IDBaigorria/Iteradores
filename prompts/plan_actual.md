# Plan actual — Ubicación del proyecto

Este archivo ubica al agente en el **punto exacto** del proyecto.
El detalle vive en los otros prompts. No duplica.

**Reglas:**

- Se actualiza al cerrar cada tanda.
- Es lo primero que hay que leer para retomar el trabajo.
- El detalle vive en:
  - `prompt_piloto.md`: estructura de nodos, módulos, roles, frontend.
  - `prompt_framework_iteradores.md`: framework Iteradores (PHP + JS).
  - `prompt_seguridad.md`: topología, contextos, compartidos.
  - `prompt_sistema_scripts_v2.md`: cómo se entregan los cambios.
  - `iteradoresJS/prompts/prompt_plugin_piloto.md`: plugin de pruebas.
- Las lecciones se archivan en cada prompt según su tema.

---

## 1. ESTADO ACTUAL

**Versiones:**

- **Piloto:** `1.5piloto.84p`
- **Framework PHP:** `1.5i.7x` (SQL64, singleton, `GET_LOCK`, log a archivo).
- **Framework JS:** `V1.5i.8c` (deuda: espejar `_hmi` y C.7-C.10).
- **Plugin de pruebas:** `v1.5plugin.9p`.

**Qué está hecho:**

- Modelo topológico completo (Fases A, B1, B2.1-B2.4, B3.1, B3.3a-e).
- Carga parcial activa con contextos (`us_<nombre>`, `usuarios`, `aplicacion`).
- Compartidos por terminal con árboles paralelos y buzones.
- Seguridad de sesiones (Fases 1, 2, 3): sesión PHP, impresión cerrada, POST
  server-side, chequeo de token TTL 30s, chequeo pre-escritura.
- Visualizador de grafo (Tabla + Visual) con auditoría topológica.
- Bug §4.7 (guardado total en cada GET) cerrado y validado en producción.
- Renumeración de asientos (v84h).
- Prompt del piloto recortado: §8, §11, §12 y §13 simplificados; historial movido a `prompts/prompt_historial_piloto.md` (v84t/84u).
- §7 del prompt del piloto reformateado (blockquote continuo) y 6 referencias colgadas corregidas (v84v).
- `prompt_sistema_scripts_v2.md` §3 actualizado: los dos historiales y `prompt_seguridad.md` agregados a "cuándo se actualiza cada prompt" (v84v).
- `prompt_seguridad.md` recortado: bugs resueltos y lecciones movidos a `prompts/prompt_historial_seguridad.md`; §8.11-8.13 comprimidos en "Seguridad server-side"; header actualizado a v84v (v84w).
- `migraciones.md` documenta A.1 (`migrar_a_identidad`) en nueva §6.2 "Migración a identidad"; §6 renombrada a "Migraciones especiales y reparaciones"; §7 con excepción de `nombre_solicitante`; entrada v84j en §8 (v84x).
- Estructura de nodos extraída de `aplicacion_POST.php` a `prompts/prompt_estructura_nodos.md`. Docblock del archivo reducido de ~1500 a ~40 líneas. Sistema de "Volver" movido a `prompt_piloto.md §6.6`; notas A.1-A.3a referenciadas a `plan_actual.md §8.5`; apéndice con grafo identidad + `indices` (v84y).
- `prompt_estructura_nodos.md` reorganizado con headers `## 1..5`: Grafos/Persistencia/Raíces, Modelo topológico (movido arriba), Nodos por tipo, Autenticación, Apéndice. 8 fixes de formato (líneas en blanco, referencias colgadas, tabla rota del Nodo Venta Persistente) (v84z).
- Plugin v1.5plugin.9q: reorganizados `prompt_plugin_piloto.md` + `prompt_historial_plugin.md` (nuevo) + `prompts/catalogo_pruebas.md` (nuevo). Historial de §9 a archivo aparte, catálogo de pruebas (§7) a archivo aparte, §11 duplicada consolidada, numeración §1-12.
- Plugin v1.5plugin.9s: agregada migración A.1 (`migrar_a_identidad`) a `PASOS_MIGRACION` con `requiere_solicitante: true`. Loop adaptado.
- Plugin v1.5plugin.9t-9u: fix de numeración. `migrar_a_identidad` sale de `PASOS_MIGRACION` y corre después del drenado con re-login admin. UI con 13 pasos (12=drenado, 13=migrar). `estructura_plugin.md` y `prompt_plugin_piloto.md` sincronizados.
- Prompt del framework dividido: historial movido a `prompts/prompt_historial_iteradores.md` (v84q/84r).
- §11.4 del prompt del framework recortada: DDL y evolución de esquema movidos al historial (v84s).

**Fase A (refactor de usuarios + grafo identidad) — en curso:**

| Tanda | Qué hace | Estado |
|---|---|---|
| A.1 | Grafo `identidad` + comando `app:migrar_a_identidad`. | ✅ v84j |
| A.1c | `aplicacion` en contextos de carga parcial. | ✅ v84k |
| A.2 | HMAC + login O(1) con fallback O(N). | ✅ v84l |
| A.2b | Optimización de cargas en login (2-3 vs 5-7). | ✅ v84n |
| A.3a | Columna App en el panel admin (cosmético). | ✅ v84p |
| A.4 | Mover `Usuarios/`, `Sesiones/`, `Autenticacion/`, `GrafoCredenciales.php` al framework. | **próximo** |
| A.5 | Remover `usuarios` de app y credenciales. Destructiva. | pendiente |
| A.3b | Ruteo por `app` + `app` en `$_SESSION` + A.1b (listados desde identidad). | postergada (espera 2da app) |

---

## 2. EL PROBLEMA QUE QUEDA

**La carga total encubierta del admin sigue viva.**

Cuando el admin abre cualquier pestaña, `_contextos_para_operacion`
devuelve `['us_Administrador', 'aplicacion']`. Desde `us_Administrador`
se alcanza el enlace `usuarios`, y desde ahí **todos** los `us_<nombre>`
con todo su subgrafo de negocio. Es la carga total disfrazada de parcial.

**A.3a fue cosmético**: sacó columnas de saldos de la UI y puso App, pero
el backend sigue arrastrando el grafo entero.

**A.5 es el fix real.** Saca el nodo raíz `usuarios` de app y credenciales.
Después de A.5, el admin carga:

- `identidad=['usuarios']` cuando lista (perfiles livianos).
- `app=['us_<dueño_objetivo>']` cuando opera sobre un dueño específico.
- Nada cuando solo navega el panel sin dueño seleccionado.

**A.4 es preparatorio de A.5**: mueve el sistema de usuarios al framework
para que el manejo de los 3 grafos viva en un solo lugar.

---

## 3. PRÓXIMOS PASOS

**Orden tentativo:**

1. **A.4 — Mover el sistema de usuarios al framework.**
   - Refactor puro, sin valor funcional inmediato.
   - Prepara A.5 (A.5 necesita tocar `Usuario.php`, `Sesion.php`,
     `Autenticacion.php`, `GrafoCredenciales.php` juntos).
   - Sin cambios de comportamiento. Los llamadores existentes siguen.

2. **A.5 — Remover `usuarios` de app y credenciales.**
   - Destructiva. Backup previo obligatorio.
   - Requiere adaptar `_contextos_para_operacion` y los flujos que
     crean/eliminan usuarios (necesitan navegar por otro lado).
   - Después de A.5, el admin carga solo lo que necesita.

3. **A.3b — Ruteo por `app` (se activa cuando exista la tienda).**
   - `app` en `$_SESSION` al login.
   - `index.php` lee `app` y carga el grafo correspondiente.
   - A.1b (migrar listados a identidad) se absorbe acá.

---

## 4. MULTI-APP (preparado, espera la tienda)

**El juego de trivia se suspende.** El próximo tipo de app es **tienda**.
La infraestructura multi-app ya está lista:

- `app` en `us_<nombre>` del grafo identidad: `"viajes" | "juego" | "tienda" | "global"`.
- Default: `"viajes"` para todos; `"global"` para `us_Administrador`.
- Map `app → NOMBRE_APP_*` en `ConfiguracionApli.php` (se extiende
  cuando exista la tienda).
- HMAC y login O(1) funcionan igual en cualquier app.

**Qué falta para activar multi-app (cuando llegue la tienda):**

- A.3b (ruteo por `app`).
- Crear `AdministradorDeTienda` como segundo grafo de app.
- Ajustar el frontend para mostrar pestañas según `app`.

**No se hace ahora.** Pero A.4 y A.5 no deben cerrar la puerta a A.3b.
El grafo identidad, el campo `app` y el diseño de contextos por grafo
ya soportan multi-app. Solo falta el ruteo.

---

## 5. PENDIENTES PARALELOS (no Fase A)

**Piloto — calidad (media):**

- Auditar estados colgados: reservas sin pasajero, DJ a medias,
  edición de viaje a mitad.
- Auditar estructuras nuevas con la regla de detección de
  `prompt_seguridad.md` §5.9. Preventivo.

**Plugin de pruebas (baja):**

- Persistencia de la pestaña activa: `localStorage` → IndexedDB.
- Pruebas 37/38 con `try/finally`.
- Centralizar prefijos de prueba.
- Secciones vacías: Rendiciones, Liquidaciones.

**Framework Iteradores (baja, tanda propia):**

- Dejar el Nodo limpio (mover `contexto_mascara` fuera).
- JSON64 / XML64 con `guardar_parcial`.
- `guardar_parcial` real por delta.
- 256 contextos / producto de primos (si hace falta).
- Iteradores con ID especial + ocupante.
- Espejar `_hmi` y C.7-C.10 a JS.

**Visualizador de grafo (baja):**

- Fase 5: persistencia de posiciones/zoom/layout.
- Colores para tipos inferidos por enlace.
- Patrón de grilla adaptativo al zoom (opcional).

---

## 6. NOTAS CRÍTICAS

- La app no toca bitmasks a mano. La seguridad emerge de la topología.
- Los IDs numéricos del framework son efímeros. Solo los IDs especiales
  (`us_<nombre>`, `aplicacion`, `indices`, etc.) son estables entre cargas.
- Antes de destruir un nodo, desenlazar. `Nodo::eliminar` falla con
  referencias entrantes.
- Nodos se comparan por `->id()`. Nunca con `===`.
- Datos como strings. Castear al leer.
- En PHP 8.4, `mysqli_report(MYSQLI_REPORT_STRICT)` es default. Usar
  `mysqli_report(OFF)` o `try/catch`.
- Hostings compartidos: privilegios limitados. Testear en el hosting real.

---

## 7. REFERENCIAS

- `prompt_piloto.md` — estructura de nodos, módulos, roles.
- `prompt_framework_iteradores.md` — framework PHP + JS.
- `prompt_seguridad.md` — topología, contextos, compartidos.
- `prompt_sistema_scripts_v2.md` — sistema de cambios.
- `iteradoresJS/prompts/prompt_plugin_piloto.md` — plugin.

---

**FIN DEL PLAN ACTUAL**