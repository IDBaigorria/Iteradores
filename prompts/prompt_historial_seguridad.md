# Historial de seguridad del piloto

> Este archivo contiene el historial de bugs resueltos y lecciones
> de método del modelo de seguridad por topología. Se extrajo de
> `prompts/prompt_seguridad.md` en la tanda v1.5piloto.84w.
>
> **Regla:** cuando una tanda cierre un bug de seguridad o documente
> una lección de método, la entrada se agrega **acá**, no en
> `prompt_seguridad.md`. El prompt principal solo lleva referencias
> cortas a este archivo.
>
> Las reglas vigentes, anti-patrones, patrones y checklist siguen
> viviendo en `prompt_seguridad.md`.
>
> Última actualización: v1.5piloto.84w.

---

## 1. Bug del viaje viejo (resuelto v78v)

### 8.1 Bug del viaje viejo — RESUELTO en v78v

**Estado:** resuelto. Framework 1.5i.8a.

**Síntoma original:** después de una operación de guardado
del terminal, el viaje viejo del dueño perdía el bit del dueño
en su `contexto_mascara`. La próxima carga parcial del dueño no
lo veía.

**Causa raíz:** los IDs numéricos del framework son efímeros.
El guardado parcial intentaba mapear "ID del framework" ↔ "fila
de la DB" entre requests, y esa correspondencia se rompía.

**Solución:** cambio de esquema en SQL64 (v1.5i.8a). La DB usa
`id_fila` (AUTO_INCREMENT, PK) como identidad estable de cada
nodo, e `id_especial` para el ID especial del framework (NULL
para numéricos). `adyacente_contexto` referencia sus extremos
por `idnodo_fila` / `idadyacente_fila`. Mapa estático
`$_mapa_id_a_fila` relaciona ambos mundos dentro de una request.

**Fixes intentados que no alcanzaron:** v78r (regla de borrado
de aristas), v78s (unir máscaras). El bug era de esquema, no de
máscaras. La lección: dos fixes que no alcanzan son la señal de
parar y hacer un test de diagnóstico en serio.


## 2. Nodos compartidos entre contextos (resuelto v79a)

### 8.2 Nodos compartidos entre contextos — RESUELTO

**Estado:** resuelto para ventas (v78w-v78z) y cancelaciones
(v79a con buzón). Rendiciones y liquidaciones solo las crea el
dueño, no aplica. Ver §9.

**Síntoma:** el terminal cancela una venta y, al volver el
dueño, desaparecen todas las ventas.

**Causa raíz:** nodo multi-contexto destruido por el guardado
parcial de un solo contexto. La arista del otro contexto
quedaba huérfana. Además, al marcar sin conservar `hd`, el
traversal del árbol del dueño se cortaba.

**Solución:** soft delete coordinado con autoenlace `cancelada`
y conservación de `hmi`/`hd`/`p` del árbol del dueño. Ver §5.6.


## 6. Helpers que iteran sobre todos los dueños (cerrado v81l)

### 8.6 Helpers que iteran sobre todos los dueños (B3.3c)

**Reducido a 3 funciones.** Nota sobre el conteo: el texto
original decía "7" (era un typo: las funciones realmente
listadas eran 6). De esas 6, se adaptaron 3 en v81h
(liquidación y rendición). Las 3 restantes siguen
pendientes.

Las funciones de liquidación y rendición se adaptaron al
patrón `?string $nombre_dueno`:

- `Venta.php`: `_buscar_venta_por_id` (fallback),
  `obtener_cancelacion_por_id`.
- `Pasajero.php`: `obtener_pasajero_por_dni` (rama del
  historial de ventas).

**Ya adaptadas en v81h:**
- `Liquidacion.php`: `obtener_liquidacion_por_id(?string
  $nombre_dueno = null)`. Si viene, navega directo desde
  `us_<dueño>`. Si no, fallback a recorrer todos los dueños
  desde la raíz (carga total, compatibilidad con
  `Impresion.php`).
- `Rendicion.php`: `obtener_rendicion_por_id(...)` y
  `aceptar_ajuste_rendicion(...)` con el mismo patrón.

**Consecuencia:** con carga parcial, las 3 restantes
devuelven null o vacío si el solicitante no tiene `usuarios`
en memoria (dueño y soporte). Se resuelven cuando aparezca
dolor real o cuando implementemos iteradores con ID especial.

**Cierre de B3.3c (v1.5piloto.81j-81l).** Las 3 funciones
pendientes quedaron resueltas:

