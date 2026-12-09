# Historial del framework Iteradores

> Este archivo contiene el historial completo del framework Iteradores.
> Se extrajo de `prompts/prompt_framework_iteradores.md` §10 en la
> tanda v1.5piloto.84q. El prompt principal solo referencia este
> archivo para mantenerse liviano.
>
> Regla: cada vez que se cierre una tanda que toque el framework, se
> agrega la entrada correspondiente acá. El prompt principal solo
> lleva una referencia a este archivo.
>
> Última actualización: v1.5piloto.84q.

---


- **1.5i.4**: versión base del framework al cierre de v67.
- **1.5i.5**: fix para que `guardar` no falle con consultas SQL vacías.
- **1.5i.6**: fix real del anterior: los armadores de consulta devuelven
  string vacío cuando no hay filas.
- **1.5i.7**: `guardar` usa transacción y divide los INSERT en chunks
  de ~200 KB. Chequea el resultado de cada query. Fix del bug que
  crasheaba la tabla cuando el grafo superaba `max_allowed_packet`.
- **1.5i.7a**: `cargar` chequea el resultado de la query de adyacentes
  (no llama `fetch_assoc()` sobre `false`). `real_escape_string` en
  `cargar`, `existe` y `eliminar`. Conexiones SQL se cierran en
  todos los early-returns. JSON con escritura atómica (`.tmp` +
  `rename`) y validación de la clave `nodos`. `Controlador::cargar`
  devuelve `bool|null` para distinguir "no existe" de "error".
- **1.5i.7b**: XML recibe los mismos fixes que JSON: escritura
  atómica, validación de `<nodos>`, `libxml_clear_errors`,
  sin doble vaciado en `cargar`, `listar()` chequea `glob()`.
  `PerdurarSuperestructuraStringJSON::listar()` también chequea
  `glob()`. ESQL queda pendiente.
- **1.5i.7c**: sin cambios funcionales al framework PHP. Se agrega
  `Pruebas/prueba_deposito.php` para verificar que el depósito de
  IDs se limpia correctamente al vaciar la superestructura. Se
  documenta el espejo JS en la sección 12 de este prompt.
- **1.5i.7d**: `PerdurarSuperestructuraStringSQL::crear_chunks_insertar_adyacentes`
  usa `adyacentes()` en lugar de `por_cada_adyacente_ejecutar`, para
  no emitir una alerta por cada nodo sin adyacentes (alineado con el
  espejo JS). Reescritura de `Pruebas/prueba_deposito.php` con un
  test bien diseñado: el anterior daba un falso positivo porque
  intentaba crear el mismo ID especial después de `cargar` (que
  reinserta el ID al recrear el nodo). Ahora verifica directamente
  `vaciar_superestructura`.
- **1.5i.7e**: sin cambios funcionales al framework. Documentación:
  en la sección 12 del prompt se aclaran los cambios del PHP que no
  tienen análogo en JS (libxml, `glob()`, `real_escape_string`), y
  se documenta que el bug latente `if ($elemento)` de `Iterador`
  existe en AMBOS espejos (PHP y JS).
- **1.5i.7f**: fix del bug latente `if ($elemento)` en `Iterador.php`.
  Los 4 usos (en `crear_interno`, `cargar_interno` y
  `iterador_interno` dos veces) se cambian por `if ($elemento !==
  null)`. Así los valores falsy (`0`, `''`, `false`) ya no se
  descartan. Mismo fix aplicado al espejo JS (V1.5i.7f).
- **1.5i.7g**: sin cambios funcionales al framework. Se agrega la
  sección 11 "Limitaciones conocidas del framework" con tres
  puntos: (a) toda operación procesa el grafo completo (sin
  carga parcial); (b) los nodos huérfanos se acumulan porque
  `Nodo::eliminar` falla con referencias entrantes y no hay
  recolección automática; (c) los iteradores persistentes están
  subutilizados. Estas limitaciones se descubrieron trabajando
  en el piloto: llegó a 10.000 nodos con tiempos de 50-70s por
  operación; con 2.000 nodos, 15-18s.
