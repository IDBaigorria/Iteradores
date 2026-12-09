<?php
/**
 * Aplicador — Ronda 2 del recorte del prompt del piloto.
 *
 * Reemplaza §8 (estado actual), §11 (archivos), §12 (discusión
 * congelada) y §13 (cierre) del prompt_piloto.md por versiones
 * cortas. Preserva §8.6.1 (criterios de eliminación) completo.
 *
 * §8 se reconstruye como "CRITERIOS DE ELIMINACIÓN" (intro corta
 * + §8.6.1 renumerado a "### Criterios de eliminación").
 *
 * §9 (patrones de código), §10 (contexto sobre el usuario) y
 * §8.6.1 (criterios de eliminación) quedan intactos.
 *
 * Uso (raíz del proyecto): php aplicar_cambios.php
 */

$modo_estricto = true;
$raiz_proyecto = __DIR__;
$version_nueva = '1.5piloto.84u';
$htmls_a_bumpear = [];

// ============================================================
// Pre-procesamiento: computar el nuevo prompt_piloto.md
// ============================================================

$ruta_piloto = $raiz_proyecto . '/prompts/prompt_piloto.md';
if (!file_exists($ruta_piloto)) {
    echo "[FALLO] No se encontró prompts/prompt_piloto.md\n";
    exit(1);
}
$texto_piloto = file_get_contents($ruta_piloto);
if ($texto_piloto === false) {
    echo "[FALLO] No se pudo leer prompts/prompt_piloto.md\n";
    exit(1);
}
$tamano_antes = strlen($texto_piloto);
$eol_piloto = (strpos($texto_piloto, "\r\n") !== false) ? "\r\n" : "\n";
$texto = str_replace("\r\n", "\n", $texto_piloto);

function localizar(string $texto, string $marca, string $descripcion): int {
    $pos = strpos($texto, $marca);
    if ($pos === false) {
        echo "[FALLO] No se encontró el marcador de $descripcion.\n";
        echo "        Buscado: " . str_replace("\n", "\\n", $marca) . "\n";
        exit(1);
    }
    return $pos;
}

$pos_8  = localizar($texto, "## 8. ESTADO ACTUAL Y PRÓXIMOS PASOS\n", "§8 (inicio)");
$pos_9  = localizar($texto, "## 9. PATRONES DE CÓDIGO DEL PILOTO\n", "§9 (inicio)");
$pos_11 = localizar($texto, "## 11. ARCHIVOS QUE EL USUARIO PUEDE PASAR\n", "§11 (inicio)");
$pos_12 = localizar($texto, "## 12. DISCUSIÓN ACTUAL (CONGELADA)\n", "§12 (inicio)");
$pos_13 = localizar($texto, "## 13. CIERRE\n", "§13 (inicio)");

if (!($pos_8 < $pos_9 && $pos_9 < $pos_11 && $pos_11 < $pos_12 && $pos_12 < $pos_13)) {
    echo "[FALLO] Los marcadores están desordenados.\n";
    echo "  pos_8=$pos_8, pos_9=$pos_9, pos_11=$pos_11, pos_12=$pos_12, pos_13=$pos_13\n";
    exit(1);
}

$pos_861 = strpos($texto, "### 8.6.1 Criterios de eliminación\n", $pos_8);
if ($pos_861 === false) {
    echo "[FALLO] No se encontró '### 8.6.1 Criterios de eliminación' dentro de §8.\n";
    exit(1);
}
$pos_87 = strpos($texto, "### 8.7 Plan de contextos y carga parcial\n", $pos_861);
if ($pos_87 === false) {
    echo "[FALLO] No se encontró '### 8.7 Plan de contextos y carga parcial'.\n";
    exit(1);
}
if ($pos_861 >= $pos_87) {
    echo "[FALLO] §8.6.1 y §8.7 están en orden inesperado.\n";
    exit(1);
}

$marca_861 = "### 8.6.1 Criterios de eliminación\n";
$cuerpo_861 = substr($texto, $pos_861 + strlen($marca_861), $pos_87 - $pos_861 - strlen($marca_861));
$cuerpo_861 = rtrim($cuerpo_861) . "\n";

$nuevo_8 = "## 8. CRITERIOS DE ELIMINACIÓN\n\n"
    . "> **Nota (v1.5piloto.84u).** El estado actual del proyecto, el\n"
    . "> plan de optimización del grafo y el plan de contextos ya no\n"
    . "> viven acá. Están en `prompts/plan_actual.md`. Esta sección\n"
    . "> conserva solo los criterios de eliminación, que son un\n"
    . "> documento de diseño estable y no están duplicados ahí.\n\n"
    . "### Criterios de eliminación\n"
    . $cuerpo_861
    . "\n---\n\n";

