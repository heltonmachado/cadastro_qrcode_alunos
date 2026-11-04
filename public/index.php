<?php
session_start();

require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../app/controllers/HomeController.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: /public/login.php');
    exit;
}

$controller = new HomeController();
$controller->index();