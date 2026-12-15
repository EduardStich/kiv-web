<?php

/** Načte třídy aplikace z odpovídajících souborů ve složce src. */
spl_autoload_register(static function (string $class): void {
    $file = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/router.php';