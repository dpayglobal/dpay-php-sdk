<?php

declare(strict_types=1);

// Router of the PHP built-in server used by CurlHttpClientTest: returns what it received.
header('Content-Type: application/json');
header('Idempotent-Replay: true');
echo json_encode([
    'method' => $_SERVER['REQUEST_METHOD'],
    'path' => $_SERVER['REQUEST_URI'],
    'on_behalf_of' => $_SERVER['HTTP_ON_BEHALF_OF'] ?? null,
    'body' => file_get_contents('php://input'),
]);
