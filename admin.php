<?php

session_start();

if (empty($_SESSION['adm_logado'])) {
    header('Location: loginADM.php');
    exit;
}

define('DADOS_JSON', __DIR__ . '/dados_cardapio.json');


function carregarDados(): array {
    if (file_exists(DADOS_JSON)) {
        $d = json_decode(file_get_contents(DADOS_JSON), true);
        if (is_array($d)) return $d;
    }
    
    include __DIR__ . '/dados.php';
    return [
        'restaurante' => $restaurante,
        'produtos'    => $produtos,
        'proteinas'   => $proteinas,
        'tamanhos'    => $tamanhos,
    ];
}

function salvarDados(array $d): bool {
    return file_put_contents(
        DADOS_JSON,
        json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
    ) !== false;
}

function slugify(string $s): string {
    $s = mb_strtolower(trim($s));
    $s = strtr($s, [
        'á'=>'a','à'=>'a','ã'=>'a','â'=>'a','é'=>'e','ê'=>'e',
        'í'=>'i','ó'=>'o','õ'=>'o','ô'=>'o','ú'=>'u','ç'=>'c',
    ]);
    return trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-');
}


$dados = carregarDados();
$msg   = '';
$erro  = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = trim($_POST['acao'] ?? '');

    
    if ($acao === 'salvar_config') {
        $dados['restaurante']['whatsapp'] = preg_replace('/\D/', '', $_POST['whatsapp'] ?? '');
        $dados['restaurante']['taxa']     = (float) str_replace(',', '.', $_POST['taxa'] ?? '0');
        $dados['restaurante']['slogan']   = trim($_POST['slogan'] ?? '');
        salvarDados($dados);
        $msg = 'Configurações salvas!';
    }

    
    if ($acao === 'salvar_proteinas') {
        $lista = array_values(array_unique(array_filter(
            array_map('trim', $_POST['proteinas'] ?? [])
        )));
        if (empty($lista)) {
            $erro = 'A lista de proteínas não pode ficar vazia.';
        } else {
            $dados['proteinas'] = $lista;
            salvarDados($dados);
            $msg = 'Proteínas atualizadas!';
        }
    }

  
    if ($acao === 'nova_marmita') {
        $nome  = trim($_POST['nome']      ?? '');
        $desc  = trim($_POST['descricao'] ?? '');
        $img   = trim($_POST['img']       ?? '');
        $tam   = trim($_POST['tamanho']   ?? '');
        $preco = (float) str_replace(',', '.', $_POST['preco'] ?? '0');

        if (!$nome || !$tam || $preco <= 0) {
            $erro = 'Preencha nome, tamanho e preço da marmita.';
        } else {
            $chave = slugify($nome);
            $base  = $chave; $n = 1;
            while (isset($dados['produtos']['marmitas'][$chave]))
                $chave = $base . '-' . $n++;

            $dados['produtos']['marmitas'][$chave] = [
                'nome'      => $nome,
                'descricao' => $desc,
                'preco'     => [$tam => $preco],
                'img'       => $img ?: 'https://images.unsplash.com/photo-1547592180-85f173990554?w=600&q=80',
                'tipo'      => 'marmita',
            ];
            salvarDados($dados);
            $msg = "Marmita \"$nome\" adicionada!";
        }
    }

    
    if ($acao === 'editar_marmita') {
        $chaveOrig = trim($_POST['chave_orig'] ?? '');
        $nome      = trim($_POST['nome']       ?? '');
        $desc      = trim($_POST['descricao']  ?? '');
        $img       = trim($_POST['img']        ?? '');
        $tam       = trim($_POST['tamanho']    ?? '');
        $preco     = (float) str_replace(',', '.', $_POST['preco'] ?? '0');

        if (!$chaveOrig || !$nome || !$tam || $preco <= 0) {
            $erro = 'Preencha todos os campos obrigatórios.';
        } elseif (!isset($dados['produtos']['marmitas'][$chaveOrig])) {
            $erro = 'Marmita não encontrada.';
        } else {
            $dados['produtos']['marmitas'][$chaveOrig] = [
                'nome'      => $nome,
                'descricao' => $desc,
                'preco'     => [$tam => $preco],
                'img'       => $img,
                'tipo'      => 'marmita',
            ];
            salvarDados($dados);
            $msg = "Marmita \"$nome\" atualizada!";
        }
    }

    
    if ($acao === 'remover_marmita') {
        $chave = trim($_POST['chave'] ?? '');
        if (isset($dados['produtos']['marmitas'][$chave])) {
            $nome = $dados['produtos']['marmitas'][$chave]['nome'];
            unset($dados['produtos']['marmitas'][$chave]);
            salvarDados($dados);
            $msg = "\"$nome\" removida do cardápio.";
        }
    }

   
    if ($acao === 'nova_bebida') {
        $nome  = trim($_POST['nome']      ?? '');
        $desc  = trim($_POST['descricao'] ?? '');
        $img   = trim($_POST['img']       ?? '');
        $preco = (float) str_replace(',', '.', $_POST['preco'] ?? '0');

        if (!$nome || $preco <= 0) {
            $erro = 'Preencha nome e preço da bebida.';
        } else {
            $chave = slugify($nome);
            $base  = $chave; $n = 1;
            while (isset($dados['produtos']['bebidas'][$chave]))
                $chave = $base . '-' . $n++;

            $dados['produtos']['bebidas'][$chave] = [
                'nome'      => $nome,
                'descricao' => $desc,
                'preco'     => $preco,
                'img'       => $img ?: 'https://images.unsplash.com/photo-1548839140-29a749e1cf4d?w=600&q=80',
                'tipo'      => 'bebida',
            ];
            salvarDados($dados);
            $msg = "Bebida \"$nome\" adicionada!";
        }
    }

    
    if ($acao === 'editar_bebida') {
        $chave = trim($_POST['chave_orig'] ?? '');
        $nome  = trim($_POST['nome']       ?? '');
        $desc  = trim($_POST['descricao']  ?? '');
        $img   = trim($_POST['img']        ?? '');
        $preco = (float) str_replace(',', '.', $_POST['preco'] ?? '0');

        if (!$chave || !$nome || $preco <= 0) {
            $erro = 'Preencha todos os campos obrigatórios.';
        } elseif (!isset($dados['produtos']['bebidas'][$chave])) {
            $erro = 'Bebida não encontrada.';
        } else {
            $dados['produtos']['bebidas'][$chave] = [
                'nome'      => $nome,
                'descricao' => $desc,
                'preco'     => $preco,
                'img'       => $img,
                'tipo'      => 'bebida',
            ];
            salvarDados($dados);
            $msg = "Bebida \"$nome\" atualizada!";
        }
    }

    if ($acao === 'remover_bebida') {
        $chave = trim($_POST['chave'] ?? '');
        if (isset($dados['produtos']['bebidas'][$chave])) {
            $nome = $dados['produtos']['bebidas'][$chave]['nome'];
            unset($dados['produtos']['bebidas'][$chave]);
            salvarDados($dados);
            $msg = "\"$nome\" removida do cardápio.";
        }
    }

   
    $dados = carregarDados();
}


