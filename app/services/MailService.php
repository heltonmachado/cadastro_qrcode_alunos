<?php
// app/services/MailService.php
// Servico de envio de e-mail de redefinicao de senha.
// Funciona com Mailpit (local, sem TLS) e com Gmail (com TLS).

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function enviarEmailRedefinicaoSenha(string $toEmail, string $toName, string $link): void
{
    $smtpHost = getenv('SMTP_HOST') ?: ($_ENV['SMTP_HOST'] ?? '');
    $smtpFromEmail = getenv('SMTP_FROM_EMAIL') ?: ($_ENV['SMTP_FROM_EMAIL'] ?? '');
    $smtpFromName = getenv('SMTP_FROM_NAME') ?: ($_ENV['SMTP_FROM_NAME'] ?? 'Sistema Cadastro QRCode');

    if (empty($smtpHost) || empty($smtpFromEmail)) {
        throw new Exception('Configure SMTP_HOST e SMTP_FROM_EMAIL para enviar e-mails.');
    }

    $smtpPort = (int)(getenv('SMTP_PORT') ?: ($_ENV['SMTP_PORT'] ?? 1025));
    $smtpUser = getenv('SMTP_USER') ?: getenv('SMTP_USERNAME') ?: ($_ENV['SMTP_USER'] ?? $_ENV['SMTP_USERNAME'] ?? '');
    $smtpPass = getenv('SMTP_PASS') ?: getenv('SMTP_PASSWORD') ?: ($_ENV['SMTP_PASS'] ?? $_ENV['SMTP_PASSWORD'] ?? '');
    $smtpSecureEnv = getenv('SMTP_SECURE') ?: ($_ENV['SMTP_SECURE'] ?? '');
    $smtpAuthEnv = getenv('SMTP_AUTH') ?: ($_ENV['SMTP_AUTH'] ?? '');

    // Mailpit = sem autenticacao e sem TLS. Gmail = com autenticacao e TLS.
    $isMailpit = strtolower($smtpHost) === 'mailpit' || $smtpPort === 1025 || $smtpHost === 'localhost';

    // Carrega PHPMailer via Composer se existir
    $autoload = __DIR__ . '/../../vendor/autoload.php';
    if (file_exists($autoload)) {
        require_once $autoload;
    }

    if (!class_exists(PHPMailer::class)) {
        throw new Exception('PHPMailer nao instalado. Rode: composer require phpmailer/phpmailer');
    }

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $smtpHost;
    $mail->Port = $smtpPort;
    $mail->CharSet = 'UTF-8';

    if ($isMailpit) {
        // Mailpit: sem TLS, sem auth
        $mail->SMTPAuth = false;
        $mail->SMTPSecure = '';
        $mail->SMTPAutoTLS = false;
    } else {
        // Gmail / SMTP real
        $mail->SMTPAuth = $smtpAuthEnv !== '' ? filter_var($smtpAuthEnv, FILTER_VALIDATE_BOOLEAN) : !empty($smtpUser);
        if ($mail->SMTPAuth) {
            $mail->Username = $smtpUser;
            $mail->Password = $smtpPass;
        }
        // Se SMTP_SECURE estiver vazio, usa tls como padrao para SMTP real
        if ($smtpSecureEnv === '' || strtolower($smtpSecureEnv) === 'tls') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->SMTPAutoTLS = true;
        } elseif (strtolower($smtpSecureEnv) === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->SMTPAutoTLS = true;
        } elseif (strtolower($smtpSecureEnv) === 'none' || strtolower($smtpSecureEnv) === 'false') {
            $mail->SMTPSecure = '';
            $mail->SMTPAutoTLS = false;
        } else {
            $mail->SMTPSecure = $smtpSecureEnv;
        }
    }

    $mail->setFrom($smtpFromEmail, $smtpFromName);
    $mail->addAddress($toEmail, $toName);
    $mail->isHTML(true);
    $mail->Subject = 'Redefinicao de senha - Sistema Cadastro QRCode';
    $mail->Body = '<p>Ola ' . htmlspecialchars($toName, ENT_QUOTES, 'UTF-8') . ',</p>'
        . '<p>Voce solicitou a redefinicao de senha. Clique no link abaixo para criar uma nova senha (valido por 60 minutos):</p>'
        . '<p><a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '</a></p>'
        . '<p>Se voce nao solicitou, ignore este e-mail.</p>';
    $mail->AltBody = "Ola $toName,\n\nVoce solicitou a redefinicao de senha. Acesse o link abaixo para criar uma nova senha (valido por 60 minutos):\n$link\n\nSe voce nao solicitou, ignore este e-mail.";

    $mail->send();
}
