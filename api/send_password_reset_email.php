<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

function api_send_password_reset_email(string $recipient, string $token): void
{
    $autoload = dirname(__DIR__) . '/vendor/autoload.php';
    if (!is_file($autoload)) {
        throw new RuntimeException('As dependências de e-mail não foram instaladas.');
    }

    require_once $autoload;
    $mailConfig = api_config()['mail'] ?? [];
    foreach (['host', 'username', 'password', 'from_email'] as $requiredKey) {
        if (trim((string) ($mailConfig[$requiredKey] ?? '')) === '') {
            throw new RuntimeException('A configuração SMTP está incompleta.');
        }
    }

    $baseUrl = rtrim((string) (api_config()['app']['base_url'] ?? ''), '/');
    if ($baseUrl === '') {
        throw new RuntimeException('A URL pública do site não foi configurada.');
    }

    $resetUrl = $baseUrl . '/index.html#redefinir-senha?token=' . rawurlencode($token);
    $mailer = new PHPMailer(true);

    try {
        $mailer->isSMTP();
        $mailer->Host = (string) $mailConfig['host'];
        $mailer->SMTPAuth = true;
        $mailer->Username = (string) $mailConfig['username'];
        $mailer->Password = (string) $mailConfig['password'];
        $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mailer->Port = (int) ($mailConfig['port'] ?? 587);
        $mailer->CharSet = PHPMailer::CHARSET_UTF8;
        $mailer->setFrom(
            (string) $mailConfig['from_email'],
            (string) ($mailConfig['from_name'] ?? 'Lumière Noivas')
        );
        $mailer->addAddress($recipient);
        $mailer->isHTML(false);
        $mailer->Subject = 'Redefinição de senha - Lumière Noivas';
        $mailer->Body = "Recebemos uma solicitação para redefinir a senha da sua conta.\n\n"
            . "Acesse o link abaixo para criar uma nova senha:\n{$resetUrl}\n\n"
            . "O link expira em 60 minutos. Se você não solicitou a redefinição, ignore este e-mail.";
        $mailer->send();
    } catch (Exception $error) {
        error_log('Falha ao enviar e-mail de redefinição: ' . $error->getMessage());
        throw new RuntimeException('Não foi possível enviar o e-mail de redefinição.');
    }
}
