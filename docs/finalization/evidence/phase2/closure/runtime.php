<?php

if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__, 5).'/vendor/autoload.php';
$extensions = get_loaded_extensions();
sort($extensions);
echo json_encode([
    'date_utc' => gmdate('c'), 'php' => PHP_VERSION, 'php_binary' => PHP_BINARY,
    'laravel' => Composer\InstalledVersions::getPrettyVersion('laravel/framework'),
    'phpunit' => Composer\InstalledVersions::getPrettyVersion('phpunit/phpunit'),
    'extensions' => $extensions, 'ini' => php_ini_loaded_file(),
    'scope' => 'CLI runtime metadata only; operational environment is not bootstrapped.',
], JSON_PRETTY_PRINT);
