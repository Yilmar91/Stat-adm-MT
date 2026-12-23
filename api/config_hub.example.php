<?php
/**
 * Plantilla. Copiar a api/config_hub.php (gitignoreado) y completar en el servidor:
 *   /opt/STAT - ADM MT/api/config_hub.php
 * Va aparte de config_private.php porque el deploy (GitHub Actions) reescribe ese archivo.
 * NUNCA commitear config_hub.php.
 */

// ── Legajo MT (api/dolibarr_mysql.php) ──
// 'api' = API de Estadísticas del Hub Terravinci | 'mysql' = Dolibarr viejo (respaldo)
define('DATA_SOURCE', 'api');
// Prueba:     https://sandbox.grupoterravinci.cloud/api/v1
// Producción: https://api-hub.grupoterravinci.cloud/api/v1
define('HUB_API_URL',           'https://api-hub.grupoterravinci.cloud/api/v1');
define('HUB_API_CLIENT_ID',     'estadisticas');
define('HUB_API_CLIENT_SECRET', '');

// Solo si DATA_SOURCE = 'mysql' (se elimina al terminar la migración)
// define('DOLI_DB_HOST', '');
// define('DOLI_DB_NAME', '');
// define('DOLI_DB_USER', '');
// define('DOLI_DB_PASS', '');
