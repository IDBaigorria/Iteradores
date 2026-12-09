<?php
/**
 * Aplicador — Recorte del prompt_seguridad.md.
 *
 * Tres rondas en un script:
 *  - R1: extraer bugs resueltos (§8.1, §8.2, §8.6, §8.7, §8.10) y
 *        lecciones de método (§5.11, §5.12) a
 *        prompts/prompt_historial_seguridad.md. Reemplazar cada uno
 *        por una referencia corta.
 *  - R2: comprimir §8.11-8.13 en "### 8.11 Seguridad server-side
 *        (v84a-g)".
 *  - R3: comprimir §8.5, ajustar §8.8, reescribir §9, actualizar
 *        header.
 *
 * Uso (raíz del proyecto): php aplicar_cambios.php
 */

$modo_estricto = true;
$raiz_proyecto = __DIR__;
$version_nueva = '1.5piloto.84w';
$htmls_a_bumpear = [];

// ============================================================
// Pre-procesamiento de prompt_seguridad.md
// ============================================================

$ruta_seg = $raiz_proyecto . '/prompts/prompt_seguridad.md';
if (!file_exists($ruta_seg)) { echo "[FALLO] No se encontró prompts/prompt_seguridad.md\n"; exit(1); }
$texto_original = file_get_contents($ruta_seg);
if ($texto_original === false) { echo "[FALLO] No se pudo leer prompts/prompt_seguridad.md\n"; exit(1); }
$tamano_antes = strlen($texto_original);
$eol_seg = (strpos($texto_original, "\r\n") !== false) ? "\r\n" : "\n";
$texto = str_replace("\r\n", "\n", $texto_original);

function ubicar(string $texto, string $marca, string $desc): int {
    $pos = strpos($texto, $marca);
    if ($pos === false) {
        echo "[FALLO] No se encontró marcador: $desc\n";
        echo "        Buscado: " . substr($marca, 0, 100) . "\n";
        exit(1);
    }
    return $pos;
}

$m_header_ini = ubicar($texto, '**Estado al cierre de v1.5piloto.81m:**', 'header');
$m_header_fin = strpos($texto, "\n---\n", $m_header_ini);
if ($m_header_fin === false) { echo "[FALLO] No se encontró '---' después del header.\n"; exit(1); }
$m_header_fin += strlen("\n---\n");

$m_512 = ubicar($texto, '### 5.12 Helpers con contexto implícito', '§5.12');
$m_6   = ubicar($texto, '## 6. ANTI-PATRONES', '§6');

$m_81  = ubicar($texto, '### 8.1 Bug del viaje viejo', '§8.1');
$m_82  = ubicar($texto, '### 8.2 Nodos compartidos entre contextos', '§8.2');
$m_83  = ubicar($texto, '### 8.3 Regla de borrado de aristas', '§8.3');
$m_85  = ubicar($texto, '### 8.5 Espejo JS', '§8.5');
$m_86  = ubicar($texto, '### 8.6 Helpers que iteran', '§8.6');
$m_87  = ubicar($texto, '### 8.7 Módulos menores', '§8.7');
$m_88  = ubicar($texto, '### 8.8 Contexto del solicitante', '§8.8');
$m_89  = ubicar($texto, '### 8.9 Carga parcial', '§8.9');
$m_810 = ubicar($texto, '### 8.10 Persistencia silenciosa', '§8.10');
$m_811 = ubicar($texto, '### 8.11 Sesión PHP', '§8.11');
$m_9   = ubicar($texto, '## 9. PRÓXIMOS PASOS', '§9');
$m_10  = ubicar($texto, '## 10. CHECKLIST', '§10');

if (!($m_header_ini < $m_header_fin
    && $m_header_fin < $m_512
    && $m_512 < $m_6
    && $m_6 < $m_81
    && $m_81 < $m_82
    && $m_82 < $m_83
    && $m_83 < $m_85
    && $m_85 < $m_86
    && $m_86 < $m_87
    && $m_87 < $m_88
    && $m_88 < $m_89
    && $m_89 < $m_810
    && $m_810 < $m_811
    && $m_811 < $m_9
    && $m_9 < $m_10)) {
    echo "[FALLO] Los marcadores están desordenados. Revisar el archivo.\n";
    exit(1);
}

