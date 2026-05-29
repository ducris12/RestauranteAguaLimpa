<?php
require_once __DIR__ . '/conexao.php';

$senha = '123456';
$hash  = password_hash($senha, PASSWORD_DEFAULT);

$pdo->prepare("UPDATE administradores SET senha_hash = ? WHERE email = ?")
    ->execute([$hash, 'gerencia@agualimpa.com']);

echo "✅ Senha atualizada com sucesso!<br>";
echo "E-mail: gerencia@agualimpa.com<br>";
echo "Senha: 123456";