<?php

session_start();
include 'dados.php';


if (!isset($_SESSION['carrinho'])) $_SESSION['carrinho'] = [];
if (!isset($_SESSION['cliente']))  $_SESSION['cliente']  = [];
if (!isset($_SESSION['metodo']))   $_SESSION['metodo']   = 'retirada';


$cat = $_GET['cat'] ?? '';
$id  = $_GET['id']  ?? '';

if (!isset($produtos[$cat][$id])) {
    header('Location: cardapio.php');
    exit;
}

$p      = $produtos[$cat][$id];
$metodo = $_SESSION['metodo'];


if (is_array($p['preco'])) {
    $tamanhoFixo  = array_key_first($p['preco']);
    $precoInicial = reset($p['preco']);
} else {
    $tamanhoFixo  = '';
    $precoInicial = $p['preco'];
}

$cfgTamanho     = $tamanhos[$tamanhoFixo] ?? ['max_proteinas' => 1, 'salada' => false];
$maxProtInicial = $cfgTamanho['max_proteinas'];
$temSalada      = $cfgTamanho['salada'];


if (isset($_POST['adicionar'])) {
    $qtd      = max(1, (int)($_POST['qtd'] ?? 1));
    $obs      = trim($_POST['obs'] ?? '');
    $escolhas = $_POST['proteinas'] ?? [];


    $escolhas = array_slice(array_values($escolhas), 0, $maxProtInicial);

    
    $chave = $id . '_' . $tamanhoFixo . '_' . md5(implode('|', $escolhas) . '|' . $obs);

    if (isset($_SESSION['carrinho'][$chave])) {
        $_SESSION['carrinho'][$chave]['qtd'] += $qtd;
    } else {
        $_SESSION['carrinho'][$chave] = [
            'nome'      => $p['nome'],
            'img'       => $p['img'],
            'tamanho'   => $tamanhoFixo,
            'proteinas' => $escolhas,
            'obs'       => $obs,
            'preco'     => $precoInicial,
            'qtd'       => $qtd,
        ];
    }

    header('Location: cardapio.php');
    exit;
}


$totalQtd = 0;
foreach ($_SESSION['carrinho'] as $i) $totalQtd += $i['qtd'];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($p['nome']) ?> – <?= htmlspecialchars($restaurante['nome']) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .aviso-proteina {
            background: #FFF8EC;
            border: 1px solid #E8C97B;
            border-radius: var(--radius-sm);
            padding: 10px 13px;
            font-size: 12px;
            color: #7A5500;
            margin-top: 12px;
            display: none;
        }
        .aviso-proteina.visivel { display: block; }

        .pagina-container {
            max-width: 560px;
            margin: 0 auto;
            padding: 0 16px;
        }
        @media (min-width: 560px) {
            .pagina-container { padding: 0 24px; }
        }

        /* Badge informativo do tamanho */
        .tamanho-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #F0F7F4;
            border: 1px solid #C3DDD1;
            border-radius: var(--radius-sm);
            padding: 10px 14px;
            font-size: 13px;
            color: #2E7D52;
            font-weight: 500;
            margin-top: 4px;
        }
        .tamanho-badge i { font-size: 15px; }
    </style>
</head>
<body>


<header class="site-header">
    <a href="cardapio.php" class="btn-voltar" aria-label="Voltar ao cardápio">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
    </a>

    <h1 class="header-titulo"><?= htmlspecialchars($p['nome']) ?></h1>

    <a href="cardapio.php#modal-carrinho" class="icon-btn" title="Ver carrinho" aria-label="Ver carrinho">
        <i class="fa-solid fa-basket-shopping" aria-hidden="true"></i>
        <?php if ($totalQtd > 0): ?>
            <span class="badge" aria-label="<?= $totalQtd ?> itens"><?= $totalQtd ?></span>
        <?php endif; ?>
    </a>
</header>


<div class="produto-hero-wrap">
    <img class="produto-hero-img"
         src="<?= htmlspecialchars($p['img']) ?>"
         alt="Foto de <?= htmlspecialchars($p['nome']) ?>">
</div>


<form method="post" id="form-produto">
<input type="hidden" name="adicionar" value="1">

