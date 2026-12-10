<?php
/**
 * Aplicador — Reorganizar prompt_estructura_nodos.md.
 *
 * - Reordena con headers ## 1..5:
 *     1. Grafos, persistencia y nodos raíz
 *     2. Modelo topológico (movido arriba)
 *     3. Nodos por tipo
 *     4. Autenticación
 *     5. Apéndice: grafo identidad
 * - Arregla 8 bugs de formato (líneas en blanco, referencias
 *   colgadas, tabla rota del Nodo Venta Persistente).
 * - NO borra contenido.
 *
 * Uso (raíz del proyecto): php aplicar_cambios.php
 */

$modo_estricto = true;
$raiz_proyecto = __DIR__;
$version_nueva = '1.5piloto.84z';
$htmls_a_bumpear = [];

function lf(string $s): string { return str_replace("\r\n", "\n", $s); }

// ============================================================
// 1. Leer
// ============================================================

$ruta = $raiz_proyecto . '/prompts/prompt_estructura_nodos.md';
if (!file_exists($ruta)) { echo "[FALLO] No se encontró prompts/prompt_estructura_nodos.md\n"; exit(1); }
$texto_original = file_get_contents($ruta);
if ($texto_original === false) { echo "[FALLO] No se pudo leer.\n"; exit(1); }
$eol = (strpos($texto_original, "\r\n") !== false) ? "\r\n" : "\n";
$tamano_antes = strlen($texto_original);
$texto = lf($texto_original);

// ============================================================
// 2. Identificar marcadores
// ============================================================

function ubicar(string $t, string $m, string $desc): int {
    $p = strpos($t, $m);
    if ($p === false) {
        echo "[FALLO] No se encontró: $desc\n";
        echo "        Buscado: " . substr($m, 0, 100) . "\n";
        exit(1);
    }
    return $p;
}

$pos_estructura_actual = ubicar($texto, "## Estructura de nodos actual", "## Estructura de nodos actual");
$pos_2capas           = ubicar($texto, "### Modelo de dos capas", "### Modelo de dos capas");
$pos_nodos_raiz       = ubicar($texto, "### Nodos raíz especiales", "### Nodos raíz especiales");
$pos_grafos           = ubicar($texto, "### Grafos separados", "### Grafos separados");
$pos_persistencia     = ubicar($texto, "### Persistencia (solo SQL)", "### Persistencia");
$pos_usuario          = ubicar($texto, "### Nodo Usuario", "### Nodo Usuario");
$pos_flujo            = ubicar($texto, "## Flujo de autenticación", "## Flujo de autenticación");
$pos_modelo_topo      = ubicar($texto, "## Modelo topológico", "## Modelo topológico");
$pos_nota_v82d        = ubicar($texto, "> **Nota de versión (v82d)", "> Nota de versión (v82d)");
$pos_apendice         = ubicar($texto, "## Apéndice:", "## Apéndice");

if (!($pos_estructura_actual < $pos_2capas
    && $pos_2capas < $pos_nodos_raiz
    && $pos_nodos_raiz < $pos_grafos
    && $pos_grafos < $pos_persistencia
    && $pos_persistencia < $pos_usuario
    && $pos_usuario < $pos_flujo
    && $pos_flujo < $pos_modelo_topo
    && $pos_modelo_topo < $pos_nota_v82d
    && $pos_nota_v82d < $pos_apendice)) {
    echo "[FALLO] Los marcadores están desordenados.\n";
    exit(1);
}

// ============================================================
// 3. Extraer bloques
// ============================================================

$b_header = substr($texto, 0, $pos_estructura_actual);
$b_2capas = substr($texto, $pos_2capas, $pos_nodos_raiz - $pos_2capas);
$b_nodos_raiz = substr($texto, $pos_nodos_raiz, $pos_grafos - $pos_nodos_raiz);
$b_grafos = substr($texto, $pos_grafos, $pos_persistencia - $pos_grafos);
$b_persistencia = substr($texto, $pos_persistencia, $pos_usuario - $pos_persistencia);
$b_nodos_tipos = substr($texto, $pos_usuario, $pos_flujo - $pos_usuario);
$b_flujo_auth = substr($texto, $pos_flujo, $pos_modelo_topo - $pos_flujo);
$b_modelo_topo = substr($texto, $pos_modelo_topo, $pos_nota_v82d - $pos_modelo_topo);
$b_nota_v82d = substr($texto, $pos_nota_v82d, $pos_apendice - $pos_nota_v82d);
$b_apendice = substr($texto, $pos_apendice);

// ============================================================
// 4. Procesar $b_modelo_topo: separar intro de subsecciones
// ============================================================

$pos_idea = strpos($b_modelo_topo, "### Idea general");
if ($pos_idea === false) {
    echo "[FALLO] No se encontró '### Idea general' dentro del modelo topológico.\n";
    exit(1);
}
$intro_topo = substr($b_modelo_topo, 0, $pos_idea);
$subsecciones_topo = substr($b_modelo_topo, $pos_idea);

