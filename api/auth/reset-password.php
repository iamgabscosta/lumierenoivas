<?php
declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

api_require_method('POST');
api_require_same_origin();
api_require_csrf();

$payload = api_read_json();
$token = strtolower(trim((string) ($payload['token'] ?? '')));
$password = (string) ($payload['password'] ?? '');
$confirmation = (string) ($payload['confirmation'] ?? '');

if (
    !preg_match('/^[a-f0-9]{64}$/', $token)
    || strlen($password) < 8
    || strlen($password) > 72
    || $password !== $confirmation
) {
    api_json_response(422, ['error' => 'Confira o link e a nova senha.']);
}

$database = api_database();
$statement = $database->prepare(
    'SELECT id, account_id
     FROM password_reset_tokens
     WHERE token_hash = :token_hash
       AND used_at IS NULL
       AND expires_at > UTC_TIMESTAMP()
     LIMIT 1'
);
$statement->execute(['token_hash' => hash('sha256', $token)]);
$resetToken = $statement->fetch();

if (!$resetToken) {
    api_json_response(400, [
        'error' => 'Este link expirou ou já foi usado. Solicite uma nova redefinição.',
    ]);
}

$database->beginTransaction();
$updatePassword = $database->prepare(
    'UPDATE customer_accounts SET password_hash = :password_hash WHERE id = :id'
);
$updatePassword->execute([
    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    'id' => $resetToken['account_id'],
]);
$markToken = $database->prepare(
    'UPDATE password_reset_tokens SET used_at = UTC_TIMESTAMP() WHERE id = :id'
);
$markToken->execute(['id' => $resetToken['id']]);
$deleteOtherTokens = $database->prepare(
    'DELETE FROM password_reset_tokens
     WHERE account_id = :account_id AND id <> :id'
);
$deleteOtherTokens->execute([
    'account_id' => $resetToken['account_id'],
    'id' => $resetToken['id'],
]);
$database->commit();

$_SESSION = [];
session_destroy();
setcookie(session_name(), '', [
    'expires' => time() - 42000,
    'path' => '/',
    'secure' => (bool) (api_config()['app']['secure_cookies'] ?? true),
    'httponly' => true,
    'samesite' => 'Lax',
]);

api_json_response(200, ['message' => 'Senha atualizada. Entre com a nova senha.']);
