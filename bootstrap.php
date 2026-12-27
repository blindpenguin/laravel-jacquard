<?php

spl_autoload_register(function (string $class) {
    if (str_starts_with($class, 'Jacquard\\')) {
        require __DIR__.'/loom/'.substr($class, 9).'.php';
    }
});

return new Jacquard\Application(__DIR__);
