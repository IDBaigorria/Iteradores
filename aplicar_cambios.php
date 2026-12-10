<?php
/**
 * Aplicador — Extraer la estructura de nodos del docblock de
 * aplicacion_POST.php a prompts/prompt_estructura_nodos.md.
 *
 * Fix v4: agrega el paso 2.6 que faltaba (recorte de la "Sección
 * eliminada del docblock viejo"). El resto es idéntico a v3.
 *
 * Uso (raíz del proyecto): php aplicar_cambios.php
 */

$modo_estricto = true;
$raiz_proyecto = __DIR__;
$version_nueva = '1.5piloto.84y';
$htmls_a_bumpear = [];

function lf(string $s): string {
    return str_replace("\r\n", "\n", $s);
}

// ============================================================
// 1. Leer aplicacion_POST.php y extraer el docblock
// ============================================================

$ruta_post = $raiz_proyecto . '/aplicacion_POST.php';
if (!file_exists($ruta_post)) { echo "[FALLO] No se encontró aplicacion_POST.php\n"; exit(1); }
$texto_post = file_get_contents($ruta_post);
if ($texto_post === false) { echo "[FALLO] No se pudo leer aplicacion_POST.php\n"; exit(1); }

$pos_inicio = strpos($texto_post, '/**');
if ($pos_inicio === false) { echo "[FALLO] No se encontró el inicio del docblock.\n"; exit(1); }
$pos_fin = strpos($texto_post, '*/', $pos_inicio);
if ($pos_fin === false) { echo "[FALLO] No se encontró el fin del docblock.\n"; exit(1); }

$docblock = substr($texto_post, $pos_inicio + 3, $pos_fin - $pos_inicio - 3);

$lineas = explode("\n", $docblock);
$markdown = [];
foreach ($lineas as $linea) {
    $linea_limpia = preg_replace('/^\s*\* ?/', '', $linea);
    $markdown[] = rtrim($linea_limpia);
}
$md = implode("\n", $markdown);
$md = lf($md);
$md = trim($md);

// ============================================================
// 2. Helpers
// ============================================================

function recortar_entre(string &$texto, string $inicio, string $fin, string $reemplazo, string $desc): void {
    $inicio = lf($inicio);
    $fin = lf($fin);
    $pos_ini = strpos($texto, $inicio);
    if ($pos_ini === false) {
        echo "[FALLO] No se encontró inicio de: $desc\n";
        echo "        Buscado: " . substr($inicio, 0, 120) . "\n";
        exit(1);
    }
    $pos_fin = strpos($texto, $fin, $pos_ini + strlen($inicio));
    if ($pos_fin === false) {
        echo "[FALLO] No se encontró fin de: $desc\n";
        echo "        Buscado: " . substr($fin, 0, 120) . "\n";
        exit(1);
    }
    $texto = substr($texto, 0, $pos_ini) . $reemplazo . substr($texto, $pos_fin);
}

// ============================================================
// 2.1 — Intro
// ============================================================

$intro_nueva = lf(<<<'MD'
# Estructura de nodos del piloto

> **Documento de referencia.** Contiene la estructura de nodos del
> piloto tal como está hoy (post-v1.5piloto.84p, Fase A en curso).
> Se actualiza cuando cambia la estructura.
>
> Vive en `prompts/prompt_estructura_nodos.md`. Reemplaza al
> docblock gigante que vivía en `aplicacion_POST.php` hasta v84y.
> Se extrajo con un script (no se reescribió a mano) para no
> perder información.
>
> **Lo que se conserva completo:**
> - Grafos separados (app, credenciales, identidad) y persistencia SQL64.
> - Nodos raíz especiales (incluido `indices` de A.2).
> - Modelo topológico (contenedores por nivel) con ASCII y tablas por rol.
> - Nodo Usuario (raíz + `publico` + `privado` + espejo viejo + grafo
>   de credenciales + identidad).
> - Nodo Compartido por terminal.
> - Todos los tipos de nodo: Pasajero, Empresa, Vehículo, Piso, Asiento,
>   Viaje, Parada, TerminalViaje, Micro, Copia Vehículo, Venta Actual,
>   Asiento-en-Venta, Venta Persistente, Asiento-en-Venta Persistente,
>   Cupón, Rendición, Liquidación, Cancelación, Sesión.
> - Notas históricas por migración (v31, v32, etc.) donde aportan al
>   entendimiento actual.
>
> **Lo que se movió a otros lados:**
> - Sistema de "Volver" del modal genérico → `prompt_piloto.md` §6.6.
> - Notas de A.1, A.2, A.2b, A.3a → `plan_actual.md` §8.5.
> - "Estado al cierre de v82d" → resumido en `plan_actual.md` y
>   `prompt_historial_piloto.md`.
> - "Sección eliminada del docblock viejo" → preservada en el
>   historial de git de este archivo.

## Estructura de nodos actual
MD);

