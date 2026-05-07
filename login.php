<?php

session_start();


$metodo = $_SESSION['metodo'] ?? 'retirada';


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['entrar'])) {
    $endereco = ($metodo === 'retirada')
        ? 'Retirada no Local'
        : trim($_POST['endereco'] ?? '');

    $_SESSION['cliente'] = [
        'nome'     => trim($_POST['nome']     ?? ''),
        'telefone' => trim($_POST['telefone'] ?? ''),
        'endereco' => $endereco,
    ];

    
    header('Location: cardapio.php#modal-carrinho');
    exit;
}


$cliente = $_SESSION['cliente'] ?? [];
$nome    = $cliente['nome']     ?? '';
$tel     = $cliente['telefone'] ?? '';
$end     = ($cliente['endereco'] ?? '') === 'Retirada no Local' ? '' : ($cliente['endereco'] ?? '');
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmar Dados – Água Limpa</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-page">

<div class="login-card">

    
    <div class="login-header">
        <div class="login-icon" aria-hidden="true">🍽️</div>
        <h1>Confirmar Dados</h1>
        <p>Restaurante Água Limpa</p>
        <span class="login-badge">
            <?php if ($metodo === 'retirada'): ?>
                <i class="fa-solid fa-store" aria-hidden="true"></i> Retirada no local
            <?php else: ?>
                <i class="fa-solid fa-motorcycle" aria-hidden="true"></i> Entrega a domicílio
            <?php endif; ?>
        </span>
    </div>

    
    <div class="login-body">
        <form method="post" novalidate>

            
            <div class="form-group">
                <label class="form-label" for="nome">
                    Nome Completo <span class="req">*</span>
                </label>
                <div class="input-wrap">
                    <i class="fa-solid fa-user input-icon" aria-hidden="true"></i>
                    <input class="form-input"
                           type="text"
                           id="nome"
                           name="nome"
                           value="<?= htmlspecialchars($nome) ?>"
                           placeholder="Seu nome completo"
                           required
                           autocomplete="name">
                </div>
            </div>

            
            <div class="form-group">
                <label class="form-label" for="telefone">
                    WhatsApp <span class="req">*</span>
                </label>
                <div class="input-wrap">
                    <i class="fa-brands fa-whatsapp input-icon" aria-hidden="true"></i>
                    <input class="form-input"
                           type="tel"
                           id="telefone"
                           name="telefone"
                           value="<?= htmlspecialchars($tel) ?>"
                           placeholder="(11) 99999-9999"
                           required
                           autocomplete="tel">
                </div>
            </div>

            
            <?php if ($metodo === 'entrega'): ?>
            <div class="form-group">
                <label class="form-label" for="endereco">
                    Endereço de Entrega <span class="req">*</span>
                </label>
                <div class="input-wrap">
                    <i class="fa-solid fa-map-marker-alt input-icon" aria-hidden="true"></i>
                    <input class="form-input"
                           type="text"
                           id="endereco"
                           name="endereco"
                           value="<?= htmlspecialchars($end) ?>"
                           placeholder="Rua, número e bairro"
                           required
                           autocomplete="street-address">
                </div>
            </div>
            <?php else: ?>
                <div class="alerta" role="note">
                    <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                    Você escolheu <strong>retirada no local</strong>. Endereço não necessário.
                </div>
            <?php endif; ?>

            <button type="submit" name="entrar" class="btn-submit" style="margin-top:10px">
                <i class="fa-solid fa-check-circle" aria-hidden="true"></i>
                Confirmar e Ver Carrinho
            </button>

        </form>

        <hr class="divider-linha">

        <div style="text-align:center">
            <a href="loginADM.php" class="link-sec">
                <i class="fa-solid fa-shield-alt" aria-hidden="true"></i>
                Área do Administrador
            </a>
        </div>
    </div>

</div>

<a href="cardapio.php" class="link-externo">
    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Voltar ao Cardápio
</a>

</body>
</html>