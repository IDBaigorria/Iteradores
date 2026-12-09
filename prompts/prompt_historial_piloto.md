# Historial del piloto (agencia de viajes)

> Este archivo contiene el historial completo de versiones del piloto.
> Se extrajo de `prompts/prompt_piloto.md` §7 en la tanda
> v1.5piloto.84t. El prompt principal solo referencia este archivo
> para mantenerse liviano.
>
> **Regla:** cada vez que se cierre una tanda que toque el piloto,
> la entrada correspondiente se agrega **acá**, no en
> `prompt_piloto.md`. El prompt principal solo lleva la referencia.
>
> La fuente viva de "dónde estamos" es `prompts/plan_actual.md`.
> Este archivo es el changelog histórico, para entender por qué el
> código está como está.
>
> Última actualización: v1.5piloto.84t.

---

## 7. HISTORIAL DE VERSIONES (resumen)

- **v84e-v84g** (Fase 3 de seguridad: POST server-side,
  chequeo de token, chequeo pre-escritura).
  - **v84e**: el enrutador toma `nombre_solicitante` de
    `$_SESSION`, no del POST. Pre-check 401 antes de
    cargar el grafo. Leak latente de `informe_ventas`
    cerrado. Endpoints temporales `?diag_persistencia=1`
    y `?diagnostico_cancelaciones=1` eliminados.
  - **v84f**: chequeo de token con TTL 30s. El polling
    (`viajes/estado_asientos`) no dispara chequeo. La
    sesión NO se cierra por inactividad.
  - **v84g**: chequeo pre-escritura, siempre. `guardar_ambos`
    también chequea.

- **v84b-v84d** (Fase 2 de seguridad: impresión cerrada).
  El bloque `?imprimir=1` valida `$_SESSION` y permisos
  (`_puede_imprimir`) antes de cargar el grafo. Carga
  siempre parcial (nunca total). `dueno` se infiere desde
  la sesión si no viene (v84c). `informe_ventas` habilitado
  para terminal con validación de `tipo_ventas` + `nombre`
  (v84d). `declaracion_jurada` agregado a `$tipos_terminal`
  (v84c). Sin cambios en `Impresion.php`, ni en el
  frontend. Deuda latente anotada en `plan_actual.md` §8.3
  (URL armada a mano con `tipo_ventas=dueno` desde un
  terminal).

- **v84a** (Fase 1 de seguridad: sesión PHP). Login,
  logout y cierre remoto funcionando con `$_SESSION` +
  cookie PHPSESSID. `_construir_respuesta_login` guarda
  la identidad completa (con `dueno` resuelto) en
  `$_SESSION`. `sesiones/validar` rehidrata `$_SESSION`
  al recargar. `sesiones/cerrar` distingue logout local
  (limpia `$_SESSION`) de cierre remoto (no la toca).
  Nuevos helpers en `Sesion.php`. Sin cambios en
  `aplicacion.js` (la cookie viaja sola). Sin carga ni
  guardado total nuevo. Próxima fase: impresión cerrada.

- **v83q** (Grupo A: limpieza de deuda técnica del
  piloto). Buzones (`listar_ventas_por_dueno` × 2,
  `listar_cancelaciones_de_dueno`, `listar_viajes_de_dueno`)
  con `log_persistencia` + check. `reiniciar_seleccion_completa`
  con check de `guardar_ambos`. Los 3 comandos de
  reparación (`app:reparar_arboles`,
  `app:reparar_cancelaciones_compartidos`,
  `app:reparar_cancelaciones_arboles`) con check. Se quitó
  `error_log("[CREAR_CONEXION]")` de SQL base (ruido en
  Apache). `VERSION_APP` de "0.0.0" a "1.5piloto.83q"
  (deuda anotada: hacerlo dinámico). Documentación:
  `GET_LOCK` en JS no aplica (IndexedDB es single-thread
  por origen). Indentación cosmética en `Venta.php`.
  **Validado en producción**: una semana sin errores en
  el log.

- **v83m-v83p** (Tanda 4: lock, usuario en log,
  cobertura de `guardar_ambos`, login optimizado).
  - 83m: `Autenticacion.php` setea el usuario en el
    log de persistencia (`log_persistencia_establecer_usuario`)
    en `autenticar_por_codigo` (dentro del callback),
    `autenticar_por_usuario` (dentro del callback) y
    `validar_token_sesion` (después de resolver). A partir
    de acá, todos los `[SQL64_GUARDAR]` llevan
    `[user=<nombre>]`.
  - 83n: cobertura de `guardar_ambos` en 15 flujos
    críticos (Empresa × 3, Vehiculo × 5, Liquidacion × 1,
    Rendicion × 2, ViajeOpciones × 1, Usuario × 3,
    ViajeMicros × 1) + 4 comandos de admin en
    `Enrutador.php` (grafo/eliminar_huerfanos,
    grafo/migraciones_listar, grafo/migracion_limpiar,
    grafo/migraciones_aplicar). Patrón C.6 completo.
    Los 3 flujos de Usuario solo logueaban en esta
    tanda (return temprano en 83o).
  - 83o: `agregar_usuario`, `actualizar_usuario` y
    `eliminar_usuario` con return temprano ANTES de
    escribir credenciales. Cierra el escenario de usuario
    inconsistente entre los dos grafos.
    `autenticar_por_codigo`, `autenticar_por_usuario` y
    `crear_sesion` pasan `false` a `en_grafo_credenciales`
    (login de 4 a 2 guardados totales).
  - 83p: solo documentación (este historial).
- **v83j-v83l** (cierre del bug §4.7): ver
  `plan_actual.md` §4.7 para el diagnóstico completo.
  Resumen:
  - 83j: `en_grafo_credenciales` acepta
    `bool $guardar_app_antes = true`. El bootstrap del
    admin pasa `false`. El bloque del `aplicacion`
    guarda solo si creó algo (flag
    `$hubo_cambio_app_meta`).
  - 83k: `en_grafo_credenciales` solo guarda
    credenciales si el callback no devolvió `false`.
    El callback del bootstrap del admin devuelve
    `$creado`.
  - 83l: las 10 funciones de solo lectura pasan a
    `en_grafo_credenciales_solo_lectura`:
    `validar_token_sesion`, `listar_sesiones`,
    `listar_sesiones_de_usuarios`, `listar_usuarios`,
    `listar_duenos_de_soporte`, `_puede_cerrar_sesion`,
    `agregar_usuario` (bloque codigo_duplicado),
    `actualizar_usuario` (bloque codigo_duplicado),
    `listar_terminales_de_dueno`, `obtener_perfil_usuario`.
  El bug NO era el leak lento ni la migración. Era
  guardado total en cada request autenticado.
  Validado con ciclo completo.
- **v81t-v82d** (línea de cancelaciones en compartidos +
  persistencia robusta en hostings compartidos): ver §3.5,
  §5.17 y la sección del bug §4.6 en `prompt_seguridad.md`.
  La saga completa:
  - 81t: escritura/lectura simétricas de cancelaciones
    (árbol parametrizado para el compartido, default para
    el dueño). Comando `app:reparar_cancelaciones_compartidos`
    y endpoint `?reparar_cancelaciones=1`.
  - 81u: cycle guard en lectura de cancelaciones
    (visitados por id). Sin esto, un ciclo en `hd` generaba
    2000 iteraciones y el modal mostraba la cancelación
    repetida cientos de veces.
  - 81v: `_hmi` idempotente + comando
    `app:reparar_cancelaciones_arboles` para reconstruir
    cadenas con ciclos. Endpoint
    `?reparar_cancelaciones_arboles=1`.
  - 81w: `cancelar_venta` chequea `guardar_ambos`;
    `_reparar_ventas_canceladas_incompletas` detecta ventas
    con cancelación pero sin autoenlace `cancelada`.
  - 81x, 81y: endpoint temporal `?diag_persistencia=1` y
    fix del endpoint (usar `Nodo::cantidad_de_nodos()` en
    lugar de `Controlador::$token`; capturar errores con
    `ob_start` en lugar de `Controlador::errores()`, que
    no existe).
  - 81z, 82a, 82b, 82c, 82d: saga de persistencia.
    Singleton de conexión (82a), `mysqli_report(OFF)`
    (82c), `SELECT 1` en lugar de `ping()` (82c), sin
    `CREATE TEMPORARY TABLE` (82d). Resuelve el bug §4.6
    (guardado parcial fallido en InfinityFree).