$pos_estructura = strpos($md, '## Estructura de nodos actual');
if ($pos_estructura === false) {
    echo "[FALLO] No se encontró '## Estructura de nodos actual' en \$md.\n";
    exit(1);
}
$md = $intro_nueva . substr($md, $pos_estructura + strlen('## Estructura de nodos actual'));

// ============================================================
// 2.2 — Modelo de dos capas
// ============================================================

$bloque_2capas_nuevo = lf(<<<'MD'
### Modelo de dos capas: viejo + nuevo coexisten

> **Resumen.** Los datos del usuario cuelgan de contenedores por
> nivel de exposición (`publico`, `privado`,
> `compartido_con_<terminal>`). El modelo viejo (enlaces directos
> al nodo usuario) sigue existiendo como espejo de los MISMOS
> nodos físicos. El detalle completo está en "Modelo topológico"
> al final de este documento.

MD);

recortar_entre(
    $md,
    '### Modelo de dos capas: viejo + nuevo coexisten',
    '### Nodos raíz especiales',
    $bloque_2capas_nuevo,
    'bloque "Modelo de dos capas"'
);

// ============================================================
// 2.3 — IMPORTANTE
// ============================================================

$bloque_importante_nuevo = lf(<<<'MD'
> **Modelo viejo + modelo nuevo coexisten.** Los enlaces viejos y
> los nuevos apuntan a los MISMOS nodos físicos. El detalle está
> en "Modelo topológico" al final de este documento.

MD);

recortar_entre(
    $md,
    '**IMPORTANTE — modelo viejo + modelo nuevo coexisten.**',
    '#### Enlaces en la raíz del nodo usuario',
    $bloque_importante_nuevo,
    'bloque "IMPORTANTE"'
);

// ============================================================
// 2.4 — Sistema de Volver
// ============================================================

recortar_entre(
    $md,
    '## Sistema de "Volver" en el modal genérico',
    '## Estado al cierre de v1.5piloto.82d',
    '',
    'bloque "Sistema de Volver"'
);

// ============================================================
// 2.5 — Estado v82d
// ============================================================

$nota_v82d = lf(<<<'MD'
> **Nota de versión (v82d).** El arco de cancelaciones en
> compartidos + persistencia robusta (v81t-82d) está resumido en
> `plan_actual.md` §8.10 y en `prompt_historial_piloto.md`. Las
> entradas A.1, A.2, A.2b y A.3a están en `plan_actual.md` §8.5.

MD);

recortar_entre(
    $md,
    '## Estado al cierre de v1.5piloto.82d',
    '**A.1 (v1.5piloto.84j): grafo identidad.**',
    $nota_v82d,
    'bloque "Estado al cierre v82d"'
);

// ============================================================
// 2.6 — Sección eliminada del docblock viejo (FALTABA)
// ============================================================

$nota_elim = lf(<<<'MD'
> **Sección vieja removida en v84y.** El modelo pre-B1
> (docblock anterior a las Fases B1-B3) fue eliminado de este
> documento. La versión histórica está en el historial de git
> de `aplicacion_POST.php`.

MD);

