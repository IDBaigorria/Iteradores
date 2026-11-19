<?php
/**
 * Funciones de detección y aplicación de migraciones.
 *
 * Todas reciben el $token como parámetro (lo pasa el
 * comando que las invoca). Devuelven estructuras simples.
 *
 * @since 1.5piloto.76n
 * @version 1.5piloto.84j
 */

use Iteradores\Nodos\Nodo;
use Iteradores\Controlador\Controlador;

// ============================================================
// DETECCIÓN
// ============================================================

/**
 * ¿Todos los usuarios tienen ID especial us_*?
 *
 * @param string $token
 * @return bool
 */
function detectar_usuarios_especiales(string $token): bool {
    // Solo mira los hijos del contenedor `usuarios`. Es uno
    // de los usos legítimos de la raíz: listar TODOS los
    // usuarios del sistema. No se puede reemplazar por
    // `por_cada_nodo_ejecutar`: el recorrido completo del
    // grafo encuentra otros nodos con adyacente `nivel` que
    // no son usuarios, y el detector da `false` siempre.
    $raiz = Nodo::nodo_por_id('usuarios');
    if (!$raiz) return true; // sin usuarios: trivialmente aplicada
    $adyacentes = $raiz->adyacentes();
    if (!$adyacentes) return true;
    foreach ($adyacentes as $nombre => $nodo) {
        $id = (string)$nodo->id();
        if (strpos($id, 'us_') !== 0) return false;
    }
    return true;
}

/**
 * ¿Todos los usuarios tienen contenedor `publico`?
 *
 * @param string $token
 * @return bool
 */
function detectar_niveles_usuario(string $token): bool {
    // Mismo criterio que detectar_usuarios_especiales: solo
    // mira los hijos directos de `usuarios`.
    $raiz = Nodo::nodo_por_id('usuarios');
    if (!$raiz) return true;
    $adyacentes = $raiz->adyacentes();
    if (!$adyacentes) return true;
    foreach ($adyacentes as $nombre => $nodo) {
        if (!$nodo->adyacente('publico')) return false;
    }
    return true;
}

// ============================================================
// APLICACIÓN
// ============================================================

/**
 * Aplica la migración de usuarios como IDs especiales.
 *
 * Delega en `migrar_usuarios_a_especiales` (que ya existe).
 * El comando que llama a este wrapper es responsable de
 * guardar los grafos.
 *
 * @param string $token
 * @return array{exito: bool, detalles: array}
 */
function aplicar_migracion_usuarios_especiales(string $token): array {
    if (!function_exists('migrar_usuarios_a_especiales')) {
        require_once __DIR__ . '/../../miscelaneas/migrar_usuarios_especiales.php';
    }
    if (!function_exists('migrar_usuarios_a_especiales')) {
        return ['exito' => false, 'detalles' => ['No se encontró migrar_usuarios_a_especiales.']];
    }
    $res = migrar_usuarios_a_especiales(ConfiguracionApli::NOMBRE_APP);
    return ['exito' => true, 'detalles' => $res];
}

/**
 * Aplica la migración de contenedores publico/privado.
 *
 * Delega en el comando `grafo:crear_niveles_usuario`.
 *
 * @param string $token
 * @return array{exito: bool, detalles: array}
 */
function aplicar_migracion_niveles_usuario(string $token): array {
    $res = Controlador::ejecutar_comando('grafo:crear_niveles_usuario', ['usuario' => 'todos']);
    if (!is_array($res)) {
        return ['exito' => false, 'detalles' => ['El comando no devolvió un resumen válido.']];
    }
    if (!empty($res['errores'])) {
        return ['exito' => false, 'detalles' => $res];
    }
    return ['exito' => true, 'detalles' => $res];
}

// ============================================================
// COMPARTIDOS POR TERMINAL (Fase B2.1, v76q)
// ============================================================

/**
 * ¿Todos los terminales autorizados en algún viaje tienen
 * su contenedor `compartido_con_*` en el dueño?
 *
 * @param string $token
 * @return bool
 */
/**
 * ¿Está aplicada la migración de compartidos por terminal?
 *
 * Fix v76y: la detección solo devuelve true si NO hay nada
 * que migrar (no hay dueños con terminales autorizados) o si
 * TODOS los compartidos esperados ya existen. Antes devolvía
 * true por vacío, lo cual auto-marcaba la migración como
 * aplicada sin estarlo.
 *
 * @param string $token
 * @return bool
 */
