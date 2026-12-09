<?php
/**
 * Aplicador de cambios automáticos — Piloto PHP.
 *
 * Ronda 1 de 2: extrae el historial (§10) del prompt del framework
 * a un archivo aparte (prompts/prompt_historial_iteradores.md).
 * El prompt principal queda intacto; se reescribe en la ronda 2.
 *
 * Uso:
 *   php aplicar_cambios.php
 *
 * Si PHP no está en el PATH del sistema:
 *   C:\xampp\php\php.exe aplicar_cambios.php
 */

// ============================================================
// Configuración
// ============================================================

$modo_estricto = true;
$raiz_proyecto = __DIR__;
$version_nueva = 'v1.5piloto.84q';

// ============================================================
// Extracción de §10 desde el prompt actual
// ============================================================

$ruta_prompt = $raiz_proyecto . '/prompts/prompt_framework_iteradores.md';
if (!file_exists($ruta_prompt)) {
    echo "[FALLO] No se encontró prompts/prompt_framework_iteradores.md\n";
    exit(1);
}
$texto_prompt = file_get_contents($ruta_prompt);
if ($texto_prompt === false) {
    echo "[FALLO] No se pudo leer prompts/prompt_framework_iteradores.md\n";
    exit(1);
}
$texto_prompt = str_replace("\r\n", "\n", $texto_prompt);

$marca_inicio = "## 10. HISTORIAL DEL FRAMEWORK\n";
$pos_inicio = strpos($texto_prompt, $marca_inicio);
if ($pos_inicio === false) {
    echo "[FALLO] No se encontró '## 10. HISTORIAL DEL FRAMEWORK' en el prompt.\n";
    exit(1);
}
$cuerpo_inicio = $pos_inicio + strlen($marca_inicio);

$marca_fin = "## 12. ESPEJO EN JAVASCRIPT\n";
$pos_fin = strpos($texto_prompt, $marca_fin, $cuerpo_inicio);
if ($pos_fin === false) {
    echo "[FALLO] No se encontró '## 12. ESPEJO EN JAVASCRIPT' después de §10.\n";
    exit(1);
}

$cuerpo = substr($texto_prompt, $cuerpo_inicio, $pos_fin - $cuerpo_inicio);
$cuerpo = rtrim($cuerpo) . "\n";

$cabecera = "# Historial del framework Iteradores\n\n"
    . "> Este archivo contiene el historial completo del framework Iteradores.\n"
    . "> Se extrajo de `prompts/prompt_framework_iteradores.md` §10 en la\n"
    . "> tanda v1.5piloto.84q. El prompt principal solo referencia este\n"
    . "> archivo para mantenerse liviano.\n"
    . ">\n"
    . "> Regla: cada vez que se cierre una tanda que toque el framework, se\n"
    . "> agrega la entrada correspondiente acá. El prompt principal solo\n"
    . "> lleva una referencia a este archivo.\n"
    . ">\n"
    . "> Última actualización: v1.5piloto.84q.\n\n"
    . "---\n\n";

$contenido_final = $cabecera . $cuerpo;
$contenido_historial = explode("\n", $contenido_final);

// ============================================================
// Cambios a aplicar
// ============================================================

$cambios = [
    [
        'tipo' => 'crear',
        'archivo' => 'prompts/prompt_historial_iteradores.md',
        'descripcion' => 'Historial del framework Iteradores (extraído de §10)',
        'contenido' => $contenido_historial,
    ],
];

// ============================================================
// Runner
// ============================================================

echo "=== Aplicador de cambios ===\n\n";

function detectar_eol(string $contenido): string {
    return (strpos($contenido, "\r\n") !== false) ? "\r\n" : "\n";
}
function normalizar_a_unix(string $contenido): string {
    return str_replace("\r\n", "\n", $contenido);
}
function normalizar_a_original(string $contenido, string $eol): string {
    if ($eol === "\n") return $contenido;
    return str_replace("\n", "\r\n", $contenido);
}
function contar_ocurrencias(string $contenido, string $bloque): int {
    if ($bloque === '') return 0;
    $count = 0;
    $offset = 0;
    while (($pos = strpos($contenido, $bloque, $offset)) !== false) {
        $count++;
        $offset = $pos + strlen($bloque);
    }
    return $count;
}

$creaciones = [];
$eliminaciones = [];
$reemplazos_por_archivo = [];

