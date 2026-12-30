<?php

declare(strict_types=1);

// The router script of PHP's built-in web server, for the tests of the code that asks other sites. It answers each
// request with the status and body that the request's own URL holds, once each {name} in the body is replaced with what
// the server received.

$text = static fn (mixed $value): string => is_string($value) ? $value : '';

// Before the status, since PHP makes the status 302 when it sets a location
header('Location: /?status=200&body=followed');
http_response_code((int) $text($_GET['status'] ?? null));

echo strtr(
    string: $text($_GET['body'] ?? null),
    from: [
        '{method}'        => $text($_SERVER['REQUEST_METHOD'] ?? null),
        '{user-agent}'    => $text($_SERVER['HTTP_USER_AGENT'] ?? null),
        '{authorization}' => $text($_SERVER['HTTP_AUTHORIZATION'] ?? null),
        '{content-type}'  => $text($_SERVER['CONTENT_TYPE'] ?? null),
        '{rest}'          => $text($_GET['rest'] ?? null),
        '{body}'          => (string) file_get_contents('php://input'),
    ],
);