- **v80n-v81g** (línea del visualizador de grafo): ver
  §3.4 y `prompts/plan_actual.md` §2. Nueva sub-pestaña
  Visual con SVG puro. Layouts Grilla y Forzar, pan/zoom,
  drag con física, panel lateral, búsqueda, tres modos
  de tamaño (ampliado, teatro, fullscreen), etiquetas y
  colores de enlace, inferencia de tipos por enlace
  entrante, grilla infinita. **Archivos nuevos:**
  `Aplicacion/grafo_visual.js` y `estilos-grafo.css`.
  **Comando nuevo:** `grafo:vecindario`. **Subacción
  nueva:** `grafo/vecindario`. Bumps del `Controlador`
  hasta `1.5i.7s`.
- **v26-v67**: agencia de viajes madura. Rendiciones, liquidaciones,
  cupones, declaraciones juradas, autocompletado, sticky tabs, etc. Ver
  commits anteriores para detalle.
- **v68**: hasheo de credenciales. `codigo_acceso` → `codigo_hash` con
  `password_hash`. Login por código y por usuario+contraseña conviven.
  Migración `migrar_hashear_credenciales`.
- **v69**: separación de grafos. Nuevo grafo
  `AdministradorDeViajes_credenciales`. Helper `en_grafo_credenciales`.
  Migración `migrar_separar_grafos`.
- **v70**: SQL como principal + JSON como respaldo. Helper
  `guardar_ambos`. Todos los módulos migrados.
- **v71**: rate limiting y tiempos constantes. Constantes
  `INTENTOS_MAXIMOS_AUTENTICACION`, `BLOQUEO_AUTENTICACION_SEGUNDOS`,
  `HASH_DUMMY_AUTENTICACION`. `Autenticacion.php` reescrita. Campos
  nuevos en credenciales: `intentos_fallidos`, `bloqueado_hasta`,
  `ultimo_acceso`, `ip_ultimo_acceso`. Eliminado el fallback
  `verificar_codigo_admin`.
- **v71a**: prompts versionados en `prompts/`.
- **v71b**: prompts divididos en framework y piloto.
- **v72**: host y credenciales movidos a `config_servidor.php` en la raíz.
  `Conf` ahora hereda de `ConfServidor`.
- **v73**: nuevo rol `soporte`. Nodo usuario con `duenos` (contenedor).
  Enlace `soporte` en el nodo dueño. Validaciones de permisos por
  dueño con `_verificar_permiso_dueno`. Chequeo global en el enrutador.
- **v73a**: alta de usuarios `soporte` desde el panel admin con
  asignación de dueños (checkboxes). Edición de los dueños asignados
  de un soporte existente.
- **v73b**: `listar_usuarios` devuelve el campo `duenos` para los
  usuarios de nivel `soporte`, para que el panel admin pueda mostrar
  los checkboxes marcados al editar.
- **v73c**: opción "Soporte" agregada al select de nivel de edición.
  El select queda deshabilitado cuando el usuario editado es un
  soporte, porque el nivel no se puede cambiar.
- **v73d**: helper `es_admin_o_soporte()` en aplicacion.js. Todos los
  JS que chequeaban `usuario_actual.nivel === 'admin'` ahora usan el
  helper, así el soporte ve los selectores de dueño en todas las
  pestañas.
- **v73e**: edición de usuarios en modal. Se reemplazó la edición
  inline en la tabla por un modal genérico con `form-grid`.
- **v73f**: el modal de edición se centralizó en
  `abrir_modal_editar_usuario_generico` (en `aplicacion.js`).
  `admin.js` y `terminales.js` ahora son solo wrappers que lo
  llaman con opciones distintas.
- **v73g**: el alta de usuarios también pasa a modal, reutilizando
  el mismo patrón. Los formularios embebidos en el HTML quedan sin
  uso (se limpian en una próxima tanda).
- **v73h**: fix de fuga de datos al cambiar de sesión. Se limpia
  todo el contenido dinámico al salir y al ingresar. Además, el
  soporte ya no recibe la lista completa de usuarios: la tabla se
  llena solo con lo que dejó el selector de dueños.
- **v73i**: modal "Mis datos". Se puede tocar el nombre del usuario
  en el header para ver el perfil propio. Nuevo endpoint
  `usuarios/mi_perfil` (sin permisos especiales, devuelve los
  datos del solicitante). Solo lectura.
- **v73j**: fix de permisos de sesiones.
  `administrador/listar_sesiones` filtra para soportes (solo
  sus dueños asignados, sus terminales, y él mismo). El filtro
  se ajusta al dueño seleccionado en el selector del panel
  admin. `dueno/listar_sesiones_terminales` ya no confía en la
  lista de terminales del cliente: lee las terminales reales
  del dueño y aplica chequeo de nivel (solo admin, soporte y
  dueño). `sesiones/cerrar` valida que el solicitante tenga
  permiso sobre la sesión (nuevo helper `_puede_cerrar_sesion`).
  Nueva función `listar_nombres_usuarios_para_soporte`.
- **v73k**: fix de orden de includes en `index.php`. El helper
  `guardar_ambos` se movió de `Aplicacion/GuardarAmbos.php` a
  `Aplicacion/FuncionesAuxiliares.php`, y el bloque de
  inicialización de la persistencia se reordenó después de los
  `require_once` para que `guardar_ambos` esté definida antes
  de usarse. Eliminado `Aplicacion/GuardarAmbos.php`.
- **v73m**: fix del framework 1.5i.7a aplicado al piloto.
  `Controlador::cargar` devuelve `bool|null` para distinguir
  "no existe" de "error". SQL cierra conexiones en los
  early-returns y escapa el nombre en todas las queries.
  JSON escribe atómicamente y valida la estructura. Rehash
  automático de credenciales en login exitoso: si el hash
  quedó desactualizado, se regenera con la contraseña o
  código recién verificado. Las tablas SQL fueron verificadas
  con `CHECK`/`OPTIMIZE` en local y en producción el
  30/09/2026, ambas OK.
- **v73n**: fix del framework 1.5i.7b aplicado al método de
  persistencia XML (escritura atómica, validación de `<nodos>`,
  `libxml_clear_errors`, sin doble vaciado en `cargar`). De paso,
  `listar()` en JSON y XML ahora chequea el resultado de `glob()`.
  XML no se usa en el piloto; los fixes quedan aplicados por
  consistencia. ESQL sigue pendiente.
- **v73o**: script de prueba del depósito de IDs en
  `Pruebas/prueba_deposito.php`, ejecutable con `?probar_deposito=1`
  desde `index.php`. Confirma que el framework PHP NO tiene el bug
  de limpieza de IDs que sí existió en el espejo JS hasta 1.5i.6.
  De paso, se documenta el espejo JS en el prompt del framework
  (sección 12).
- **v73p**: reescritura del test del depósito de IDs. El anterior
  daba falso positivo porque intentaba recrear el ID después de
  `cargar` (que reinserta el ID al recrear el nodo). El nuevo test
  verifica directamente `vaciar_superestructura`. Se alineó
  `crear_chunks_insertar_adyacentes` con el espejo JS para no
  emitir alertas por cada nodo sin adyacentes.
- **v73q**: tanda de documentación. Se aclaran en el prompt del
  framework los cambios del PHP que no tienen análogo en JS, y se
  documenta que el bug latente `if ($elemento)` de `Iterador`
  existe en AMBOS espejos.
