<?php
/**
 * Aplicador de cambios automáticos — Piloto PHP.
 *
 * Ronda 2 de 2: reemplaza §10 (historial) del prompt del framework
 * por una referencia al archivo extraído en la ronda 1, y agrega la
 * nota de la tanda en prompts/plan_actual.md.
 *
 * El prompt del framework se computa programáticamente (extrae §10
 * y lo reemplaza por la referencia) para no meter 250 líneas de
 * 'buscar' frágiles. Se escribe preservando el EOL original.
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
$version_nueva = 'v1.5piloto.84r';

// ============================================================
// Pre-procesamiento: computar el nuevo prompt del framework
// ============================================================

$ruta_fw = $raiz_proyecto . '/prompts/prompt_framework_iteradores.md';
if (!file_exists($ruta_fw)) {
    echo "[FALLO] No se encontró prompts/prompt_framework_iteradores.md\n";
    exit(1);
}
$texto_fw = file_get_contents($ruta_fw);
if ($texto_fw === false) {
    echo "[FALLO] No se pudo leer prompts/prompt_framework_iteradores.md\n";
    exit(1);
}
$tamano_antes = strlen($texto_fw);
$texto_fw_unix = str_replace("\r\n", "\n", $texto_fw);

$marca_inicio = "## 10. HISTORIAL DEL FRAMEWORK\n";
$pos_inicio = strpos($texto_fw_unix, $marca_inicio);
if ($pos_inicio === false) {
    echo "[FALLO] No se encontró '## 10. HISTORIAL DEL FRAMEWORK' en el prompt.\n";
    echo "        ¿Ya se corrió la ronda 2, o el marcador cambió?\n";
    exit(1);
}

$marca_fin = "## 12. ESPEJO EN JAVASCRIPT\n";
$pos_fin = strpos($texto_fw_unix, $marca_fin, $pos_inicio + strlen($marca_inicio));
if ($pos_fin === false) {
    echo "[FALLO] No se encontró '## 12. ESPEJO EN JAVASCRIPT' después de §10.\n";
    exit(1);
}

$reemplazo_10 = <<<MD
## 10. HISTORIAL DEL FRAMEWORK

> **Movido a archivo aparte en v1.5piloto.84r.**
>
> El historial completo del framework vive en
> `prompts/prompt_historial_iteradores.md`. Contiene la
> entrada por versión de cada cambio estructural (transacción,
> chunks, lock, fix del bug §1.5, singleton, etc.) y las
> notas de bugs pendientes y espejo JS pendiente.
>
> **Regla:** cuando una tanda toque el framework, la entrada
> correspondiente se agrega **en el archivo de historial**,
> no acá. Este prompt solo lleva la referencia.
>
> **Versión actual del framework:** `1.5i.7x`.
>
> **Para retomar el contexto del historial:** leer
> `prompts/prompt_historial_iteradores.md` completo si se
> necesita entender por qué el código está como está.

---


MD;

$texto_fw_nuevo_unix = substr($texto_fw_unix, 0, $pos_inicio)
    . $reemplazo_10
    . substr($texto_fw_unix, $pos_fin);

// Preservar EOL original
$eol_fw = (strpos($texto_fw, "\r\n") !== false) ? "\r\n" : "\n";
$texto_fw_nuevo = ($eol_fw === "\n")
    ? $texto_fw_nuevo_unix
    : str_replace("\n", "\r\n", $texto_fw_nuevo_unix);

$tamano_despues = strlen($texto_fw_nuevo);

// Aviso si el archivo de historial de la ronda 1 no existe
if (!file_exists($raiz_proyecto . '/prompts/prompt_historial_iteradores.md')) {
    echo "[WARN] prompts/prompt_historial_iteradores.md no existe (¿corriste la ronda 1?).\n";
    echo "       La referencia en §10 quedaría apuntando a un archivo inexistente.\n\n";
}

// ============================================================
// Cambios a aplicar
// ============================================================

$cambios = [
    [
        'tipo' => 'reemplazar',
        'archivo' => 'prompts/plan_actual.md',
        'descripcion' => 'Plan actual: nota de división del prompt del framework',
        'buscar' => [
            '- Renumeración de asientos (v84h).',
            '',
            '**Fase A (refactor de usuarios + grafo identidad) — en curso:**',
        ],
        'reemplazar' => [
            '- Renumeración de asientos (v84h).',
            '- Prompt del framework dividido: historial movido a `prompts/prompt_historial_iteradores.md` (v84q/84r).',
            '',
            '**Fase A (refactor de usuarios + grafo identidad) — en curso:**',
        ],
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

// Agregar el prompt del framework a la cola de escritura (después de los reemplazos OK).
// Solo si no hubo fallos, o si no estamos en modo estricto.
if (empty($bloques_fallidos) || !$modo_estricto) {
    $archivos_a_escribir[$ruta_fw] = $texto_fw_nuevo;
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
    echo "[OK] {$creacion['archivo']} ($accion)\n";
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
echo "Tamaño prompt framework: "
    . round($tamano_antes / 1024, 1) . " KB -> "
    . round($tamano_despues / 1024, 1) . " KB ("
    . round(100 * (1 - $tamano_despues / max($tamano_antes, 1)), 1) . "% menos)\n";
if (!empty($bloques_fallidos)) {
    echo "Fallos: " . count($bloques_fallidos) . "\n";
    foreach ($bloques_fallidos as $f) echo "  - $f\n";
}
echo "\nListo.\n";