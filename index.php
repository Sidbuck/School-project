<?php
require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/config/Config.php';
require_once __DIR__ . '/helpers/Auth.php';
require_once __DIR__ . '/helpers/Migrator.php';
require_once __DIR__ . '/controllers/Router.php';

Auth::start();
Migrator::ensure();

$router = new Router();
$router->route();
