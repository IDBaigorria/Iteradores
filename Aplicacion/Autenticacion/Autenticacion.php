<?php
/**
 * Autenticación de usuarios.
 *
 * Cada intento de login (por código o por usuario+contraseña) aplica:
 * - Rate limiting: tras N intentos fallidos, el usuario queda bloqueado.
 * - Tiempo constante: todos los fallos verifican contra un hash dummy.
 * - Auditoría: se registra el último acceso y su IP.
 * - Rehash automático: si el hash quedó desactualizado, se regenera.
 *
 * @package   Iteradores
 * @since     1.5piloto.1
 * @version   1.5piloto.84o
 */

use Iteradores\Configuracion\Conf;
use Iteradores\Configuracion\Entorno;
use Iteradores\Nodos\Nodo;
use Iteradores\Controlador\Controlador;
include_once("./Configuracion/Configuracion.php");
include_once("./Configuracion/LogPersistencia.php");
include_once("./Nodos/Nodo.php");
include_once("./Controlador/Controlador.php");

/**
 * Autentica a un usuario mediante su código de acceso.
 *
 * @param string $codigo Código de acceso.
 * @return array|null Datos del usuario autenticado o null.
 */
function autenticar_por_codigo(string $codigo): ?array {
    $ip_cliente = _ip_cliente();

    // A.2b: intentar lookup O(1) por HMAC en identidad.
    // Devuelve ['nombre', 'datos'] o null. Deja el estado en
    // identidad (NO recarga app: la app no hace falta acá).
    $hit_hmac = _lookup_hmac_identidad($codigo);
    $nombre_candidato = $hit_hmac['nombre'] ?? null;
    $datos_perfil = $hit_hmac['datos'] ?? null;
    $via_hmac = ($nombre_candidato !== null);

    $nombre_usuario = null;

    // A.2b: $restaurar_app = false. Al salir de credenciales,
    // app no se recarga. El login no la necesita. Ahorra una
    // carga por login.
    en_grafo_credenciales(function() use ($codigo, $ip_cliente, $nombre_candidato, &$nombre_usuario, &$via_hmac) {
        $raiz_usuarios = Nodo::nodo_por_id('usuarios');
        if (!$raiz_usuarios) {
            _verificacion_dummy($codigo);
            return;
        }

        // 1. Probar el candidato del HMAC primero.
        if ($nombre_candidato !== null) {
            $nodo_usuario = $raiz_usuarios->adyacente($nombre_candidato);
            if ($nodo_usuario) {
                $nodo_hash = $nodo_usuario->adyacente('codigo_hash');
                if ($nodo_hash && password_verify($codigo, $nodo_hash->dato())) {
                    if (_esta_bloqueado($nodo_usuario)) {
                        _verificacion_dummy($codigo);
                        return;
                    }
                    _registrar_login_exitoso($nodo_usuario, $ip_cliente, 'codigo_hash', $codigo);
                    $nombre_usuario = $nombre_candidato;
                    log_persistencia_establecer_usuario($nombre_candidato);
                    return;
                }
            }
            $via_hmac = false;
        }

        // 2. Fallback O(N).
        $encontrado = null;
        $encontrado_nodo = null;
        foreach ($raiz_usuarios->adyacentes() as $nombre => $nodo_usuario) {
            $nodo_hash = $nodo_usuario->adyacente('codigo_hash');
            if ($nodo_hash && password_verify($codigo, $nodo_hash->dato())) {
                $encontrado = (string)$nombre;
                $encontrado_nodo = $nodo_usuario;
                break;
            }
        }

        if ($encontrado === null) {
            _verificacion_dummy($codigo);
            return;
        }

        if (_esta_bloqueado($encontrado_nodo)) {
            _verificacion_dummy($codigo);
            return;
        }

        _registrar_login_exitoso($encontrado_nodo, $ip_cliente, 'codigo_hash', $codigo);
        $nombre_usuario = $encontrado;
        log_persistencia_establecer_usuario((string)$encontrado);
    }, false, false);

    if ($nombre_usuario === null) return null;

    // 3. Auto-poblar HMAC si fue por O(N).
    //    _guardar_hmac_en_identidad devuelve los datos del perfil
    //    (ya cargados en identidad), así no hay que recargar.
    if (!$via_hmac) {
        $datos_hmac = _guardar_hmac_en_identidad($nombre_usuario, $codigo);
        if ($datos_hmac !== null) {
            $datos_perfil = $datos_hmac;
        }
    }

    // 4. Construir respuesta con los datos ya extraídos.
    return _construir_respuesta_login($nombre_usuario, $datos_perfil);
}

