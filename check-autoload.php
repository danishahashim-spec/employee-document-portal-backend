<?php

$loader = require __DIR__ . '/vendor/autoload.php';

echo "=== FILE EXISTS CHECK ===\n";
$paths = [
    __DIR__ . '/app/Http/Controllers/Api/AuthController.php',
    __DIR__ . '/app/Http/Controllers/Api/DocumentController.php',
    __DIR__ . '/app/Http/Controllers/Api/CategoryController.php',
    __DIR__ . '/app/Http/Controllers/Api/DepartmentController.php',
];
foreach ($paths as $p) {
    echo $p . " => ";
    var_dump(file_exists($p));
}

echo "\n=== PSR-4 findFile() CHECK ===\n";
$classes = [
    'App\\Http\\Controllers\\Api\\AuthController',
    'App\\Http\\Controllers\\Api\\DocumentController',
    'App\\Http\\Controllers\\Api\\CategoryController',
    'App\\Http\\Controllers\\Api\\DepartmentController',
];
foreach ($classes as $c) {
    echo $c . " => ";
    var_dump($loader->findFile($c));
}

echo "\n=== class_exists() CHECK ===\n";
foreach ($classes as $c) {
    echo $c . " => ";
    var_dump(class_exists($c));
}

echo "\n=== DONE ===\n";