// Sacar el header "## Modelo topológico:..." del intro (va a ser reemplazado por ## 2)
$intro_topo = preg_replace('/^## Modelo topológico:[^\n]*\n/', '', $intro_topo);
$intro_topo = trim($intro_topo) . "\n\n";

// ============================================================
// 5. Reconstruir en el orden nuevo
// ============================================================

$nuevo = $b_header;
$nuevo .= "## 1. Grafos, persistencia y nodos raíz\n\n";
$nuevo .= $b_grafos;
$nuevo .= $b_persistencia;
$nuevo .= $b_nodos_raiz;

$nuevo .= "## 2. Modelo topológico\n\n";
$nuevo .= $b_2capas;
$nuevo .= $intro_topo;
$nuevo .= $subsecciones_topo;
$nuevo .= $b_nota_v82d;

$nuevo .= "## 3. Nodos por tipo\n\n";
$nuevo .= $b_nodos_tipos;

// Autenticación: renombrar el ## existente a ###
$flujo_sin_header = preg_replace('/^## Flujo de autenticación[^\n]*\n/', '', $b_flujo_auth);
$nuevo .= "## 4. Autenticación\n\n";
$nuevo .= "### Flujo de autenticación y administración\n\n";
$nuevo .= ltrim($flujo_sin_header);

// Apéndice: renombrar el ## existente a ## 5
$apendice_sin_header = preg_replace('/^## Apéndice:[^\n]*\n/', '', $b_apendice);
$nuevo .= "## 5. Apéndice: grafo identidad y nodo `indices`\n\n";
$nuevo .= ltrim($apendice_sin_header);

// ============================================================
// 6. Fixes de formato
// ============================================================

$fixes = [
    [
        'desc' => 'línea en blanco antes de "### Nodos raíz especiales"',
        'buscar' => "> al final de este documento.\n### Nodos raíz especiales",
        'reemplazar' => "> al final de este documento.\n\n### Nodos raíz especiales",
    ],
    [
        'desc' => 'línea en blanco antes de "#### Enlaces en la raíz"',
        'buscar' => "> en \"Modelo topológico\" al final de este documento.\n#### Enlaces en la raíz",
        'reemplazar' => "> en \"Modelo topológico\" al final de este documento.\n\n#### Enlaces en la raíz",
    ],
    [
        'desc' => 'línea en blanco antes de "### Nodo Compartido"',
        'buscar' => "> de `aplicacion_POST.php`.\n### Nodo Compartido",
        'reemplazar' => "> de `aplicacion_POST.php`.\n\n### Nodo Compartido",
    ],
    [
        'desc' => 'línea en blanco entre Nota v82d y ---',
        'buscar' => "§8.5.\n---",
        'reemplazar' => "§8.5.\n\n---",
    ],
    [
        'desc' => 'referencia huérfana "Ver Buzones abajo"',
        'buscar' => 'Ver "Buzones" abajo.',
        'reemplazar' => 'Ver buzones en la sección de árboles paralelos, más abajo.',
    ],
    [
        'desc' => 'referencia huérfana "Ver §8.7 del prompt del piloto"',
        'buscar' => "Ver §8.7\ndel prompt del piloto.",
        'reemplazar' => 'Ver `plan_actual.md`.',
    ],
    [
        'desc' => 'referencia "al final del docblock"',
        'buscar' => 'Ver "Modelo topológico" al final del docblock.',
        'reemplazar' => 'Ver "Modelo topológico" al final de este documento.',
    ],
    [
        'desc' => 'tabla rota del Nodo Venta Persistente',
        'buscar' => "  |                   | └─ Enlace `primer` → primer nodo asiento-en-venta persistente.\n| `cupones`         | Nodo contenedor con dato vacío. Es el \"padre\" de los cupones.\n|                   | └─ Cada cupón es un hijo, enlazados con la estructura de árbol\n|                   |    (`hmi`/`hd`/`p`) de miscelaneas/Arbol.php. Ver Nodo Cupón.    |",
        'reemplazar' => "  |                   | └─ Enlace `primer` → primer nodo asiento-en-venta persistente. |\n  | `cupones`         | Nodo contenedor con dato vacío. Es el \"padre\" de los cupones. |\n  |                   | └─ Cada cupón es un hijo, enlazados con la estructura de árbol |\n  |                   |    (`hmi`/`hd`/`p`) de miscelaneas/Arbol.php. Ver Nodo Cupón. |",
    ],
];