/**
 * Autentica a un usuario mediante su nombre y contraseña.
 *
 * @param string $nombre_usuario Nombre de usuario.
 * @param string $contrasena Contraseña en texto plano.
 * @return array|null Datos del usuario autenticado o null.
 */
function autenticar_por_usuario(string $nombre_usuario, string $contrasena): ?array {
    $verificado = false;
    $ip_cliente = _ip_cliente();

    en_grafo_credenciales(function() use ($nombre_usuario, $contrasena, $ip_cliente, &$verificado) {
        $raiz_usuarios = Nodo::nodo_por_id('usuarios');
        if (!$raiz_usuarios) {
            _verificacion_dummy($contrasena);
            return;
        }

        $nodo_usuario = $raiz_usuarios->adyacente($nombre_usuario);
        if (!$nodo_usuario) {
            _verificacion_dummy($contrasena);
            return;
        }

        $nodo_contrasena = $nodo_usuario->adyacente('contrasena');
        if (!$nodo_contrasena) {
            _verificacion_dummy($contrasena);
            return;
        }

        // ¿Está bloqueado el usuario?
        if (_esta_bloqueado($nodo_usuario)) {
            _verificacion_dummy($contrasena);
            return;
        }

        // Verificar contraseña.
        if (!password_verify($contrasena, $nodo_contrasena->dato())) {
            _registrar_intento_fallido($nodo_usuario);
            return;
        }

        // Login exitoso: resetear intentos, registrar acceso, rehash.
        _registrar_login_exitoso($nodo_usuario, $ip_cliente, 'contrasena', $contrasena);
        $verificado = true;
        // Fix 1.5piloto.83m: setear el usuario en el log dentro del
        // callback, para que el guardar_ambos(credenciales) del
        // finally ya tenga el tag [user=X].
        log_persistencia_establecer_usuario($nombre_usuario);
    }, false, false);  // Fix 1.5piloto.83o + A.2b: no guardar app ni recargarla.

    if (!$verificado) return null;

    // A.2b: el login por usuario+contraseña ya sabe el nombre,
    // no necesita el lookup HMAC. Cargar perfil de identidad
    // (o app como fallback).
    $datos_perfil = _datos_perfil_desde_identidad_o_app($nombre_usuario);

    return _construir_respuesta_login($nombre_usuario, $datos_perfil);
}

/**
 * Valida un token de sesión y devuelve el nombre de usuario y su nodo.
 *
 * @param string $token Token de sesión.
 * @return array|null Array con 'nombre_usuario' y 'nodo', o null si no es válido.
 */
function validar_token_sesion(string $token): ?array {
    $nombre_usuario = null;
    // Fix 1.5piloto.83l: solo lectura. Antes usaba
    // en_grafo_credenciales (que guarda app + credenciales),
    // y se llama en CADA request autenticado. Eso disparaba
    // 2 guardados totales por request, y el id_fila del
    // dueño cambiaba en cada GET. Bug §4.7.
    en_grafo_credenciales_solo_lectura(function() use ($token, &$nombre_usuario) {
        $raiz = Nodo::nodo_por_id('sesiones');
        if (!$raiz) return;

        $nodo_sesion = $raiz->adyacente($token);
        if (!$nodo_sesion) return;

        $nodo_usuario = $nodo_sesion->adyacente('usuario');
        if (!$nodo_usuario) return;

        $nombre_usuario = $nodo_usuario->dato();
    });

    if ($nombre_usuario === null) return null;

    // Fase B3.1: el nodo del usuario vive en us_<nombre> (ID
    // especial). No se usa la raíz `usuarios` porque en carga
    // parcial puede no estar cargada.
    $nodo_usuario_real = Nodo::nodo_por_id('us_' . $nombre_usuario);
    if (!$nodo_usuario_real) return null;

    // Fix 1.5piloto.83m: setear el usuario en el log de persistencia.
    // A partir de acá, todos los `log_persistencia` del request
    // llevan el tag `[user=<nombre>]`.
    log_persistencia_establecer_usuario((string)$nombre_usuario);

    return [
        'nombre_usuario' => $nombre_usuario,
        'nodo' => $nodo_usuario_real,
    ];
}

// ============================================================
// Funciones auxiliares de autenticación
// ============================================================

/**
 * Devuelve la IP del cliente o un marcador si no está disponible.
 *
 * @return string
 */
function _ip_cliente(): string {
    return isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : 'desconocida';
}

