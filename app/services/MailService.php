<?php

use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/../../vendor/autoload.php';

function enviarEmailRedefinicaoSenha($destinatario, $nome, $link) {
    $host = getenv('SMTP_HOST');
    $remetente = getenv('SMTP_FROM_EMAIL');

    if (!$host || !$remetente) {
        throw new RuntimeException('Configure SMTP_HOST e SMTP_FROM_EMAIL para enviar e-mails.');
    }

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $host;
    $mail->Port = (int) (getenv('SMTP_PORT') ?: 587);
    $mail->CharSet = 'UTF-8';

    $usuario = getenv('SMTP_USERNAME');
    if ($usuario !== false && $usuario !== '') {
        $mail->SMTPAuth = true;
        $mail->Username = $usuario;
        $mail->Password = getenv('SMTP_PASSWORD') ?: '';
    }

    $criptografia = strtolower(getenv('SMTP_ENCRYPTION') ?: 'tls');
    if ($criptografia === 'ssl') {
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    } elseif ($criptografia === 'tls') {
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    } elseif ($criptografia !== 'none') {
        throw new RuntimeException('SMTP_ENCRYPTION deve ser tls, ssl ou none.');
    }

    $mail->setFrom($remetente, getenv('SMTP_FROM_NAME') ?: 'Sistema de Cadastro');
    $mail->addAddress($destinatario, $nome);
    $mail->isHTML(true);
    $mail->Subject = 'Redefinição de senha';
    $mail->Body = '<p>Olá, ' . htmlspecialchars($nome, ENT_QUOTES, 'UTF-8') . '.</p>'
        . '<p>Recebemos uma solicitação para redefinir sua senha. '
        . '<a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">Clique aqui para criar uma nova senha</a>.</p>'
        . '<p>O link expira em 60 minutos. Se você não solicitou a redefinição, ignore esta mensagem.</p>';
    $mail->AltBody = "Olá, {$nome}.\n\nAcesse o link abaixo para criar uma nova senha (válido por 60 minutos):\n{$link}\n\nSe você não solicitou a redefinição, ignore esta mensagem.";
    $mail->send();
}
