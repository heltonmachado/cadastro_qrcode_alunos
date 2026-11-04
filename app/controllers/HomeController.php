<?php
require_once __DIR__ . '/../models/UserModel.php';

class HomeController {
    public function index() {
        $dados = UserModel::getDashboardData();
        include __DIR__ . '/../views/home.php';
    }
}
