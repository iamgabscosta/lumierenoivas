<?php
declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

api_require_method('POST');
api_require_same_origin();
api_require_csrf();

$_SESSION = [];
session_destroy();

setcookie(session_name(), '', [
    'expires' => time() - 42000,
    'path' => '/',
    'secure' => (bool) (api_config()['app']['secure_cookies'] ?? true),
    'httponly' => true,
    'samesite' => 'Lax',
]);

api_json_response(200, ['message' => 'Você saiu da sua conta.']);