$bloque_512 = substr($texto, $m_512, $m_6 - $m_512);
$bloque_81  = substr($texto, $m_81, $m_82 - $m_81);
$bloque_82  = substr($texto, $m_82, $m_83 - $m_82);
$bloque_86  = substr($texto, $m_86, $m_87 - $m_86);
$bloque_87  = substr($texto, $m_87, $m_88 - $m_87);
$bloque_810 = substr($texto, $m_810, $m_811 - $m_810);

// Normalizar headers del bloque 5.12+5.11 para el historial
$bloque_512_hist = str_replace(
    ['### 5.12 Helpers con contexto implícito', '### 5.11 Lecciones de método'],
    ['### Helpers con contexto implícito', '### Lecciones de método'],
    $bloque_512
);

$historial = "# Historial de seguridad del piloto\n\n"
    . "> Este archivo contiene el historial de bugs resueltos y lecciones\n"
    . "> de método del modelo de seguridad por topología. Se extrajo de\n"
    . "> `prompts/prompt_seguridad.md` en la tanda v1.5piloto.84w.\n"
    . ">\n"
    . "> **Regla:** cuando una tanda cierre un bug de seguridad o documente\n"
    . "> una lección de método, la entrada se agrega **acá**, no en\n"
    . "> `prompt_seguridad.md`. El prompt principal solo lleva referencias\n"
    . "> cortas a este archivo.\n"
    . ">\n"
    . "> Las reglas vigentes, anti-patrones, patrones y checklist siguen\n"
    . "> viviendo en `prompt_seguridad.md`.\n"
    . ">\n"
    . "> Última actualización: v1.5piloto.84w.\n\n"
    . "---\n\n"
    . "## 1. Bug del viaje viejo (resuelto v78v)\n\n"
    . $bloque_81 . "\n"
    . "## 2. Nodos compartidos entre contextos (resuelto v79a)\n\n"
    . $bloque_82 . "\n"
    . "## 6. Helpers que iteran sobre todos los dueños (cerrado v81l)\n\n"
    . $bloque_86 . "\n"
    . "## 7. Módulos menores sin contexto (cerrado v81h)\n\n"
    . $bloque_87 . "\n"
    . "## 10. Persistencia silenciosa en hostings compartidos (resuelto v82d)\n\n"
    . $bloque_810 . "\n"
    . "## 11. Lecciones de método\n\n"
    . $bloque_512_hist;

$nuevo_header = "**Estado al cierre de v1.5piloto.84v:**\n\n"
    . "- La topología es la única fuente de verdad de la seguridad. Los\n"
    . "  chequeos por código (nivel, dueño asignado) siguen existiendo\n"
    . "  como respaldo, pero la garantía fuerte viene del grafo.\n"
    . "- Los bugs estructurales del framework (§1.5, §1.5.7, §1.5.8,\n"
    . "  §1.5.10, §1.5.15, §1.5.16) están resueltos. Ver\n"
    . "  `prompt_historial_seguridad.md`.\n"
    . "- El soft delete coordinado está aplicado en ventas y\n"
    . "  cancelaciones. Rendiciones y liquidaciones solo las crea el\n"
    . "  dueño, no aplica.\n"
    . "- La carga parcial está activa desde v78g. Toda operación POST\n"
    . "  con `nombre_solicitante` carga parcial con `[us_<sol>]`.\n"
    . "  Excepciones puntuales documentadas en `_contextos_para_operacion`.\n"
    . "- B3.3c cerrado en v81l. Ver historial §6.\n"
    . "- El espejo JS del framework está alineado a V1.5i.8c\n"
    . "  (V1.5plugin.7b).\n"
    . "- Seguridad server-side activa: sesión PHP (v84a), impresión\n"
    . "  cerrada (v84b-d), chequeo de token TTL 30s y pre-escritura\n"
    . "  (v84e-g). Ver §8.11.\n\n"
    . "---\n\n";

