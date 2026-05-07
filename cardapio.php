<?php

session_start();
include 'dados.php';


if (!isset($_SESSION['carrinho'])) $_SESSION['carrinho'] = [];
if (!isset($_SESSION['cliente']))  $_SESSION['cliente']  = [];
if (!isset($_SESSION['metodo']))   $_SESSION['metodo']   = 'retirada';


if (isset($_GET['acao'])) {
    $acao  = $_GET['acao'];
    $chave = $_GET['chave'] ?? null;

    if ($chave && isset($_SESSION['carrinho'][$chave])) {
        if ($acao === 'mais') {
            $_SESSION['carrinho'][$chave]['qtd']++;
        }
        if ($acao === 'menos') {
            $_SESSION['carrinho'][$chave]['qtd']--;
            if ($_SESSION['carrinho'][$chave]['qtd'] <= 0)
                unset($_SESSION['carrinho'][$chave]);
        }
        if ($acao === 'remover') {
            unset($_SESSION['carrinho'][$chave]);
        }
    }
    header('Location: cardapio.php');
    exit;
}


if (isset($_POST['metodo'])) {
    $_SESSION['metodo'] = $_POST['metodo'];
    header('Location: cardapio.php');
    exit;
}


if (isset($_POST['salvar_cliente'])) {
    $_SESSION['cliente'] = [
        'nome'     => trim($_POST['nome']     ?? ''),
        'telefone' => trim($_POST['telefone'] ?? ''),
        'endereco' => trim($_POST['endereco'] ?? ''),
    ];
    header('Location: cardapio.php');
    exit;
}
if (isset($_GET['logout_perfil'])) {
    $_SESSION['cliente'] = [];
    header('Location: cardapio.php');
    exit;
}


$cliente    = $_SESSION['cliente'];
$temCliente = !empty($cliente['nome']) && !empty($cliente['telefone']);
$metodo     = $_SESSION['metodo'];


$subtotal = 0;
$totalQtd = 0;
foreach ($_SESSION['carrinho'] as $item) {
    $subtotal += ($item['preco'] ?? 0) * ($item['qtd'] ?? 0);
    $totalQtd += ($item['qtd']   ?? 0);
}
$taxaEntrega = ($metodo === 'entrega') ? $restaurante['taxa'] : 0;
$total       = $subtotal + $taxaEntrega;


$linkWhats = montarWhatsApp(
    $_SESSION['carrinho'], $cliente, $metodo, $total, $taxaEntrega, $restaurante
);


$podeFinalizarEntrega = !($metodo === 'entrega' && empty($cliente['endereco']));
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($restaurante['nome']) ?> – Cardápio</title>
    <meta name="description" content="Cardápio online do restaurante <?= htmlspecialchars($restaurante['nome']) ?>. Peça sua marmita e bebida pelo WhatsApp.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        
        .metodo-taxa {
            font-size: 11px;
            font-weight: 400;
            opacity: .85;
            display: block;
        }
    </style>
</head>
<body>


<header class="site-header">
    <div class="header-logo">
        🌿 Água <em>Limpa</em>
        <small><?= htmlspecialchars($restaurante['slogan']) ?></small>
    </div>

    <nav class="header-nav" aria-label="Ações do usuário">
        
        <a href="#modal-perfil" class="icon-btn" title="Meu perfil" aria-label="Abrir perfil">
            <i class="fa-solid fa-user" aria-hidden="true"></i>
            <?php if ($temCliente): ?>
                <span class="badge" style="background:#2E7D52" aria-label="Perfil preenchido">✓</span>
            <?php endif; ?>
        </a>

        
        <a href="#modal-carrinho" class="icon-btn" title="Carrinho" aria-label="Abrir carrinho">
            <i class="fa-solid fa-basket-shopping" aria-hidden="true"></i>
            <?php if ($totalQtd > 0): ?>
                <span class="badge" aria-label="<?= $totalQtd ?> itens no carrinho"><?= $totalQtd ?></span>
            <?php endif; ?>
        </a>
    </nav>