- **v73r**: fix del bug latente `if ($elemento)` en `Iterador.php`
  (framework 1.5i.7f). Limpieza completa de migraciones: se
  eliminaron los bloques `?migrar_*=1` de `index.php` y los
  archivos `miscelaneas/migrar_*.php` (11 en total). Se conserva
  `migrar_pasajeros.php`. Prompts: se documenta que los prompts
  viven únicamente en el proyecto PHP y la regla de espejo JS.
- **v73t**: ajuste de la impresión de la declaración jurada.
  El `font-size` pasa de 12px a 11pt (equivalente al "tamaño 11"
  de Word) y el `line-height` de 1.6 a 1.5. Solo afecta a
  `imprimir_declaracion_jurada` en `Impresion.php`.
- **v73l**: fix del guardado SQL (framework 1.5i.7). `guardar`
  usa transacción y divide los INSERT en chunks de ~200 KB para
  no superar `max_allowed_packet` (1 MB en XAMPP). `guardar_ambos`
  no guarda si la superestructura está vacía. `en_grafo_credenciales`
  verifica la recarga y lanza excepción si falla. `index.php`
  muere con mensaje claro si el grafo existe pero no se puede
  cargar, en lugar de pisarlo con vacío.
- **v73v**: fix del Bug 2 (ligadura comprador-pasajero). Los
  tres lugares del frontend donde se escribía sobre un campo
  pisando con vacíos ahora escriben solo si el valor entrante
  no está vacío: `_aplicar_datos_comprador`,
  `_aplicar_datos_pasajero` y la copia inicial de
  `_activar_atadura` en `ventas.js`. Se confirmó que la
  comparación contra todos los pasajeros ya estaba bien
  implementada en `_verificar_atadura_por_dni`. Solo frontend,
  no se tocó backend.
- **v73w**: fix del caso restante del Bug 2. Cuando el comprador
  tiene datos cargados y el pasajero está vacío (típico cuando
  el comprador también viaja y no estaba registrado), la
  activación de la atadura ahora copia en la dirección correcta.
  La copia inicial en `_activar_atadura` es bidireccional
  simétrica: rellena vacíos y, cuando hay conflicto entre
  valores no vacíos, gana el lado que el usuario escribió por
  última vez (registrado por campo en
  `window.atadura_ultimo_campo`). Los listeners de atadura
  también registran el último campo editado por el usuario.
  Solo frontend.
- **v73x**: dos bugs relacionados con la ligadura y la corrección
  de DNI. (1) `_verificar_atadura_por_dni` ahora respeta el
  estado `duplicado` del pasajero: si el pasajero está marcado
  como duplicado (ya asignado a otro asiento del mismo viaje, o
  repetido en otro formulario de esta misma venta), la atadura
  no se activa. Además, si la atadura estaba apuntando a ese
  pasajero, se rompe al momento de detectar el duplicado. (2)
  Al corregir el DNI del pasajero por uno no registrado, se
  limpian los campos no-DNI antes de habilitarlos (antes
  quedaban los del DNI previo y se propagaban por ligadura).
  Lo mismo para el comprador: si antes se habían autocompletado
  datos desde otro DNI y el nuevo no está registrado, se limpian
  los campos (`window.comprador_dni_con_datos` trackea el DNI
  del último autocompletado exitoso). Se eliminó el botón
  "Usar primer pasajero" del modal de venta: obsoleto desde que
  la atadura funciona en ambos sentidos.
- **v74**: fix del Bug 1 (opciones de cobro). Al confirmar la
  venta, se congela la config de pago vigente en un sub-nodo
  `opciones_cobro` del nodo venta. Al cobrar un cupón, se leen
  las opciones de la venta, no la config viva del viaje. Los
  modales del viaje y del override de TerminalViaje tienen un
  checkbox "Aplicar cambios de método de pago a los cupones
  pendientes...": si se tilda, se actualizan los `permite_*`
  de las ventas afectadas con cupones pendientes (los
  `cuotas_*_max` no se tocan, respetando la cantidad de cuotas
  pactadas). Si no se tilda, las ventas ya hechas no se
  modifican. Las ventas viejas sin `opciones_cobro` se migran
  al guardar opciones: con la config vieja si no se tildó el
  check, con la nueva si se tildó. Backend y frontend.
- **v76**: Fase 2, flujos 15 a 19 arreglados.
  `eliminar_pasajero` y `limpiar_pasajeros_de_prueba`
  destruyen el subárbol completo del pasajero (campos
  personales, fecha_ultima_modificacion, y la
  declaración jurada adjunta con sus 4 sub-campos).
  `subir_declaracion_jurada_pasajero` y
  `eliminar_declaracion_jurada_pasajero` destruyen el
  nodo DJ con sus sub-hijos. `actualizar_pasajero`
  destruye las hojas al limpiar un campo. Helpers
  nuevos: `_destruir_declaracion_jurada_pasajero`,
  `_destruir_pasajero_completo`.
- **v78a**: helper `_asegurar_niveles_usuario` en
  `Usuario.php` + llamada desde `agregar_usuario`. Cierra
  el mismo agujero que v77l para compartidos: los usuarios
  creados después de la migración B1 (v76m) quedaban sin
  `publico`/`privado`, y el detector de la migración
  `niveles_usuario` daba `false` cada vez que se creaba un
  usuario. Idempotente, no elimina los enlaces viejos.
- **v78b-v78v** (línea de carga parcial): ver
  `prompts/plan_actual.md` §1.2 para la cadena completa
  (Etapa 0, 1b, 1c.1a/b, 1c.2a-f, reparación topológica,
  fixes del framework v78r/v78s, fix `id_fila` v78v).
  El prompt del piloto no se actualiza por cada tanda
  de la línea; la fuente viva es `plan_actual.md`.
- **v78v** (fix del bug §1.5): cambio de esquema en
  SQL64. `nodo_contexto` usa `id_fila` AUTO_INCREMENT
  como PK e `id_especial` para el ID especial del
  framework. `adyacente_contexto` referencia sus
  extremos por `idnodo_fila`/`idadyacente_fila`. Mapa
  estático `$_mapa_id_a_fila`. Guardado parcial por
  `id_fila`. `_contextos_para_operacion` neutralizado
  (carga total hasta que la batería de pruebas pase).
  Espejo JS en V1.5plugin.7a. Ver `plan_actual.md`
  §1.5.6.
- **v78b** (Etapa 0 carga parcial): `delegar_con_args` en el
  Controlador (variante con args extra). `guardar_parcial`
  con chequeos (grafo parcial + nodos desocupados). Docblock
  del flag `$grafo_parcial`. `_contextos_para_operacion`
  (stub) en el Enrutador. `index.php`: comentario que
  documenta el cambio de la Etapa 1.
- **v78c** (Tanda 1b): `validar_token_sesion` y
  `_construir_respuesta_login` usan `Nodo::nodo_por_id('us_'
  . $nombre)` directo. `Controlador::$contextos_cargados`
  + getter `contextos_cargados()`. `guardar_ambos` consulta
  los contextos cargados y usa `guardar_parcial` si
  corresponde.
- **v78d**: chequeos defensivos de grafo parcial en
  `Usuario.php` (buscar_usuario_por_codigo, listar_usuarios,
  listar_duenos, listar_soportes, agregar_usuario,
  eliminar_usuario) y `Migraciones/Funciones.php` (2
  detectores).
- **v78e** (Tanda 1c.1a): `SQL64` como método de
  persistencia. Bloque `?migrar_a_sql64=1` (migra app +
  credenciales). Corrección de la secuencia de migración
  (el bloque se movió antes de la carga normal y hace su
  propia carga desde SQL).
- **v78f** (Tanda 1c.1b): migración topológica.
  `miscelaneas/migrar_topologia.php` (nuevo):
  `migrar_topologia_admin` (crea `us_Administrador →
  usuarios`) y `migrar_topologia_soporte` (asegura `publico`
  en cada soporte y repunta el enlace `dueno → soporte` al
  `publico`, no al nodo del soporte). Cambio en
  `_asignar_duenos_a_soporte`. Bloque
  `?migrar_topologia=1`.