foreach ($cambios as $cambio) {
    $tipo = $cambio['tipo'] ?? 'reemplazar';
    if ($tipo === 'crear') { $creaciones[] = $cambio; continue; }
    if ($tipo === 'eliminar') { $eliminaciones[] = $cambio; continue; }
    if (!isset($cambio['archivo']) || !isset($cambio['buscar']) || !isset($cambio['reemplazar'])) {
        echo "[FALLO] Cambio mal formado (faltan campos).\n";
        exit(1);
    }
    $reemplazos_por_archivo[$cambio['archivo']][] = $cambio;
}

$total_reemplazos = 0;
foreach ($reemplazos_por_archivo as $lista) { $total_reemplazos += count($lista); }

echo "[INFO] " . count($creaciones) . " archivo(s) a crear, "
    . $total_reemplazos . " reemplazo(s) en "
    . count($reemplazos_por_archivo) . " archivo(s), "
    . count($eliminaciones) . " archivo(s) a eliminar.\n\n";

$archivos_a_escribir = [];
$bloques_ok = 0;
$bloques_fallidos = [];

foreach ($reemplazos_por_archivo as $archivo_rel => $lista_cambios) {
    $ruta_abs = $raiz_proyecto . '/' . $archivo_rel;
    if (!file_exists($ruta_abs)) {
        $bloques_fallidos[] = "Archivo no encontrado: $archivo_rel";
        foreach ($lista_cambios as $c) $bloques_fallidos[] = "  - {$c['descripcion']}";
        continue;
    }
    $contenido_original = file_get_contents($ruta_abs);
    if ($contenido_original === false) { $bloques_fallidos[] = "No se pudo leer: $archivo_rel"; continue; }

    $eol = detectar_eol($contenido_original);
    $contenido = normalizar_a_unix($contenido_original);
    $contenido_antes = $contenido;
    $hubo_error = false;

    foreach ($lista_cambios as $cambio) {
        $buscar_str = implode("\n", $cambio['buscar']);
        $reemplazar_str = implode("\n", $cambio['reemplazar']);
        $ocurrencias = contar_ocurrencias($contenido, $buscar_str);
        if ($ocurrencias === 0) {
            $bloques_fallidos[] = "$archivo_rel: bloque no encontrado - {$cambio['descripcion']}";
            $hubo_error = true; continue;
        }
        if ($ocurrencias > 1) {
            $bloques_fallidos[] = "$archivo_rel: bloque ambiguo ($ocurrencias ocurrencias) - {$cambio['descripcion']}";
            $hubo_error = true; continue;
        }
        $contenido = str_replace($buscar_str, $reemplazar_str, $contenido);
        $bloques_ok++;
    }
    if (!$hubo_error && $contenido !== $contenido_antes) {
        $archivos_a_escribir[$ruta_abs] = normalizar_a_original($contenido, $eol);
    }
}

if ($modo_estricto && !empty($bloques_fallidos)) {
    echo "=== ABORTADO ===\n";
    echo "Se detectaron " . count($bloques_fallidos) . " problema(s). No se escribió ningún archivo.\n\n";
    foreach ($bloques_fallidos as $f) echo "  [FALLO] $f\n";
    echo "\nSugerencia: revisá que el bloque a buscar coincida exactamente con el archivo actual.\n";
    exit(1);
}

foreach ($archivos_a_escribir as $ruta_abs => $contenido_final) {
    if (file_put_contents($ruta_abs, $contenido_final) === false) {
        echo "[FALLO] No se pudo escribir: " . substr($ruta_abs, strlen($raiz_proyecto) + 1) . "\n";
        continue;
    }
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
    $tamano_kb = round(strlen($contenido_nuevo) / 1024, 1);
    echo "[OK] {$creacion['archivo']} ($accion, {$tamano_kb} KB)\n";
}

foreach ($eliminaciones as $elim) {
    $ruta_abs = $raiz_proyecto . '/' . $elim['archivo'];
    if (!file_exists($ruta_abs)) {
        echo "[INFO] " . $elim['archivo'] . " no existía (nada que eliminar).\n";
        continue;
    }
    if (unlink($ruta_abs)) {
        echo "[OK] " . $elim['archivo'] . " (eliminado)\n";
    } else {
        echo "[FALLO] No se pudo eliminar: " . $elim['archivo'] . "\n";
    }
}

echo "\n=== Resumen ===\n";
echo "Bloques aplicados: $bloques_ok\n";
echo "Archivos nuevos:   " . count($creaciones) . "\n";
if (!empty($bloques_fallidos)) {
    echo "Fallos: " . count($bloques_fallidos) . "\n";
    foreach ($bloques_fallidos as $f) echo "  - $f\n";
}
echo "\nListo.\n";