recortar_entre(
    $md,
    '#### Sección eliminada del docblock viejo',
    '### Nodo Compartido',
    $nota_elim,
    '"Sección eliminada del docblock viejo"'
);

// ============================================================
// 2.7 — A.1-A.3a (borrar hasta el final del md)
// ============================================================

$pos_a1 = strpos($md, '**A.1 (v1.5piloto.84j): grafo identidad.**');
if ($pos_a1 === false) {
    echo "[FALLO] No se encontró '**A.1 (v1.5piloto.84j): grafo identidad.**'.\n";
    exit(1);
}
$md = rtrim(substr($md, 0, $pos_a1));

$md = preg_replace("/\n{3,}/", "\n\n", $md);
$md = trim($md);

// ============================================================
// 2.8 — Verificaciones
// ============================================================

$marcas_prohibidas = [
    '#### Sección eliminada del docblock viejo',
    '## Sistema de "Volver" en el modal genérico',
    '## Estado al cierre de v1.5piloto.82d',
    '**A.1 (v1.5piloto.84j): grafo identidad.**',
    '**A.2 (v1.5piloto.84l): HMAC índice O(1).**',
    '**A.2b (v1.5piloto.84n): optimización de cargas en login.**',
    '**A.3a (v1.5piloto.84p): columna App en el panel admin.**',
    '@package   Iteradores',
    '@since     1.5piloto.1',
];
foreach ($marcas_prohibidas as $marca) {
    if (strpos($md, $marca) !== false) {
        echo "[FALLO] El markdown todavía contiene: $marca\n";
        exit(1);
    }
}

$tipos_nodo = [
    'Nodo Usuario', 'Nodo Compartido', 'Nodo Pasajero', 'Nodo Empresa',
    'Nodo Vehículo', 'Nodo Piso', 'Nodo Asiento', 'Nodo Viaje',
    'Nodo Parada', 'Nodo TerminalViaje', 'Nodo Micro', 'Nodo Copia Vehículo',
    'Nodo Venta Actual', 'Nodo Asiento-en-Venta', 'Nodo Venta Persistente',
    'Nodo Asiento-en-Venta Persistente', 'Nodo Cupón', 'Nodo Rendición',
    'Nodo Liquidación', 'Nodo Cancelación', 'Nodo Sesión',
];
$faltantes = [];
foreach ($tipos_nodo as $tipo) {
    if (stripos($md, $tipo) === false) { $faltantes[] = $tipo; }
}
if (!empty($faltantes)) {
    echo "[FALLO] Faltan tipos de nodo en el markdown extraído:\n";
    foreach ($faltantes as $t) echo "  - $t\n";
    exit(1);
}

// ============================================================
// 2.9 — Apéndice
// ============================================================

$apendice = lf(<<<'MD'

---

## Apéndice: grafo identidad y nodo `indices` (Fase A, v84j-v84l)

> Resumen de los cambios estructurales de la Fase A que no estaban
> en el docblock original. El detalle completo vive en
> `plan_actual.md` §8.5.

### Grafo `AdministradorDeViajes_identidad` (A.1, v84j)

Tercer grafo, independiente de app y credenciales. Contiene un
perfil liviano por usuario. Se crea con `app:migrar_a_identidad`
o `index.php?migrar_a_identidad=1`. Estructura:

```
identidad
├── usuarios                       (raíz)
│   └── <nombre> → us_<nombre>     (un nodo por usuario)
│       ├── app → "global" | "viajes"
│       ├── nivel → "admin" | "dueno" | "terminal" | "soporte"
│       ├── nombre_real → ...
│       ├── email → ...
│       ├── dueno → <nombre_dueno> (solo terminal)
│       └── duenos (contenedor)    (solo soporte)
└── indices                        (raíz)
    └── codigos_hmac (contenedor)  (A.2, v84l)
        └── <hmac> → us_<nombre>   (índice del login por código)
```

- **`app`**: `"global"` para `us_Administrador`, `"viajes"` para el
  resto. Se usa para el ruteo por app (Fase A.3b, postergada).
- **`indices/codigos_hmac`**: índice HMAC del login por código
  (`HMAC(codigo, secreto)` → `us_<nombre>`). Se puebla con el uso
  (primer login exitoso o cambio de código). Fallback O(N) para
  usuarios no indexados.
- **A.4** moverá `Usuarios/`, `Sesiones/`, `Autenticacion/` y
  `GrafoCredenciales.php` al framework. **A.5** eliminará la raíz
  `usuarios` de los grafos app y credenciales. Hasta entonces, el
  grafo identidad convive con los otros dos.

### Persistencia del grafo identidad

El grafo identidad usa SQL64, igual que app y credenciales. Los
tres grafos son independientes: cada uno tiene sus propias tablas
`nodo_contexto`, `adyacente_contexto` y `contexto`.

MD);