- `obtener_cancelacion_por_id`: acepta `?string $nombre_dueno`
  y `?string $nombre_terminal` (v81j).
- `obtener_pasajero_por_dni`: la rama sin contexto navega
  `us_<dueño>` directo (v81j). Fix de privacidad: antes
  iteraba sobre todos los dueños y mezclaba ventas de
  distintos dueños cuando dos pasajeros compartían DNI.
- `_buscar_venta_por_id`: fallback defensivo, no aplica en la
  práctica (todos los llamadores del Enrutador pasan dueño o
  terminal). Pendiente anotado: `usuarios` como contenedor de
  nombres, para eliminar el fallback.

Con eso, la Fase B del modelo topológico quedó completa.

**Bug del frontend de ventas.js (v81k).** `ventas.js` no
mandaba `nombre_dueno` en 4 fetch (`ventas/obtener`,
`ventas/pagar_cupon`, `ventas/info_cancelacion`,
`ventas/cancelar`). Mismo patrón que el bug v81i de
rendiciones/liquidaciones. Nuevo helper
`_nombre_dueno_para_peticiones_vendidos()` en el frontend.

**Rediseño `soportes` plural (v81l).** El enlace
`dueno → soporte → publico` singular se reemplazó por un
contenedor `dueno → soportes → publico_<soporte1>, ...`.
Causa raíz del fallback al nodo real: en `agregar_usuario`,
`_asignar_duenos_a_soporte` corría antes de
`_asegurar_niveles_usuario`, y el `publico` no existía
todavía. Ver §5.11 lección 4.

**Bug de frontend asociado (v81i).** El backend ya navegaba
correctamente con `nombre_dueno`, pero el frontend del piloto
no lo mandaba en `rendiciones/obtener`,
`rendiciones/aceptar_ajuste` ni `liquidaciones/obtener`. Solo
fallaba con soporte (dueño y admin lo resolvían por otros
caminos). Fix en `rendiciones.js` y `liquidaciones.js`. Ver
§6.12.


## 7. Módulos menores sin contexto (cerrado v81h)

### 8.7 Módulos menores sin contexto — CERRADO en v81h

Los cuatro módulos ya están adaptados al patrón `us_<dueño>`:

- `Empresa.php`: adaptado en v76u-v77r.
- `Vehiculo.php`: adaptado en v77v-v77x.
- `Liquidacion.php`: adaptado en v81h.
- `Rendicion.php`: adaptado en v81h.

Solo quedan los 4 helpers de §8.6, que son funciones que
buscan por id y no módulos completos.


## 10. Persistencia silenciosa en hostings compartidos (resuelto v82d)

### 8.10 Persistencia silenciosa en hostings compartidos (bug §4.6)

**Síntoma.** En hostings compartidos (InfinityFree), una
cancelación desde un terminal respondía `exito: true` pero no
se persistía. El asiento seguía vendido, la venta aparecía
en el listado, la cancelación no se veía desde el dueño ni
desde el terminal. En local, el mismo flujo funcionaba.

**Causa raíz.** Múltiples capas:

1. **`CREATE TEMPORARY TABLE` no permitida.** InfinityFree no
   le da el privilegio `CREATE TEMPORARY TABLES` al usuario de
   la DB. `_guardar_con_filtro` la usaba para el DELETE de las
   filas cargadas y fallaba con "Access denied".

2. **`mysqli_report` strict activo (PHP 8.4).** Con
   `MYSQLI_REPORT_STRICT` (default en 8.4), cualquier fallo
   de mysqli lanza excepción en lugar de devolver `false`. El
   `@` silencia warnings pero no excepciones. El error de
   `CREATE TEMPORARY TABLE` subía como excepción y se
   propagaba hasta `_guardar_con_filtro`, que lo capturaba
   como un "fallo CREATE TEMPORARY TABLE" (que era el
   síntoma, no la causa).

3. **Rate limit de conexiones.** El flujo de `cancelar_venta`
   abría 4-5 conexiones (cargar_parcial + guardar_parcial +
   refrescos del frontend). InfinityFree limita las conexiones
   por minuto; la 5ª o 6ª fallaba con "Access denied".

4. **`cancelar_venta` no chequeaba `guardar_ambos`.** Cuando
   `guardar_parcial` fallaba, `cancelar_venta` igual respondía
   `exito: true`. La UI decía "venta cancelada" pero la DB no
   se actualizaba.

**Fixes (saga C.6-C.10):**

- C.6: `cancelar_venta` chequea `guardar_ambos`. Si falla,
  `exito: false`.
- C.7-C.8: singleton de conexión. Una sola conexión física
  por request.
