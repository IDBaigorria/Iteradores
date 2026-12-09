<?php
/**
 * Aplicador — Rondas 3 y 4: reparar formato de §7, corregir
 * referencias colgadas en prompt_piloto.md, y actualizar la
 * tabla de "cuándo se actualiza cada prompt" en
 * prompt_sistema_scripts_v2.md.
 *
 * §7 se reemplaza programáticamente por marcadores (§7 inicio
 * y §8 inicio) para no depender del formato roto actual.
 *
 * Uso (raíz del proyecto): php aplicar_cambios.php
 */

$modo_estricto = true;
$raiz_proyecto = __DIR__;
$version_nueva = '1.5piloto.84v';
$htmls_a_bumpear = [];

// ============================================================
// Pre-procesamiento de prompt_piloto.md
// ============================================================

$ruta_piloto = $raiz_proyecto . '/prompts/prompt_piloto.md';
if (!file_exists($ruta_piloto)) {
    echo "[FALLO] No se encontró prompts/prompt_piloto.md\n";
    exit(1);
}
$texto_piloto_original = file_get_contents($ruta_piloto);
if ($texto_piloto_original === false) {
    echo "[FALLO] No se pudo leer prompts/prompt_piloto.md\n";
    exit(1);
}
$eol_piloto = (strpos($texto_piloto_original, "\r\n") !== false) ? "\r\n" : "\n";
$texto_piloto_unix = str_replace("\r\n", "\n", $texto_piloto_original);
$tamano_antes = strlen($texto_piloto_original);

function contar(string $c, string $b): int {
    if ($b === '') return 0;
    $n = 0; $o = 0;
    while (($p = strpos($c, $b, $o)) !== false) { $n++; $o = $p + strlen($b); }
    return $n;
}

// --- 6 reemplazos de referencias colgadas ---
$referencias = [
    [
        'descripcion' => 'Header: prompt_sistema_scripts.md -> _v2 (mención 1)',
        'buscar' => [
            'conversación junto con `prompts/prompt_framework_iteradores.md` y',
            '`prompts/prompt_sistema_scripts.md`.',
        ],
        'reemplazar' => [
            'conversación junto con `prompts/prompt_framework_iteradores.md`,',
            '`prompts/prompt_sistema_scripts_v2.md` y `prompts/plan_actual.md`.',
        ],
    ],
    [
        'descripcion' => 'Header: "Discusión actual" -> plan_actual.md',
        'buscar' => [
            'Se actualiza con **cada cambio de código**, no solo al cerrar una tanda.',
            'La sección **Discusión actual** (al final) es la fuente de verdad sobre',
            'dónde quedamos.',
        ],
        'reemplazar' => [
            'La fuente de verdad sobre dónde quedamos es',
            '`prompts/plan_actual.md`, que se actualiza al cerrar cada tanda.',
        ],
    ],
    [
        'descripcion' => 'Header: prompt_sistema_scripts.md -> _v2 (mención 2)',
        'buscar' => [
            'mismo script incluye los bloques que actualizan este archivo. Ver',
            '`prompts/prompt_sistema_scripts.md` para el detalle de la regla.',
        ],
        'reemplazar' => [
            'mismo script incluye los bloques que actualizan los prompts. Ver',
            '`prompts/prompt_sistema_scripts_v2.md` para el detalle de la regla.',
        ],
    ],
    [
        'descripcion' => '§1.2: "sección 8" -> plan_actual.md',
        'buscar' => [
            'El plan de diversificación está en la sección 8.',
        ],
        'reemplazar' => [
            'El plan de diversificación está en `prompts/plan_actual.md`.',
        ],
    ],
    [
        'descripcion' => '§2: "ver sección 8.3" (referencia colgada)',
        'buscar' => [
            'Contiene bloques temporales de migración (ver sección 8.3).',
        ],
        'reemplazar' => [
            'Contiene bloques temporales de migración.',
        ],
    ],
    [
        'descripcion' => '§3.4: "ver §8.6" (referencia colgada)',
        'buscar' => [
            'Implementada en v1.5piloto.74p (Fase 1 del plan de optimización,',
            'ver §8.6). Visible solo para **admin y soporte**.',
        ],
        'reemplazar' => [
            'Implementada en v1.5piloto.74p. Visible solo para **admin y soporte**.',
        ],
    ],
];

