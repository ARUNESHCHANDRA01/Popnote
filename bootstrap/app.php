<?php

declare(strict_types=1);

use Dotenv\Dotenv;
use PopNote\Core\Database;

$projectRoot = dirname(__DIR__);

require $projectRoot . '/vendor/autoload.php';

$dotenv = Dotenv::createUnsafeImmutable($projectRoot);
$dotenv->safeLoad();

$config = require $projectRoot . '/config/config.php';

date_default_timezone_set($config['app']['timezone']);

$pdo = Database::connect($config['database']);

return [
    'project_root' => $projectRoot,
    'config' => $config,
    'db' => $pdo,
];