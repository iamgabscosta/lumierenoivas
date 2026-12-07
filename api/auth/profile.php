<?php
declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

api_require_method('POST');
api_require_same_origin();
api_require_csrf();

$account = api_public_account();
if (!$account) {
    api_json_response(401, ['error' => 'Entre na sua conta para continuar.']);
}

$payload = api_read_json();
$name = trim((string) ($payload['name'] ?? ''));
$phone = trim((string) ($payload['phone'] ?? ''));

if (
    $name === ''
    || strlen($name) > 150
    || !preg_match('/^[0-9+\s().-]{8,32}$/', $phone)
) {
    api_json_response(422, ['error' => 'Confira seu nome e telefone.']);
}

$statement = api_database()->prepare(
    'UPDATE customer_accounts
     SET full_name = :full_name, phone = :phone
     WHERE id = :id'
);
$statement->execute([
    'full_name' => $name,
    'phone' => $phone,
    'id' => $account['id'],
]);

$_SESSION['account']['name'] = $name;
$_SESSION['account']['phone'] = $phone;

api_json_response(200, [
    'message' => 'Seus dados foram atualizados.',
    'account' => api_public_account(),
]);
