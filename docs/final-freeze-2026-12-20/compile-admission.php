<?php

// Reproduce Blade compilation without requiring a database or application boot.
require dirname(__DIR__, 2).'/vendor/autoload.php';
$root = dirname(__DIR__, 2);
$compiler = new Illuminate\View\Compilers\BladeCompiler(new Illuminate\Filesystem\Filesystem, sys_get_temp_dir());
$output = __DIR__.'/logs/admission-'.($argv[1] ?? 'before').'-compiled.php';
file_put_contents($output, $compiler->compileString(file_get_contents($root.'/resources/views/public/application/create.blade.php')));
echo $output.PHP_EOL;
