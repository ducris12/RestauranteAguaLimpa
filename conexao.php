<?php
// ============================================================
//  CONEXÃO COM O BANCO DE DADOS – Água Limpa
//  Inclua este arquivo no topo de cada PHP que usar o banco:
//  require_once __DIR__ . '/conexao.php';
// ============================================================

$host    = '127.0.0.1';
$banco   = 'agua_limpa';
$usuario = 'root';
$senha   = '';
$charset = 'utf8mb4';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$banco;charset=$charset",
        $usuario,
        $senha,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    error_log('Erro de conexão: ' . $e->getMessage());
    die('Serviço temporariamente indisponível. Tente novamente em instantes.');
}