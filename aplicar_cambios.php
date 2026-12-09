<?php
/**
 * Aplicador — Documentar la migración A.1 (migrar_a_identidad) en
 * migraciones.md.
 *
 * Reestructura §6 en dos subsecciones (6.1 reparación del admin link,
 * 6.2 migración a identidad), actualiza el header, §7 (advertencias)
 * y §8 (historial). Agrega nota en plan_actual.md.
 *
 * Uso (raíz del proyecto): php aplicar_cambios.php
 */

$modo_estricto = true;
$raiz_proyecto = __DIR__;
$version_nueva = '1.5piloto.84x';
$htmls_a_bumpear = [];

$cambios = [
    // ---------------------------------------------------------
    // Header: versión
    // ---------------------------------------------------------
    [
        'tipo' => 'reemplazar',
        'archivo' => 'prompts/migraciones.md',
        'descripcion' => 'Header: actualizar versión post-v1.5piloto.82d -> 84j',
        'buscar' => [
            'volver a migrar). Refleja el estado post-v1.5piloto.82d',
        ],
        'reemplazar' => [
            'volver a migrar). Refleja el estado post-v1.5piloto.84j',
        ],
    ],
    [
        'tipo' => 'reemplazar',
        'archivo' => 'prompts/migraciones.md',
        'descripcion' => 'Header: agregar grafo identidad al resumen',
        'buscar' => [
            '(cancelaciones en compartidos + persistencia robusta).',
        ],
        'reemplazar' => [
            '(cancelaciones en compartidos + persistencia robusta + grafo',
            'identidad para multi-app).',
        ],
    ],

    // ---------------------------------------------------------
    // §6: renombrar y agregar subsección 6.1
    // ---------------------------------------------------------
    [
        'tipo' => 'reemplazar',
        'archivo' => 'prompts/migraciones.md',
        'descripcion' => '§6: renombrar a "Migraciones especiales y reparaciones"',
        'buscar' => [
            '## 6. Reparación del admin link sin tocar soportes',
            '',
            'Si por alguna razón el admin link',
        ],
        'reemplazar' => [
            '## 6. MIGRACIONES ESPECIALES Y REPARACIONES',
            '',
            'Esta sección agrupa migraciones que **no van en la secuencia',
            'principal** de §3: se corren cuando hace falta, no son',
            'necesarias para que la app arranque.',
            '',
            '### 6.1 Reparación del admin link sin tocar soportes',
            '',
            'Si por alguna razón el admin link',
        ],
    ],

    // ---------------------------------------------------------
    // §6.2: insertar nueva sección antes de §7
    // ---------------------------------------------------------
    [
        'tipo' => 'reemplazar',
        'archivo' => 'prompts/migraciones.md',
        'descripcion' => '§6.2: nueva sección "Migración a identidad (A.1, Fase A)"',
        'buscar' => [
            'secuencia. Usalo solo si necesitás forzar el admin link.',
            '',
            '---',
            '',
            '## 7. Advertencias',
        ],
        'reemplazar' => [
            'secuencia. Usalo solo si necesitás forzar el admin link.',
            '',
            '### 6.2 Migración a identidad (A.1, Fase A)',
            '',
            '**Cuándo correrla.** Al arrancar con la **multi-app**. Crea el',
            'tercer grafo del proyecto (`AdministradorDeViajes_identidad`) y',
            'copia los perfiles livianos de cada usuario. No toca el grafo',
            'app ni el de credenciales: es la preparación para A.4/A.5.',
            '',
            '**Comando:** `app:migrar_a_identidad`. También disponible en la',
            '**pestaña Grafo → Migraciones** con el nombre "Migración a',
            'identidad".',
            '',
            '**URL (atajo):** `index.php?migrar_a_identidad=1&nombre_solicitante=<admin_o_soporte>`',
            '',
            '- `nombre_solicitante` es obligatorio en producción. En local',
            '  (`Conf::LOCAL`) se puede omitir.',
            '- Solo admin/soporte (mismo criterio que `?auditar_topologia=1`).',
            '- A diferencia del resto de la secuencia de §3, el helper hace',
            '  su propia carga total del grafo app si `usuarios` no está en',
            '  memoria, y restaura los contextos previos al final. La URL',
            '  puede llevar `nombre_solicitante` sin problema.',
            '',
            '**Qué hace.**',
            '',
            '1. Extrae del grafo app los perfiles livianos de cada usuario:',
            '   `nivel`, `nombre_real`, `email`, `dueno` (si es terminal),',
            '   `duenos` (si es soporte).',
            '2. Carga (o crea) el grafo `AdministradorDeViajes_identidad`.',
            '3. Asegura los nodos raíz `usuarios` e `indices`.',
            '4. Escribe un nodo `us_<nombre>` por usuario con los campos del',
            '   perfil y el enlace `app` (`"global"` para el admin, `"viajes"`',
            '   para el resto).',
            '5. Enlaza desde la raíz `usuarios` de identidad.',
            '6. Restaura el grafo app original (con los contextos que tenía',
            '   al entrar).',
            '',
            '**Output esperado:**',
            '',
            '```',
            'Migración al grafo identidad',
            '============================',
            '',
            'Creados:      N',
            'Actualizados: M',
            'Saltados:     K',
            '',
            'Listo.',
            '```',
            '',
            '- **Primera corrida:** `Creados > 0` (un nodo por usuario),',
            '  `Actualizados = 0`, `Saltados = 0`.',
            '- **Segunda corrida (idempotencia):** `Creados = 0`,',
            '  `Actualizados = N` (todos los nodos existentes re-escritos),',
            '  `Saltados = 0`.',
            '- **`Saltados > 0`** o **`Errores`** en el detalle: usuarios con',
            '  nombre vacío o fallo de escritura en SQL64. Revisar antes de',
            '  continuar con A.4/A.5.',
            '',
            '**Idempotente.** Correrlo dos veces no rompe nada. Los campos',
            'existentes se respetan; el enlace `app` mantiene su valor si ya',
            'estaba puesto (default: `"global"` para `us_Administrador`,',
            '`"viajes"` para el resto).',
            '',
            '**Verificación.**',
            '',
            '- `app:estado_indice_hmac` (A.2, v84l): reporta el estado del',
            '  índice HMAC del login por código. Los HMAC se pueblan al',
            '  primer login exitoso o al cambiar el código; no hay migración',
            '  retroactiva. No es bloqueante para A.4/A.5.',
            '- En la pestaña Grafo → Migraciones, la fila "Migración a',
            '  identidad" debe aparecer como **aplicada** (auto-detectada por',
            '  el marcador persistente).',
            '',
            '---',
            '',
            '## 7. Advertencias',
        ],
    ],

    // ---------------------------------------------------------
    // §7: agregar excepción de nombre_solicitante
    // ---------------------------------------------------------
    [
        'tipo' => 'reemplazar',
        'archivo' => 'prompts/migraciones.md',
        'descripcion' => '§7: excepción de nombre_solicitante para identidad',
        'buscar' => [
            '  tenés el fix viejo, **no correrlo** hasta aplicar v81n.',
            '',
            '**Grafo parcial.** Todos los pasos asumen **carga total** (GET sin',
        ],
        'reemplazar' => [
            '  tenés el fix viejo, **no correrlo** hasta aplicar v81n.',
            '- **El paso 6.2 (`migrar_a_identidad`)** es la excepción a la',
            '  regla de "carga total sin `nombre_solicitante`". Acepta (o',
            '  requiere, según `Conf::LOCAL`) `nombre_solicitante` en la URL',
            '  porque es admin/soporte. El helper hace su propia carga total',
            '  del grafo app si hace falta, y restaura los contextos previos',
            '  al final.',
            '',
            '**Grafo parcial.** Todos los pasos asumen **carga total** (GET sin',
        ],
    ],

    // ---------------------------------------------------------
    // §8: agregar entrada de historial v84j
    // ---------------------------------------------------------
    [
        'tipo' => 'reemplazar',
        'archivo' => 'prompts/migraciones.md',
        'descripcion' => '§8: entrada de historial v84j (migrar_a_identidad)',
        'buscar' => [
            '### Pendiente (tanda B, próximamente)',
        ],
        'reemplazar' => [
            '### v84j — Migración al grafo identidad (A.1)',
            '',
            'Primera migración de la Fase A (multi-app). Crea el tercer',
            'grafo `AdministradorDeViajes_identidad` con un perfil',
            'liviano por usuario: `nivel`, `nombre_real`, `email`,',
            '`dueno` (terminal), `duenos` (soporte), y `app` (`"global"`',
            'para admin, `"viajes"` para el resto). No toca app ni',
            'credenciales: es la preparación para A.4/A.5.',
            '',
            'Endpoint: `index.php?migrar_a_identidad=1&nombre_solicitante=<admin_o_soporte>`',
            'o pestaña Grafo → Migraciones. Idempotente. Ver §6.2.',
            '',
            '### Pendiente (tanda B, próximamente)',
        ],
    ],

    // ---------------------------------------------------------
    // plan_actual.md: nota de la tanda
    // ---------------------------------------------------------
    [
        'tipo' => 'reemplazar',
        'archivo' => 'prompts/plan_actual.md',
        'descripcion' => 'Plan actual: nota de la tanda (documentar A.1)',
        'buscar' => [
            '- `prompt_seguridad.md` recortado: bugs resueltos y lecciones movidos a `prompts/prompt_historial_seguridad.md`; §8.11-8.13 comprimidos en "Seguridad server-side"; header actualizado a v84v (v84w).',
        ],
        'reemplazar' => [
            '- `prompt_seguridad.md` recortado: bugs resueltos y lecciones movidos a `prompts/prompt_historial_seguridad.md`; §8.11-8.13 comprimidos en "Seguridad server-side"; header actualizado a v84v (v84w).',
            '- `migraciones.md` documenta A.1 (`migrar_a_identidad`) en nueva §6.2 "Migración a identidad"; §6 renombrada a "Migraciones especiales y reparaciones"; §7 con excepción de `nombre_solicitante`; entrada v84j en §8 (v84x).',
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
if (!empty($bloques_fallidos)) {
    echo "Fallos: " . count($bloques_fallidos) . "\n";
    foreach ($bloques_fallidos as $f) echo "  - $f\n";
}
echo "\nListo.\n";