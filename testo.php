<?php

declare(strict_types=1);

use Cycle\Testing\Config;
use Cycle\Testing\Database\Layout;

return Config::forPackage('cycle/schema-builder', root: __DIR__)
    ->unit('tests/Unit')
    // MariaDB runs the MySQL driver, so it takes the MySQL folder too.
    ->feature(
        'tests/Feature',
        folders: ['mariadb' => 'MySQL'],
        layout: Layout::prefixed(['secondary' => 'secondary_']),
    )
    ->build();