- **1.5i.7h**: separación de la configuración del framework
  de la del piloto. `Configuracion.php` (framework) se
  queda solo con las constantes propias del framework;
  las constantes del piloto (`NOMBRE_APP`,
  `NOMBRE_APP_CREDENCIALES`, `VERSION_APP`, `AUTOR_APP`,
  `PREFIJO_SESSION`, `INTENTOS_MAXIMOS_AUTENTICACION`,
  `BLOQUEO_AUTENTICACION_SEGUNDOS`, `HASH_DUMMY_AUTENTICACION`,
  `NOMBRE_ADMIN`) se mueven al nuevo
  `Aplicacion/ConfiguracionApli.php` (extends `Conf`).
  `Entorno.php` recibe `establecer_prefijo_sesion()` y
  `prefijo_sesion()` para desacoplarse del `PREFIJO_SESSION`
  del piloto. Refactor masivo en 12 archivos del piloto:
  `Conf::X` → `ConfiguracionApli::X`. Espejado en JS:
  `Aplicacion/ConfiguracionApli.js` reemplaza a
  `ConfPlugin.js` y aplica los valores al `Conf` del
  framework vía `configurar_conf(Conf)`.
- **1.5i.7i**: comando `grafo:eliminar_huerfanos` en el
  `Controlador`. Elimina todos los nodos no alcanzables
  desde las raíces. Desenlaza las salientes entre
  huérfanos antes de destruirlos. Sin chequeo de
  `es_pruebas`: el enrutador del piloto decide cuándo
  exponerlo (admin/soporte). Se espeja el módulo grafo
  completo al `Controlador` JS (los comandos `grafo:*`
  existían solo en PHP desde 1.5i.7g-pre; ahora los
  cuatro + helpers privados están en ambos espejos).

- **1.5i.7j**: solo documentación. Se agrega la sección
  §11.4 con el plan de contextos y carga parcial. No hay
  cambios funcionales todavía; el plan se implementará por
  fases (SQL64, luego IndexedDB64, luego JSON64/XML64, y
  eventualmente 256 bits y producto de primos). Ver §11.4.

- **1.5i.7k**: fase 1 (PHP) y fase 2 (JS) de contextos.
  PHP: interfaz `PerdurarSuperestructuraConContexto`, clase
  `PerdurarSuperestructuraStringSQL64` con 3 tablas nuevas,
  `Nodo::contexto_mascara`, métodos `cargar_parcial`,
  `guardar_parcial` (stub) y `listar_contextos` en el
  `Controlador`, flag `$grafo_parcial`. JS: espejo en
  `PerdurarSuperestructuraStringIndexedDB64` con base de datos
  separada (`HyS_ctx`). Fix posterior en JS: normalizar a
  `String(id)` las claves del `Map` de `_superestructura` y
  `_nodos_especiales`, y normalizar en `Nodo.existe` y
  `Nodo.nodo_por_id`, para replicar el comportamiento de PHP.
  Ver §12.3 y §11.4.

- **1.5i.7m**: `grafo:nodo` agrega el campo
  `destino_es_compartido` a cada adyacente. Se calcula
  con `$ady->adyacente('_es_compartido') !== null`, que
  es O(1) porque el nodo destino ya está en memoria.
  Permite verificar topología por topología (por ejemplo,
  "el enlace `dueno` del terminal apunta al compartido")
  con una sola consulta, sin seguir IDs numéricos (que
  no son estables entre cargas).
- **1.5i.7n**: sin cambios funcionales al framework.
  Documentación de §11.4 reescrita: la Fase 4 del
  plan de contextos ahora es explícitamente "delta",
  no merge en memoria (el framework no puede tener
  grafo parcial y total al mismo tiempo; ver §11.4).
  Fases 1 y 2 marcadas como completadas. Nueva §11.5
  con la idea de iteradores como raíces de contexto
  (IDs especiales + ocupante).