/**
 * Ejecuta una verificación dummy para igualar tiempos.
 *
 * @param string $valor Valor a verificar (nunca coincide).
 * @return void
 */
function _verificacion_dummy(string $valor): void {
    password_verify($valor, ConfiguracionApli::HASH_DUMMY_AUTENTICACION);
}

/**
 * Comprueba si un usuario está bloqueado. Si el bloqueo expiró, lo limpia.
 *
 * @param Nodo $nodo_usuario Nodo del usuario en el grafo de credenciales.
 * @return bool True si sigue bloqueado.
 */
function _esta_bloqueado(Nodo $nodo_usuario): bool {
    $nodo_bloqueo = $nodo_usuario->adyacente('bloqueado_hasta');
    if (!$nodo_bloqueo) return false;

    $hasta = (int)$nodo_bloqueo->dato();
    // Cachear time() en $ahora: comparar contra dos valores
    // distintos de time() puede fallar en el borde del
    // segundo si el reloj avanza entre las dos llamadas.
    $ahora = time();
    if ($hasta > $ahora) {
        return true;
    }

    // El bloqueo expiró: limpiar y resetear intentos.
    // Fase 2, v75a: destruir la hoja `bloqueado_hasta` en
    // lugar de solo desenlazarla.
    $nodo_bloqueo = $nodo_usuario->adyacente('bloqueado_hasta');
    if ($nodo_bloqueo) {
        $nodo_usuario->eliminar_adyacente('bloqueado_hasta');
        Nodo::eliminar($nodo_bloqueo);
    }
    $nodo_intentos = $nodo_usuario->adyacente('intentos_fallidos');
    if ($nodo_intentos) $nodo_intentos->_dato('0');
    return false;
}

/**
 * Registra un intento fallido. Si llega al máximo, bloquea al usuario.
 *
 * @param Nodo $nodo_usuario Nodo del usuario en el grafo de credenciales.
 * @return void
 */
function _registrar_intento_fallido(Nodo $nodo_usuario): void {
    $nodo_intentos = $nodo_usuario->adyacente('intentos_fallidos');
    $intentos = $nodo_intentos ? (int)$nodo_intentos->dato() : 0;
    $intentos++;

    if ($nodo_intentos) $nodo_intentos->_dato((string)$intentos);
    else $nodo_usuario->_adyacente_en(Nodo::crear_con_dato((string)$intentos), 'intentos_fallidos');

    if ($intentos >= ConfiguracionApli::intentos_maximos_autenticacion()) {
        $hasta = time() + ConfiguracionApli::bloqueo_autenticacion_segundos();
        $nodo_bloqueo = $nodo_usuario->adyacente('bloqueado_hasta');
        if ($nodo_bloqueo) $nodo_bloqueo->_dato((string)$hasta);
        else $nodo_usuario->_adyacente_en(Nodo::crear_con_dato((string)$hasta), 'bloqueado_hasta');
    }
}

/**
 * Registra un login exitoso: resetea intentos, guarda auditoría, rehash.
 *
 * @param Nodo $nodo_usuario Nodo del usuario en el grafo de credenciales.
 * @param string $ip_cliente IP del cliente.
 * @return void
 */
function _registrar_login_exitoso(Nodo $nodo_usuario, string $ip_cliente, string $campo_rehash = '', string $valor_plano = ''): void {
    // Resetear intentos y bloqueo.
    $nodo_intentos = $nodo_usuario->adyacente('intentos_fallidos');
    if ($nodo_intentos) $nodo_intentos->_dato('0');
    // Fase 2, v75a: destruir la hoja `bloqueado_hasta` en
    // lugar de solo desenlazarla.
    $nodo_bloqueo = $nodo_usuario->adyacente('bloqueado_hasta');
    if ($nodo_bloqueo) {
        $nodo_usuario->eliminar_adyacente('bloqueado_hasta');
        Nodo::eliminar($nodo_bloqueo);
    }

    // Auditoría.
    $ahora = date('d/m/Y H:i');
    $nodo_ultimo = $nodo_usuario->adyacente('ultimo_acceso');
    if ($nodo_ultimo) $nodo_ultimo->_dato($ahora);
    else $nodo_usuario->_adyacente_en(Nodo::crear_con_dato($ahora), 'ultimo_acceso');

    $nodo_ip = $nodo_usuario->adyacente('ip_ultimo_acceso');
    if ($nodo_ip) $nodo_ip->_dato($ip_cliente);
    else $nodo_usuario->_adyacente_en(Nodo::crear_con_dato($ip_cliente), 'ip_ultimo_acceso');

    // Rehash: si el hash quedo desactualizado (por ejemplo, cambio el
    // algoritmo por defecto en una version nueva de PHP), se regenera
    // con el mismo valor plano que acabamos de verificar.
    if ($campo_rehash !== '' && $valor_plano !== '') {
        $nodo_hash = $nodo_usuario->adyacente($campo_rehash);
        if ($nodo_hash && password_needs_rehash($nodo_hash->dato(), PASSWORD_DEFAULT)) {
            $nodo_hash->_dato(password_hash($valor_plano, PASSWORD_DEFAULT));
        }
    }
}

