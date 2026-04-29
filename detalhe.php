<?php
session_start();
include 'dados.php';

$cat = $_GET['cat'] ?? '';
$id = $_GET['id'] ?? '';
$p = $produtos[$cat][$id] ?? null;

if (!$p) { 
    header("Location: cardapio.php"); 
    exit; 
}

$edit_key = $_GET['editar'] ?? null;
$valores_edit = null;

if ($edit_key && isset($_SESSION['carrinho'][$edit_key])) {
    $valores_edit = $_SESSION['carrinho'][$edit_key];
}

$limiteProteinas = 0;
if ($cat === 'marmitas') {
    $limiteProteinas = 1; 
    if (stripos($p['nome'], 'Média') !== false) {
        $limiteProteinas = 2;
    } elseif (stripos($p['nome'], 'Grande') !== false) {
        $limiteProteinas = 3;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['adicionar'])) {
    $qtd = (int)$_POST['qtd'];
    $obs = $_POST['observacao'] ?? '';
    
    $proteinasEscolhidas = $_POST['proteinas'] ?? [];
    $textoProteinas = !empty($proteinasEscolhidas) ? implode(", ", $proteinasEscolhidas) : "";
    
    if (!isset($_SESSION['carrinho'])) {
        $_SESSION['carrinho'] = [];
    }

    if (!empty($_POST['chave_edicao'])) {
        unset($_SESSION['carrinho'][$_POST['chave_edicao']]);
    }

    $item_chave = $id . "_" . md5($textoProteinas . $obs);

    $_SESSION['carrinho'][$item_chave] = [
        'id_original' => $id,
        'categoria'   => $cat,
        'nome'         => $p['nome'],
        'preco'        => $p['preco'],
        'qtd'          => $qtd,
        'proteina'     => $textoProteinas,
        'obs'          => $obs
    ];

    header("Location: cardapio.php"); 
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($p['nome']) ?> – Água Limpa</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ── TOKENS (idênticos ao cardapio.php) ── */
        :root {
            --cream:   #FAF6EE;
            --cream-d: #F0E8D8;
            --brown:   #3D2B1F;
            --brown-m: #6B4535;
            --red:     #7A1414;
            --red-h:   #961A1A;
            --green:   #2E7D52;
            --gold:    #C4922A;
            --white:   #FFFFFF;
            --shadow:  0 4px 24px rgba(61,43,31,.10);
            --shadow-lg: 0 12px 40px rgba(61,43,31,.18);
            --radius:  14px;
            --trans:   .25s cubic-bezier(.4,0,.2,1);
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--cream);
            color: var(--brown);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ── HEADER ── */
        header {
            background: var(--red);
            position: sticky; top: 0; z-index: 200;
            box-shadow: 0 2px 20px rgba(0,0,0,.25);
        }
        .header-inner {
            max-width: 600px; margin: auto;
            display: flex; align-items: center;
            padding: 16px 20px; gap: 14px;
        }
        .back-btn {
            width: 38px; height: 38px;
            background: rgba(255,255,255,.15);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            color: #fff; text-decoration: none; font-size: 15px;
            border: 1px solid rgba(255,255,255,.25);
            transition: background var(--trans);
            flex-shrink: 0;
        }
        .back-btn:hover { background: rgba(255,255,255,.25); }
        .header-label {
            display: flex; flex-direction: column;
        }
        .header-label span {
            font-size: .7rem; color: rgba(255,255,255,.6);
            letter-spacing: 1.5px; text-transform: uppercase;
        }
        .header-label strong {
            font-family: 'Playfair Display', serif;
            font-size: 1rem; color: #fff;
            white-space: nowrap; overflow: hidden;
            text-overflow: ellipsis; max-width: 260px;
        }

        /* ── HERO IMAGE ── */
        .product-hero {
            width: 100%; max-width: 600px;
            margin: 0 auto;
            position: relative;
            overflow: hidden;
        }
        .product-hero img {
            width: 100%; height: 260px;
            object-fit: cover;
            display: block;
        }
        .hero-overlay {
            position: absolute; inset: 0;
            background: linear-gradient(to top, rgba(61,43,31,.55) 0%, transparent 55%);
        }
        .hero-price {
            position: absolute; bottom: 18px; right: 18px;
            background: var(--green); color: #fff;
            font-family: 'DM Sans', sans-serif;
            font-weight: 700; font-size: 1.4rem;
            padding: 8px 18px; border-radius: 50px;
            box-shadow: 0 4px 16px rgba(0,0,0,.25);
        }
        .hero-cat-badge {
            position: absolute; top: 16px; left: 16px;
            background: var(--red); color: #fff;
            font-size: .7rem; font-weight: 700;
            letter-spacing: 1px; text-transform: uppercase;
            padding: 5px 12px; border-radius: 6px;
        }

        /* ── MAIN CONTENT ── */
        .main {
            max-width: 600px; width: 100%;
            margin: 0 auto;
            padding: 24px 20px 40px;
            flex: 1;
        }

        .product-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.75rem; color: var(--brown);
            margin-bottom: 12px; line-height: 1.2;
        }

        /* Descrição / acompanhamentos */
        .descricao {
            background: var(--white);
            border-radius: var(--radius);
            padding: 14px 16px;
            margin-bottom: 24px;
            border-left: 4px solid var(--gold);
            font-size: .9rem; color: var(--brown-m);
            box-shadow: var(--shadow);
            display: flex; gap: 10px; align-items: flex-start;
        }
        .descricao i { color: var(--gold); margin-top: 2px; flex-shrink: 0; }

        /* Info alert (limite proteínas) */
        .info-alert {
            background: #FFF8EC;
            border: 1px solid #E8C97B;
            color: #7A5500;
            border-radius: 10px;
            padding: 12px 15px;
            font-size: .85rem; font-weight: 500;
            display: flex; align-items: center; gap: 9px;
            margin-bottom: 20px;
        }
        .info-alert i { color: var(--gold); }

        /* ── FORM SECTIONS ── */
        .form-section {
            background: var(--white);
            border-radius: var(--radius);
            border: 1px solid rgba(61,43,31,.08);
            box-shadow: var(--shadow);
            overflow: hidden;
            margin-bottom: 14px;
        }
        .form-section-header {
            padding: 14px 18px;
            border-bottom: 1px solid var(--cream-d);
            display: flex; align-items: center; gap: 10px;
        }
        .form-section-icon {
            width: 30px; height: 30px;
            background: var(--cream-d);
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: 13px; color: var(--red);
        }
        .form-section-title {
            font-size: .85rem; font-weight: 600;
            letter-spacing: .4px; text-transform: uppercase; color: var(--brown-m);
        }
        .form-section-body { padding: 16px 18px; }

        /* Proteína selects */
        .proteina-row {
            display: flex; align-items: center; gap: 12px;
            margin-bottom: 12px;
        }
        .proteina-row:last-child { margin-bottom: 0; }
        .proteina-num {
            background: var(--red); color: #fff;
            width: 26px; height: 26px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: .75rem; font-weight: 700; flex-shrink: 0;
        }

        /* Inputs */
        .form-select, .form-input, .form-textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1.5px solid var(--cream-d);
            border-radius: 10px;
            font-family: 'DM Sans', sans-serif;
            font-size: .95rem; color: var(--brown);
            background: var(--cream);
            outline: none;
            transition: border-color var(--trans), box-shadow var(--trans);
            appearance: none;
        }
        .form-select { background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%236B4535' d='M6 8L1 3h10z'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 14px center; padding-right: 36px; }
        .form-select:focus, .form-input:focus, .form-textarea:focus {
            border-color: var(--red);
            box-shadow: 0 0 0 3px rgba(122,20,20,.08);
            background: var(--white);
        }
        .form-textarea { resize: none; height: 88px; }

        /* Qty stepper */
        .qty-stepper {
            display: flex; align-items: center; gap: 0;
            border: 1.5px solid var(--cream-d);
            border-radius: 10px; overflow: hidden;
            background: var(--cream);
        }
        .qty-btn {
            width: 46px; height: 46px;
            background: none; border: none; cursor: pointer;
            color: var(--red); font-size: 18px; font-weight: 700;
            display: flex; align-items: center; justify-content: center;
            transition: background var(--trans);
            flex-shrink: 0;
        }
        .qty-btn:hover { background: var(--cream-d); }
        .qty-input {
            flex: 1; text-align: center;
            border: none; border-left: 1.5px solid var(--cream-d); border-right: 1.5px solid var(--cream-d);
            background: var(--white);
            font-family: 'DM Sans', sans-serif;
            font-size: 1rem; font-weight: 600; color: var(--brown);
            padding: 0; height: 46px;
            outline: none;
        }
        /* hide number arrows */
        .qty-input::-webkit-outer-spin-button,
        .qty-input::-webkit-inner-spin-button { -webkit-appearance: none; }
        .qty-input[type=number] { -moz-appearance: textfield; }

        /* ── SUBMIT ── */
        .btn-add {
            width: 100%; padding: 17px;
            border: none; cursor: pointer;
            background: var(--red); color: #fff;
            font-family: 'DM Sans', sans-serif;
            font-weight: 700; font-size: 1rem;
            letter-spacing: .5px; text-transform: uppercase;
            border-radius: var(--radius);
            display: flex; align-items: center; justify-content: center; gap: 10px;
            transition: background var(--trans), transform var(--trans), box-shadow var(--trans);
            box-shadow: 0 6px 20px rgba(122,20,20,.3);
            margin-top: 6px;
        }
        .btn-add:hover {
            background: var(--red-h);
            transform: translateY(-2px);
            box-shadow: 0 10px 28px rgba(122,20,20,.38);
        }
        .btn-add:active { transform: translateY(0); }

        /* ── FOOTER BACK LINK ── */
        .voltar-link {
            display: flex; align-items: center; justify-content: center; gap: 7px;
            margin-top: 22px; text-decoration: none;
            color: var(--brown-m); font-size: .88rem; font-weight: 500;
            transition: color var(--trans);
        }
        .voltar-link:hover { color: var(--red); }

        @media (min-width: 600px) {
            .product-hero img { height: 320px; }
        }
    </style>
</head>
<body>

<!-- HEADER -->
<header>
    <div class="header-inner">
        <a href="cardapio.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
        <div class="header-label">
            <span>Restaurante Água Limpa</span>
            <strong><?= htmlspecialchars($p['nome']) ?></strong>
        </div>
    </div>
</header>

<!-- IMAGEM DO PRODUTO -->
<div class="product-hero">
    <img src="<?= $p['img'] ?>" alt="<?= htmlspecialchars($p['nome']) ?>">
    <div class="hero-overlay"></div>
    <span class="hero-cat-badge"><?= $cat === 'marmitas' ? '🍲 Marmita' : '🥤 Bebida' ?></span>
    <span class="hero-price">R$ <?= number_format($p['preco'], 2, ',', '.') ?></span>
</div>

<!-- CONTEÚDO PRINCIPAL -->
<div class="main">

    <h1 class="product-title"><?= htmlspecialchars($p['nome']) ?></h1>

    <?php if (!empty($p['descricao'])): ?>
    <div class="descricao">
        <i class="fas fa-utensils"></i>
        <span><strong>Acompanha:</strong> <?= $p['descricao'] ?></span>
    </div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="chave_edicao" value="<?= htmlspecialchars($edit_key ?? '') ?>">

        <!-- PROTEÍNAS -->
        <?php if ($cat === 'marmitas'): ?>
            <div class="info-alert">
                <i class="fas fa-info-circle"></i>
                Escolha até <strong>&nbsp;<?= $limiteProteinas ?>&nbsp;</strong> proteína<?= $limiteProteinas > 1 ? 's' : '' ?> para esta marmita.
            </div>

            <div class="form-section">
                <div class="form-section-header">
                    <div class="form-section-icon"><i class="fas fa-drumstick-bite"></i></div>
                    <span class="form-section-title">Proteínas</span>
                </div>
                <div class="form-section-body">
                    <?php 
                    $proteinas_ja_escolhidas = $valores_edit ? explode(", ", $valores_edit['proteina']) : [];
                    $opcoes = ["Frango Grelhado", "Iscas de Carne", "Omelete", "Filé de Peixe", "Carne Moída"];
                    for ($i = 0; $i < $limiteProteinas; $i++):
                        $selecionada = $proteinas_ja_escolhidas[$i] ?? '';
                    ?>
                        <div class="proteina-row">
                            <div class="proteina-num"><?= $i + 1 ?></div>
                            <select name="proteinas[]" class="form-select" required>
                                <option value="" disabled <?= empty($selecionada) ? 'selected' : '' ?>>Escolha uma opção…</option>
                                <?php foreach ($opcoes as $opt): ?>
                                    <option value="<?= $opt ?>" <?= $selecionada === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- QUANTIDADE -->
        <div class="form-section">
            <div class="form-section-header">
                <div class="form-section-icon"><i class="fas fa-hashtag"></i></div>
                <span class="form-section-title">Quantidade</span>
            </div>
            <div class="form-section-body">
                <div class="qty-stepper">
                    <button type="button" class="qty-btn" onclick="changeQty(-1)"><i class="fas fa-minus"></i></button>
                    <input type="number" name="qtd" id="qtyInput" class="qty-input" value="<?= $valores_edit['qtd'] ?? 1 ?>" min="1">
                    <button type="button" class="qty-btn" onclick="changeQty(1)"><i class="fas fa-plus"></i></button>
                </div>
            </div>
        </div>

        <!-- OBSERVAÇÕES -->
        <?php if ($cat !== 'bebidas'): ?>
        <div class="form-section">
            <div class="form-section-header">
                <div class="form-section-icon"><i class="fas fa-comment-alt"></i></div>
                <span class="form-section-title">Observações</span>
            </div>
            <div class="form-section-body">
                <textarea name="observacao" class="form-textarea" placeholder="Ex: Sem cebola, feijão separado…"><?= htmlspecialchars($valores_edit['obs'] ?? '') ?></textarea>
            </div>
        </div>
        <?php endif; ?>

        <button type="submit" name="adicionar" class="btn-add">
            <?php if ($edit_key): ?>
                <i class="fas fa-sync-alt"></i> Atualizar Pedido
            <?php else: ?>
                <i class="fas fa-cart-plus"></i> Adicionar ao Pedido
            <?php endif; ?>
        </button>
    </form>

    <a href="cardapio.php" class="voltar-link">
        <i class="fas fa-arrow-left"></i> Voltar ao Cardápio
    </a>
</div>

<script>
function changeQty(delta) {
    const input = document.getElementById('qtyInput');
    const val = parseInt(input.value) || 1;
    const next = val + delta;
    if (next >= 1) input.value = next;
}
</script>

</body>
</html>