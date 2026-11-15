<?php
session_start();

// Verifica se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: /login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Gerador de QR Code</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@100;300;400;500;700;900&display=swap" rel="stylesheet" />
    <!-- CSS SEPARADO - MESMO DO LOGIN -->
    <link rel="stylesheet" href="/css/login.css" />
    <script src="/js/home.js" defer></script>
</head>

<body class="pagina-dashboard">
    <!-- Barra de navegação -->
    <nav class="navbar navbar-expand-lg navbar-eap">
        <div class="container d-flex justify-content-between align-items-center">
            <a class="navbar-brand m-0" href="/index.php">
                <img src="/images/EAPLOGO.png" alt="Logo EAP">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse flex-grow-0" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="/index.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link active" aria-current="page" href="/gerador_qrcode.php">Cadastro</a></li>
                    <li class="nav-item"><a class="nav-link" href="/alunos.php">Alunos</a></li>
                    <li class="nav-item"><a class="nav-link" href="/leitor.php">Leitor QR Code</a></li>
                    <li class="nav-item"><a class="nav-link" href="/logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container d-flex justify-content-center align-items-start py-4">
        <div class="col-12 col-md-5 form-container">
            <header id="qr-header" class="text-center mb-4">
                <h3>Gerador de QR Code</h3>
                <p class="mb-0 text-white-50">Preencha os campos abaixo para gerar seu QR Code.</p>
            </header>

            <!-- Formulário para entrada de dados -->
            <form id="formGerador">
                <div class="mb-2">
                    <label for="nome" class="form-label required">Nome:</label>
                    <input type="text" id="nome" name="nome" class="form-control" placeholder="Digite seu nome" required />
                </div>

                <div class="mb-2">
                    <label for="cpf" class="form-label required">CPF:</label>
                    <input type="text" id="cpf" name="cpf" class="form-control" placeholder="000.000.000-00" inputmode="numeric" autocomplete="off" maxlength="14" aria-describedby="cpf-ajuda" required />
                    <small id="cpf-ajuda" class="form-text">Digite os 11 números do CPF.</small>
                </div>

                <div class="mb-2">
                    <label for="endereco" class="form-label required">Endereço:</label>
                    <input type="text" id="endereco" name="endereco" class="form-control" placeholder="Digite seu endereço" required />
                </div>

                <div class="mb-2">
                    <label for="matricula" class="form-label required">Matrícula:</label>
                    <input type="text" id="matricula" name="matricula" class="form-control" placeholder="Digite sua matrícula" required />
                </div>

                <div class="mb-2">
                    <label for="curso" class="form-label required">Curso:</label>
                    <input type="text" id="curso" name="curso" class="form-control" placeholder="Digite seu curso" required />
                </div>

                <div class="mb-2">
                    <label for="estabelecimento" class="form-label required">Estabelecimento:</label>
                    <input type="text" id="estabelecimento" name="estabelecimento" class="form-control" placeholder="Digite o nome do estabelecimento" required />
                </div>

                <button class="btn btn-primary mt-3 w-100" type="submit" id="send-form">Enviar Formulário</button>
            </form>
        </div>
    </div>

    <!-- Modal para exibir o QR Code -->
    <div class="modal fade" id="qrModal" tabindex="-1" aria-labelledby="qrModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="qrModalLabel">QR Code Gerado com Sucesso!</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    <img id="qr-img" src="" alt="QR Code" class="img-fluid" />
                    <p id="qr-text" class="mt-3"></p>
                    <a id="download-link" class="btn btn-primary mt-3" download="qrcode.png">Baixar QR Code</a>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/qrcode/build/qrcode.min.js"></script>
    <script src="/js/gerador.js"></script>
    <script>
        // Máscara do CPF igual a do login, caso o gerador.js não tenha
        const campoCpfGerador = document.getElementById('cpf');
        if (campoCpfGerador) {
            campoCpfGerador.addEventListener('input', function () {
                let v = this.value.replace(/\D/g, '').slice(0, 11);
                if (v.length > 9) v = v.replace(/(\d{3})(\d{3})(\d{3})(\d{1,2})/, '$1.$2.$3-$4');
                else if (v.length > 6) v = v.replace(/(\d{3})(\d{3})(\d{1,3})/, '$1.$2.$3');
                else if (v.length > 3) v = v.replace(/(\d{3})(\d{1,3})/, '$1.$2');
                this.value = v;
            });
        }
    </script>
</body>
</html>