function detectar_compartidos_terminal(string $token): bool {
    $falta_alguno = false;
    Nodo::por_cada_nodo_ejecutar($token, function($nodo) use (&$falta_alguno) {
        if ($falta_alguno) return null;
        $id = (string)$nodo->id();
        if (strpos($id, 'us_') !== 0) return null;

        $nivel_nodo = $nodo->adyacente('nivel');
        if (!$nivel_nodo) {
            $publico = $nodo->adyacente('publico');
            if ($publico) $nivel_nodo = $publico->adyacente('nivel');
        }
        if (!$nivel_nodo || $nivel_nodo->dato() !== 'dueno') return null;

        $cont_viajes = $nodo->adyacente('viajes');
        if (!$cont_viajes) {
            $priv = $nodo->adyacente('privado');
            if ($priv) $cont_viajes = $priv->adyacente('viajes');
        }
        if (!$cont_viajes) return null;

        $terminales = [];
        foreach ((array)$cont_viajes->adyacentes() as $nv => $nodo_viaje) {
            $tas = $nodo_viaje->adyacente('terminales_autorizadas');
            if (!$tas) continue;
            foreach ((array)$tas->adyacentes() as $nombre_t => $nodo_tv) {
                $terminales[(string)$nombre_t] = true;
            }
        }
        foreach (array_keys($terminales) as $nombre_terminal) {
            if (!$nodo->adyacente('compartido_con_' . $nombre_terminal)) {
                $falta_alguno = true;
                return null;
            }
        }
        return null;
    }, null);
    return !$falta_alguno;
}

/**
 * Aplica la migración de compartidos por terminal.
 *
 * Delega en el comando `app:crear_compartidos_terminal`.
 *
 * @param string $token
 * @return array{exito: bool, detalles: array}
 */
function aplicar_migracion_compartidos_terminal(string $token): array {
    $res = Controlador::ejecutar_comando('app:crear_compartidos_terminal', ['dueno' => 'todos', 'terminal' => 'todos']);
    if (!is_array($res)) {
        return ['exito' => false, 'detalles' => ['El comando no devolvió un resumen válido.']];
    }
    if (!empty($res['errores'])) {
        return ['exito' => false, 'detalles' => $res];
    }
    return ['exito' => true, 'detalles' => $res];
}

// ============================================================
// ÁRBOLES PARALELOS EN COMPARTIDOS (Fase B2.3.3, v76x)
// ============================================================

/**
 * ¿Todos los compartidos tienen el marcador `_es_compartido`?
 *
 * @param string $token
 * @return bool
 */
/**
 * ¿Está aplicada la migración de árboles paralelos?
 *
 * Fix v76y: devuelve true solo si NO hay compartidos o si
 * TODOS los compartidos tienen el marcador `_es_compartido`.
 * Antes devolvía true por vacío.
 *
 * @param string $token
 * @return bool
 */
function detectar_arboles_compartidos(string $token): bool {
    $falta_alguno = false;
    Nodo::por_cada_nodo_ejecutar($token, function($nodo) use (&$falta_alguno) {
        if ($falta_alguno) return null;
        $id = (string)$nodo->id();
        if (strpos($id, 'us_') !== 0) return null;

        $nivel_nodo = $nodo->adyacente('nivel');
        if (!$nivel_nodo) {
            $publico = $nodo->adyacente('publico');
            if ($publico) $nivel_nodo = $publico->adyacente('nivel');
        }
        if (!$nivel_nodo || $nivel_nodo->dato() !== 'dueno') return null;

        $ady = (array)$nodo->adyacentes();
        foreach ($ady as $enlace => $hijo) {
            $enlace = (string)$enlace;
            if (strpos($enlace, 'compartido_con_') !== 0) continue;
            if (!$hijo->adyacente('_es_compartido')) {
                $falta_alguno = true;
                return null;
            }
        }
        return null;
    }, null);
    return !$falta_alguno;
}

/**
 * Aplica la migración de árboles paralelos.
 *
 * Delega en el comando `app:construir_arboles_compartidos`.
 *
 * @param string $token
 * @return array{exito: bool, detalles: array}
 */