$nuevo_11 = "## 11. ARCHIVOS QUE EL USUARIO PUEDE PASAR\n\n"
    . "> **Ver §2 (Estructura de archivos) para la lista completa.**\n"
    . ">\n"
    . "> Los archivos del proyecto PHP: backend (`index.php`,\n"
    . "> `aplicacion_POST.php`, `Aplicacion/*.php`), frontend\n"
    . "> (`aplicacion.js`, `Aplicacion/*.js`), CSS, configuración y\n"
    . "> prompts. La lista detallada está en §2.\n"
    . ">\n"
    . "> Los prompts viven en `prompts/`: `prompt_framework_iteradores.md`,\n"
    . "> `prompt_piloto.md`, `prompt_sistema_scripts_v2.md`,\n"
    . "> `prompt_historial_piloto.md`, `prompt_historial_iteradores.md`,\n"
    . "> `plan_actual.md`.\n\n"
    . "---\n\n";

$nuevo_12 = "## 12. DISCUSIÓN ACTUAL\n\n"
    . "> **Sección eliminada en v1.5piloto.84u.**\n"
    . ">\n"
    . "> Estaba congelada desde v1.5piloto.76v y duplicaba\n"
    . "> `plan_actual.md` + el historial. El contenido vigente vive en:\n"
    . ">\n"
    . "> - `prompts/plan_actual.md` — dónde estamos, qué sigue.\n"
    . "> - `prompts/prompt_historial_piloto.md` — changelog histórico.\n\n"
    . "---\n\n";

$nuevo_13 = "## 13. CIERRE\n\n"
    . "Este prompt es autocontenido sobre el piloto. Con esta\n"
    . "información más `prompts/prompt_framework_iteradores.md`,\n"
    . "`prompts/prompt_sistema_scripts_v2.md`, `prompts/plan_actual.md`\n"
    . "y `prompts/prompt_historial_piloto.md` podés retomar el trabajo.\n\n"
    . "**Recordá:**\n\n"
    . "- No escribir código de una. Consensuar el plan primero.\n"
    . "- Pedir los archivos actuales.\n"
    . "- Entregar un `aplicar_cambios.php` completo.\n"
    . "- Bumpear versiones (los CSS no tienen `@version`).\n"
    . "- Documentar cada cambio.\n"
    . "- **Actualizar `prompts/plan_actual.md` al cerrar cada tanda,**\n"
    . "  no este prompt. El prompt del piloto se toca solo cuando\n"
    . "  cambia la estructura del piloto (módulos, roles, archivos,\n"
    . "  estructura de nodos).\n"
    . "- Avisar de riesgos.\n"
    . "- El historial completo vive en `prompts/prompt_historial_piloto.md`.\n\n"
    . "---\n\n"
    . "**FIN DEL PROMPT**\n";

$texto_nuevo = substr($texto, 0, $pos_8);
$texto_nuevo .= $nuevo_8;
$texto_nuevo .= substr($texto, $pos_9, $pos_11 - $pos_9);
$texto_nuevo .= $nuevo_11;
$texto_nuevo .= $nuevo_12;
$texto_nuevo .= $nuevo_13;

$tamano_despues = strlen($texto_nuevo);

// ============================================================
// Cambios a aplicar (plan_actual.md; el prompt se escribe directo)
// ============================================================

$cambios = [
    [
        'tipo' => 'reemplazar',
        'archivo' => 'prompts/plan_actual.md',
        'descripcion' => 'Plan actual: nota de la Ronda 2 del recorte',
        'buscar' => [
            '- Renumeración de asientos (v84h).',
        ],
        'reemplazar' => [
            '- Renumeración de asientos (v84h).',
            '- Prompt del piloto recortado: §8, §11, §12 y §13 simplificados; historial movido a `prompts/prompt_historial_piloto.md` (v84t/84u).',
        ],
    ],
];

// ============================================================
// Runner v2
// ============================================================

echo "=== Aplicador ===\n\n";

function detectar_eol(string $c): string { return (strpos($c, "\r\n") !== false) ? "\r\n" : "\n"; }
function normalizar_a_unix(string $c): string { return str_replace("\r\n", "\n", $c); }
function normalizar_a_original(string $c, string $e): string { return $e === "\n" ? $c : str_replace("\n", "\r\n", $c); }
function contar_ocurrencias(string $c, string $b): int {
    if ($b === '') return 0;
    $n = 0; $o = 0;
    while (($p = strpos($c, $b, $o)) !== false) { $n++; $o = $p + strlen($b); }
    return $n;
}

if (!isset($htmls_a_bumpear) || !is_array($htmls_a_bumpear)) {
    $htmls_a_bumpear = ['aplicacion_GET.html'];
}
if (!isset($version_nueva)) $version_nueva = '';
$version_nueva = trim((string)$version_nueva);
$bumpear = ($version_nueva !== '');

$creaciones = [];
$eliminaciones = [];
$reemplazos_por_archivo = [];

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

// --- Fase 1: aplicar reemplazos ---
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

// Agregar el prompt_piloto.md a la cola de escritura
$archivos_a_escribir[$ruta_piloto] = [$texto_nuevo, $eol_piloto];

