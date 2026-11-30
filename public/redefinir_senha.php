<?php
require_once __DIR__ . '/../config/conexao.php';

$token = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? ($_POST['token'] ?? '')
    : ($_GET['token'] ?? '');
$tokenValido = is_string($token) && preg_match('/\A[a-f0-9]{64}\z/', $token) === 1;
$erro = null;
$sucesso = false;
$usuarioId = null;

if ($tokenValido) {
    try {
        $conn = getConnection();
        $stmt = $conn->prepare(
            'SELECT usuario_id FROM password_resets '
            . 'WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1'
        );
        $stmt->execute([hash('sha256', $token)]);
        $usuarioId = $stmt->fetchColumn();
    } catch (Throwable $e) {
        error_log('Falha ao validar token de redefinição de senha: ' . $e->getMessage());
        $erro = 'Não foi possível validar o link no momento. Tente novamente mais tarde.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $erro === null) {
    $senha = $_POST['senha'] ?? '';
    $confirmacao = $_POST['confirmacao'] ?? '';

    if (!$usuarioId) {
        $erro = 'Este link é inválido ou expirou. Solicite uma nova redefinição.';
    } elseif (!is_string($senha) || !preg_match('/\A(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d\s])\S{8,}\z/', $senha)) {
        $erro = 'A senha deve ter pelo menos 8 caracteres, incluindo letra maiúscula, letra minúscula, número e caractere especial, sem espaços.';
    } elseif ($senha !== $confirmacao) {
        $erro = 'As senhas informadas não coincidem.';
    } else {
        try {
            $conn->beginTransaction();
            $stmt = $conn->prepare(
                'SELECT id, usuario_id FROM password_resets '
                . 'WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1 FOR UPDATE'
            );
            $stmt->execute([hash('sha256', $token)]);
            $reset = $stmt->fetch();

            if (!$reset) {
                $conn->rollBack();
                $erro = 'Este link é inválido ou expirou. Solicite uma nova redefinição.';
            } else {
                $updateUser = $conn->prepare('UPDATE usuario_admin SET senha = ? WHERE id = ?');
                $updateUser->execute([password_hash($senha, PASSWORD_DEFAULT), $reset['usuario_id']]);

                $markUsed = $conn->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?');
                $markUsed->execute([$reset['id']]);

                $deleteOtherTokens = $conn->prepare(
                    'DELETE FROM password_resets WHERE usuario_id = ? AND id <> ?'
                );
                $deleteOtherTokens->execute([$reset['usuario_id'], $reset['id']]);
                $conn->commit();

                $sucesso = true;
            }
        } catch (Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            error_log('Falha ao redefinir senha: ' . $e->getMessage());
            $erro = 'Não foi possível redefinir a senha no momento. Tente novamente.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && !$tokenValido) {
    $erro = 'Este link é inválido. Solicite uma nova redefinição.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && !$usuarioId && $erro === null) {
    $erro = 'Este link é inválido ou expirou. Solicite uma nova redefinição.';
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Criar nova senha</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/css/home.css">
    <link rel="stylesheet" href="/css/responsive.css" />
</head>
<body>
    <main class="container d-flex justify-content-center align-items-center" style="min-height: 100vh;">
        <section class="col-12 col-md-5 p-4 rounded bg-dark text-white">
            <h1 class="h3 text-center mb-3">Criar nova senha</h1>
            <?php if ($sucesso): ?>
                <div class="alert alert-success" role="status">Senha atualizada. Você já pode entrar com a nova senha.</div>
                <a class="btn btn-primary w-100" href="login.php">Ir para o login</a>
            <?php elseif ($erro !== null): ?>
                <div class="alert alert-danger" role="alert"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></div>
                <a href="esqueci_senha.php">Solicitar outro link</a>
            <?php else: ?>
                <form method="POST">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="mb-3">
                        <label for="senha" class="form-label">Nova senha:</label>
                        <input type="password" id="senha" name="senha" class="form-control" minlength="8" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9\s])\S{8,}" title="Use pelo menos 8 caracteres, com maiúscula, minúscula, número e caractere especial, sem espaços." autocomplete="new-password" required>
                        <small class="form-text text-light">Mínimo de 8 caracteres, com maiúscula, minúscula, número e caractere especial. Não use espaços.</small>
                    </div>
                    <div class="mb-3">
                        <label for="confirmacao" class="form-label">Confirme a nova senha:</label>
                        <input type="password" id="confirmacao" name="confirmacao" class="form-control" minlength="8" autocomplete="new-password" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Salvar nova senha</button>
                </form>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