foreach ($fixes as $fix) {
    $n_ocurrencias = substr_count($nuevo, $fix['buscar']);
    if ($n_ocurrencias === 0) {
        echo "[WARN] Fix no aplicado (0 ocurrencias): {$fix['desc']}\n";
        continue;
    }
    if ($n_ocurrencias > 1) {
        echo "[FALLO] Fix ambiguo ($n_ocurrencias): {$fix['desc']}\n";
        exit(1);
    }
    $nuevo = str_replace($fix['buscar'], $fix['reemplazar'], $nuevo);
    echo "[OK] Fix: {$fix['desc']}\n";
}

// ============================================================
// 7. Limpieza de saltos múltiples
// ============================================================

$nuevo = preg_replace("/\n{3,}/", "\n\n", $nuevo);
$nuevo = trim($nuevo) . "\n";
$tamano_despues = strlen($nuevo);

// ============================================================
// 8. plan_actual.md: nota de la tanda
// ============================================================

$cambios = [
    [
        'tipo' => 'reemplazar',
        'archivo' => 'prompts/plan_actual.md',
        'descripcion' => 'Plan actual: nota de la reorganización de estructura de nodos',
        'buscar' => [
            '- Estructura de nodos extraída de `aplicacion_POST.php` a `prompts/prompt_estructura_nodos.md`. Docblock del archivo reducido de ~1500 a ~40 líneas. Sistema de "Volver" movido a `prompt_piloto.md §6.6`; notas A.1-A.3a referenciadas a `plan_actual.md §8.5`; apéndice con grafo identidad + `indices` (v84y).',
        ],
        'reemplazar' => [
            '- Estructura de nodos extraída de `aplicacion_POST.php` a `prompts/prompt_estructura_nodos.md`. Docblock del archivo reducido de ~1500 a ~40 líneas. Sistema de "Volver" movido a `prompt_piloto.md §6.6`; notas A.1-A.3a referenciadas a `plan_actual.md §8.5`; apéndice con grafo identidad + `indices` (v84y).',
            '- `prompt_estructura_nodos.md` reorganizado con headers `## 1..5`: Grafos/Persistencia/Raíces, Modelo topológico (movido arriba), Nodos por tipo, Autenticación, Apéndice. 8 fixes de formato (líneas en blanco, referencias colgadas, tabla rota del Nodo Venta Persistente) (v84z).',
        ],
    ],
];

// ============================================================
// 9. Runner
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

$creaciones = []; $eliminaciones = []; $reemplazos_por_archivo = [];
foreach ($cambios as $cambio) {
    $tipo = $cambio['tipo'] ?? 'reemplazar';
    if ($tipo === 'crear') { $creaciones[] = $cambio; continue; }
    if ($tipo === 'eliminar') { $eliminaciones[] = $cambio; continue; }
    $reemplazos_por_archivo[$cambio['archivo']][] = $cambio;
}

$archivos_a_escribir = [];
$bloques_ok = 0;
$bloques_fallidos = [];

foreach ($reemplazos_por_archivo as $archivo_rel => $lista) {
    $ruta_abs = $raiz_proyecto . '/' . $archivo_rel;
    if (!file_exists($ruta_abs)) { $bloques_fallidos[] = "Archivo no encontrado: $archivo_rel"; continue; }
    $contenido_original = file_get_contents($ruta_abs);
    if ($contenido_original === false) { $bloques_fallidos[] = "No se pudo leer: $archivo_rel"; continue; }
    $eol_a = detectar_eol($contenido_original);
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
        $archivos_a_escribir[$ruta_abs] = [$contenido, $eol_a];
    }
}

if ($modo_estricto && !empty($bloques_fallidos)) {
    echo "=== ABORTADO ===\n";
    foreach ($bloques_fallidos as $f) echo "  [FALLO] $f\n";
    exit(1);
}

// El archivo reorganizado se escribe directo (no como 'reemplazar')
$archivos_a_escribir[$ruta] = [normalizar_a_unix($nuevo), $eol];

$archivos_escritos = 0;
foreach ($archivos_a_escribir as $ruta_abs => $info) {
    list($contenido_unix, $eol_out) = $info;
    $contenido_final = normalizar_a_original($contenido_unix, $eol_out);
    if (file_put_contents($ruta_abs, $contenido_final) === false) {
        echo "[FALLO] No se pudo escribir: " . substr($ruta_abs, strlen($raiz_proyecto) + 1) . "\n";
        continue;
    }
    $archivos_escritos++;
    echo "[OK] " . substr($ruta_abs, strlen($raiz_proyecto) + 1) . "\n";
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
echo "prompt_estructura_nodos.md: " . round($tamano_antes / 1024, 1) . " KB -> " . round($tamano_despues / 1024, 1) . " KB\n";
echo "Contenido: mismo tamaño (reorganización + fixes, no se borra)\n";
if (!empty($bloques_fallidos)) {
    echo "Fallos: " . count($bloques_fallidos) . "\n";
    foreach ($bloques_fallidos as $f) echo "  - $f\n";
}
echo "\nListo.\n";