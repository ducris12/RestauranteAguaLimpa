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

// ── Atualizar status do pedido ───────────────────────────────
if (isset($_POST['atualizar_status'])) {
    $pedido_id  = (int)$_POST['pedido_id'];
    $status     = $_POST['status'] ?? '';
    $validos    = ['novo','em_preparo','pronto','saiu_entrega','entregue','cancelado'];
    $status_ant = '';
    if ($pedido_id > 0 && in_array($status, $validos)) {
        // Pega status anterior e dados do cliente para WhatsApp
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

        // Se mudou para saiu_entrega → gera link WhatsApp para avisar cliente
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
    // Se gerou link de WhatsApp, redireciona passando o link na URL para abrir popup
    if (!empty($link_whats_cliente)) {
        header('Location: admin.php?aba=pedidos&whats_entrega=' . urlencode($link_whats_cliente)); exit;
    }
    header('Location: admin.php?aba=pedidos'); exit;
}

// ── Helper: lê o JSON ───────────────────────────────────────
function lerJson(): array {
    $jsonPath = __DIR__ . '/dados_cardapio.json';
    if (!file_exists($jsonPath)) return [];
    $d = json_decode(file_get_contents($jsonPath), true);
    return is_array($d) ? $d : [];
}
// ── Helper: salva e sincroniza o JSON ───────────────────────
function salvarJson(array $d): void {
    $jsonPath = __DIR__ . '/dados_cardapio.json';
    file_put_contents($jsonPath, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}
function atualizarJson(array $dados): void {
    $d = lerJson(); if (!$d) return;
    if (isset($dados['taxa']))
        $d['restaurante']['taxa'] = $dados['taxa'];
    if (isset($dados['tamanho_nome'], $dados['preco_marmita'])) {
        foreach ($d['produtos']['marmitas'] ?? [] as $slug => &$m) {
            if (is_array($m['preco']) && array_key_exists($dados['tamanho_nome'], $m['preco']))
                $m['preco'][$dados['tamanho_nome']] = $dados['preco_marmita'];
        }
    }
    if (isset($dados['cat'], $dados['slug_prod'], $dados['preco_prod'])) {
        if (isset($d['produtos'][$dados['cat']][$dados['slug_prod']]))
            $d['produtos'][$dados['cat']][$dados['slug_prod']]['preco'] = $dados['preco_prod'];
    }
    salvarJson($d);
}
// ── Gera slug único ──────────────────────────────────────────
function gerarSlug(string $texto): string {
    $t = mb_strtolower(trim($texto));
    $t = str_replace(['ã','â','á','à','ä','õ','ô','ó','ò','ö','ê','é','è','ë','í','ì','ï','ú','ù','ü','ç','ñ'],
                     ['a','a','a','a','a','o','o','o','o','o','e','e','e','e','i','i','i','u','u','u','c','n'], $t);
    $t = preg_replace('/[^a-z0-9]+/', '-', $t);
    return trim($t, '-');
}


// ── Helper: salva lista de proteínas no JSON ─────────────────
function salvarProteinasJson(array $proteinas): void {
    $jsonPath = __DIR__ . '/dados_cardapio.json';
    if (!file_exists($jsonPath)) return;
    $d = json_decode(file_get_contents($jsonPath), true);
    if (!is_array($d)) return;
    $d['proteinas'] = array_values(array_filter(array_map('trim', $proteinas)));
    file_put_contents($jsonPath, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// ── Atualizar / criar / excluir proteínas ───────────────────
if (isset($_POST['salvar_proteina'])) {
    $prot_id = (int)($_POST['proteina_id'] ?? 0);
    $nome = trim($_POST['nome'] ?? '');
    if ($prot_id > 0 && $nome !== '') {
        $pdo->prepare("UPDATE proteinas SET nome = ? WHERE id = ?")->execute([$nome, $prot_id]);
    }
    $lista = $pdo->query("SELECT nome FROM proteinas ORDER BY nome")->fetchAll(PDO::FETCH_COLUMN);
    salvarProteinasJson($lista);
    header('Location: admin.php?aba=cardapio&ok=proteina'); exit;
}
if (isset($_POST['adicionar_proteina'])) {
    $nome = trim($_POST['nome'] ?? '');
    if ($nome !== '') {
        $pdo->prepare("INSERT INTO proteinas (nome, ativo) VALUES (?, 1)")->execute([$nome]);
    }
    $lista = $pdo->query("SELECT nome FROM proteinas WHERE ativo = 1 ORDER BY nome")->fetchAll(PDO::FETCH_COLUMN);
    salvarProteinasJson($lista);
    header('Location: admin.php?aba=cardapio&ok=proteina'); exit;
}
if (isset($_POST['excluir_proteina'])) {
    $prot_id = (int)($_POST['proteina_id'] ?? 0);
    if ($prot_id > 0) {
        $pdo->prepare("DELETE FROM proteinas WHERE id = ?")->execute([$prot_id]);
    }
    $lista = $pdo->query("SELECT nome FROM proteinas ORDER BY nome")->fetchAll(PDO::FETCH_COLUMN);
    salvarProteinasJson($lista);
    header('Location: admin.php?aba=cardapio&ok=proteina'); exit;
}

// ── Atualizar preço do tamanho (marmita) ────────────────────
if (isset($_POST['salvar_preco_tamanho'])) {
    $tam_id      = (int)$_POST['tamanho_id'];
    $preco       = (float)str_replace(',', '.', $_POST['preco'] ?? 0);
    $tamanho_nome = trim($_POST['tamanho_nome'] ?? '');

    if ($tam_id > 0 && $preco > 0) {
        // Atualiza no banco
        $pdo->prepare("UPDATE tamanhos SET preco = ? WHERE id = ?")
            ->execute([$preco, $tam_id]);

        // Sincroniza no JSON
        atualizarJson(['tamanho_nome' => $tamanho_nome, 'preco_marmita' => $preco]);
    }
    header('Location: admin.php?aba=cardapio&ok=preco'); exit;
}

// ── Atualizar preço da bebida ────────────────────────────────
if (isset($_POST['salvar_preco_bebida'])) {
    $prod_id    = (int)$_POST['produto_id'];
    $preco      = (float)str_replace(',', '.', $_POST['preco'] ?? 0);
    $slug_bebida = trim($_POST['slug_bebida'] ?? '');

    if ($prod_id > 0 && $preco > 0) {
        // Atualiza no banco
        $pdo->prepare("UPDATE produtos SET preco = ?, atualizado_em = NOW() WHERE id = ?")
            ->execute([$preco, $prod_id]);

        // Sincroniza no JSON
        atualizarJson(['slug_bebida' => $slug_bebida, 'preco_bebida' => $preco]);
    }
    header('Location: admin.php?aba=cardapio&ok=preco'); exit;
}

// ── Atualizar taxa de entrega ────────────────────────────────
if (isset($_POST['salvar_taxa'])) {
    $taxa = (float)str_replace(',', '.', $_POST['taxa'] ?? 0);
    if ($taxa >= 0) {
        // Atualiza no banco
        $pdo->prepare("UPDATE restaurante SET taxa_entrega = ? WHERE id = 1")
            ->execute([$taxa]);

        // Sincroniza no JSON
        atualizarJson(['taxa' => $taxa]);
    }
    header('Location: admin.php?aba=cardapio&ok=taxa'); exit;
}

// ── NOVA CATEGORIA ──────────────────────────────────────────
if (isset($_POST['nova_categoria'])) {
    $cat_nome = trim($_POST['cat_nome'] ?? '');
    if ($cat_nome !== '') {
        $slug_cat = gerarSlug($cat_nome);
        $d = lerJson();
        if (!isset($d['produtos'][$slug_cat])) {
            $d['produtos'][$slug_cat] = [];
        }
        salvarJson($d);
    }
    header('Location: admin.php?aba=cardapio&ok=cat'); exit;
}

// ── EXCLUIR CATEGORIA ───────────────────────────────────────
if (isset($_POST['excluir_categoria'])) {
    $slug_cat = trim($_POST['slug_cat'] ?? '');
    if ($slug_cat && !in_array($slug_cat, ['marmitas'])) { // protege marmitas
        $d = lerJson();
        unset($d['produtos'][$slug_cat]);
        salvarJson($d);
    }
    header('Location: admin.php?aba=cardapio&ok=cat'); exit;
}

// ── NOVO PRODUTO ─────────────────────────────────────────────
if (isset($_POST['novo_produto'])) {
    $cat   = trim($_POST['cat'] ?? '');
    $nome  = trim($_POST['prod_nome'] ?? '');
    $desc  = trim($_POST['prod_desc'] ?? '');
    $preco = (float)str_replace(',', '.', $_POST['prod_preco'] ?? 0);
    $img   = trim($_POST['prod_img'] ?? '');
    $sabores_raw = trim($_POST['prod_sabores'] ?? '');
    if ($cat && $nome && $preco > 0) {
        $slug = gerarSlug($nome);
        $d = lerJson();
        // Garante slug único dentro da categoria
        $base = $slug; $i = 2;
        while (isset($d['produtos'][$cat][$slug])) { $slug = $base . '-' . $i++; }
        $prod = [
            'nome'      => $nome,
            'descricao' => $desc,
            'preco'     => $preco,
            'img'       => $img ?: 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=600&q=80',
            'tipo'      => 'bebida',
        ];
        if ($sabores_raw) {
            $prod['sabores'] = array_values(array_filter(array_map('trim', explode("
", $sabores_raw))));
        }
        $d['produtos'][$cat][$slug] = $prod;
        salvarJson($d);
    }
    header('Location: admin.php?aba=cardapio&ok=prod'); exit;
}

// ── EDITAR PRODUTO ───────────────────────────────────────────
if (isset($_POST['editar_produto'])) {
    $cat   = trim($_POST['cat'] ?? '');
    $slug  = trim($_POST['slug'] ?? '');
    $nome  = trim($_POST['prod_nome'] ?? '');
    $desc  = trim($_POST['prod_desc'] ?? '');
    $preco = (float)str_replace(',', '.', $_POST['prod_preco'] ?? 0);
    $img   = trim($_POST['prod_img'] ?? '');
    $sabores_raw = trim($_POST['prod_sabores'] ?? '');
    if ($cat && $slug) {
        $d = lerJson();
        if (isset($d['produtos'][$cat][$slug])) {
            $p = &$d['produtos'][$cat][$slug];
            if ($nome)  $p['nome']      = $nome;
            if ($desc)  $p['descricao'] = $desc;
            if ($preco > 0) $p['preco'] = $preco;
            if ($img)   $p['img']       = $img;
            if ($sabores_raw !== '') {
                $p['sabores'] = array_values(array_filter(array_map('trim', explode("
", $sabores_raw))));
            } else {
                unset($p['sabores']);
            }
        }
        salvarJson($d);
    }
    header('Location: admin.php?aba=cardapio&ok=prod'); exit;
}

// ── EXCLUIR PRODUTO ──────────────────────────────────────────
if (isset($_POST['excluir_produto'])) {
    $cat  = trim($_POST['cat'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    if ($cat && $slug) {
        $d = lerJson();
        unset($d['produtos'][$cat][$slug]);
        salvarJson($d);
    }
    header('Location: admin.php?aba=cardapio&ok=prod'); exit;
}

// ── Dados do admin ───────────────────────────────────────────
$adm_nome  = $_SESSION['adm_nome']  ?? 'Administrador';
$adm_email = $_SESSION['adm_email'] ?? '';
$aba       = $_GET['aba'] ?? 'pedidos';

// ── Estatísticas ─────────────────────────────────────────────
$resumo        = $pdo->query("SELECT * FROM vw_resumo_hoje")->fetch();
$total_pedidos = $resumo['total_pedidos'] ?? 0;
$em_preparo    = $resumo['em_preparo']    ?? 0;
$entregues     = $resumo['entregues']     ?? 0;
$faturamento   = $resumo['faturamento']   ?? 0;

// ── Pedidos recentes ─────────────────────────────────────────
$pedidos = $pdo->query("
    SELECT p.id, p.status, p.metodo_entrega, p.total, p.criado_em,
           c.nome AS cliente_nome, c.telefone AS cliente_tel
    FROM pedidos p
    LEFT JOIN clientes c ON c.id = p.cliente_id
    ORDER BY p.criado_em DESC LIMIT 30
")->fetchAll();

// ── Clientes ─────────────────────────────────────────────────
$clientes      = $pdo->query("SELECT * FROM clientes ORDER BY criado_em DESC LIMIT 50")->fetchAll();
$totalClientes = $pdo->query("SELECT COUNT(*) FROM clientes")->fetchColumn();

// ── Relatórios ───────────────────────────────────────────────
$rel_periodo = $_GET['periodo'] ?? '7';   // dias

// Faturamento por dia (entradas)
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

// Pedidos cancelados
$rel_cancelados = $pdo->query("
    SELECT p.id, p.total, p.criado_em,
           c.nome AS cliente_nome, c.telefone AS cliente_tel
    FROM pedidos p
    LEFT JOIN clientes c ON c.id = p.cliente_id
    WHERE p.status = 'cancelado'
      AND p.criado_em >= CURDATE() - INTERVAL {$rel_periodo} DAY
    ORDER BY p.criado_em DESC
")->fetchAll();

// Totais resumidos
$rel_total_entrada = array_sum(array_column($rel_entradas, 'total_dia'));
$rel_total_pedidos = array_sum(array_column($rel_entradas, 'qtd_pedidos'));
$rel_total_cancel  = count($rel_cancelados);
$rel_val_cancel    = $pdo->query("
    SELECT COALESCE(SUM(total),0) FROM pedidos
    WHERE status='cancelado'
      AND criado_em >= CURDATE() - INTERVAL {$rel_periodo} DAY
")->fetchColumn();

// ── Cardápio: tamanhos das marmitas ──────────────────────────
$proteinas_db = $pdo->query("SELECT id, nome FROM proteinas ORDER BY nome")->fetchAll();

$tamanhos_db = $pdo->query("
    SELECT t.id, t.nome, t.preco, t.max_proteinas, t.inclui_salada, p.nome AS produto_nome
    FROM tamanhos t
    JOIN produtos p ON p.id = t.produto_id
    ORDER BY t.preco ASC
")->fetchAll();

// ── Lê cardápio inteiro do JSON ──────────────────────────────
$dj = lerJson();
$taxaAtual = $dj['restaurante']['taxa'] ?? 6.00;
$produtosJson = $dj['produtos'] ?? [];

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

/* SIDEBAR */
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

/* MAIN */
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

/* ABA */
.aba{display:none;}
.aba.active{display:block;}

/* STATS */
.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:22px;}
.stat{background:#fff;border:1px solid var(--border);border-radius:16px;padding:20px 24px;}
.stat small{color:var(--muted);text-transform:uppercase;font-size:11px;letter-spacing:.05em;}
.stat h2{margin-top:6px;font-size:30px;}

/* CARD */
.card{background:#fff;border:1px solid var(--border);border-radius:16px;padding:22px;margin-bottom:20px;}
.card-title{font-size:15px;font-weight:700;margin-bottom:18px;display:flex;align-items:center;gap:8px;}

/* PEDIDOS */
.order{display:flex;justify-content:space-between;align-items:flex-start;padding:14px 0;border-bottom:1px solid var(--border);gap:12px;flex-wrap:wrap;}
.order:last-child{border-bottom:none;}
.order-info strong{display:block;font-size:14px;}
.order-info span{color:var(--muted);font-size:12px;display:block;margin-top:2px;}
.order-acoes{display:flex;align-items:center;gap:8px;flex-shrink:0;flex-wrap:wrap;}

/* BADGES */
.badge{padding:5px 10px;border-radius:20px;font-size:11px;font-weight:700;white-space:nowrap;}
.badge-novo     {background:#EFF6FF;color:#2563EB;}
.badge-preparo  {background:#FFFBEB;color:#D97706;}
.badge-pronto   {background:#F0FFF4;color:#15803D;}
.badge-saindo   {background:#FFF7ED;color:#C2410C;}
.badge-entregue {background:#F0FDF4;color:#16A34A;}
.badge-cancelado{background:#FEF2F2;color:#DC2626;}

/* POPUP WhatsApp Entrega */
.whats-popup-overlay{position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:9999;display:flex;align-items:center;justify-content:center;}
.whats-popup{background:#fff;border-radius:20px;padding:28px 24px;max-width:360px;width:90%;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,.2);}
.whats-popup .wp-icon{width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,#25D366,#128C7E);display:flex;align-items:center;justify-content:center;margin:0 auto 14px;font-size:32px;}
.whats-popup h3{font-size:18px;margin-bottom:8px;}
.whats-popup p{font-size:13px;color:#6B7280;margin-bottom:20px;line-height:1.5;}
.whats-popup .wp-btns{display:flex;flex-direction:column;gap:8px;}
.whats-popup .wp-btn-green{background:linear-gradient(135deg,#25D366,#128C7E);color:#fff;border:none;border-radius:10px;padding:12px;font-size:14px;font-weight:700;cursor:pointer;text-decoration:none;display:block;}
.whats-popup .wp-btn-skip{background:#f3f4f6;color:#6B7280;border:none;border-radius:10px;padding:10px;font-size:13px;cursor:pointer;}

/* FORM INLINE */
.status-select{border:1px solid var(--border);border-radius:8px;padding:6px 10px;font-family:'Sora',sans-serif;font-size:12px;font-weight:500;background:var(--bg);color:var(--text);cursor:pointer;outline:none;}
.status-select:focus{border-color:var(--red);}
.btn-salvar{background:var(--red);color:#fff;border:none;border-radius:8px;padding:6px 12px;font-family:'Sora',sans-serif;font-size:12px;font-weight:600;cursor:pointer;}
.btn-salvar:hover{background:var(--red-dark);}

/* CARDÁPIO EDITOR */
.preco-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:14px;margin-bottom:8px;}
.preco-card{border:1px solid var(--border);border-radius:12px;padding:16px 18px;background:var(--bg);}
.preco-card-titulo{font-weight:700;font-size:14px;margin-bottom:4px;}
.preco-card-sub{font-size:12px;color:var(--muted);margin-bottom:12px;}
.preco-form{display:flex;gap:8px;align-items:center;}
.preco-input{flex:1;padding:9px 12px;border:1.5px solid var(--border);border-radius:8px;font-family:'Sora',sans-serif;font-size:14px;font-weight:600;color:var(--text);background:#fff;outline:none;transition:.2s;}
.preco-input:focus{border-color:var(--red);}
.preco-label{font-size:12px;color:var(--muted);margin-bottom:4px;display:block;}

/* PREVIEW CARDÁPIO */
.preview-wrap{border:1px solid var(--border);border-radius:16px;overflow:hidden;background:#fff;}
.preview-header{background:var(--red);color:#fff;padding:14px 20px;font-weight:700;font-size:14px;display:flex;align-items:center;gap:8px;}
.preview-iframe{width:100%;height:600px;border:none;display:block;}

/* CLIENTES TABLE */
.tabela{width:100%;border-collapse:collapse;font-size:13px;}
.tabela th{background:var(--bg);padding:10px 14px;text-align:left;font-size:11px;text-transform:uppercase;letter-spacing:.05em;color:var(--muted);border-bottom:1px solid var(--border);}
.tabela td{padding:12px 14px;border-bottom:1px solid var(--border);vertical-align:middle;}
.tabela tr:last-child td{border-bottom:none;}
.tabela tr:hover td{background:#FDFAF6;}

/* ALERTA OK */
.alerta-ok{background:#F0FFF4;border:1px solid #86EFAC;border-radius:10px;padding:11px 16px;font-size:13px;color:#166534;margin-bottom:18px;display:flex;align-items:center;gap:8px;}

/* RELATÓRIOS */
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

/* GERENCIADOR DE CARDÁPIO */
.cat-bloco{border:1.5px solid var(--border);border-radius:14px;margin-bottom:22px;overflow:hidden;background:#fff;}
.cat-header{display:flex;align-items:center;justify-content:space-between;padding:14px 20px;background:var(--bg);border-bottom:1px solid var(--border);gap:10px;flex-wrap:wrap;}
.cat-titulo{font-weight:700;font-size:15px;display:flex;align-items:center;gap:8px;}
.cat-acoes{display:flex;gap:6px;align-items:center;flex-wrap:wrap;}
.cat-body{padding:18px 20px;}
.prod-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(270px,1fr));gap:14px;}
.prod-card{border:1px solid var(--border);border-radius:12px;background:var(--bg);overflow:hidden;}
.prod-card-img{width:100%;height:90px;object-fit:cover;display:block;}
.prod-card-body{padding:12px 14px;}
.prod-card-nome{font-weight:700;font-size:13px;margin-bottom:2px;}
.prod-card-preco{font-size:13px;color:var(--verde);font-weight:700;margin-bottom:6px;}
.prod-card-acoes{display:flex;gap:6px;margin-top:8px;}
.btn-edit{background:#EFF6FF;color:#1D4ED8;border:none;border-radius:7px;padding:5px 10px;font-size:12px;font-weight:600;cursor:pointer;font-family:'Sora',sans-serif;}
.btn-del{background:#FEF2F2;color:#DC2626;border:none;border-radius:7px;padding:5px 10px;font-size:12px;font-weight:600;cursor:pointer;font-family:'Sora',sans-serif;}
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:9000;align-items:center;justify-content:center;}
.modal-overlay.aberto{display:flex;}
.modal-box{background:#fff;border-radius:18px;padding:28px;width:100%;max-width:480px;max-height:90vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,.2);}
.modal-box h3{font-size:16px;font-weight:700;margin-bottom:18px;}
.campo{margin-bottom:14px;}
.campo label{display:block;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);margin-bottom:5px;}
.campo input,.campo textarea{width:100%;padding:9px 12px;border:1.5px solid var(--border);border-radius:8px;font-family:'Sora',sans-serif;font-size:13px;color:var(--text);outline:none;transition:.2s;background:#fff;}
.campo input:focus,.campo textarea:focus{border-color:var(--red);}
.campo textarea{resize:vertical;min-height:70px;}
.modal-btns{display:flex;gap:8px;margin-top:18px;}
.btn-fechar-modal{background:var(--bg);border:1px solid var(--border);border-radius:8px;padding:9px 16px;font-family:'Sora',sans-serif;font-size:13px;font-weight:600;cursor:pointer;color:var(--text);}
.add-prod-btn{border:2px dashed var(--border);border-radius:12px;padding:20px;display:flex;align-items:center;justify-content:center;gap:8px;color:var(--muted);font-size:13px;font-weight:600;cursor:pointer;background:#fff;width:100%;transition:.2s;}
.add-prod-btn:hover{border-color:var(--red);color:var(--red);background:var(--red-light);}
</style>
</head>
<body>

<!-- SIDEBAR -->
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

<!-- MAIN -->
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

    <!-- ══════════════════════════════════════════
         ABA: PEDIDOS
    ══════════════════════════════════════════ -->
    <div class="aba <?= $aba==='pedidos'?'active':'' ?>" id="aba-pedidos">

      <!-- Stats -->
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


    <!-- ══════════════════════════════════════════
         ABA: CARDÁPIO & PREÇOS
    ══════════════════════════════════════════ -->
    <div class="aba <?= $aba==='cardapio'?'active':'' ?>" id="aba-cardapio">

      <?php if (isset($_GET['ok'])): ?>
      <div class="alerta-ok">
        <i class="fa-solid fa-circle-check"></i>
        <?php
          $msgs = ['cat'=>'Categoria salva!','prod'=>'Produto salvo!','taxa'=>'Taxa atualizada!','proteina'=>'Proteína salva!','preco'=>'Preço atualizado!'];
          echo $msgs[$_GET['ok']] ?? 'Salvo com sucesso!';
        ?>
      </div>
      <?php endif; ?>

      <div style="display:grid;grid-template-columns:1fr 380px;gap:24px;align-items:start">

        <!-- COLUNA ESQUERDA: GERENCIADOR -->
        <div>

          <!-- Taxa de entrega -->
          <div class="card" style="margin-bottom:22px">
            <div class="card-title"><i class="fa-solid fa-motorcycle"></i> Taxa de Entrega</div>
            <form method="POST">
              <label class="preco-label">Valor atual: R$ <?= number_format($taxaAtual,2,',','.') ?></label>
              <div class="preco-form">
                <input type="number" name="taxa" class="preco-input" step="0.01" min="0"
                       value="<?= number_format($taxaAtual,2,'.','') ?>" placeholder="Ex: 6.00">
                <button type="submit" name="salvar_taxa" class="btn-salvar">
                  <i class="fa-solid fa-check"></i> Salvar
                </button>
              </div>
            </form>
          </div>

          <!-- Proteínas -->
          <?php $editando_prot = (int)($_GET['editar_prot'] ?? 0); ?>
          <div class="cat-bloco" style="margin-bottom:22px">
            <div class="cat-header">
              <div class="cat-titulo">🥩 Proteínas das Marmitas
                <span style="font-size:11px;font-weight:400;color:var(--muted)">(<?= count($proteinas_db) ?> itens)</span>
              </div>
            </div>
            <div class="cat-body">
              <div class="prod-grid">

                <?php foreach ($proteinas_db as $prot): ?>
                <div class="prod-card">
                  <div class="prod-card-body" style="padding:16px">
                    <?php if ($editando_prot === (int)$prot['id']): ?>
                      <!-- FORMULÁRIO DE EDIÇÃO INLINE -->
                      <form method="POST" style="margin:0">
                        <input type="hidden" name="proteina_id" value="<?= $prot['id'] ?>">
                        <div class="campo" style="margin-bottom:10px">
                          <label>Nome</label>
                          <input type="text" name="nome" class="preco-input"
                                 value="<?= htmlspecialchars($prot['nome']) ?>" required>
                        </div>
                        <div style="display:flex;gap:6px">
                          <button type="submit" name="salvar_proteina" class="btn-salvar" style="flex:1">
                            <i class="fa-solid fa-check"></i> Salvar
                          </button>
                          <a href="admin.php?aba=cardapio" class="btn-edit" style="text-decoration:none">
                            <i class="fa-solid fa-xmark"></i> Cancelar
                          </a>
                        </div>
                      </form>
                    <?php else: ?>
                      <!-- VISUALIZAÇÃO -->
                      <div class="prod-card-nome" style="font-size:14px;margin-bottom:10px">
                        🥩 <?= htmlspecialchars($prot['nome']) ?>
                      </div>
                      <div class="prod-card-acoes">
                        <a href="admin.php?aba=cardapio&editar_prot=<?= $prot['id'] ?>"
                           class="btn-edit">
                          <i class="fa-solid fa-pen"></i> Editar
                        </a>
                        <form method="POST" style="margin:0">
                          <input type="hidden" name="proteina_id" value="<?= $prot['id'] ?>">
                          <button type="submit" name="excluir_proteina" class="btn-del"
                                  onclick="return confirm('Excluir esta proteína?')">
                            <i class="fa-solid fa-trash"></i>
                          </button>
                        </form>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
                <?php endforeach; ?>

                <!-- CARD DE ADICIONAR NOVA PROTEÍNA -->
                <?php if (isset($_GET['nova_prot'])): ?>
                <div class="prod-card">
                  <div class="prod-card-body" style="padding:16px">
                    <form method="POST" style="margin:0">
                      <div class="campo" style="margin-bottom:10px">
                        <label>Nova proteína</label>
                        <input type="text" name="nome" class="preco-input"
                               placeholder="Ex: Frango Grelhado" required autofocus>
                      </div>
                      <div style="display:flex;gap:6px">
                        <button type="submit" name="adicionar_proteina" class="btn-salvar" style="flex:1">
                          <i class="fa-solid fa-plus"></i> Adicionar
                        </button>
                        <a href="admin.php?aba=cardapio" class="btn-edit" style="text-decoration:none">
                          <i class="fa-solid fa-xmark"></i>
                        </a>
                      </div>
                    </form>
                  </div>
                </div>
                <?php else: ?>
                <a href="admin.php?aba=cardapio&nova_prot=1" class="add-prod-btn" style="text-decoration:none">
                  <i class="fa-solid fa-plus"></i> Adicionar proteína
                </a>
                <?php endif; ?>

              </div>
            </div>
          </div>

          <!-- Preços das Marmitas -->
          <div class="card" style="margin-bottom:22px">
            <div class="card-title"><i class="fa-solid fa-box-open"></i> Preços das Marmitas</div>
            <div class="preco-grid">
              <?php foreach ($tamanhos_db as $tam): ?>
              <div class="preco-card">
                <div class="preco-card-titulo"><?= htmlspecialchars($tam['produto_nome']) ?> — <?= htmlspecialchars($tam['nome']) ?></div>
                <div class="preco-card-sub">Até <?= $tam['max_proteinas'] ?> proteína(s)<?= $tam['inclui_salada']?' + salada':'' ?></div>
                <form method="POST">
                  <input type="hidden" name="tamanho_id" value="<?= $tam['id'] ?>">
                  <input type="hidden" name="tamanho_nome" value="<?= htmlspecialchars($tam['nome']) ?>">
                  <label class="preco-label">Preço: R$ <?= number_format($tam['preco'],2,',','.') ?></label>
                  <div class="preco-form">
                    <input type="number" name="preco" class="preco-input" step="0.01" min="0" value="<?= number_format($tam['preco'],2,'.','') ?>">
                    <button type="submit" name="salvar_preco_tamanho" class="btn-salvar"><i class="fa-solid fa-check"></i></button>
                  </div>
                </form>
              </div>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- ═══ GERENCIADOR DE CATEGORIAS & PRODUTOS ═══ -->
          <?php
          $icones = ['marmitas'=>'🍱','sucos'=>'🍹','agua'=>'💧','refrigerantes'=>'🥤'];
          $labels = ['marmitas'=>'Marmitas','sucos'=>'Sucos','agua'=>'Água','refrigerantes'=>'Refrigerantes'];
          foreach ($produtosJson as $slug_cat => $prods_cat):
            if ($slug_cat === 'marmitas') continue; // marmitas já editadas acima
            $icone_cat = $icones[$slug_cat] ?? '📦';
            $label_cat = $labels[$slug_cat] ?? ucfirst($slug_cat);
          ?>
          <div class="cat-bloco">
            <div class="cat-header">
              <div class="cat-titulo"><?= $icone_cat ?> <?= htmlspecialchars($label_cat) ?>
                <span style="font-size:11px;font-weight:400;color:var(--muted)">(<?= count($prods_cat) ?> produtos)</span>
              </div>
              <div class="cat-acoes">
                <button type="button" class="btn btn-verde" style="font-size:12px;padding:6px 12px"
                        onclick="abrirModalProd('<?= $slug_cat ?>', '', '')">
                  <i class="fa-solid fa-plus"></i> Novo produto
                </button>
                <?php if (!in_array($slug_cat,['marmitas','sucos','agua','refrigerantes'])): ?>
                <form method="POST" style="margin:0" onsubmit="return confirm('Excluir toda a categoria?')">
                  <input type="hidden" name="slug_cat" value="<?= $slug_cat ?>">
                  <button type="submit" name="excluir_categoria" class="btn" style="background:#FEF2F2;color:#DC2626;border:1px solid #FECACA;font-size:12px;padding:6px 12px">
                    <i class="fa-solid fa-trash"></i> Excluir categoria
                  </button>
                </form>
                <?php endif; ?>
              </div>
            </div>
            <div class="cat-body">
              <div class="prod-grid">
                <?php foreach ($prods_cat as $slug_prod => $prod):
                  $preco_prod = is_array($prod['preco']) ? reset($prod['preco']) : $prod['preco'];
                  $sabores_prod = implode("
", $prod['sabores'] ?? []);
                ?>
                <div class="prod-card">
                  <img class="prod-card-img" src="<?= htmlspecialchars($prod['img'] ?? '') ?>" alt="">
                  <div class="prod-card-body">
                    <div class="prod-card-nome"><?= htmlspecialchars($prod['nome']) ?></div>
                    <div class="prod-card-preco">R$ <?= number_format((float)$preco_prod,2,',','.') ?></div>
                    <?php if (!empty($prod['sabores'])): ?>
                      <div style="font-size:11px;color:var(--muted)"><?= count($prod['sabores']) ?> sabor(es)</div>
                    <?php endif; ?>
                    <div class="prod-card-acoes">
                      <button class="btn-edit" type="button"
                        onclick="abrirModalProd('<?= $slug_cat ?>','<?= $slug_prod ?>',
                          <?= htmlspecialchars(json_encode([
                            'nome'    => $prod['nome'],
                            'desc'    => $prod['descricao'] ?? '',
                            'preco'   => $preco_prod,
                            'img'     => $prod['img'] ?? '',
                            'sabores' => $sabores_prod,
                          ]), ENT_QUOTES) ?>)">
                        <i class="fa-solid fa-pen"></i> Editar
                      </button>
                      <form method="POST" style="margin:0" onsubmit="return confirm('Excluir produto?')">
                        <input type="hidden" name="cat"  value="<?= $slug_cat ?>">
                        <input type="hidden" name="slug" value="<?= $slug_prod ?>">
                        <button type="submit" name="excluir_produto" class="btn-del">
                          <i class="fa-solid fa-trash"></i>
                        </button>
                      </form>
                    </div>
                  </div>
                </div>
                <?php endforeach; ?>
                <!-- Botão adicionar produto inline -->
                <button class="add-prod-btn" type="button" onclick="abrirModalProd('<?= $slug_cat ?>', '', '')">
                  <i class="fa-solid fa-plus"></i> Adicionar produto
                </button>
              </div>
            </div>
          </div>
          <?php endforeach; ?>

          <!-- Nova Categoria -->
          <div class="card">
            <div class="card-title"><i class="fa-solid fa-folder-plus"></i> Nova Categoria</div>
            <form method="POST" style="display:flex;gap:8px">
              <input type="text" name="cat_nome" class="preco-input" style="flex:1" placeholder="Ex: Sobremesas, Lanches…">
              <button type="submit" name="nova_categoria" class="btn-salvar"><i class="fa-solid fa-plus"></i> Criar</button>
            </form>
          </div>

        </div><!-- /col esquerda -->

        <!-- COLUNA DIREITA: PREVIEW -->
        <div style="position:sticky;top:80px">
          <div class="preview-wrap">
            <div class="preview-header">
              <i class="fa-solid fa-eye"></i> Prévia ao Vivo
              <button onclick="document.getElementById('preview-frame').src=document.getElementById('preview-frame').src"
                      style="margin-left:auto;background:rgba(255,255,255,.2);border:none;color:#fff;border-radius:6px;padding:4px 10px;cursor:pointer;font-size:12px;font-family:'Sora',sans-serif">
                <i class="fa-solid fa-rotate-right"></i> Atualizar
              </button>
            </div>
            <iframe id="preview-frame" src="cardapio.php" class="preview-iframe" title="Prévia do cardápio"></iframe>
          </div>
        </div>

      </div><!-- /grid -->
    </div>


    <!-- ══════════════════════════════════════════
         ABA: CLIENTES
    ══════════════════════════════════════════ -->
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

    <!-- ══════════════════════════════════════════
         ABA: RELATÓRIOS
    ══════════════════════════════════════════ -->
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

      <!-- Cards de resumo -->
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

      <!-- Tabela de entradas por dia -->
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

      <!-- Tabela de pedidos cancelados -->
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

  </div><!-- /content -->
</main>

<?php if (!empty($_GET['whats_entrega'])): ?>
<!-- POPUP: pedido saiu para entrega -->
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
// Relógio
function updateClock() {
    document.getElementById('clock').textContent = new Date().toLocaleTimeString('pt-BR');
}
setInterval(updateClock, 1000);
updateClock();

// Atualiza iframe do cardápio após salvar preço (com delay para o PHP processar)
<?php if (isset($_GET['ok'])): ?>
setTimeout(function() {
    var f = document.getElementById('preview-frame');
    if (f) f.src = f.src;
}, 500);
<?php endif; ?>
</script>


<!-- MODAL: CRIAR / EDITAR PRODUTO -->
<div class="modal-overlay" id="modal-prod">
  <div class="modal-box">
    <h3 id="modal-prod-titulo">Novo Produto</h3>
    <form method="POST" id="form-prod">
      <input type="hidden" name="cat"  id="mp-cat">
      <input type="hidden" name="slug" id="mp-slug">
      <div class="campo">
        <label>Nome do produto *</label>
        <input type="text" name="prod_nome" id="mp-nome" placeholder="Ex: Suco de Goiaba" required>
      </div>
      <div class="campo">
        <label>Descrição</label>
        <textarea name="prod_desc" id="mp-desc" placeholder="Breve descrição para o cliente"></textarea>
      </div>
      <div class="campo">
        <label>Preço (R$) *</label>
        <input type="number" name="prod_preco" id="mp-preco" step="0.01" min="0.01" placeholder="Ex: 8.50" required>
      </div>
      <div class="campo">
        <label>URL da Imagem</label>
        <input type="url" name="prod_img" id="mp-img" placeholder="https://...">
      </div>
      <div class="campo">
        <label>Sabores (um por linha, deixe em branco se não tiver)</label>
        <textarea name="prod_sabores" id="mp-sabores" placeholder="Coca-Cola&#10;Guaraná&#10;Sprite" style="min-height:90px"></textarea>
      </div>
      <div class="modal-btns">
        <button type="submit" id="mp-submit" class="btn btn-primary" style="flex:1">
          <i class="fa-solid fa-check"></i> Salvar
        </button>
        <button type="button" class="btn-fechar-modal" onclick="fecharModalProd()">Cancelar</button>
      </div>
    </form>
  </div>
</div>

<script>
function abrirModalProd(cat, slug, dados) {
  document.getElementById('mp-cat').value   = cat;
  document.getElementById('mp-slug').value  = slug || '';
  var novo = !slug;
  document.getElementById('modal-prod-titulo').textContent = novo ? 'Novo Produto' : 'Editar Produto';
  document.getElementById('mp-submit').innerHTML = novo
    ? '<i class="fa-solid fa-plus"></i> Criar produto'
    : '<i class="fa-solid fa-check"></i> Salvar alterações';
  document.getElementById('form-prod').querySelector('[name=prod_nome]').value   = dados ? (dados.nome   || '') : '';
  document.getElementById('mp-desc').value    = dados ? (dados.desc    || '') : '';
  document.getElementById('mp-preco').value   = dados ? (dados.preco   || '') : '';
  document.getElementById('mp-img').value     = dados ? (dados.img     || '') : '';
  document.getElementById('mp-sabores').value = dados ? (dados.sabores || '') : '';
  // Define qual action usar
  var btn = document.getElementById('mp-submit');
  btn.closest('form').querySelectorAll('button[type=submit]')[0]
    .name = novo ? 'novo_produto' : 'editar_produto';
  document.getElementById('modal-prod').classList.add('aberto');
}
function fecharModalProd() {
  document.getElementById('modal-prod').classList.remove('aberto');
}
document.getElementById('modal-prod').addEventListener('click', function(e){
  if (e.target === this) fecharModalProd();
});
// Fix: garante que o button name muda corretamente
document.getElementById('form-prod').addEventListener('submit', function() {
  var slug = document.getElementById('mp-slug').value;
  this.querySelector('button[type=submit]').name = slug ? 'editar_produto' : 'novo_produto';
});
</script>


</body>
</html>