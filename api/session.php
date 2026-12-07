<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

api_require_method('GET');

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

api_json_response(200, [
    'csrfToken' => $_SESSION['csrf_token'],
    'account' => api_public_account(),
]);
