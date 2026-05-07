<?php
session_start();


if (isset($_GET['sair'])) {
    session_destroy();
    header('Location: loginADM.php');
    exit;
}


if (!empty($_SESSION['adm_logado'])) {
    header('Location: admin.php');
    exit;
}


$adm_email_correto = "gerencia@agualimpa.com"; // ← troque
$adm_senha_correta = "123456";                 // ← troque por senha segura

$erro = "";


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email_digitado = trim($_POST['email'] ?? '');
    $senha_digitada = $_POST['senha'] ?? '';

    if ($email_digitado === $adm_email_correto && $senha_digitada === $adm_senha_correta) {
        $_SESSION['adm_logado'] = true;
        $_SESSION['adm_email']  = $email_digitado;
        header('Location: admin.php');
        exit;
    } else {
        $erro = "E-mail ou senha incorretos.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Admin – Água Limpa</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-page">

<div class="login-card">
    <div class="login-header">
        <div class="login-icon">🔐</div>
        <h1>Painel de Gestão</h1>
        <p>Restaurante Água Limpa</p>
        <span class="login-badge">
            <i class="fas fa-shield-alt"></i>&nbsp; Acesso restrito
        </span>
    </div>

    <div class="login-body">
        <?php if ($erro): ?>
        <div class="msg-erro">
            <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($erro) ?>
        </div>
        <?php endif; ?>

        <form method="POST" novalidate>

            <div class="form-group">
                <label class="form-label" for="email">E-mail corporativo</label>
                <div class="input-wrap">
                    <i class="fas fa-envelope input-icon"></i>
                    <input class="form-input" type="email" id="email" name="email"
                           placeholder="gerencia@agualimpa.com"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                           required autocomplete="email" autofocus>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="senha">Senha de acesso</label>
                <div class="input-wrap">
                    <i class="fas fa-lock input-icon"></i>
                    <input class="form-input" type="password" id="senha" name="senha"
                           placeholder="••••••••" required autocomplete="current-password">
                </div>
            </div>

            <button type="submit" class="btn-submit">
                <i class="fas fa-sign-in-alt"></i> Entrar no sistema
            </button>

        </form>

        <hr class="divider-linha">

        <div style="text-align:center">
            <a href="login.php" class="link-sec">
                <i class="fa-solid fa-arrow-left"></i> Área do cliente
            </a>
        </div>
    </div>
</div>

<a href="cardapio.php" class="link-externo">
    <i class="fas fa-store"></i> Ir para o Cardápio
</a>

</body>
</html>