// --- Fase 2: bumps automáticos ---
$archivos_bump_php_js = [];
$archivos_bump_js_css = [];
foreach ($archivos_a_escribir as $ruta_abs => $info) {
    $rel = substr($ruta_abs, strlen($raiz_proyecto) + 1);
    $ext = strtolower(pathinfo($ruta_abs, PATHINFO_EXTENSION));
    if ($ext === 'php' || $ext === 'js') $archivos_bump_php_js[] = $rel;
    if ($ext === 'js' || $ext === 'css') $archivos_bump_js_css[] = $rel;
}
foreach ($creaciones as $cr) {
    $ext = strtolower(pathinfo($cr['archivo'], PATHINFO_EXTENSION));
    if ($ext === 'php' || $ext === 'js') $archivos_bump_php_js[] = $cr['archivo'];
    if ($ext === 'js' || $ext === 'css') $archivos_bump_js_css[] = $cr['archivo'];
}

$bumps_atversion = 0;
$bumps_qv = 0;
$bumps_detalle = [];
$info_bumps = [];

if ($bumpear) {
    foreach (array_unique($archivos_bump_php_js) as $archivo_rel) {
        $ruta_abs = $raiz_proyecto . '/' . $archivo_rel;
        if (!file_exists($ruta_abs)) continue;
        if (isset($archivos_a_escribir[$ruta_abs])) {
            list($contenido, $eol) = $archivos_a_escribir[$ruta_abs];
        } else {
            $contenido_original = file_get_contents($ruta_abs);
            $eol = detectar_eol($contenido_original);
            $contenido = normalizar_a_unix($contenido_original);
        }
        $patron = '/(\*\s+@version\s+)(\S+)/';
        $viejo = '';
        $nuevo = preg_replace_callback($patron, function($m) use ($version_nueva, &$viejo) {
            $viejo = $m[2];
            return $m[1] . $version_nueva;
        }, $contenido, 1, $count);
        if ($count === 0) { $info_bumps[] = "$archivo_rel (sin @version)"; continue; }
        if ($viejo === $version_nueva) { continue; }
        $archivos_a_escribir[$ruta_abs] = [normalizar_a_unix($nuevo), $eol];
        $bumps_atversion++;
        $bumps_detalle[] = "$archivo_rel  @version $viejo → $version_nueva";
    }

    foreach ($htmls_a_bumpear as $html_rel) {
        $html_abs = $raiz_proyecto . '/' . $html_rel;
        if (!file_exists($html_abs)) { $info_bumps[] = "$html_rel (no encontrado)"; continue; }
        if (isset($archivos_a_escribir[$html_abs])) {
            list($html, $eol) = $archivos_a_escribir[$html_abs];
        } else {
            $html_orig = file_get_contents($html_abs);
            $eol = detectar_eol($html_orig);
            $html = normalizar_a_unix($html_orig);
        }
        $html_antes = $html;
        foreach (array_unique($archivos_bump_js_css) as $archivo_rel) {
            $base = basename($archivo_rel);
            $base_esc = preg_quote($base, '/');
            $patron = '/(' . $base_esc . '\?v=)([^"\'\s>]+)/';
            $viejo_qv = '';
            $html = preg_replace_callback($patron, function($m) use ($version_nueva, &$viejo_qv) {
                $viejo_qv = $m[2];
                return $m[1] . $version_nueva;
            }, $html, 1, $c_qv);
            if ($c_qv > 0 && $viejo_qv !== $version_nueva) {
                $bumps_qv++;
                $bumps_detalle[] = "$html_rel  $base ?v= $viejo_qv → $version_nueva";
            }
        }
        if ($html !== $html_antes) {
            $archivos_a_escribir[$html_abs] = [normalizar_a_unix($html), $eol];
        }
    }
}

// --- Fase 3: escribir ---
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
    echo "[OK] {$creacion['archivo']} ($accion)\n";
}

foreach ($eliminaciones as $elim) {
    $ruta_abs = $raiz_proyecto . '/' . $elim['archivo'];
    if (!file_exists($ruta_abs)) { echo "[INFO] " . $elim['archivo'] . " no existía.\n"; continue; }
    if (unlink($ruta_abs)) echo "[OK] " . $elim['archivo'] . " (eliminado)\n";
    else echo "[FALLO] No se pudo eliminar: " . $elim['archivo'] . "\n";
}

if ($bumpear && (!empty($bumps_detalle) || !empty($info_bumps))) {
    echo "\n--- Bumps ---\n";
    foreach ($bumps_detalle as $d) echo "[BUMP] $d\n";
    foreach ($info_bumps as $i) echo "[INFO] $i\n";
}

echo "\n=== Resumen ===\n";
echo "Bloques aplicados: $bloques_ok\n";
echo "Archivos escritos: $archivos_escritos\n";
if ($bumpear) {
    echo "Bumps @version:    $bumps_atversion\n";
    echo "Bumps ?v=:         $bumps_qv\n";
}
echo "Prompt piloto:     " . round($tamano_antes / 1024, 1) . " KB -> " . round($tamano_despues / 1024, 1) . " KB ("
    . round(100 * (1 - $tamano_despues / max($tamano_antes, 1)), 1) . "% menos)\n";
if (!empty($bloques_fallidos)) {
    echo "Fallos: " . count($bloques_fallidos) . "\n";
    foreach ($bloques_fallidos as $f) echo "  - $f\n";
}
echo "\nListo.\n";