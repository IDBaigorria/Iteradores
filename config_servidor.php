<?php
namespace Iteradores\Configuracion;

/**
 * Configuración del servidor y credenciales.
 *
 * Este archivo vive en la raíz del proyecto y NO se toca al desplegar.
 * En el servidor, dejälo con las credenciales reales y subí el resto del
 * código encima sin sobreescribirlo.
 *
 * La clase `Conf` (en Configuracion/Configuracion.php) hereda de
 * `ConfServidor`, así que las constantes de acá se usan con el mismo
 * `Conf::NOMBRE_CONSTANTE` en todo el proyecto.
 *
 * @package   Iteradores
 * @since     1.5piloto.72
 * @version   1.5piloto.84l
 */
class ConfServidor {

    // Sobre si se ejecuta en localhost o en hosting de internet
    public const LOCAL = true;  // Cambiar a false en producción

    // --- Constantes específicas para entorno local ---
    public const HOST_SQL_LOCAL = "localhost";
    public const USUARIO_SQL_LOCAL = "root";
    public const CONTRASENA_SQL_LOCAL = "";
    public const NOMBRE_BD_SQL_LOCAL = "HyS";

    // --- Constantes específicas para entorno remoto ---
    public const HOST_SQL_REMOTO = "";
    public const USUARIO_SQL_REMOTO = "";
    public const CONTRASENA_SQL_REMOTO = "";
    public const NOMBRE_BD_SQL_REMOTO = "";



    // --- Constantes finales (se eligen según LOCAL) ---
    public const HOST_SQL = self::LOCAL ? self::HOST_SQL_LOCAL : self::HOST_SQL_REMOTO;
    public const USUARIO_SQL = self::LOCAL ? self::USUARIO_SQL_LOCAL : self::USUARIO_SQL_REMOTO;
    public const CONTRASENA_SQL = self::LOCAL ? self::CONTRASENA_SQL_LOCAL : self::CONTRASENA_SQL_REMOTO;
    public const NOMBRE_BD_SQL = self::LOCAL ? self::NOMBRE_BD_SQL_LOCAL : self::NOMBRE_BD_SQL_REMOTO;

    // --- Constantes para la persistencia de la superestructura ---
    // Se heredan de las constantes principales (ya elegidas según LOCAL)
    public const SUPERESTRUCTURA_HOST_SQL = self::HOST_SQL;
    public const SUPERESTRUCTURA_USUARIO_SQL = self::USUARIO_SQL;
    public const SUPERESTRUCTURA_CONTRASENA_SQL = self::CONTRASENA_SQL;
    public const SUPERESTRUCTURA_NOMBRE_BD_SQL = self::NOMBRE_BD_SQL;

    // --- Credenciales del admin principal ---
    public const CODIGO_ADMIN = 'IDB';

    // --- Secret HMAC para el índice O(1) del login por código ---
    //
    // Fase A.2 (v1.5piloto.84l). Usado para indexar
    // `HMAC(SECRET, codigo) → usuario` en el grafo identidad
    // y resolver el login por código en O(1).
    //
    // **IMPORTANTE:** cambiar este valor en producción.
    // Si se cambia, los índices existentes quedan stale y se
    // reconstruyen al próximo login de cada usuario (auto-
    // poblado). No hay migración retroactiva porque no se
    // guardan los códigos en texto plano.
    //
    // Mínimo 32 bytes de entropía (64 hex chars).
    public const SECRET_HMAC = 'd7fd6faba250be0a3976671c6aa7690c8670081316256b53f09eeef7aafa8c29';
}