<?php
/**
 * Aplicador — Ronda 1: extraer §7 (historial del piloto) a archivo aparte.
 *
 * Extrae el bloque "## 7. HISTORIAL DE VERSIONES (resumen)" completo
 * del prompt_piloto.md y lo escribe en prompts/prompt_historial_piloto.md
 * con una cabecera. Después reemplaza §7 en el prompt principal por una
 * referencia corta.
 *
 * Si §7 es la última sección, extrae hasta EOF. Si hay un "## " después
 * (por ejemplo §8), corta ahí y deja el resto intacto.
 *
 * Uso (raíz del proyecto): php aplicar_cambios.php
 */

$modo_estricto = true;
$raiz_proyecto = __DIR__;
$version_nueva = '1.5piloto.84t';
$htmls_a_bumpear = [];

// ============================================================
// Pre-procesamiento: computar el nuevo prompt_piloto.md y el historial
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
$texto_piloto_unix = str_replace("\r\n", "\n", $texto_piloto);

$marca_inicio = "## 7. HISTORIAL DE VERSIONES (resumen)\n";
$pos_inicio = strpos($texto_piloto_unix, $marca_inicio);
if ($pos_inicio === false) {
    echo "[FALLO] No se encontró '## 7. HISTORIAL DE VERSIONES (resumen)' en el prompt.\n";
    echo "        ¿Ya se corrió la ronda 1, o el marcador cambió?\n";
    exit(1);
}

// Buscar el siguiente "## " (nivel 2) después de §7.
// Si no hay, §7 llega hasta EOF.
$buscar_desde = $pos_inicio + strlen($marca_inicio);
$pos_fin = strlen($texto_piloto_unix);
$pos_fin_rel = strpos($texto_piloto_unix, "\n## ", $buscar_desde);
if ($pos_fin_rel !== false) {
    $pos_fin = $pos_fin_rel + 1; // posición del "##"
    $siguiente_seccion = trim(substr(
        $texto_piloto_unix, $pos_fin, strpos($texto_piloto_unix, "\n", $pos_fin) - $pos_fin
    ));
    echo "[INFO] §7 termina antes de: $siguiente_seccion\n\n";
} else {
    echo "[INFO] §7 es la última sección, extrae hasta EOF.\n\n";
}

// Cuerpo extraído (incluye el header "## 7. ...")
$cuerpo_extraido = substr($texto_piloto_unix, $pos_inicio, $pos_fin - $pos_inicio);
$cuerpo_extraido = rtrim($cuerpo_extraido) . "\n";

// Cabecera del archivo de historial
$cabecera_historial = <<<MD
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


MD;

$texto_historial = $cabecera_historial . $cuerpo_extraido;

// Reemplazo de §7 en el prompt principal
$reemplazo_7 = <<<MD
## 7. HISTORIAL DE VERSIONES

> **Movido a archivo aparte en v1.5piloto.84t.**
>
> El historial completo del piloto vive en
> `prompts/prompt_historial_piloto.md`. Contiene la entrada
> versión-por-versión de cada cambio: la línea de seguridad
> v84*, la de deuda y lock v83*, la de cancelaciones y
> persistencia v81t-v82d, la de carga parcial v78*, la de
> limpieza de huérfanos v74r-v77*, y toda la historia
> previa desde v26.
>
> **Regla:** cuando una tanda toque el piloto, la entrada
> correspondiente se agrega **en el archivo de historial**,
> no acá. Este prompt solo lleva la referencia.
>
> **Para retomar el contexto del historial:** leer
> `prompts/prompt_historial_piloto.md` completo si se
> necesita entender por qué el código está como está. La
> fuente viva de "dónde estamos" sigue siendo
> `prompts/plan_actual.md`.
>
> **Versión actual del piloto:** `1.5piloto.84p` (84t es la
> tanda de recorte documental; el código del piloto no se
> tocó).


MD;

$texto_piloto_nuevo_unix = substr($texto_piloto_unix, 0, $pos_inicio)
    . $reemplazo_7
    . substr($texto_piloto_unix, $pos_fin);

$texto_piloto_nuevo = ($eol_piloto === "\n")
    ? $texto_piloto_nuevo_unix
    : str_replace("\n", "\r\n", $texto_piloto_nuevo_unix);

$tamano_despues = strlen($texto_piloto_nuevo);
$tamano_historial = strlen($texto_historial);

// ============================================================
// Cambios a aplicar
// ============================================================

$cambios = [
    [
        'tipo' => 'crear',
        'archivo' => 'prompts/prompt_historial_piloto.md',
        'descripcion' => 'Historial del piloto (extraído de §7)',
        'contenido' => explode("\n", $texto_historial),
    ],
    // El prompt_piloto.md se escribe directo al final (no como 'crear'
    // para no pisar si algo falla; si todos los demás cambios pasan,
    // se escribe en la fase final).
];

// ============================================================
// Runner v2 (copiar textual de §14 del prompt v2)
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

// Agregar el prompt_piloto.md a la cola de escritura (después de los reemplazos OK)
$archivos_a_escribir[$ruta_piloto] = [normalizar_a_unix($texto_piloto_nuevo), $eol_piloto];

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
    $tamano_kb = round(strlen($contenido_nuevo) / 1024, 1);
    echo "[OK] {$creacion['archivo']} ($accion, {$tamano_kb} KB)\n";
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
echo "Prompt piloto:     " . round($tamano_antes / 1024, 1) . " KB -> " . round($tamano_despues / 1024, 1) . " KB ("
    . round(100 * (1 - $tamano_despues / max($tamano_antes, 1)), 1) . "% menos)\n";
echo "Historial nuevo:   " . round($tamano_historial / 1024, 1) . " KB\n";
if (!empty($bloques_fallidos)) {
    echo "Fallos: " . count($bloques_fallidos) . "\n";
    foreach ($bloques_fallidos as $f) echo "  - $f\n";
}
echo "\nListo.\n";