$restaurante = $dados['restaurante'] ?? [];
$marmitas    = $dados['produtos']['marmitas'] ?? [];
$bebidas     = $dados['produtos']['bebidas']  ?? [];
$proteinas   = $dados['proteinas'] ?? [];
$tamanhos    = $dados['tamanhos']  ?? [];


$aba     = $_GET['aba']    ?? 'marmitas';
$editKey = $_GET['editar'] ?? '';     // "marmitas|chave" ou "bebidas|chave"
$novaCat = $_GET['novo']   ?? '';     // "marmita" ou "bebida"

// Helpers locais
function tamanhoMarmita(array $p): string { return is_array($p['preco']) ? array_key_first($p['preco']) : ''; }
function precoMarmita(array $p): float    { return is_array($p['preco']) ? (float) reset($p['preco']) : (float)$p['preco']; }
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin – Água Limpa</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
:root {
    --v:#7A1414; --vd:#5C0F0F; --vh:#961A1A;
    --do:#C4922A; --cr:#FAF6EE; --crd:#F0E8D8;
    --ma:#3D2B1F; --mm:#6B4C3B; --ml:#9A7B6A;
    --ve:#2E7D52; --br:#FFFFFF;
    --borda:rgba(61,43,31,.10);
    --sombra:0 4px 20px rgba(61,43,31,.10);
    --sombra-lg:0 10px 36px rgba(61,43,31,.16);
    --r:14px; --rs:8px; --rx:6px;
    --trans:.2s cubic-bezier(.4,0,.2,1);
}
html { scroll-behavior: smooth; }
body { font-family:'DM Sans',sans-serif; background:#EDEAE4; color:var(--ma); min-height:100vh; }


.adm-header {
    background:var(--vd);
    display:flex; align-items:center; justify-content:space-between;
    padding:0 24px; height:62px;
    position:sticky; top:0; z-index:100;
    box-shadow:0 3px 16px rgba(0,0,0,.28);
}
.adm-logo {
    font-family:'Playfair Display',serif;
    font-size:18px; color:#fff;
    display:flex; align-items:center; gap:10px;
}
.adm-logo em { font-style:normal; color:var(--do); }
.adm-logo small {
    font-family:'DM Sans',sans-serif; font-size:10px;
    background:rgba(255,255,255,.14); border:1px solid rgba(255,255,255,.22);
    color:rgba(255,255,255,.9); padding:2px 8px; border-radius:20px;
    font-weight:600; letter-spacing:.4px; text-transform:uppercase;
}
.adm-header-right { display:flex; gap:8px; align-items:center; }
.adm-btn-link {
    display:flex; align-items:center; gap:6px;
    padding:7px 13px; border-radius:var(--rs);
    background:rgba(255,255,255,.12); color:#fff;
    font-size:12px; font-weight:600; text-decoration:none;
    border:none; cursor:pointer; font-family:'DM Sans',sans-serif;
    transition:background var(--trans);
}
.adm-btn-link:hover { background:rgba(255,255,255,.24); }


.adm-layout { display:flex; min-height:calc(100vh - 62px); }

.adm-sidebar {
    width:210px; flex-shrink:0;
    background:var(--br); border-right:1px solid var(--borda);
    padding:18px 0; display:flex; flex-direction:column; gap:2px;
}
@media(max-width:680px){ .adm-sidebar { display:none; } }

.nav-group-label {
    font-size:10px; font-weight:700; text-transform:uppercase;
    letter-spacing:.7px; color:var(--ml);
    padding:12px 18px 4px;
}
.nav-link {
    display:flex; align-items:center; gap:10px;
    padding:10px 18px; text-decoration:none;
    color:var(--mm); font-size:13px; font-weight:500;
    border-left:3px solid transparent;
    transition:all var(--trans);
}
.nav-link i { width:16px; text-align:center; font-size:13px; }
.nav-link:hover { background:var(--cr); color:var(--ma); }
.nav-link.ativo { background:#FFF5F5; color:var(--v); border-left-color:var(--v); font-weight:600; }


.adm-content { flex:1; padding:24px; overflow-x:auto; }
@media(max-width:680px){ .adm-content { padding:14px; } }

.flash {
    display:flex; align-items:center; gap:9px;
    padding:12px 16px; border-radius:var(--rs);
    font-size:13px; font-weight:500; margin-bottom:18px;
}
.flash-ok  { background:#D1FAE5; border:1px solid #A7F3D0; color:#065F46; }
.flash-err { background:#FEE2E2; border:1px solid #FECACA; color:#991B1B; }


.card {
    background:var(--br); border-radius:var(--r);
    box-shadow:var(--sombra); margin-bottom:20px;
    border:1px solid rgba(61,43,31,.05);
}
.card-header {
    padding:16px 20px 12px;
    border-bottom:1px solid var(--borda);
    display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;
}
.card-titulo {
    font-family:'Playfair Display',serif;
    font-size:16px; font-weight:700;
    display:flex; align-items:center; gap:8px;
}
.card-body { padding:18px 20px; }


.abas-nav {
    display:flex; gap:6px; flex-wrap:wrap; margin-bottom:20px;
}
.aba-link {
    display:flex; align-items:center; gap:7px;
    padding:9px 16px; border-radius:var(--rs);
    font-size:13px; font-weight:600; text-decoration:none;
    border:2px solid var(--borda);
    color:var(--mm); background:var(--br);
    transition:all var(--trans);
}
.aba-link:hover { border-color:var(--v); color:var(--v); }
.aba-link.ativo { background:var(--v); color:#fff; border-color:var(--v); box-shadow:0 3px 12px rgba(122,20,20,.25); }


.prod-grid {
    display:grid;
    grid-template-columns:repeat(auto-fill, minmax(280px, 1fr));
    gap:14px;
    margin-bottom:16px;
}
.prod-card {
    background:var(--cr); border:1px solid var(--borda);
    border-radius:var(--rs); overflow:hidden;
    display:flex; flex-direction:column;
}
.prod-card img {
    width:100%; height:110px; object-fit:cover; display:block;
}
.prod-card-body { padding:11px 13px; flex:1; }
.prod-card-body strong { display:block; font-size:13px; margin-bottom:2px; }
.prod-card-body .tam-badge {
    display:inline-flex; align-items:center; gap:4px;
    font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.3px;
    padding:2px 7px; border-radius:20px; margin-bottom:5px;
}
.tam-m { background:rgba(122,20,20,.1); color:var(--v); }
.tam-b { background:rgba(46,125,82,.1);  color:var(--ve); }
.prod-preco { font-weight:700; font-size:13px; color:var(--ve); margin-bottom:4px; }
.prod-desc-mini {
    font-size:11px; color:var(--ml); line-height:1.4;
    display:-webkit-box; -webkit-line-clamp:2;
    -webkit-box-orient:vertical; overflow:hidden;
}
.prod-acoes {
    display:flex; border-top:1px solid var(--borda);
}
.prod-acoes form { flex:1; display:contents; }
.prod-btn {
    flex:1; padding:8px; font-size:12px; font-weight:600;
    border:none; background:none; cursor:pointer;
    font-family:'DM Sans',sans-serif; color:var(--mm);
    display:flex; align-items:center; justify-content:center; gap:5px;
    transition:background var(--trans);
    text-decoration:none;
}
.prod-btn.editar { color:var(--v); }
.prod-btn.editar:hover { background:rgba(122,20,20,.06); }
.prod-btn.remover { color:#B91C1C; border-left:1px solid var(--borda); }
.prod-btn.remover:hover { background:#FEE2E2; }


.form-section { background:var(--br); border-radius:var(--r); box-shadow:var(--sombra); padding:20px; margin-bottom:20px; border:2px solid rgba(122,20,20,.12); }
.form-section-titulo { font-family:'Playfair Display',serif; font-size:16px; font-weight:700; margin-bottom:16px; display:flex; align-items:center; gap:8px; color:var(--v); }
.form-row { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
.form-row.trio { grid-template-columns:1fr 1fr 1fr; }
@media(max-width:560px){ .form-row, .form-row.trio { grid-template-columns:1fr; } }
.fg { margin-bottom:12px; }
.fg label {
    display:block; font-size:11px; font-weight:700;
    text-transform:uppercase; letter-spacing:.5px;
    color:var(--mm); margin-bottom:5px;
}
.req { color:var(--v); }
.fg input, .fg textarea, .fg select {
    width:100%; padding:10px 13px;
    border:1.5px solid var(--borda); border-radius:var(--rs);
    font-family:'DM Sans',sans-serif; font-size:14px; color:var(--ma);
    background:var(--cr); outline:none; transition:border-color var(--trans);
}
.fg input:focus, .fg textarea:focus, .fg select:focus { border-color:var(--v); }
.fg textarea { resize:vertical; min-height:70px; }
.fg .img-preview {
    display:block; width:100%; max-height:120px; object-fit:cover;
    border-radius:var(--rx); margin-top:8px; border:1px solid var(--borda);
}


.prot-lista { display:flex; flex-direction:column; gap:7px; margin-bottom:12px; }
.prot-item {
    display:flex; align-items:center; gap:8px;
    background:var(--cr); border:1px solid var(--borda);
    border-radius:var(--rs); padding:7px 10px;
}
.prot-item input { flex:1; border:none; background:transparent; font-size:14px; color:var(--ma); outline:none; font-family:'DM Sans',sans-serif; }
.prot-remover {
    width:28px; height:28px; border-radius:var(--rx);
    background:#FEE2E2; border:none; color:#B91C1C;
    cursor:pointer; font-size:12px; display:flex; align-items:center; justify-content:center;
    transition:background var(--trans);
}
.prot-remover:hover { background:#FECACA; }


    display:inline-flex; align-items:center; gap:7px;
    padding:10px 18px; border-radius:var(--rs); border:none;
    font-family:'DM Sans',sans-serif; font-size:14px; font-weight:600;
    cursor:pointer; text-decoration:none; transition:all var(--trans);
}
.btn-primary { background:var(--v); color:#fff; box-shadow:0 3px 10px rgba(122,20,20,.25); }
.btn-primary:hover { background:var(--vh); }
.btn-success { background:var(--ve); color:#fff; box-shadow:0 3px 10px rgba(46,125,82,.22); }
.btn-success:hover { background:#25633F; }
.btn-ghost { background:var(--cr); color:var(--mm); border:1.5px solid var(--borda); }
.btn-ghost:hover { border-color:var(--v); color:var(--v); }
.btn-danger { background:#B91C1C; color:#fff; }
.btn-danger:hover { background:#991B1B; }
.btn-dashed {
    display:flex; align-items:center; justify-content:center; gap:8px;
    padding:11px; width:100%; border:2px dashed var(--borda);
    border-radius:var(--rs); background:transparent;
    color:var(--mm); font-size:13px; font-weight:600;
    cursor:pointer; font-family:'DM Sans',sans-serif;
    transition:all var(--trans); text-decoration:none;
}
.btn-dashed:hover { border-color:var(--v); color:var(--v); background:rgba(122,20,20,.03); }
.btn-sm { padding:7px 13px; font-size:12px; }
.btn-row { display:flex; gap:10px; flex-wrap:wrap; margin-top:4px; }


.tag {
    display:inline-flex; align-items:center; gap:5px;
    font-size:11px; font-weight:700; text-transform:uppercase;
    letter-spacing:.4px; padding:3px 10px; border-radius:20px;
}
.tag-v  { background:rgba(122,20,20,.1);  color:var(--v);  }
.tag-ve { background:rgba(46,125,82,.1);  color:var(--ve); }
.tag-do { background:rgba(196,146,42,.1); color:var(--do); }


hr.sep { border:none; border-top:1px solid var(--borda); margin:18px 0; }


.count-badge {
    background:var(--crd); color:var(--mm);
    padding:2px 9px; border-radius:20px;
    font-size:11px; font-weight:600;
}
</style>
</head>
<body>


<header class="adm-header">
    <div class="adm-logo">
        🌿 Água <em>Limpa</em>
        <small>Admin</small>
    </div>
    <div class="adm-header-right">
        <a href="cardapio.php" target="_blank" class="adm-btn-link">
            <i class="fa-solid fa-arrow-up-right-from-square"></i> Cardápio
        </a>
        <a href="loginADM.php?sair=1" class="adm-btn-link">
            <i class="fa-solid fa-right-from-bracket"></i> Sair
        </a>
    </div>
</header>

<div class="adm-layout">


<nav class="adm-sidebar" aria-label="Navegação do painel">
    <div class="nav-group-label">Cardápio</div>
    <a class="nav-link <?= $aba==='marmitas'  ? 'ativo':'' ?>" href="admin.php?aba=marmitas">
        <i class="fa-solid fa-box-open"></i> Marmitas
    </a>
    <a class="nav-link <?= $aba==='bebidas'   ? 'ativo':'' ?>" href="admin.php?aba=bebidas">
        <i class="fa-solid fa-glass-water"></i> Bebidas
    </a>
    <div class="nav-group-label">Ingredientes</div>
    <a class="nav-link <?= $aba==='proteinas' ? 'ativo':'' ?>" href="admin.php?aba=proteinas">
        <i class="fa-solid fa-drumstick-bite"></i> Proteínas
    </a>
    <div class="nav-group-label">Sistema</div>
    <a class="nav-link <?= $aba==='config'    ? 'ativo':'' ?>" href="admin.php?aba=config">
        <i class="fa-solid fa-gear"></i> Configurações
    </a>
</nav>


<main class="adm-content">

<?php if ($msg): ?>
<div class="flash flash-ok"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($msg) ?></div>
<?php endif; ?>
<?php if ($erro): ?>
<div class="flash flash-err"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($erro) ?></div>
<?php endif; ?>


<div class="abas-nav" role="tablist">
    <a class="aba-link <?= $aba==='marmitas'  ? 'ativo':'' ?>" href="admin.php?aba=marmitas"  role="tab"><i class="fa-solid fa-box-open"></i> Marmitas</a>
    <a class="aba-link <?= $aba==='bebidas'   ? 'ativo':'' ?>" href="admin.php?aba=bebidas"   role="tab"><i class="fa-solid fa-glass-water"></i> Bebidas</a>
    <a class="aba-link <?= $aba==='proteinas' ? 'ativo':'' ?>" href="admin.php?aba=proteinas" role="tab"><i class="fa-solid fa-drumstick-bite"></i> Proteínas</a>
    <a class="aba-link <?= $aba==='config'    ? 'ativo':'' ?>" href="admin.php?aba=config"    role="tab"><i class="fa-solid fa-gear"></i> Config</a>
</div>


<?php if ($aba === 'marmitas'): ?>

<?php

$editandoMarmita = null;
if ($editKey && str_starts_with($editKey, 'marmitas|')) {
    $ek = substr($editKey, 9);
    if (isset($marmitas[$ek])) $editandoMarmita = ['chave' => $ek, 'dados' => $marmitas[$ek]];
}
?>


<div class="card">
    <div class="card-header">
        <div class="card-titulo">🍱 Marmitas <span class="count-badge"><?= count($marmitas) ?></span></div>
        <a href="admin.php?aba=marmitas&novo=marmita" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus"></i> Nova marmita
        </a>
    </div>
    <?php if (empty($marmitas)): ?>
    <div class="card-body" style="text-align:center;color:var(--ml);padding:40px">
        <i class="fa-solid fa-box-open" style="font-size:36px;opacity:.3;display:block;margin-bottom:10px"></i>
        Nenhuma marmita cadastrada.
    </div>
    <?php else: ?>
    <div class="card-body">
    <div class="prod-grid">
    <?php foreach ($marmitas as $chave => $p): ?>
    <div class="prod-card">
        <img src="<?= htmlspecialchars($p['img']) ?>" alt="<?= htmlspecialchars($p['nome']) ?>">
        <div class="prod-card-body">
            <span class="tam-badge tam-m"><?= htmlspecialchars(tamanhoMarmita($p)) ?></span>
            <strong><?= htmlspecialchars($p['nome']) ?></strong>
            <div class="prod-preco">R$ <?= number_format(precoMarmita($p), 2, ',', '.') ?></div>
            <div class="prod-desc-mini"><?= htmlspecialchars($p['descricao']) ?></div>
        </div>
        <div class="prod-acoes">
            <a class="prod-btn editar"
               href="admin.php?aba=marmitas&editar=marmitas|<?= urlencode($chave) ?>">
                <i class="fa-solid fa-pen"></i> Editar
            </a>
            <form method="post" action="admin.php?aba=marmitas"
                  onsubmit="return confirm('Remover <?= addslashes(htmlspecialchars($p['nome'])) ?>?')">
                <input type="hidden" name="acao"  value="remover_marmita">
                <input type="hidden" name="chave" value="<?= htmlspecialchars($chave) ?>">
                <button type="submit" class="prod-btn remover">
                    <i class="fa-solid fa-trash"></i> Remover
                </button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
    </div>
    </div>
    <?php endif; ?>
</div>


<?php if ($novaCat === 'marmita' && !$editandoMarmita): ?>
<div class="form-section">
    <div class="form-section-titulo"><i class="fa-solid fa-plus"></i> Nova Marmita</div>
    <form method="post" action="admin.php?aba=marmitas">
        <input type="hidden" name="acao" value="nova_marmita">
        <div class="form-row">
            <div class="fg">
                <label>Nome <span class="req">*</span></label>
                <input type="text" name="nome" placeholder="Ex: Marmita Vegana" required>
            </div>
            <div class="fg">
                <label>Tamanho <span class="req">*</span></label>
                <select name="tamanho" required>
                    <option value="">Selecione…</option>
                    <?php foreach ($tamanhos as $t => $cfg): ?>
                    <option value="<?= htmlspecialchars($t) ?>"><?= htmlspecialchars($t) ?> (<?= $cfg['max_proteinas'] ?> prot.)</option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="fg">
                <label>Preço (R$) <span class="req">*</span></label>
                <input type="number" name="preco" step="0.01" min="0.01" placeholder="18.90" required>
            </div>
            <div class="fg">
                <label>URL da imagem</label>
                <input type="url" name="img" placeholder="https://images.unsplash.com/…">
            </div>
        </div>
        <div class="fg">
            <label>Descrição</label>
            <textarea name="descricao" placeholder="Arroz, feijão, farofa…"></textarea>
        </div>
        <div class="btn-row">
            <button type="submit" class="btn btn-success"><i class="fa-solid fa-floppy-disk"></i> Salvar marmita</button>
            <a href="admin.php?aba=marmitas" class="btn btn-ghost">Cancelar</a>
        </div>
    </form>
</div>
<?php endif; ?>


<?php if ($editandoMarmita): ?>
<?php $ep = $editandoMarmita['dados']; $ek = $editandoMarmita['chave']; ?>
<div class="form-section">
    <div class="form-section-titulo"><i class="fa-solid fa-pen"></i> Editando: <?= htmlspecialchars($ep['nome']) ?></div>
    <form method="post" action="admin.php?aba=marmitas">
        <input type="hidden" name="acao"       value="editar_marmita">
        <input type="hidden" name="chave_orig" value="<?= htmlspecialchars($ek) ?>">
        <div class="form-row">
            <div class="fg">
                <label>Nome <span class="req">*</span></label>
                <input type="text" name="nome" value="<?= htmlspecialchars($ep['nome']) ?>" required>
            </div>
            <div class="fg">
                <label>Tamanho <span class="req">*</span></label>
                <select name="tamanho" required>
                    <?php foreach ($tamanhos as $t => $cfg): ?>
                    <option value="<?= htmlspecialchars($t) ?>"
                        <?= tamanhoMarmita($ep) === $t ? 'selected' : '' ?>>
                        <?= htmlspecialchars($t) ?> (<?= $cfg['max_proteinas'] ?> prot.)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="fg">
                <label>Preço (R$) <span class="req">*</span></label>
                <input type="number" name="preco" step="0.01" min="0.01"
                       value="<?= number_format(precoMarmita($ep), 2, '.', '') ?>" required>
            </div>
            <div class="fg">
                <label>URL da imagem</label>
                <input type="url" name="img" value="<?= htmlspecialchars($ep['img']) ?>">
                <?php if (!empty($ep['img'])): ?>
                <img src="<?= htmlspecialchars($ep['img']) ?>" class="img-preview" alt="">
                <?php endif; ?>
            </div>
        </div>
        <div class="fg">
            <label>Descrição</label>
            <textarea name="descricao"><?= htmlspecialchars($ep['descricao']) ?></textarea>
        </div>
        <div class="btn-row">
            <button type="submit" class="btn btn-success"><i class="fa-solid fa-floppy-disk"></i> Salvar alterações</button>
            <a href="admin.php?aba=marmitas" class="btn btn-ghost">Cancelar</a>
        </div>
    </form>
</div>
<?php endif; ?>


<?php elseif ($aba === 'bebidas'): ?>

<?php
$editandoBebida = null;
if ($editKey && str_starts_with($editKey, 'bebidas|')) {
    $ek = substr($editKey, 8);
    if (isset($bebidas[$ek])) $editandoBebida = ['chave' => $ek, 'dados' => $bebidas[$ek]];
}
?>

<div class="card">
    <div class="card-header">
        <div class="card-titulo">🥤 Bebidas <span class="count-badge"><?= count($bebidas) ?></span></div>
        <a href="admin.php?aba=bebidas&novo=bebida" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus"></i> Nova bebida
        </a>
    </div>
    <?php if (empty($bebidas)): ?>
    <div class="card-body" style="text-align:center;color:var(--ml);padding:40px">
        <i class="fa-solid fa-glass-water" style="font-size:36px;opacity:.3;display:block;margin-bottom:10px"></i>
        Nenhuma bebida cadastrada.
    </div>
    <?php else: ?>
    <div class="card-body">
    <div class="prod-grid">
    <?php foreach ($bebidas as $chave => $p): ?>
    <div class="prod-card">
        <img src="<?= htmlspecialchars($p['img']) ?>" alt="<?= htmlspecialchars($p['nome']) ?>">
        <div class="prod-card-body">
            <span class="tam-badge tam-b">Bebida</span>
            <strong><?= htmlspecialchars($p['nome']) ?></strong>
            <div class="prod-preco">R$ <?= number_format((float)$p['preco'], 2, ',', '.') ?></div>
            <div class="prod-desc-mini"><?= htmlspecialchars($p['descricao']) ?></div>
        </div>
        <div class="prod-acoes">
            <a class="prod-btn editar"
               href="admin.php?aba=bebidas&editar=bebidas|<?= urlencode($chave) ?>">
                <i class="fa-solid fa-pen"></i> Editar
            </a>
            <form method="post" action="admin.php?aba=bebidas"
                  onsubmit="return confirm('Remover <?= addslashes(htmlspecialchars($p['nome'])) ?>?')">
                <input type="hidden" name="acao"  value="remover_bebida">
                <input type="hidden" name="chave" value="<?= htmlspecialchars($chave) ?>">
                <button type="submit" class="prod-btn remover">
                    <i class="fa-solid fa-trash"></i> Remover
                </button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
    </div>
    </div>
    <?php endif; ?>
</div>


<?php if ($novaCat === 'bebida' && !$editandoBebida): ?>
<div class="form-section">
    <div class="form-section-titulo"><i class="fa-solid fa-plus"></i> Nova Bebida</div>
    <form method="post" action="admin.php?aba=bebidas">
        <input type="hidden" name="acao" value="nova_bebida">
        <div class="form-row">
            <div class="fg">
                <label>Nome <span class="req">*</span></label>
                <input type="text" name="nome" placeholder="Ex: Água de Coco" required>
            </div>
            <div class="fg">
                <label>Preço (R$) <span class="req">*</span></label>
                <input type="number" name="preco" step="0.01" min="0.01" placeholder="6.00" required>
            </div>
        </div>
        <div class="fg">
            <label>URL da imagem</label>
            <input type="url" name="img" placeholder="https://images.unsplash.com/…">
        </div>
        <div class="fg">
            <label>Descrição</label>
            <textarea name="descricao" placeholder="Descreva a bebida…"></textarea>
        </div>
        <div class="btn-row">
            <button type="submit" class="btn btn-success"><i class="fa-solid fa-floppy-disk"></i> Salvar bebida</button>
            <a href="admin.php?aba=bebidas" class="btn btn-ghost">Cancelar</a>
        </div>
    </form>
</div>
<?php endif; ?>


<?php if ($editandoBebida): ?>
<?php $ep = $editandoBebida['dados']; $ek = $editandoBebida['chave']; ?>
<div class="form-section">
    <div class="form-section-titulo"><i class="fa-solid fa-pen"></i> Editando: <?= htmlspecialchars($ep['nome']) ?></div>
    <form method="post" action="admin.php?aba=bebidas">
        <input type="hidden" name="acao"       value="editar_bebida">
        <input type="hidden" name="chave_orig" value="<?= htmlspecialchars($ek) ?>">
        <div class="form-row">
            <div class="fg">
                <label>Nome <span class="req">*</span></label>
                <input type="text" name="nome" value="<?= htmlspecialchars($ep['nome']) ?>" required>
            </div>
            <div class="fg">
                <label>Preço (R$) <span class="req">*</span></label>
                <input type="number" name="preco" step="0.01" min="0.01"
                       value="<?= number_format((float)$ep['preco'], 2, '.', '') ?>" required>
            </div>
        </div>
        <div class="fg">
            <label>URL da imagem</label>
            <input type="url" name="img" value="<?= htmlspecialchars($ep['img']) ?>">
            <?php if (!empty($ep['img'])): ?>
            <img src="<?= htmlspecialchars($ep['img']) ?>" class="img-preview" alt="">
            <?php endif; ?>
        </div>
        <div class="fg">
            <label>Descrição</label>
            <textarea name="descricao"><?= htmlspecialchars($ep['descricao']) ?></textarea>
        </div>
        <div class="btn-row">
            <button type="submit" class="btn btn-success"><i class="fa-solid fa-floppy-disk"></i> Salvar alterações</button>
            <a href="admin.php?aba=bebidas" class="btn btn-ghost">Cancelar</a>
        </div>
    </form>
</div>
<?php endif; ?>


<?php elseif ($aba === 'proteinas'): ?>

<div class="card">
    <div class="card-header">
        <div class="card-titulo">
            🥩 Proteínas disponíveis
            <span class="count-badge"><?= count($proteinas) ?></span>
        </div>
    </div>
    <div class="card-body">
        <p style="font-size:13px;color:var(--ml);margin-bottom:16px">
            <i class="fa-solid fa-circle-info"></i>
            Estas opções aparecem para o cliente ao montar a marmita.
            Adicione, edite ou reordene conforme necessário.
        </p>
        <form method="post" action="admin.php?aba=proteinas">
            <input type="hidden" name="acao" value="salvar_proteinas">
            <div class="prot-lista">
            <?php foreach ($proteinas as $idx => $prot): ?>
            <div class="prot-item">
                <i class="fa-solid fa-bars" style="color:var(--ml);font-size:13px;flex-shrink:0"></i>
                <input type="text" name="proteinas[]"
                       value="<?= htmlspecialchars($prot) ?>"
                       placeholder="Nome da proteína" required>
                <button type="submit" class="prot-remover"
                        name="remover_idx" value="<?= $idx ?>"
                        formaction="admin.php?aba=proteinas&remover=<?= $idx ?>"
                        title="Remover esta proteína"
                        onclick="return confirm('Remover «<?= addslashes($prot) ?>»?')">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <?php endforeach; ?>
            <!-- Campo novo vazio sempre disponível -->
            <div class="prot-item">
                <i class="fa-solid fa-plus" style="color:var(--ml);font-size:13px;flex-shrink:0"></i>
                <input type="text" name="proteinas[]" placeholder="+ Nova proteína (deixe vazio para ignorar)">
                <span style="width:28px;flex-shrink:0"></span>
            </div>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk"></i> Salvar lista de proteínas
            </button>
        </form>
    </div>
</div>


<div class="card">
    <div class="card-header">
        <div class="card-titulo">📦 Regras de tamanho</div>
    </div>
    <div class="card-body">
    <p style="font-size:13px;color:var(--ml);margin-bottom:14px">
        Limite de proteínas por tamanho de marmita (configurado em <code>dados.php</code>).
    </p>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:10px">
    <?php foreach ($tamanhos as $t => $cfg): ?>
    <div style="background:var(--cr);border:1px solid var(--borda);border-radius:var(--rs);padding:14px;text-align:center">
        <div style="font-family:'Playfair Display',serif;font-size:22px;font-weight:700;color:var(--v)"><?= htmlspecialchars($t) ?></div>
        <div style="font-size:24px;font-weight:700;margin:4px 0"><?= $cfg['max_proteinas'] ?></div>
        <div style="font-size:11px;color:var(--ml)">proteína<?= $cfg['max_proteinas']>1?'s':'' ?></div>
        <?php if (!empty($cfg['salada'])): ?>
        <div style="font-size:11px;color:var(--ve);margin-top:4px">+ salada</div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
    </div>
    </div>
</div>

<?php

if (isset($_GET['remover']) && $aba === 'proteinas') {
    $ri = (int) $_GET['remover'];
    if (isset($proteinas[$ri])) {
        $nomeRem = $proteinas[$ri];
        array_splice($dados['proteinas'], $ri, 1);
        salvarDados($dados);
        header('Location: admin.php?aba=proteinas&msg=' . urlencode("\"$nomeRem\" removida."));
        exit;
    }
}
?>


<?php elseif ($aba === 'config'): ?>

<div class="form-section">
    <div class="form-section-titulo"><i class="fa-solid fa-gear"></i> Configurações gerais</div>
    <form method="post" action="admin.php?aba=config">
        <input type="hidden" name="acao" value="salvar_config">
        <div class="form-row">
            <div class="fg">
                <label>WhatsApp <span class="req">*</span> <small style="font-weight:400;text-transform:none">(somente dígitos, com DDI)</small></label>
                <input type="text" name="whatsapp"
                       value="<?= htmlspecialchars($restaurante['whatsapp'] ?? '') ?>"
                       placeholder="5511999999999">
            </div>
            <div class="fg">
                <label>Taxa de entrega (R$)</label>
                <input type="number" name="taxa" step="0.01" min="0"
                       value="<?= number_format((float)($restaurante['taxa'] ?? 7), 2, '.', '') ?>">
            </div>
        </div>
        <div class="fg">
            <label>Slogan</label>
            <input type="text" name="slogan"
                   value="<?= htmlspecialchars($restaurante['slogan'] ?? '') ?>"
                   placeholder="Ex: Comida caseira com carinho">
        </div>
        <button type="submit" class="btn btn-primary">
            <i class="fa-solid fa-floppy-disk"></i> Salvar configurações
        </button>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-titulo"><i class="fa-solid fa-circle-info" style="color:var(--do)"></i> Status do sistema</div>
    </div>
    <div class="card-body">
    <?php
    $jsonOk = file_exists(DADOS_JSON);
    $jsonW  = $jsonOk ? is_writable(DADOS_JSON) : is_writable(__DIR__);
    ?>
    <div style="display:flex;flex-direction:column;gap:10px">
        <div style="display:flex;justify-content:space-between;align-items:center;padding:10px;background:var(--cr);border-radius:var(--rs)">
            <span style="font-size:13px">Arquivo <code>dados_cardapio.json</code></span>
            <?php if ($jsonOk): ?>
            <span class="tag tag-ve"><i class="fa-solid fa-check"></i> Existe</span>
            <?php else: ?>
            <span class="tag" style="background:#FEF3C7;color:#92400E"><i class="fa-solid fa-triangle-exclamation"></i> Será criado na 1ª ação</span>
            <?php endif; ?>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:10px;background:var(--cr);border-radius:var(--rs)">
            <span style="font-size:13px">Permissão de escrita</span>
            <?php if ($jsonW): ?>
            <span class="tag tag-ve"><i class="fa-solid fa-check"></i> OK</span>
            <?php else: ?>
            <span class="tag" style="background:#FEE2E2;color:#991B1B"><i class="fa-solid fa-xmark"></i> Sem permissão</span>
            <?php endif; ?>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:10px;background:var(--cr);border-radius:var(--rs)">
            <span style="font-size:13px">Total de marmitas</span>
            <span class="tag tag-v"><?= count($marmitas) ?></span>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:10px;background:var(--cr);border-radius:var(--rs)">
            <span style="font-size:13px">Total de bebidas</span>
            <span class="tag tag-ve"><?= count($bebidas) ?></span>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:10px;background:var(--cr);border-radius:var(--rs)">
            <span style="font-size:13px">Proteínas cadastradas</span>
            <span class="tag tag-do"><?= count($proteinas) ?></span>
        </div>
    </div>
    </div>
</div>

<?php endif; ?>

</main>
</div>

</body>
</html>