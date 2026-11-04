<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/conexao.php';

function responder($status, $mensagem) {
    http_response_code($status);
    echo json_encode(['success' => $status < 400, 'message' => $mensagem]);
    exit;
}

$dados = json_decode(file_get_contents('php://input'), true);
if (!is_array($dados)) {
    responder(400, 'Os dados enviados não são um JSON válido.');
}

$campos = ['nome', 'cpf', 'endereco', 'matricula', 'curso', 'estabelecimento'];
$valores = [];
foreach ($campos as $campo) {
    if (!isset($dados[$campo]) || !is_string($dados[$campo]) || trim($dados[$campo]) === '') {
        responder(422, 'Preencha todos os campos corretamente.');
    }

    $valores[$campo] = trim($dados[$campo]);
}

try {
    $pdo = getConnection();
    $stmt = $pdo->prepare(
        'SELECT cpf, matricula FROM usuarios WHERE cpf = :cpf OR matricula = :matricula LIMIT 1'
    );
    $stmt->execute([
        ':cpf' => $valores['cpf'],
        ':matricula' => $valores['matricula'],
    ]);
    $existente = $stmt->fetch();

    if ($existente) {
        $mensagem = $existente['cpf'] === $valores['cpf']
            ? 'CPF já cadastrado.'
            : 'Matrícula já cadastrada.';
        responder(409, $mensagem);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO usuarios (nome, cpf, endereco, matricula, curso, estabelecimento)
         VALUES (:nome, :cpf, :endereco, :matricula, :curso, :estabelecimento)'
    );
    $stmt->execute([
        ':nome' => $valores['nome'],
        ':cpf' => $valores['cpf'],
        ':endereco' => $valores['endereco'],
        ':matricula' => $valores['matricula'],
        ':curso' => $valores['curso'],
        ':estabelecimento' => $valores['estabelecimento'],
    ]);

    responder(201, 'Usuário cadastrado com sucesso!');
} catch (Throwable $e) {
    error_log('Falha ao salvar aluno: ' . $e->getMessage());
    responder(500, 'Não foi possível salvar o cadastro. Verifique a configuração do banco de dados.');
}
