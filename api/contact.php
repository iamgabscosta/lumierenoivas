<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

api_require_method('POST');
api_require_same_origin();
api_require_csrf();

$payload = api_read_json();
$honeypot = trim((string) ($payload['website'] ?? ''));
if ($honeypot !== '') {
    api_json_response(400, ['error' => 'Não foi possível validar o envio.']);
}

$name = trim((string) ($payload['name'] ?? ''));
$email = strtolower(trim((string) ($payload['email'] ?? '')));
$phone = trim((string) ($payload['phone'] ?? ''));
$source = trim((string) ($payload['source'] ?? ''));
$referralName = trim((string) ($payload['referralName'] ?? ''));
$referralPhone = trim((string) ($payload['referralPhone'] ?? ''));
$otherSource = trim((string) ($payload['otherSource'] ?? ''));
$subject = trim((string) ($payload['subject'] ?? ''));
$message = trim((string) ($payload['message'] ?? ''));

$validSources = ['instagram', 'facebook', 'google', 'indicacao', 'outros'];
if (
    $name === ''
    || strlen($name) > 150
    || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || strlen($email) > 254
    || !preg_match('/^[0-9+\s().-]{8,32}$/', $phone)
    || !in_array($source, $validSources, true)
    || $subject === ''
    || strlen($subject) > 180
    || $message === ''
    || strlen($message) > 10000
) {
    api_json_response(422, [
        'error' => 'Confira os campos obrigatórios e tente novamente.',
    ]);
}

if (
    ($source === 'indicacao' && ($referralName === '' || $referralPhone === ''))
    || strlen($referralName) > 150
    || strlen($referralPhone) > 32
    || strlen($otherSource) > 255
) {
    api_json_response(422, [
        'error' => 'Confira as informações de origem e tente novamente.',
    ]);
}

$lastSubmission = (int) ($_SESSION['last_contact_submission'] ?? 0);
if ($lastSubmission > 0 && time() - $lastSubmission < 20) {
    api_json_response(429, [
        'error' => 'Aguarde alguns segundos antes de enviar outra mensagem.',
    ]);
}

$statement = api_database()->prepare(
    'INSERT INTO contact_messages (
        name, email, phone, referral_source, referral_name,
        referral_phone, other_source, subject, message
    ) VALUES (
        :name, :email, :phone, :source, :referral_name,
        :referral_phone, :other_source, :subject, :message
    )'
);
$statement->execute([
    'name' => $name,
    'email' => $email,
    'phone' => $phone,
    'source' => $source,
    'referral_name' => $source === 'indicacao' ? $referralName : null,
    'referral_phone' => $source === 'indicacao' ? $referralPhone : null,
    'other_source' => $source === 'outros' ? $otherSource : null,
    'subject' => $subject,
    'message' => $message,
]);

$_SESSION['last_contact_submission'] = time();
api_json_response(201, ['message' => 'Sua mensagem foi recebida.']);