function aplicar_migracion_arboles_compartidos(string $token): array {
    $res = Controlador::ejecutar_comando('app:construir_arboles_compartidos', ['dueno' => 'todos', 'terminal' => 'todos']);
    if (!is_array($res)) {
        return ['exito' => false, 'detalles' => ['El comando no devolvió un resumen válido.']];
    }
    if (!empty($res['errores'])) {
        return ['exito' => false, 'detalles' => $res];
    }
    return ['exito' => true, 'detalles' => $res];
}

// ============================================================
// REPUNTADO DE TERMINALES AL COMPARTIDO (Fase B2.3.5a, v77f)
// ============================================================

/**
 * ¿Está aplicado el repuntado?
 *
 * Devuelve true si todos los terminales con dueño apuntan al
 * compartido (que tiene `_es_compartido`), o si no hay
 * terminales. Devuelve false si algún terminal con dueño
 * sigue apuntando al nodo del dueño real.
 *
 * @param string $token
 * @return bool
 */
function detectar_repuntado_compartido(string $token): bool {
    $falta_alguno = false;
    Nodo::por_cada_nodo_ejecutar($token, function($nodo) use (&$falta_alguno) {
        if ($falta_alguno) return null;
        $id = (string)$nodo->id();
        if (strpos($id, 'us_') !== 0) return null;

        $nivel_nodo = $nodo->adyacente('nivel');
        if (!$nivel_nodo) {
            $publico = $nodo->adyacente('publico');
            if ($publico) $nivel_nodo = $publico->adyacente('nivel');
        }
        if (!$nivel_nodo || $nivel_nodo->dato() !== 'terminal') return null;

        $nodo_dueno = $nodo->adyacente('dueno');
        if (!$nodo_dueno) return null; // terminal sin dueño: no aplica

        if (!$nodo_dueno->adyacente('_es_compartido')) {
            $falta_alguno = true;
        }
        return null;
    }, null);
    return !$falta_alguno;
}

/**
 * Aplica el repuntado.
 *
 * Delega en el comando `app:repuntar_terminales_compartido`.
 *
 * @param string $token
 * @return array{exito: bool, detalles: array}
 */
function aplicar_migracion_repuntado_compartido(string $token): array {
    $res = Controlador::ejecutar_comando('app:repuntar_terminales_compartido', ['dueno' => 'todos', 'terminal' => 'todos']);
    if (!is_array($res)) {
        return ['exito' => false, 'detalles' => ['El comando no devolvió un resumen válido.']];
    }
    if (!empty($res['errores'])) {
        return ['exito' => false, 'detalles' => $res];
    }
    return ['exito' => true, 'detalles' => $res];
}

// ============================================================
// GRAFO IDENTIDAD (A.1, v1.5piloto.84j)
// ============================================================

/**
 * ¿Está aplicada la migración al grafo identidad?
 *
 * Criterio: el grafo identidad existe. Si la app tiene 0
 * usuarios, trivialmente aplicada. Si la app tiene >0,
 * exige que el grafo identidad exista.
 *
 * Para re-migrar (por ejemplo si la migración falló a
 * mitad), usar app:migracion_limpiar_marcadores y
 * volver a correr. La migración es idempotente.
 *
 * @param string $token
 * @return bool
 */
function detectar_identidad(string $token): bool {
    $raiz_app = Nodo::nodo_por_id('usuarios');
    $total_usuarios = 0;
    if ($raiz_app) {
        $total_usuarios = count((array)$raiz_app->adyacentes());
    }
    if ($total_usuarios === 0) return true;
    return Controlador::existe(ConfiguracionApli::NOMBRE_APP_IDENTIDAD);
}

/**
 * Aplica la migración al grafo identidad.
 *
 * Crea el grafo AdministradorDeViajes_identidad con:
 *   - Nodo raíz `usuarios` (contenedor).
 *   - Nodo raíz `indices` (vacío, para A.2).
 *   - Un perfil `us_<nombre>` por usuario del grafo app.
 *
 * Idempotente: si el grafo identidad ya existe, actualiza
 * los perfiles existentes y crea los que falten. Si el
 * `app` ya estaba seteado en un perfil, lo respeta.
 *
 * Extrae los datos del grafo app (que tiene que estar
 * cargado en memoria). Si `usuarios` no está disponible
 * (carga parcial de dueño o terminal), fuerza carga total
 * antes de leer. Al terminar, restaura el grafo app con
 * los mismos contextos que tenía.
 *
 * @param string $token
 * @return array{exito: bool, detalles: array, error?: string}
 */