$nuevo_811 = "### 8.11 Seguridad server-side (v84a-g)\n\n"
    . "La seguridad server-side se construyó en tres capas consecutivas\n"
    . "durante v84a-v84g. Detalle completo en `prompts/plan_actual.md`\n"
    . "§8.3-8.5.\n\n"
    . "**Capa 1 — Sesión PHP (v84a).** La identidad vive en\n"
    . "`\$_SESSION[prefijo . 'usuario']`, no en `localStorage` del cliente.\n"
    . "Helpers en `Sesion.php`: `guardar_sesion_php`, `usuario_sesion_actual`,\n"
    . "`limpiar_sesion_php`, `token_sesion_actual`. El cierre remoto\n"
    . "(dueño cierra terminal) borra el nodo `sesiones/<token>` del grafo\n"
    . "pero NO toca `\$_SESSION` del que cierra.\n\n"
    . "**Capa 2 — Impresión cerrada (v84b-d).** Las URLs\n"
    . "`?imprimir=1&tipo=...` corren `_puede_imprimir(\$usuario, \$tipo, \$get)`\n"
    . "antes de cargar el grafo. Sin sesión → 403. Sin permiso → 403.\n"
    . "`dueno` se infiere de la sesión si no viene. `informe_ventas`\n"
    . "restringe `tipo_ventas` + `nombre` según rol.\n\n"
    . "**Capa 3 — POST server-side + token (v84e-g).**\n"
    . "- `nombre_solicitante` se toma de `\$_SESSION`, no del POST\n"
    . "  (v84e). Pre-check 401 en `index.php` antes de cargar el grafo.\n"
    . "- Chequeo de token con TTL 30s para acciones no públicas y no\n"
    . "  polling (v84f). El polling `viajes/estado_asientos` no dispara\n"
    . "  chequeo: usuario inactivo con la app abierta = 0 hits extra.\n"
    . "- Chequeo pre-escritura: acciones de escritura verifican el token\n"
    . "  SIEMPRE (v84g). `guardar_ambos` también chequea (defensa en\n"
    . "  profundidad para comandos y migraciones).\n\n"
    . "**Trade-offs aceptados.** El terminal no se entera del cierre\n"
    . "remoto hasta que recarga la página. Escrituras tienen ventana 0;\n"
    . "lecturas tienen ventana 30s.\n\n"
    . "**Deuda latente.** `informe_ventas` con `tipo_ventas=dueno`\n"
    . "armado a mano por un terminal no está bloqueado en el backend\n"
    . "(la UI no lo manda). Endurecer en próxima iteración.\n\n";

$nuevo_81 = "### 8.1 Bug del viaje viejo — RESUELTO en v78v\n\n"
    . "> Resuelto en v78v (framework 1.5i.8a). Causa raíz: los IDs\n"
    . "> numéricos del framework son efímeros; el guardado parcial\n"
    . "> mapeaba \"ID del framework\" con \"fila de la DB\" entre requests.\n"
    . "> Solución: `id_fila` AUTO_INCREMENT como identidad estable.\n"
    . "> Detalle completo en `prompts/prompt_historial_seguridad.md` §1.\n\n";

$nuevo_82 = "### 8.2 Nodos compartidos entre contextos — RESUELTO\n\n"
    . "> Resuelto para ventas (v78w-v78z) y cancelaciones (v79a).\n"
    . "> Solución: soft delete coordinado con autoenlace `cancelada`\n"
    . "> y conservación de `hmi`/`hd`/`p` del árbol del dueño. Ver §5.6.\n"
    . "> Detalle completo en `prompts/prompt_historial_seguridad.md` §2.\n\n";

$nuevo_85 = "### 8.5 Espejo JS\n\n"
    . "Alineado a V1.5i.8c en V1.5plugin.7b. Implementa el mismo esquema\n"
    . "`id_fila` + `id_especial` + mapa estático, y la misma propagación\n"
    . "de máscaras a nodos nuevos. Al abrir la extensión tras el bump,\n"
    . "IndexedDB hace upgrade a v2 y borra los almacenes viejos (la\n"
    . "fuente real es MySQL del piloto).\n\n";