- **v78g** (Tanda 1c.2): carga parcial activa. `index.php`
  decide entre `cargar`/`cargar_parcial` según los contextos
  devueltos por `_contextos_para_operacion`. Bootstrap
  (nodo `aplicacion` + admin) solo en carga total.
  `_contextos_para_operacion` implementado. `Enrutador.php`
  con la regla simple: hay solicitante → `['us_<sol>']`;
  no → carga total. `GrafoCredenciales.php` captura y
  restaura contextos al ir/vover a credenciales.
- **v78h** (Tanda 1c.2a): contexto del solicitante en
  `ViajeMicros.php`. Las 4 funciones (agregar_micro,
  eliminar_micro, actualizar_monto, obtener_micro) +
  `actualizar_contadores_viaje` aceptan `?Nodo $nodo_contexto`.
  Enrutador: 4 acciones de `viajes/*_micro` pasan
  `_contexto_solicitante`.
- **v78i** (Tanda 1c.2b): contexto en `ViajeOpciones.php`
  (`obtener_opciones_avanzadas_viaje` y
  `guardar_opciones_avanzadas_viaje`). Enrutador: 2
  acciones.
- **v78j** (Tanda 1c.2c): contexto en `Viaje.php`.
  `formatear_viaje` acepta `?Nodo $nodo_contexto` y lo
  propaga a `viaje_tiene_ventas` (que lo acepta),
  `_calcular_vendidos_por_micro_de_viaje` (que lo acepta),
  al pre-cargado de `empresas`, y a
  `obtener_opciones_avanzadas_viaje`.
  `listar_viajes_de_terminal` pasa el compartido a
  `formatear_viaje`. `obtener_opciones_terminal_viaje` y
  `obtener_declaracion_jurada` aceptan contexto. Enrutador:
  2 acciones.
- **v78k** (Tanda 1c.2d): contexto en `Venta.php`.
  `_dni_asignado_en_viaje_venta`, `obtener_o_crear_pasajero`,
  `_calcular_cobertura_dueno`, `_crear_nodo_cancelacion` y
  `listar_cancelaciones_de_dueno` aceptan
  `?Nodo $nodo_contexto`. `confirmar_venta_actual` propaga
  el compartido. `cancelar_venta` y `obtener_info_cancelacion`
  derivan contexto. Enrutador: `cancelaciones/listar`.
- **v78l** (Tanda 1c.2e): contexto en `Pasajero.php`
  (9 funciones). Las 3 que iteran el árbol de ventas
  (`pasajero_tiene_pasajes`, `pasajero_tiene_pasajes_activos`,
  `pasajero_tiene_ventas_activas`) usan los nombres
  parametrizados (`hmi_<term>`/`hd_<term>`) cuando el
  contexto es un compartido. Enrutador: 3 acciones.
- **v78m** (Tanda 1c.2f): contexto en `Impresion.php`.
  `_nombre_real_usuario` y `_recolectar_ventas_para_informe`
  usan `us_<nombre>` directo. `generar_impresion` acepta
  `?string $nombre_dueno` y lo pasa a
  `obtener_venta_por_id`. En `Venta.php`,
  `obtener_venta_por_id` y `_buscar_venta_por_id` aceptan
  `?string $nombre_dueno` (búsqueda directa en su contexto).
  `index.php` pasa `$_GET['dueno']`.
  `_contextos_para_operacion` carga total para
  `informe_cancelacion`/`informe_liquidacion`/
  `informe_rendicion` (usan B3.3c). Con esto la línea de
  carga parcial queda aplicada en los módulos principales.
- **v77z**: fix de B3.3e. Los dos detectores reescritos en
  v77y se revierten a la lógica original basada en
  `usuarios->adyacentes()`. La reescritura con
  `por_cada_nodo_ejecutar` estaba mal: el recorrido completo
  del grafo encuentra otros nodos con adyacente `nivel` que
  no son usuarios, y los detectores daban `false` siempre.
  Los listados de todos los usuarios son un uso legítimo de
  la raíz `usuarios`; no hay que reescribirlos.
- **v77y** (Fase B3.3e): `Migraciones/Funciones.php`
  alinea `detectar_usuarios_especiales` y
  `detectar_niveles_usuario` con `por_cada_nodo_ejecutar`.
  `Migraciones/Comandos.php` usa `us_<nombre>` en
  `app:crear_compartidos_terminal`.
- **v77x**: fix de `viajes-micros.js`. El POST a
  `vehiculos/listar` desde el modal "Agregar micro" no
  mandaba `nombre_dueno`, que pasó a ser requerido en
  B3.3d. El select de vehículos quedaba vacío con error
  `"Dueño no especificado"`. Fix de una línea.
- **v77w**: fix del `continue` huérfano en
  `subir_foto_vehiculo` (Vehiculo.php) introducido por
  v77v. El reemplazo del bucle dejó un `continue` fuera
  de contexto, lo que rompía el parseo del archivo entero.
  Se reescribió el bloque con returns tempranos.
- **v77v** (Fase B3.3d): `Vehiculo.php` pasa a `us_<nombre>`
  en sus 6 funciones. Cambio de firma: `$nombre_dueno`
  como parámetro requerido. `Enrutador.php` pasa el dueño
  en las 6 acciones de `vehiculos/*`. `micros.js` agrega
  helper `_obtener_nombre_dueno_micros()` y manda
  `nombre_dueno` en los 5 POST. `aplicacion_GET.html` bump
  del `?v=` de micros.js.
- **v77u** (Fase B3.3b): `Pasajero.php` rama sin contexto
  de `obtener_contenedor_pasajeros_dueno` → `us_<nombre>`.
  `ViajeAsientos.php`: 3 resoluciones de terminal →
  `us_<nombre>`. Se anotan en `plan_actual.md` los
  pendientes de rediseño (B3.3c) que iteran sobre todos
  los dueños.
- **v77t** (Fase B3.3a): `Liquidacion.php` y `Rendicion.php`
  pasan a `us_<nombre>` en las 7 resoluciones de dueño/terminal
  que reciben el nombre por parámetro. Quedan sin tocar los
  3 helpers que iteran sobre todos los dueños buscando por
  id (B3.3c).
- **v77s**: fix del `$raiz` residual en `eliminar_usuario`
  (Usuario.php). Al cambiar el bloque por ID especial en
  v77r se borró la declaración, pero quedó un
  `$raiz->eliminar_adyacente($nombre_usuario)` al final.
  Se resuelve la raíz solo en ese punto.
- **v77r** (Fase B3.1): aislación de usuarios. Reemplazo
  de `nodo_por_id('usuarios')->adyacente($nombre)` por
  `nodo_por_id('us_'.$nombre)` en Venta, Viaje, Enrutador,
  Usuario, Empresa, ViajeMicros, Pasajero e index.php.
  `agregar_usuario` ya no autocrea la raíz `usuarios`.
  Los listados que iteran sobre todos los usuarios y los
  helpers que iteran sobre todos los dueños quedan
  pendientes para B3.3.
- **v77q** (Tanda A, B2.4.2 + B2.4.5): fixes del
  aislamiento por topología. `Aplicacion/Compartidos.php`
  nuevo (5 helpers para sincronizar/desincronizar viajes,
  terminales y empresas en los compartidos). 5 flujos del
  piloto sincronizan/desincronizan el compartido:
  eliminar_viaje, agregar/eliminar_terminal_autorizada,
  agregar_micro_a_viaje, eliminar_empresa. `aplicacion_POST.php`
  actualizado al modelo topológico actual. Ver
  `plan_actual.md` §1.9.
- **v77o**: cierre de B2.3.5 + auditoría de B2.4/B3.
  Repuntado aplicado en producción, `_asegurar_compartido_y_repuntar`
  (v77l) repunta terminales nuevos al vuelo, pruebas del
  plugin 57/58/59 verdes. La auditoría completa de B2.4 y B3
  está en `plan_actual.md` §1.9.