- C.9-C.9b: `mysqli_report(OFF)` + `SELECT 1` en lugar de
  `ping()`.
- C.10: sin `CREATE TEMPORARY TABLE`. `IN (...)` directo.

**Lecciones:**

- **`@` no atrapa excepciones.** Solo warnings. En PHP 8.4,
  con `mysqli_report` strict, cualquier fallo de mysqli es
  excepción. Hay que usar `try/catch` o `mysqli_report(OFF)`.
- **Los errores silenciosos son peores que los ruidosos.**
  `cancelar_venta` decía "éxito" y el usuario pensaba que
  funcionaba. Un `try/catch` con `exito: false` es más
  honesto.
- **Verificar la causa raíz, no el síntoma.** El primer fix
  (C.6) apuntó al síntoma (guardar_ambos no chequeado). El
  error seguía pero cambiaba de línea. Recién con C.10 se
  resolvió de verdad.
- **Los hostings compartidos tienen privilegios limitados.**
  `CREATE TEMPORARY TABLES`, `SET SESSION wait_timeout`,
  `mysqli_report` no son garantía. Cada uno hay que testearlo
  en el hosting real.

Ver también: `prompt_framework_iteradores.md` §6.7 y §11.6.


## 11. Lecciones de método

### Helpers con contexto implícito

Cuando un helper necesita información que el llamador
no tiene por qué conocer, **derivarla del contexto en
vez de exigir que se la pasen**. Firma robusta: el
parámetro es opcional, y si no viene, el helper lo
obtiene por su cuenta.

**Caso real (§1.5.11).** Tres funciones de
`Pasajero.php` llaman a
`_nombres_arbol_para_contexto($ctx, '')`. Pasar `''`
como nombre del terminal hacía que el helper devolviera
null, y las funciones cayeran silenciosamente a los
nombres default. Pero el contenedor del compartido usa
nombres parametrizados. Resultado: el terminal nunca
veía los badges ni los botones relacionados.

**Patrón de la trampa.** El llamador no conoce el
nombre del terminal (solo tiene el nodo compartido).
El helper exigía el nombre. El llamador pasaba `''`
para "no aplica". El helper interpretaba `''` como
"no hay contexto" y devolvía null. Bug silencioso:
sin errores, sin warnings, comportamiento incorrecto.

**Fix.** El helper deriva el nombre del propio
contexto cuando no se lo pasan. El compartido tiene
`terminales → <nombre>`, de donde se puede leer.
Retrocompatible: si el nombre viene, se usa tal cual.

**Regla.** Antes de agregar un parámetro obligatorio a
un helper, preguntarse: "¿el llamador realmente lo
tiene?". Si no, el helper debe derivarlo del contexto
o aceptar `null`/`''` como "derivalo vos".

### Lecciones de método

**1. El bitmask correcto no garantiza que el flujo
funcione.** En v79b, los SQLs de diagnóstico mostraron
que las ventas nuevas tenían la máscara 120 (con el
bit del dueño) y que el buzón existía. Todo el
pipeline parecía sano. El bug era un filtro de
naming que fallaba silenciosamente antes de llegar
al bitmask. Moraleja: cuando el estado persistido
parece correcto pero el comportamiento no, **el bug
está en el código que lo consume, no en los datos**.

**2. Verificar por SQL el estado real antes de asumir.**
Cuando un fix no resuelve el síntoma, antes de
proponer otro fix, correr SQLs que muestren el
estado real. En v79b eso evitó seguir buscando en el
lugar equivocado (el guardado parcial) cuando el
problema estaba en la lectura (el filtro de drenado).

**3. Un bug en un helper sugiere el mismo bug en sus
hermanos.** Cuando se detecta un patrón problemático
(por ejemplo, un filtro mal escrito), auditar los
demás helpers que usan el mismo patrón. En v79b, el
fix del filtro en `Venta.php` reveló el mismo bug
en `reparar_arboles.php`.

**4. El orden de las llamadas importa cuando una crea
contenedores que la otra consume.** Caso v81l:
`_asignar_duenos_a_soporte` se llamaba antes de
`_asegurar_niveles_usuario`. El `publico` del soporte
todavía no existía, y el enlace `dueno → soporte` caía
al fallback (nodo real del soporte), causando la fuga
cruzada entre dueños. Fix: reordenar (niveles primero,
después asignar). Regla: antes de encadenar dos
operaciones sobre el mismo nodo, verificar cuál crea
los nodos que la otra consume, y ordenarlas en
consecuencia.

---

