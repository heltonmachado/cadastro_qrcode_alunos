<?php
// Inclui o arquivo de conexão com o banco de dados
include_once(__DIR__ . '/../config/conexao.php');
// Verifica se o formulário de cadastro foi enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cadastro'])) {
    $nome = $_POST['nome'];
    $cpf = $_POST['cpf'];
    $email = strtolower(trim($_POST['email'] ?? ''));
    $senhaInformada = $_POST['senha'] ?? '';
    $matricula = $_POST['matricula'];

    if (!is_string($senhaInformada) || !preg_match('/\A(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d\s])\S{8,}\z/', $senhaInformada)) {
        $erro = 'A senha deve ter pelo menos 8 caracteres, incluindo letra maiúscula, letra minúscula, número e caractere especial, sem espaços.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Informe um endereço de e-mail válido.';
    } else {
        $senha = password_hash($senhaInformada, PASSWORD_DEFAULT);
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die("Conexão falhou: " . $conn->connect_error);
        }

        $sql = "SELECT id FROM usuario_admin WHERE cpf = ? OR matricula = ? OR email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('sss', $cpf, $matricula, $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $erro = "CPF, matrícula ou e-mail já cadastrado.";
        } else {
            $sql = "INSERT INTO usuario_admin (nome, cpf, email, senha, matricula) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('sssss', $nome, $cpf, $email, $senha, $matricula);

            if ($stmt->execute()) {
                $sucesso = "Cadastro realizado com sucesso! Faça login.";
            } else {
                $erro = "Erro ao cadastrar. Tente novamente.";
            }
        }

        $stmt->close();
        $conn->close();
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
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <style>
        body {
            background-image: url('images/logosunf.jpg'); /* Substitua pelo link ou caminho da sua imagem */
            background-size: 28%; /* Mantém o tamanho desejado da imagem */
            background-position: center center; /* Centraliza a imagem horizontal e verticalmente */
            background-repeat: no-repeat; /* Evita a repetição da imagem */
            background-attachment: fixed; /* Fixa a imagem ao fundo */
            min-height: 100vh; /* Garante que a altura mínima seja sempre o tamanho da tela */
            color: white; /* Muda a cor do texto para branco */
        }

        .form-container {
            padding: 20px;
            border-radius: 8px;
            border: 5px solid white; /* Borda branca ao redor do formulário */
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            background-color: rgba(0, 0, 0, 0.7); /* Escurece o fundo da caixa de formulário */
        }

        .form-label, .form-control {
            color: white; /* Muda a cor das labels e campos de entrada para branco */
        }

        .form-control {
            background-color: rgba(0, 0, 0, 0.3); /* Deixa o fundo dos campos mais escuro para contraste */
        }

        .btn {
            color: white; /* Muda a cor do texto dos botões para branco */
        }

        .btn-primary {
            background-color: #007bff; /* Cor do botão 'Cadastrar' */
        }

        .btn-secondary {
            background-color: #6c757d; /* Cor do botão 'Já tem conta?' */
        }

        .modal-content {
            background-color: black;
            color: white;
            border-radius: 10px;
            animation: fadeIn 0.5s ease-in-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        @media (max-width: 768px) {
            /* Fazendo os botões ficarem 100% de largura em telas menores */
            .d-flex {
                flex-direction: column;
            }
            .w-48 {
                width: 100%; /* Faz os botões ocuparem 100% da largura em telas pequenas */
            }
            body {
                background-image: url('images/logosunf.jpg'); /* Substitua pelo link ou caminho da sua imagem */
                background-size: 100%; /* Mantém o tamanho desejado da imagem */
                background-position: center center; /* Centraliza a imagem horizontal e verticalmente */
                background-repeat: no-repeat; /* Evita a repetição da imagem */
                background-attachment: fixed; /* Fixa a imagem ao fundo */
                min-height: 100vh; /* Garante que a altura mínima seja sempre o tamanho da tela */
                color: white; /* Muda a cor do texto para branco */
            }
        }
    </style>
</head>
<body>
    <div class="container d-flex justify-content-center align-items-center" style="min-height: 100vh;">
        <div class="col-12 col-md-4 form-container">
            <h3 class="text-center mb-4">Cadastro</h3>
            <form method="POST">
                <div class="mb-3">
                    <label for="nome" class="form-label">Nome:</label>
                    <input type="text" id="nome" name="nome" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="cpf" class="form-label">CPF:</label>
                    <input type="text" id="cpf" name="cpf" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">E-mail:</label>
                    <input type="email" id="email" name="email" class="form-control" maxlength="254" required>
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
                    <small class="form-text text-light">
                        Mínimo de 8 caracteres, com letra maiúscula, letra minúscula, número e caractere especial. Não use espaços.
                    </small>
                </div>
                <div class="mb-3">
                    <label for="matricula" class="form-label">Matrícula:</label>
                    <input type="text" id="matricula" name="matricula" class="form-control" required>
                </div>
                <button type="submit" name="cadastro" class="btn btn-primary w-100">Cadastrar</button>
            </form>

            <div class="text-center mt-3">
                <a href="login.php" class="btn btn-secondary w-100">Já tem conta? Faça login</a>
            </div>
        </div>
    </div>

    <!-- Modal de Erro -->
    <div class="modal fade" id="errorModal" tabindex="-1" aria-labelledby="errorModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="errorModalLabel">𝑴𝒆𝒏𝒔𝒂𝒈𝒆𝒎</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php echo isset($erro) ? $erro : ''; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal">𝑭𝒆𝒄𝒉𝒂𝒓</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Sucesso -->
    <div class="modal fade" id="successModal" tabindex="-1" aria-labelledby="successModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="successModalLabel">𝘚𝘶𝘤𝘦𝘴𝘴𝘰</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php echo isset($sucesso) ? $sucesso : ''; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-success" data-bs-dismiss="modal">𝑭𝒆𝒄𝒉𝒂𝒓</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        <?php if (isset($erro)) { ?>
            // Exibe o modal de erro
            var errorModal = new bootstrap.Modal(document.getElementById('errorModal'));
            errorModal.show();
        <?php } ?>

        <?php if (isset($sucesso)) { ?>
            // Exibe o modal de sucesso
            var successModal = new bootstrap.Modal(document.getElementById('successModal'));
            successModal.show();
        <?php } ?>
    </script>
</body>
</html>