- **1.5i.7o**: `PerdurarSuperestructuraStringSQL64::guardar_parcial`
  implementado. `guardar` pasa a ser wrapper de
  `_guardar_con_filtro($nombre, 0)`. Nuevo privado
  `_guardar_con_filtro($nombre, int $mascara_filtro)`.
  `_crear_chunks_insertar_nodos_con_mascara` y
  `_crear_chunks_insertar_adyacentes_contexto` aceptan el
  filtro. Regla de borrado: con filtro, se borran las
  aristas salientes de los nodos del filtro (idnodo in
  filtro) y los nodos del filtro. El DELETE de
  adyacente_contexto va antes del de nodo_contexto (la
  subquery consulta nodo_contexto). Espejo JS en
  `PerdurarSuperestructuraStringIndexedDB64` (V1.5i.7o).
- **1.5i.7p**: `Controlador::$contextos_cargados` (array)
  + getter público `contextos_cargados()`. Se resetea en
  `cargar()`, se setea en `cargar_parcial()` con los
  contextos pasados. Lo consulta `guardar_ambos` del
  piloto para decidir entre `guardar` y `guardar_parcial`.
  No cambia el comportamiento del framework por sí solo.
- **1.5i.7q**: `PerdurarSuperestructuraStringSQL64::_guardar_con_filtro`
  cambia la regla de borrado de aristas. Antes: borraba
  aristas cuyo ORIGEN estaba en el filtro, y solo reinsertaba
  las que tenían ambos extremos dentro. Resultado: las aristas
  que cruzaban el borde (dueño → subárbol que quedó sin bit)
  se borraban sin reinsertarse. Ahora: borra solo aristas
  cuyos DOS extremos están en el filtro. Las que cruzan el
  borde se conservan tal cual. Aplicado.
- **1.5i.7r**: mismo `_guardar_con_filtro`, con filtro != 0,
  une las máscaras que el BFS calculó con las que el nodo
  ya tenía en memoria. Nunca se pierde un bit preexistente.
  Aplicado, **no alcanzó para resolver el bug del viaje
  viejo** (ver `plan_actual.md` §1.5).
- **1.5i.8a**: **fix real del bug §1.5.** Causa raíz: los
  IDs numéricos del framework son efímeros; el guardado
  parcial no puede mapear "ID del framework" ↔ "fila de la
  DB" entre requests. Cambio de esquema: `nodo_contexto`
  usa `id_fila` (AUTO_INCREMENT) como identidad estable,
  `id_especial` (NULL para numéricos) para el ID especial
  del framework. `adyacente_contexto` referencia ambos
  extremos por `idnodo_fila`/`idadyacente_fila`. Nuevo
  mapa estático `$_mapa_id_a_fila` (id_nodo_framework =>
  id_fila) que se llena al cargar y se consulta al guardar
  parcial. El DELETE parcial borra solo aristas cuyos DOS
  extremos están entre las filas cargadas. Las que cruzan
  el borde sobreviven. Falta espejo JS.
- **1.5i.8b**: fix del guardado total. En el bloque de
  INSERT/UPDATE, con `mf=0` los nodos que estaban en el
  mapa previo intentaban UPDATE, pero ya habían sido
  borrados por el DELETE ALL. Resultado: nodos borrados,
  aristas huérfanas. Solución: siempre INSERT. Con
  `id_fila` explícito para los que estaban en el mapa
  (preserva identidad), auto-increment para los nuevos.
  UPDATE no aplica nunca: siempre pisamos con DELETE primero.
