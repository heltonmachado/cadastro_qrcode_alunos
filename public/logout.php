<?php
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header('Location: /login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $tokenValido = is_string($token)
        && isset($_SESSION['logout_csrf_token'])
        && hash_equals($_SESSION['logout_csrf_token'], $token);

    if (!$tokenValido) {
        http_response_code(403);
        $erro = 'A confirmação expirou. Volte à página anterior e tente novamente.';
    } else {
        $_SESSION = [];
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite'] ?? 'Lax',
        ]);
        session_destroy();

        header('Location: /login.php');
        exit;
    }
} else {
    $_SESSION['logout_csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Confirmar saída</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@100;300;400;500;700;900&display=swap" rel="stylesheet">
    <!-- MESMO CSS DO LOGIN -->
    <link rel="stylesheet" href="/css/login.css">
</head>
<body class="pagina-dashboard">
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
                    <li class="nav-item"><a class="nav-link" href="/gerador_qrcode.php">Cadastro</a></li>
                    <li class="nav-item"><a class="nav-link" href="/alunos.php">Alunos</a></li>
                    <li class="nav-item"><a class="nav-link" href="/leitor.php">Leitor QR Code</a></li>
                    <li class="nav-item"><a class="nav-link active" aria-current="page" href="/logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="container py-5">
        <?php if (isset($erro)): ?>
            <div class="form-container text-center">
                <div class="alert alert-danger" role="alert">
                    <?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?>
                </div>
                <a class="btn btn-primary" href="/index.php">Voltar ao sistema</a>
            </div>
        <?php else: ?>
            <div class="modal fade" id="confirmarSaida" tabindex="-1" aria-labelledby="confirmarSaidaLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h1 class="modal-title fs-5" id="confirmarSaidaLabel">Confirmar saída</h1>
                        </div>
                        <div class="modal-body">
                            Tem certeza de que deseja sair do sistema?
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" id="cancelarSaida">Cancelar</button>
                            <form method="POST" class="m-0">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['logout_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit" class="btn btn-danger">Sim, sair</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
            <script>
                const modalSaida = new bootstrap.Modal(document.getElementById('confirmarSaida'), {
                    backdrop: 'static',
                    keyboard: false
                });
                modalSaida.show();

                document.getElementById('cancelarSaida').addEventListener('click', function () {
                    if (window.history.length > 1) {
                        window.history.back();
                    } else {
                        window.location.href = '/index.php';
                    }
                });
            </script>
        <?php endif; ?>
    </main>
</body>
</html>