$nuevo_86 = "### 8.6 Helpers que iteran sobre todos los dueños (B3.3c)\n\n"
    . "> Cerrado en v81l. Las 3 funciones pendientes (`obtener_cancelacion_por_id`,\n"
    . "> `obtener_pasajero_por_dni`, `_buscar_venta_por_id` fallback)\n"
    . "> quedaron resueltas con el patrón `?string \$nombre_dueno`. Con eso\n"
    . "> la Fase B del modelo topológico quedó completa.\n"
    . "> Detalle completo en `prompts/prompt_historial_seguridad.md` §6.\n\n";

$nuevo_87 = "### 8.7 Módulos menores sin contexto — CERRADO en v81h\n\n"
    . "> Los cuatro módulos (Empresa, Vehiculo, Liquidacion, Rendicion)\n"
    . "> están adaptados al patrón `us_<dueño>`. Detalle en\n"
    . "> `prompts/prompt_historial_seguridad.md` §7.\n\n";

$nuevo_88 = "### 8.8 Contexto del solicitante\n\n"
    . "El `nombre_solicitante` se manda por POST y se usa para determinar\n"
    . "los contextos de carga. Un cliente malicioso podría mandar otro\n"
    . "nombre para cargar el subgrafo de otro usuario.\n\n"
    . "**Mitigación (v84e):** el enrutador toma `nombre_solicitante` de\n"
    . "`\$_SESSION`, no del POST (para acciones no públicas). Pre-check\n"
    . "401 en `index.php`. Chequeo de permisos con `_verificar_permiso_dueno`.\n\n"
    . "**Deuda:** `informe_ventas` con `tipo_ventas=dueno` armado a mano\n"
    . "por un terminal. Ver §8.11.\n\n";

$nuevo_810 = "### 8.10 Persistencia silenciosa en hostings compartidos\n\n"
    . "> Resuelto en la saga C.6-C.10 (framework 1.5i.8d-f). Causa raíz\n"
    . "> múltiple: `CREATE TEMPORARY TABLE` no permitida, `mysqli_report`\n"
    . "> strict en PHP 8.4, rate limit de conexiones, y `cancelar_venta`\n"
    . "> no chequeaba `guardar_ambos`. Fixes: singleton de conexión,\n"
    . "> `mysqli_report(OFF)`, `SELECT 1` en lugar de `ping()`,\n"
    . "> `IN (...)` directo en lugar de TEMPORARY TABLE.\n"
    . "> Detalle completo en `prompts/prompt_historial_seguridad.md` §10.\n\n";

$nuevo_9 = "## 9. PRÓXIMOS PASOS\n\n"
    . "El patrón de soft delete coordinado + buzón diferido está aplicado\n"
    . "en **ventas** y **cancelaciones**. Rendiciones y liquidaciones no\n"
    . "aplican (solo las crea el dueño). Si aparece un árbol nuevo donde\n"
    . "un terminal pueda agregar nodos a un contenedor alcanzable desde\n"
    . "ambos contextos, aplicar el patrón de §5.8 (buzón) + §5.6 (soft\n"
    . "delete). Ver §5.9 para la regla de detección.\n\n";

$reemplazos = [
    [$m_header_ini, $m_header_fin, $nuevo_header],
    [$m_512, $m_6, ''],
    [$m_81, $m_82, $nuevo_81],
    [$m_82, $m_83, $nuevo_82],
    [$m_85, $m_86, $nuevo_85],
    [$m_86, $m_87, $nuevo_86],
    [$m_87, $m_88, $nuevo_87],
    [$m_88, $m_89, $nuevo_88],
    [$m_810, $m_811, $nuevo_810],
    [$m_811, $m_9, $nuevo_811],
    [$m_9, $m_10, $nuevo_9],
];

usort($reemplazos, function($a, $b) { return $b[0] - $a[0]; });

$nuevo_prompt = $texto;
foreach ($reemplazos as $r) {
    $nuevo_prompt = substr($nuevo_prompt, 0, $r[0]) . $r[2] . substr($nuevo_prompt, $r[1]);
}

