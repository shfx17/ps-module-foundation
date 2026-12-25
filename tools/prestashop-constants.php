<?php

declare(strict_types=1);

// Constants PrestaShop defines at runtime, for static analysis only.
foreach ([
    '_DB_PREFIX_' => 'ps_',
    '_MYSQL_ENGINE_' => 'InnoDB',
    '_PS_IMG_' => '/img/',
    '_PS_IMG_DIR_' => '/var/www/html/img/',
    '_PS_VERSION_' => '9.0.0',
] as $name => $value) {
    defined($name) || define($name, $value);
}