- **v77m**: fix del `DivisionByZeroError` en
  `_crear_lista_cupones_venta` con `cuotas=1` y
  `monto_pagado < total`. Validación temprana en
  `confirmar_venta_actual` + defensivo en el helper.
- **v77k**: framework 1.5i.7m. `grafo:nodo` agrega el
  campo `destino_es_compartido` a cada adyacente.
- **v77j**: fix de zona horaria. `date_default_timezone_set(
  'America/Argentina/Buenos_Aires')` en `index.php`.
- **v77i** (B2.3.5b.3): contexto del solicitante en empresas,
  vehículos, pasajeros.
- **v77h** (B2.3.5b.2): contexto en `cambiar_asiento_pasaje`
  y en reservas.
- **v77g** (B2.3.5b.1): contexto del solicitante en
  `estado_asientos`, `ventas/obtener`, `ventas/cancelar`,
  `ventas/pagar_cupon`, `ventas/info_cancelacion`.
- **v77f** (B2.3.5a): comando `app:repuntar_terminales_compartido`.
- **v77e** (B2.3.4): `confirmar_venta_actual` y `cancelar_venta`
  mantienen ambos árboles paralelos.
- **v77b/c/d**: funcionalidad "cambiar de asiento" (backend,
  frontend, refresco del modal de pasajero).
- **v77/v77a**: fix del Bug 1 (atadura comprador-pasajero,
  casos restantes).
- **v76z**: fix del modal post-venta.
- **v76y**: fix de auto-detección de migraciones.
- **v76x**: migración `app:construir_arboles_compartidos`.
- **v76w**: helper `_nombres_arbol_para_contexto`.
- **v76v**: reorganización de prompts (nuevo `plan_actual.md`,
  §12 del prompt del piloto congelada, regla de actualización).
- **v76u**: Fase B2.2.4 del modelo topológico (Empresa.php).
  Contexto opcional (`?Nodo $nodo_contexto`) en
  `listar_empresas_de_dueno`. Las funciones de alta, edición
  y baja no reciben contexto: son operaciones del dueño y
  siguen navegando por la raíz `usuarios`. Con esto queda
  cerrada la Fase B2.2 completa (Viaje, Venta, ViajeAsientos,
  Empresa): todas las funciones que navegan por contenedores
  del dueño aceptan contexto, pero el enrutador todavía no
  lo pasa. Próximo paso: B2.3 (repuntar).
- **v76t**: Fase B2.2.3 del modelo topológico
  (ViajeAsientos.php). Contexto opcional (`?Nodo $nodo_contexto`)
  en las funciones que navegan por el contenedor de viajes del
  dueño: `_dni_asignado_en_viaje`, `reservar_asiento_micro`,
  `asignar_pasajero_a_reserva`, `liberar_reserva_asiento_micro`,
  `obtener_estados_asientos_micro`. `seleccionar_asiento_micro`
  y `deseleccionar_asiento_micro` resuelven el contexto interno
  con `_contexto_terminal($nombre_terminal)`. Refactor sin cambio
  de comportamiento: el enrutador todavía no pasa el contexto a
  las funciones de reserva; la preparación para B2.3 queda
  avanzada.
- **v76s**: Fase B2.2.2 del modelo topológico (Venta.php).
  Refactor sin cambio de comportamiento:
  `obtener_contenedor_ventas_dueno` acepta un `?Nodo $nodo_contexto`
  opcional. `_buscar_venta_por_id` acepta un `?string $nombre_terminal`
  opcional; si viene, restringe la búsqueda a su contexto.
  `obtener_venta_por_id`, `pagar_cupon_venta`, `cancelar_venta` y
  `obtener_info_cancelacion` heredan el filtro. `listar_ventas_por_terminal`
  y `confirmar_venta_actual` navegan por el contexto del
  terminal. `_construir_indice_ventas_por_viaje` (en Viaje.php)
  acepta contexto, y `listar_viajes_de_terminal` le pasa el nodo
  del dueño. El enrutador todavía no pasa el `$nombre_terminal`
  a las funciones de búsqueda, así que el comportamiento es
  idéntico al actual. La preparación para B2.3 (repuntado)
  queda completa.
- **v76r**: Fase B2.2.1 del modelo topológico. Refactor
  sin cambio de comportamiento: `obtener_contenedor_viajes_dueno`
  acepta un `?Nodo $nodo_contexto` opcional. Si viene, navega
  desde ahí en lugar de resolver `usuarios → dueño` otra vez.
  `listar_viajes_de_terminal` le pasa `$nodo_dueno` como
  contexto. Nuevo helper `_contexto_terminal($nombre_terminal)`
  en `Viaje.php`: devuelve el nodo desde el que un terminal
  debe navegar (hoy el nodo dueño, tras B2.3 el compartido).
  El comportamiento es idéntico al actual; el cambio prepara
  el terreno para B2.3.
- **v76q**: Fase B2.1 del modelo topológico. Crea los
  contenedores `compartido_con_us_termX` en cada dueño,
  uno por terminal autorizado en algún viaje del dueño.
  Estructura: `viajes` (solo los autorizados), `empresas`
  (referenciadas por esos viajes), `pasajeros` (alias al
  contenedor del dueño), `ventas` (del terminal),
  `cancelaciones` (del terminal) y `terminales` (solo el
  propio). **No repunta nada**: los compartidos coexisten
  con la estructura actual. La migración es idempotente.
  Nuevo comando `app:crear_compartidos_terminal` en
  `Aplicacion/Migraciones/Comandos.php` (no en el
  `Controlador` del framework, siguiendo la regla de
  v76p). Función `detectar_compartidos_terminal` y
  `aplicar_migracion_compartidos_terminal` en
  `Funciones.php`; entrada `compartidos_terminal` en
  `Registro.php`. Bloque `?migrar_compartidos_terminal=1`
  en `index.php`. Plan completo de B2 (B2.1, B2.2, B2.3,
  B2.4) documentado en §8.7.
- **v76p**: solo documentación. Se documenta todo el
  aprendizaje sobre el sistema de comandos del framework:
  nueva sección §4.4 en el prompt del framework (registro,
  ejecución, argumentos, reversa, cuándo se registran,
  `RegistroGlobal` para autoencolación, espejo JS). Cuatro
  lecciones nuevas en §13 (autoinicialización del
  Controlador, comandos del framework vs de la app,
  `RegistroGlobal` solo para archivos previos al
  Controlador, y la limitación de MV3 con `import()`
  dinámico). Nueva §5.16 en el prompt del piloto con la
  regla de convivencia entre comandos del framework y de
  la app.
- **v76o**: solo documentación. Se dejan asentados tres
  pendientes sobre el framework, sin tocar código:
  (1) espejar `grafo:reemplazar_referencias` en el
  `Controlador.js`;
  (2) mover `grafo:crear_niveles_usuario` fuera del
  `Controlador` del framework (es específico del piloto,
  debe levantarse al vuelo desde la app);
  (3) `grafo:raices` no se pudo verificar desde la consola
  del SW del plugin por limitación de MV3 (`import()`
  dinámico prohibido). La verificación se hizo desde el
  piloto PHP. Si se quiere verificar desde el plugin,
  exponer `globalThis.Controlador = Controlador` en el
  bootstrap del SW.
- **v76n**: pestaña Grafo ampliada con dos secciones nuevas
  y sistema de migraciones.
  - Comando `grafo:raices` en el framework: lista los IDs
    especiales del grafo con sus adyacentes directos.
  - Nodo especial `aplicacion` con contenedor `migraciones`.
    Cada migración aplicada deja un enlace testigo
    autoreferente (`migraciones/<id>` → `migraciones`).
    Idempotente y auto-detectable.
  - Módulo `Aplicacion/Migraciones/` con tres archivos:
    `Registro.php` (array de migraciones),
    `Funciones.php` (detección y aplicación),
    `Comandos.php` (registro de `app:migracion_*`).
  - Comandos `app:migracion_listar`, `app:migracion_aplicar`
    y `app:migracion_marcar` registrados directo (no
    encolados) porque el Controlador ya está inicializado
    cuando se cargan los `require_once` de la app.
  - Subacciones `grafo/raices`, `grafo/migraciones_listar`
    y `grafo/migraciones_aplicar` en el Enrutador.
  - Sección "Nodos raíz" y "Migraciones" en la pestaña
    Grafo. La segunda permite aplicar migraciones desde
    la UI, con confirmación previa.
  - **Excepción a la regla del plugin de pruebas** (lección
    14 del prompt del sistema de scripts): este cambio NO
    lleva pruebas del plugin. Es herramienta de admin, no
    flujo de negocio, y se usa a mano todo el tiempo.
