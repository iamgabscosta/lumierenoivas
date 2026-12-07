<?php
declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

api_require_method('POST');
api_require_same_origin();
api_require_csrf();

$payload = api_read_json();
$email = strtolower(trim((string) ($payload['email'] ?? '')));
$password = (string) ($payload['password'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    api_json_response(422, ['error' => 'Informe um e-mail e uma senha válidos.']);
}

$database = api_database();
$statement = $database->prepare(
    'SELECT id, full_name, email, phone, password_hash
     FROM customer_accounts
     WHERE email = :email
     LIMIT 1'
);
$statement->execute(['email' => $email]);
$account = $statement->fetch();

if (!$account || !password_verify($password, $account['password_hash'])) {
    api_json_response(401, ['error' => 'E-mail ou senha incorretos.']);
}

if (password_needs_rehash($account['password_hash'], PASSWORD_DEFAULT)) {
    $updatePassword = $database->prepare(
        'UPDATE customer_accounts SET password_hash = :password_hash WHERE id = :id'
    );
    $updatePassword->execute([
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'id' => $account['id'],
    ]);
}

api_set_authenticated_account($account);

api_json_response(200, [
    'message' => 'Login realizado.',
    'account' => api_public_account(),
    'csrfToken' => $_SESSION['csrf_token'],
]);