$texto_piloto_unix_nuevo = $texto_piloto_unix;
foreach ($referencias as $r) {
    $buscar_str = implode("\n", $r['buscar']);
    $n = contar($texto_piloto_unix_nuevo, $buscar_str);
    if ($n === 0) {
        echo "[FALLO] prompt_piloto.md: no encontrado - {$r['descripcion']}\n";
        exit(1);
    }
    if ($n > 1) {
        echo "[FALLO] prompt_piloto.md: ambiguo ($n) - {$r['descripcion']}\n";
        exit(1);
    }
    $texto_piloto_unix_nuevo = str_replace(
        $buscar_str,
        implode("\n", $r['reemplazar']),
        $texto_piloto_unix_nuevo
    );
    echo "[OK] prompt_piloto.md: {$r['descripcion']}\n";
}

// --- Reemplazar §7 por marcadores ---
$marca_7 = "## 7. HISTORIAL DE VERSIONES\n";
$marca_8 = "## 8. CRITERIOS DE ELIMINACIÓN\n";
$pos_7 = strpos($texto_piloto_unix_nuevo, $marca_7);
$pos_8 = strpos($texto_piloto_unix_nuevo, $marca_8);
if ($pos_7 === false) {
    echo "[FALLO] No se encontró '## 7. HISTORIAL DE VERSIONES'.\n";
    exit(1);
}
if ($pos_8 === false) {
    echo "[FALLO] No se encontró '## 8. CRITERIOS DE ELIMINACIÓN'.\n";
    exit(1);
}
if ($pos_8 <= $pos_7) {
    echo "[FALLO] §8 aparece antes que §7.\n";
    exit(1);
}

$nuevo_7 = "## 7. HISTORIAL DE VERSIONES\n\n"
    . "> **Movido a archivo aparte en v1.5piloto.84t.**\n"
    . ">\n"
    . "> El historial completo del piloto vive en `prompts/prompt_historial_piloto.md`.\n"
    . "> Contiene la entrada versión-por-versión de cada cambio: la línea de\n"
    . "> seguridad v84*, la de deuda y lock v83*, la de cancelaciones y persistencia\n"
    . "> v81t-v82d, la de carga parcial v78*, la de limpieza de huérfanos v74r-v77*,\n"
    . "> y toda la historia previa desde v26.\n"
    . ">\n"
    . "> **Regla:** cuando una tanda toque el piloto, la entrada correspondiente se\n"
    . "> agrega **en el archivo de historial**, no acá. Este prompt solo lleva la\n"
    . "> referencia.\n"
    . ">\n"
    . "> **Para retomar el contexto del historial:** leer\n"
    . "> `prompts/prompt_historial_piloto.md` completo si se necesita entender por\n"
    . "> qué el código está como está. La fuente viva de \"dónde estamos\" sigue\n"
    . "> siendo `prompts/plan_actual.md`.\n"
    . ">\n"
    . "> **Versión actual del piloto:** `1.5piloto.84p` (84t es la tanda de recorte\n"
    . "> documental; el código del piloto no se tocó).\n\n"
    . "---\n\n";

$texto_piloto_unix_nuevo = substr($texto_piloto_unix_nuevo, 0, $pos_7)
    . $nuevo_7
    . substr($texto_piloto_unix_nuevo, $pos_8);
echo "[OK] prompt_piloto.md: §7 reformateado (blockquote limpio)\n";

$texto_piloto_nuevo_final = ($eol_piloto === "\n")
    ? $texto_piloto_unix_nuevo
    : str_replace("\n", "\r\n", $texto_piloto_unix_nuevo);
$tamano_despues = strlen($texto_piloto_nuevo_final);

// ============================================================
// Cambios para prompt_sistema_scripts_v2.md y plan_actual.md
// ============================================================

