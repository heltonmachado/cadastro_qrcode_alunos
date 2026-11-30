<?php
// Usa DB_* se existir, senão usa MYSQL_* do Docker, senão fallback para Docker local
define('DB_HOST', getenv('DB_HOST') ?: getenv('MYSQL_HOST') ?: 'mysql');
define('DB_NAME', getenv('DB_NAME') ?: getenv('MYSQL_DATABASE') ?: 'sistema_cadastro_qrcode');
define('DB_USER', getenv('DB_USER') ?: getenv('MYSQL_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: getenv('MYSQL_ROOT_PASSWORD') ?: getenv('MYSQL_PASSWORD') ?: 'root');

function getConnection() {
    try {
        $conn = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
        return $conn;
    } catch (PDOException $e) {
        throw new RuntimeException('Erro ao conectar ao banco de dados: ' . $e->getMessage());
    }
}
