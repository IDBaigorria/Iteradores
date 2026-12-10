<?php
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

// El framework y los módulos de la aplicación ya fueron cargados en index.php.
// Aquí simplemente ejecutamos el enrutador con los datos recibidos.
enrutar_peticion_post($_POST['accion'] ?? '', $_POST);