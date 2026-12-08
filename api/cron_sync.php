<?php
/**
 * Sincronizacion de respaldo (cron cada 15 min).
 *
 * Normalmente cada pedido entra por el webhook de WooCommerce. Si esa entrega
 * falla (corte de Bluehost, desafio anti-bots, timeout) el pedido nunca llega
 * y queda "perdido" hasta que alguien lo nota (paso con la #35219).
 *
 * Este script revisa los pedidos modificados en WooCommerce en las ultimas
 * horas y trae SOLO los que no existen en la BD, con la misma funcion que usa
 * sync_by_id.php. No toca pedidos que ya estan (eso lo sigue haciendo el
 * webhook), solo deja anotado en el log si el estado no coincide.
 *
 * Solo se puede ejecutar por linea de comandos (cron), nunca desde la web.
 *
 *   php cron_sync.php          -> importa los que falten
 *   php cron_sync.php --dry    -> solo muestra que importaria, no escribe nada
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

define('SYNC_BY_ID', true); // sync.php solo expone sus funciones
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/sync.php';

$dryRun = in_array('--dry', $argv, true);
$horas = 48;
// Log fuera del webroot (/home2/usuario/logs), sirva para prod o para beta
$home = preg_replace('#/public_html/.*$#', '', __DIR__);
$logFile = ($home !== __DIR__ ? $home : sys_get_temp_dir()) . '/logs/cron_sync.log';

function logCron($msg)
{
    global $logFile, $dryRun;
    $line = date('Y-m-d H:i:s') . ($dryRun ? ' [DRY]' : '') . " - $msg\n";
    echo $line;
    $dir = dirname($logFile);
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
    @file_put_contents($logFile, $line, FILE_APPEND);
}

// Evitar dos ejecuciones simultaneas si una se demora
$lock = fopen(sys_get_temp_dir() . '/liberia_cron_sync.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    exit;
}

$wooUrl = rtrim(env('WOO_SITE_URL'), '/');
$auth = env('WOO_CONSUMER_KEY') . ':' . env('WOO_CONSUMER_SECRET');

function wooGet($url, $auth)
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
        CURLOPT_USERPWD => $auth,
        CURLOPT_TIMEOUT => 60,
    ]);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, $code === 200 ? json_decode($res, true) : null];
}

// 1. Lista liviana (solo id y estado) de lo modificado en las ultimas horas
$after = gmdate('Y-m-d\TH:i:s', time() - $horas * 3600);
$recientes = [];
for ($page = 1; $page <= 10; $page++) {
    [$code, $lote] = wooGet("$wooUrl/wp-json/wc/v3/orders?per_page=100&page=$page"
        . "&modified_after=$after&dates_are_gmt=true&orderby=modified&order=desc&_fields=id,status", $auth);
    if ($code !== 200 || !is_array($lote)) {
        logCron("ERROR consultando WooCommerce (HTTP $code)");
        exit(1);
    }
    $recientes = array_merge($recientes, $lote);
    if (count($lote) < 100) break;
}

// 2. Comparar contra la BD
$check = $pdo->prepare("SELECT status FROM reservas WHERE id = ?");
$faltan = [];
foreach ($recientes as $o) {
    $check->execute([$o['id']]);
    $enBd = $check->fetchColumn();
    if ($enBd === false) {
        $faltan[] = (int)$o['id'];
    } elseif ($enBd !== $o['status']) {
        logCron("AVISO #{$o['id']}: estado en Woo '{$o['status']}' vs sistema '$enBd' (no se toca)");
    }
}

// 3. Traer los que faltan
foreach ($faltan as $id) {
    if ($dryRun) {
        logCron("Falta #$id (no se importa por --dry)");
        continue;
    }
    [$code, $order] = wooGet("$wooUrl/wp-json/wc/v3/orders/$id", $auth);
    if ($code !== 200 || !isset($order['id'])) {
        logCron("ERROR trayendo #$id (HTTP $code)");
        continue;
    }
    try {
        saveOrderToDB($pdo, $order);
        logCron("Importada #$id (estado {$order['status']}): el webhook no la habia entregado");
    } catch (Exception $e) {
        logCron("ERROR guardando #$id: " . $e->getMessage());
    }
}

if ($dryRun) {
    logCron("Revisados " . count($recientes) . " pedidos, faltan " . count($faltan));
} else {
    // Marca de "ultima vez que corrio bien": la fecha del archivo lo dice
    @file_put_contents(dirname($logFile) . '/cron_sync.last', date('Y-m-d H:i:s') . ' revisados ' . count($recientes) . "\n");
}
