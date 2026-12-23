<?php
/**
 * Legajo de Clientes MT — trazabilidad documental.
 *
 * Origen de datos (DATA_SOURCE en config_hub.php):
 *   - 'api'   (default): API de Estadísticas del Hub Terravinci, endpoint trazabilidad-mt.
 *   - 'mysql' (respaldo): MySQL del Dolibarr viejo, misma consulta de siempre.
 *
 * El nombre del archivo y el formato de salida se mantienen para no tocar el frontend.
 * Credenciales: SOLO en api/config_hub.php (gitignoreado), nunca en este archivo.
 *
 * Rutas: ?path=thirdparties  |  ?path=status
 */
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

// config_private.php lo reescribe el deploy (solo SP_*); la conexión al ERP va en config_hub.php.
foreach (['config_private.php', 'config_hub.php'] as $f) {
    if (is_file(__DIR__ . '/' . $f)) { require_once __DIR__ . '/' . $f; }
}

$path   = trim(isset($_GET['path']) ? $_GET['path'] : '', '/');
$origen = defined('DATA_SOURCE') ? DATA_SOURCE : 'api';

const LEGAJO_CACHE_TTL = 1800; // 30 min: la consulta tarda ~10 s y el frontend espera poco

function fail($code, $msg) {
    http_response_code($code);
    echo json_encode(['error' => $msg]);
    exit();
}

function cache_file($name) {
    return sys_get_temp_dir() . '/stat-adm-mt-' . $name . '.json';
}

function cache_read($name, $ttl) {
    $f = cache_file($name);
    if (!is_file($f) || ($ttl !== null && time() - filemtime($f) > $ttl)) return null;
    $d = json_decode(file_get_contents($f), true);
    return is_array($d) ? $d : null;
}

function cache_write($name, $data) {
    $f = cache_file($name);
    file_put_contents($f . '.tmp', json_encode($data), LOCK_EX);
    @chmod($f . '.tmp', 0600);
    rename($f . '.tmp', $f);
}

function http_call($method, $url, $headers, $body = null, $timeout = 600) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT        => $timeout,
    ]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    $resp   = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err    = curl_error($ch);
    curl_close($ch);
    if ($err) throw new Exception('API: ' . $err);
    return [$status, $resp];
}

/** Token client_credentials (dura 24 h): se reutiliza hasta 5 min antes de vencer. */
function hub_token($forzar = false) {
    if (!defined('HUB_API_URL') || !defined('HUB_API_CLIENT_SECRET')) {
        throw new Exception('Falta HUB_API_URL / HUB_API_CLIENT_SECRET en api/config_hub.php');
    }
    if (!$forzar) {
        $t = cache_read('token', null);
        if ($t && isset($t['exp']) && $t['exp'] > time() + 300) return $t['token'];
    }
    [$st, $resp] = http_call('POST', rtrim(HUB_API_URL, '/') . '/auth/token',
        ['Content-Type: application/x-www-form-urlencoded'],
        http_build_query([
            'grant_type'    => 'client_credentials',
            'client_id'     => defined('HUB_API_CLIENT_ID') ? HUB_API_CLIENT_ID : 'estadisticas',
            'client_secret' => HUB_API_CLIENT_SECRET,
        ]), 60);
    $j = json_decode($resp, true);
    if ($st !== 200 || empty($j['access_token'])) throw new Exception("API token: HTTP $st");
    cache_write('token', ['token' => $j['access_token'], 'exp' => time() + (int)($j['expires_in'] ?? 86400)]);
    return $j['access_token'];
}