$nuevo_prompt_final = ($eol_seg === "\n") ? $nuevo_prompt : str_replace("\n", "\r\n", $nuevo_prompt);
$tamano_despues = strlen($nuevo_prompt_final);
$tamano_historial = strlen($historial);

// ============================================================
// Cambios a aplicar
// ============================================================

$cambios = [
    [
        'tipo' => 'crear',
        'archivo' => 'prompts/prompt_historial_seguridad.md',
        'descripcion' => 'Historial de seguridad (bugs resueltos + lecciones)',
        'contenido' => explode("\n", $historial),
    ],
    [
        'tipo' => 'reemplazar',
        'archivo' => 'prompts/plan_actual.md',
        'descripcion' => 'Plan actual: nota del recorte de seguridad',
        'buscar' => [
            '- `prompt_sistema_scripts_v2.md` §3 actualizado: los dos historiales y `prompt_seguridad.md` agregados a "cuándo se actualiza cada prompt" (v84v).',
        ],
        'reemplazar' => [
            '- `prompt_sistema_scripts_v2.md` §3 actualizado: los dos historiales y `prompt_seguridad.md` agregados a "cuándo se actualiza cada prompt" (v84v).',
            '- `prompt_seguridad.md` recortado: bugs resueltos y lecciones movidos a `prompts/prompt_historial_seguridad.md`; §8.11-8.13 comprimidos en "Seguridad server-side"; header actualizado a v84v (v84w).',
        ],
    ],
];

// ============================================================
// Runner v2
// ============================================================

echo "\n=== Aplicador ===\n\n";

function detectar_eol(string $c): string { return (strpos($c, "\r\n") !== false) ? "\r\n" : "\n"; }
function normalizar_a_unix(string $c): string { return str_replace("\r\n", "\n", $c); }
function normalizar_a_original(string $c, string $e): string { return $e === "\n" ? $c : str_replace("\n", "\r\n", $c); }
function contar_ocurrencias(string $c, string $b): int {
    if ($b === '') return 0;
    $n = 0; $o = 0;
    while (($p = strpos($c, $b, $o)) !== false) { $n++; $o = $p + strlen($b); }
    return $n;
}

if (!isset($htmls_a_bumpear) || !is_array($htmls_a_bumpear)) { $htmls_a_bumpear = ['aplicacion_GET.html']; }
if (!isset($version_nueva)) $version_nueva = '';
$version_nueva = trim((string)$version_nueva);
$bumpear = ($version_nueva !== '');

$creaciones = []; $eliminaciones = []; $reemplazos_por_archivo = [];

foreach ($cambios as $cambio) {
    $tipo = $cambio['tipo'] ?? 'reemplazar';
    if ($tipo === 'crear') { $creaciones[] = $cambio; continue; }
    if ($tipo === 'eliminar') { $eliminaciones[] = $cambio; continue; }
    if (!isset($cambio['archivo']) || !isset($cambio['buscar']) || !isset($cambio['reemplazar'])) {
        echo "[FALLO] Cambio mal formado.\n"; exit(1);
    }
    $reemplazos_por_archivo[$cambio['archivo']][] = $cambio;
}

$total_reemplazos = 0;
foreach ($reemplazos_por_archivo as $l) $total_reemplazos += count($l);
echo "[INFO] " . count($reemplazos_por_archivo) . " archivo(s) a reemplazar, "
    . count($creaciones) . " a crear, " . count($eliminaciones) . " a eliminar.\n\n";

$archivos_a_escribir = [];
$bloques_ok = 0;
$bloques_fallidos = [];

