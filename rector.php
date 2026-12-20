<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/app',
        __DIR__ . '/public',
        __DIR__ . '/tests',
    ])
    // Rules to upgrade the code to PHP 8.4, as required by composer.json
    ->withPhpSets(php84: true);