</header>


<section class="hero" aria-label="Boas-vindas">
    <h1 class="hero-titulo">Almoço feito com carinho</h1>
    <p class="hero-sub">Marmitas quentinhas e bebidas geladas, prontas pra você!</p>
</section>


<div class="metodo-bar" role="group" aria-label="Método de recebimento">
    <form method="post">
        <input type="hidden" name="metodo" value="retirada">
        <button type="submit" class="btn-metodo <?= $metodo === 'retirada' ? 'ativo' : '' ?>"
                aria-pressed="<?= $metodo === 'retirada' ? 'true' : 'false' ?>">
            <i class="fa-solid fa-store" aria-hidden="true"></i>
            <span>
                Retirada
                <small class="metodo-taxa">Grátis</small>
            </span>
        </button>
    </form>
    <form method="post">
        <input type="hidden" name="metodo" value="entrega">
        <button type="submit" class="btn-metodo <?= $metodo === 'entrega' ? 'ativo' : '' ?>"
                aria-pressed="<?= $metodo === 'entrega' ? 'true' : 'false' ?>">
            <i class="fa-solid fa-motorcycle" aria-hidden="true"></i>
            <span>
                Entrega
                <small class="metodo-taxa">+R$ <?= number_format($restaurante['taxa'], 2, ',', '.') ?></small>
            </span>
        </button>
    </form>
</div>


<main>
<?php foreach ($produtos as $cat => $itens): ?>

    <div class="sec-header">
        <h2 class="sec-titulo">
            <?= iconeCat($cat) ?> <?= ucfirst($cat) ?>
        </h2>
        <div class="sec-linha" aria-hidden="true"></div>
    </div>

    <div class="produto-grid" role="list" aria-label="Produtos de <?= $cat ?>">
    <?php foreach ($itens as $id => $p): ?>
        <a href="produto.php?cat=<?= urlencode($cat) ?>&id=<?= urlencode($id) ?>"
           class="produto-card"
           role="listitem"
           aria-label="<?= htmlspecialchars($p['nome']) ?>">

            <div class="card-img">
                <img src="<?= htmlspecialchars($p['img']) ?>"
                     alt="Foto de <?= htmlspecialchars($p['nome']) ?>"
                     loading="lazy">
                <span class="card-tag"><?= $cat === 'marmitas' ? 'Marmita' : 'Bebida' ?></span>
            </div>

            <div class="card-body">
                <div class="card-nome"><?= htmlspecialchars($p['nome']) ?></div>
                <div class="card-desc"><?= htmlspecialchars($p['descricao']) ?></div>
                <?php
                
                $precoExibir = is_array($p['preco']) ? reset($p['preco']) : $p['preco'];
                $multiPreco  = is_array($p['preco']) && count($p['preco']) > 1;
                ?>
                <div class="card-preco <?= $multiPreco ? 'range' : '' ?>">
                    <?= $multiPreco ? 'A partir de ' : '' ?>R$ <?= number_format($precoExibir, 2, ',', '.') ?>
                </div>
            </div>
        </a>
    <?php endforeach; ?>
    </div>

<?php endforeach; ?>
</main>


<div class="pb-fab"></div>


<?php if ($totalQtd > 0): ?>
<a href="#modal-carrinho"
   class="fab-carrinho visivel"
   aria-label="Ver carrinho com <?= $totalQtd ?> itens">
    <i class="fa-solid fa-basket-shopping" aria-hidden="true"></i>
    <span>
        <?= $totalQtd ?> <?= $totalQtd === 1 ? 'item' : 'itens' ?>
        &nbsp;·&nbsp;
        <strong>R$ <?= number_format($total, 2, ',', '.') ?></strong>
    </span>
</a>
<?php endif; ?>