function aplicar_migracion_identidad(string $token): array {
    $nombre_app = ConfiguracionApli::NOMBRE_APP;
    $nombre_id = ConfiguracionApli::NOMBRE_APP_IDENTIDAD;

    // 1. Garantizar que `usuarios` del app esté cargado.
    if (!Nodo::nodo_por_id('usuarios')) {
        $ok_app = Controlador::cargar($nombre_app);
        if ($ok_app !== true) {
            return ['exito' => false, 'error' => 'No se pudo cargar el grafo app completo.', 'detalles' => []];
        }
    }

    // 2. Extraer perfiles del app cargado.
    $perfiles = _extraer_perfiles_para_identidad();
    if ($perfiles === null) {
        return ['exito' => false, 'error' => 'No se pudo leer el grafo app.', 'detalles' => []];
    }

    // 3. Guardar contextos del app para restaurar al final.
    $contextos_previos = Controlador::contextos_cargados();

    // 4. Cargar (o vaciar) el grafo identidad.
    Controlador::establecer_metodo('SQL64');
    $existia_id = Controlador::existe($nombre_id);
    $ok_carga_id = Controlador::cargar($nombre_id);
    if ($existia_id && $ok_carga_id !== true) {
        // Restaurar app y abortar.
        if (!empty($contextos_previos)) {
            Controlador::cargar_parcial($nombre_app, $contextos_previos);
        } else {
            Controlador::cargar($nombre_app);
        }
        return ['exito' => false, 'error' => 'No se pudo cargar el grafo identidad existente.', 'detalles' => []];
    }

    // 5. Asegurar nodos raíz.
    $raiz_usuarios_id = Nodo::nodo_por_id('usuarios');
    if (!$raiz_usuarios_id) {
        $raiz_usuarios_id = Nodo::crear_con_id('usuarios');
    }
    if (!Nodo::nodo_por_id('indices')) {
        Nodo::crear_con_id('indices');
    }

    // 6. Escribir perfiles.
    $creados = 0;
    $actualizados = 0;
    $saltados = 0;
    $errores = [];

    foreach ($perfiles as $nombre => $datos) {
        $nombre = (string)$nombre;
        if ($nombre === '') { $saltados++; continue; }

        $id_especial = 'us_' . $nombre;
        $nodo = Nodo::nodo_por_id($id_especial);
        $es_nuevo = false;
        if (!$nodo) {
            $nodo = Nodo::crear_con_dato_e_id($nombre, $id_especial);
            if (!$nodo) { $errores[] = "No se pudo crear $nombre"; $saltados++; continue; }
            $es_nuevo = true;
        }

        // nivel
        _escribir_campo_identidad($nodo, 'nivel', (string)($datos['nivel'] ?? ''));

        // nombre_real / email (opcionales)
        if (!empty($datos['nombre_real'])) _escribir_campo_identidad($nodo, 'nombre_real', (string)$datos['nombre_real']);
        if (!empty($datos['email'])) _escribir_campo_identidad($nodo, 'email', (string)$datos['email']);

        // dueno (solo terminal)
        if (!empty($datos['dueno'])) _escribir_campo_identidad($nodo, 'dueno', (string)$datos['dueno']);

        // duenos (contenedor, solo soporte)
        if (!empty($datos['duenos']) && is_array($datos['duenos'])) {
            $cont_duenos = $nodo->adyacente('duenos');
            if (!$cont_duenos) {
                $cont_duenos = Nodo::crear_con_dato('');
                $nodo->_adyacente_en($cont_duenos, 'duenos');
            }
            foreach ($datos['duenos'] as $d) {
                $d = (string)$d;
                if ($d === '') continue;
                if (!$cont_duenos->adyacente($d)) {
                    $cont_duenos->_adyacente_en(Nodo::crear_con_dato($d), $d);
                }
            }
        }

        // app: respetar el que ya tenía, si no, default
        $nodo_app_actual = $nodo->adyacente('app');
        if (!$nodo_app_actual) {
            $app_default = ($nombre === ConfiguracionApli::NOMBRE_ADMIN) ? 'global' : 'viajes';
            $nodo->_adyacente_en(Nodo::crear_con_dato($app_default), 'app');
        }

        // Enlace desde la raíz `usuarios` de identidad.
        if ($raiz_usuarios_id && !$raiz_usuarios_id->adyacente($nombre)) {
            $raiz_usuarios_id->_adyacente_en($nodo, $nombre);
        }

        if ($es_nuevo) $creados++; else $actualizados++;
    }

    // 7. Guardar identidad.
    $ok_guardar = Controlador::guardar($nombre_id);

    // 8. Restaurar app.
    if (!empty($contextos_previos)) {
        Controlador::cargar_parcial($nombre_app, $contextos_previos);
    } else {
        Controlador::cargar($nombre_app);
    }

    if (!$ok_guardar) {
        return [
            'exito' => false,
            'error' => 'No se pudo guardar el grafo identidad. Revisá el log de persistencia.',
            'detalles' => ['creados' => $creados, 'actualizados' => $actualizados, 'saltados' => $saltados, 'errores' => $errores],
        ];
    }

    return [
        'exito' => true,
        'detalles' => [
            'creados' => $creados,
            'actualizados' => $actualizados,
            'saltados' => $saltados,
            'errores' => $errores,
        ],
    ];
}

