<?php
$dados = $dados ?? [
    'alunos_cadastrados' => 0,
    'presencas_registradas' => 0,
    'cursos_oferecidos' => 0,
];
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dashboard - Home</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@100;300;400;500;700;900&display=swap" rel="stylesheet">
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
                    <li class="nav-item"><a class="nav-link active" aria-current="page" href="/index.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="/gerador_qrcode.php">Cadastro</a></li>
                    <li class="nav-item"><a class="nav-link" href="/alunos.php">Alunos</a></li>
                    <li class="nav-item"><a class="nav-link" href="/leitor.php">Leitor QR Code</a></li>
                    <li class="nav-item"><a class="nav-link" href="/logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="form-container mb-4">
            <h3 class="m-0">Olá, <?= htmlspecialchars($_SESSION['nome_usuario'] ?? 'Administrador', ENT_QUOTES, 'UTF-8') ?>!</h3>
            <p class="mb-0 mt-1 text-white-50">Bem-vindo ao Dashboard do Sistema EAP.</p>
        </div>

        <div class="row g-3">
            <div class="col-12 col-md-4">
                <div class="card-eap h-100">
                    <i class="bi bi-people fs-3"></i>
                    <h5 class="mt-2">Alunos Cadastrados</h5>
                    <p class="stat-number"><?= htmlspecialchars((string) $dados['alunos_cadastrados'], ENT_QUOTES, 'UTF-8') ?></p>
                    <a href="/alunos.php" class="btn btn-primary w-100 mt-auto">Ver Alunos</a>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="card-eap h-100">
                    <i class="bi bi-check-circle fs-3"></i>
                    <h5 class="mt-2">Presenças Registradas</h5>
                    <p class="stat-number"><?= htmlspecialchars((string) $dados['presencas_registradas'], ENT_QUOTES, 'UTF-8') ?></p>
                    <a href="/leitor.php" class="btn btn-primary w-100 mt-auto">Abrir Leitor</a>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="card-eap h-100">
                    <i class="bi bi-book fs-3"></i>
                    <h5 class="mt-2">Cursos Oferecidos</h5>
                    <p class="stat-number"><?= htmlspecialchars((string) $dados['cursos_oferecidos'], ENT_QUOTES, 'UTF-8') ?></p>
                    <a href="/alunos.php" class="btn btn-primary w-100 mt-auto">Ver Cursos</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>