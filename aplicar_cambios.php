<?php
/**
 * Aplicador — A.1: grafo identidad + comando app:migrar_a_identidad.
 *
 * Uso (raíz del proyecto): php aplicar_cambios.php
 */

$modo_estricto = true;
$raiz_proyecto = __DIR__;
$version_nueva = '1.5piloto.84j';
$htmls_a_bumpear = [];

$cambios = [

    // ────────────────────────────────────────────────────────────
    // B1: ConfiguracionApli.php — VERSION_APP
    // ────────────────────────────────────────────────────────────
    [
        'tipo' => 'reemplazar',
        'archivo' => 'Aplicacion/ConfiguracionApli.php',
        'descripcion' => 'ConfiguracionApli: VERSION_APP a 1.5piloto.84j',
        'buscar' => [
            '    public const VERSION_APP = "1.5piloto.83q";',
        ],
        'reemplazar' => [
            '    public const VERSION_APP = "1.5piloto.84j";',
        ],
    ],

    // ────────────────────────────────────────────────────────────
    // B2: ConfiguracionApli.php — NOMBRE_APP_IDENTIDAD
    // ────────────────────────────────────────────────────────────
    [
        'tipo' => 'reemplazar',
        'archivo' => 'Aplicacion/ConfiguracionApli.php',
        'descripcion' => 'ConfiguracionApli: agregar NOMBRE_APP_IDENTIDAD',
        'buscar' => [
            '    public const NOMBRE_APP_CREDENCIALES = self::NOMBRE_APP . "_credenciales";',
        ],
        'reemplazar' => [
            '    public const NOMBRE_APP_CREDENCIALES = self::NOMBRE_APP . "_credenciales";',
            '',
            '    /**',
            '     * Nombre del grafo de identidad.',
            '     *',
            '     * Registro liviano de usuarios, independiente del grafo',
            '     * de la aplicación y del de credenciales. Contiene, por',
            '     * cada usuario, solo: `app`, `nivel`, `nombre_real`,',
            '     * `email`, `dueno` (terminal) y `duenos` (soporte).',
            '     *',
            '     * Su función es reemplazar al nodo raíz `usuarios` de',
            '     * los grafos app y credenciales para eliminar la carga',
            '     * total encubierta del admin (ver A.5). El `app` de',
            '     * cada perfil se usa como parámetro de ruteo para',
            '     * decidir qué grafo de aplicación cargar en cada',
            '     * request (ver A.3).',
            '     *',
            '     * El punto de unión con los otros grafos es el',
            '     * `nombre_usuario` (clave del enlace en `usuarios`).',
            '     *',
            '     * @var string',
            '     * @since 1.5piloto.84j (A.1)',
            '     */',
            '    public const NOMBRE_APP_IDENTIDAD = self::NOMBRE_APP . "_identidad";',
        ],
    ],

    // ────────────────────────────────────────────────────────────
    // B3: Migraciones/Funciones.php — agregar detectar + aplicar + helpers
    // ────────────────────────────────────────────────────────────
    [
        'tipo' => 'reemplazar',
        'archivo' => 'Aplicacion/Migraciones/Funciones.php',
        'descripcion' => 'Funciones.php: agregar detectar_identidad + aplicar_migracion_identidad + helpers',
        'buscar' => [
            'function aplicar_migracion_repuntado_compartido(string $token): array {',
            '    $res = Controlador::ejecutar_comando(\'app:repuntar_terminales_compartido\', [\'dueno\' => \'todos\', \'terminal\' => \'todos\']);',
            '    if (!is_array($res)) {',
            '        return [\'exito\' => false, \'detalles\' => [\'El comando no devolvió un resumen válido.\']];',
            '    }',
            '    if (!empty($res[\'errores\'])) {',
            '        return [\'exito\' => false, \'detalles\' => $res];',
            '    }',
            '    return [\'exito\' => true, \'detalles\' => $res];',
            '}',
            '?>',
        ],
        'reemplazar' => [
            'function aplicar_migracion_repuntado_compartido(string $token): array {',
            '    $res = Controlador::ejecutar_comando(\'app:repuntar_terminales_compartido\', [\'dueno\' => \'todos\', \'terminal\' => \'todos\']);',
            '    if (!is_array($res)) {',
            '        return [\'exito\' => false, \'detalles\' => [\'El comando no devolvió un resumen válido.\']];',
            '    }',
            '    if (!empty($res[\'errores\'])) {',
            '        return [\'exito\' => false, \'detalles\' => $res];',
            '    }',
            '    return [\'exito\' => true, \'detalles\' => $res];',
            '}',
            '',
            '// ============================================================',
            '// GRAFO IDENTIDAD (A.1, v1.5piloto.84j)',
            '// ============================================================',
            '',
            '/**',
            ' * ¿Está aplicada la migración al grafo identidad?',
            ' *',
            ' * Criterio: el grafo identidad existe. Si la app tiene 0',
            ' * usuarios, trivialmente aplicada. Si la app tiene >0,',
            ' * exige que el grafo identidad exista.',
            ' *',
            ' * Para re-migrar (por ejemplo si la migración falló a',
            ' * mitad), usar app:migracion_limpiar_marcadores y',
            ' * volver a correr. La migración es idempotente.',
            ' *',
            ' * @param string $token',
            ' * @return bool',
            ' */',
            'function detectar_identidad(string $token): bool {',
            '    $raiz_app = Nodo::nodo_por_id(\'usuarios\');',
            '    $total_usuarios = 0;',
            '    if ($raiz_app) {',
            '        $total_usuarios = count((array)$raiz_app->adyacentes());',
            '    }',
            '    if ($total_usuarios === 0) return true;',
            '    return Controlador::existe(ConfiguracionApli::NOMBRE_APP_IDENTIDAD);',
            '}',
            '',
            '/**',
            ' * Aplica la migración al grafo identidad.',
            ' *',
            ' * Crea el grafo AdministradorDeViajes_identidad con:',
            ' *   - Nodo raíz `usuarios` (contenedor).',
            ' *   - Nodo raíz `indices` (vacío, para A.2).',
            ' *   - Un perfil `us_<nombre>` por usuario del grafo app.',
            ' *',
            ' * Idempotente: si el grafo identidad ya existe, actualiza',
            ' * los perfiles existentes y crea los que falten. Si el',
            ' * `app` ya estaba seteado en un perfil, lo respeta.',
            ' *',
            ' * Extrae los datos del grafo app (que tiene que estar',
            ' * cargado en memoria). Si `usuarios` no está disponible',
            ' * (carga parcial de dueño o terminal), fuerza carga total',
            ' * antes de leer. Al terminar, restaura el grafo app con',
            ' * los mismos contextos que tenía.',
            ' *',
            ' * @param string $token',
            ' * @return array{exito: bool, detalles: array, error?: string}',
            ' */',
            'function aplicar_migracion_identidad(string $token): array {',
            '    $nombre_app = ConfiguracionApli::NOMBRE_APP;',
            '    $nombre_id = ConfiguracionApli::NOMBRE_APP_IDENTIDAD;',
            '',
            '    // 1. Garantizar que `usuarios` del app esté cargado.',
            '    if (!Nodo::nodo_por_id(\'usuarios\')) {',
            '        $ok_app = Controlador::cargar($nombre_app);',
            '        if ($ok_app !== true) {',
            '            return [\'exito\' => false, \'error\' => \'No se pudo cargar el grafo app completo.\', \'detalles\' => []];',
            '        }',
            '    }',
            '',
            '    // 2. Extraer perfiles del app cargado.',
            '    $perfiles = _extraer_perfiles_para_identidad();',
            '    if ($perfiles === null) {',
            '        return [\'exito\' => false, \'error\' => \'No se pudo leer el grafo app.\', \'detalles\' => []];',
            '    }',
            '',
            '    // 3. Guardar contextos del app para restaurar al final.',
            '    $contextos_previos = Controlador::contextos_cargados();',
            '',
            '    // 4. Cargar (o vaciar) el grafo identidad.',
            '    Controlador::establecer_metodo(\'SQL64\');',
            '    $existia_id = Controlador::existe($nombre_id);',
            '    $ok_carga_id = Controlador::cargar($nombre_id);',
            '    if ($existia_id && $ok_carga_id !== true) {',
            '        // Restaurar app y abortar.',
            '        if (!empty($contextos_previos)) {',
            '            Controlador::cargar_parcial($nombre_app, $contextos_previos);',
            '        } else {',
            '            Controlador::cargar($nombre_app);',
            '        }',
            '        return [\'exito\' => false, \'error\' => \'No se pudo cargar el grafo identidad existente.\', \'detalles\' => []];',
            '    }',
            '',
            '    // 5. Asegurar nodos raíz.',
            '    $raiz_usuarios_id = Nodo::nodo_por_id(\'usuarios\');',
            '    if (!$raiz_usuarios_id) {',
            '        $raiz_usuarios_id = Nodo::crear_con_id(\'usuarios\');',
            '    }',
            '    if (!Nodo::nodo_por_id(\'indices\')) {',
            '        Nodo::crear_con_id(\'indices\');',
            '    }',
            '',
            '    // 6. Escribir perfiles.',
            '    $creados = 0;',
            '    $actualizados = 0;',
            '    $saltados = 0;',
            '    $errores = [];',
            '',
            '    foreach ($perfiles as $nombre => $datos) {',
            '        $nombre = (string)$nombre;',
            '        if ($nombre === \'\') { $saltados++; continue; }',
            '',
            '        $id_especial = \'us_\' . $nombre;',
            '        $nodo = Nodo::nodo_por_id($id_especial);',
            '        $es_nuevo = false;',
            '        if (!$nodo) {',
            '            $nodo = Nodo::crear_con_dato_e_id($nombre, $id_especial);',
            '            if (!$nodo) { $errores[] = "No se pudo crear $nombre"; $saltados++; continue; }',
            '            $es_nuevo = true;',
            '        }',
            '',
            '        // nivel',
            '        _escribir_campo_identidad($nodo, \'nivel\', (string)($datos[\'nivel\'] ?? \'\'));',
            '',
            '        // nombre_real / email (opcionales)',
            '        if (!empty($datos[\'nombre_real\'])) _escribir_campo_identidad($nodo, \'nombre_real\', (string)$datos[\'nombre_real\']);',
            '        if (!empty($datos[\'email\'])) _escribir_campo_identidad($nodo, \'email\', (string)$datos[\'email\']);',
            '',
            '        // dueno (solo terminal)',
            '        if (!empty($datos[\'dueno\'])) _escribir_campo_identidad($nodo, \'dueno\', (string)$datos[\'dueno\']);',
            '',
            '        // duenos (contenedor, solo soporte)',
            '        if (!empty($datos[\'duenos\']) && is_array($datos[\'duenos\'])) {',
            '            $cont_duenos = $nodo->adyacente(\'duenos\');',
            '            if (!$cont_duenos) {',
            '                $cont_duenos = Nodo::crear_con_dato(\'\');',
            '                $nodo->_adyacente_en($cont_duenos, \'duenos\');',
            '            }',
            '            foreach ($datos[\'duenos\'] as $d) {',
            '                $d = (string)$d;',
            '                if ($d === \'\') continue;',
            '                if (!$cont_duenos->adyacente($d)) {',
            '                    $cont_duenos->_adyacente_en(Nodo::crear_con_dato($d), $d);',
            '                }',
            '            }',
            '        }',
            '',
            '        // app: respetar el que ya tenía, si no, default',
            '        $nodo_app_actual = $nodo->adyacente(\'app\');',
            '        if (!$nodo_app_actual) {',
            '            $app_default = ($nombre === ConfiguracionApli::NOMBRE_ADMIN) ? \'global\' : \'viajes\';',
            '            $nodo->_adyacente_en(Nodo::crear_con_dato($app_default), \'app\');',
            '        }',
            '',
            '        // Enlace desde la raíz `usuarios` de identidad.',
            '        if ($raiz_usuarios_id && !$raiz_usuarios_id->adyacente($nombre)) {',
            '            $raiz_usuarios_id->_adyacente_en($nodo, $nombre);',
            '        }',
            '',
            '        if ($es_nuevo) $creados++; else $actualizados++;',
            '    }',
            '',
            '    // 7. Guardar identidad.',
            '    $ok_guardar = Controlador::guardar($nombre_id);',
            '',
            '    // 8. Restaurar app.',
            '    if (!empty($contextos_previos)) {',
            '        Controlador::cargar_parcial($nombre_app, $contextos_previos);',
            '    } else {',
            '        Controlador::cargar($nombre_app);',
            '    }',
            '',
            '    if (!$ok_guardar) {',
            '        return [',
            '            \'exito\' => false,',
            '            \'error\' => \'No se pudo guardar el grafo identidad. Revisá el log de persistencia.\',',
            '            \'detalles\' => [\'creados\' => $creados, \'actualizados\' => $actualizados, \'saltados\' => $saltados, \'errores\' => $errores],',
            '        ];',
            '    }',
            '',
            '    return [',
            '        \'exito\' => true,',
            '        \'detalles\' => [',
            '            \'creados\' => $creados,',
            '            \'actualizados\' => $actualizados,',
            '            \'saltados\' => $saltados,',
            '            \'errores\' => $errores,',
            '        ],',
            '    ];',
            '}',
            '',
            '/**',
            ' * Extrae los perfiles para el grafo identidad desde el',
            ' * grafo app cargado en memoria. Devuelve un array',
            ' * nombre_usuario => [nivel, nombre_real, email, dueno, duenos].',
            ' *',
            ' * No incluye `app` (eso lo decide aplicar_migracion_identidad,',
            ' * respetando el que ya estuviera seteado).',
            ' *',
            ' * @return array|null Null si no hay raíz `usuarios` en memoria.',
            ' */',
            'function _extraer_perfiles_para_identidad(): ?array {',
            '    $raiz = Nodo::nodo_por_id(\'usuarios\');',
            '    if (!$raiz) return null;',
            '',
            '    $perfiles = [];',
            '    foreach ((array)$raiz->adyacentes() as $nombre => $nodo_usuario) {',
            '        $nombre = (string)$nombre;',
            '        if ($nombre === \'\') continue;',
            '',
            '        // nivel: buscar en raíz o en publico',
            '        $nivel_nodo = $nodo_usuario->adyacente(\'nivel\');',
            '        if (!$nivel_nodo) {',
            '            $publico = $nodo_usuario->adyacente(\'publico\');',
            '            if ($publico) $nivel_nodo = $publico->adyacente(\'nivel\');',
            '        }',
            '        $nivel = $nivel_nodo ? (string)$nivel_nodo->dato() : \'\';',
            '',
            '        // nombre_real',
            '        $nr_nodo = $nodo_usuario->adyacente(\'nombre_real\');',
            '        if (!$nr_nodo) {',
            '            $publico = $nodo_usuario->adyacente(\'publico\');',
            '            if ($publico) $nr_nodo = $publico->adyacente(\'nombre_real\');',
            '        }',
            '        $nombre_real = $nr_nodo ? (string)$nr_nodo->dato() : \'\';',
            '',
            '        // email',
            '        $em_nodo = $nodo_usuario->adyacente(\'email\');',
            '        if (!$em_nodo) {',
            '            $publico = $nodo_usuario->adyacente(\'publico\');',
            '            if ($publico) $em_nodo = $publico->adyacente(\'email\');',
            '        }',
            '        $email = $em_nodo ? (string)$em_nodo->dato() : \'\';',
            '',
            '        // dueno (solo terminal)',
            '        $dueno = \'\';',
            '        if ($nivel === \'terminal\') {',
            '            $d_nodo = $nodo_usuario->adyacente(\'dueno\');',
            '            if ($d_nodo) $dueno = (string)$d_nodo->dato();',
            '        }',
            '',
            '        // duenos (solo soporte)',
            '        $duenos = [];',
            '        if ($nivel === \'soporte\') {',
            '            $ds_nodo = $nodo_usuario->adyacente(\'duenos\');',
            '            if ($ds_nodo) {',
            '                foreach ((array)$ds_nodo->adyacentes() as $n => $_) {',
            '                    $duenos[] = (string)$n;',
            '                }',
            '            }',
            '        }',
            '',
            '        $perfiles[$nombre] = [',
            '            \'nivel\' => $nivel,',
            '            \'nombre_real\' => $nombre_real,',
            '            \'email\' => $email,',
            '            \'dueno\' => $dueno,',
            '            \'duenos\' => $duenos,',
            '        ];',
            '    }',
            '    return $perfiles;',
            '}',
            '',
            '/**',
            ' * Escribe un campo string en un nodo perfil. Si ya existe,',
            ' * actualiza el dato; si no, crea el nodo hijo.',
            ' *',
            ' * @param Nodo   $nodo',
            ' * @param string $campo',
            ' * @param string $valor',
            ' * @return void',
            ' */',
            'function _escribir_campo_identidad(Nodo $nodo, string $campo, string $valor): void {',
            '    $actual = $nodo->adyacente($campo);',
            '    if ($actual) {',
            '        $actual->_dato($valor);',
            '    } else {',
            '        $nodo->_adyacente_en(Nodo::crear_con_dato($valor), $campo);',
            '    }',
            '}',
            '?>',
        ],
    ],

    // ────────────────────────────────────────────────────────────
    // B4: Migraciones/Registro.php — entrada identidad
    // ────────────────────────────────────────────────────────────
    [
        'tipo' => 'reemplazar',
        'archivo' => 'Aplicacion/Migraciones/Registro.php',
        'descripcion' => 'Registro.php: agregar entrada identidad',
        'buscar' => [
            '        \'repuntado_compartido\' => [',
            '            \'nombre\' => \'Repuntado de terminales al compartido\',',
            '            \'descripcion\' => \'Cambia el enlace `dueno` de cada terminal para que apunte al contenedor `compartido_con_<terminal>` en vez del nodo del dueño real. Activa el aislamiento por topología.\',',
            '            \'detectar\' => \'detectar_repuntado_compartido\',',
            '            \'aplicar\' => \'aplicar_migracion_repuntado_compartido\',',
            '        ],',
            '    ];',
        ],
        'reemplazar' => [
            '        \'repuntado_compartido\' => [',
            '            \'nombre\' => \'Repuntado de terminales al compartido\',',
            '            \'descripcion\' => \'Cambia el enlace `dueno` de cada terminal para que apunte al contenedor `compartido_con_<terminal>` en vez del nodo del dueño real. Activa el aislamiento por topología.\',',
            '            \'detectar\' => \'detectar_repuntado_compartido\',',
            '            \'aplicar\' => \'aplicar_migracion_repuntado_compartido\',',
            '        ],',
            '        \'identidad\' => [',
            '            \'nombre\' => \'Grafo identidad\',',
            '            \'descripcion\' => \'Crea el grafo AdministradorDeViajes_identidad con el nodo raíz usuarios, el nodo indices vacío, y un perfil liviano us_<nombre> por usuario (app, nivel, nombre_real, email, dueno, duenos). Idempotente.\',',
            '            \'detectar\' => \'detectar_identidad\',',
            '            \'aplicar\' => \'aplicar_migracion_identidad\',',
            '        ],',
            '    ];',
        ],
    ],

    // ────────────────────────────────────────────────────────────
    // B5: Migraciones/Comandos.php — comando app:migrar_a_identidad
    // ────────────────────────────────────────────────────────────
    [
        'tipo' => 'reemplazar',
        'archivo' => 'Aplicacion/Migraciones/Comandos.php',
        'descripcion' => 'Comandos.php: agregar app:migrar_a_identidad',
        'buscar' => [
            '        return [\'marcados\' => $marcados, \'saltados\' => $saltados, \'errores\' => $errores];',
            '    }, null, false);',
            '}',
            '',
            '/**',
            ' * Devuelve el nodo contenedor aplicacion/migraciones, o null.',
        ],
        'reemplazar' => [
            '        return [\'marcados\' => $marcados, \'saltados\' => $saltados, \'errores\' => $errores];',
            '    }, null, false);',
            '',
            '    // ─── app:migrar_a_identidad ─────────────────────────',
            '    //',
            '    // A.1 (v1.5piloto.84j). Crea el grafo',
            '    // AdministradorDeViajes_identidad con un perfil',
            '    // liviano por usuario. No toca el grafo app ni',
            '    // credenciales. Idempotente. Ver plan_actual.md §8.5.',
            '    //',
            '    // Delega en aplicar_migracion_identidad (Funciones.php),',
            '    // que hace la extracción + escritura + restauración del',
            '    // grafo app. El marcador de "aplicada" lo pone el',
            '    // contenedor de migraciones como con cualquier otra.',
            '    Controlador::registrar_comando(\'app:migrar_a_identidad\', function(string $token, array $args) {',
            '        if (!function_exists(\'aplicar_migracion_identidad\')) {',
            '            return [\'exito\' => false, \'error\' => \'Helper aplicar_migracion_identidad no disponible.\'];',
            '        }',
            '        $res = aplicar_migracion_identidad($token);',
            '        if (empty($res[\'exito\'])) {',
            '            return $res;',
            '        }',
            '        return $res;',
            '    }, null, false);',
            '}',
            '',
            '/**',
            ' * Devuelve el nodo contenedor aplicacion/migraciones, o null.',
        ],
    ],

    // ────────────────────────────────────────────────────────────
    // B6: index.php — bloque ?migrar_a_identidad=1
    // ────────────────────────────────────────────────────────────
    [
        'tipo' => 'reemplazar',
        'archivo' => 'index.php',
        'descripcion' => 'index.php: bloque ?migrar_a_identidad=1',
        'buscar' => [
            '} else {',
            '    // Primera ejecución: no existe el grafo. Se crea vacío.',
            '    guardar_ambos($nombre_app);',
            '}',
        ],
        'reemplazar' => [
            '} else {',
            '    // Primera ejecución: no existe el grafo. Se crea vacío.',
            '    guardar_ambos($nombre_app);',
            '}',
            '',
            '// ==== Migración al grafo identidad (A.1, v1.5piloto.84j) ====',
            '// Crea el grafo AdministradorDeViajes_identidad y migra',
            '// los perfiles de usuario (app, nivel, nombre_real, email,',
            '// dueno, duenos). Idempotente. Solo admin/soporte.',
            '//',
            '// La versión "de producción" es el comando',
            '// app:migrar_a_identidad (para la pestaña Grafo); este',
            '// bloque es el atajo para correrla desde el navegador',
            '// sin pasar por la UI. Mismo patrón que ?auditar_topologia=1.',
            '//',
            '// Uso: index.php?migrar_a_identidad=1&nombre_solicitante=<admin_o_soporte>',
            '// En local se puede omitir nombre_solicitante.',
            'if (isset($_GET[\'migrar_a_identidad\'])) {',
            '    header(\'Content-Type: text/plain; charset=utf-8\');',
            '',
            '    $nombre_sol_id = trim((string)($_GET[\'nombre_solicitante\'] ?? \'\'));',
            '    if ($nombre_sol_id === \'\') {',
            '        if (!Conf::LOCAL) {',
            '            http_response_code(403);',
            '            echo "Falta nombre_solicitante.\\n";',
            '            exit;',
            '        }',
            '    } else {',
            '        $nodo_sol_id = Nodo::nodo_por_id(\'us_\' . $nombre_sol_id);',
            '        if (!$nodo_sol_id) {',
            '            http_response_code(403);',
            '            echo "Solicitante \'$nombre_sol_id\' no encontrado.\\n";',
            '            exit;',
            '        }',
            '        $nivel_nodo_id = $nodo_sol_id->adyacente(\'nivel\');',
            '        $nivel_id = $nivel_nodo_id ? (string)$nivel_nodo_id->dato() : \'\';',
            '        if ($nivel_id !== \'admin\' && $nivel_id !== \'soporte\') {',
            '            http_response_code(403);',
            '            echo "Permiso denegado. Nivel \'$nivel_id\' (se requiere admin o soporte).\\n";',
            '            exit;',
            '        }',
            '    }',
            '',
            '    $res_id = Controlador::ejecutar_comando(\'app:migrar_a_identidad\');',
            '    if (!is_array($res_id)) {',
            '        echo "ERROR: el comando app:migrar_a_identidad no devolvió resultado.\\n";',
            '        exit;',
            '    }',
            '    if (empty($res_id[\'exito\'])) {',
            '        echo "ERROR: " . ($res_id[\'error\'] ?? \'desconocido\') . "\\n";',
            '        if (!empty($res_id[\'detalles\'][\'errores\'])) {',
            '            foreach ($res_id[\'detalles\'][\'errores\'] as $e) echo "  - $e\\n";',
            '        }',
            '        exit;',
            '    }',
            '    $det = $res_id[\'detalles\'] ?? [];',
            '    echo "Migración al grafo identidad\\n";',
            '    echo "============================\\n\\n";',
            '    echo "Creados:      " . ($det[\'creados\'] ?? 0) . "\\n";',
            '    echo "Actualizados: " . ($det[\'actualizados\'] ?? 0) . "\\n";',
            '    echo "Saltados:     " . ($det[\'saltados\'] ?? 0) . "\\n";',
            '    if (!empty($det[\'errores\'])) {',
            '        echo "\\nErrores:\\n";',
            '        foreach ($det[\'errores\'] as $e) echo "  - $e\\n";',
            '    }',
            '    echo "\\nListo.\\n";',
            '    exit;',
            '}',
        ],
    ],

    // ────────────────────────────────────────────────────────────
    // B7: aplicacion_POST.php — nota al docblock
    // ────────────────────────────────────────────────────────────
    [
        'tipo' => 'reemplazar',
        'archivo' => 'aplicacion_POST.php',
        'descripcion' => 'aplicacion_POST.php: nota del grafo identidad en el docblock',
        'buscar' => [
            ' * @package   Iteradores',
            ' * @since     1.5piloto.1',
            ' * @version   1.5piloto.82d',
            ' */',
        ],
        'reemplazar' => [
            ' * **A.1 (v1.5piloto.84j): grafo identidad.**',
            ' * Se agregó un tercer grafo',
            ' * `AdministradorDeViajes_identidad` como registro',
            ' * liviano de usuarios, independiente de app y',
            ' * credenciales. Estructura:',
            ' * `usuarios → <nombre> → us_<nombre>` con `app`,',
            ' * `nivel`, `nombre_real`, `email`, `dueno` (terminal)',
            ' * y `duenos` (soporte). El nodo raíz `usuarios` de',
            ' * los grafos app y credenciales se elimina en A.5.',
            ' * Comando `app:migrar_a_identidad`. Ver',
            ' * `plan_actual.md` §8.5.',
            ' *',
            ' * @author Ignacio David Baigorria',
            ' * @package   Iteradores',
            ' * @since     1.5piloto.1',
            ' * @version   1.5piloto.82d',
            ' */',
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
if (!empty($bloques_fallidos)) {
    echo "Fallos: " . count($bloques_fallidos) . "\n";
    foreach ($bloques_fallidos as $f) echo "  - $f\n";
}
echo "\nListo.\n";