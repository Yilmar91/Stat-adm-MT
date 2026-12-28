<?php
/**
 * Plantilla. Copiar a api/config_hub.php (gitignoreado) y completar en el servidor:
 *   /opt/STAT - ADM MT/api/config_hub.php
 * Va aparte de config_private.php porque el deploy (GitHub Actions) reescribe ese archivo.
 * NUNCA commitear config_hub.php.
 */

// ── Legajo MT (api/dolibarr_mysql.php) ── API de Estadísticas del Hub Terravinci (erp_prod)
// Prueba:     https://sandbox.grupoterravinci.cloud/api/v1
// Producción: https://api-hub.grupoterravinci.cloud/api/v1
define('HUB_API_URL',           'https://api-hub.grupoterravinci.cloud/api/v1');
define('HUB_API_CLIENT_ID',     'estadisticas');
define('HUB_API_CLIENT_SECRET', '');

