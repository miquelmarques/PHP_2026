<?php
// Punt d'entrada comú de totes les pàgines: autoload, configuració, sessió i contenidor.
declare(strict_types=1);

use AthNet\Shared\Infrastructure\Container;

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require __DIR__ . '/vendor/autoload.php';
} else {
    // Autoload PSR-4 mínim (AthNet\ => src/) per no dependre de Composer
    spl_autoload_register(function (string $class): void {
        $prefix = 'AthNet\\';
        if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
            return;
        }
        $file = __DIR__ . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require $file;
        }
    });
}

require_once __DIR__ . '/src/Shared/Infrastructure/Ui/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$app  = new Container(require __DIR__ . '/config/config.php');
$auth = $app->auth();