- **v76m**: Fase B1 del modelo topológico. Crea los
  contenedores `publico` y `privado` como hijos de cada
  nodo usuario, enlazándolos con los nodos que ya existían
  (alias). `publico` tiene como dato el nombre de usuario
  y enlaza a `nivel`, `nombre_real` y `email`. `privado`
  enlaza al resto de los datos del usuario. Los enlaces
  "de permiso" (`dueno`, `soporte`, `duenos`) quedan en
  la raíz. **Los enlaces viejos NO se eliminan**, así el
  código actual sigue funcionando sin cambios. Nuevo
  comando `grafo:crear_niveles_usuario` en el `Controlador`
  (idempotente). Script `miscelaneas/migrar_niveles_usuario.php`
  y bloque `?migrar_niveles_usuario=1` en `index.php`
  (opcional `&usuario=carmen1`). Solo grafo de la app: el
  de credenciales queda plano por ahora. Fix posterior:
  si el `&usuario=X` no existe, el comando devuelve error
  y no migra nada (antes devolvía `migrados: 0` sin avisar).
- **v76l**: diseño del modelo topológico por niveles de
  exposición. Cada usuario va a tener contenedores
  `publico`, `privado` y `compartido_con_X` colgando de
  su nodo raíz, con los datos distribuidos según quién
  debe verlos. La seguridad emerge de la topología: si
  un usuario no tiene un enlace al `privado` de otro,
  no puede alcanzarlo. Los enlaces "de permiso"
  (`dueno`, `soporte`) van en la raíz. Admin y soporte
  no usan este modelo: siguen accediendo por código
  (con `_verificar_permiso_dueno`). Diseño completo en
  el PHPDoc de `aplicacion_POST.php` (sección "Diseño
  propuesto: contenedores por nivel de exposición").
  Plan por fases (B1/B2/B3) en §8.7. Solo documentación:
  no hay cambios de código todavía.
- **v76k**: Fase A de contextos del piloto. Todos los
  usuarios pasan a ser IDs especiales `us_<nombre>`. Los
  enlaces desde `usuarios` siguen llamándose `<nombre>`
  (nombre visible), así los accesos por `adyacente()` no
  cambian. `agregar_usuario`, `actualizar_usuario` (rama
  de credenciales) y la creación del admin en `index.php`
  (ambos grafos) ahora usan `crear_con_dato_e_id`. Nuevo
  comando genérico `grafo:reemplazar_referencias` en el
  `Controlador` (recibe un mapa `{viejo → nuevo}` y
  redirige todas las aristas del grafo que apunten a un
  viejo). Nuevo script `miscelaneas/migrar_usuarios_especiales.php`
  (idempotente) y bloque `?migrar_usuarios_especiales=1`
  en `index.php`. Sin cambios en los accesos, sin carga
  parcial todavía.
- **v76j**: cierre de la fase 2 del framework
  (contextos). El framework PHP llegó a 1.5i.7k con
  `PerdurarSuperestructuraStringSQL64` (3 tablas
  nuevas, BFS multi-fuente, `cargar_parcial`); el
  espejo JS llegó a la misma versión con
  `PerdurarSuperestructuraStringIndexedDB64` (base
  de datos separada `HyS_ctx`). Se agregó la
  interfaz `PerdurarSuperestructuraConContexto` y
  los métodos `cargar_parcial`, `guardar_parcial`
  (stub), `listar_contextos` y `es_grafo_parcial`
  en ambos `Controlador`. Fix del bug de tipos de
  ID en el `Map` de `_superestructura` (JS):
  normalización a `String(id)` de las claves y de
  `Nodo.existe` / `Nodo.nodo_por_id`. Deuda de
  diseño anotada: dejar el Nodo limpio antes de
  agregar más métodos de indexación de contextos.
  Ver §11.4 del prompt del framework. Solo
  documentación del piloto + bump de `index.php`.
- **v76i**: solo documentación. Se agrega la sección
  §8.7 con el plan de contextos del piloto (dueños
  y tipos como IDs especiales, integración con el
  plan del framework §11.4). No hay cambios de código.
- **v76h**: nuevo botón "Imprimir Planilla Vacía" en el
  croquis del micro. `imprimir_planilla_pasajeros_micro`
  recibe un 4to parámetro `$vacia = false`; cuando es
  true, imprime los mismos encabezados, los números de
  asiento y las columnas, pero sin los datos del
  pasajero (útil para completar a mano). `index.php`
  lee `$_GET['vacia']` y lo pasa. Solo PHP.
- **v76g**: eliminación de nodos huérfanos desde la pestaña
  Grafo. Nuevo comando `grafo:eliminar_huerfanos` en el
  framework PHP (1.5i.7i) y JS (espejado en la misma
  tanda), nueva subacción `grafo/eliminar_huerfanos` en el
  enrutador (admin/soporte, **sin chequeo de
  `es_pruebas`**: se usa en producción, donde más se
  acumulan los huérfanos — decisión consciente). Nuevo
  botón "Eliminar nodos basura" con modal de
  confirmación (cuenta total + vista previa de los
  primeros 20). Nuevo helper
  `en_grafo_credenciales_solo_lectura` (v76f) reutilizado
  en la prueba del plugin. Nueva prueba 56
  (`eliminar_huerfanos_limpia_grafo`) en el plugin.
- **v76f**: nuevo helper `en_grafo_credenciales_solo_lectura`
  (lee el grafo de credenciales sin guardarlo) y nueva
  subacción `grafo/resumen_credenciales` en el enrutador
  (solo en modo pruebas, admin o soporte). Permite al plugin
  medir huérfanos del grafo de credenciales.
- **v76d**: solo documentación. Se escribe completa la
  sección §8.6.1 "Criterios de eliminación" con el
  criterio concreto por entidad, extraído de los 19
  flujos arreglados en Fase 2 (v74r-v75a) + el cierre
  del Grupo B (v75a). Incluye reglas generales,
  anti-patrones, criterio por entidad y referencia a
  los helpers `_destruir_*` correspondientes.
- **v76c**: cierre del pendiente "convertir en modal la
  carga de empresas y micros" + eliminación de código
  muerto. `micros.js`: el alta de empresa y de vehículo
  pasan a modal genérico. `aplicacion_GET.html`: se
  eliminan los formularios embebidos
  (`#formulario_nuevo_usuario`, `#formulario_nueva_terminal`,
  `#formulario_nueva_empresa`, `#formulario_editar_empresa`,
  `#formulario_nuevo_vehiculo`) y 3 botones huérfanos sin
  listener (`#boton_editar_empresa_micros`,
  `#boton_eliminar_empresa_micros`,
  `#boton_eliminar_vehiculo_micros`). Se elimina también
  `__index.html`, backup viejo de la interfaz.
- **v76b**: cierre del pendiente "cerrar todos los
  modales al cerrar sesión". `_limpiar_contenido_dinamico`
  ahora cierra el modal genérico (sin disparar el hook
  `window.on_cerrar_modal_generico`, que ya no tiene
  sentido al salir), el apilado, el `#opciones_impresion`
  y todos los `.modal-chico` flotantes. Cubre tanto el
  logout manual como el cambio de sesión sin recargar.
- **v76a**: Fase 3 del plan de optimización del grafo.
  `formatear_viaje` recibe un 4to parámetro opcional
  (`$indice_ventas`). `listar_viajes_de_dueno` y
  `listar_viajes_de_terminal` construyen un índice de
  ventas por viaje UNA SOLA VEZ antes del bucle de
  viajes. Helper nuevo
  `_construir_indice_ventas_por_viaje` y
  `_calcular_vendidos_por_micro_de_viaje` (extraído del
  inline anterior). Baja el costo de `listar_viajes_*`
  de O(V × W) a O(V + W).
- **v75a**: Fase 2, cierre de los "campos huérfanos" del
  Grupo B. Cinco fixes chicos: hojas que se desenlazaban
  sin destruirlas. `Autenticacion.php`: `bloqueado_hasta`
  al expirar el bloqueo y al registrar login exitoso.
  `Venta.php`: `metodo_pago` del cupón al coincidir con el
  de la venta. `Vehiculo.php`: `foto` al reemplazarla.
  `Viaje.php`: `hora_estimada` al quitar la hora de una
  parada. El `punto_subida_bajada` del TerminalViaje
  (Viaje.php:940) queda descartado: es una referencia
  externa al nodo parada del viaje, correcto por diseño.
- **v75**: Fase 2, flujos 13 y 14 arreglados.
  `eliminar_usuario` ahora destruye los campos del nodo
  usuario (nivel, nombre_real, email, efectivo, banco con
  sus hijos), el nodo credencial con sus campos
  (codigo_hash, contrasena, intentos_fallidos,
  bloqueado_hasta, ultimo_acceso, ip_ultimo_acceso), y las
  sesiones activas del usuario. `actualizar_usuario`
  destruye los campos al cambiar de nivel (efectivo,
  banco), al limpiar el banco del dueño (nombre, cuenta),
  y al resetear el bloqueo (bloqueado_hasta).
  `eliminar_sesiones_de_usuario` y `cerrar_sesion` de
  `Sesion.php` ahora destruyen los campos del nodo sesión.
  Nuevo helper `_destruir_banco_usuario` en `Usuario.php`.
- **v74z**: Fase 2, duodécimo flujo arreglado:
  `limpiar_viajes_de_prueba`. Antes desenlazaba los
  viajes de prueba del contenedor del dueño sin
  destruirlos, dejando el mismo subárbol huérfano que
  `eliminar_viaje` antes de v74r (~250 nodos por
  micro). Ahora llama a `_destruir_viaje_completo`
  antes de desenlazarlos. Cierra la deuda de que la
  herramienta de limpieza era en sí misma una fuente
  de fuga. Detectado por el detector ampliado de fugas.
- **v74y**: Fase 2, noveno, décimo y undécimo flujo
  arreglados. `actualizar_configuracion_vehiculo` ahora
  destruye los pisos viejos antes de reemplazarlos.
  `eliminar_vehiculo` destruye el vehículo completo.
  `eliminar_empresa` destruye todos sus vehículos y la
  empresa. Se mueven `_destruir_lista_circular_asientos`,
  `_destruir_piso` y `_destruir_copia_vehiculo` (renombrada
  a `_destruir_vehiculo_completo`) de `Viaje.php` a
  `FuncionesAuxiliares.php`, para que `Vehiculo.php` y
  `Empresa.php` las puedan usar sin depender de
  `Viaje.php`. Detectados por el detector ampliado de
  fugas (`miscelaneas/detectar_fugas_eliminar.php`).
- **v74x**: Fase 2, séptimo y octavo flujo arreglados:
  `seleccionar_asiento_micro` (destruye los asientos-en-venta
  viejos al cambiar de micro a mitad de selección, cuando
  `limpiar_lista = true`) y `deseleccionar_asiento_micro`
  (destruye el asiento-en-venta del asiento que se
  deselecciona, que antes quedaba huérfano al filtrarse
  fuera de la lista). Nuevo helper
  `_destruir_asiento_en_venta` en `Venta.php`, reutilizado
  por `_destruir_venta_actual` y por los dos flujos de
  `ViajeAsientos.php`.
- **v74w**: Fase 2, sexto flujo arreglado:
  `confirmar_venta_actual`. Antes desenlazaba la venta
  actual de la terminal pero no destruía su subárbol,
  dejando ~5 nodos huérfanos por venta confirmada (nodo
  venta_actual, cabeza de asientos-en-venta, cada
  asiento-en-venta, y los campos viaje y micro). Nuevo
  helper `_destruir_venta_actual` en `Venta.php`. Bug
  detectado por la prueba espejo
  `cancelar_venta_limpia_nodos` del plugin: crear la
  venta incrementaba el contador de huérfanos en 5.
- **v74v**: Fase 2, quinto flujo arreglado:
  `cancelar_venta`. Antes dejaba huérfanos los asientos-
  en-venta (el `eliminar_hmi` no aplicaba a la lista
  simple), los campos de cada cupón, los campos del nodo
  venta y el sub-nodo `opciones_cobro` completo (~20-36
  nodos por venta cancelada). Ahora los destruye.
  `_destruir_campos_simples` se mueve de `Viaje.php` a
  `FuncionesAuxiliares.php` para que `Venta.php` la use
  sin depender de `Viaje.php`.
- **v74u**: Fase 2, tercer y cuarto flujo arreglados.
  `eliminar_terminal_autorizada` ahora destruye el
  TerminalViaje (con sus campos) en lugar de dejarlo
  huérfano. `_guardar_paradas_intermedias` ahora destruye
  las paradas viejas que no se reutilizan al editar el
  viaje. Ambos reutilizan helpers `_destruir_*` de v74r.
- **v74t**: fix del orden de destrucción en los helpers
  `_destruir_*`. Los helpers no desenlazaban al hijo del
  padre antes de destruirlo, lo que dejaba 2 nodos
  huérfanos por micro (las cabezas de las listas
  circulares de asientos de cada piso). Corregido el
  orden en `_destruir_lista_circular_asientos`,
  `_destruir_copia_vehiculo` y `_destruir_micro`:
  siempre desenlazar antes de destruir. También se
  desenlaza el `siguiente` de TODOS los asientos, no
  solo el del último.
- **v74s**: Fase 2, segundo flujo arreglado.
  `eliminar_micro_de_viaje` ahora destruye el micro
  completo (copia de vehículo, pisos, asientos, campos)
  en lugar de solo desenlazarlo del contenedor del viaje.
  Reutiliza `_destruir_micro` de `Viaje.php` (agregada en
  v74r). Libera ~100 nodos por micro.
- **v74r**: Fase 2 del plan de optimización del grafo,
  primer flujo arreglado. `eliminar_viaje` ahora destruye
  el subárbol completo del viaje (micros con copias de
  vehículo y asientos, TerminalViaje, paradas, DJs,
  opciones avanzadas) en lugar de dejarlo huérfano.
  Nuevos helpers `_destruir_*` en `Viaje.php`. Se agrega
  también el pendiente de los formularios embebidos
  muertos a §8.5.
- **v74q**: solo documentación. Se agregaron dos pendientes
  al backlog (§8.5): cerrar todos los modales al cerrar
  sesión (prioridad media) y convertir en modal la carga de
  empresas y micros (prioridad media). El prompt del
  framework ganó la sección 11 "Limitaciones conocidas"
  (carga parcial, fuga de nodos, iteradores persistentes
  subutilizados). El prompt del sistema de scripts ganó
  tres aprendizajes (15-17).
- **v74p**: pestaña "Grafo" (Fase 1 del plan de optimización
  del grafo). Visible solo para admin y soporte. Vista de solo
  lectura: totales, alcanzables vs huérfanos, top de
  referencias, tabla filtrable, y modal de detalle por nodo.
  Backend: 3 comandos nuevos en el `Controlador`
  (`grafo:resumen`, `grafo:listar`, `grafo:nodo`) registrados
  desde `registrar_comandos_grafo()`. Los comandos usan el
  token interno sin exponerlo; se ejecutan de a uno (sin
  motor). Módulo `grafo` en el enrutador con chequeo
  admin/soporte. Frontend: `Aplicacion/grafo.js` nuevo y
  nueva sección en `aplicacion_GET.html`.
- **v74o**: botón "Limpiar pasajeros de prueba" en la pestaña
  Pasajeros/Clientes. Nueva función
  `limpiar_pasajeros_de_prueba($nombre_dueno)` en
  `Pasajero.php` y subacción `pasajeros/limpiar_prueba` en el
  enrutador. Criterio: email termina en `@test.local`.
  Conserva los pasajeros con referencias entrantes (ventas
  o reservas). También se agregó: `index.php` establece
  `Entorno::MODO_PRUEBAS` o `MODO_PRODUCCION` según
  `Conf::LOCAL` e inyecta `window.entorno_es_pruebas` en el
  HTML; nueva subacción `entorno/info`; los botones de
  limpieza (viajes y pasajeros) ahora aparecen solo si el
  admin está en modo pruebas.
- **v74n**: botón "Limpiar viajes de prueba" en la pestaña
  Viajes (solo admin). Nueva función
  `limpiar_viajes_de_prueba($nombre_dueno)` en `Viaje.php` y
  subacción `viajes/limpiar_prueba` en el enrutador.
  Conserva el viaje principal "Peregrinación a la Visita
  del Papa León XIV a Luján" (por nombre visible) y los
  viajes que no tengan prefijo de prueba. No elimina
  viajes con ventas. Motivo: las pruebas automáticas del
  plugin acumulan viajes (20 con el grafo actual) que
  ralentizan los listados: `formatear_viaje` recorre todas
  las ventas del dueño por cada viaje, así que el costo de
  `cargar_viajes` escala con V × W.
- **v74m**: eliminado el respaldo JSON automático de
  `guardar_ambos`. Motivo: el `json_encode` de todo el
  grafo se volvió el cuello de botella del guardado cuando
  el grafo creció (3 terminales, varios vehículos, ventas,
  cupones). Cada operación tardaba segundos, y eso rompía
  los timeouts de las pruebas del plugin. Ahora
  `guardar_ambos` solo guarda SQL. La implementación
  `PerdurarSuperestructuraStringJSON` sigue disponible en
  el framework. El respaldo en formatos alternativos
  (JSON, XML) pasa a ser una acción manual del admin, a
  implementar en el rediseño del panel.
- **v74k**: fixes de validación en el alta de micro.
  `agregar_micro_a_viaje` (en `ViajeMicros.php`) rechaza
  vehículos sin asientos configurados y vehículos ya
  agregados al mismo viaje (comparación case-insensitive
  con `strcasecmp`). El nombre del micro se calcula con
  `max(existentes) + 1` en vez de `count + 1`, para evitar
  colisiones cuando se borra un micro del medio; y se
  chequea el resultado de `_adyacente_en`. En el frontend
  (`viajes-micros.js`), los vehículos sin asientos
  aparecen deshabilitados en el select con sufijo
  "— Sin asientos configurados"; el botón Confirmar
  también valida que no se haya elegido uno disabled.
- **v74j**: modo prueba para alertas críticas. Nuevo helper
  `_mostrar_alerta_critica()` en `aplicacion.js`: solo
  dispara `alert()` si `window.__iteradores_modo_prueba`
  NO está en `true`. Los dos `alert("Código de acceso: ...")`
  (alta y edición de usuarios/terminales) usan el helper.
  El plugin `iteradoresJS/` activa el modo prueba antes de
  ejecutar flujos que disparan el alert, para no bloquear
  el page context durante las pruebas.
- **v74h**: cierre de auditoría de pendientes. Fix del
  autocompletado por DNI cuando el usuario es terminal y no
  hay viaje seleccionado (modal de alta de pasajero desde
  la pestaña Clientes): el dueño se resuelve desde
  `usuario_actual.dueno` como fallback. Bump de `?v=` de
  `ventas.js` en `aplicacion_GET.html` (estaba en `.73x`).
  Correcciones al prompt: rehash automático y limpieza de
  migraciones ya estaban implementados;
  `boton_reiniciar_numeracion` y `ver_compra_asiento`
  también; el autocompletado por DNI desde Clientes ya
  funciona; `migrar_pasajeros.php` ya no existe;
  `GuardarAmbos.php` fue eliminado en v73k.
- **v74g**: solo documentación. Se registran los bugs del
  piloto detectados por las pruebas automáticas del plugin
  (`iteradoresJS/`): v74d (refresco del croquis tras cancelar
  venta), v74e (condición de carrera entre el polling de
  asientos y el clic), v74f (modal del viaje abierto al
  cambiar de pestaña). Se aclara que el plugin es un
  proyecto independiente en `iteradoresJS/` con su propio
  prompt en `iteradoresJS/prompts/prompt_plugin_piloto.md`.
- **v74f**: cerrar el modal del viaje al cambiar de pestaña.
  Si el usuario o una prueba automática cambia de pestaña con
  el modal del detalle del viaje abierto, `ocultar_detalle_viaje`
  mataba el polling pero dejaba el modal con el croquis
  congelado en pantalla con datos viejos. Fix: en
  `activar_pestana`, si la pestaña destino no es "viajes" y
  hay un modal con `#lista_micros_viaje`, cerrarlo antes de
  ocultar el detalle. Detectado por las pruebas del plugin.
- **v74e**: fix de condición de carrera entre el polling de
  asientos y el clic. Si el fetch del polling estaba en vuelo
  cuando se iniciaba una operación de asiento, el polling
  pisaba el estado nuevo con el viejo. El asiento se veía
  seleccionado y se deseleccionaba solo. Fix: descartar la
  respuesta del polling si `operacion_asiento_en_curso`.
  Detectado por las pruebas del plugin.
- **v74d**: fix de refresco del croquis tras cancelar venta.
  Al cancelar, el backend liberaba los asientos pero el
  frontend seguía mostrando el croquis viejo hasta el próximo
  polling (`SYNC_INTERVALO_MS`, hasta 15s, pausado si hubo
  inactividad). Ahora `cancelar_venta` captura el micro y el
  viaje abiertos antes de cerrar el modal, y después del
  éxito fuerza un fetch a `viajes/estado_asientos` para
  actualizar `estados_asientos_actuales`. Detectado por las
  pruebas automáticas del plugin.
- **v74c**: solo documentación. Se formalizó el arranque del
  proyecto plugin (segundo piloto). Decisiones tomadas:
  manifest en la raíz de `iteradoresJS/` y código en
  `Aplicacion/` (opción A), versión `v1.5plugin.0` para el
  plugin, persistencia con `PerdurarSuperestructuraStringIndexedDB`,
  salida en modo consola dentro del service worker (evita los
  caminos que tocan `document`), content script clásico
  (sin imports) comunicado por `chrome.runtime.sendMessage`,
  pruebas declarativas con objeto `{id, nombre, ejecutar(ctx)}`.
  El asistente leyó el framework JS (`Objeto`, `Nodo`,
  `Iterador`, `Controlador`, `Entorno`, `Conf`, persistencia,
  `Comando`). Se aclaró que `MOTOR_MAX_CICLOS` son ciclos
  totales del motor, no comandos por ciclo ni ciclos por
  minuto. El token de seguridad no lo maneja el plugin:
  todo pasa por `Controlador.ejecutar_prueba(cb)`.
- **v74a**: fix del retroactivo de opciones de cobro. En v74,
  `_aplicar_retroactivo_a_ventas_del_viaje` y
  `_aplicar_retroactivo_a_ventas_de_terminal` leían la config
  nueva con `_config_pago_resuelta_para_venta`, que devuelve
  el `opciones_cobro` congelado de la venta. Resultado: si la
  venta ya tenía `opciones_cobro`, el retroactivo no hacía
  nada (los `permite_*` no cambiaban). Fix: resolver con
  `_config_pago_resuelta_para_viaje_terminal`, que mira el
  viaje + override del TerminalViaje en vivo, ignorando el
  `opciones_cobro` de la venta. El flujo de migración de
  ventas viejas sin `opciones_cobro` no estaba afectado
  (resolvía en vivo, que post-save ya devolvía la config
  nueva). Solo backend.

---
