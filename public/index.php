<?php
session_start();

require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../app/controllers/HomeController.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: /login.php');
    exit;
}

try {
    $controller = new HomeController();
    $controller->index();
} catch (Throwable $e) {
    // Se der erro no controller, não deixa a página branca
    http_response_code(500);
    echo 'Não foi possível carregar o Dashboard no momento.';
}