$cambios = [
    // --- Round 4a: ampliar §3 de prompt_sistema_scripts_v2.md ---
    [
        'tipo' => 'reemplazar',
        'archivo' => 'prompts/prompt_sistema_scripts_v2.md',
        'descripcion' => '§3: ampliar tabla de prompts con los archivos de historial',
        'buscar' => [
            '### Cuándo se actualiza cada prompt',
            '',
            '- **`prompts/plan_actual.md`**: **siempre, al cerrar cada tanda.**',
            '- **`prompts/prompt_piloto.md`**: solo cuando cambia la estructura',
            '  del piloto (módulos, roles, archivos, estructura de nodos). Su',
            '  sección §12 está congelada desde v76v.',
            '- **`prompts/prompt_framework_iteradores.md`**: solo si se toca el',
            '  framework Iteradores (clases `Nodo`, `Iterador`, `Controlador`,',
            '  persistencia, etc.).',
            '- **`prompts/prompt_sistema_scripts_v2.md`** (este): solo si',
            '  cambia la forma de trabajo en sí.',
        ],
        'reemplazar' => [
            '### Cuándo se actualiza cada prompt',
            '',
            '- **`prompts/plan_actual.md`**: **siempre, al cerrar cada tanda.**',
            '- **`prompts/prompt_historial_piloto.md`**: **siempre, al cerrar',
            '  cada tanda del piloto.** Es el changelog histórico del piloto.',
            '- **`prompts/prompt_historial_iteradores.md`**: **siempre que se',
            '  toque el framework.** Es el changelog histórico del framework.',
            '- **`prompts/prompt_piloto.md`**: solo cuando cambia la estructura',
            '  del piloto (módulos, roles, archivos, estructura de nodos).',
            '- **`prompts/prompt_framework_iteradores.md`**: solo si se toca el',
            '  framework Iteradores (clases `Nodo`, `Iterador`, `Controlador`,',
            '  persistencia, etc.).',
            '- **`prompts/prompt_seguridad.md`**: solo si cambia el modelo',
            '  topológico o de seguridad.',
            '- **`prompts/prompt_sistema_scripts_v2.md`** (este): solo si',
            '  cambia la forma de trabajo en sí.',
        ],
    ],
    // --- Round 4b: corregir la mención a "Los prompts de framework, piloto y sistema de scripts se tocan solo cuando cambia lo que documentan (ver §12)" ---
    [
        'tipo' => 'reemplazar',
        'archivo' => 'prompts/prompt_sistema_scripts_v2.md',
        'descripcion' => '§3: corregir "ver §12" (referencia colgada)',
        'buscar' => [
            '- **Los prompts de framework, piloto y sistema de scripts** se',
            '  tocan solo cuando cambia lo que documentan (ver §12).',
        ],
        'reemplazar' => [
            '- **Los prompts de framework, piloto, seguridad e historial** se',
            '  tocan solo cuando cambia lo que documentan (ver "Cuándo se',
            '  actualiza cada prompt", abajo).',
        ],
    ],
    // --- Nota en plan_actual.md ---
    [
        'tipo' => 'reemplazar',
        'archivo' => 'prompts/plan_actual.md',
        'descripcion' => 'Plan actual: nota de la Ronda 3+4',
        'buscar' => [
            '- Prompt del piloto recortado: §8, §11, §12 y §13 simplificados; historial movido a `prompts/prompt_historial_piloto.md` (v84t/84u).',
        ],
        'reemplazar' => [
            '- Prompt del piloto recortado: §8, §11, §12 y §13 simplificados; historial movido a `prompts/prompt_historial_piloto.md` (v84t/84u).',
            '- §7 del prompt del piloto reformateado (blockquote continuo) y 6 referencias colgadas corregidas (v84v).',
            '- `prompt_sistema_scripts_v2.md` §3 actualizado: los dos historiales y `prompt_seguridad.md` agregados a "cuándo se actualiza cada prompt" (v84v).',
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

// Agregar prompt_piloto.md a la cola de escritura (con §7 y referencias ya aplicadas)
$archivos_a_escribir[$ruta_piloto] = [normalizar_a_unix($texto_piloto_nuevo_final), $eol_piloto];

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

echo "\n=== Resumen ===\n";
echo "Bloques aplicados: $bloques_ok\n";
echo "Archivos escritos: $archivos_escritos\n";
echo "Prompt piloto:     " . round($tamano_antes / 1024, 1) . " KB -> " . round($tamano_despues / 1024, 1) . " KB\n";
if (!empty($bloques_fallidos)) {
    echo "Fallos: " . count($bloques_fallidos) . "\n";
    foreach ($bloques_fallidos as $f) echo "  - $f\n";
}
echo "\nListo.\n";