/**
 * Construye la respuesta de login leyendo datos visibles de la app.
 *
 * También crea la sesión en el grafo de credenciales.
 *
 * @param string $nombre_usuario Nombre de usuario.
 * @return array|null Datos del usuario autenticado o null.
 */
function _construir_respuesta_login(string $nombre_usuario, ?array $datos = null): ?array {
    // A.2b: si no vienen los datos de perfil, cargarlos de
    // identidad (preferido) o app (fallback).
    if ($datos === null) {
        $datos = _datos_perfil_desde_identidad_o_app($nombre_usuario);
    }
    if ($datos === null) return null;

    $usuario = [
        'nombre_usuario' => $nombre_usuario,
        'nombre_real' => !empty($datos['nombre_real']) ? (string)$datos['nombre_real'] : $nombre_usuario,
        'nivel' => !empty($datos['nivel']) ? (string)$datos['nivel'] : 'terminal',
    ];

    if ($usuario['nivel'] === 'soporte') {
        $usuario['duenos'] = is_array($datos['duenos'] ?? null) ? $datos['duenos'] : [];
    }

    if ($usuario['nivel'] === 'terminal') {
        $usuario['dueno'] = (string)($datos['dueno'] ?? '');
    }

    $token = crear_sesion($nombre_usuario);
    $usuario['token_sesion'] = $token;

    // Fase 1 de seguridad: guardar la identidad en $_SESSION
    // para que las próximas requests del mismo navegador tengan
    // un punto de verdad server-side. La cookie PHPSESSID ya
    // existe (session_start() en index.php). A partir de acá,
    // ?imprimir=1 y los chequeos de permisos pueden confiar en
    // esto.
    guardar_sesion_php($usuario);

    return $usuario;
}

// ============================================================
// Fase A.2 (v1.5piloto.84l): índice HMAC del login por código.
// ============================================================

/**
 * Calcula el HMAC-SHA256 del código con el secret del servidor.
 *
 * Si el secret no está definido o es vacío, devuelve '' para
 * deshabilitar el índice HMAC (fallback O(N) siempre).
 *
 * @param string $codigo
 * @return string Hex de 64 chars, o '' si no aplica.
 */
function _calcular_hmac(string $codigo): string {
    if ($codigo === '') return '';
    try {
        $secret = ConfiguracionApli::SECRET_HMAC;
    } catch (\Throwable $e) {
        return '';
    }
    if ($secret === '') return '';
    return hash_hmac('sha256', $codigo, $secret);
}

/**
 * Lookup O(1): carga identidad (parcial, solo `indices`) y
 * devuelve el nombre del usuario cuyo HMAC coincide con el
 * código, o null si no está indexado.
 *
 * Al volver, la superestructura está en estado identidad.
 * El llamador es responsable de recargar app si lo necesita.
 *
 * @param string $codigo
 * @return string|null
 */
function _lookup_hmac_identidad(string $codigo): ?array {
    $hmac = _calcular_hmac($codigo);
    if ($hmac === '') return null;

    // A.2b: cargar identidad COMPLETA (indices + usuarios) en una
    // sola pasada, para no tener que recargar identidad después
    // en _construir_respuesta_login. Deja el estado en identidad.
    $ok = Controlador::cargar_parcial(
        ConfiguracionApli::NOMBRE_APP_IDENTIDAD,
        ['indices', 'usuarios']
    );
    if ($ok !== true) return null;

    $indices = Nodo::nodo_por_id('indices');
    if (!$indices) return null;

    $codigos_hmac = $indices->adyacente('codigos_hmac');
    if (!$codigos_hmac) return null;

    $nodo_usuario = $codigos_hmac->adyacente($hmac);
    if (!$nodo_usuario) return null;

    $nombre = (string)$nodo_usuario->dato();
    $datos = _extraer_datos_perfil_identidad($nodo_usuario);

    return ['nombre' => $nombre, 'datos' => $datos];
}

