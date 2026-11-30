<?php
/**
 * Aplicador — Reescritura corta de plan_actual.md.
 *
 * Uso (raíz del proyecto): php aplicar_cambios.php
 */

$modo_estricto = true;
$raiz_proyecto = __DIR__;
$version_nueva = '1.5piloto.84q';
$htmls_a_bumpear = [];

$cambios = [

    [
        'tipo' => 'crear',
        'archivo' => 'prompts/plan_actual.md',
        'descripcion' => 'Reescritura corta del plan actual (v84p, terreno multi-app)',
        'contenido' => [
            '# Plan actual — Ubicación del proyecto',
            '',
            'Este archivo ubica al agente en el **punto exacto** del proyecto.',
            'El detalle vive en los otros prompts. No duplica.',
            '',
            '**Reglas:**',
            '',
            '- Se actualiza al cerrar cada tanda.',
            '- Es lo primero que hay que leer para retomar el trabajo.',
            '- El detalle vive en:',
            '  - `prompt_piloto.md`: estructura de nodos, módulos, roles, frontend.',
            '  - `prompt_framework_iteradores.md`: framework Iteradores (PHP + JS).',
            '  - `prompt_seguridad.md`: topología, contextos, compartidos.',
            '  - `prompt_sistema_scripts_v2.md`: cómo se entregan los cambios.',
            '  - `iteradoresJS/prompts/prompt_plugin_piloto.md`: plugin de pruebas.',
            '- Las lecciones se archivan en cada prompt según su tema.',
            '',
            '---',
            '',
            '## 1. ESTADO ACTUAL',
            '',
            '**Versiones:**',
            '',
            '- **Piloto:** `1.5piloto.84p`',
            '- **Framework PHP:** `1.5i.7x` (SQL64, singleton, `GET_LOCK`, log a archivo).',
            '- **Framework JS:** `V1.5i.8c` (deuda: espejar `_hmi` y C.7-C.10).',
            '- **Plugin de pruebas:** `v1.5plugin.9p`.',
            '',
            '**Qué está hecho:**',
            '',
            '- Modelo topológico completo (Fases A, B1, B2.1-B2.4, B3.1, B3.3a-e).',
            '- Carga parcial activa con contextos (`us_<nombre>`, `usuarios`, `aplicacion`).',
            '- Compartidos por terminal con árboles paralelos y buzones.',
            '- Seguridad de sesiones (Fases 1, 2, 3): sesión PHP, impresión cerrada, POST',
            '  server-side, chequeo de token TTL 30s, chequeo pre-escritura.',
            '- Visualizador de grafo (Tabla + Visual) con auditoría topológica.',
            '- Bug §4.7 (guardado total en cada GET) cerrado y validado en producción.',
            '- Renumeración de asientos (v84h).',
            '',
            '**Fase A (refactor de usuarios + grafo identidad) — en curso:**',
            '',
            '| Tanda | Qué hace | Estado |',
            '|---|---|---|',
            '| A.1 | Grafo `identidad` + comando `app:migrar_a_identidad`. | ✅ v84j |',
            '| A.1c | `aplicacion` en contextos de carga parcial. | ✅ v84k |',
            '| A.2 | HMAC + login O(1) con fallback O(N). | ✅ v84l |',
            '| A.2b | Optimización de cargas en login (2-3 vs 5-7). | ✅ v84n |',
            '| A.3a | Columna App en el panel admin (cosmético). | ✅ v84p |',
            '| A.4 | Mover `Usuarios/`, `Sesiones/`, `Autenticacion/`, `GrafoCredenciales.php` al framework. | **próximo** |',
            '| A.5 | Remover `usuarios` de app y credenciales. Destructiva. | pendiente |',
            '| A.3b | Ruteo por `app` + `app` en `$_SESSION` + A.1b (listados desde identidad). | postergada (espera 2da app) |',
            '',
            '---',
            '',
            '## 2. EL PROBLEMA QUE QUEDA',
            '',
            '**La carga total encubierta del admin sigue viva.**',
            '',
            'Cuando el admin abre cualquier pestaña, `_contextos_para_operacion`',
            'devuelve `[\'us_Administrador\', \'aplicacion\']`. Desde `us_Administrador`',
            'se alcanza el enlace `usuarios`, y desde ahí **todos** los `us_<nombre>`',
            'con todo su subgrafo de negocio. Es la carga total disfrazada de parcial.',
            '',
            '**A.3a fue cosmético**: sacó columnas de saldos de la UI y puso App, pero',
            'el backend sigue arrastrando el grafo entero.',
            '',
            '**A.5 es el fix real.** Saca el nodo raíz `usuarios` de app y credenciales.',
            'Después de A.5, el admin carga:',
            '',
            '- `identidad=[\'usuarios\']` cuando lista (perfiles livianos).',
            '- `app=[\'us_<dueño_objetivo>\']` cuando opera sobre un dueño específico.',
            '- Nada cuando solo navega el panel sin dueño seleccionado.',
            '',
            '**A.4 es preparatorio de A.5**: mueve el sistema de usuarios al framework',
            'para que el manejo de los 3 grafos viva en un solo lugar.',
            '',
            '---',
            '',
            '## 3. PRÓXIMOS PASOS',
            '',
            '**Orden tentativo:**',
            '',
            '1. **A.4 — Mover el sistema de usuarios al framework.**',
            '   - Refactor puro, sin valor funcional inmediato.',
            '   - Prepara A.5 (A.5 necesita tocar `Usuario.php`, `Sesion.php`,',
            '     `Autenticacion.php`, `GrafoCredenciales.php` juntos).',
            '   - Sin cambios de comportamiento. Los llamadores existentes siguen.',
            '',
            '2. **A.5 — Remover `usuarios` de app y credenciales.**',
            '   - Destructiva. Backup previo obligatorio.',
            '   - Requiere adaptar `_contextos_para_operacion` y los flujos que',
            '     crean/eliminan usuarios (necesitan navegar por otro lado).',
            '   - Después de A.5, el admin carga solo lo que necesita.',
            '',
            '3. **A.3b — Ruteo por `app` (se activa cuando exista la tienda).**',
            '   - `app` en `$_SESSION` al login.',
            '   - `index.php` lee `app` y carga el grafo correspondiente.',
            '   - A.1b (migrar listados a identidad) se absorbe acá.',
            '',
            '---',
            '',
            '## 4. MULTI-APP (preparado, espera la tienda)',
            '',
            '**El juego de trivia se suspende.** El próximo tipo de app es **tienda**.',
            'La infraestructura multi-app ya está lista:',
            '',
            '- `app` en `us_<nombre>` del grafo identidad: `"viajes" | "juego" | "tienda" | "global"`.',
            '- Default: `"viajes"` para todos; `"global"` para `us_Administrador`.',
            '- Map `app → NOMBRE_APP_*` en `ConfiguracionApli.php` (se extiende',
            '  cuando exista la tienda).',
            '- HMAC y login O(1) funcionan igual en cualquier app.',
            '',
            '**Qué falta para activar multi-app (cuando llegue la tienda):**',
            '',
            '- A.3b (ruteo por `app`).',
            '- Crear `AdministradorDeTienda` como segundo grafo de app.',
            '- Ajustar el frontend para mostrar pestañas según `app`.',
            '',
            '**No se hace ahora.** Pero A.4 y A.5 no deben cerrar la puerta a A.3b.',
            'El grafo identidad, el campo `app` y el diseño de contextos por grafo',
            'ya soportan multi-app. Solo falta el ruteo.',
            '',
            '---',
            '',
            '## 5. PENDIENTES PARALELOS (no Fase A)',
            '',
            '**Piloto — calidad (media):**',
            '',
            '- Auditar estados colgados: reservas sin pasajero, DJ a medias,',
            '  edición de viaje a mitad.',
            '- Auditar estructuras nuevas con la regla de detección de',
            '  `prompt_seguridad.md` §5.9. Preventivo.',
            '',
            '**Plugin de pruebas (baja):**',
            '',
            '- Persistencia de la pestaña activa: `localStorage` → IndexedDB.',
            '- Pruebas 37/38 con `try/finally`.',
            '- Centralizar prefijos de prueba.',
            '- Secciones vacías: Rendiciones, Liquidaciones.',
            '',
            '**Framework Iteradores (baja, tanda propia):**',
            '',
            '- Dejar el Nodo limpio (mover `contexto_mascara` fuera).',
            '- JSON64 / XML64 con `guardar_parcial`.',
            '- `guardar_parcial` real por delta.',
            '- 256 contextos / producto de primos (si hace falta).',
            '- Iteradores con ID especial + ocupante.',
            '- Espejar `_hmi` y C.7-C.10 a JS.',
            '',
            '**Visualizador de grafo (baja):**',
            '',
            '- Fase 5: persistencia de posiciones/zoom/layout.',
            '- Colores para tipos inferidos por enlace.',
            '- Patrón de grilla adaptativo al zoom (opcional).',
            '',
            '---',
            '',
            '## 6. NOTAS CRÍTICAS',
            '',
            '- La app no toca bitmasks a mano. La seguridad emerge de la topología.',
            '- Los IDs numéricos del framework son efímeros. Solo los IDs especiales',
            '  (`us_<nombre>`, `aplicacion`, `indices`, etc.) son estables entre cargas.',
            '- Antes de destruir un nodo, desenlazar. `Nodo::eliminar` falla con',
            '  referencias entrantes.',
            '- Nodos se comparan por `->id()`. Nunca con `===`.',
            '- Datos como strings. Castear al leer.',
            '- En PHP 8.4, `mysqli_report(MYSQLI_REPORT_STRICT)` es default. Usar',
            '  `mysqli_report(OFF)` o `try/catch`.',
            '- Hostings compartidos: privilegios limitados. Testear en el hosting real.',
            '',
            '---',
            '',
            '## 7. REFERENCIAS',
            '',
            '- `prompt_piloto.md` — estructura de nodos, módulos, roles.',
            '- `prompt_framework_iteradores.md` — framework PHP + JS.',
            '- `prompt_seguridad.md` — topología, contextos, compartidos.',
            '- `prompt_sistema_scripts_v2.md` — sistema de cambios.',
            '- `iteradoresJS/prompts/prompt_plugin_piloto.md` — plugin.',
            '',
            '---',
            '',
            '**FIN DEL PLAN ACTUAL**',
        ],
    ],

    [
        'tipo' => 'reemplazar',
        'archivo' => 'Aplicacion/ConfiguracionApli.php',
        'descripcion' => 'ConfiguracionApli: VERSION_APP a 1.5piloto.84q',
        'buscar' => [
            '    public const VERSION_APP = "1.5piloto.84p";',
        ],
        'reemplazar' => [
            '    public const VERSION_APP = "1.5piloto.84q";',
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
if (!empty($bloques_fallidos)) {
    echo "Fallos: " . count($bloques_fallidos) . "\n";
    foreach ($bloques_fallidos as $f) echo "  - $f\n";
}
echo "\nListo.\n";