<div class="overlay" id="modal-carrinho" role="dialog" aria-modal="true" aria-label="Carrinho de compras">
    <div class="modal">

        <div class="modal-header">
            <span class="modal-titulo">🛒 Carrinho</span>
            <a href="#" class="btn-modal-fechar" aria-label="Fechar carrinho">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </a>
        </div>

        <div class="modal-body">
        <?php if (empty($_SESSION['carrinho'])): ?>
            <div class="carrinho-vazio" aria-live="polite">
                <i class="fa-solid fa-basket-shopping" aria-hidden="true"></i>
                <p>Seu carrinho está vazio.<br>Escolha algo delicioso no cardápio!</p>
            </div>
        <?php else: ?>

            <?php foreach ($_SESSION['carrinho'] as $chave => $item): ?>
            <div class="item-carrinho">
                <?php if (!empty($item['img'])): ?>
                <img class="item-thumb"
                     src="<?= htmlspecialchars($item['img']) ?>"
                     alt="<?= htmlspecialchars($item['nome']) ?>">
                <?php endif; ?>

                <div class="item-info">
                    <div class="item-nome"><?= htmlspecialchars($item['nome']) ?></div>
                    <div class="item-detalhe">
                        <?php if (!empty($item['tamanho'])): ?>
                            <span>📦 <?= htmlspecialchars($item['tamanho']) ?></span>
                        <?php endif; ?>
                        <?php if (!empty($item['proteinas'])): ?>
                            <span>🥩 <?= htmlspecialchars(implode(', ', $item['proteinas'])) ?></span>
                        <?php endif; ?>
                        <?php if (!empty($item['obs'])): ?>
                            <span>📝 <?= htmlspecialchars($item['obs']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="item-ctrl">
                        <a class="ctrl-btn"
                           href="cardapio.php?acao=menos&chave=<?= urlencode($chave) ?>"
                           aria-label="Diminuir quantidade">
                            <i class="fa-solid fa-minus" style="font-size:10px" aria-hidden="true"></i>
                        </a>
                        <span class="ctrl-qtd" aria-label="Quantidade: <?= $item['qtd'] ?>">
                            <?= $item['qtd'] ?>
                        </span>
                        <a class="ctrl-btn"
                           href="cardapio.php?acao=mais&chave=<?= urlencode($chave) ?>"
                           aria-label="Aumentar quantidade">
                            <i class="fa-solid fa-plus" style="font-size:10px" aria-hidden="true"></i>
                        </a>
                        <a class="ctrl-btn remover"
                           href="cardapio.php?acao=remover&chave=<?= urlencode($chave) ?>"
                           aria-label="Remover item">
                            <i class="fa-solid fa-trash-can" style="font-size:11px" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>

                <div class="item-preco">
                    R$ <?= number_format($item['preco'] * $item['qtd'], 2, ',', '.') ?>
                </div>
            </div>
            <?php endforeach; ?>

            
            <div class="resumo">
                <div class="resumo-linha">
                    <span>Subtotal</span>
                    <span>R$ <?= number_format($subtotal, 2, ',', '.') ?></span>
                </div>
                <?php if ($taxaEntrega > 0): ?>
                <div class="resumo-linha">
                    <span>🛵 Taxa de entrega</span>
                    <span>R$ <?= number_format($taxaEntrega, 2, ',', '.') ?></span>
                </div>
                <?php endif; ?>
                <div class="resumo-linha total">
                    <span>Total</span>
                    <span>R$ <?= number_format($total, 2, ',', '.') ?></span>
                </div>
            </div>

        <?php endif; ?>
        </div>

        <?php if (!empty($_SESSION['carrinho'])): ?>
        <div class="modal-footer">
            <?php if (!$temCliente): ?>
                <div class="alerta">
                    <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                    Preencha seu perfil antes de finalizar o pedido.
                </div>
                <a href="#modal-perfil" class="btn btn-outline">
                    <i class="fa-solid fa-user" aria-hidden="true"></i> Preencher perfil
                </a>

            <?php elseif ($metodo === 'entrega' && empty($cliente['endereco'])): ?>
                <div class="alerta">
                    <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                    Adicione um endereço de entrega no seu perfil.
                </div>
                <a href="#modal-perfil" class="btn btn-outline">
                    <i class="fa-solid fa-location-dot" aria-hidden="true"></i> Adicionar endereço
                </a>

            <?php else: ?>
                <a class="btn btn-whats" href="<?= $linkWhats ?>" target="_blank" rel="noopener">
                    <i class="fa-brands fa-whatsapp" style="font-size:18px" aria-hidden="true"></i>
                    Finalizar pelo WhatsApp
                </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

    </div>
</div>



<div class="overlay" id="modal-perfil" role="dialog" aria-modal="true" aria-label="Meu perfil">
    <div class="modal">

        <div class="modal-header">
            <span class="modal-titulo">👤 Meu Perfil</span>
            <a href="#" class="btn-modal-fechar" aria-label="Fechar perfil">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </a>
        </div>

        <div class="modal-body">

            <?php if ($temCliente): ?>
            <!-- Dados salvos -->
            <div class="perfil-card" role="region" aria-label="Dados salvos">
                <p><strong><?= htmlspecialchars($cliente['nome']) ?></strong></p>
                <p>
                    <i class="fa-solid fa-phone" aria-hidden="true"></i>
                    <?= htmlspecialchars($cliente['telefone']) ?>
                </p>
                <?php if (!empty($cliente['endereco'])): ?>
                <p>
                    <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                    <?= htmlspecialchars($cliente['endereco']) ?>
                </p>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            
            <form method="post" novalidate>
                <div class="form-group">
                    <label class="form-label" for="campo-nome">
                        Nome <span class="req">*</span>
                    </label>
                    <div class="input-wrap">
                        <i class="fa-solid fa-user input-icon" aria-hidden="true"></i>
                        <input class="form-input"
                               type="text"
                               id="campo-nome"
                               name="nome"
                               placeholder="Seu nome completo"
                               value="<?= htmlspecialchars($cliente['nome'] ?? '') ?>"
                               required
                               autocomplete="name">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="campo-telefone">
                        Telefone / WhatsApp <span class="req">*</span>
                    </label>
                    <div class="input-wrap">
                        <i class="fa-solid fa-phone input-icon" aria-hidden="true"></i>
                        <input class="form-input"
                               type="tel"
                               id="campo-telefone"
                               name="telefone"
                               placeholder="(16) 997556053"
                               value="<?= htmlspecialchars($cliente['telefone'] ?? '') ?>"
                               required
                               autocomplete="tel">
                    </div>
                </div>

                
                <?php if ($metodo === 'entrega'): ?>
                <div class="form-group">
                    <label class="form-label" for="campo-endereco">
                        Endereço de entrega <span class="req">*</span>
                    </label>
                    <div class="input-wrap">
                        <i class="fa-solid fa-location-dot input-icon" aria-hidden="true"></i>
                        <input class="form-input"
                               type="text"
                               id="campo-endereco"
                               name="endereco"
                               placeholder="Rua, número, bairro"
                               value="<?= htmlspecialchars($cliente['endereco'] ?? '') ?>"
                               required
                               autocomplete="street-address">
                    </div>
                </div>
                <?php else: ?>
                    <input type="hidden" name="endereco" value="<?= htmlspecialchars($cliente['endereco'] ?? '') ?>">
                    <div class="alerta" role="note">
                        <i class="fa-solid fa-store" aria-hidden="true"></i>
                        Modo <strong>Retirada</strong>: endereço não é necessário.
                    </div>
                <?php endif; ?>

                <input type="hidden" name="salvar_cliente" value="1">
                <button type="submit" class="btn btn-primary" style="margin-top:6px">
                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Salvar dados
                </button>
            </form>

        </div>

        <?php if ($temCliente): ?>
        <div class="modal-footer">
            <a href="cardapio.php?logout_perfil=1"
               class="btn btn-outline btn-sm"
               style="width:auto"
               aria-label="Limpar dados do perfil">
                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> Limpar perfil
            </a>
        </div>
        <?php endif; ?>

    </div>
</div>

</body>
</html>