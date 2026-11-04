<?php
header('Content-Type: application/json; charset=utf-8');
session_start();

function responder($status, $mensagem) {
    http_response_code($status);
    echo json_encode(['success' => $status >= 200 && $status < 300, 'message' => $mensagem]);
    exit;
}

if (!isset($_SESSION['usuario_id'])) {
    responder(401, 'Faça login para registrar presença.');
}

require_once __DIR__ . '/../../config/conexao.php';

$request = json_decode(file_get_contents('php://input'), true);
$qrCodeData = is_array($request) ? ($request['qrCodeData'] ?? null) : null;

if (is_array($qrCodeData)) {
    $cpf = $qrCodeData['cpf'] ?? '';
    $matricula = $qrCodeData['matricula'] ?? '';
} elseif (is_string($qrCodeData)) {
    $camposQrCode = explode(';', $qrCodeData);
    $cpf = $camposQrCode[1] ?? '';
    $matricula = $camposQrCode[3] ?? '';
} else {
    responder(400, 'QR Code inválido ou não informado.');
}

if (!is_string($cpf) || !is_string($matricula) || trim($cpf) === '' || trim($matricula) === '') {
    responder(400, 'O QR Code não contém CPF e matrícula válidos.');
}

$cpf = preg_replace('/\D/', '', $cpf);
$matricula = trim($matricula);
if (strlen($cpf) !== 11) {
    responder(400, 'O QR Code não contém um CPF válido.');
}

try {
    $pdo = getConnection();
    $pdo->beginTransaction();

    $alunoStmt = $pdo->prepare(
        "SELECT id, nome, curso FROM usuarios
         WHERE matricula = ?
           AND REPLACE(REPLACE(REPLACE(cpf, '.', ''), '-', ''), ' ', '') = ?
         LIMIT 1
         FOR UPDATE"
    );
    $alunoStmt->execute([$matricula, $cpf]);
    $aluno = $alunoStmt->fetch();

    if (!$aluno) {
        $pdo->rollBack();
        responder(404, 'Aluno não encontrado. Verifique se o QR Code pertence a um aluno cadastrado.');
    }

    $dataPresenca = date('Y-m-d');
    $presencaStmt = $pdo->prepare(
        'SELECT id FROM presencas WHERE aluno_id = ? AND data = ? AND presente = 1 LIMIT 1'
    );
    $presencaStmt->execute([$aluno['id'], $dataPresenca]);

    if ($presencaStmt->fetch()) {
        $pdo->rollBack();
        responder(409, 'Presença já registrada para este aluno hoje.');
    }

    $insertStmt = $pdo->prepare(
        'INSERT INTO presencas (aluno_id, data, presente) VALUES (?, ?, 1)'
    );
    $insertStmt->execute([$aluno['id'], $dataPresenca]);
    $pdo->commit();

    responder(201, 'Presença registrada com sucesso para ' . $aluno['nome'] . '.');
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Falha ao registrar presença: ' . $e->getMessage());
    responder(500, 'Não foi possível registrar a presença. Tente novamente.');
}