- **1.5i.8c**: propagación de máscaras a nodos nuevos.
  En `_guardar_con_filtro` con filtro != 0, después del
  unir v78s, detectar los nodos que no están en el mapa
  previo (creados durante esta request). Propagarles
  máscaras por enlaces entrantes desde nodos ya cargados
  o ya propagados, hasta punto fijo (máx 10 iteraciones).
  Sin esto, un nodo nuevo no tiene bits y el contexto
  que lo vería no lo carga en su próxima carga parcial.
  Espejo JS en V1.5i.8c.
  **Limitación:** si un nodo nuevo se enlaza solo desde
  nodos que están en la DB pero no en memoria del
  guardador, no hay fuente para propagar. En la práctica
  no pasa: el que crea un nodo tiene a su padre en
  memoria.
- **1.5i.8d**: extender `wait_timeout` a 300s + check de
  commit + `_hmi` idempotente. `crear_conexion_sql` hace
  `SET SESSION wait_timeout = 300` (mitiga hostings con
  timeout corto). `_guardar_con_filtro` verifica `ping()`
  antes del commit y chequea el retorno de `commit()`. En
  `miscelaneas/Arbol.php`, `_hmi` se vuelve idempotente
  (no-op si el hijo ya es hmi) y limpia el `hd` residual
  del hijo cuando el padre no tenía hmi. Los fixes de
  `_hmi` son la base del comando `app:reparar_cancelaciones_arboles`
  del piloto (v1.5piloto.81v).
- **1.5i.8e**: singleton de conexión + `mysqli_report(OFF)`
  + `SELECT 1` en lugar de `ping()`. `crear_conexion_sql`
  guarda la conexión en un static y la reusa. Se agrega
  `_liberar_conexion_sql($sql)` no-op que reemplaza a
  `$sql->close()`. Se desactiva `mysqli_report` (con
  `MYSQLI_REPORT_STRICT` activo en PHP 8.4, cualquier fallo
  de mysqli lanza excepción y el `@` no la atrapa).
  `ping()` se reemplaza por `SELECT 1` envuelto en
  try/catch (ping está deprecado en 8.4).
- **1.5i.8f**: sin `CREATE TEMPORARY TABLE` en
  `_guardar_con_filtro`. InfinityFree y hostings compartidos
  no permiten `CREATE TEMPORARY TABLES`. Se reemplaza por
  `IN (...)` directo en los DELETE de `nodo_contexto` y
  `adyacente_contexto`. Con 1500 IDs (~10 bytes cada uno),
  la query pesa ~15KB. Cabe en `max_allowed_packet` (10MB).

- **1.5i.7x**: `GET_LOCK('grafo_<nombre>', 5)` por
  superestructura en `_guardar_con_filtro`. `begin_transaction`
  se mueve dentro del try con check de retorno.
  `RELEASE_LOCK` en éxito y en el catch. Evita que dos
  requests concurrentes hagan DELETE + INSERT al mismo
  tiempo. En `LogPersistencia.php` (agregado en 1.5i.7w) se
  suma el tag `[user=X]` por línea: getter
  `log_persistencia_usuario_actual()` y setter
  `log_persistencia_establecer_usuario()`. El piloto lo
  setea en `validar_token_sesion` y en los flujos de login.

**BUG PENDIENTE (framework).** El bug del viaje viejo que
desaparece tras una operación del terminal (§1.5 del
`plan_actual.md`) afecta a `_guardar_con_filtro` y no está
resuelto. v78r y v78s fueron intentos que no alcanzaron.
Próximo paso: instrumentar `_guardar_con_filtro` con logs
de las máscaras antes/después del `unir` para identificar
en qué punto se pierde el bit del dueño.