<div class="pagina-container">

    
    <div class="produto-info-card">
        <h2 class="produto-nome"><?= htmlspecialchars($p['nome']) ?></h2>
        <p class="produto-desc"><?= htmlspecialchars($p['descricao']) ?></p>
    </div>

    <?php if ($p['tipo'] === 'marmita'): ?>

    <div class="secao">
        <div class="secao-titulo">📦 Tamanho</div>
        <div class="tamanho-badge">
            <i class="fa-solid fa-box-open" aria-hidden="true"></i>
            <?= htmlspecialchars($tamanhoFixo) ?> —
            <?php if ($tamanhoFixo === 'Família'): ?>
                2 a <?= $maxProtInicial ?> proteínas + salada
            <?php else: ?>
                <?= $maxProtInicial ?> proteína<?= $maxProtInicial > 1 ? 's' : '' ?>
            <?php endif; ?>
        </div>
        <input type="hidden" name="tamanho" value="<?= htmlspecialchars($tamanhoFixo) ?>">
    </div>

    
    <div class="secao" role="group" aria-labelledby="titulo-proteinas">
        <div class="secao-titulo" id="titulo-proteinas">
            🥩 Escolha a(s) proteína(s)
            <span class="secao-sub">
                até <span id="num-max"><?= $maxProtInicial ?></span>
            </span>
        </div>
        <div class="proteinas-grid">
        <?php foreach ($proteinas as $prot): ?>
            <div class="proteina-card">
                <input type="checkbox"
                       name="proteinas[]"
                       id="prot-<?= md5($prot) ?>"
                       value="<?= htmlspecialchars($prot) ?>">
                <label class="proteina-label" for="prot-<?= md5($prot) ?>">
                    <span class="check-icon" aria-hidden="true">
                        <i class="fa-solid fa-check"></i>
                    </span>
                    <?= htmlspecialchars($prot) ?>
                </label>
            </div>
        <?php endforeach; ?>
        </div>
        <div class="aviso-proteina" id="aviso-proteina" role="alert" aria-live="polite">
            ⚠️ Limite de proteínas atingido para este tamanho.
        </div>
    </div>

    <?php else: ?>
        <input type="hidden" name="tamanho" value="">
    <?php endif; ?>

    
    <div class="secao">
        <div class="secao-titulo">🔢 Quantidade</div>
        <div class="qtd-ctrl" role="group" aria-label="Controle de quantidade">
            <button type="button"
                    class="qtd-btn"
                    id="btn-menos"
                    aria-label="Diminuir quantidade">
                <i class="fa-solid fa-minus" style="font-size:13px" aria-hidden="true"></i>
            </button>
            <span class="qtd-num" id="qtd-display" aria-live="polite" aria-atomic="true">1</span>
            <button type="button"
                    class="qtd-btn"
                    id="btn-mais"
                    aria-label="Aumentar quantidade">
                <i class="fa-solid fa-plus" style="font-size:13px" aria-hidden="true"></i>
            </button>
            <input type="hidden" name="qtd" id="qtd-input" value="1">
        </div>
    </div>

    
    <div class="secao">
        <div class="secao-titulo">
            📝 Observações
            <span class="secao-sub">opcional</span>
        </div>
        <textarea class="form-textarea"
                  name="obs"
                  rows="3"
                  placeholder="Ex: sem cebola, ponto da carne bem passado, sem sal…"
                  aria-label="Observações sobre o pedido"
                  maxlength="300"></textarea>
    </div>

</div>

<div class="pb-cta"></div>


<div class="produto-cta" role="complementary" aria-label="Adicionar ao carrinho">
    <div class="cta-preco-wrap">
        <div class="cta-preco-label">Total</div>
        <div class="cta-preco-valor" id="preco-display">
            R$ <?= number_format($precoInicial, 2, ',', '.') ?>
        </div>
    </div>
    <button type="submit" class="btn-add-cart" id="btn-add">
        <i class="fa-solid fa-basket-shopping" aria-hidden="true"></i>
        Adicionar ao carrinho
    </button>
</div>

</form>

<script>
const ehMarmita  = <?= $p['tipo'] === 'marmita' ? 'true' : 'false' ?>;
let qtd          = 1;
let maxProteinas = <?= $maxProtInicial ?>;
let precoAtual   = <?= $precoInicial ?>;


document.getElementById('btn-menos').addEventListener('click', function () {
    if (qtd > 1) { qtd--; atualizarQtd(); }
});
document.getElementById('btn-mais').addEventListener('click', function () {
    qtd++;
    atualizarQtd();
});

function atualizarQtd() {
    document.getElementById('qtd-display').textContent = qtd;
    document.getElementById('qtd-input').value         = qtd;
    atualizarPreco();
}


function aplicarLimiteProteinas() {
    if (!ehMarmita) return;

    var checks   = document.querySelectorAll('input[name="proteinas[]"]');
    var marcados = document.querySelectorAll('input[name="proteinas[]"]:checked').length;
    var aviso    = document.getElementById('aviso-proteina');

    checks.forEach(function (cb) {
        cb.disabled = (!cb.checked && marcados >= maxProteinas);
    });

    if (aviso) aviso.classList.toggle('visivel', marcados >= maxProteinas);
}

if (ehMarmita) {
    document.querySelectorAll('input[name="proteinas[]"]').forEach(function (cb) {
        cb.addEventListener('change', aplicarLimiteProteinas);
    });
}


function atualizarPreco() {
    var total = precoAtual * qtd;
    document.getElementById('preco-display').textContent =
        'R$ ' + total.toFixed(2).replace('.', ',');
}

aplicarLimiteProteinas();
</script>

</body>
</html>