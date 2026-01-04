<?php
spl_autoload_extensions(".php");
spl_autoload_register(function ($class) {
    $file = __DIR__ . '/../' . str_replace('\\', '/', $class) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

use Database\MySQLWrapper;

$mysqli = new MySQLWrapper();