/**
 * Extrae los datos de perfil de un nodo `us_<nombre>` en el
 * grafo identidad. Funciona igual si el nodo es del grafo
 * app (los enlaces son los mismos: `nivel`, `nombre_real`,
 * `email`, `dueno`, `duenos`).
 *
 * @param Nodo $nodo_perfil
 * @return array{nivel:string, nombre_real:string, email:string, dueno?:string, duenos?:array}
 */
function _extraer_datos_perfil_identidad(Nodo $nodo_perfil): array {
    $nivel_nodo = $nodo_perfil->adyacente('nivel');
    $nivel = $nivel_nodo ? (string)$nivel_nodo->dato() : 'terminal';

    $nr_nodo = $nodo_perfil->adyacente('nombre_real');
    $nombre_real = $nr_nodo ? (string)$nr_nodo->dato() : '';

    $email_nodo = $nodo_perfil->adyacente('email');
    $email = $email_nodo ? (string)$email_nodo->dato() : '';

    $datos = [
        'nivel' => $nivel,
        'nombre_real' => $nombre_real,
        'email' => $email,
    ];

    if ($nivel === 'terminal') {
        $d = $nodo_perfil->adyacente('dueno');
        $datos['dueno'] = $d ? (string)$d->dato() : '';
    }

    if ($nivel === 'soporte') {
        $duenos = [];
        $ds = $nodo_perfil->adyacente('duenos');
        if ($ds) {
            foreach ($ds->adyacentes() as $n => $_) {
                $duenos[] = (string)$n;
            }
        }
        $datos['duenos'] = $duenos;
    }

    return $datos;
}

/**
 * Carga los datos de perfil de un usuario. Intenta identidad
 * primero (liviano, 1 carga parcial), después app (fallback).
 * Deja la superestructura en el grafo que cargó.
 *
 * @param string $nombre
 * @return array|null
 */
function _datos_perfil_desde_identidad_o_app(string $nombre): ?array {
    // Intento 1: identidad.
    $ok_id = Controlador::cargar_parcial(
        ConfiguracionApli::NOMBRE_APP_IDENTIDAD,
        ['usuarios']
    );
    if ($ok_id === true) {
        $nodo_id = Nodo::nodo_por_id('us_' . $nombre);
        if ($nodo_id) {
            return _extraer_datos_perfil_identidad($nodo_id);
        }
    }

    // Fallback: app.
    $ok_app = Controlador::cargar(ConfiguracionApli::NOMBRE_APP);
    if ($ok_app !== true) return null;

    $nodo_app = Nodo::nodo_por_id('us_' . $nombre);
    if (!$nodo_app) return null;

    return _extraer_datos_perfil_identidad($nodo_app);
}

/**
 * Guarda el HMAC del usuario en el grafo identidad.
 *
 * Carga identidad completa (es chica), escribe
 * `indices/codigos_hmac/<hmac> → us_<nombre>` y guarda.
 * Al volver, deja la superestructura en estado app (el
 * llamador espera eso para _construir_respuesta_login).
 *
 * @param string $nombre
 * @param string $codigo
 * @return array|null Datos de perfil si guardó; null si falló.
 */
function _guardar_hmac_en_identidad(string $nombre, string $codigo): ?array {
    $hmac = _calcular_hmac($codigo);
    if ($hmac === '') return null;

    $ok = Controlador::cargar(ConfiguracionApli::NOMBRE_APP_IDENTIDAD);
    if ($ok !== true) return null;

    $indices = Nodo::nodo_por_id('indices');
    if (!$indices) {
        $indices = Nodo::crear_con_id('indices');
        if (!$indices) return null;
    }

    $codigos_hmac = $indices->adyacente('codigos_hmac');
    if (!$codigos_hmac) {
        $codigos_hmac = Nodo::crear_con_dato('');
        $indices->_adyacente_en($codigos_hmac, 'codigos_hmac');
    }

    $nodo_usuario = Nodo::nodo_por_id('us_' . $nombre);
    if (!$nodo_usuario) {
        return null;
    }

    if (!$codigos_hmac->adyacente($hmac)) {
        $codigos_hmac->_adyacente_en($nodo_usuario, $hmac);
    }

    // A.2b: extraer los datos de perfil ANTES de guardar y
    // devolverlos. Así el llamador no tiene que recargar
    // identidad para _construir_respuesta_login.
    $datos = _extraer_datos_perfil_identidad($nodo_usuario);

    $saved = Controlador::guardar(ConfiguracionApli::NOMBRE_APP_IDENTIDAD);
    if (!$saved) return null;
    return $datos;
}