<?php
session_start();
include 'dados.php';

if (!isset($_SESSION['carrinho'])) {
    $_SESSION['carrinho'] = [];
}

// Usa produtos editados se existirem
if (isset($_SESSION['produtos_editados'])) {
    $produtos = $_SESSION['produtos_editados'];
}

$totalItens = 0;
foreach ($_SESSION['carrinho'] as $item) {
    $totalItens += $item['qtd'];
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurante Água Limpa</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
        :root {
            --vermelho:     #8B0000;
            --vermelho-vivo:#C0392B;
            --creme:        #FDF6E9;
            --creme-escuro: #F0E6D0;
            --marrom:       #3D1F0D;
            --dourado:      #C9922A;
            --verde:        #2D8A4E;
            --texto:        #2C1A0E;
            --cinza-suave:  #888;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--creme);
            color: var(--texto);
            padding-bottom: 110px;
        }

        /* ── HEADER ── */
        header {
            background: var(--marrom);
            padding: 0 20px;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 12px rgba(0,0,0,0.35);
            display: flex;
            align-items: center;
            justify-content: space-between;
            min-height: 70px;
        }

        .header-brand {
            display: flex;
            flex-direction: column;
        }

        .header-brand .nome {
            font-family: 'Playfair Display', serif;
            font-size: 1.4rem;
            color: var(--dourado);
            line-height: 1.1;
            letter-spacing: .5px;
        }

        .header-brand .sub {
            font-size: 0.7rem;
            color: rgba(255,255,255,0.5);
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-top: 2px;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        /* ── HERO BANNER ── */
        .hero {
            background: linear-gradient(135deg, var(--vermelho) 0%, var(--marrom) 100%);
            padding: 36px 24px 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.04'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }

        .hero h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            color: white;
            position: relative;
            line-height: 1.2;
        }

        .hero p {
            color: rgba(255,255,255,0.65);
            font-size: 0.85rem;
            margin-top: 8px;
            position: relative;
        }

        /* ── ABAS DE CATEGORIA ── */
        .abas {
            display: flex;
            overflow-x: auto;
            gap: 0;
            background: var(--marrom);
            padding: 0 16px;
            scrollbar-width: none;
        }

        .abas::-webkit-scrollbar { display: none; }

        .aba {
            padding: 12px 20px;
            font-size: 0.82rem;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: rgba(255,255,255,0.5);
            text-decoration: none;
            white-space: nowrap;
            border-bottom: 3px solid transparent;
            transition: all .2s;
        }

        .aba.ativa, .aba:hover {
            color: var(--dourado);
            border-bottom-color: var(--dourado);
        }

        /* ── SEÇÃO ── */
        .secao {
            padding: 24px 16px 8px;
        }

        .secao-titulo {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 16px;
        }

        .secao-titulo h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem;
            color: var(--vermelho);
        }

        .secao-titulo::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--creme-escuro);
        }

        /* ── GRID ── */
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(155px, 1fr));
            gap: 14px;
        }

        /* ── CARD PRODUTO ── */
        .card {
            background: white;
            border-radius: 14px;
            overflow: hidden;
            text-decoration: none;
            color: var(--texto);
            box-shadow: 0 2px 10px rgba(0,0,0,0.07);
            transition: transform .2s, box-shadow .2s;
            display: flex;
            flex-direction: column;
            border: 1px solid rgba(0,0,0,0.06);
        }

        .card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.13);
        }

        .card-img-wrap {
            position: relative;
            overflow: hidden;
        }

        .card img {
            width: 100%;
            height: 120px;
            object-fit: cover;
            display: block;
            transition: transform .35s;
        }

        .card:hover img {
            transform: scale(1.06);
        }

        .card-info {
            padding: 10px 12px 14px;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .card-nome {
            font-size: 0.88rem;
            font-weight: 600;
            line-height: 1.3;
            color: var(--texto);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            min-height: 2.3em;
        }

        .card-preco {
            font-size: 1rem;
            font-weight: 700;
            color: var(--verde);
            font-family: 'Playfair Display', serif;
        }

        /* ── BOTÃO FLUTUANTE ── */
        .btn-carrinho {
            position: fixed;
            bottom: 22px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--vermelho);
            color: white;
            padding: 15px 30px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.95rem;
            box-shadow: 0 6px 20px rgba(139,0,0,0.45);
            display: flex;
            align-items: center;
            gap: 12px;
            white-space: nowrap;
            letter-spacing: .3px;
            animation: floatIn .4s ease;
        }

        @keyframes floatIn {
            from { opacity: 0; transform: translateX(-50%) translateY(20px); }
            to   { opacity: 1; transform: translateX(-50%) translateY(0); }
        }

        .badge {
            background: white;
            color: var(--vermelho);
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            font-weight: 800;
        }

        /* ── FOOTER ── */
        footer {
            text-align: center;
            padding: 24px 16px;
            font-size: 0.75rem;
            color: var(--cinza-suave);
            border-top: 1px solid var(--creme-escuro);
        }

        @media (max-width: 360px) {
            .grid { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>

<!-- HEADER -->
<header>
    <div class="header-brand">
        <span class="nome">Água Limpa</span>
        <span class="sub">Restaurante</span>
    </div>
    <div class="header-right">
        <i class="fas fa-clock" style="color:rgba(255,255,255,0.4); font-size:.85rem;"></i>
        <span style="color:rgba(255,255,255,0.5); font-size:.78rem;">Seg–Sáb 11h–22h</span>
    </div>
</header>

<!-- ABAS -->
<nav class="abas">
    <?php foreach ($produtos as $categoria => $itens): ?>
        <a href="#<?= $categoria ?>" class="aba">
            <?= ($categoria === 'marmitas') ? '🍲 Marmitas' : '🥤 Bebidas' ?>
        </a>
    <?php endforeach; ?>
</nav>

<!-- HERO -->
<div class="hero">
    <h2>Feito com carinho,<br>servido com sabor.</h2>
    <p>Escolha seus pratos e monte seu pedido</p>
</div>

<!-- SEÇÕES DE PRODUTOS -->
<?php foreach ($produtos as $categoria => $itens): ?>
    <div class="secao" id="<?= $categoria ?>">
        <div class="secao-titulo">
            <h2><?= ($categoria === 'marmitas') ? '🍲 Marmitas' : '🥤 Bebidas' ?></h2>
        </div>
        <div class="grid">
            <?php foreach ($itens as $id => $p): ?>
                <a href="detalhe.php?cat=<?= $categoria ?>&id=<?= $id ?>" class="card">
                    <div class="card-img-wrap">
                        <img src="<?= $p['img'] ?>" alt="<?= htmlspecialchars($p['nome']) ?>">
                    </div>
                    <div class="card-info">
                        <span class="card-nome"><?= htmlspecialchars($p['nome']) ?></span>
                        <span class="card-preco">R$ <?= number_format($p['preco'], 2, ',', '.') ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
<?php endforeach; ?>

<footer>
    © <?= date('Y') ?> Restaurante Água Limpa · Todos os direitos reservados
</footer>

<!-- BOTÃO FLUTUANTE -->
<?php if ($totalItens > 0): ?>
    <a href="carrinho.php" class="btn-carrinho">
        <i class="fas fa-shopping-bag"></i>
        Ver meu pedido
        <span class="badge"><?= $totalItens ?></span>
    </a>
<?php endif; ?>

</body>
</html>