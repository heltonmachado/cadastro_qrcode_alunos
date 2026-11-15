<?php
session_start();

require_once __DIR__ . '/../config/conexao.php';

if (isset($_SESSION['usuario_id'])) {
    header('Location: /index.php');
    exit;
}

$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    // Limpa o CPF no servidor também, não só no JS
    $cpf = preg_replace('/\D/', '', trim($_POST['cpf'] ?? ''));
    $senha = $_POST['senha'] ?? '';

    if (strlen($cpf) !== 11) {
        $erro = 'CPF inválido.';
    } else {
        try {
            $conn = getConnection();
            $sql = 'SELECT * FROM usuario_admin WHERE cpf = ? LIMIT 1';
            $stmt = $conn->prepare($sql);
            $stmt->execute([$cpf]);
            $usuario = $stmt->fetch();

            if ($usuario && password_verify($senha, $usuario['senha'])) {
                session_regenerate_id(true);
                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['nome_usuario'] = $usuario['nome'];
                header('Location: /index.php');
                exit;
            }

            $erro = 'Usuário ou senha incorretos.';
        } catch (Throwable $e) {
            $erro = 'Não foi possível realizar o login no momento.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistema de Cadastro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@100;300;400;500;700;900&display=swap" rel="stylesheet">
    <!-- CSS SEPARADO -->
    <link rel="stylesheet" href="/css/login.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
</head>
<body>
    <div class="container d-flex justify-content-center align-items-center login-wrapper">
        <div class="col-12 col-md-4 form-container">
            <h3 class="text-center mb-4">Login</h3>
            <form method="POST" id="formLogin">
                <div class="mb-3">
                    <label for="cpf" class="form-label">CPF:</label>
                    <input type="text" id="cpf" name="cpf" class="form-control" placeholder="000.000.000-00" maxlength="14" inputmode="numeric" autocomplete="username" required>
                </div>
                <div class="mb-3">
                    <label for="senha" class="form-label">Senha:</label>
                    <div class="input-group">
                        <input type="password" id="senha" name="senha" class="form-control" autocomplete="current-password" required>
                        <button type="button" class="btn btn-outline-secondary" id="toggleSenha" aria-label="Exibir senha" aria-pressed="false">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="d-flex justify-content-between gap-2">
                    <a href="cadastro.php" class="btn btn-secondary w-48">
                        <i class="bi bi-person-plus"></i> Cadastre-se
                    </a>
                    <button type="submit" name="login" class="btn btn-primary w-48">
                        <i class="bi bi-box-arrow-in-right"></i> Entrar
                    </button>
                </div>
                <div class="text-center mt-3">
                    <a href="esqueci_senha.php" class="text-white">Esqueci minha senha</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal de Erro -->
    <div class="modal fade" id="errorModal" tabindex="-1" aria-labelledby="errorModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="errorModalLabel">Mensagem</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?= $erro !== null ? htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') : 'Usuário ou senha inválidos.' ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Máscara do CPF enquanto digita
        const campoCpf = document.getElementById('cpf');
        campoCpf.addEventListener('input', function () {
            let v = this.value.replace(/\D/g, '').slice(0, 11);
            if (v.length > 9) v = v.replace(/(\d{3})(\d{3})(\d{3})(\d{1,2})/, '$1.$2.$3-$4');
            else if (v.length > 6) v = v.replace(/(\d{3})(\d{3})(\d{1,3})/, '$1.$2.$3');
            else if (v.length > 3) v = v.replace(/(\d{3})(\d{1,3})/, '$1.$2');
            this.value = v;
        });

        // Limpa o CPF antes de enviar, envia só números
        document.getElementById('formLogin').addEventListener('submit', function () {
            campoCpf.value = campoCpf.value.replace(/\D/g, '');
        });

        // Mostrar / ocultar senha
        const campoSenha = document.getElementById('senha');
        const botaoToggleSenha = document.getElementById('toggleSenha');
        botaoToggleSenha.addEventListener('click', function () {
            const exibirSenha = campoSenha.type === 'password';
            campoSenha.type = exibirSenha ? 'text' : 'password';
            botaoToggleSenha.setAttribute('aria-pressed', String(exibirSenha));
            botaoToggleSenha.setAttribute('aria-label', exibirSenha ? 'Ocultar senha' : 'Exibir senha');
            botaoToggleSenha.innerHTML = exibirSenha
                ? '<i class="bi bi-eye-slash" aria-hidden="true"></i>'
                : '<i class="bi bi-eye" aria-hidden="true"></i>';
        });

        <?php if ($erro !== null) { ?>
            var errorModal = new bootstrap.Modal(document.getElementById('errorModal'));
            errorModal.show();
        <?php } ?>
    </script>
</body>
</html>