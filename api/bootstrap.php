<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$configFile = __DIR__ . '/config.php';
if (!is_file($configFile)) {
    api_json_response(503, [
        'error' => 'A API ainda não foi configurada no servidor.',
    ]);
}

$apiConfig = require $configFile;
if (!is_array($apiConfig)) {
    api_json_response(500, [
        'error' => 'A configuração da API é inválida.',
    ]);
}

session_name('lumiere_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => (bool) ($apiConfig['app']['secure_cookies'] ?? true),
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

function api_json_response(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

function api_config(): array
{
    global $apiConfig;
    return $apiConfig;
}

function api_require_method(string $method): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $method) {
        header('Allow: ' . $method);
        api_json_response(405, ['error' => 'Método não permitido.']);
    }
}

function api_require_same_origin(): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin === '') {
        return;
    }

    $originHost = strtolower((string) parse_url($origin, PHP_URL_HOST));
    $requestHost = strtolower((string) parse_url(
        'http://' . ($_SERVER['HTTP_HOST'] ?? ''),
        PHP_URL_HOST
    ));

    if ($originHost === '' || $originHost !== $requestHost) {
        api_json_response(403, ['error' => 'Origem da solicitação não permitida.']);
    }
}

function api_require_csrf(): void
{
    $sentToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if (
        !is_string($sentToken)
        || !is_string($sessionToken)
        || $sentToken === ''
        || !hash_equals($sessionToken, $sentToken)
    ) {
        api_json_response(403, [
            'error' => 'A sessão expirou. Atualize a página e tente novamente.',
        ]);
    }
}

function api_read_json(): array
{
    $rawBody = file_get_contents('php://input');
    if (!is_string($rawBody) || strlen($rawBody) > 32768) {
        api_json_response(413, ['error' => 'A solicitação é muito grande.']);
    }

    try {
        $payload = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        api_json_response(400, ['error' => 'O conteúdo enviado é inválido.']);
    }

    if (!is_array($payload)) {
        api_json_response(400, ['error' => 'O conteúdo enviado é inválido.']);
    }

    return $payload;
}

function api_database(): PDO
{
    static $connection = null;
    if ($connection instanceof PDO) {
        return $connection;
    }

    $database = api_config()['database'] ?? [];
    $host = trim((string) ($database['host'] ?? ''));
    $name = trim((string) ($database['name'] ?? ''));
    $username = (string) ($database['username'] ?? '');
    $password = (string) ($database['password'] ?? '');

    if ($host === '' || $name === '' || $username === '' || $password === '') {
        api_json_response(503, [
            'error' => 'A conexão com o banco ainda não foi configurada.',
        ]);
    }

    try {
        $connection = new PDO(
            "mysql:host={$host};dbname={$name};charset=utf8mb4",
            $username,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    } catch (PDOException $error) {
        error_log('Falha ao conectar ao MySQL: ' . $error->getMessage());
        api_json_response(503, [
            'error' => 'Não foi possível conectar ao banco de dados.',
        ]);
    }

    return $connection;
}

function api_set_authenticated_account(array $account): void
{
    session_regenerate_id(true);
    $_SESSION['account'] = [
        'id' => (int) $account['id'],
        'name' => (string) $account['full_name'],
        'email' => (string) $account['email'],
        'phone' => (string) $account['phone'],
    ];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function api_public_account(): ?array
{
    $account = $_SESSION['account'] ?? null;
    return is_array($account) ? $account : null;
}