$md .= $apendice;

// ============================================================
// 3. Docblock corto
// ============================================================

$docblock_corto = lf(<<<'PHP'
/**
 * Manejador de peticiones POST (API interna).
 *
 * Invocado por index.php cuando se recibe un POST con 'accion'.
 * Delega al enrutador central con los datos recibidos.
 *
 * **La estructura de nodos del piloto vive en
 * `prompts/prompt_estructura_nodos.md`.** Este archivo la
 * referencia, no la duplica. Cuando cambia la estructura de
 * nodos, actualizar ese archivo, no este docblock.
 *
 * Los grafos separados (app, credenciales, identidad), los
 * nodos raíz especiales (incluido `indices` de A.2), el modelo
 * topológico por niveles y todos los tipos de nodo (Usuario,
 * Pasajero, Empresa, Vehículo, Viaje, Venta, Rendición,
 * Liquidación, Cancelación, etc.) están documentados ahí.
 *
 * @author Ignacio David Baigorria
 * @package Iteradores
 * @since 1.5piloto.1
 * @version 1.5piloto.84y
 */
PHP);

$texto_post_nuevo = substr($texto_post, 0, $pos_inicio)
    . $docblock_corto
    . substr($texto_post, $pos_fin + 2);

if (strlen($texto_post_nuevo) >= strlen($texto_post)) {
    echo "[FALLO] El aplicacion_POST.php nuevo no es más corto.\n";
    exit(1);
}

// ============================================================
// 4. Cambios en otros archivos
// ============================================================

