<?php
/**
 * Plantilla. Copiar a api/config_private.php (gitignoreado) y completar en el servidor:
 *   /opt/STAT - ADM MT/api/config_private.php
 * NUNCA commitear config_private.php.
 */

// ── SharePoint / Graph (api/sharepoint_excel.php) ──
define('SP_TENANT_ID',     '');
define('SP_CLIENT_ID',     '');
define('SP_CLIENT_SECRET', '');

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
