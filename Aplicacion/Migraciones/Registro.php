<?php
/**
 * Registro de migraciones de la aplicación.
 *
 * Cada migración tiene:
 *   - id (clave del enlace en aplicacion/migraciones)
 *   - nombre, descripcion (para la UI)
 *   - detectar (callable $token → bool)
 *   - aplicar (callable $token → array{exito, detalles})
 *
 * Las funciones de detección y aplicación están en
 * Funciones.php. Este archivo solo las referencia.
 *
 * @since 1.5piloto.76n
 */

require_once __DIR__ . '/Funciones.php';

/**
 * Devuelve el registro de migraciones.
 *
 * @return array<string, array{nombre:string, descripcion:string, detectar:callable, aplicar:callable}>
 */
function migraciones_registradas(): array {
    return [
        'usuarios_especiales' => [
            'nombre' => 'Usuarios como IDs especiales',
            'descripcion' => 'Convierte cada nodo usuario a ID especial us_<nombre>.',
            'detectar' => 'detectar_usuarios_especiales',
            'aplicar' => 'aplicar_migracion_usuarios_especiales',
        ],
        'niveles_usuario' => [
            'nombre' => 'Contenedores publico/privado',
            'descripcion' => 'Crea los contenedores publico y privado en cada usuario.',
            'detectar' => 'detectar_niveles_usuario',
            'aplicar' => 'aplicar_migracion_niveles_usuario',
        ],
        'compartidos_terminal' => [
            'nombre' => 'Compartidos por terminal',
            'descripcion' => 'Crea el contenedor compartido_con_<terminal> en cada dueño con terminales autorizados.',
            'detectar' => 'detectar_compartidos_terminal',
            'aplicar' => 'aplicar_migracion_compartidos_terminal',
        ],
        'arboles_compartidos' => [
            'nombre' => 'Árboles paralelos en compartidos',
            'descripcion' => 'Marca los compartidos y reconstruye sus árboles con nombres parametrizados (hmi_<term>, hd_<term>, p_<term>).',
            'detectar' => 'detectar_arboles_compartidos',
            'aplicar' => 'aplicar_migracion_arboles_compartidos',
        ],
        'repuntado_compartido' => [
            'nombre' => 'Repuntado de terminales al compartido',
            'descripcion' => 'Cambia el enlace `dueno` de cada terminal para que apunte al contenedor `compartido_con_<terminal>` en vez del nodo del dueño real. Activa el aislamiento por topología.',
            'detectar' => 'detectar_repuntado_compartido',
            'aplicar' => 'aplicar_migracion_repuntado_compartido',
        ],
        'identidad' => [
            'nombre' => 'Grafo identidad',
            'descripcion' => 'Crea el grafo AdministradorDeViajes_identidad con el nodo raíz usuarios, el nodo indices vacío, y un perfil liviano us_<nombre> por usuario (app, nivel, nombre_real, email, dueno, duenos). Idempotente.',
            'detectar' => 'detectar_identidad',
            'aplicar' => 'aplicar_migracion_identidad',
        ],
    ];
}
?>