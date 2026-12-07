<?php
declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

api_require_method('POST');
api_require_same_origin();
api_require_csrf();

$payload = api_read_json();
$name = trim((string) ($payload['name'] ?? ''));
$email = strtolower(trim((string) ($payload['email'] ?? '')));
$phone = trim((string) ($payload['phone'] ?? ''));
$password = (string) ($payload['password'] ?? '');
$confirmation = (string) ($payload['confirmation'] ?? '');
$termsAccepted = ($payload['termsAccepted'] ?? false) === true;

if (
    $name === ''
    || strlen($name) > 150
    || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || strlen($email) > 254
    || !preg_match('/^[0-9+\s().-]{8,32}$/', $phone)
    || strlen($password) < 8
    || strlen($password) > 72
    || $password !== $confirmation
    || !$termsAccepted
) {
    api_json_response(422, [
        'error' => 'Confira os dados, a senha e o aceite dos termos.',
    ]);
}

$database = api_database();
$statement = $database->prepare(
    'INSERT INTO customer_accounts (
        full_name, email, phone, password_hash, terms_accepted_at
    ) VALUES (
        :full_name, :email, :phone, :password_hash, UTC_TIMESTAMP()
    )'
);

try {
    $statement->execute([
        'full_name' => $name,
        'email' => $email,
        'phone' => $phone,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    ]);
} catch (PDOException $error) {
    if ($error->getCode() === '23000') {
        api_json_response(409, [
            'error' => 'Já existe uma conta com este e-mail.',
        ]);
    }

    error_log('Falha ao criar conta: ' . $error->getMessage());
    api_json_response(500, ['error' => 'Não foi possível criar a conta.']);
}

$account = [
    'id' => (int) $database->lastInsertId(),
    'full_name' => $name,
    'email' => $email,
    'phone' => $phone,
];
api_set_authenticated_account($account);

api_json_response(201, [
    'message' => 'Sua conta foi criada.',
    'account' => api_public_account(),
    'csrfToken' => $_SESSION['csrf_token'],
]);