$cambios = [
    [
        'tipo' => 'reemplazar',
        'archivo' => 'prompts/prompt_piloto.md',
        'descripcion' => '§2: aplicacion_POST.php delega la estructura de nodos',
        'buscar' => [
            '- `aplicacion_POST.php`: manejador de POST. **Contiene la documentación',
            '  viva de la estructura de nodos en un gran bloque PHPDoc.**',
        ],
        'reemplazar' => [
            '- `aplicacion_POST.php`: manejador de POST. **La estructura de nodos',
            '  vive en `prompts/prompt_estructura_nodos.md`.**',
        ],
    ],
    [
        'tipo' => 'reemplazar',
        'archivo' => 'prompts/prompt_piloto.md',
        'descripcion' => '§2: agregar los prompts nuevos a la lista',
        'buscar' => [
            '**`prompts/`:**',
            '- `prompt_framework_iteradores.md`: sobre el framework.',
            '- `prompt_piloto.md`: este archivo.',
            '- `prompt_sistema_scripts.md`: sobre el sistema de scripts.',
            '- `prompt_continuidad_proyecto.md`: stub histórico. Ver su contenido para',
            '  más detalle.',
        ],
        'reemplazar' => [
            '**`prompts/`:**',
            '- `prompt_framework_iteradores.md`: sobre el framework.',
            '- `prompt_piloto.md`: este archivo.',
            '- `prompt_sistema_scripts_v2.md`: sobre el sistema de scripts.',
            '- `prompt_estructura_nodos.md`: estructura de nodos del piloto.',
            '- `prompt_seguridad.md`: seguridad por topología.',
            '- `migraciones.md`: secuencia de migraciones.',
            '- `plan_actual.md`: fuente de verdad sobre dónde estamos.',
            '- `prompt_historial_piloto.md`: historial de versiones del piloto.',
            '- `prompt_historial_iteradores.md`: historial del framework.',
            '- `prompt_historial_seguridad.md`: historial de seguridad.',
        ],
    ],
    [
        'tipo' => 'reemplazar',
        'archivo' => 'prompts/prompt_piloto.md',
        'descripcion' => '§6: agregar "Sistema de Volver" del modal genérico',
        'buscar' => [
            '### 6.6 URLs de impresión',
        ],
        'reemplazar' => [
            '### 6.6 Sistema de "Volver" en el modal genérico',
            '',
            'A partir de v1.5piloto.32, `abrir_modal_generico()` acepta un',
            'tercer parámetro opcional `on_volver` (callback). Si se pasa,',
            'el botón "← Volver" aparece en el header del modal (a la',
            'izquierda del título). Al pulsarlo, se ejecuta el callback',
            'sin cerrar el modal; el callback es responsable de reabrir el',
            'modal anterior.',
            '',
            'Convenciones:',
            '- **X (cerrar)**: siempre cierra todo el flujo y limpia el callback.',
            '- **Volver**: ejecuta el callback y NO cierra el modal. Si no',
            '  hay callback, no se muestra el botón.',
            '- **Cancelar** en formularios: si hay callback, se comporta como',
            '  "Volver"; si no, como "X". Se implementa llamando a',
            '  `volver_modal_generico()` si `on_volver_modal` está seteado,',
            '  y a `cerrar_modal_generico()` si no.',
            '',
            'El sistema no usa pila: solo hay un nivel de callback activo.',
            'Alcanza para los flujos actuales (máximo 2 niveles: modal',
            'raíz → sub-modal). Si en el futuro se necesita más',
            'profundidad, se puede convertir en pila sin cambiar la API',
            'pública.',
            '',
            '### 6.7 URLs de impresión',
        ],
    ],
    [
        'tipo' => 'reemplazar',
        'archivo' => 'prompts/plan_actual.md',
        'descripcion' => 'Plan actual: nota de la tanda (estructura de nodos)',
        'buscar' => [
            '- `migraciones.md` documenta A.1 (`migrar_a_identidad`) en nueva §6.2 "Migración a identidad"; §6 renombrada a "Migraciones especiales y reparaciones"; §7 con excepción de `nombre_solicitante`; entrada v84j en §8 (v84x).',
        ],
        'reemplazar' => [
            '- `migraciones.md` documenta A.1 (`migrar_a_identidad`) en nueva §6.2 "Migración a identidad"; §6 renombrada a "Migraciones especiales y reparaciones"; §7 con excepción de `nombre_solicitante`; entrada v84j en §8 (v84x).',
            '- Estructura de nodos extraída de `aplicacion_POST.php` a `prompts/prompt_estructura_nodos.md`. Docblock del archivo reducido de ~1500 a ~40 líneas. Sistema de "Volver" movido a `prompt_piloto.md §6.6`; notas A.1-A.3a referenciadas a `plan_actual.md §8.5`; apéndice con grafo identidad + `indices` (v84y).',
        ],
    ],
];

// ============================================================
// 5. Runner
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

$archivos_a_escribir[$ruta_post] = [normalizar_a_unix($texto_post_nuevo), detectar_eol($texto_post)];

$creaciones[] = [
    'tipo' => 'crear',
    'archivo' => 'prompts/prompt_estructura_nodos.md',
    'descripcion' => 'Estructura de nodos del piloto (extraída del docblock)',
    'contenido' => explode("\n", $md),
];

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
echo "aplicacion_POST.php: " . strlen($texto_post) . " -> " . strlen($texto_post_nuevo) . " bytes\n";
echo "prompt_estructura_nodos.md: " . strlen($md) . " bytes\n";
if (!empty($bloques_fallidos)) {
    echo "Fallos: " . count($bloques_fallidos) . "\n";
    foreach ($bloques_fallidos as $f) echo "  - $f\n";
}
echo "\nListo.\n";
