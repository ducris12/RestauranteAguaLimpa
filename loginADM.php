<?php
session_start();

// ── CONFIGURAÇÃO DE ACESSO ──────────────────────────────────────
// Defina aqui o e-mail e a senha do administrador
$adm_email_correto = "gerencia@agualimpa.com";
$adm_senha_correta = "123456"; // Altere para uma senha segura

$erro = "";

// ── PROCESSAR LOGIN ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email_digitado = $_POST['email'] ?? '';
    $senha_digitada = $_POST['senha'] ?? '';

    if ($email_digitado === $adm_email_correto && $senha_digitada === $adm_senha_correta) {
        // Login com sucesso
        $_SESSION['adm_logado'] = true;
        $_SESSION['adm_email']  = $email_digitado;
        
        header("Location: admin.php"); // Redireciona para o painel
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
            --shadow-lg: 0 12px 40px rgba(61,43,31,.22);
            --radius:  14px;
            --trans:   .25s cubic-bezier(.4,0,.2,1);
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'DM Sans', sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background:
                linear-gradient(rgba(20,8,4,.72), rgba(20,8,4,.72)),
                url('fundologin1.jpg') center/cover no-repeat fixed;
            padding: 24px 16px;
        }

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

        .card-header {
            background: var(--red);
            padding: 28px 28px 24px;
            text-align: center;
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
        }

        .restricted-badge {
            display: inline-flex; align-items: center; gap: 6px;
            margin-top: 14px;
            background: rgba(255,255,255,.12);
            border: 1px solid rgba(255,255,255,.2);
            color: rgba(255,255,255,.9);
            font-size: .75rem; font-weight: 600;
            padding: 5px 14px; border-radius: 50px;
            letter-spacing: .5px;
        }

        .card-body { padding: 28px; }

        /* Erro */
        .msg-erro {
            background: #fecaca;
            color: #991b1b;
            padding: 10px;
            border-radius: 8px;
            font-size: 0.85rem;
            margin-bottom: 18px;
            text-align: center;
            font-weight: 600;
            border: 1px solid #f87171;
        }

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

        .toggle-senha {
            position: absolute; right: 14px; top: 50%; transform: translateY(-50%);
            color: var(--brown-m); font-size: 14px;
            cursor: pointer; background: none; border: none; padding: 0;
        }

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
            transition: all var(--trans);
            margin-top: 4px;
        }

        .btn-submit:hover {
            background: var(--red-h);
            transform: translateY(-2px);
            box-shadow: 0 10px 28px rgba(122,20,20,.38);
        }

        .divider { border: none; border-top: 1px solid var(--cream-d); margin: 22px 0 18px; }

        .card-footer { text-align: center; }
        .voltar-link {
            display: inline-flex; align-items: center; gap: 6px;
            color: var(--brown-m); text-decoration: none;
            font-size: .85rem; font-weight: 500;
        }

        .voltar-externo {
            display: flex; align-items: center; justify-content: center; gap: 7px;
            margin-top: 20px; color: rgba(255,255,255,.6);
            text-decoration: none; font-size: .85rem;
        }
    </style>
</head>
<body>

<div class="card">
    <div class="card-header">
        <div class="card-header-icon">🔐</div>
        <h1>Painel de Gestão</h1>
        <p>Restaurante Água Limpa</p>
        <span class="restricted-badge">
            <i class="fas fa-shield-alt"></i> Acesso restrito
        </span>
    </div>

    <div class="card-body">
        <?php if ($erro): ?>
            <div class="msg-erro"><?= $erro ?></div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="form-group">
                <label class="form-label">E-mail Corporativo</label>
                <div class="input-wrap">
                    <i class="fas fa-envelope input-icon"></i>
                    <input class="form-input" type="email" name="email" 
                           placeholder="gerencia@agualimpa.com" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Senha de Acesso</label>
                <div class="input-wrap">
                    <i class="fas fa-lock input-icon"></i>
                    <input class="form-input" type="password" id="senha" name="senha" 
                           placeholder="••••••••" required>
                    <button type="button" class="toggle-senha" onclick="toggleSenha()">
                        <i class="fas fa-eye" id="icone-olho"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-submit">
                <i class="fas fa-sign-in-alt"></i> Entrar no Sistema
            </button>
        </form>

        <hr class="divider">

        <div class="card-footer">
            <a href="login.php" class="voltar-link">
                <i class="fas fa-arrow-left"></i> Área do Cliente
            </a>
        </div>
    </div>
</div>

<a href="cardapio.php" class="voltar-externo">
    <i class="fas fa-store"></i> Ir para o Cardápio
</a>

<script>
function toggleSenha() {
    const input = document.getElementById('senha');
    const icone = document.getElementById('icone-olho');
    if (input.type === 'password') {
        input.type = 'text';
        icone.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icone.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>

</body>
</html>