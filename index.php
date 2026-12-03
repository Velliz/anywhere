<?php

use Dotenv\Dotenv;
use pukoframework\Framework;
use pukoframework\config\Factory;

require 'vendor/autoload.php';

//PhpSpreadsheet 1.x raises an E_USER_DEPRECATED notice on every new Spreadsheet,
//which Puko's error handler turns into a 500. Release 5 needs PHP 8.1+, so opt out.
if (!defined('PHPSPREADSHEET_SILENCE_DEPRECATION')) {
    define('PHPSPREADSHEET_SILENCE_DEPRECATION', true);
}

//spin up environment variables
$dotenv = Dotenv::createImmutable(__DIR__);
$dotenv->safeLoad();

//pukoframework Paginations/DataTables concatenate these request values into SQL
//(LIMIT, ORDER BY, LIKE); normalize them before the framework reads them.
//Remove once fixed upstream in puko/framework.
foreach (['page', 'length'] as $key) {
    if (isset($_GET[$key])) {
        $_GET[$key] = max(1, min(1000, (int)$_GET[$key]));
    }
}
if (isset($_POST['start'])) {
    $_POST['start'] = max(0, (int)$_POST['start']);
}
if (isset($_POST['length'])) {
    $_POST['length'] = max(1, min(1000, (int)$_POST['length']));
}
if (isset($_POST['order'])) {
    $order = is_array($_POST['order']) && isset($_POST['order'][0]) && is_array($_POST['order'][0]) ? $_POST['order'][0] : [];
    $_POST['order'] = isset($order['column'], $order['dir'])
        ? [['column' => (int)$order['column'], 'dir' => strtolower($order['dir']) === 'desc' ? 'desc' : 'asc']]
        : [];
}
if (isset($_POST['search'])) {
    $value = is_array($_POST['search']) && isset($_POST['search']['value']) && is_string($_POST['search']['value'])
        ? $_POST['search']['value'] : '';
    //the framework only escapes ' as \' which a backslash defeats: drop both
    $_POST['search'] = ['value' => str_replace(["\\", "'", "\0"], '', $value)];
}

$protocol = 'http';
if (isset($_SERVER['HTTPS'])) {
    $protocol = 'https';
} else if (isset($_SERVER['HTTP_X_SCHEME'])) {
    $protocol = strtolower($_SERVER['HTTP_X_SCHEME']);
} else if (isset($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
    $protocol = strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']);
} else if (isset($_SERVER['SERVER_PORT'])) {
    $serverPort = (int)$_SERVER['SERVER_PORT'];
    if ($serverPort == 80) {
        $protocol = 'http';
    } else if ($serverPort == 443) {
        $protocol = 'https';
    }
}

//auth uses the Authorization header (not cookies), so credentials are never needed cross-origin
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: OPTIONS, GET, POST");
header("Access-Control-Allow-Headers: Content-Type, Depth, User-Agent, Cache-Control, Authorization, If-Modified-Since, X-File-Size, X-Requested-With, X-File-Name, X-Permissions, X-Agen");

$factory = array(
    'cli_param' => null,
    'environment' => $_SERVER['ENVIRONMENT'],
    'base' => ($protocol . "://" . $_SERVER['HTTP_HOST'] . "/"),
    'root' => __DIR__,
    'start' => microtime(true)
);
$fo = new Factory($factory);

$framework = new Framework($fo);
$framework->Start();
