<?php
session_start();
require_once __DIR__ . '/conexao.php';

if (empty($_SESSION['adm_logado'])) {
    header('Location: loginADM.php');
    exit;
}

if (isset($_GET['sair'])) {
    session_destroy();
    header('Location: loginADM.php');
    exit;
}

if (isset($_POST['atualizar_status'])) {
    $pedido_id  = (int)$_POST['pedido_id'];
    $status     = $_POST['status'] ?? '';
    $validos    = ['novo','em_preparo','pronto','saiu_entrega','entregue','cancelado'];
    $status_ant = '';
    if ($pedido_id > 0 && in_array($status, $validos)) {
        
        $stmt_ant = $pdo->prepare("
            SELECT p.status, p.metodo_entrega, p.total, p.taxa_entrega,
                   c.nome AS cliente_nome, c.telefone AS cliente_tel
            FROM pedidos p
            LEFT JOIN clientes c ON c.id = p.cliente_id
            WHERE p.id = ?
        ");
        $stmt_ant->execute([$pedido_id]);
        $ped_dados = $stmt_ant->fetch();
        $status_ant = $ped_dados['status'] ?? '';

        $pdo->prepare("UPDATE pedidos SET status = ? WHERE id = ?")
            ->execute([$status, $pedido_id]);
        $pdo->prepare("INSERT INTO pedido_status_log (pedido_id, status_novo, adm_id) VALUES (?,?,?)")
            ->execute([$pedido_id, $status, $_SESSION['adm_id']]);

        
        $link_whats_cliente = '';
        if ($status === 'saiu_entrega' && !empty($ped_dados['cliente_tel'])) {
            $tel = preg_replace('/\D/', '', $ped_dados['cliente_tel']);
            if (strlen($tel) <= 11) $tel = '55' . $tel;
            $nome_cli = $ped_dados['cliente_nome'] ?? 'Cliente';
            $total_fmt = 'R$ ' . number_format($ped_dados['total'] ?? 0, 2, ',', '.');
            $msg  = "Olá, *{$nome_cli}*! 🛵\n\n";
            $msg .= "Seu pedido *#{$pedido_id}* *saiu para entrega* e já está a caminho!\n\n";
            $msg .= "Valor total: *{$total_fmt}*\n\n";
            $msg .= "Fique de olho, nosso entregador está chegando! 🌿\n\n";
            $msg .= "Obrigado por escolher o Água Limpa!";
            $link_whats_cliente = 'https://wa.me/' . $tel . '?text=' . rawurlencode($msg);
        }
    }
    
    if (!empty($link_whats_cliente)) {
        header('Location: admin.php?aba=pedidos&whats_entrega=' . urlencode($link_whats_cliente)); exit;
    }
    header('Location: admin.php?aba=pedidos'); exit;
}


function atualizarJson(array $dados): void {
    $jsonPath = __DIR__ . '/dados_cardapio.json';
    if (!file_exists($jsonPath)) return;
    $d = json_decode(file_get_contents($jsonPath), true);
    if (!is_array($d)) return;

    
    if (isset($dados['taxa']))
        $d['restaurante']['taxa'] = $dados['taxa'];

    
    if (isset($dados['tamanho_nome'], $dados['preco_marmita'])) {
        foreach ($d['produtos']['marmitas'] as $slug => &$m) {
            if (is_array($m['preco']) && array_key_exists($dados['tamanho_nome'], $m['preco'])) {
                $m['preco'][$dados['tamanho_nome']] = $dados['preco_marmita'];
            }
        }
    }

    
    if (isset($dados['slug_bebida'], $dados['preco_bebida'])) {
        if (isset($d['produtos']['bebidas'][$dados['slug_bebida']])) {
            $d['produtos']['bebidas'][$dados['slug_bebida']]['preco'] = $dados['preco_bebida'];
        }
    }

    file_put_contents($jsonPath, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}


if (isset($_POST['salvar_preco_tamanho'])) {
    $tam_id      = (int)$_POST['tamanho_id'];
    $preco       = (float)str_replace(',', '.', $_POST['preco'] ?? 0);
    $tamanho_nome = trim($_POST['tamanho_nome'] ?? '');

    if ($tam_id > 0 && $preco > 0) {
        
        $pdo->prepare("UPDATE tamanhos SET preco = ? WHERE id = ?")
            ->execute([$preco, $tam_id]);

        
        atualizarJson(['tamanho_nome' => $tamanho_nome, 'preco_marmita' => $preco]);
    }
    header('Location: admin.php?aba=cardapio&ok=preco'); exit;
}


if (isset($_POST['salvar_preco_bebida'])) {
    $prod_id    = (int)$_POST['produto_id'];
    $preco      = (float)str_replace(',', '.', $_POST['preco'] ?? 0);
    $slug_bebida = trim($_POST['slug_bebida'] ?? '');

    if ($prod_id > 0 && $preco > 0) {
        
        $pdo->prepare("UPDATE produtos SET preco = ?, atualizado_em = NOW() WHERE id = ?")
            ->execute([$preco, $prod_id]);

        
        atualizarJson(['slug_bebida' => $slug_bebida, 'preco_bebida' => $preco]);
    }
    header('Location: admin.php?aba=cardapio&ok=preco'); exit;
}


if (isset($_POST['salvar_taxa'])) {
    $taxa = (float)str_replace(',', '.', $_POST['taxa'] ?? 0);
    if ($taxa >= 0) {
        
        $pdo->prepare("UPDATE restaurante SET taxa_entrega = ? WHERE id = 1")
            ->execute([$taxa]);

        
        atualizarJson(['taxa' => $taxa]);
    }
    header('Location: admin.php?aba=cardapio&ok=taxa'); exit;
}


$adm_nome  = $_SESSION['adm_nome']  ?? 'Administrador';
$adm_email = $_SESSION['adm_email'] ?? '';
$aba       = $_GET['aba'] ?? 'pedidos';


$resumo        = $pdo->query("SELECT * FROM vw_resumo_hoje")->fetch();
$total_pedidos = $resumo['total_pedidos'] ?? 0;
$em_preparo    = $resumo['em_preparo']    ?? 0;
$entregues     = $resumo['entregues']     ?? 0;
$faturamento   = $resumo['faturamento']   ?? 0;


$pedidos = $pdo->query("
    SELECT p.id, p.status, p.metodo_entrega, p.total, p.criado_em,
           c.nome AS cliente_nome, c.telefone AS cliente_tel
    FROM pedidos p
    LEFT JOIN clientes c ON c.id = p.cliente_id
    ORDER BY p.criado_em DESC LIMIT 30
")->fetchAll();


$clientes      = $pdo->query("SELECT * FROM clientes ORDER BY criado_em DESC LIMIT 50")->fetchAll();
$totalClientes = $pdo->query("SELECT COUNT(*) FROM clientes")->fetchColumn();


$rel_periodo = $_GET['periodo'] ?? '7';   


$rel_entradas = $pdo->query("
    SELECT DATE(criado_em) AS dia,
           COUNT(*) AS qtd_pedidos,
           SUM(total) AS total_dia
    FROM pedidos
    WHERE status NOT IN ('cancelado')
      AND criado_em >= CURDATE() - INTERVAL {$rel_periodo} DAY
    GROUP BY DATE(criado_em)
    ORDER BY dia DESC
")->fetchAll();


$rel_cancelados = $pdo->query("
    SELECT p.id, p.total, p.criado_em,
           c.nome AS cliente_nome, c.telefone AS cliente_tel
    FROM pedidos p
    LEFT JOIN clientes c ON c.id = p.cliente_id
    WHERE p.status = 'cancelado'
      AND p.criado_em >= CURDATE() - INTERVAL {$rel_periodo} DAY
    ORDER BY p.criado_em DESC
")->fetchAll();


$rel_total_entrada = array_sum(array_column($rel_entradas, 'total_dia'));
$rel_total_pedidos = array_sum(array_column($rel_entradas, 'qtd_pedidos'));
$rel_total_cancel  = count($rel_cancelados);
$rel_val_cancel    = $pdo->query("
    SELECT COALESCE(SUM(total),0) FROM pedidos
    WHERE status='cancelado'
      AND criado_em >= CURDATE() - INTERVAL {$rel_periodo} DAY
")->fetchColumn();


$tamanhos_db = $pdo->query("
    SELECT t.id, t.nome, t.preco, t.max_proteinas, t.inclui_salada, p.nome AS produto_nome
    FROM tamanhos t
    JOIN produtos p ON p.id = t.produto_id
    ORDER BY t.preco ASC
")->fetchAll();


$bebidas_db = $pdo->query("
    SELECT id, nome, tipo FROM produtos WHERE tipo = 'bebida' AND ativo = 1 ORDER BY ordem
")->fetchAll();


$jsonPath    = __DIR__ . '/dados_cardapio.json';
$precoBebida = [];
$taxaAtual   = 17.00;
if (file_exists($jsonPath)) {
    $dj = json_decode(file_get_contents($jsonPath), true);
    $taxaAtual = $dj['restaurante']['taxa'] ?? 17.00;
    foreach ($dj['produtos']['bebidas'] ?? [] as $slug => $beb) {
        $precoBebida[$slug] = $beb['preco'] ?? 0;
    }
}


$slugsBebida = [];
foreach ($bebidas_db as $beb) {
    $stmt = $pdo->prepare("SELECT slug FROM produtos WHERE id = ?");
    $stmt->execute([$beb['id']]);
    $row = $stmt->fetch();
    $slugsBebida[$beb['id']] = $row['slug'] ?? '';
}

$statusLabel = [
    'novo'         => ['texto' => 'Novo',              'classe' => 'badge-novo'],
    'em_preparo'   => ['texto' => 'Em preparo',        'classe' => 'badge-preparo'],
    'pronto'       => ['texto' => 'Pronto',            'classe' => 'badge-pronto'],
    'saiu_entrega' => ['texto' => '🛵 Saiu p/ entrega','classe' => 'badge-saindo'],
    'entregue'     => ['texto' => 'Entregue',          'classe' => 'badge-entregue'],
    'cancelado'    => ['texto' => 'Cancelado',         'classe' => 'badge-cancelado'],
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Água Limpa — Painel Administrativo</title>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root {
  --red:#7A1414; --red-dark:#5C0F0F; --red-light:rgba(122,20,20,.08);
  --bg:#FAF6EE; --card:#fff; --border:#E8E3DC;
  --text:#3D2B1F; --muted:#9A7B6A; --verde:#2E7D52;
  --sidebar-w:240px;
}
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Sora',sans-serif;background:var(--bg);color:var(--text);display:flex;min-height:100vh;}


.sidebar{width:var(--sidebar-w);background:var(--text);color:#fff;position:fixed;top:0;left:0;bottom:0;display:flex;flex-direction:column;z-index:100;}
.logo{padding:24px 20px;border-bottom:1px solid rgba(255,255,255,.08);display:flex;align-items:center;gap:10px;}
.logo-icon{width:38px;height:38px;border-radius:10px;background:var(--red);display:flex;align-items:center;justify-content:center;font-size:20px;}
.logo-text{font-weight:700;font-size:17px;}
.logo-sub{font-size:11px;opacity:.5;}
nav{padding:14px 10px;flex:1;overflow-y:auto;}
.nav-item{padding:11px 14px;border-radius:10px;cursor:pointer;margin-bottom:4px;transition:.2s;color:rgba(255,255,255,.65);font-size:13.5px;font-weight:500;display:flex;align-items:center;gap:9px;text-decoration:none;}
.nav-item:hover{background:rgba(255,255,255,.08);color:#fff;}
.nav-item.active{background:var(--red);color:#fff;}
.sidebar-footer{padding:14px;border-top:1px solid rgba(255,255,255,.08);}
.user-card{display:flex;gap:10px;align-items:center;}
.user-avatar{width:36px;height:36px;border-radius:50%;background:var(--red);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:15px;flex-shrink:0;}
.user-name{font-size:13px;font-weight:600;}
.user-role{font-size:11px;opacity:.5;word-break:break-all;}


.main{margin-left:var(--sidebar-w);width:calc(100% - var(--sidebar-w));}
.topbar{height:64px;background:#fff;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;padding:0 28px;position:sticky;top:0;z-index:50;}
.topbar-title{font-size:18px;font-weight:700;}
.topbar-right{display:flex;align-items:center;gap:10px;}
.topbar-time{color:var(--muted);font-size:13px;}
.btn{border:none;border-radius:10px;padding:9px 16px;cursor:pointer;font-family:'Sora',sans-serif;font-weight:600;font-size:13px;transition:.2s;text-decoration:none;display:inline-flex;align-items:center;gap:6px;}
.btn-primary{background:var(--red);color:#fff;}
.btn-primary:hover{background:var(--red-dark);}
.btn-ghost{border:1px solid var(--border);background:#fff;color:var(--text);}
.btn-ghost:hover{background:var(--bg);}
.btn-verde{background:var(--verde);color:#fff;}
.btn-verde:hover{background:#1f5c3a;}

.content{padding:28px;}

.aba{display:none;}
.aba.active{display:block;}

.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:22px;}
.stat{background:#fff;border:1px solid var(--border);border-radius:16px;padding:20px 24px;}
.stat small{color:var(--muted);text-transform:uppercase;font-size:11px;letter-spacing:.05em;}
.stat h2{margin-top:6px;font-size:30px;}


.card{background:#fff;border:1px solid var(--border);border-radius:16px;padding:22px;margin-bottom:20px;}
.card-title{font-size:15px;font-weight:700;margin-bottom:18px;display:flex;align-items:center;gap:8px;}


.order{display:flex;justify-content:space-between;align-items:flex-start;padding:14px 0;border-bottom:1px solid var(--border);gap:12px;flex-wrap:wrap;}
.order:last-child{border-bottom:none;}
.order-info strong{display:block;font-size:14px;}
.order-info span{color:var(--muted);font-size:12px;display:block;margin-top:2px;}
.order-acoes{display:flex;align-items:center;gap:8px;flex-shrink:0;flex-wrap:wrap;}


.badge{padding:5px 10px;border-radius:20px;font-size:11px;font-weight:700;white-space:nowrap;}
.badge-novo     {background:#EFF6FF;color:#2563EB;}
.badge-preparo  {background:#FFFBEB;color:#D97706;}
.badge-pronto   {background:#F0FFF4;color:#15803D;}
.badge-saindo   {background:#FFF7ED;color:#C2410C;}
.badge-entregue {background:#F0FDF4;color:#16A34A;}
.badge-cancelado{background:#FEF2F2;color:#DC2626;}


.whats-popup-overlay{position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:9999;display:flex;align-items:center;justify-content:center;}
.whats-popup{background:#fff;border-radius:20px;padding:28px 24px;max-width:360px;width:90%;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,.2);}
.whats-popup .wp-icon{width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,#25D366,#128C7E);display:flex;align-items:center;justify-content:center;margin:0 auto 14px;font-size:32px;}
.whats-popup h3{font-size:18px;margin-bottom:8px;}
.whats-popup p{font-size:13px;color:#6B7280;margin-bottom:20px;line-height:1.5;}
.whats-popup .wp-btns{display:flex;flex-direction:column;gap:8px;}
.whats-popup .wp-btn-green{background:linear-gradient(135deg,#25D366,#128C7E);color:#fff;border:none;border-radius:10px;padding:12px;font-size:14px;font-weight:700;cursor:pointer;text-decoration:none;display:block;}
.whats-popup .wp-btn-skip{background:#f3f4f6;color:#6B7280;border:none;border-radius:10px;padding:10px;font-size:13px;cursor:pointer;}


.status-select{border:1px solid var(--border);border-radius:8px;padding:6px 10px;font-family:'Sora',sans-serif;font-size:12px;font-weight:500;background:var(--bg);color:var(--text);cursor:pointer;outline:none;}
.status-select:focus{border-color:var(--red);}
.btn-salvar{background:var(--red);color:#fff;border:none;border-radius:8px;padding:6px 12px;font-family:'Sora',sans-serif;font-size:12px;font-weight:600;cursor:pointer;}
.btn-salvar:hover{background:var(--red-dark);}


.preco-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:14px;margin-bottom:8px;}
.preco-card{border:1px solid var(--border);border-radius:12px;padding:16px 18px;background:var(--bg);}
.preco-card-titulo{font-weight:700;font-size:14px;margin-bottom:4px;}
.preco-card-sub{font-size:12px;color:var(--muted);margin-bottom:12px;}
.preco-form{display:flex;gap:8px;align-items:center;}
.preco-input{flex:1;padding:9px 12px;border:1.5px solid var(--border);border-radius:8px;font-family:'Sora',sans-serif;font-size:14px;font-weight:600;color:var(--text);background:#fff;outline:none;transition:.2s;}
.preco-input:focus{border-color:var(--red);}
.preco-label{font-size:12px;color:var(--muted);margin-bottom:4px;display:block;}


.preview-wrap{border:1px solid var(--border);border-radius:16px;overflow:hidden;background:#fff;}
.preview-header{background:var(--red);color:#fff;padding:14px 20px;font-weight:700;font-size:14px;display:flex;align-items:center;gap:8px;}
.preview-iframe{width:100%;height:600px;border:none;display:block;}


.tabela{width:100%;border-collapse:collapse;font-size:13px;}
.tabela th{background:var(--bg);padding:10px 14px;text-align:left;font-size:11px;text-transform:uppercase;letter-spacing:.05em;color:var(--muted);border-bottom:1px solid var(--border);}
.tabela td{padding:12px 14px;border-bottom:1px solid var(--border);vertical-align:middle;}
.tabela tr:last-child td{border-bottom:none;}
.tabela tr:hover td{background:#FDFAF6;}


.alerta-ok{background:#F0FFF4;border:1px solid #86EFAC;border-radius:10px;padding:11px 16px;font-size:13px;color:#166534;margin-bottom:18px;display:flex;align-items:center;gap:8px;}


.rel-periodo{display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap;}
.rel-periodo a{padding:6px 14px;border-radius:8px;font-size:12px;font-weight:600;border:1px solid var(--border);color:var(--text);text-decoration:none;background:#fff;transition:.2s;}
.rel-periodo a.ativo{background:var(--red);color:#fff;border-color:var(--red);}
.rel-stat-cancel{background:#FEF2F2;border-color:#FECACA;}
.rel-stat-cancel h2{color:#DC2626;}
.table-rel{width:100%;border-collapse:collapse;font-size:13px;}
.table-rel th{background:var(--bg);padding:10px 14px;text-align:left;font-size:11px;text-transform:uppercase;letter-spacing:.05em;color:var(--muted);border-bottom:1px solid var(--border);}
.table-rel td{padding:11px 14px;border-bottom:1px solid var(--border);vertical-align:middle;}
.table-rel tr:last-child td{border-bottom:none;}
.table-rel tr:hover td{background:#FDFAF6;}
.tag-cancel{background:#FEF2F2;color:#DC2626;padding:3px 8px;border-radius:12px;font-size:11px;font-weight:700;}
.tag-entrada{background:#F0FFF4;color:#166534;padding:3px 8px;border-radius:12px;font-size:11px;font-weight:700;}

@media(max-width:900px){.stats{grid-template-columns:repeat(2,1fr);}}
</style>
</head>
<body>


<aside class="sidebar">
  <div class="logo">
    <div class="logo-icon">🌿</div>
    <div>
      <div class="logo-text">Água Limpa</div>
      <div class="logo-sub">Painel Administrativo</div>
    </div>
  </div>

  <nav>
    <a href="admin.php?aba=pedidos"  class="nav-item <?= $aba==='pedidos' ?'active':'' ?>">
      <i class="fa-solid fa-receipt"></i> Pedidos
    </a>
    <a href="admin.php?aba=cardapio" class="nav-item <?= $aba==='cardapio'?'active':'' ?>">
      <i class="fa-solid fa-utensils"></i> Cardápio & Preços
    </a>
    <a href="admin.php?aba=clientes" class="nav-item <?= $aba==='clientes'?'active':'' ?>">
      <i class="fa-solid fa-users"></i> Clientes
    </a>
    <a href="admin.php?aba=relatorios" class="nav-item <?= $aba==='relatorios'?'active':'' ?>">
      <i class="fa-solid fa-chart-bar"></i> Relatórios
    </a>
    <a href="cardapio.php" target="_blank" class="nav-item">
      <i class="fa-solid fa-eye"></i> Ver Site
    </a>
  </nav>

  <div class="sidebar-footer">
    <div class="user-card">
      <div class="user-avatar"><?= strtoupper(substr($adm_nome,0,1)) ?></div>
      <div>
        <div class="user-name"><?= htmlspecialchars($adm_nome) ?></div>
        <div class="user-role"><?= htmlspecialchars($adm_email) ?></div>
      </div>
    </div>
  </div>
</aside>


<main class="main">

  <div class="topbar">
    <div class="topbar-title">
      <?php if($aba==='pedidos'):  ?>📋 Pedidos
      <?php elseif($aba==='cardapio'): ?>🍱 Cardápio & Preços
      <?php elseif($aba==='clientes'): ?>👥 Clientes
      <?php elseif($aba==='relatorios'): ?>📊 Relatórios
      <?php endif; ?>
    </div>
    <div class="topbar-right">
      <span class="topbar-time" id="clock">--:--:--</span>
      <a href="cardapio.php" target="_blank" class="btn btn-verde">
        <i class="fa-solid fa-eye"></i> Ver Site
      </a>
      <a href="?sair=1" class="btn btn-ghost">
        <i class="fa-solid fa-right-from-bracket"></i> Sair
      </a>
    </div>
  </div>

  <div class="content">

    
    <div class="aba <?= $aba==='pedidos'?'active':'' ?>" id="aba-pedidos">

      
      <div class="stats">
        <div class="stat"><small>Pedidos Hoje</small><h2><?= $total_pedidos ?></h2></div>
        <div class="stat"><small>Em preparo</small><h2><?= $em_preparo ?></h2></div>
        <div class="stat"><small>Entregues</small><h2><?= $entregues ?></h2></div>
        <div class="stat"><small>Faturamento</small><h2>R$<?= number_format($faturamento,0,',','.') ?></h2></div>
      </div>

      <div class="card">
        <div class="card-title"><i class="fa-solid fa-clock-rotate-left"></i> Pedidos Recentes</div>

        <?php if (empty($pedidos)): ?>
          <p style="color:var(--muted);font-size:14px;text-align:center;padding:30px 0">
            Nenhum pedido ainda.
          </p>
        <?php else: ?>
          <?php foreach ($pedidos as $ped): ?>
          <div class="order">
            <div class="order-info">
              <strong>#<?= str_pad($ped['id'],4,'0',STR_PAD_LEFT) ?>
                — <?= htmlspecialchars($ped['cliente_nome'] ?? 'Cliente') ?></strong>
              <span><?= $ped['metodo_entrega']==='entrega'?'🛵 Entrega':'🏠 Retirada' ?>
                &nbsp;·&nbsp; R$ <?= number_format($ped['total'],2,',','.') ?></span>
              <span><?= date('d/m/Y H:i', strtotime($ped['criado_em'])) ?></span>
            </div>

            <div class="order-acoes">
              <span class="badge <?= $statusLabel[$ped['status']]['classe'] ?? 'badge-novo' ?>">
                <?= $statusLabel[$ped['status']]['texto'] ?? $ped['status'] ?>
              </span>
              <form method="POST" style="display:flex;gap:6px;align-items:center">
                <input type="hidden" name="pedido_id" value="<?= $ped['id'] ?>">
                <select name="status" class="status-select">
                  <option value="novo"          <?= $ped['status']==='novo'          ?'selected':'' ?>>Novo</option>
                  <option value="em_preparo"    <?= $ped['status']==='em_preparo'    ?'selected':'' ?>>Em preparo</option>
                  <option value="pronto"        <?= $ped['status']==='pronto'        ?'selected':'' ?>>Pronto</option>
                  <option value="saiu_entrega"  <?= $ped['status']==='saiu_entrega'  ?'selected':'' ?>>🛵 Saiu p/ entrega</option>
                  <option value="entregue"      <?= $ped['status']==='entregue'      ?'selected':'' ?>>Entregue</option>
                  <option value="cancelado"     <?= $ped['status']==='cancelado'     ?'selected':'' ?>>Cancelado</option>
                </select>
                <button type="submit" name="atualizar_status" class="btn-salvar">
                  <i class="fa-solid fa-check"></i>
                </button>
              </form>
            </div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>


    
    <div class="aba <?= $aba==='cardapio'?'active':'' ?>" id="aba-cardapio">

      <?php if (isset($_GET['ok'])): ?>
      <div class="alerta-ok">
        <i class="fa-solid fa-circle-check"></i>
        <?= $_GET['ok']==='taxa' ? 'Taxa de entrega atualizada!' : 'Preço atualizado com sucesso!' ?>
      </div>
      <?php endif; ?>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;align-items:start">

        
        <div>

          
          <div class="card">
            <div class="card-title"><i class="fa-solid fa-motorcycle"></i> Taxa de Entrega</div>
            <form method="POST">
              <label class="preco-label">Valor atual: R$ <?= number_format($taxaAtual,2,',','.') ?></label>
              <div class="preco-form">
                <input type="number" name="taxa" class="preco-input"
                       step="0.01" min="0"
                       value="<?= number_format($taxaAtual,2,'.','') ?>"
                       placeholder="Ex: 17.00">
                <button type="submit" name="salvar_taxa" class="btn-salvar">
                  <i class="fa-solid fa-check"></i> Salvar
                </button>
              </div>
            </form>
          </div>

         
          <div class="card">
            <div class="card-title"><i class="fa-solid fa-box-open"></i> Preços das Marmitas</div>
            <div class="preco-grid">
              <?php foreach ($tamanhos_db as $tam): ?>
              <div class="preco-card">
                <div class="preco-card-titulo">
                  <?= htmlspecialchars($tam['produto_nome']) ?> — <?= htmlspecialchars($tam['nome']) ?>
                </div>
                <div class="preco-card-sub">
                  Até <?= $tam['max_proteinas'] ?> proteína(s)
                  <?= $tam['inclui_salada'] ? '+ salada' : '' ?>
                </div>
                <form method="POST">
                  <input type="hidden" name="tamanho_id" value="<?= $tam['id'] ?>">
                  <input type="hidden" name="tamanho_nome" value="<?= htmlspecialchars($tam['nome']) ?>">
                  <label class="preco-label">Preço atual: R$ <?= number_format($tam['preco'],2,',','.') ?></label>
                  <div class="preco-form">
                    <input type="number" name="preco" class="preco-input"
                           step="0.01" min="0"
                           value="<?= number_format($tam['preco'],2,'.','') ?>">
                    <button type="submit" name="salvar_preco_tamanho" class="btn-salvar">
                      <i class="fa-solid fa-check"></i>
                    </button>
                  </div>
                </form>
              </div>
              <?php endforeach; ?>
            </div>
          </div>

          
          <div class="card">
            <div class="card-title"><i class="fa-solid fa-glass-water"></i> Preços das Bebidas</div>
            <div class="preco-grid">
              <?php foreach ($bebidas_db as $beb):
                $slug  = $slugsBebida[$beb['id']] ?? '';
                $preco = $precoBebida[$slug] ?? 0;
              ?>
              <div class="preco-card">
                <div class="preco-card-titulo"><?= htmlspecialchars($beb['nome']) ?></div>
                <div class="preco-card-sub">Bebida</div>
                <form method="POST">
                  <input type="hidden" name="produto_id" value="<?= $beb['id'] ?>">
                  <input type="hidden" name="slug_bebida" value="<?= htmlspecialchars($slug) ?>">
                  <label class="preco-label">Preço atual: R$ <?= number_format($preco,2,',','.') ?></label>
                  <div class="preco-form">
                    <input type="number" name="preco" class="preco-input"
                           step="0.01" min="0"
                           value="<?= number_format($preco,2,'.','') ?>">
                    <button type="submit" name="salvar_preco_bebida" class="btn-salvar">
                      <i class="fa-solid fa-check"></i>
                    </button>
                  </div>
                </form>
              </div>
              <?php endforeach; ?>
            </div>
          </div>

        </div>

        
        <div style="position:sticky;top:80px">
          <div class="preview-wrap">
            <div class="preview-header">
              <i class="fa-solid fa-eye"></i>
              Prévia do Cardápio (ao vivo)
              <button onclick="document.getElementById('preview-frame').src=document.getElementById('preview-frame').src"
                      style="margin-left:auto;background:rgba(255,255,255,.2);border:none;color:#fff;border-radius:6px;padding:4px 10px;cursor:pointer;font-size:12px;font-family:'Sora',sans-serif">
                <i class="fa-solid fa-rotate-right"></i> Atualizar
              </button>
            </div>
            <iframe id="preview-frame" src="cardapio.php" class="preview-iframe"
                    title="Prévia do cardápio"></iframe>
          </div>
        </div>

      </div>
    </div>


   
    <div class="aba <?= $aba==='clientes'?'active':'' ?>" id="aba-clientes">

      <div class="stats" style="grid-template-columns:repeat(2,1fr);max-width:500px">
        <div class="stat"><small>Total de Clientes</small><h2><?= $totalClientes ?></h2></div>
        <div class="stat"><small>Novos Hoje</small>
          <h2><?= $pdo->query("SELECT COUNT(*) FROM clientes WHERE DATE(criado_em)=CURDATE()")->fetchColumn() ?></h2>
        </div>
      </div>

      <div class="card">
        <div class="card-title"><i class="fa-solid fa-users"></i> Clientes Cadastrados</div>

        <?php if (empty($clientes)): ?>
          <p style="color:var(--muted);font-size:14px;text-align:center;padding:30px 0">
            Nenhum cliente ainda.
          </p>
        <?php else: ?>
        <div style="overflow-x:auto">
          <table class="tabela">
            <thead>
              <tr>
                <th>#</th>
                <th>Nome</th>
                <th>WhatsApp</th>
                <th>Endereço</th>
                <th>Cadastro</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($clientes as $cli): ?>
              <tr>
                <td style="color:var(--muted)"><?= $cli['id'] ?></td>
                <td><strong><?= htmlspecialchars($cli['nome']) ?></strong></td>
                <td>
                  <a href="https://wa.me/55<?= preg_replace('/\D/','',$cli['telefone']) ?>"
                     target="_blank"
                     style="color:var(--verde);text-decoration:none;display:flex;align-items:center;gap:5px">
                    <i class="fa-brands fa-whatsapp"></i>
                    <?= htmlspecialchars($cli['telefone']) ?>
                  </a>
                </td>
                <td style="color:var(--muted);font-size:12px">
                  <?= htmlspecialchars($cli['endereco'] ?? '—') ?>
                </td>
                <td style="color:var(--muted);font-size:12px">
                  <?= date('d/m/Y H:i', strtotime($cli['criado_em'])) ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>

    
    <div class="aba <?= $aba==='relatorios'?'active':'' ?>" id="aba-relatorios">

      <!-- Seletor de período -->
      <div class="rel-periodo">
        <strong style="align-self:center;font-size:13px;color:var(--muted)">Período:</strong>
        <?php foreach ([7=>'7 dias',14=>'14 dias',30=>'30 dias',90=>'90 dias'] as $d=>$label): ?>
        <a href="admin.php?aba=relatorios&periodo=<?= $d ?>"
           class="<?= $rel_periodo==$d?'ativo':'' ?>">
          <?= $label ?>
        </a>
        <?php endforeach; ?>
      </div>

      
      <div class="stats" style="grid-template-columns:repeat(4,1fr);margin-bottom:22px">
        <div class="stat">
          <small>Faturamento (<?= $rel_periodo ?>d)</small>
          <h2>R$<?= number_format($rel_total_entrada,0,',','.') ?></h2>
        </div>
        <div class="stat">
          <small>Pedidos Concluídos</small>
          <h2><?= $rel_total_pedidos ?></h2>
        </div>
        <div class="stat rel-stat-cancel">
          <small>Pedidos Cancelados</small>
          <h2><?= $rel_total_cancel ?></h2>
        </div>
        <div class="stat rel-stat-cancel">
          <small>Valor Cancelado</small>
          <h2>R$<?= number_format($rel_val_cancel,0,',','.') ?></h2>
        </div>
      </div>

      
      <div class="card" style="margin-bottom:20px">
        <div class="card-title"><i class="fa-solid fa-arrow-trend-up" style="color:var(--verde)"></i> Entradas por Dia</div>
        <?php if (empty($rel_entradas)): ?>
          <p style="color:var(--muted);font-size:14px;text-align:center;padding:24px 0">Sem dados no período.</p>
        <?php else: ?>
        <div style="overflow-x:auto">
          <table class="table-rel">
            <thead>
              <tr>
                <th>Data</th>
                <th>Pedidos</th>
                <th>Faturamento</th>
                <th>Ticket Médio</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rel_entradas as $row):
                $ticket = $row['qtd_pedidos'] > 0 ? $row['total_dia'] / $row['qtd_pedidos'] : 0;
              ?>
              <tr>
                <td><strong><?= date('d/m/Y', strtotime($row['dia'])) ?></strong>
                  <?php if($row['dia'] === date('Y-m-d')): ?>
                    <span style="font-size:11px;color:var(--red);font-weight:700"> HOJE</span>
                  <?php endif; ?>
                </td>
                <td><?= $row['qtd_pedidos'] ?> pedido<?= $row['qtd_pedidos']!=1?'s':'' ?></td>
                <td><strong>R$ <?= number_format($row['total_dia'],2,',','.') ?></strong></td>
                <td style="color:var(--muted)">R$ <?= number_format($ticket,2,',','.') ?></td>
                <td><span class="tag-entrada">✓ Concluído</span></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>

      
      <div class="card">
        <div class="card-title"><i class="fa-solid fa-ban" style="color:#DC2626"></i> Pedidos Cancelados</div>
        <?php if (empty($rel_cancelados)): ?>
          <p style="color:var(--muted);font-size:14px;text-align:center;padding:24px 0">
            Nenhum pedido cancelado no período. 🎉
          </p>
        <?php else: ?>
        <div style="overflow-x:auto">
          <table class="table-rel">
            <thead>
              <tr>
                <th>#</th>
                <th>Cliente</th>
                <th>WhatsApp</th>
                <th>Valor</th>
                <th>Data</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rel_cancelados as $ped): ?>
              <tr>
                <td style="color:var(--muted)"><?= str_pad($ped['id'],4,'0',STR_PAD_LEFT) ?></td>
                <td><strong><?= htmlspecialchars($ped['cliente_nome'] ?? '—') ?></strong></td>
                <td>
                  <?php if (!empty($ped['cliente_tel'])): ?>
                  <a href="https://wa.me/55<?= preg_replace('/\D/','',$ped['cliente_tel']) ?>"
                     target="_blank"
                     style="color:var(--verde);text-decoration:none;display:flex;align-items:center;gap:5px;font-size:12px">
                    <i class="fa-brands fa-whatsapp"></i>
                    <?= htmlspecialchars($ped['cliente_tel']) ?>
                  </a>
                  <?php else: ?>—<?php endif; ?>
                </td>
                <td>R$ <?= number_format($ped['total'],2,',','.') ?></td>
                <td style="color:var(--muted);font-size:12px"><?= date('d/m/Y H:i', strtotime($ped['criado_em'])) ?></td>
                <td><span class="tag-cancel">✕ Cancelado</span></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>

    </div>

  </div>
</main>

<?php if (!empty($_GET['whats_entrega'])): ?>

<div class="whats-popup-overlay" id="popup-entrega">
  <div class="whats-popup">
    <div class="wp-icon">🛵</div>
    <h3>Avisar o cliente?</h3>
    <p>O pedido foi marcado como <strong>Saiu para entrega</strong>.<br>
       Deseja enviar uma mensagem automática no WhatsApp do cliente?</p>
    <div class="wp-btns">
      <a href="<?= htmlspecialchars($_GET['whats_entrega']) ?>"
         target="_blank" rel="noopener"
         class="wp-btn-green"
         onclick="document.getElementById('popup-entrega').remove()">
        <i class="fa-brands fa-whatsapp"></i> Sim, avisar pelo WhatsApp
      </a>
      <button class="wp-btn-skip"
              onclick="document.getElementById('popup-entrega').remove()">
        Não, pular
      </button>
    </div>
  </div>
</div>
<?php endif; ?>

<script>

function updateClock() {
    document.getElementById('clock').textContent = new Date().toLocaleTimeString('pt-BR');
}
setInterval(updateClock, 1000);
updateClock();


<?php if (isset($_GET['ok'])): ?>
setTimeout(function() {
    var f = document.getElementById('preview-frame');
    if (f) f.src = f.src;
}, 500);
<?php endif; ?>
</script>

</body>
</html>