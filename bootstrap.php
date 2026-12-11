<?php

declare(strict_types=1);

use App\Autoloader;
use App\Container;

require __DIR__ . '/src/Autoloader.php';

(new Autoloader())
    ->addNamespace('App', __DIR__ . '/src')
    ->addNamespace('Psr\\Container', __DIR__ . '/vendor/psr/container/src')
    ->register();

$config = require __DIR__ . '/config/app.php';

/** @var Container */
return (require __DIR__ . '/config/container.php')($config);