/** GET /estadisticas/{endpoint}: 503 → reintento a los 30 s; 401 → token nuevo. */
function hub_get($endpoint) {
    $token = hub_token();
    for ($i = 0; $i < 4; $i++) {
        [$st, $resp] = http_call('GET', rtrim(HUB_API_URL, '/') . '/estadisticas/' . $endpoint,
            ['Authorization: Bearer ' . $token, 'Accept: application/json']);
        if ($st === 401 && $i === 0) { $token = hub_token(true); continue; }
        if ($st === 503 && $i < 3) { sleep(30); continue; }
        if ($st !== 200) throw new Exception("API $endpoint: HTTP $st");
        $j = json_decode($resp, true);
        if (!is_array($j) || !isset($j['filas']) || !is_array($j['filas'])) {
            throw new Exception("API $endpoint: respuesta inesperada");
        }
        return $j['filas'];
    }
    throw new Exception("API $endpoint: 503 persistente");
}

/** Filas con las columnas de la consulta original (nom + 5 campos de trazabilidad). */
function filas_api() {
    $fresco = cache_read('legajo', LEGAJO_CACHE_TTL);
    if ($fresco !== null) return $fresco;
    try {
        $filas = hub_get('trazabilidad-mt');
        cache_write('legajo', $filas);
        return $filas;
    } catch (Exception $e) {
        $viejo = cache_read('legajo', null);   // si la API falla, último dato bueno
        if ($viejo !== null) return $viejo;
        throw $e;
    }
}

function filas_mysql($soloContar = false) {
    foreach (['DOLI_DB_HOST', 'DOLI_DB_NAME', 'DOLI_DB_USER', 'DOLI_DB_PASS'] as $c) {
        if (!defined($c)) throw new Exception("Falta $c en api/config_hub.php");
    }
    $pdo = new PDO('mysql:host=' . DOLI_DB_HOST . ';dbname=' . DOLI_DB_NAME . ';charset=utf8mb4',
        DOLI_DB_USER, DOLI_DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT            => 15,
        ]);
    return $pdo->query("
        SELECT DISTINCT
            s.nom,
            se.clasificacion_trazabilidad,
            se.documentacion_complementaria,
            se.pagos_trazabilidad_financiera,
            se.reserva_boleto_fechasclave,
            se.identificacion_contrato
        FROM llx_societe_extrafields AS se
        LEFT JOIN llx_metro_reserva     AS mr ON mr.idcliente1 = se.fk_object
        LEFT JOIN llx_societe           AS s  ON s.rowid = se.fk_object
        LEFT JOIN llx_categorie_societe AS cs ON cs.fk_soc = s.rowid
        LEFT JOIN llx_categorie         AS c  ON c.rowid = cs.fk_categorie
        WHERE c.rowid IN (22, 26)
        ORDER BY s.nom
    ")->fetchAll();
}

try {
    $filas = ($path === 'thirdparties' || $path === 'status')
        ? ($origen === 'mysql' ? filas_mysql() : filas_api())
        : null;
} catch (Exception $e) {
    fail(503, ($origen === 'mysql' ? 'DB: ' : '') . $e->getMessage());
}

if ($path === 'thirdparties') {
    echo json_encode(array_map(function ($r) {
        return [
            'id'   => null,
            'name' => $r['nom'],
            'nom'  => $r['nom'],
            'array_options' => [
                'options_clasificacion_trazabilidad'    => $r['clasificacion_trazabilidad']    ?? 0,
                'options_documentacion_complementaria'  => $r['documentacion_complementaria']  ?? 0,
                'options_pagos_trazabilidad_financiera' => $r['pagos_trazabilidad_financiera'] ?? 0,
                'options_reserva_boleto_fechasclave'    => $r['reserva_boleto_fechasclave']    ?? 0,
                'options_identificacion_contrato'       => $r['identificacion_contrato']       ?? 0,
            ],
        ];
    }, $filas));
    exit();
}

if ($path === 'status') {
    // Antes: COUNT(DISTINCT s.rowid). La API agrupa por nombre: se informa nombres distintos.
    $nombres = array_unique(array_map(function ($r) { return $r['nom']; }, $filas));
    echo json_encode(['ok' => true, 'clientes' => count($nombres), 'origen' => $origen]);
    exit();
}

fail(404, 'Ruta no encontrada: ' . $path);
