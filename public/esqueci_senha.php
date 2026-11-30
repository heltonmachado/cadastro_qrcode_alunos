<?php
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../app/services/MailService.php';

$mensagem = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $mensagem = 'Se os dados corresponderem a uma conta com e-mail cadastrado, enviaremos um link de redefinição.';

    try {
        $conn = getConnection();
        $stmt = $conn->prepare('SELECT id, nome, email FROM usuario_admin WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $usuario = $stmt->fetch();

        if ($usuario && filter_var($usuario['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);

            $conn->beginTransaction();
            $delete = $conn->prepare('DELETE FROM password_resets WHERE usuario_id = ? AND used_at IS NULL');
            $delete->execute([$usuario['id']]);

            $insert = $conn->prepare(
                'INSERT INTO password_resets (usuario_id, token_hash, expires_at) '
                . 'VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 60 MINUTE))'
            );
            $insert->execute([$usuario['id'], $tokenHash]);
            $conn->commit();

            $baseUrl = rtrim(getenv('APP_BASE_URL') ?: 'http://localhost:8081', '/');
            $link = $baseUrl . '/redefinir_senha.php?token=' . urlencode($token);

            try {
                enviarEmailRedefinicaoSenha($usuario['email'], $usuario['nome'], $link);
            } catch (Throwable $e) {
                $removeToken = $conn->prepare('DELETE FROM password_resets WHERE token_hash = ?');
                $removeToken->execute([$tokenHash]);
                error_log('Falha ao enviar e-mail de redefinição de senha: ' . $e->getMessage());
            }
        }
    } catch (Throwable $e) {
        if (isset($conn) && $conn->inTransaction()) {
            $conn->rollBack();
        }
        error_log('Falha ao processar solicitação de redefinição de senha: ' . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Esqueci minha senha</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/css/home.css">
    <link rel="stylesheet" href="/css/responsive.css" />
</head>
<body>
    <main class="container d-flex justify-content-center align-items-center" style="min-height: 100vh;">
        <section class="col-12 col-md-5 p-4 rounded bg-dark text-white">
            <h1 class="h3 text-center mb-3">Redefinir senha</h1>
            <p>Informe o e-mail cadastrado na sua conta para receber um link e criar uma nova senha.</p>
            <?php if ($mensagem !== null): ?>
                <div class="alert alert-info" role="status"><?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="mb-3">
                    <label for="email" class="form-label">E-mail:</label>
                    <input type="email" id="email" name="email" class="form-control" maxlength="254" autocomplete="email" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Enviar link de redefinição</button>
            </form>
            <p class="text-center mt-3 mb-0"><a href="login.php">Voltar ao login</a></p>
        </section>
    </main>
</body>
</html>
