<?php
define('APPLICATION_ENV', 'development');

//php built-in server router: serve static files only from public folders,
//never execute other .php files and never expose storage/config/vendor
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = realpath(__DIR__ . $path);
$isPublic = $file !== false
    && is_file($file)
    && (strpos($file, realpath(__DIR__ . '/assets') . DIRECTORY_SEPARATOR) === 0 || $file === realpath(__DIR__ . '/logo100.png'))
    && !preg_match('/\.(php|phtml|phar)$/i', $file);

if ($isPublic) {
    return false;
} else {
    $_GET['request'] = substr($_SERVER['REQUEST_URI'], 1);
    $_GET['lang'] = 'id';
    include_once 'index.php';
}
