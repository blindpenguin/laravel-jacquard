<?php

$app = require __DIR__.'/../bootstrap.php';

try {
    [$status, $headers, $body] = $app->handle(
        $_SERVER['REQUEST_METHOD'],
        parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH),
        $_POST,
    );
} catch (Throwable $e) {
    error_log($e->getMessage());
    [$status, $headers, $body] = [500, ['Content-Type' => 'text/plain; charset=utf-8'], "500 | The loom has jammed.\n"];
}

http_response_code($status);
foreach ($headers as $name => $value) {
    header("$name: $value");
}
echo $body;
