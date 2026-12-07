<?php
declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';
require __DIR__ . '/../send_password_reset_email.php';

api_require_method('POST');
api_require_same_origin();
api_require_csrf();

$payload = api_read_json();
$email = strtolower(trim((string) ($payload['email'] ?? '')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
    api_json_response(422, ['error' => 'Informe um e-mail válido.']);
}

$database = api_database();
$statement = $database->prepare(
    'SELECT id FROM customer_accounts WHERE email = :email LIMIT 1'
);
$statement->execute(['email' => $email]);
$account = $statement->fetch();

if (!$account) {
    api_json_response(200, [
        'message' => 'Se o e-mail estiver cadastrado, enviaremos as instruções de recuperação.',
    ]);
}

$token = bin2hex(random_bytes(32));
$tokenHash = hash('sha256', $token);
$accountId = (int) $account['id'];

$database->beginTransaction();
$deleteTokens = $database->prepare(
    'DELETE FROM password_reset_tokens WHERE account_id = :account_id'
);
$deleteTokens->execute(['account_id' => $accountId]);
$insertToken = $database->prepare(
    'INSERT INTO password_reset_tokens (account_id, token_hash, expires_at)
     VALUES (:account_id, :token_hash, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 60 MINUTE))'
);
$insertToken->execute([
    'account_id' => $accountId,
    'token_hash' => $tokenHash,
]);
$database->commit();

try {
    api_send_password_reset_email($email, $token);
} catch (RuntimeException $error) {
    $deleteToken = $database->prepare(
        'DELETE FROM password_reset_tokens WHERE token_hash = :token_hash'
    );
    $deleteToken->execute(['token_hash' => $tokenHash]);
    error_log('Falha na recuperação de senha: ' . $error->getMessage());
    api_json_response(503, [
        'error' => 'Não foi possível enviar o e-mail de recuperação. Tente novamente mais tarde.',
    ]);
}

api_json_response(200, [
    'message' => 'Se o e-mail estiver cadastrado, enviaremos as instruções de recuperação.',
]);
