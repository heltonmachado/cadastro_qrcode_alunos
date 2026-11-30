<?php
// Inclui o arquivo de conexão com o banco de dados
include_once(__DIR__ . '/../config/conexao.php');

// Inicializa variáveis das mensagens
$erro = null;
$sucesso = null;

// Verifica se o formulário de cadastro foi enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cadastro'])) {
    $nome = trim($_POST['nome'] ?? '');
    // Limpa o CPF igual no login.php, senão salva com máscara e o login nunca acha
    $cpf = preg_replace('/\D/', '', trim($_POST['cpf'] ?? ''));
    $email = strtolower(trim($_POST['email'] ?? ''));
    $senhaInformada = $_POST['senha'] ?? '';
    $matricula = trim($_POST['matricula'] ?? '');

    if ($nome === '' || $matricula === '') {
        $erro = 'Preencha nome e matrícula.';
    } elseif (strlen($cpf) !== 11) {
        $erro = 'CPF inválido.';
    } elseif (!is_string($senhaInformada) || !preg_match('/\A(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d\s])\S{8,}\z/', $senhaInformada)) {
        $erro = 'A senha deve ter pelo menos 8 caracteres, incluindo letra maiúscula, letra minúscula, número e caractere especial, sem espaços.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Informe um endereço de e-mail válido.';
    } else {
        $senha = password_hash($senhaInformada, PASSWORD_DEFAULT);
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            $erro = "Conexão falhou: " . $conn->connect_error;
        } else {
            $sql = "SELECT id FROM usuario_admin WHERE cpf = ? OR matricula = ? OR email = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('sss', $cpf, $matricula, $email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $erro = "CPF, matrícula ou e-mail já cadastrado.";
                $stmt->close();
            } else {
                $stmt->close();
                $sql = "INSERT INTO usuario_admin (nome, cpf, email, senha, matricula) VALUES (?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param('sssss', $nome, $cpf, $email, $senha, $matricula);

                if ($stmt->execute()) {
                    $sucesso = "Cadastro realizado com sucesso! Faça login.";
                } else {
                    error_log('Erro ao cadastrar: ' . $stmt->error);
                    $erro = "Erro ao cadastrar. Tente novamente.";
                }
                $stmt->close();
            }
            $conn->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro - Sistema de Cadastro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-image: url('images/logosunf.jpg');
            background-size: 28%;
            background-position: center center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            min-height: 100vh;
            color: white;
        }
        .form-container {
            padding: 20px;
            border-radius: 8px;
            border: 5px solid white;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            background-color: rgba(0, 0, 0, 0.7);
        }
        .form-label { color: white; }
        .form-control {
            background-color: rgba(255, 255, 255, 0.2);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.5);
        }
        .form-control:focus {
            background-color: rgba(255, 255, 255, 0.3);
            color: white;
        }
        .form-control::placeholder { color: rgba(255, 255, 255, 0.7); }
        .btn { color: white; }
        .btn-primary { background-color: #007bff; }
        .btn-secondary { background-color: #6c757d; }
        .modal-content {
            background-color: #1a1a1a;
            color: white;
            border-radius: 10px;
        }
        @media (max-width: 768px) {
            body { background-size: 80%; }
        }
    </style>
    <link rel="stylesheet" href="/css/responsive.css" />
</head>
<body>
    <div class="container mt-5 mb-5 d-flex justify-content-center align-items-center" style="min-height: 90vh;">
        <div class="col-12 col-sm-8 col-md-6 col-lg-4 form-container">
            <h3 class="text-center mb-4">Cadastro</h3>

            <?php if ($erro): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <?php if ($sucesso): ?>
                <div class="alert alert-success"><?= htmlspecialchars($sucesso, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label for="nome" class="form-label">Nome:</label>
                    <input type="text" id="nome" name="nome" class="form-control" value="<?= htmlspecialchars($_POST['nome'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="mb-3">
                    <label for="cpf" class="form-label">CPF:</label>
                    <input type="text" id="cpf" name="cpf" class="form-control" placeholder="000.000.000-00" maxlength="14" inputmode="numeric" value="<?= htmlspecialchars($_POST['cpf'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">E-mail:</label>
                    <input type="email" id="email" name="email" class="form-control" maxlength="254" value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="mb-3">
                    <label for="senha" class="form-label">Senha:</label>
                    <input
                        type="password"
                        id="senha"
                        name="senha"
                        class="form-control"
                        minlength="8"
                        pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9\s])\S{8,}"
                        title="Use pelo menos 8 caracteres, com maiúscula, minúscula, número e caractere especial, sem espaços."
                        autocomplete="new-password"
                        required
                    >
                    <small class="form-text text-light-50 d-block mt-1" style="font-size: 0.8rem; opacity: 0.8;">
                        Mínimo de 8 caracteres, com letra maiúscula, letra minúscula, número e caractere especial. Não use espaços.
                    </small>
                </div>
                <div class="mb-3">
                    <label for="matricula" class="form-label">Matrícula:</label>
                    <input type="text" id="matricula" name="matricula" class="form-control" value="<?= htmlspecialchars($_POST['matricula'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <button type="submit" name="cadastro" class="btn btn-primary w-100 mb-2">Cadastrar</button>
            </form>

            <div class="text-center mt-2">
                <a href="login.php" class="btn btn-secondary w-100">Já tem conta? Faça login</a>
            </div>
        </div>
    </div>

    <?php if ($erro || $sucesso): ?>
    <div class="modal fade" id="msgModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-bottom border-secondary">
                    <h5 class="modal-title">Mensagem do Sistema</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <p class="fs-5 mb-0"><?= htmlspecialchars($erro ?? $sucesso, ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <div class="modal-footer border-top border-secondary">
                    <button type="button" class="btn <?= $erro ? 'btn-danger' : 'btn-success' ?> w-100" data-bs-dismiss="modal">Entendido</button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Script CORRETO do Bootstrap - esse era o bug, estava jsdelivr.net -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Máscara do CPF igual no login.php
        const campoCpf = document.getElementById('cpf');
        if (campoCpf) {
            campoCpf.addEventListener('input', function () {
                let v = this.value.replace(/\D/g, '').slice(0, 11);
                if (v.length > 9) v = v.replace(/(\d{3})(\d{3})(\d{3})(\d{1,2})/, '$1.$2.$3-$4');
                else if (v.length > 6) v = v.replace(/(\d{3})(\d{3})(\d{1,3})/, '$1.$2.$3');
                else if (v.length > 3) v = v.replace(/(\d{3})(\d{1,3})/, '$1.$2');
                this.value = v;
            });
        }
    </script>

    <?php if ($erro || $sucesso): ?>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            var el = document.getElementById('msgModal');
            if (el && typeof bootstrap !== 'undefined') {
                var myModal = new bootstrap.Modal(el);
                myModal.show();
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>