**Espejo JS pendiente.** Los fixes v78r y v78s **no están
en el espejo JS**. `PerdurarSuperestructuraStringIndexedDB64.js`
tiene el bug de borrado de aristas original. Se espeja en
una próxima tanda del plugin.
- **1.5i.7l**: comando `grafo:raices` agregado al framework
  PHP (tanda 76n) y espejado en JS. Lista los nodos raíz
  del grafo (IDs especiales) con sus adyacentes directos.
  Pendientes anotados para resolver en una tanda futura
  (no bloquean el trabajo actual):

  - **Espejar `grafo:reemplazar_referencias` en JS.**
    Se agregó al PHP en la tanda 76k (recibe un mapa
    `{viejo → nuevo}` y redirige las aristas cruzadas).
    Es genérico, no específico del piloto, así que
    corresponde espejarlo al `Controlador.js`.
  - **Mover `grafo:crear_niveles_usuario` fuera del
    framework.** Es un comando específico del piloto
    (crea contenedores `publico` y `privado` en cada
    nodo usuario). Debe levantarse al vuelo desde la
    app (con `Controlador::registrar_comando(...)`
    invocado desde `Aplicacion/Migraciones/Comandos.php`
    o similar), no vivir en el `Controlador` del
    framework. Hoy está en el framework como deuda
    técnica.
  - **No se pudo verificar `grafo:raices` desde la consola
    del service worker del plugin.** MV3 prohíbe
    `import()` dinámico en `ServiceWorkerGlobalScope`
    (error: *"import() is disallowed on
    ServiceWorkerGlobalScope by the HTML specification"*).
    La verificación se hizo desde el piloto PHP, donde la
    pestaña Grafo invoca el comando vía el enrutador. Si
    se quiere verificar desde el plugin, hay que exponer
    `globalThis.Controlador = Controlador` en el bootstrap
    del service worker (práctica habitual para debug
    desde la consola del SW en MV3).

El espejo JS también recibió mejoras en paralelo (ver sección 12).
Su historial es: 1.5i.4 → 1.5i.5 (robustez de persistencia)
→ 1.5i.6 (fix del depósito de IDs) → 1.5i.7 (alineación con PHP).

El framework en sí no cambia mucho. La mayoría de los cambios son en el
piloto.

---

## Apéndice: esquema SQL inicial de contextos (§11.4 original)

El DDL inicial de las 3 tablas de contextos, antes de la evolución
documentada en las entradas de §10:

```sql
CREATE TABLE nodo_contexto (
  idsuperestructura VARCHAR(50) NOT NULL,
  idnodo            VARCHAR(50) NOT NULL,
  dato              BLOB,
  contexto_mask     BIGINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (idsuperestructura, idnodo),
  INDEX idx_nodo_contexto_super_ctx (idsuperestructura, contexto_mask)
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE adyacente_contexto (
  idsuperestructura VARCHAR(50) NOT NULL,
  idnodo            VARCHAR(50) NOT NULL,
  enlace            VARCHAR(100) NOT NULL,
  idadyacente       VARCHAR(50) NOT NULL,
  PRIMARY KEY (idsuperestructura, idnodo, enlace, idadyacente)
) DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE contexto (
  idsuperestructura VARCHAR(50) NOT NULL,
  bit               TINYINT UNSIGNED NOT NULL,
  nombre            VARCHAR(100) NOT NULL,
  PRIMARY KEY (idsuperestructura, bit),
  UNIQUE KEY uq_ctx_nombre (idsuperestructura, nombre)
) DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
```

**Actualización v1.5i.8a/b.** El esquema de
`nodo_contexto` y `adyacente_contexto` cambió.
`nodo_contexto` ahora usa `id_fila BIGINT
AUTO_INCREMENT` como PK y `id_especial VARCHAR(50)
NULL` para el ID especial del framework (NULL para
los numéricos, que son efímeros).
`adyacente_contexto` referencia sus extremos por
`idnodo_fila`/`idadyacente_fila`, no por los IDs del
framework. El guardado parcial usa un mapa estático
`$_mapa_id_a_fila` (id_nodo_framework => id_fila).
Ver entradas 1.5i.8a y 1.5i.8b de §10.

---