/**
 * Extrae los perfiles para el grafo identidad desde el
 * grafo app cargado en memoria. Devuelve un array
 * nombre_usuario => [nivel, nombre_real, email, dueno, duenos].
 *
 * No incluye `app` (eso lo decide aplicar_migracion_identidad,
 * respetando el que ya estuviera seteado).
 *
 * @return array|null Null si no hay raíz `usuarios` en memoria.
 */
function _extraer_perfiles_para_identidad(): ?array {
    $raiz = Nodo::nodo_por_id('usuarios');
    if (!$raiz) return null;

    $perfiles = [];
    foreach ((array)$raiz->adyacentes() as $nombre => $nodo_usuario) {
        $nombre = (string)$nombre;
        if ($nombre === '') continue;

        // nivel: buscar en raíz o en publico
        $nivel_nodo = $nodo_usuario->adyacente('nivel');
        if (!$nivel_nodo) {
            $publico = $nodo_usuario->adyacente('publico');
            if ($publico) $nivel_nodo = $publico->adyacente('nivel');
        }
        $nivel = $nivel_nodo ? (string)$nivel_nodo->dato() : '';

        // nombre_real
        $nr_nodo = $nodo_usuario->adyacente('nombre_real');
        if (!$nr_nodo) {
            $publico = $nodo_usuario->adyacente('publico');
            if ($publico) $nr_nodo = $publico->adyacente('nombre_real');
        }
        $nombre_real = $nr_nodo ? (string)$nr_nodo->dato() : '';

        // email
        $em_nodo = $nodo_usuario->adyacente('email');
        if (!$em_nodo) {
            $publico = $nodo_usuario->adyacente('publico');
            if ($publico) $em_nodo = $publico->adyacente('email');
        }
        $email = $em_nodo ? (string)$em_nodo->dato() : '';

        // dueno (solo terminal)
        $dueno = '';
        if ($nivel === 'terminal') {
            $d_nodo = $nodo_usuario->adyacente('dueno');
            if ($d_nodo) $dueno = (string)$d_nodo->dato();
        }

        // duenos (solo soporte)
        $duenos = [];
        if ($nivel === 'soporte') {
            $ds_nodo = $nodo_usuario->adyacente('duenos');
            if ($ds_nodo) {
                foreach ((array)$ds_nodo->adyacentes() as $n => $_) {
                    $duenos[] = (string)$n;
                }
            }
        }

        $perfiles[$nombre] = [
            'nivel' => $nivel,
            'nombre_real' => $nombre_real,
            'email' => $email,
            'dueno' => $dueno,
            'duenos' => $duenos,
        ];
    }
    return $perfiles;
}

/**
 * Escribe un campo string en un nodo perfil. Si ya existe,
 * actualiza el dato; si no, crea el nodo hijo.
 *
 * @param Nodo   $nodo
 * @param string $campo
 * @param string $valor
 * @return void
 */
function _escribir_campo_identidad(Nodo $nodo, string $campo, string $valor): void {
    $actual = $nodo->adyacente($campo);
    if ($actual) {
        $actual->_dato($valor);
    } else {
        $nodo->_adyacente_en(Nodo::crear_con_dato($valor), $campo);
    }
}
?>