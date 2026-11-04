<?php
require_once __DIR__ . '/../../config/conexao.php';

class UserModel {
    public static function getAllUsers() {
        $db = getConnection();
        $stmt = $db->query('SELECT * FROM usuarios ORDER BY nome ASC');
        return $stmt->fetchAll();
    }

    public static function getDashboardData() {
        $db = getConnection();

        $data = [
            'alunos_cadastrados' => 0,
            'presencas_registradas' => 0,
            'cursos_oferecidos' => 0,
        ];

        $alunos = $db->query('SELECT COUNT(*) AS total FROM usuarios');
        $data['alunos_cadastrados'] = (int) $alunos->fetchColumn();

        $presencas = $db->query('SELECT COUNT(*) AS total FROM presencas');
        $data['presencas_registradas'] = (int) $presencas->fetchColumn();

        $cursos = $db->query('SELECT COUNT(DISTINCT curso) AS total FROM usuarios');
        $data['cursos_oferecidos'] = (int) $cursos->fetchColumn();

        return $data;
    }
}
