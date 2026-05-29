<?php
session_start();
require_once __DIR__ . '/conexao.php';

// ==============================
// SE JÁ ESTIVER LOGADO
// ==============================
if (!empty($_SESSION['adm_logado'])) {
    header('Location: admin.php');
    exit;
}

$erro = "";

// ==============================
// PROCESSA LOGIN
// ==============================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email_digitado = trim($_POST['email'] ?? '');
    $senha_digitada = $_POST['senha'] ?? '';

    // Busca o admin no banco pelo e-mail
    $stmt = $pdo->prepare("SELECT * FROM administradores WHERE email = ? AND ativo = 1");
    $stmt->execute([$email_digitado]);
    $adm = $stmt->fetch();

    if ($adm && password_verify($senha_digitada, $adm['senha_hash'])) {
        // Atualiza o último login
        $pdo->prepare("UPDATE administradores SET ultimo_login = NOW() WHERE id = ?")
            ->execute([$adm['id']]);

        $_SESSION['adm_logado'] = true;
        $_SESSION['adm_id']     = $adm['id'];
        $_SESSION['adm_nome']   = $adm['nome'];
        $_SESSION['adm_email']  = $adm['email'];

        header('Location: admin.php');
        exit;

    } else {
        $erro = "E-mail ou senha incorretos.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Área do Administrador – Água Limpa</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-page">

<div class="login-card">

    <div class="login-header">
        <div class="login-icon" aria-hidden="true">🛡️</div>
        <h1>Área do Administrador</h1>
        <p>Restaurante Água Limpa</p>
        <span class="login-badge">
            <i class="fa-solid fa-shield-alt" aria-hidden="true"></i>
            Acesso restrito
        </span>
    </div>

    <div class="login-body">

        <?php if ($erro): ?>
            <div class="alerta alerta-erro" role="alert" style="margin-bottom:18px">
                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                <?= htmlspecialchars($erro) ?>
            </div>
        <?php endif; ?>

        <form method="POST" novalidate>

            <div class="form-group">
                <label class="form-label" for="email">
                    E-mail <span class="req">*</span>
                </label>
                <div class="input-wrap">
                    <i class="fa-solid fa-envelope input-icon" aria-hidden="true"></i>
                    <input class="form-input"
                           type="email"
                           id="email"
                           name="email"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                           placeholder="gerencia@agualimpa.com"
                           required
                           autocomplete="email">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="senha">
                    Senha <span class="req">*</span>
                </label>
                <div class="input-wrap">
                    <i class="fa-solid fa-lock input-icon" aria-hidden="true"></i>
                    <input class="form-input"
                           type="password"
                           id="senha"
                           name="senha"
                           placeholder="••••••••"
                           required
                           autocomplete="current-password">
                </div>
            </div>

            <button type="submit" class="btn-submit" style="margin-top:10px">
                <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                Entrar no Painel
            </button>

        </form>

        <hr class="divider-linha">

        <div style="text-align:center">
            <a href="login.php" class="link-sec">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                Voltar ao Login do Cliente
            </a>
        </div>

    </div>
</div>

<a href="cardapio.php" class="link-externo">
    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Voltar ao Cardápio
</a>

</body>
</html>