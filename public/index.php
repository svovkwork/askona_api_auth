<?php

declare(strict_types=1);

use App\Http\Kernel;
use App\Http\Request;

$container = require dirname(__DIR__) . '/bootstrap.php';

$container->get(Kernel::class)
    ->handle(Request::fromGlobals())
    ->send();
