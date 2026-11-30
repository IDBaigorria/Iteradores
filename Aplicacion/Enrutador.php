<?php
/**
 * Enrutador central de peticiones POST.
 *
 * @package   Iteradores
 * @since     1.5piloto.1
 * @version   1.5piloto.84p
 */

use Iteradores\Nodos\Nodo;
use Iteradores\Controlador\Controlador;
use Iteradores\Configuracion\Conf;
use Iteradores\Configuracion\Entorno;
/**
 * Envía una respuesta JSON y termina la ejecución.
 *
 * @param array $datos Datos a codificar.
 * @return void
 */
function responder_json(array $datos): void {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Devuelve true si la acción no requiere sesión.
 *
 * Fase 3 (v1.5piloto.84e). Las acciones públicas son
 * las que se llaman antes de tener sesión:
 *   - autenticar/verificar: login.
 *   - administrador/verificar: legacy, chequeo de código
 *     del admin sin sesión (sigue usado por algunas
 *     pantallas).
 *   - sesiones/validar: rehidratación de $_SESSION al
 *     recargar la página.
 *   - entorno/info: información del entorno, no
 *     sensible.
 *
 * @param string $accion Acción en formato "modulo/subaccion".
 * @return bool
 * @since 1.5piloto.84e
 */
function _es_accion_publica(string $accion): bool {
    static $publicas = [
        'autenticar/verificar',
        'administrador/verificar',
        'sesiones/validar',
        'entorno/info',
    ];
    return in_array($accion, $publicas, true);
}

/**
 * Devuelve true si la acción es un polling del sistema.
 *
 * Fase 3b (v1.5piloto.84f). El polling del sistema
 * (estado de asientos cada 15s) no cuenta como
 * "actividad del usuario" y no dispara el chequeo
 * periódico del token. Eso evita hits innecesarios
 * al hosting cuando el usuario deja la app abierta
 * sin hacer nada.
 *
 * @param string $accion Acción en formato "modulo/subaccion".
 * @return bool
 * @since 1.5piloto.84f
 */
function _es_accion_polling(string $accion): bool {
    static $pollings = [
        'viajes/estado_asientos',
    ];
    return in_array($accion, $pollings, true);
}

/**
 * Devuelve true si la acción modifica el grafo (escritura).
 *
 * Fase 3c (v1.5piloto.84g). Para estas acciones, el
 * chequeo pre-escritura verifica el token SIEMPRE (sin
 * importar el TTL de 30s). Cierra la ventana entre el
 * cierre remoto y la próxima detección: leer sin token
 * es molesto, escribir sin token es grave.
 *
 * `sesiones/cerrar` queda fuera a propósito: ya valida
 * `_puede_cerrar_sesion` y sumar un chequeo extra en
 * cada logout es costo sin beneficio.
 *
 * @param string $accion Acción en formato "modulo/subaccion".
 * @return bool
 * @since 1.5piloto.84g
 */
function _es_accion_escritura(string $accion): bool {
    static $escrituras = [
        // administrador
        'administrador/agregar_usuario',
        'administrador/actualizar_usuario',
        'administrador/eliminar_usuario',
        'administrador/limpiar_usuarios_prueba',
        // dueno (terminales)
        'dueno/agregar_terminal',
        'dueno/actualizar_terminal',
        'dueno/eliminar_terminal',
        'dueno/limpiar_terminales_prueba',
        // empresas
        'empresas/agregar',
        'empresas/editar',
        'empresas/eliminar',
        'empresas/limpiar_prueba',
        // vehiculos
        'vehiculos/agregar',
        'vehiculos/actualizar',
        'vehiculos/actualizar_configuracion',
        'vehiculos/eliminar',
        'vehiculos/subir_foto',
        // viajes
        'viajes/limpiar_prueba',
        'viajes/guardar',
        'viajes/guardar_declaracion',
        'viajes/eliminar',
        'viajes/agregar_micro',
        'viajes/eliminar_micro',
        'viajes/migrar_pasajeros',
        'viajes/agregar_terminal',
        'viajes/eliminar_terminal',
        'viajes/actualizar_monto_micro',
        'viajes/seleccionar_asiento',
        'viajes/deseleccionar_asiento',
        'viajes/reiniciar_seleccion_completa',
        'viajes/reservar_asiento',
        'viajes/asignar_pasajero_reserva',
        'viajes/liberar_reserva_asiento',
        'viajes/cambiar_asiento',
        'viajes/guardar_opciones_avanzadas',
        'viajes/guardar_opciones_terminal',
        // ventas
        'ventas/confirmar',
        'ventas/cancelar',
        'ventas/pagar_cupon',
        'ventas/guardar',
        'ventas/limpiar_prueba',
        // pasajeros
        'pasajeros/crear',
        'pasajeros/subir_declaracion',
        'pasajeros/eliminar_declaracion',
        'pasajeros/actualizar',
        'pasajeros/eliminar',
        'pasajeros/limpiar_prueba',
        // rendiciones
        'rendiciones/confirmar',
        'rendiciones/aceptar_ajuste',
        // liquidaciones
        'liquidaciones/confirmar',
        // cancelaciones
        'cancelaciones/limpiar_prueba',
        // grafo
        'grafo/eliminar_huerfanos',
        'grafo/migracion_limpiar',
        'grafo/migraciones_aplicar',
    ];
    return in_array($accion, $escrituras, true);
}

/**
 * Devuelve el nodo del compartido del solicitante si es
 * terminal, o null en otros casos.
 *
 * Fase B2.3.5b.1. Después del repuntado (B2.3.5a), el enlace
 * `dueno` del terminal apunta al compartido. Las funciones
 * de navegación que aceptan un `?Nodo $nodo_contexto` lo
 * usan para navegar por el subgrafo del terminal.
 *
 * Dueño, admin y soporte devuelven null: navegan por el
 * camino default (`usuarios → dueño`).
 *
 * @param string $nombre_solicitante
 * @return Nodo|null
 */
function _contexto_solicitante(string $nombre_solicitante): ?Nodo {
    if ($nombre_solicitante === '') return null;
    $nodo_sol = Nodo::nodo_por_id('us_' . $nombre_solicitante);
    if (!$nodo_sol) return null;
    $nivel = $nodo_sol->adyacente('nivel');
    if (!$nivel) {
        $publico = $nodo_sol->adyacente('publico');
        if ($publico) $nivel = $publico->adyacente('nivel');
    }
    if (!$nivel || $nivel->dato() !== 'terminal') return null;
    return $nodo_sol->adyacente('dueno');
}

/**
 * Devuelve el nombre del solicitante si es terminal, o null
 * en otros casos. Se usa como filtro opcional en las
 * funciones que reciben `?string $nombre_terminal`.
 *
 * Fase B2.3.5b.1.
 *
 * @param string $nombre_solicitante
 * @return string|null
 */
function _nombre_terminal_solicitante(string $nombre_solicitante): ?string {
    if ($nombre_solicitante === '') return null;
    $nodo_sol = Nodo::nodo_por_id('us_' . $nombre_solicitante);
    if (!$nodo_sol) return null;
    $nivel = $nodo_sol->adyacente('nivel');
    if (!$nivel) {
        $publico = $nodo_sol->adyacente('publico');
        if ($publico) $nivel = $publico->adyacente('nivel');
    }
    if (!$nivel || $nivel->dato() !== 'terminal') return null;
    return $nombre_solicitante;
}

/**
 * Devuelve el nombre de terminal para usar como filtro
 * en funciones que lo aceptan (buscar venta por id,
 * cancelar, pagar cupón, info cancelación).
 *
 * Diferencias con _nombre_terminal_solicitante:
 *   - Solicitante terminal: su propio nombre (ignora el
 *     POST; un terminal no puede operar sobre ventas
 *     ajenas).
 *   - Solicitante admin o soporte: el `nombre_terminal`
 *     del POST si viene. El admin puede operar en nombre
 *     de cualquier terminal (mismo criterio que
 *     confirmar_venta_actual).
 *   - Cualquier otro caso: null.
 *
 * @param string $nombre_solicitante
 * @param array  $post
 * @return string|null
 * @since 1.5piloto.79i
 */
function _nombre_terminal_para_busqueda(string $nombre_solicitante, array $post): ?string {
    $nt = _nombre_terminal_solicitante($nombre_solicitante);
    if ($nt !== null) return $nt;

    if ($nombre_solicitante === '') return null;
    $nodo_sol = Nodo::nodo_por_id('us_' . $nombre_solicitante);
    if (!$nodo_sol) return null;
    $nivel = $nodo_sol->adyacente('nivel');
    if (!$nivel) {
        $publico = $nodo_sol->adyacente('publico');
        if ($publico) $nivel = $publico->adyacente('nivel');
    }
    $nivel_str = $nivel ? $nivel->dato() : '';
    if ($nivel_str !== 'admin' && $nivel_str !== 'soporte') return null;

    $nt_post = trim((string)($post['nombre_terminal'] ?? ''));
    return $nt_post !== '' ? $nt_post : null;
}

/**
 * Devuelve el nombre del dueño sobre el que opera el
 * solicitante, o null si no aplica.
 *
 * Reglas:
 *   - Solicitante dueño: el nombre es él mismo.
 *   - Solicitante admin o soporte: el del POST
 *     (`nombre_dueno`), ya validado por el chequeo
 *     global del enrutador con _verificar_permiso_dueno.
 *   - Solicitante terminal (o cualquier otro): null.
 *     El terminal usa $nombre_terminal para restringir
 *     la búsqueda por su contexto.
 *
 * Se usa para pasar $nombre_dueno a las funciones que
 * buscan por id (Venta), que con carga parcial no
 * pueden navegar desde la raíz `usuarios`.
 *
 * @param string $nombre_solicitante
 * @param array  $post
 * @return string|null
 * @since 1.5piloto.78x
 */
function _nombre_dueno_solicitante(string $nombre_solicitante, array $post = []): ?string {
    if ($nombre_solicitante === '') return null;
    $nodo_sol = Nodo::nodo_por_id('us_' . $nombre_solicitante);
    if (!$nodo_sol) return null;
    $nivel = $nodo_sol->adyacente('nivel');
    if (!$nivel) {
        $publico = $nodo_sol->adyacente('publico');
        if ($publico) $nivel = $publico->adyacente('nivel');
    }
    $nivel_str = $nivel ? $nivel->dato() : '';
    if ($nivel_str === 'dueno') return $nombre_solicitante;
    if ($nivel_str === 'admin' || $nivel_str === 'soporte') {
        $nd = trim((string)($post['nombre_dueno'] ?? ''));
        return $nd !== '' ? $nd : null;
    }
    return null;
}

/**
 * Devuelve true si el usuario de la sesión puede imprimir el tipo.
 *
 * Fase 2 (v1.5piloto.84b, ampliado en 84d). Valida `tipo`
 * contra el `nivel` del usuario de la sesión. No navega el
 * grafo: es un chequeo de defensa en profundidad, la
 * restricción real la hace el contexto (si el recurso no
 * está en el contexto del usuario, no se encuentra).
 *
 * Reglas:
 *   - Admin / soporte: cualquier tipo.
 *   - Dueño: los tipos de su subgrafo.
 *   - Terminal: los tipos de su compartido.
 *   - Cualquier otro: false.
 *
 * Caso especial `informe_ventas` (v84d): el usuario puede
 * pedir dos cosas distintas (`tipo_ventas=dueno` para ver
 * todas las ventas del dueño, o `tipo_ventas=terminal` para
 * ver solo las de una terminal). Se restringe el `nombre`:
 *   - Dueño:
 *     - `tipo_ventas=dueno` → `nombre` == dueño de sesión.
 *     - `tipo_ventas=terminal` → permitido (el contexto
 *       filtra si la terminal no es suya).
 *   - Terminal:
 *     - `tipo_ventas=terminal` → `nombre` == terminal de
 *       sesión.
 *     - `tipo_ventas=dueno` → `nombre` == dueño del terminal.
 *     - Otros → false.
 *
 * Nota sobre `tipo_ventas=dueno` para terminal: el terminal
 * ve TODAS las ventas del dueño, no solo las suyas. Es el
 * comportamiento del botón "Informe" antes de esta tanda
 * (con carga total ya funcionaba así). Se preserva. Si en
 * el futuro se quiere restringir, forzar `tipo_ventas=terminal`
 * en el frontend o filtrar en `imprimir_informe_ventas`.
 *
 * @param array  $usuario_sesion Array de `usuario_sesion_actual()`.
 * @param string $tipo           Tipo de impresión.
 * @param array  $get            Query string (`$_GET`).
 * @return bool
 * @since 1.5piloto.84b
 */
function _puede_imprimir(array $usuario_sesion, string $tipo, array $get = []): bool {
    $nivel = (string)($usuario_sesion['nivel'] ?? '');
    if ($nivel === 'admin' || $nivel === 'soporte') return true;

    $tipos_dueno = [
        'pasajes', 'cupon', 'pasaje_reserva', 'pasajes_actualizados',
        'informe_ventas', 'informe_rendicion', 'informe_liquidacion',
        'informe_cancelacion', 'croquis_micro', 'planilla_pasajeros_micro',
        'declaracion_jurada',
    ];
    $tipos_terminal = [
        'pasajes', 'cupon', 'pasaje_reserva', 'pasajes_actualizados',
        'informe_cancelacion', 'informe_ventas', 'croquis_micro',
        'planilla_pasajeros_micro', 'declaracion_jurada',
    ];

    $nombre_sesion = (string)($usuario_sesion['nombre_usuario'] ?? '');
    $dueno_sesion = (string)($usuario_sesion['dueno'] ?? '');

    if ($nivel === 'dueno') {
        if (!in_array($tipo, $tipos_dueno, true)) return false;
        if ($tipo === 'informe_ventas') {
            $tipo_ventas = (string)($get['tipo_ventas'] ?? 'dueno');
            $nombre_v = (string)($get['nombre'] ?? '');
            if ($tipo_ventas === 'dueno') return $nombre_v === $nombre_sesion;
            // tipo_ventas=terminal: el contexto filtra si
            // la terminal no es suya. Permitido.
            return true;
        }
        return true;
    }

    if ($nivel === 'terminal') {
        if (!in_array($tipo, $tipos_terminal, true)) return false;
        if ($tipo === 'informe_ventas') {
            $tipo_ventas = (string)($get['tipo_ventas'] ?? 'dueno');
            $nombre_v = (string)($get['nombre'] ?? '');
            // Fase 3 (v1.5piloto.84e): el terminal solo puede
            // ver SUS propias ventas. Se exige
            // tipo_ventas=terminal y nombre=terminal de sesión.
            // Cierra el leak del camino antiguo (tipo_ventas=dueno
            // + nombre del dueño → veía las ventas de otros
            // terminales del mismo dueño).
            return $tipo_ventas === 'terminal' && $nombre_v === $nombre_sesion;
        }
        return true;
    }

    return false;
}

/**
 * Devuelve los contextos que hay que cargar para una
 * operación dada, según el solicitante.
 *
 * Etapa 0 del plan de carga parcial (v1.5piloto.78b):
 * **siempre devuelve null** (carga total). No se activa
 * todavía. La tabla concreta se arma en la Etapa 1.
 *
 * Contrato de retorno:
 *   - null      → carga total. El llamador debe usar
 *                 Controlador::cargar($nombre).
 *   - string[]  → carga parcial. El llamador debe usar
 *                 Controlador::cargar_parcial($nombre, $contextos).
 *
 * Criterio para Etapa 1 (a confirmar caso por caso):
 *   - null                        → carga total (fallback).
 *   - ['usuarios', 'sesiones', 'aplicacion']
 *                                 → bootstrap mínimo (login).
 *   - ['us_<sol>']                → operaciones del solicitante.
 *   - ['us_<sol>', 'us_<dueno>']  → terminal que necesita ver
 *                                   al dueño (o su compartido).
 *   - Todos los us_*              → admin / soporte.
 *
 * Ver `prompts/plan_actual.md` §1.10 para el plan completo.
 *
 * @param string $accion
 * @param string $nombre_solicitante
 * @return string[]|null
 * @since 1.5piloto.78b
 */
function _contextos_para_operacion(string $accion, string $nombre_solicitante, array $get = []): ?array {
    // Caso 1: POST con acción. Es la operación principal.
    // Si hay solicitante, carga parcial con su contexto. La
    // topología decide el resto:
    //   - Admin: tiene un enlace `usuarios` desde su propio
    //     nodo (migración 1c.1b). Su carga parcial trae todo.
    //   - Soporte: su carga parcial trae solo sus dueños
    //     asignados (enlace `duenos`).
    //   - Dueño / terminal: su propio subgrafo.
    // Si no hay solicitante, carga total (fallback).
    if ($accion !== '') {
        if ($nombre_solicitante === '') return null;

        // Fase 1c.2: acciones que crean/editan/eliminan usuarios
        // necesitan la raíz `usuarios` en memoria (para colgar o
        // descolgar el usuario nuevo y que `listar_usuarios` lo
        // vea). Con carga parcial del dueño, `usuarios` no está.
        // Carga total para estas acciones puntuales.
        $acciones_carga_total = [
            'dueno/agregar_terminal',
            'dueno/actualizar_terminal',
            'dueno/eliminar_terminal',
            'administrador/agregar_usuario',
            'administrador/actualizar_usuario',
            'administrador/eliminar_usuario',
        ];
        if (in_array($accion, $acciones_carga_total, true)) {
            return null;
        }

        // Fix A.1c (v1.5piloto.84k): agregar `aplicacion` al
        // contexto para que la pestaña Grafo → Migraciones
        // funcione en carga parcial. `aplicacion` es un ID
        // especial (raíz de contexto), y desde él se alcanza
        // `migraciones`. Sin esto, el admin/soporte en carga
        // parcial no puede listar ni aplicar migraciones
        // (_migraciones_contenedor() devuelve null porque
        // `aplicacion` no está en memoria).
        //
        // Costo: 2 nodos extra por request (aplicacion y
        // migraciones). Despreciable.
        return ['us_' . $nombre_solicitante, 'aplicacion'];
    }

    // Caso 2: GET de impresión. Fase 2 (v1.5piloto.84b):
    // el pre-check de index.php ya validó sesión y permisos
    // antes de llegar acá. El contexto se arma con:
    //   - el `dueno` del GET si viene (backward compat con
    //     las URLs existentes que lo pasan);
    //   - si no, el contexto natural del usuario de la sesión
    //     (us_<nombre>).
    // En ningún caso se hace carga total: siempre parcial.
    if (isset($get['imprimir']) && $get['imprimir'] === '1') {
        $usuario_imp = usuario_sesion_actual();
        if ($usuario_imp === null) return null; // defensivo (pre-check ya devolvió 403)
        $nombre_imp = (string)($usuario_imp['nombre_usuario'] ?? '');
        if ($nombre_imp === '') return null;

        $dueno_imp = trim((string)($get['dueno'] ?? ''));
        if ($dueno_imp !== '') return ['us_' . $dueno_imp];

        return ['us_' . $nombre_imp];
    }

    // Caso 3: cualquier otro GET. Incluye:
    //   - la carga del HTML de la interfaz,
    //   - los bloques ?migrar_*=1 y ?probar_*=1 (necesitan
    //     el grafo completo),
    //   - cualquier diagnóstico.
    // Todos carga total.
    return null;
}

/**
 * Enruta una petición POST según la acción indicada.
 *
 * @param string $accion Acción en formato "modulo/subaccion".
 * @param array $post Datos recibidos por POST.
 * @return void
 */
function enrutar_peticion_post(string $accion, array $post): void {
    $partes = explode('/', $accion);
    $modulo = $partes[0] ?? '';
    $subaccion = $partes[1] ?? '';

    // Fase 3 (v1.5piloto.84e): sesión server-side.
    // Para acciones no públicas, el nombre_solicitante sale
    // de $_SESSION, no del POST. El POST puede seguir
    // mandándolo (el interceptor del frontend lo hace),
    // pero el backend lo ignora.
    //
    // index.php ya validó que la sesión existe antes de
    // llegar acá. Este chequeo es defensa en profundidad
    // (por si alguien llama a enrutar_peticion_post desde
    // otro lugar en el futuro).
    if (!_es_accion_publica($accion)) {
        $sesion_f3 = usuario_sesion_actual();
        if ($sesion_f3 === null) {
            responder_json(['exito' => false, 'error' => 'Sesión expirada o no iniciada. Volvé a iniciar sesión.']);
        }
        $post['nombre_solicitante'] = (string)($sesion_f3['nombre_usuario'] ?? '');
    }

    // Fase 3c (v1.5piloto.84g): chequeo pre-escritura.
    // Si la acción modifica el grafo, verificar el token
    // SIEMPRE, sin importar el TTL de 30s. Cierra la
    // ventana entre el cierre remoto y la próxima
    // detección (en lecturas puede ser de hasta 30s, en
    // escrituras es 0).
    if (!_es_accion_publica($accion) && _es_accion_escritura($accion)) {
        $prefijo_esc = Entorno::prefijo_sesion();
        $token_esc = token_sesion_actual();
        if ($token_esc !== null) {
            $res_esc = validar_token_sesion($token_esc);
            if ($res_esc === null) {
                limpiar_sesion_php();
                responder_json(['exito' => false, 'error' => 'Sesión cerrada o expirada. Volvé a iniciar sesión.']);
            }
            $_SESSION[$prefijo_esc . 'ultima_validacion_token'] = time();
        }
    }

    // Fase 3b (v1.5piloto.84f): chequeo periódico del token.
    // Endurece el cierre remoto (dueño cierra la sesión de un
    // terminal). TTL de 30s: como máximo 1 chequeo cada 30s
    // por usuario activo. El polling del sistema
    // (viajes/estado_asientos) no dispara chequeo, para no
    // sumar hits al hosting cuando el usuario está inactivo
    // con la app abierta. La sesión NO se cierra por
    // inactividad: solo por logout, cierre remoto, o si el
    // token dejó de estar en el grafo.
    if (!_es_accion_publica($accion) && !_es_accion_polling($accion)) {
        $prefijo_tok = Entorno::prefijo_sesion();
        $ultima_val = (int)($_SESSION[$prefijo_tok . 'ultima_validacion_token'] ?? 0);
        if (time() - $ultima_val > 30) {
            $token_actual = token_sesion_actual();
            if ($token_actual !== null) {
                $res_tok = validar_token_sesion($token_actual);
                if ($res_tok === null) {
                    limpiar_sesion_php();
                    responder_json(['exito' => false, 'error' => 'Sesión cerrada o expirada. Volvé a iniciar sesión.']);
                }
                $_SESSION[$prefijo_tok . 'ultima_validacion_token'] = time();
            }
        }
    }

    // Chequeo global: si viene nombre_solicitante y nombre_dueno,
    // verificar que el solicitante tenga permiso sobre ese dueño.
    $nombre_solicitante = $post['nombre_solicitante'] ?? '';
    $nombre_dueno_post = $post['nombre_dueno'] ?? '';
    if ($nombre_solicitante !== '' && $nombre_dueno_post !== '') {
        if (!_verificar_permiso_dueno($nombre_solicitante, $nombre_dueno_post)) {
            responder_json(['exito' => false, 'error' => 'Permiso denegado sobre el dueño solicitado']);
        }
    }

    switch ($modulo) {
        case 'autenticar':
            switch ($subaccion) {
                case 'verificar':
                    $codigo = $post['codigo'] ?? '';
                    $usuario_ingresado = $post['usuario'] ?? '';
                    $contrasena_ingresada = $post['contrasena'] ?? '';

                    if ($usuario_ingresado !== '' && $contrasena_ingresada !== '') {
                        $usuario = autenticar_por_usuario($usuario_ingresado, $contrasena_ingresada);
                    } else {
                        $usuario = autenticar_por_codigo($codigo);
                    }

                    if ($usuario) {
                        // Fase 1 de seguridad (1.5piloto.84a): la
                        // logica del dueno de terminal vive ahora
                        // dentro de _construir_respuesta_login, para
                        // que la sesion PHP se guarde con el array
                        // completo.
                        responder_json(['exito' => true, 'usuario' => $usuario]);
                    } else {
                        responder_json(['exito' => false, 'error' => 'Credenciales incorrectas']);
                    }
                    break;
                default:
                    responder_json(['exito' => false, 'error' => 'Subacción de autenticación no válida']);
            }
            break;

        case 'administrador':
            // Determinar el nivel del solicitante (excepto verificar).
            // Fase B3.1: ID especial directo.
            $nombre_sol_admin = $post['nombre_solicitante'] ?? '';
            $nodo_sol_admin = ($nombre_sol_admin !== '') ? Nodo::nodo_por_id('us_' . $nombre_sol_admin) : null;
            $nodo_nivel_sol = $nodo_sol_admin ? $nodo_sol_admin->adyacente('nivel') : null;
            $nivel_sol = $nodo_nivel_sol ? $nodo_nivel_sol->dato() : '';
            if ($subaccion !== 'verificar' && !in_array($nivel_sol, ['admin', 'soporte'], true)) {
                responder_json(['exito' => false, 'error' => 'Permiso denegado']);
            }

            switch ($subaccion) {
                case 'verificar':
                    $codigo = $post['codigo'] ?? '';
                    if (verificar_codigo_admin($codigo)) {
                        responder_json(['exito' => true]);
                    } else {
                        responder_json(['exito' => false, 'error' => 'Código incorrecto']);
                    }
                    break;

                case 'listar_usuarios':
                    // A.3a: el panel admin pide la columna App.
                    if ($nivel_sol === 'soporte') {
                        responder_json(['exito' => true, 'usuarios' => listar_usuarios_de_soporte($nombre_sol_admin, true)]);
                    } else {
                        responder_json(['exito' => true, 'usuarios' => listar_usuarios(true)]);
                    }
                    break;

                case 'listar_duenos':
                    responder_json(['exito' => true, 'duenos' => listar_duenos($nombre_sol_admin)]);
                    break;

                case 'listar_sesiones':
                    if ($nivel_sol === 'soporte') {
                        $nombre_dueno_filtro = $post['nombre_dueno'] ?? '';
                        $nombres = listar_nombres_usuarios_para_soporte($nombre_sol_admin, $nombre_dueno_filtro);
                        responder_json(['exito' => true, 'sesiones' => listar_sesiones_de_usuarios($nombres)]);
                    } else {
                        responder_json(['exito' => true, 'sesiones' => listar_sesiones()]);
                    }
                    break;

                case 'agregar_usuario':
                    $resultado = agregar_usuario($post);
                    responder_json($resultado);
                    break;

                case 'actualizar_usuario':
                    $resultado = actualizar_usuario($post);
                    responder_json($resultado);
                    break;

                case 'eliminar_usuario':
                    $nombre_usuario = $post['nombre_usuario'] ?? '';
                    $resultado = eliminar_usuario($nombre_usuario);
                    responder_json($resultado);
                    break;

                case 'listar_soportes':
                    if ($nivel_sol !== 'admin') {
                        responder_json(['exito' => false, 'error' => 'Solo el administrador puede listar soportes']);
                    }
                    responder_json(['exito' => true, 'soportes' => listar_soportes()]);
                    break;

                case 'listar_duenos_de_soporte':
                    if ($nivel_sol !== 'admin') {
                        responder_json(['exito' => false, 'error' => 'Solo el administrador puede listar los dueños de un soporte']);
                    }
                    $nombre_soporte = $post['nombre_soporte'] ?? '';
                    if (empty($nombre_soporte)) {
                        responder_json(['exito' => false, 'error' => 'Soporte no especificado']);
                    }
                    responder_json(['exito' => true, 'duenos' => listar_duenos_de_soporte($nombre_soporte)]);
                    break;

                case 'listar_duenos_disponibles':
                    if ($nivel_sol !== 'admin') {
                        responder_json(['exito' => false, 'error' => 'Solo el administrador puede listar todos los dueños']);
                    }
                    responder_json(['exito' => true, 'duenos' => listar_duenos()]);
                    break;

                case 'limpiar_usuarios_prueba':
                    // Solo admin + modo pruebas. Sin dueño
                    // específico: aplica global.
                    $resultado_lup = limpiar_usuarios_de_prueba();
                    responder_json($resultado_lup);
                    break;

                default:
                    responder_json(['exito' => false, 'error' => 'Subacción de administrador no válida']);
            }
            break;

        case 'dueno':
            switch ($subaccion) {
                case 'listar_terminales':
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }
                    $terminales = listar_terminales_de_dueno($nombre_dueno);
                    responder_json(['exito' => true, 'terminales' => $terminales]);
                    break;

                case 'agregar_terminal':
                    // Forzar nivel y dueño
                    $post['nivel'] = 'terminal';
                    $post['dueno'] = $post['nombre_dueno'] ?? '';
                    if (empty($post['dueno'])) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }
                    $resultado = agregar_usuario($post);
                    responder_json($resultado);
                    break;

                case 'actualizar_terminal':
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }
                    $resultado = actualizar_terminal($post, $nombre_dueno);
                    responder_json($resultado);
                    break;

                case 'eliminar_terminal':
                    $nombre_usuario = $post['nombre_usuario'] ?? '';
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }
                    $resultado = eliminar_terminal($nombre_usuario, $nombre_dueno);
                    responder_json($resultado);
                    break;

                case 'listar_sesiones_terminales':
                    // Chequeo de nivel: solo admin, soporte y dueño.
                    // Fase B3.1: ID especial directo.
                    $nombre_sol_dueno = $post['nombre_solicitante'] ?? '';
                    $nodo_sol_dueno = ($nombre_sol_dueno !== '') ? Nodo::nodo_por_id('us_' . $nombre_sol_dueno) : null;
                    $nodo_nivel_dueno = $nodo_sol_dueno ? $nodo_sol_dueno->adyacente('nivel') : null;
                    $nivel_sol_dueno = $nodo_nivel_dueno ? $nodo_nivel_dueno->dato() : '';
                    if (!in_array($nivel_sol_dueno, ['admin', 'soporte', 'dueno'], true)) {
                        responder_json(['exito' => false, 'error' => 'Permiso denegado']);
                    }

                    // No se confía en la lista de terminales del cliente:
                    // se leen las terminales reales del dueño.
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }
                    $terminales_datos = listar_terminales_de_dueno($nombre_dueno);
                    $nombres_terminales = array_map(function($t) { return (string)$t['nombre_usuario']; }, $terminales_datos);
                    $sesiones = listar_sesiones_de_usuarios($nombres_terminales);
                    responder_json(['exito' => true, 'sesiones' => $sesiones]);
                    break;

                case 'limpiar_terminales_prueba':
                    // Solo admin + modo pruebas (chequeo
                    // interno de es_pruebas en la función).
                    $nombre_sol_ltp = $post['nombre_solicitante'] ?? '';
                    $nodo_sol_ltp = ($nombre_sol_ltp !== '') ? Nodo::nodo_por_id('us_' . $nombre_sol_ltp) : null;
                    $nodo_nivel_ltp = $nodo_sol_ltp ? $nodo_sol_ltp->adyacente('nivel') : null;
                    $nivel_sol_ltp = $nodo_nivel_ltp ? $nodo_nivel_ltp->dato() : '';
                    if ($nivel_sol_ltp !== 'admin') {
                        responder_json(['exito' => false, 'error' => 'Solo el administrador puede ejecutar esta acción']);
                    }
                    $nombre_dueno_ltp = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_dueno_ltp)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }
                    $resultado_ltp = limpiar_terminales_de_prueba($nombre_dueno_ltp);
                    responder_json($resultado_ltp);
                    break;

                default:
                    responder_json(['exito' => false, 'error' => 'Subacción de dueño no válida']);
            }
            break;

        case 'sesiones':
            if ($subaccion === 'cerrar') {
                $token = $post['token'] ?? '';
                if (empty($token)) {
                    responder_json(['exito' => false, 'error' => 'Token no válido']);
                }
                $nombre_solicitante_cerrar = $post['nombre_solicitante'] ?? '';
                if (!_puede_cerrar_sesion($nombre_solicitante_cerrar, $token)) {
                    responder_json(['exito' => false, 'error' => 'Permiso denegado']);
                }
                // Fase 1 de seguridad (1.5piloto.84a): si el token
                // cerrado es el de la sesion PHP actual, limpiar
                // $_SESSION (logout local). Si es de otro (dueno
                // cerrando terminal, admin cerrando un usuario),
                // NO tocar la sesion del solicitante.
                $token_propio = token_sesion_actual();
                $es_logout_local = ($token_propio !== null && $token_propio === $token);

                if (cerrar_sesion($token)) {
                    if ($es_logout_local) {
                        limpiar_sesion_php();
                    }
                    responder_json(['exito' => true]);
                } else {
                    responder_json(['exito' => false, 'error' => 'Token no válido']);
                }
            } elseif ($subaccion === 'validar') {
                $token = $post['token'] ?? '';
                $resultado = validar_token_sesion($token);
                if ($resultado) {
                    $nodo_usuario = $resultado['nodo'];
                    $nombre_usuario = $resultado['nombre_usuario'];
                    $nodo_nivel = $nodo_usuario->adyacente('nivel');
                    $nodo_nombre_real = $nodo_usuario->adyacente('nombre_real');
                    $usuario = [
                        'nombre_usuario' => $nombre_usuario,
                        'nombre_real' => $nodo_nombre_real ? $nodo_nombre_real->dato() : $nombre_usuario,
                        'nivel' => $nodo_nivel ? $nodo_nivel->dato() : 'terminal',
                    ];
                    // Si es terminal, incluir dueño
                    if ($usuario['nivel'] === 'terminal') {
                        $nodo_dueno = $nodo_usuario->adyacente('dueno');
                        $usuario['dueno'] = $nodo_dueno ? $nodo_dueno->dato() : '';
                    }
                    // Si es soporte, incluir la lista de dueños asignados.
                    if ($usuario['nivel'] === 'soporte') {
                        $duenos = [];
                        $nodo_duenos = $nodo_usuario->adyacente('duenos');
                        if ($nodo_duenos) {
                            foreach ($nodo_duenos->adyacentes() as $nombre_d => $nodo_d) {
                                $duenos[] = (string)$nombre_d;
                            }
                        }
                        $usuario['duenos'] = $duenos;
                    }
                    // Fase 1 de seguridad (1.5piloto.84a): rehidratar
                    // $_SESSION con el token validado. El usuario
                    // recarga la pagina, el JS lee el token del
                    // localStorage y manda este POST. Aca el backend
                    // conecta la cookie PHPSESSID con la sesion del
                    // grafo de credenciales. A partir de aca, las
                    // proximas requests (impresion incluida) tienen
                    // identidad server-side.
                    $usuario['token_sesion'] = $token;
                    guardar_sesion_php($usuario);
                    responder_json(['exito' => true, 'usuario' => $usuario]);
                } else {
                    // Token invalido o expirado: limpiar la sesion
                    // PHP para que no quede una identidad vieja
                    // colgada.
                    limpiar_sesion_php();
                    responder_json(['exito' => false, 'error' => 'Sesión no válida']);
                }
            }else {
                responder_json(['exito' => false, 'error' => 'Subacción de sesiones no válida']);
            }
            break;
        case 'empresas':
            switch ($subaccion) {
                case 'listar':
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }
                    // Fase B2.3.5b.3: contexto del solicitante.
                    $nodo_contexto = _contexto_solicitante($nombre_solicitante);
                    $empresas = listar_empresas_de_dueno($nombre_dueno, $nodo_contexto);
                    responder_json(['exito' => true, 'empresas' => $empresas]);
                    break;

                case 'agregar':
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    $nombre_empresa = $post['nombre_empresa'] ?? '';
                    $nombre_real = $post['nombre_real'] ?? '';
                    $resultado = agregar_empresa($nombre_dueno, $nombre_empresa, $nombre_real);
                    responder_json($resultado);
                    break;
                case 'editar':
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    $nombre_empresa = $post['nombre_empresa'] ?? '';
                    $nuevo_nombre = $post['nuevo_nombre'] ?? '';
                    if (empty($nombre_dueno) || empty($nombre_empresa)) {
                        responder_json(['exito' => false, 'error' => 'Dueño y empresa son obligatorios']);
                    }
                    $resultado = editar_empresa($nombre_dueno, $nombre_empresa, $nuevo_nombre);
                    responder_json($resultado);
                    break;
                case 'eliminar':
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    $nombre_empresa = $post['nombre_empresa'] ?? '';
                    if (empty($nombre_dueno) || empty($nombre_empresa)) {
                        responder_json(['exito' => false, 'error' => 'Dueño y empresa son obligatorios']);
                    }
                    $resultado = eliminar_empresa($nombre_dueno, $nombre_empresa);
                    responder_json($resultado);
                    break;

                case 'limpiar_prueba':
                    // Solo admin + modo pruebas (chequeo
                    // interno de es_pruebas en la función).
                    $nombre_sol_lep = $post['nombre_solicitante'] ?? '';
                    $nodo_sol_lep = ($nombre_sol_lep !== '') ? Nodo::nodo_por_id('us_' . $nombre_sol_lep) : null;
                    $nodo_nivel_lep = $nodo_sol_lep ? $nodo_sol_lep->adyacente('nivel') : null;
                    $nivel_sol_lep = $nodo_nivel_lep ? $nodo_nivel_lep->dato() : '';
                    if ($nivel_sol_lep !== 'admin') {
                        responder_json(['exito' => false, 'error' => 'Solo el administrador puede ejecutar esta acción']);
                    }
                    $nombre_dueno_lep = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_dueno_lep)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }
                    $resultado_lep = limpiar_empresas_vehiculos_de_prueba($nombre_dueno_lep);
                    responder_json($resultado_lep);
                    break;

                default:
                    responder_json(['exito' => false, 'error' => 'Subacción de empresas no válida']);
            }
            break;
        case 'vehiculos':
            switch ($subaccion) {
                case 'listar':
                    $nombre_empresa = $post['nombre_empresa'] ?? '';
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_empresa)) {
                        responder_json(['exito' => false, 'error' => 'Empresa no especificada']);
                    }
                    if (empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }
                    // Fase B2.3.5b.3: contexto del solicitante.
                    $nodo_contexto = _contexto_solicitante($nombre_solicitante);
                    $vehiculos = listar_vehiculos_de_empresa($nombre_empresa, $nombre_dueno, $nodo_contexto);
                    responder_json(['exito' => true, 'vehiculos' => $vehiculos]);
                    break;

                case 'agregar':
                    $nombre_empresa = $post['nombre_empresa'] ?? '';
                    $nombre_vehiculo = $post['nombre_vehiculo'] ?? '';
                    $nombre_real = $post['nombre_real'] ?? '';
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }
                    $resultado = agregar_vehiculo($nombre_empresa, $nombre_vehiculo, $nombre_dueno, $nombre_real);
                    responder_json($resultado);
                    break;
                case 'actualizar':
                    $nombre_empresa = $post['nombre_empresa'] ?? '';
                    $nombre_vehiculo = $post['nombre_vehiculo'] ?? '';
                    $nombre_real = $post['nombre_real'] ?? null;
                    $asientos = $post['asientos'] ?? null;
                    $nombre_dueno = $post['nombre_dueno'] ?? '';

                    if (empty($nombre_empresa) || empty($nombre_vehiculo)) {
                        responder_json(['exito' => false, 'error' => 'Empresa y vehículo son obligatorios']);
                    }
                    if (empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }

                    $datos = [];
                    if ($nombre_real !== null) {
                        $datos['nombre_real'] = $nombre_real;
                    }
                    if ($asientos !== null) {
                        $datos['asientos'] = (int)$asientos;
                    }

                    $resultado = actualizar_vehiculo($nombre_empresa, $nombre_vehiculo, $nombre_dueno, $datos);
                    responder_json($resultado);
                    break;
                case 'actualizar_configuracion':
                    $nombre_empresa = $post['nombre_empresa'] ?? '';
                    $nombre_vehiculo = $post['nombre_vehiculo'] ?? '';
                    $configuracion_json = $post['configuracion'] ?? '';
                    $nombre_dueno = $post['nombre_dueno'] ?? '';

                    if (empty($nombre_empresa) || empty($nombre_vehiculo)) {
                        responder_json(['exito' => false, 'error' => 'Empresa y vehículo son obligatorios']);
                    }
                    if (empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }

                    $configuracion = json_decode($configuracion_json, true);
                    if (!is_array($configuracion)) {
                        responder_json(['exito' => false, 'error' => 'Configuración inválida']);
                    }

                    $resultado = actualizar_configuracion_vehiculo($nombre_empresa, $nombre_vehiculo, $nombre_dueno, $configuracion);
                    responder_json($resultado);
                    break;
                case 'eliminar':
                    $nombre_empresa = $post['nombre_empresa'] ?? '';
                    $nombre_vehiculo = $post['nombre_vehiculo'] ?? '';
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_empresa) || empty($nombre_vehiculo)) {
                        responder_json(['exito' => false, 'error' => 'Empresa y vehículo son obligatorios']);
                    }
                    if (empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }
                    $resultado = eliminar_vehiculo($nombre_empresa, $nombre_vehiculo, $nombre_dueno);
                    responder_json($resultado);
                    break;
                case 'subir_foto':
                    $nombre_empresa = $post['nombre_empresa'] ?? '';
                    $nombre_vehiculo = $post['nombre_vehiculo'] ?? '';
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_empresa) || empty($nombre_vehiculo)) {
                        responder_json(['exito' => false, 'error' => 'Empresa y vehículo son obligatorios']);
                    }
                    if (empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }
                    if (!isset($_FILES['foto'])) {
                        responder_json(['exito' => false, 'error' => 'Archivo no enviado']);
                    }
                    $resultado = subir_foto_vehiculo($nombre_empresa, $nombre_vehiculo, $nombre_dueno, $_FILES['foto']);
                    responder_json($resultado);
                    break;
                default:
                    responder_json(['exito' => false, 'error' => 'Subacción de vehículos no válida']);
            }
            break;
        case 'viajes':
            switch ($subaccion) {
                case 'listar_por_dueno':
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }
                    $viajes = listar_viajes_de_dueno($nombre_dueno);
                    responder_json(['exito' => true, 'viajes' => $viajes]);
                    break;

                case 'listar_por_terminal':
                    $nombre_terminal = $post['nombre_terminal'] ?? '';
                    if (empty($nombre_terminal)) {
                        responder_json(['exito' => false, 'error' => 'Terminal no especificada']);
                    }
                    $viajes = listar_viajes_de_terminal($nombre_terminal);
                    responder_json(['exito' => true, 'viajes' => $viajes]);
                    break;

                case 'limpiar_prueba':
                    // Solo admin.
                    // Fase B3.1: ID especial directo.
                    $nombre_sol_lp = $post['nombre_solicitante'] ?? '';
                    $nodo_sol_lp = ($nombre_sol_lp !== '') ? Nodo::nodo_por_id('us_' . $nombre_sol_lp) : null;
                    $nodo_nivel_lp = $nodo_sol_lp ? $nodo_sol_lp->adyacente('nivel') : null;
                    $nivel_sol_lp = $nodo_nivel_lp ? $nodo_nivel_lp->dato() : '';
                    if ($nivel_sol_lp !== 'admin') {
                        responder_json(['exito' => false, 'error' => 'Solo el administrador puede ejecutar esta acción']);
                    }
                    $nombre_dueno_lp = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_dueno_lp)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }
                    $resultado_lp = limpiar_viajes_de_prueba($nombre_dueno_lp);
                    responder_json($resultado_lp);
                    break;

                case 'guardar':
                    // Alta o edición unificada, incluyendo opciones avanzadas
                    $resultado = guardar_viaje_completo($post);
                    responder_json($resultado);
                    break;

                case 'obtener_declaracion':
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    $nombre_viaje = $post['nombre_viaje'] ?? '';
                    $tipo_dj = $post['tipo_dj'] ?? 'mayor';
                    $forzar_default = ($post['forzar_default'] ?? '0') === '1';
                    if (empty($nombre_dueno) || empty($nombre_viaje)) {
                        responder_json(['exito' => false, 'error' => 'Parámetros incompletos']);
                    }
                    // Fase 1c.2: contexto del solicitante.
                    $nodo_contexto = _contexto_solicitante($nombre_solicitante);
                    $resultado = obtener_declaracion_jurada($nombre_dueno, $nombre_viaje, $tipo_dj, $forzar_default, $nodo_contexto);
                    responder_json($resultado);
                    break;

                case 'guardar_declaracion':
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    $nombre_viaje = $post['nombre_viaje'] ?? '';
                    $tipo_dj = $post['tipo_dj'] ?? 'mayor';
                    $contenido = $post['contenido'] ?? '';
                    if (empty($nombre_dueno) || empty($nombre_viaje)) {
                        responder_json(['exito' => false, 'error' => 'Parámetros incompletos']);
                    }
                    $resultado = guardar_declaracion_jurada($nombre_dueno, $nombre_viaje, $tipo_dj, $contenido);
                    responder_json($resultado);
                    break;

                case 'eliminar':
                    $nombre_viaje = $post['nombre_viaje'] ?? '';
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_viaje) || empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Parámetros incompletos']);
                    }
                    $resultado = eliminar_viaje($nombre_viaje, $nombre_dueno);
                    responder_json($resultado);
                    break;

                case 'agregar_micro':
                    $nombre_viaje = $post['nombre_viaje'] ?? '';
                    $nombre_empresa = $post['nombre_empresa'] ?? '';
                    $nombre_vehiculo = $post['nombre_vehiculo'] ?? '';
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    $monto = $post['monto'] ?? '0';
                    // Fase 1c.2: contexto del solicitante.
                    $nodo_contexto = _contexto_solicitante($nombre_solicitante);
                    $resultado = agregar_micro_a_viaje($nombre_viaje, $nombre_empresa, $nombre_vehiculo, $nombre_dueno, $monto, $nodo_contexto);
                    responder_json($resultado);
                    break;

                case 'eliminar_micro':
                    $nombre_viaje = $post['nombre_viaje'] ?? '';
                    $nombre_micro = $post['nombre_micro'] ?? '';
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_viaje) || empty($nombre_micro) || empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Parámetros incompletos']);
                    }
                    // Fase 1c.2: contexto del solicitante.
                    $nodo_contexto = _contexto_solicitante($nombre_solicitante);
                    $resultado = eliminar_micro_de_viaje($nombre_viaje, $nombre_micro, $nombre_dueno, $nodo_contexto);
                    responder_json($resultado);
                    break;

                case 'migrar_pasajeros':
                    // Tanda 1 (v1.5piloto.82e): mueve los asientos
                    // vendidos/reservados de un micro a otro dentro
                    // del mismo viaje. Dueño/admin/soporte. Terminal no.
                    $nombre_solicitante_mig = $post['nombre_solicitante'] ?? '';
                    if ($nombre_solicitante_mig === '') {
                        responder_json(['exito' => false, 'error' => 'Solicitante no especificado']);
                    }
                    $nodo_sol_mig = Nodo::nodo_por_id('us_' . $nombre_solicitante_mig);
                    $nivel_mig = '';
                    if ($nodo_sol_mig) {
                        $nivel_mig = $nodo_sol_mig->adyacente('nivel') ? $nodo_sol_mig->adyacente('nivel')->dato() : '';
                        if ($nivel_mig === '') {
                            $pub_mig = $nodo_sol_mig->adyacente('publico');
                            if ($pub_mig) $nivel_mig = $pub_mig->adyacente('nivel') ? $pub_mig->adyacente('nivel')->dato() : '';
                        }
                    }
                    if (!in_array($nivel_mig, ['admin', 'soporte', 'dueno'], true)) {
                        responder_json(['exito' => false, 'error' => 'Solo dueño, admin o soporte pueden migrar pasajeros']);
                    }
                    $nombre_dueno_mig = $post['nombre_dueno'] ?? '';
                    $nombre_viaje_mig = $post['nombre_viaje'] ?? '';
                    $nombre_micro_origen_mig = $post['nombre_micro_origen'] ?? '';
                    $nombre_micro_destino_mig = $post['nombre_micro_destino'] ?? '';
                    if (empty($nombre_dueno_mig) || empty($nombre_viaje_mig) || empty($nombre_micro_origen_mig) || empty($nombre_micro_destino_mig)) {
                        responder_json(['exito' => false, 'error' => 'Parámetros incompletos']);
                    }
                    $nodo_contexto_mig = _contexto_solicitante($nombre_solicitante_mig);
                    $resultado_mig = migrar_pasajeros_de_micro(
                        $nombre_dueno_mig,
                        $nombre_viaje_mig,
                        $nombre_micro_origen_mig,
                        $nombre_micro_destino_mig,
                        $nodo_contexto_mig
                    );
                    responder_json($resultado_mig);
                    break;

                case 'agregar_terminal':
                    $nombre_viaje = $post['nombre_viaje'] ?? '';
                    $nombre_terminal = $post['nombre_terminal'] ?? '';
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_viaje) || empty($nombre_terminal) || empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Parámetros incompletos']);
                    }
                    $resultado = agregar_terminal_autorizada($nombre_viaje, $nombre_terminal, $nombre_dueno);
                    responder_json($resultado);
                    break;

                case 'eliminar_terminal':
                    $nombre_viaje = $post['nombre_viaje'] ?? '';
                    $nombre_terminal = $post['nombre_terminal'] ?? '';
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_viaje) || empty($nombre_terminal) || empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Parámetros incompletos']);
                    }
                    $resultado = eliminar_terminal_autorizada($nombre_viaje, $nombre_terminal, $nombre_dueno);
                    responder_json($resultado);
                    break;

                case 'obtener_micro':
                    $nombre_viaje = $post['nombre_viaje'] ?? '';
                    $nombre_micro = $post['nombre_micro'] ?? '';
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_viaje) || empty($nombre_micro) || empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Parámetros incompletos']);
                    }
                    // Fase 1c.2: contexto del solicitante (terminal → compartido).
                    $nodo_contexto = _contexto_solicitante($nombre_solicitante);
                    $resultado = obtener_micro_de_viaje($nombre_viaje, $nombre_micro, $nombre_dueno, $nodo_contexto);
                    responder_json($resultado);
                    break;

                case 'actualizar_monto_micro':
                    $nombre_viaje = $post['nombre_viaje'] ?? '';
                    $nombre_micro = $post['nombre_micro'] ?? '';
                    $monto = $post['monto'] ?? '';
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_viaje) || empty($nombre_micro) || empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Parámetros incompletos']);
                    }
                    // Fase 1c.2: contexto del solicitante.
                    $nodo_contexto = _contexto_solicitante($nombre_solicitante);
                    $resultado = actualizar_monto_micro($nombre_viaje, $nombre_micro, $monto, $nombre_dueno, $nodo_contexto);
                    responder_json($resultado);
                    break;

                case 'renumerar_asientos':
                    // v84h: renumerar los asientos de un micro del viaje.
                    // Solo dueño/admin/soporte. El terminal no.
                    $nombre_viaje = $post['nombre_viaje'] ?? '';
                    $nombre_micro = $post['nombre_micro'] ?? '';
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    $mapa_json = $post['mapa'] ?? '[]';
                    if (empty($nombre_viaje) || empty($nombre_micro) || empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Parámetros incompletos']);
                    }
                    $nodo_sol_ren = ($nombre_solicitante !== '') ? Nodo::nodo_por_id('us_' . $nombre_solicitante) : null;
                    $nivel_ren = $nodo_sol_ren && $nodo_sol_ren->adyacente('nivel') ? $nodo_sol_ren->adyacente('nivel')->dato() : '';
                    if (!in_array($nivel_ren, ['admin', 'soporte', 'dueno'], true)) {
                        responder_json(['exito' => false, 'error' => 'Solo dueño, admin o soporte pueden renumerar asientos']);
                    }
                    $mapa = json_decode($mapa_json, true);
                    if (!is_array($mapa)) {
                        responder_json(['exito' => false, 'error' => 'Mapa inválido']);
                    }
                    $nodo_contexto = _contexto_solicitante($nombre_solicitante);
                    $resultado = renumerar_asientos_micro($nombre_dueno, $nombre_viaje, $nombre_micro, $mapa, $nodo_contexto);
                    responder_json($resultado);
                    break;

                case 'estado_asientos':
                    $nombre_viaje = $post['nombre_viaje'] ?? '';
                    $nombre_micro = $post['nombre_micro'] ?? '';
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_viaje) || empty($nombre_micro) || empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Parámetros incompletos']);
                    }
                    // Fase B2.3.5b.1: si el solicitante es terminal,
                    // navegar por su subgrafo compartido.
                    $nodo_contexto = _contexto_solicitante($nombre_solicitante);
                    $resultado = obtener_estados_asientos_micro($nombre_viaje, $nombre_micro, $nombre_dueno, $nodo_contexto);
                    responder_json($resultado);
                    break;

                case 'seleccionar_asiento':
                    $nombre_viaje = $post['nombre_viaje'] ?? '';
                    $nombre_micro = $post['nombre_micro'] ?? '';
                    $fila = $post['fila'] ?? '';
                    $columna = $post['columna'] ?? '';
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    $nombre_terminal = $post['nombre_terminal'] ?? '';
                    if (empty($nombre_viaje) || empty($nombre_micro) || empty($fila) || empty($columna) || empty($nombre_dueno) || empty($nombre_terminal)) {
                        responder_json(['exito' => false, 'error' => 'Parámetros incompletos']);
                    }
                    $piso = $post['piso'] ?? null;
                    $resultado = seleccionar_asiento_micro($nombre_viaje, $nombre_micro, $fila, $columna, $nombre_dueno, $nombre_terminal, $piso);
                    responder_json($resultado);
                    break;

                case 'deseleccionar_asiento':
                    $nombre_viaje = $post['nombre_viaje'] ?? '';
                    $nombre_micro = $post['nombre_micro'] ?? '';
                    $fila = $post['fila'] ?? '';
                    $columna = $post['columna'] ?? '';
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    $nombre_terminal = $post['nombre_terminal'] ?? '';
                    if (empty($nombre_viaje) || empty($nombre_micro) || empty($fila) || empty($columna) || empty($nombre_dueno) || empty($nombre_terminal)) {
                        responder_json(['exito' => false, 'error' => 'Parámetros incompletos']);
                    }
                    $piso = $post['piso'] ?? null;
                    $resultado = deseleccionar_asiento_micro($nombre_viaje, $nombre_micro, $fila, $columna, $nombre_dueno, $nombre_terminal, $piso);
                    responder_json($resultado);
                    break;

                case 'reiniciar_seleccion_completa':
                    // Limpia la venta_actual de una terminal (si
                    // quedó colgada) y libera los asientos reales
                    // que tenía seleccionados. Idempotente.
                    // @since 1.5piloto.79h
                    $nombre_terminal_rsc = $post['nombre_terminal'] ?? '';
                    if (empty($nombre_terminal_rsc)) {
                        responder_json(['exito' => false, 'error' => 'Terminal no especificada']);
                    }
                    $resultado_rsc = reiniciar_seleccion_completa_terminal($nombre_terminal_rsc);
                    responder_json($resultado_rsc);
                    break;

                case 'reservar_asiento':
                    $nombre_viaje = $post['nombre_viaje'] ?? '';
                    $nombre_micro = $post['nombre_micro'] ?? '';
                    $fila = $post['fila'] ?? '';
                    $columna = $post['columna'] ?? '';
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_viaje) || empty($nombre_micro) || empty($fila) || empty($columna) || empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Parámetros incompletos']);
                    }
                    // Datos del pasajero opcionales: si vienen, se asigna en el mismo paso.
                    $datos_pasajero = [];
                    if (isset($post['datos_pasajero']) && $post['datos_pasajero'] !== '') {
                        $decodificado = json_decode($post['datos_pasajero'], true);
                        if (is_array($decodificado)) {
                            $datos_pasajero = $decodificado;
                        }
                    }
                    // Fase B2.3.5b.2: contexto del solicitante.
                    $nodo_contexto = _contexto_solicitante($nombre_solicitante);
                    $piso = $post['piso'] ?? null;
                    $resultado = reservar_asiento_micro($nombre_viaje, $nombre_micro, $fila, $columna, $nombre_dueno, $datos_pasajero, $nodo_contexto, $piso);
                    responder_json($resultado);
                    break;
                    
                case 'asignar_pasajero_reserva':
                    $nombre_viaje = $post['nombre_viaje'] ?? '';
                    $nombre_micro = $post['nombre_micro'] ?? '';
                    $fila = $post['fila'] ?? '';
                    $columna = $post['columna'] ?? '';
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    $datos_pasajero_json = $post['datos_pasajero'] ?? '';
                    if (empty($nombre_viaje) || empty($nombre_micro) || empty($fila) || empty($columna) || empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Parámetros incompletos']);
                    }
                    $datos_pasajero = json_decode($datos_pasajero_json, true);
                    if (!is_array($datos_pasajero)) {
                        responder_json(['exito' => false, 'error' => 'Datos del pasajero inválidos']);
                    }
                    // Fase B2.3.5b.2: contexto del solicitante.
                    $nodo_contexto = _contexto_solicitante($nombre_solicitante);
                    $piso = $post['piso'] ?? null;
                    $resultado = asignar_pasajero_a_reserva($nombre_viaje, $nombre_micro, $fila, $columna, $nombre_dueno, $datos_pasajero, $nodo_contexto, $piso);
                    responder_json($resultado);
                    break;

                case 'liberar_reserva_asiento':
                    $nombre_viaje = $post['nombre_viaje'] ?? '';
                    $nombre_micro = $post['nombre_micro'] ?? '';
                    $fila = $post['fila'] ?? '';
                    $columna = $post['columna'] ?? '';
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_viaje) || empty($nombre_micro) || empty($fila) || empty($columna) || empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Parámetros incompletos']);
                    }
                    // Fase B2.3.5b.2: contexto del solicitante.
                    $nodo_contexto = _contexto_solicitante($nombre_solicitante);
                    $piso = $post['piso'] ?? null;
                    $resultado = liberar_reserva_asiento_micro($nombre_viaje, $nombre_micro, $fila, $columna, $nombre_dueno, $nodo_contexto, $piso);
                    responder_json($resultado);
                    break;

                case 'cambiar_asiento':
                    $nombre_viaje = $post['nombre_viaje'] ?? '';
                    $nombre_micro = $post['nombre_micro'] ?? '';
                    $fila_vieja = $post['fila_vieja'] ?? '';
                    $columna_vieja = $post['columna_vieja'] ?? '';
                    $fila_nueva = $post['fila_nueva'] ?? '';
                    $columna_nueva = $post['columna_nueva'] ?? '';
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    $nombre_solicitante = $post['nombre_solicitante'] ?? '';
                    $dejar_reservado_viejo = (($post['dejar_reservado_viejo'] ?? '0') === '1');
                    if (empty($nombre_viaje) || empty($nombre_micro) || $fila_vieja === '' || $columna_vieja === '' || $fila_nueva === '' || $columna_nueva === '' || empty($nombre_dueno) || empty($nombre_solicitante)) {
                        responder_json(['exito' => false, 'error' => 'Parámetros incompletos']);
                    }
                    // Fase B2.3.5b.2: contexto del solicitante.
                    $nodo_contexto = _contexto_solicitante($nombre_solicitante);
                    $piso_vieja = $post['piso_vieja'] ?? null;
                    $piso_nueva = $post['piso_nueva'] ?? null;
                    $resultado = cambiar_asiento_pasaje(
                        $nombre_viaje, $nombre_micro,
                        $fila_vieja, $columna_vieja,
                        $fila_nueva, $columna_nueva,
                        $nombre_dueno, $nombre_solicitante,
                        $dejar_reservado_viejo,
                        $nodo_contexto,
                        $piso_vieja,
                        $piso_nueva
                    );
                    responder_json($resultado);
                    break;

                case 'obtener_opciones_avanzadas':
                    $nombre_viaje = $post['nombre_viaje'] ?? '';
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_viaje) || empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Parámetros incompletos']);
                    }
                    // Fase 1c.2: contexto del solicitante.
                    $nodo_contexto = _contexto_solicitante($nombre_solicitante);
                    $opciones = obtener_opciones_avanzadas_viaje($nombre_dueno, $nombre_viaje, $nodo_contexto);
                    responder_json(['exito' => true, 'opciones' => $opciones]);
                    break;

                case 'guardar_opciones_avanzadas':
                    $nombre_viaje = $post['nombre_viaje'] ?? '';
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    $opciones = [
                        'restriccion_edad' => $post['restriccion_edad'] ?? '0',
                        'edad_minima' => $post['edad_minima'] ?? '18',
                        'edad_maxima' => $post['edad_maxima'] ?? '80',
                        'mostrar_dj_en_terminales' => $post['mostrar_dj_en_terminales'] ?? '0',
                    ];
                    if (empty($nombre_viaje) || empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Parámetros incompletos']);
                    }
                    // Fase 1c.2: contexto del solicitante.
                    $nodo_contexto = _contexto_solicitante($nombre_solicitante);
                    $resultado = guardar_opciones_avanzadas_viaje($nombre_dueno, $nombre_viaje, $opciones, false, $nodo_contexto);
                    responder_json($resultado);
                    break;
                case 'obtener_opciones_terminal':
                    $nombre_viaje = $post['nombre_viaje'] ?? '';
                    $nombre_terminal = $post['nombre_terminal'] ?? '';
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_viaje) || empty($nombre_terminal) || empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Parámetros incompletos']);
                    }
                    // Fase 1c.2: contexto del solicitante.
                    $nodo_contexto = _contexto_solicitante($nombre_solicitante);
                    $opciones = obtener_opciones_terminal_viaje($nombre_dueno, $nombre_viaje, $nombre_terminal, $nodo_contexto);
                    responder_json(['exito' => true, 'opciones' => $opciones]);
                    break;

                case 'guardar_opciones_terminal':
                    $nombre_viaje = $post['nombre_viaje'] ?? '';
                    $nombre_terminal = $post['nombre_terminal'] ?? '';
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_viaje) || empty($nombre_terminal) || empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Parámetros incompletos']);
                    }
                    $opciones = [
                        'cambiar_punto_predeterminado' => $post['cambiar_punto_predeterminado'] ?? '0',
                        'punto_subida_bajada' => $post['punto_subida_bajada'] ?? '',
                        'permite_efectivo' => $post['permite_efectivo'] ?? '',
                        'cuotas_efectivo_max' => $post['cuotas_efectivo_max'] ?? '',
                        'permite_transferencia' => $post['permite_transferencia'] ?? '',
                        'cuotas_transferencia_max' => $post['cuotas_transferencia_max'] ?? '',
                    ];
                    $aplicar_retroactivo = (($post['aplicar_retroactivo'] ?? '') === '1');
                    $resultado = guardar_opciones_terminal_viaje($nombre_dueno, $nombre_viaje, $nombre_terminal, $opciones, $aplicar_retroactivo);
                    responder_json($resultado);
                    break;

                default:
                    responder_json(['exito' => false, 'error' => 'Subacción de viajes no válida']);
            }
            break;
        case 'ventas':
            switch ($subaccion) {
                case 'confirmar':
                    $nombre_terminal = $post['nombre_terminal'] ?? '';
                    $metodo_pago = $post['metodo_pago'] ?? 'efectivo';
                    $cuotas = (int)($post['cuotas'] ?? 1);
                    $monto_pagado = (float)($post['monto_pagado'] ?? 0);
                    $comprador_dni = $post['comprador_dni'] ?? '';
                    $comprador_apellido = $post['comprador_apellido'] ?? '';
                    $comprador_nombres = $post['comprador_nombres'] ?? '';
                    $comprador_email = $post['comprador_email'] ?? '';
                    $comprador_celular = $post['comprador_celular'] ?? '';
                    $pasajeros_json = $post['pasajeros'] ?? '[]';
                    $pasajeros_por_asiento = json_decode($pasajeros_json, true);
                    if (!is_array($pasajeros_por_asiento)) $pasajeros_por_asiento = [];

                    // Leer fechas enviadas desde frontend
                    $fecha_hora = $post['fecha_hora'] ?? '';
                    $fecha_pago = $post['fecha_pago'] ?? '';

                    if (empty($nombre_terminal)) {
                        responder_json(['exito' => false, 'error' => 'Terminal no especificada']);
                    }

                    $resultado = confirmar_venta_actual(
                        $nombre_terminal,
                        $metodo_pago,
                        $cuotas,
                        $monto_pagado,
                        $comprador_dni,
                        $comprador_apellido,
                        $comprador_nombres,
                        $comprador_email,
                        $comprador_celular,
                        $pasajeros_por_asiento,
                        $fecha_hora,   // string
                        $fecha_pago    // string
                    );
                    responder_json($resultado);
                    break;
                case 'obtener':
                    $id_venta = $post['id_venta'] ?? '';
                    if (empty($id_venta)) {
                        responder_json(['exito' => false, 'error' => 'ID de venta no especificado']);
                    }
                    // Fase B2.3.5b.1: si el solicitante es terminal,
                    // restringir la búsqueda a su contexto.
                    // Fase 1c.2/v78x: si es dueño/admin/soporte,
                    // restringir al dueño para no depender de la
                    // raíz `usuarios`.
                    // v79i: si es admin/soporte, respetar el
                    // nombre_terminal del POST (mismo criterio
                    // que confirmar_venta_actual).
                    $nombre_terminal_sol = _nombre_terminal_para_busqueda($nombre_solicitante, $post);
                    $nombre_dueno_sol = _nombre_dueno_solicitante($nombre_solicitante, $post);
                    $venta = obtener_venta_por_id($id_venta, $nombre_terminal_sol, $nombre_dueno_sol);
                    if ($venta) {
                        responder_json(['exito' => true, 'venta' => $venta]);
                    } else {
                        responder_json(['exito' => false, 'error' => 'Venta no encontrada']);
                    }
                    break;

                case 'cancelar':
                    $id_venta = $post['id_venta'] ?? '';
                    $motivo = $post['motivo'] ?? '';
                    if (empty($id_venta)) {
                        responder_json(['exito' => false, 'error' => 'ID de venta no especificado']);
                    }
                    // Fase B2.3.5b.1: filtro opcional por terminal.
                    // Fase 1c.2/v78x: filtro por dueño para
                    // dueño/admin/soporte.
                    // v79i: si es admin/soporte, respetar el
                    // nombre_terminal del POST.
                    $nombre_terminal_sol = _nombre_terminal_para_busqueda($nombre_solicitante, $post);
                    $nombre_dueno_sol = _nombre_dueno_solicitante($nombre_solicitante, $post);
                    $resultado = cancelar_venta($id_venta, $motivo, $nombre_terminal_sol, $nombre_dueno_sol);
                    responder_json($resultado);
                    break;
                case 'pagar_cupon':
                    $id_venta = $post['id_venta'] ?? '';
                    $numero_cupon = $post['numero_cupon'] ?? '';
                    $monto = $post['monto'] ?? '';
                    $metodo_pago = $post['metodo_pago'] ?? '';
                    if (empty($id_venta) || empty($numero_cupon) || empty($monto) || empty($metodo_pago)) {
                        responder_json(['exito' => false, 'error' => 'Parámetros incompletos']);
                    }
                    // Fase B2.3.5b.1: filtro opcional por terminal.
                    // Fase 1c.2/v78x: filtro por dueño.
                    // v79i: si es admin/soporte, respetar el
                    // nombre_terminal del POST.
                    $nombre_terminal_sol = _nombre_terminal_para_busqueda($nombre_solicitante, $post);
                    $nombre_dueno_sol = _nombre_dueno_solicitante($nombre_solicitante, $post);
                    $resultado = pagar_cupon_venta($id_venta, $numero_cupon, $monto, $metodo_pago, $nombre_terminal_sol, $nombre_dueno_sol);
                    responder_json($resultado);
                    break;
                case 'info_cancelacion':
                    $id_venta = $post['id_venta'] ?? '';
                    if (empty($id_venta)) {
                        responder_json(['exito' => false, 'error' => 'ID de venta no especificado']);
                    }
                    // Fase B2.3.5b.1: filtro opcional por terminal.
                    // Fase 1c.2/v78x: filtro por dueño.
                    // v79i: si es admin/soporte, respetar el
                    // nombre_terminal del POST.
                    $nombre_terminal_sol = _nombre_terminal_para_busqueda($nombre_solicitante, $post);
                    $nombre_dueno_sol = _nombre_dueno_solicitante($nombre_solicitante, $post);
                    $resultado = obtener_info_cancelacion($id_venta, $nombre_terminal_sol, $nombre_dueno_sol);
                    responder_json($resultado);
                    break;
                case 'listar':
                    $tipo = $post['tipo'] ?? 'dueno';
                    $nombre = $post['nombre'] ?? '';
                    if (empty($nombre)) {
                        responder_json(['exito' => false, 'error' => 'Nombre no especificado']);
                    }
                    if ($tipo === 'dueno') {
                        $ventas = listar_ventas_por_dueno($nombre);
                    } else {
                        $ventas = listar_ventas_por_terminal($nombre);
                    }
                    responder_json(['exito' => true, 'ventas' => $ventas]);
                    break;
                case 'guardar':
                    $resultado = guardar_viaje_completo($post);
                    responder_json($resultado);
                    break;

                case 'limpiar_prueba':
                    // Solo admin + modo pruebas (chequeo
                    // interno de es_pruebas en la función).
                    $nombre_sol_lvp = $post['nombre_solicitante'] ?? '';
                    $nodo_sol_lvp = ($nombre_sol_lvp !== '') ? Nodo::nodo_por_id('us_' . $nombre_sol_lvp) : null;
                    $nodo_nivel_lvp = $nodo_sol_lvp ? $nodo_sol_lvp->adyacente('nivel') : null;
                    $nivel_sol_lvp = $nodo_nivel_lvp ? $nodo_nivel_lvp->dato() : '';
                    if ($nivel_sol_lvp !== 'admin') {
                        responder_json(['exito' => false, 'error' => 'Solo el administrador puede ejecutar esta acción']);
                    }
                    $nombre_dueno_lvp = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_dueno_lvp)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }
                    $resultado_lvp = limpiar_ventas_de_prueba($nombre_dueno_lvp);
                    responder_json($resultado_lvp);
                    break;

                default:
                    responder_json(['exito' => false, 'error' => 'Subacción de ventas no válida']);
            }
            break;

        case 'pasajeros':
            switch ($subaccion) {
                case 'crear':
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Dueno no especificado']);
                    }
                    $datos = [
                        'dni' => $post['dni'] ?? '',
                        'nombres' => $post['nombres'] ?? '',
                        'apellido' => $post['apellido'] ?? '',
                        'email' => $post['email'] ?? '',
                        'celular' => $post['celular'] ?? '',
                        'celular_emergencia' => $post['celular_emergencia'] ?? '',
                        'fecha_nacimiento' => $post['fecha_nacimiento'] ?? '',
                        'direccion' => $post['direccion'] ?? '',
                        'localidad' => $post['localidad'] ?? '',
                    ];
                    // Fase B2.3.5b.3: contexto del solicitante.
                    $nodo_contexto = _contexto_solicitante($nombre_solicitante);
                    $resultado = crear_pasajero($nombre_dueno, $datos, $nodo_contexto);
                    responder_json($resultado);
                    break;

                case 'subir_declaracion':
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    $dni = $post['dni'] ?? '';
                    if (empty($nombre_dueno) || empty($dni)) {
                        responder_json(['exito' => false, 'error' => 'Dueño y DNI son obligatorios']);
                    }
                    if (!isset($_FILES['archivo'])) {
                        responder_json(['exito' => false, 'error' => 'Archivo no enviado']);
                    }
                    // Fase 1c.2: contexto del solicitante.
                    $nodo_contexto = _contexto_solicitante($nombre_solicitante);
                    $resultado = subir_declaracion_jurada_pasajero($nombre_dueno, $dni, $_FILES['archivo'], $nodo_contexto);
                    responder_json($resultado);
                    break;

                case 'eliminar_declaracion':
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    $dni = $post['dni'] ?? '';
                    if (empty($nombre_dueno) || empty($dni)) {
                        responder_json(['exito' => false, 'error' => 'Dueño y DNI son obligatorios']);
                    }
                    // Fase 1c.2: contexto del solicitante.
                    $nodo_contexto = _contexto_solicitante($nombre_solicitante);
                    $resultado = eliminar_declaracion_jurada_pasajero($nombre_dueno, $dni, $nodo_contexto);
                    responder_json($resultado);
                    break;

                case 'listar':
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }
                    // Fase B2.3.5b.3: contexto del solicitante.
                    $nodo_contexto = _contexto_solicitante($nombre_solicitante);
                    responder_json(['exito' => true, 'pasajeros' => listar_pasajeros($nombre_dueno, $nodo_contexto)]);
                    break;

                case 'buscar':
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    $termino = $post['termino'] ?? '';
                    if (empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }
                    // Fase B2.3.5b.3: contexto del solicitante.
                    $nodo_contexto = _contexto_solicitante($nombre_solicitante);
                    responder_json(['exito' => true, 'pasajeros' => buscar_pasajeros($nombre_dueno, $termino, $nodo_contexto)]);
                    break;

                case 'obtener':
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    $dni = $post['dni'] ?? '';
                    if (empty($nombre_dueno) || empty($dni)) {
                        responder_json(['exito' => false, 'error' => 'Dueño y DNI son obligatorios']);
                    }
                    // Fase B2.3.5b.3: contexto del solicitante.
                    $nodo_contexto = _contexto_solicitante($nombre_solicitante);
                    $pasajero = obtener_pasajero_por_dni($nombre_dueno, $dni, $nodo_contexto);
                    if ($pasajero) {
                        responder_json(['exito' => true, 'pasajero' => $pasajero]);
                    } else {
                        responder_json(['exito' => false, 'error' => 'Pasajero no encontrado']);
                    }
                    break;

                case 'actualizar':
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    $dni = $post['dni'] ?? '';
                    if (empty($nombre_dueno) || empty($dni)) {
                        responder_json(['exito' => false, 'error' => 'Dueño y DNI son obligatorios']);
                    }
                    $datos = [
                        'nombres' => $post['nombres'] ?? '',
                        'apellido' => $post['apellido'] ?? '',
                        'email' => $post['email'] ?? '',
                        'celular' => $post['celular'] ?? '',
                        'celular_emergencia' => $post['celular_emergencia'] ?? '',
                        'direccion' => $post['direccion'] ?? '',
                        'localidad' => $post['localidad'] ?? '',
                    ];
                    // Fase B2.3.5b.3: contexto del solicitante.
                    $nodo_contexto = _contexto_solicitante($nombre_solicitante);
                    $resultado = actualizar_pasajero($nombre_dueno, $dni, $datos, $nodo_contexto);
                    responder_json($resultado);
                    break;

                case 'eliminar':
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    $dni = $post['dni'] ?? '';
                    if (empty($nombre_dueno) || empty($dni)) {
                        responder_json(['exito' => false, 'error' => 'Dueño y DNI son obligatorios']);
                    }
                    // Fase 1c.2: contexto del solicitante.
                    $nodo_contexto = _contexto_solicitante($nombre_solicitante);
                    $resultado = eliminar_pasajero($nombre_dueno, $dni, $nodo_contexto);
                    responder_json($resultado);
                    break;

                case 'limpiar_prueba':
                    // Solo admin y solo en modo pruebas.
                    if (!\Iteradores\Configuracion\Entorno::es_pruebas()) {
                        responder_json(['exito' => false, 'error' => 'Disponible solo en modo pruebas']);
                    }
                    // Fase B3.1: ID especial directo.
                    $nombre_sol_lpp = $post['nombre_solicitante'] ?? '';
                    $nodo_sol_lpp = ($nombre_sol_lpp !== '') ? Nodo::nodo_por_id('us_' . $nombre_sol_lpp) : null;
                    $nodo_nivel_lpp = $nodo_sol_lpp ? $nodo_sol_lpp->adyacente('nivel') : null;
                    $nivel_sol_lpp = $nodo_nivel_lpp ? $nodo_nivel_lpp->dato() : '';
                    if ($nivel_sol_lpp !== 'admin') {
                        responder_json(['exito' => false, 'error' => 'Solo el administrador puede ejecutar esta acción']);
                    }
                    $nombre_dueno_lpp = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_dueno_lpp)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }
                    $resultado_lpp = limpiar_pasajeros_de_prueba($nombre_dueno_lpp);
                    responder_json($resultado_lpp);
                    break;

                default:
                    responder_json(['exito' => false, 'error' => 'Subacción de pasajeros no válida']);
            }
            break;
        case 'rendiciones':
            switch ($subaccion) {
                case 'previsualizar':
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }
                    $filtros = [
                        'viaje' => $post['viaje'] ?? 'todos',
                        'vendedor' => $post['vendedor'] ?? 'Todos',
                        'estado' => $post['estado'] ?? 'todos',
                        'codigo' => $post['codigo'] ?? '',
                        'comprador' => $post['comprador'] ?? '',
                        'fecha_desde' => $post['fecha_desde'] ?? '',
                        'fecha_hasta' => $post['fecha_hasta'] ?? '',
                    ];
                    $resultado = previsualizar_rendicion($nombre_dueno, $filtros);
                    responder_json($resultado);
                    break;

                case 'confirmar':
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }
                    $ventas_json = $post['ventas_seleccionadas'] ?? '[]';
                    $ventas_sel = json_decode($ventas_json, true);
                    if (!is_array($ventas_sel)) $ventas_sel = [];
                    $filtros = [
                        'viaje' => $post['viaje'] ?? 'todos',
                        'vendedor' => $post['vendedor'] ?? 'Todos',
                        'estado' => $post['estado'] ?? 'todos',
                        'codigo' => $post['codigo'] ?? '',
                        'comprador' => $post['comprador'] ?? '',
                        'fecha_desde' => $post['fecha_desde'] ?? '',
                        'fecha_hasta' => $post['fecha_hasta'] ?? '',
                    ];
                    $resultado = confirmar_rendicion($nombre_dueno, $ventas_sel, $filtros);
                    responder_json($resultado);
                    break;

                case 'listar':
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }
                    $filtros = [
                        'codigo' => $post['codigo'] ?? '',
                        'fecha_desde' => $post['fecha_desde'] ?? '',
                        'fecha_hasta' => $post['fecha_hasta'] ?? '',
                        'terminal' => $post['terminal'] ?? '',
                    ];
                    $rendiciones = listar_rendiciones_de_dueno($nombre_dueno, $filtros);
                    $saldos = obtener_saldos_dueno($nombre_dueno);
                    responder_json(['exito' => true, 'rendiciones' => $rendiciones, 'saldos_dueno' => $saldos]);
                    break;

                case 'obtener':
                    $id_rendicion = $post['id_rendicion'] ?? '';
                    if (empty($id_rendicion)) {
                        responder_json(['exito' => false, 'error' => 'ID de rendición no especificado']);
                    }
                    // Fase B3.3a: pasar $nombre_dueno para navegar directo.
                    $nombre_dueno_sol = _nombre_dueno_solicitante($nombre_solicitante, $post);
                    $rendicion = obtener_rendicion_por_id($id_rendicion, $nombre_dueno_sol);
                    if ($rendicion) {
                        responder_json(['exito' => true, 'rendicion' => $rendicion]);
                    } else {
                        responder_json(['exito' => false, 'error' => 'Rendición no encontrada']);
                    }
                    break;

                case 'aceptar_ajuste':
                    $id_rendicion = $post['id_rendicion'] ?? '';
                    $id_cancelacion = $post['id_cancelacion'] ?? '';
                    $nombre_dueno_sol = _nombre_dueno_solicitante($nombre_solicitante, $post);
                    $resultado = aceptar_ajuste_rendicion($id_rendicion, $id_cancelacion, $nombre_dueno_sol);
                    responder_json($resultado);
                    break;

                default:
                    responder_json(['exito' => false, 'error' => 'Subacción de rendiciones no válida']);
            }
            break;

        case 'liquidaciones':
            switch ($subaccion) {
                case 'previsualizar':
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }
                    $resultado = previsualizar_liquidacion($nombre_dueno);
                    responder_json($resultado);
                    break;

                case 'confirmar':
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }
                    $monto_efectivo = $post['monto_efectivo'] ?? '0';
                    $monto_banco = $post['monto_banco'] ?? '0';
                    $observaciones = $post['observaciones'] ?? '';
                    $resultado = confirmar_liquidacion($nombre_dueno, $monto_efectivo, $monto_banco, $observaciones);
                    responder_json($resultado);
                    break;

                case 'listar':
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }
                    $filtros = [
                        'codigo' => $post['codigo'] ?? '',
                        'fecha_desde' => $post['fecha_desde'] ?? '',
                        'fecha_hasta' => $post['fecha_hasta'] ?? '',
                    ];
                    $liquidaciones = listar_liquidaciones_de_dueno($nombre_dueno, $filtros);
                    $saldos = obtener_saldos_dueno($nombre_dueno);
                    responder_json(['exito' => true, 'liquidaciones' => $liquidaciones, 'saldos_dueno' => $saldos]);
                    break;

                case 'obtener':
                    $id_liquidacion = $post['id_liquidacion'] ?? '';
                    if (empty($id_liquidacion)) {
                        responder_json(['exito' => false, 'error' => 'ID de liquidación no especificado']);
                    }
                    // Fase B3.3a: pasar $nombre_dueno para navegar directo.
                    $nombre_dueno_sol = _nombre_dueno_solicitante($nombre_solicitante, $post);
                    $liq = obtener_liquidacion_por_id($id_liquidacion, $nombre_dueno_sol);
                    if ($liq) {
                        responder_json(['exito' => true, 'liquidacion' => $liq]);
                    } else {
                        responder_json(['exito' => false, 'error' => 'Liquidación no encontrada']);
                    }
                    break;

                default:
                    responder_json(['exito' => false, 'error' => 'Subacción de liquidaciones no válida']);
            }
            break;

        case 'cancelaciones':
            switch ($subaccion) {
                case 'listar':
                    $nombre_dueno = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_dueno)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }
                    $filtros = [
                        'terminal' => $post['terminal'] ?? '',
                    ];
                    // Fase 1c.2: contexto del solicitante.
                    $nodo_contexto = _contexto_solicitante($nombre_solicitante);
                    $cancelaciones = listar_cancelaciones_de_dueno($nombre_dueno, $filtros, $nodo_contexto);
                    responder_json(['exito' => true, 'cancelaciones' => $cancelaciones]);
                    break;

                case 'obtener':
                    $id_cancelacion = $post['id_cancelacion'] ?? '';
                    if (empty($id_cancelacion)) {
                        responder_json(['exito' => false, 'error' => 'ID de cancelación no especificado']);
                    }
                    // Fase B3.3c: navegar por el contexto del solicitante.
                    // Terminal → compartido. Dueño/admin/soporte → us_<dueño>.
                    $nombre_terminal_sol = _nombre_terminal_para_busqueda($nombre_solicitante, $post);
                    $nombre_dueno_sol = _nombre_dueno_solicitante($nombre_solicitante, $post);
                    $canc = obtener_cancelacion_por_id($id_cancelacion, $nombre_dueno_sol, $nombre_terminal_sol);
                    if ($canc) {
                        responder_json(['exito' => true, 'cancelacion' => $canc]);
                    } else {
                        responder_json(['exito' => false, 'error' => 'Cancelación no encontrada']);
                    }
                    break;

                case 'limpiar_prueba':
                    // Solo admin + modo pruebas (chequeo
                    // interno de es_pruebas en la función).
                    $nombre_sol_lcp = $post['nombre_solicitante'] ?? '';
                    $nodo_sol_lcp = ($nombre_sol_lcp !== '') ? Nodo::nodo_por_id('us_' . $nombre_sol_lcp) : null;
                    $nodo_nivel_lcp = $nodo_sol_lcp ? $nodo_sol_lcp->adyacente('nivel') : null;
                    $nivel_sol_lcp = $nodo_nivel_lcp ? $nodo_nivel_lcp->dato() : '';
                    if ($nivel_sol_lcp !== 'admin') {
                        responder_json(['exito' => false, 'error' => 'Solo el administrador puede ejecutar esta acción']);
                    }
                    $nombre_dueno_lcp = $post['nombre_dueno'] ?? '';
                    if (empty($nombre_dueno_lcp)) {
                        responder_json(['exito' => false, 'error' => 'Dueño no especificado']);
                    }
                    $resultado_lcp = limpiar_cancelaciones_de_prueba($nombre_dueno_lcp);
                    responder_json($resultado_lcp);
                    break;

                default:
                    responder_json(['exito' => false, 'error' => 'Subacción de cancelaciones no válida']);
            }
            break;

        case 'usuarios':
            switch ($subaccion) {
                case 'mi_perfil':
                    if ($nombre_solicitante === '') {
                        responder_json(['exito' => false, 'error' => 'Sin sesión activa']);
                    }
                    $perfil = obtener_perfil_usuario($nombre_solicitante);
                    if ($perfil) {
                        responder_json(['exito' => true, 'perfil' => $perfil]);
                    } else {
                        responder_json(['exito' => false, 'error' => 'Usuario no encontrado']);
                    }
                    break;

                default:
                    responder_json(['exito' => false, 'error' => 'Subacción de usuarios no válida']);
            }
            break;

        case 'grafo':
            // Solo admin y soporte.
            // Fase B3.1: ID especial directo.
            $nombre_sol_gr = $post['nombre_solicitante'] ?? '';
            $nodo_sol_gr = ($nombre_sol_gr !== '') ? Nodo::nodo_por_id('us_' . $nombre_sol_gr) : null;
            $nodo_nivel_gr = $nodo_sol_gr ? $nodo_sol_gr->adyacente('nivel') : null;
            $nivel_sol_gr = $nodo_nivel_gr ? $nodo_nivel_gr->dato() : '';
            if (!in_array($nivel_sol_gr, ['admin', 'soporte'], true)) {
                responder_json(['exito' => false, 'error' => 'Permiso denegado']);
            }

            switch ($subaccion) {
                case 'resumen':
                    $resumen_gr = Controlador::ejecutar_comando('grafo:resumen');
                    responder_json(['exito' => true, 'resumen' => $resumen_gr]);
                    break;

                case 'resumen_credenciales':
                    // Solo en modo pruebas. El chequeo es del lado
                    // del servidor: en producción el endpoint no
                    // ejecuta nada, sin importar quién lo llame.
                    // Además hereda el chequeo de nivel del módulo
                    // `grafo` (admin o soporte).
                    if (!\Iteradores\Configuracion\Entorno::es_pruebas()) {
                        responder_json(['exito' => false, 'error' => 'Disponible solo en modo pruebas']);
                    }
                    $resumen_cred = en_grafo_credenciales_solo_lectura(function() {
                        return Controlador::ejecutar_comando('grafo:resumen');
                    });
                    if ($resumen_cred === null) {
                        responder_json(['exito' => false, 'error' => 'No se pudo cargar el grafo de credenciales']);
                    }
                    responder_json(['exito' => true, 'resumen' => $resumen_cred]);
                    break;

                case 'eliminar_huerfanos':
                    // Solo admin/soporte (chequeo heredado del módulo).
                    // Sin chequeo de es_pruebas: se usa en producción
                    // para limpiar la acumulación de nodos basura.
                    $resultado_huerfanos = Controlador::ejecutar_comando('grafo:eliminar_huerfanos');
                    if ($resultado_huerfanos === null) {
                        responder_json(['exito' => false, 'error' => 'No se pudo ejecutar la eliminación']);
                    }
                    // Fix 1.5piloto.83n: chequear guardar_ambos.
                    $ok_guardar = guardar_ambos(ConfiguracionApli::NOMBRE_APP);
                    if (!$ok_guardar) {
                        log_persistencia("grafo/eliminar_huerfanos: guardar_ambos falló", 'error');
                        Controlador::_error("grafo/eliminar_huerfanos: guardar_ambos falló");
                        responder_json([
                            'exito' => false,
                            'error' => 'La eliminación se procesó en memoria pero no se pudo guardar en la base de datos.',
                            'eliminados' => $resultado_huerfanos['eliminados'],
                            'total_huerfanos' => $resultado_huerfanos['total_huerfanos'],
                        ]);
                    }
                    responder_json([
                        'exito' => true,
                        'eliminados' => $resultado_huerfanos['eliminados'],
                        'total_huerfanos' => $resultado_huerfanos['total_huerfanos'],
                    ]);
                    break;

                case 'listar':
                    $opciones_gr = [
                        'filtro' => $post['filtro'] ?? 'todos',
                        'enlace' => $post['enlace'] ?? '',
                        'texto' => $post['texto'] ?? '',
                        'offset' => (int)($post['offset'] ?? 0),
                        'limite' => (int)($post['limite'] ?? 50),
                    ];
                    $lista_gr = Controlador::ejecutar_comando('grafo:listar', $opciones_gr);
                    responder_json(['exito' => true, 'lista' => $lista_gr]);
                    break;

                case 'nodo':
                    $id_gr = $post['id'] ?? '';
                    if ($id_gr === '') {
                        responder_json(['exito' => false, 'error' => 'ID no especificado']);
                    }
                    $nodo_gr = Controlador::ejecutar_comando('grafo:nodo', $id_gr);
                    if (!$nodo_gr) {
                        responder_json(['exito' => false, 'error' => 'Nodo no encontrado']);
                    }
                    responder_json(['exito' => true, 'nodo' => $nodo_gr]);
                    break;

                case 'vecindario':
                    // Carga inicial del visualizador gráfico:
                    // nodos alcanzables desde las raíces hasta N
                    // niveles, más los enlaces entre ellos.
                    $contextos_raw = $post['contextos'] ?? '';
                    $contextos_vc = [];
                    if ($contextos_raw !== '') {
                        $dec_vc = json_decode($contextos_raw, true);
                        if (is_array($dec_vc)) $contextos_vc = $dec_vc;
                    }
                    $opciones_vc = [
                        'contextos' => $contextos_vc,
                        'niveles' => (int)($post['niveles'] ?? 1),
                        'max_nodos' => (int)($post['max_nodos'] ?? 500),
                    ];
                    $res_vc = Controlador::ejecutar_comando('grafo:vecindario', $opciones_vc);
                    if (!$res_vc) {
                        responder_json(['exito' => false, 'error' => 'No se pudo cargar el vecindario']);
                    }
                    responder_json(['exito' => true, 'vecindario' => $res_vc]);
                    break;

                case 'raices':
                    // Lista los nodos raíz (IDs especiales) con sus
                    // adyacentes directos.
                    $raices = Controlador::ejecutar_comando('grafo:raices');
                    responder_json(['exito' => true, 'raices' => $raices ?: []]);
                    break;

                case 'migraciones_listar':
                    // Lista el registro de migraciones con su estado.
                    if (!function_exists('registrar_comandos_migraciones')) {
                        responder_json(['exito' => false, 'error' => 'Módulo de migraciones no cargado.']);
                    }
                    $lista = Controlador::ejecutar_comando('app:migracion_listar');
                    if (!is_array($lista) || empty($lista['exito'])) {
                        $err = is_array($lista) && isset($lista['error']) ? $lista['error'] : 'Error al listar migraciones.';
                        responder_json(['exito' => false, 'error' => $err]);
                    }
                    // Si hubo auto-marcado, guardar.
                    if (!empty($lista['auto_marcadas'])) {
                        // Fix 1.5piloto.83n: chequear guardar_ambos.
                        $ok_guardar = guardar_ambos(ConfiguracionApli::NOMBRE_APP);
                        if (!$ok_guardar) {
                            log_persistencia("grafo/migraciones_listar: guardar_ambos falló", 'error');
                            Controlador::_error("grafo/migraciones_listar: guardar_ambos falló");
                            responder_json([
                                'exito' => false,
                                'error' => 'Las migraciones se auto-marcaron en memoria pero no se pudo guardar en la base de datos.',
                                'migraciones' => $lista['migraciones'],
                            ]);
                        }
                    }
                    responder_json(['exito' => true, 'migraciones' => $lista['migraciones']]);
                    break;

                case 'migracion_limpiar':
                    // Limpia el testigo persistente de una migración
                    // (o de todas) para que la auto-detección vuelva
                    // a correr. Fix v76y.
                    if (!function_exists('registrar_comandos_migraciones')) {
                        responder_json(['exito' => false, 'error' => 'Módulo de migraciones no cargado.']);
                    }
                    $id_lim = $post['id'] ?? '';
                    $res_lim = Controlador::ejecutar_comando('app:migracion_limpiar_marcadores', ['id' => $id_lim]);
                    if (!is_array($res_lim) || empty($res_lim['exito'])) {
                        $err = is_array($res_lim) && isset($res_lim['error']) ? $res_lim['error'] : 'Error al limpiar.';
                        responder_json(['exito' => false, 'error' => $err]);
                    }
                    // Fix 1.5piloto.83n: chequear guardar_ambos.
                    $ok_guardar = guardar_ambos(ConfiguracionApli::NOMBRE_APP);
                    if (!$ok_guardar) {
                        log_persistencia("grafo/migracion_limpiar: guardar_ambos falló", 'error');
                        Controlador::_error("grafo/migracion_limpiar: guardar_ambos falló");
                        responder_json([
                            'exito' => false,
                            'error' => 'La limpieza se procesó en memoria pero no se pudo guardar en la base de datos.',
                            'limpiados' => $res_lim['limpiados'] ?? 0,
                        ]);
                    }
                    responder_json(['exito' => true, 'limpiados' => $res_lim['limpiados'] ?? 0]);
                    break;

                case 'migraciones_aplicar':
                    // Aplica una migración y guarda.
                    if (!function_exists('registrar_comandos_migraciones')) {
                        responder_json(['exito' => false, 'error' => 'Módulo de migraciones no cargado.']);
                    }
                    $id_mig = $post['id'] ?? '';
                    if ($id_mig === '') {
                        responder_json(['exito' => false, 'error' => 'Falta el id de la migración.']);
                    }
                    $res_mig = Controlador::ejecutar_comando('app:migracion_aplicar', ['id' => $id_mig]);
                    if (!is_array($res_mig) || empty($res_mig['exito'])) {
                        $err = is_array($res_mig) && isset($res_mig['error']) ? $res_mig['error'] : 'Error al aplicar.';
                        responder_json(['exito' => false, 'error' => $err]);
                    }
                    // Fix 1.5piloto.83n: chequear guardar_ambos.
                    $ok_guardar = guardar_ambos(ConfiguracionApli::NOMBRE_APP);
                    if (!$ok_guardar) {
                        log_persistencia("grafo/migraciones_aplicar: guardar_ambos falló", 'error');
                        Controlador::_error("grafo/migraciones_aplicar: guardar_ambos falló");
                        responder_json([
                            'exito' => false,
                            'error' => 'La migración se aplicó en memoria pero no se pudo guardar en la base de datos.',
                            'detalles' => $res_mig['detalles'] ?? [],
                        ]);
                    }
                    responder_json(['exito' => true, 'detalles' => $res_mig['detalles'] ?? []]);
                    break;

                default:
                    responder_json(['exito' => false, 'error' => 'Subacción de grafo no válida']);
            }
            break;

        case 'entorno':
            switch ($subaccion) {
                case 'info':
                    responder_json([
                        'exito' => true,
                        'modo' => \Iteradores\Configuracion\Entorno::modo(),
                        'es_pruebas' => \Iteradores\Configuracion\Entorno::es_pruebas(),
                    ]);
                    break;
                default:
                    responder_json(['exito' => false, 'error' => 'Subacción de entorno no válida']);
            }
            break;

        default:
            responder_json(['exito' => false, 'error' => 'Módulo no reconocido']);
    }
}