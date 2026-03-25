<?php


declare(strict_types=1);
session_start();


const INCLUDES_DIR = __DIR__ . '/../includes';
const ROUTE_DIR = __DIR__ . '/../routes';
const TEMPLATES_DIR = __DIR__ . '/../templates';
const DATABASES_DIR = __DIR__ . '/../databases';


require_once INCLUDES_DIR . '/router.php';
require_once INCLUDES_DIR . '/view.php';
require_once INCLUDES_DIR . '/database.php';


const PUBLIC_ROUTES = ['/', '/login', '/register'];
define('SESSION_TIMEOUT', 600); // 10 นาที

if (in_array(strtolower($_SERVER['REQUEST_URI']), PUBLIC_ROUTES)) {
    dispatch($_SERVER['REQUEST_URI'], $_SERVER['REQUEST_METHOD']);
    exit;
} elseif (isset($_SESSION['user_id'])) {
    // 10 Sec.
    if (isset($_SESSION['timestamp']) && (time() - $_SESSION['timestamp']) > SESSION_TIMEOUT) {
        
        session_unset();
        session_destroy();
        header('Location: /');
        exit;
    }

   
    $_SESSION['timestamp'] = time();
    dispatch($_SERVER['REQUEST_URI'], $_SERVER['REQUEST_METHOD']);

} else {
    unset($_SESSION['timestamp']);
    header('Location: /');
    exit;
}
exit;