foreach ($reemplazos_por_archivo as $archivo_rel => $lista) {
    $ruta_abs = $raiz_proyecto . '/' . $archivo_rel;
    if (!file_exists($ruta_abs)) { $bloques_fallidos[] = "Archivo no encontrado: $archivo_rel"; continue; }
    $contenido_original = file_get_contents($ruta_abs);
    if ($contenido_original === false) { $bloques_fallidos[] = "No se pudo leer: $archivo_rel"; continue; }
    $eol = detectar_eol($contenido_original);
    $contenido = normalizar_a_unix($contenido_original);
    $contenido_antes = $contenido;
    $hubo_error = false;
    foreach ($lista as $cambio) {
        $buscar_str = implode("\n", $cambio['buscar']);
        $reemplazar_str = implode("\n", $cambio['reemplazar']);
        $n = contar_ocurrencias($contenido, $buscar_str);
        if ($n === 0) { $bloques_fallidos[] = "$archivo_rel: no encontrado - {$cambio['descripcion']}"; $hubo_error = true; continue; }
        if ($n > 1) { $bloques_fallidos[] = "$archivo_rel: ambiguo ($n) - {$cambio['descripcion']}"; $hubo_error = true; continue; }
        $contenido = str_replace($buscar_str, $reemplazar_str, $contenido);
        $bloques_ok++;
    }
    if (!$hubo_error && $contenido !== $contenido_antes) {
        $archivos_a_escribir[$ruta_abs] = [$contenido, $eol];
    }
}

if ($modo_estricto && !empty($bloques_fallidos)) {
    echo "=== ABORTADO ===\n";
    foreach ($bloques_fallidos as $f) echo "  [FALLO] $f\n";
    exit(1);
}

// Agregar prompt_seguridad.md a la cola (con el contenido recortado)
$archivos_a_escribir[$ruta_seg] = [normalizar_a_unix($nuevo_prompt_final), $eol_seg];

$archivos_escritos = 0;
foreach ($archivos_a_escribir as $ruta_abs => $info) {
    list($contenido_unix, $eol) = $info;
    $contenido_final = normalizar_a_original($contenido_unix, $eol);
    if (file_put_contents($ruta_abs, $contenido_final) === false) {
        echo "[FALLO] No se pudo escribir: " . substr($ruta_abs, strlen($raiz_proyecto) + 1) . "\n";
        continue;
    }
    $archivos_escritos++;
    echo "[OK] " . substr($ruta_abs, strlen($raiz_proyecto) + 1) . "\n";
}

foreach ($creaciones as $creacion) {
    $ruta_abs = $raiz_proyecto . '/' . $creacion['archivo'];
    $dir_destino = dirname($ruta_abs);
    if (!is_dir($dir_destino)) mkdir($dir_destino, 0777, true);
    $contenido_nuevo = implode("\n", $creacion['contenido']);
    $ya_existia = file_exists($ruta_abs);
    if (file_put_contents($ruta_abs, $contenido_nuevo) === false) {
        echo "[FALLO] No se pudo crear: {$creacion['archivo']}\n"; continue;
    }
    $accion = $ya_existia ? 'sobrescrito' : 'creado';
    $kb = round(strlen($contenido_nuevo) / 1024, 1);
    echo "[OK] {$creacion['archivo']} ($accion, {$kb} KB)\n";
}

foreach ($eliminaciones as $elim) {
    $ruta_abs = $raiz_proyecto . '/' . $elim['archivo'];
    if (!file_exists($ruta_abs)) { echo "[INFO] " . $elim['archivo'] . " no existía.\n"; continue; }
    if (unlink($ruta_abs)) echo "[OK] " . $elim['archivo'] . " (eliminado)\n";
    else echo "[FALLO] No se pudo eliminar: " . $elim['archivo'] . "\n";
}

echo "\n=== Resumen ===\n";
echo "Bloques aplicados: $bloques_ok\n";
echo "Archivos escritos: $archivos_escritos\n";
echo "Prompt seguridad:  " . round($tamano_antes / 1024, 1) . " KB -> " . round($tamano_despues / 1024, 1) . " KB ("
    . round(100 * (1 - $tamano_despues / max($tamano_antes, 1)), 1) . "% menos)\n";
echo "Historial nuevo:   " . round($tamano_historial / 1024, 1) . " KB\n";
if (!empty($bloques_fallidos)) {
    echo "Fallos: " . count($bloques_fallidos) . "\n";
    foreach ($bloques_fallidos as $f) echo "  - $f\n";
}
echo "\nListo.\n";