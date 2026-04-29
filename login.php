<?php
session_start();

$metodoEntrega = $_SESSION['metodo_entrega'] ?? 'entrega';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['entrar'])) {
    $_SESSION['cliente'] = [
        'nome'     => $_POST['nome'],
        'telefone' => $_POST['telefone'],
        'endereco' => ($metodoEntrega === 'retirada') ? 'Retirada no Local' : $_POST['endereco']
    ];
    header("Location: cardapio.php#modalCarrinho");
    exit;
}

$nomeAtual = '';
$telAtual  = '';
$endAtual  = '';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seus Dados – Água Limpa</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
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
            --shadow-lg: 0 12px 40px rgba(61,43,31,.22);
            --radius:  14px;
            --trans:   .25s cubic-bezier(.4,0,.2,1);
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }

        body {
            font-family: 'DM Sans', sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background:
                linear-gradient(rgba(20,8,4,.62), rgba(20,8,4,.62)),
                url('fundologin1.jpg') center/cover no-repeat fixed;
            padding: 24px 16px;
        }

        /* ── CARD ── */
        .card {
            background: var(--cream);
            border-radius: 24px;
            width: 100%;
            max-width: 420px;
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            animation: fadeUp .35s ease both;
        }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(28px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ── CARD HEADER ── */
        .card-header {
            background: var(--red);
            padding: 28px 28px 24px;
            text-align: center;
            position: relative;
        }
        .card-header-icon {
            width: 52px; height: 52px;
            background: rgba(255,255,255,.15);
            border-radius: 50%;
            border: 1.5px solid rgba(255,255,255,.3);
            display: flex; align-items: center; justify-content: center;
            font-size: 22px;
            margin: 0 auto 14px;
        }
        .card-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 1.4rem;
            color: #fff;
            margin-bottom: 6px;
        }
        .card-header p {
            font-size: .82rem;
            color: rgba(255,255,255,.65);
            letter-spacing: .3px;
        }

        /* Método badge */
        .metodo-badge {
            display: inline-flex; align-items: center; gap: 6px;
            margin-top: 14px;
            background: rgba(255,255,255,.12);
            border: 1px solid rgba(255,255,255,.2);
            color: rgba(255,255,255,.9);
            font-size: .78rem; font-weight: 600;
            padding: 5px 14px; border-radius: 50px;
        }
        .metodo-badge i { font-size: 12px; }

        /* ── CARD BODY ── */
        .card-body { padding: 28px; }

        .form-group { margin-bottom: 18px; }
        .form-label {
            display: block;
            font-size: .78rem; font-weight: 600;
            color: var(--brown-m);
            letter-spacing: .6px; text-transform: uppercase;
            margin-bottom: 7px;
        }
        .input-wrap { position: relative; }
        .input-icon {
            position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
            color: var(--brown-m); font-size: 14px; pointer-events: none;
        }
        .form-input {
            width: 100%;
            padding: 13px 14px 13px 40px;
            border: 1.5px solid var(--cream-d);
            border-radius: 10px;
            font-family: 'DM Sans', sans-serif;
            font-size: .95rem; color: var(--brown);
            background: var(--white);
            outline: none;
            transition: border-color var(--trans), box-shadow var(--trans);
        }
        .form-input:focus {
            border-color: var(--red);
            box-shadow: 0 0 0 3px rgba(122,20,20,.09);
        }
        .form-input::placeholder { color: #b0a090; }

        /* Aviso retirada */
        .aviso-retirada {
            background: #FFF8EC;
            border: 1px solid #E8C97B;
            color: #7A5500;
            border-radius: 10px;
            padding: 13px 15px;
            font-size: .85rem; font-weight: 500;
            display: flex; align-items: center; gap: 10px;
            margin-bottom: 18px;
        }
        .aviso-retirada i { color: var(--gold); flex-shrink: 0; }

        /* Submit */
        .btn-submit {
            width: 100%; padding: 15px;
            border: none; cursor: pointer;
            background: var(--red); color: #fff;
            font-family: 'DM Sans', sans-serif;
            font-weight: 700; font-size: .95rem;
            letter-spacing: .5px; text-transform: uppercase;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center; gap: 9px;
            box-shadow: 0 6px 20px rgba(122,20,20,.3);
            transition: background var(--trans), transform var(--trans), box-shadow var(--trans);
            margin-top: 4px;
        }
        .btn-submit:hover {
            background: var(--red-h);
            transform: translateY(-2px);
            box-shadow: 0 10px 28px rgba(122,20,20,.38);
        }
        .btn-submit:active { transform: translateY(0); }

        /* Divider */
        .divider {
            border: none;
            border-top: 1px solid var(--cream-d);
            margin: 22px 0 18px;
        }

        /* Link ADM */
        .card-footer {
            text-align: center;
        }
        .adm-link {
            display: inline-flex; align-items: center; gap: 6px;
            color: var(--brown-m); text-decoration: none;
            font-size: .85rem; font-weight: 500;
            transition: color var(--trans);
        }
        .adm-link:hover { color: var(--red); }

        /* Voltar */
        .voltar {
            display: flex; align-items: center; justify-content: center; gap: 7px;
            margin-top: 20px;
            color: rgba(255,255,255,.65);
            text-decoration: none;
            font-size: .85rem; font-weight: 500;
            transition: color var(--trans);
        }
        .voltar:hover { color: #fff; }
    </style>
</head>
<body>

<div class="card">
    <!-- HEADER -->
    <div class="card-header">
        <div class="card-header-icon">🍽️</div>
        <h1>Confirmar Dados</h1>
        <p>Restaurante Água Limpa</p>
        <span class="metodo-badge">
            <?php if ($metodoEntrega === 'retirada'): ?>
                <i class="fas fa-store"></i> Retirada no local
            <?php else: ?>
                <i class="fas fa-motorcycle"></i> Entrega a domicílio
            <?php endif; ?>
        </span>
    </div>

    <!-- BODY -->
    <div class="card-body">
        <form action="" method="POST">

            <div class="form-group">
                <label class="form-label">Nome Completo</label>
                <div class="input-wrap">
                    <i class="fas fa-user input-icon"></i>
                    <input class="form-input" type="text" name="nome"
                           value="<?= htmlspecialchars($nomeAtual) ?>"
                           placeholder="Seu nome completo" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">WhatsApp</label>
                <div class="input-wrap">
                    <i class="fab fa-whatsapp input-icon"></i>
                    <input class="form-input" type="tel" name="telefone"
                           value="<?= htmlspecialchars($telAtual) ?>"
                           placeholder="(17) 99999-9999" required>
                </div>
            </div>

            <?php if ($metodoEntrega === 'entrega'): ?>
                <div class="form-group">
                    <label class="form-label">Endereço de Entrega</label>
                    <div class="input-wrap">
                        <i class="fas fa-map-marker-alt input-icon"></i>
                        <input class="form-input" type="text" name="endereco"
                               value="<?= htmlspecialchars($endAtual !== 'Retirada no Local' ? $endAtual : '') ?>"
                               placeholder="Rua, número e bairro" required>
                    </div>
                </div>
            <?php else: ?>
                <div class="aviso-retirada">
                    <i class="fas fa-info-circle"></i>
                    Você escolheu <strong>retirada no local</strong>. Endereço não é necessário.
                </div>
            <?php endif; ?>

            <button type="submit" name="entrar" class="btn-submit">
                <i class="fas fa-check-circle"></i>
                Confirmar e Ir para o Pedido
            </button>
        </form>

        <!-- ── DIVISOR + LINK ADM ── -->
        <hr class="divider">

        <div class="card-footer">
            <a href="loginADM.php" class="adm-link">
                <i class="fas fa-shield-alt"></i> Área do Administrador
            </a>
        </div>
    </div>
</div>

<a href="cardapio.php" class="voltar">
    <i class="fas fa-arrow-left"></i> Voltar ao Cardápio
</a>

</body>
</html>