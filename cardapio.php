<?php
session_start();
require_once __DIR__ . '/conexao.php';

// ── Carrega dados do cardápio ────────────────────────────────
define('DADOS_JSON', __DIR__ . '/dados_cardapio.json');
if (file_exists(DADOS_JSON)) {
    $d = json_decode(file_get_contents(DADOS_JSON), true);
    if (is_array($d)) {
        $restaurante = $d['restaurante'] ?? [];
        $produtos    = $d['produtos']    ?? [];
        $proteinas   = $d['proteinas']   ?? [];
        $tamanhos    = $d['tamanhos']    ?? [];
    }
}
if (!isset($restaurante)) include 'dados.php';

// ── Sessão ───────────────────────────────────────────────────
if (!isset($_SESSION['carrinho']))  $_SESSION['carrinho']  = [];
if (!isset($_SESSION['cliente']))   $_SESSION['cliente']   = [];
if (!isset($_SESSION['metodo']))    $_SESSION['metodo']    = 'retirada';
if (!isset($_SESSION['pagamento'])) $_SESSION['pagamento'] = '';

// ── Ações do carrinho ────────────────────────────────────────
if (isset($_GET['acao'])) {
    $acao  = $_GET['acao'];
    $chave = $_GET['chave'] ?? null;
    if ($chave && isset($_SESSION['carrinho'][$chave])) {
        if ($acao === 'mais') $_SESSION['carrinho'][$chave]['qtd']++;
        if ($acao === 'menos') {
            $_SESSION['carrinho'][$chave]['qtd']--;
            if ($_SESSION['carrinho'][$chave]['qtd'] <= 0)
                unset($_SESSION['carrinho'][$chave]);
        }
        if ($acao === 'remover') unset($_SESSION['carrinho'][$chave]);
    }
    header('Location: cardapio.php'); exit;
}

// ── Método de entrega ────────────────────────────────────────
if (isset($_POST['metodo'])) {
    $_SESSION['metodo'] = $_POST['metodo'];
    header('Location: cardapio.php'); exit;
}

// ── Salvar forma de pagamento ────────────────────────────────
if (isset($_POST['salvar_pagamento'])) {
    $pg = $_POST['pagamento'] ?? '';
    $validos_pg = ['dinheiro','pix','cartao'];
    if (in_array($pg, $validos_pg)) {
        $_SESSION['pagamento'] = $pg;
        $_SESSION['troco_para'] = ($pg === 'dinheiro') ? (trim($_POST['troco_para'] ?? '')) : '';
    }
    header('Location: cardapio.php'); exit;
}

// ── Salvar perfil do cliente ─────────────────────────────────
$erros_perfil = [];
if (isset($_POST['salvar_cliente'])) {
    $nome     = trim($_POST['nome']     ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');

    if (mb_strlen($nome) < 3)
        $erros_perfil[] = 'Nome deve ter pelo menos 3 caracteres.';

    $telDigitos = preg_replace('/\D/', '', $telefone);
    if (strlen($telDigitos) < 10 || strlen($telDigitos) > 11)
        $erros_perfil[] = 'Telefone inválido — informe DDD + número (10 ou 11 dígitos).';

    if ($_SESSION['metodo'] === 'entrega') {
        if (strlen($endereco) < 10 || !preg_match('/\d/', $endereco))
            $erros_perfil[] = 'Endereço inválido — informe rua, número e bairro.';
    }

    if (empty($erros_perfil)) {
        // Salva ou atualiza no banco
        $stmt = $pdo->prepare("SELECT id FROM clientes WHERE telefone = ?");
        $stmt->execute([$telDigitos]);
        $clienteExistente = $stmt->fetch();

        if ($clienteExistente) {
            $pdo->prepare("UPDATE clientes SET nome = ?, endereco = ?, atualizado_em = NOW() WHERE id = ?")
                ->execute([$nome, $endereco, $clienteExistente['id']]);
            $cliente_id = $clienteExistente['id'];
        } else {
            $pdo->prepare("INSERT INTO clientes (nome, telefone, endereco) VALUES (?, ?, ?)")
                ->execute([$nome, $telDigitos, $endereco]);
            $cliente_id = $pdo->lastInsertId();
        }

        $_SESSION['cliente'] = [
            'id'       => $cliente_id,
            'nome'     => $nome,
            'telefone' => $telDigitos,
            'endereco' => $endereco,
        ];
        header('Location: cardapio.php#modal-carrinho'); exit;
    }
    $_SESSION['_form_tmp'] = compact('nome', 'telefone', 'endereco');
}

// ── Limpar perfil ────────────────────────────────────────────
if (isset($_GET['logout_perfil'])) {
    $_SESSION['cliente'] = [];
    header('Location: cardapio.php'); exit;
}

// ── Finalizar pedido e salvar no banco ───────────────────────
if (isset($_GET['finalizar']) && !empty($_SESSION['carrinho']) && !empty($_SESSION['cliente']['id'])) {
    $cliente  = $_SESSION['cliente'];
    $metodoFin = $_SESSION['metodo'];
    $carrinho = $_SESSION['carrinho'];

    $subtotal    = 0;
    foreach ($carrinho as $item)
        $subtotal += ($item['preco'] ?? 0) * ($item['qtd'] ?? 0);

    $taxaEntrega = ($metodoFin === 'entrega') ? (float)($restaurante['taxa'] ?? 7) : 0;
    $total       = $subtotal + $taxaEntrega;
    $enderecoEnt = ($metodoFin === 'entrega') ? ($cliente['endereco'] ?? '') : null;

    // Insere pedido
    $stmt = $pdo->prepare("
        INSERT INTO pedidos (cliente_id, metodo_entrega, endereco_entrega, subtotal, taxa_entrega, total, status)
        VALUES (?, ?, ?, ?, ?, ?, 'novo')
    ");
    $stmt->execute([$cliente['id'], $metodoFin, $enderecoEnt, $subtotal, $taxaEntrega, $total]);
    $pedido_id = $pdo->lastInsertId();

    // Log de status
    $pdo->prepare("INSERT INTO pedido_status_log (pedido_id, status_novo) VALUES (?, 'novo')")
        ->execute([$pedido_id]);

    // Insere itens
    foreach ($carrinho as $item) {
        $stmtItem = $pdo->prepare("
            INSERT INTO itens_pedido (pedido_id, nome_produto, tipo, tamanho, sabor, preco_unit, quantidade, subtotal, obs)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $itemSubtotal = ($item['preco'] ?? 0) * ($item['qtd'] ?? 1);
        $stmtItem->execute([
            $pedido_id,
            $item['nome'],
            $item['tipo'],
            $item['tamanho'] ?? null,
            $item['sabor']   ?? null,
            $item['preco'],
            $item['qtd'],
            $itemSubtotal,
            $item['obs'] ?? null,
        ]);
        $item_id = $pdo->lastInsertId();

        // Insere proteínas do item
        if (!empty($item['proteinas'])) {
            foreach ($item['proteinas'] as $prot_nome) {
                // Busca o id da proteína
                $stmtProt = $pdo->prepare("SELECT id FROM proteinas WHERE nome = ?");
                $stmtProt->execute([$prot_nome]);
                $protRow = $stmtProt->fetch();

                $pdo->prepare("INSERT INTO item_proteinas (item_pedido_id, proteina_id, nome_proteina) VALUES (?, ?, ?)")
                    ->execute([$item_id, $protRow['id'] ?? null, $prot_nome]);
            }
        }
    }

    // Limpa carrinho após salvar
    $_SESSION['carrinho'] = [];
    $_SESSION['ultimo_pedido_id'] = $pedido_id;

    $acompanharUrl = baseUrlAguaLimpa() . '/pedido.php?pedido=' . $pedido_id;
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || isset($_GET['ajax'])) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => true, 'pedido_id' => (int)$pedido_id, 'acompanhar' => $acompanharUrl]);
        exit;
    }
    header('Location: pedido.php?pedido=' . $pedido_id); exit;
}

// ── Variáveis de exibição ────────────────────────────────────
$cliente    = $_SESSION['cliente']   ?? [];
$temCliente = !empty($cliente['nome']) && !empty($cliente['telefone']);
$metodo     = $_SESSION['metodo'];
$pagamento  = $_SESSION['pagamento'] ?? '';
$troco_para = $_SESSION['troco_para'] ?? '';
$form_tmp   = $_SESSION['_form_tmp'] ?? [];
unset($_SESSION['_form_tmp']);

function formatarTel(string $t): string {
    $t = preg_replace('/\D/', '', $t);
    if (strlen($t) === 11) return '(' . substr($t,0,2) . ') ' . substr($t,2,5) . '-' . substr($t,7);
    if (strlen($t) === 10) return '(' . substr($t,0,2) . ') ' . substr($t,2,4) . '-' . substr($t,6);
    return $t;
}

$subtotal = 0; $totalQtd = 0;
foreach ($_SESSION['carrinho'] as $item) {
    $subtotal += ($item['preco'] ?? 0) * ($item['qtd'] ?? 0);
    $totalQtd += ($item['qtd']  ?? 0);
}
$taxaEntrega = ($metodo === 'entrega') ? (float)($restaurante['taxa'] ?? 7) : 0;
$total       = $subtotal + $taxaEntrega;

function baseUrlAguaLimpa(): string {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir = rtrim(str_replace('\\','/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    return $scheme . '://' . $host . ($dir ? $dir : '');
}

function montarWhatsApp(array $carr, array $cli, string $met,
                        float $tot, float $taxa, array $rest,
                        string $pagamento = '', string $troco_para = ''): string {
    if (empty($carr)) return '#';

    // Linha separadora limpa (sem caracteres estranhos)
    $sep = str_repeat('—', 20);

    $msg  = "🍱 *NOVO PEDIDO*\n";
    $msg .= "{$rest['nome']}\n";
    $msg .= "{$sep}\n\n";

    $msg .= "📋 *ITENS DO PEDIDO*\n\n";
    foreach ($carr as $item) {
        $msg .= "▸ *{$item['nome']}*";
        if (!empty($item['tamanho'])) $msg .= " · {$item['tamanho']}";
        if (!empty($item['sabor']))   $msg .= " · {$item['sabor']}";
        $msg .= "\n";
        if (!empty($item['proteinas'])) {
            $msg .= "  Proteínas: " . implode(', ', $item['proteinas']) . "\n";
        }
        if (!empty($item['obs'])) {
            $msg .= "  Obs: {$item['obs']}\n";
        }
        $qtd   = $item['qtd'];
        $preco = number_format($item['preco'] * $qtd, 2, ',', '.');
        $msg .= "  Qtd: {$qtd}  •  R$ {$preco}\n\n";
    }

    $msg .= "{$sep}\n";
    if ($taxa > 0) {
        $msg .= "🛵 Taxa de entrega: R$ " . number_format($taxa, 2, ',', '.') . "\n";
    }
    $msg .= "*TOTAL: R$ " . number_format($tot, 2, ',', '.') . "*\n";
    $msg .= "{$sep}\n\n";

    $msg .= "👤 *CLIENTE*\n";
    $msg .= "Nome: " . ($cli['nome'] ?? '-') . "\n";
    $msg .= "WhatsApp: " . ($cli['telefone'] ?? '-') . "\n";

    $entrega_label = ($met === 'entrega') ? 'Entrega' : 'Retirada no local';
    $msg .= "Pedido: {$entrega_label}\n";

    if ($met === 'entrega' && !empty($cli['endereco'])) {
        $msg .= "Endereço: {$cli['endereco']}\n";
    }

    // Forma de pagamento (só para entrega)
    if ($met === 'entrega' && !empty($pagamento)) {
        $pg_label = match($pagamento) {
            'dinheiro' => 'Dinheiro' . (!empty($troco_para) ? " (troco p/ R$ {$troco_para})" : ' (sem troco)'),
            'pix'      => 'Pix',
            'cartao'   => 'Cartão',
            default    => $pagamento,
        };
        $msg .= "Pagamento: {$pg_label}\n";
    }

    return 'https://wa.me/' . $rest['whatsapp'] . '?text=' . rawurlencode($msg);
}

// Link WhatsApp para CONFIRMAR o pedido AO CLIENTE
function linkConfirmacaoCliente(array $carr, array $cli, string $met,
                                 float $tot, float $taxa,
                                 string $pagamento = '', string $troco_para = ''): string {
    if (empty($carr) || empty($cli['telefone'])) return '#';

    $sep = str_repeat('—', 20);
    $tel = preg_replace('/\D/', '', $cli['telefone']);
    // Garante código do Brasil
    if (strlen($tel) <= 11) $tel = '55' . $tel;

    $msg  = "Olá, *" . ($cli['nome'] ?? '') . "*! 😊\n\n";
    $msg .= "Recebemos o seu pedido com sucesso!\n\n";
    $msg .= "{$sep}\n";
    $msg .= "📋 *SEU PEDIDO*\n\n";

    foreach ($carr as $item) {
        $msg .= "▸ *{$item['nome']}*";
        if (!empty($item['tamanho'])) $msg .= " · {$item['tamanho']}";
        if (!empty($item['sabor']))   $msg .= " · {$item['sabor']}";
        $msg .= "\n";
        if (!empty($item['proteinas'])) {
            $msg .= "  Proteínas: " . implode(', ', $item['proteinas']) . "\n";
        }
        if (!empty($item['obs'])) {
            $msg .= "  Obs: {$item['obs']}\n";
        }
        $qtd   = $item['qtd'];
        $preco = number_format($item['preco'] * $qtd, 2, ',', '.');
        $msg .= "  Qtd: {$qtd}  •  R$ {$preco}\n\n";
    }

    $msg .= "{$sep}\n";
    if ($taxa > 0) {
        $msg .= "🛵 Taxa de entrega: R$ " . number_format($taxa, 2, ',', '.') . "\n";
    }
    $msg .= "*TOTAL: R$ " . number_format($tot, 2, ',', '.') . "*\n";

    if ($met === 'entrega' && !empty($pagamento)) {
        $pg_label = match($pagamento) {
            'dinheiro' => 'Dinheiro' . (!empty($troco_para) ? " (troco p/ R$ {$troco_para})" : ' (sem troco)'),
            'pix'      => 'Pix',
            'cartao'   => 'Cartão',
            default    => $pagamento,
        };
        $msg .= "Pagamento: {$pg_label}\n";
    }

    $msg .= "{$sep}\n\n";

    if ($met === 'entrega') {
        $msg .= "Seu pedido está sendo preparado com carinho e logo estará a caminho! 🚴\n\n";
    } else {
        $msg .= "Seu pedido está sendo preparado! Avisamos quando estiver pronto para retirada. 😊\n\n";
    }

    $msg .= "Obrigado por escolher a gente! 🌿";

    return 'https://wa.me/' . $tel . '?text=' . rawurlencode($msg);
}

function iconeCat(string $cat): string {
    return match($cat) {
        'marmitas'      => '🍱',
        'sucos'         => '🍹',
        'agua'          => '💧',
        'refrigerantes' => '🥤',
        default         => '🍽',
    };
}
function labelCat(string $cat): string {
    return match($cat) {
        'marmitas'      => 'Marmitas',
        'sucos'         => 'Sucos',
        'agua'          => 'Água',
        'refrigerantes' => 'Refrigerantes',
        default         => ucfirst($cat),
    };
}

$linkWhats          = montarWhatsApp($_SESSION['carrinho'], $cliente, $metodo, $total, $taxaEntrega, $restaurante, $pagamento, $troco_para);
$linkConfirmCliente = linkConfirmacaoCliente($_SESSION['carrinho'] ?? [], $cliente, $metodo, $total, $taxaEntrega, $pagamento, $troco_para);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($restaurante['nome'] ?? 'Água Limpa') ?> – Cardápio</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="style.css">
<style>
.erro-campo {
    display:flex; align-items:flex-start; gap:7px;
    background:#FEF2F2; border:1px solid #FECACA;
    border-radius:var(--radius-sm); padding:9px 12px;
    font-size:12px; color:#991B1B; margin-top:5px; line-height:1.4;
}
.erro-campo i { flex-shrink:0; margin-top:1px; }
.form-input.invalido { border-color:#F87171 !important; }
.form-input.valido   { border-color:#34D399 !important; }
.tel-contador { font-size:11px; color:var(--marrom-claro); margin-top:3px; }
.tel-contador.ok  { color:var(--verde); font-weight:600; }
.tel-contador.err { color:#B91C1C; }
.grupo-sep {
    display:flex; align-items:center; gap:8px; margin:14px 0 6px;
}
.grupo-sep-linha { flex:1; height:1px; background:rgba(61,43,31,.09); }
.grupo-sep-label {
    font-size:11px; font-weight:700; text-transform:uppercase;
    letter-spacing:.4px; color:var(--marrom-claro); white-space:nowrap;
}
.btn-item-individual {
    display:flex; align-items:center; justify-content:center; gap:6px;
    margin-top:8px; padding:7px 12px; width:100%;
    background:linear-gradient(135deg,#25D366,#128C7E);
    color:#fff; border-radius:var(--radius-sm);
    font-size:12px; font-weight:600; text-decoration:none;
    box-shadow:0 2px 8px rgba(37,211,102,.25); transition:all var(--trans);
}
.btn-item-individual:hover { box-shadow:0 4px 14px rgba(37,211,102,.4); transform:translateY(-1px); }
.metodo-taxa { font-size:11px; font-weight:400; opacity:.85; display:block; }

/* PAGAMENTO */
.pagamento-wrap { margin:14px 0 4px; }
.pagamento-titulo { font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.4px; color:var(--marrom-claro); margin-bottom:8px; }
.pagamento-opcoes { display:grid; grid-template-columns:repeat(3,1fr); gap:8px; }
.pagamento-btn { display:flex; flex-direction:column; align-items:center; gap:4px; padding:10px 6px; border:2px solid var(--borda); border-radius:10px; cursor:pointer; transition:all .18s; background:#fff; }
.pagamento-btn i { font-size:18px; color:var(--marrom-claro); }
.pagamento-btn span { font-size:11px; font-weight:600; color:var(--marrom); }
.pagamento-btn.ativo { border-color:#2E7D52; background:#F0FFF4; }
.pagamento-btn.ativo i, .pagamento-btn.ativo span { color:#2E7D52; }
.troco-campo { margin-top:10px; display:none; }
.troco-campo.visivel { display:block; }
.troco-campo label { font-size:12px; font-weight:600; color:var(--marrom-claro); display:block; margin-bottom:4px; }
.troco-campo input { width:100%; padding:9px 12px; border:1.5px solid var(--borda); border-radius:8px; font-size:14px; font-family:inherit; color:var(--marrom); outline:none; }
.troco-campo input:focus { border-color:#2E7D52; }
</style>
</head>
<body>

<header class="site-header">
    <div class="header-logo">
        🌿 Água <em>Limpa</em>
        <small><?= htmlspecialchars($restaurante['slogan'] ?? 'Comida caseira com carinho') ?></small>
    </div>
    <nav class="header-nav" aria-label="Ações do usuário">
        <a href="#modal-perfil" class="icon-btn" title="Meu perfil">
            <i class="fa-solid fa-user"></i>
            <?php if ($temCliente): ?>
                <span class="badge" style="background:#2E7D52">✓</span>
            <?php endif; ?>
        </a>
        <a href="#modal-carrinho" class="icon-btn" title="Carrinho">
            <i class="fa-solid fa-basket-shopping"></i>
            <?php if ($totalQtd > 0): ?>
                <span class="badge"><?= $totalQtd ?></span>
            <?php endif; ?>
        </a>
    </nav>
</header>

<section class="hero">
    <h1 class="hero-titulo">Almoço feito com 💚 carinho</h1>
    <p class="hero-sub">Marmitas quentinhas e bebidas geladas, prontas pra você</p>
</section>

<div class="metodo-bar" role="group">
    <form method="post">
        <input type="hidden" name="metodo" value="retirada">
        <button type="submit" class="btn-metodo <?= $metodo==='retirada'?'ativo':'' ?>">
            <i class="fa-solid fa-store"></i>
            <span>Retirada<small class="metodo-taxa">Grátis</small></span>
        </button>
    </form>
    <form method="post">
        <input type="hidden" name="metodo" value="entrega">
        <button type="submit" class="btn-metodo <?= $metodo==='entrega'?'ativo':'' ?>">
            <i class="fa-solid fa-motorcycle"></i>
            <span>Entrega<small class="metodo-taxa">+R$ <?= number_format($restaurante['taxa']??7,2,',','.') ?></small></span>
        </button>
    </form>
</div>

<main>

<?php if (!empty($_SESSION['ultimo_pedido_id'])): ?>
<div style="max-width:960px;margin:0 auto;padding:0 16px 4px">
    <a href="pedido.php?pedido=<?= (int)$_SESSION['ultimo_pedido_id'] ?>"
       style="display:flex;align-items:center;gap:12px;background:#F0FDF4;border:1.5px solid #86EFAC;border-radius:14px;padding:14px 18px;text-decoration:none;color:var(--marrom)">
        <span style="font-size:22px">🟢</span>
        <div style="flex:1">
            <div style="font-weight:700;font-size:14px;color:#14532D">Pedido #<?= str_pad($_SESSION['ultimo_pedido_id'],4,'0',STR_PAD_LEFT) ?> em andamento</div>
            <div style="font-size:12px;color:#166534;margin-top:2px">Toque para acompanhar o status</div>
        </div>
        <i class="fa-solid fa-chevron-right" style="color:#16A34A;font-size:13px"></i>
    </a>
</div>
<?php endif; ?>

<?php foreach ($produtos as $cat => $itens): ?>
    <div class="sec-header">
        <h2 class="sec-titulo"><?= iconeCat($cat) ?> <?= labelCat($cat) ?></h2>
        <div class="sec-linha"></div>
    </div>
    <div class="produto-grid" role="list">
    <?php foreach ($itens as $id => $p): ?>
        <a href="produto.php?cat=<?= urlencode($cat) ?>&id=<?= urlencode($id) ?>"
           class="produto-card" role="listitem">
            <div class="card-img">
                <img src="<?= htmlspecialchars($p['img']) ?>"
                     alt="<?= htmlspecialchars($p['nome']) ?>" loading="lazy">
                <span class="card-tag"><?= $cat==='marmitas'?'Marmita':labelCat($cat) ?></span>
            </div>
            <div class="card-body">
                <div class="card-nome"><?= htmlspecialchars($p['nome']) ?></div>
                <div class="card-desc"><?= htmlspecialchars($p['descricao']) ?></div>
                <div class="card-preco">
                    R$ <?= is_array($p['preco'])
                        ? number_format((float)reset($p['preco']),2,',','.')
                        : number_format((float)$p['preco'],2,',','.') ?>
                </div>
            </div>
        </a>
    <?php endforeach; ?>
    </div>
<?php endforeach; ?>
</main>

<div class="pb-fab"></div>

<?php if ($totalQtd > 0): ?>
<a href="#modal-carrinho" class="fab-carrinho visivel">
    <i class="fa-solid fa-basket-shopping"></i>
    Ver carrinho &nbsp;·&nbsp; <?= $totalQtd ?> <?= $totalQtd===1?'item':'itens' ?>
    &nbsp;<strong>R$ <?= number_format($total,2,',','.') ?></strong>
</a>
<?php endif; ?>

<!-- MODAL CARRINHO -->
<div class="overlay" id="modal-carrinho" role="dialog" aria-modal="true">
<div class="modal">
    <div class="modal-header">
        <span class="modal-titulo">🛒 Carrinho</span>
        <a href="#" class="btn-modal-fechar"><i class="fa-solid fa-xmark"></i></a>
    </div>
    <div class="modal-body">
    <?php if (empty($_SESSION['carrinho'])): ?>
        <div class="carrinho-vazio">
            <i class="fa-solid fa-basket-shopping"></i>
            <p>Seu carrinho está vazio.<br>Escolha algo delicioso! 🍽️</p>
        </div>
    <?php else: ?>
        <?php
        $grupos = ['marmitas' => [], 'bebidas' => []];
        foreach ($_SESSION['carrinho'] as $chave => $item) {
            $g = ($item['tipo'] ?? 'bebida') === 'marmita' ? 'marmitas' : 'bebidas';
            $grupos[$g][$chave] = $item;
        }
        $podeFinalizarItem = $temCliente && !($metodo==='entrega' && empty($cliente['endereco']));
        ?>
        <?php foreach ($grupos as $grp => $itens_grp): ?>
        <?php if (empty($itens_grp)) continue; ?>
        <div class="grupo-sep">
            <div class="grupo-sep-linha"></div>
            <span class="grupo-sep-label"><?= $grp==='marmitas'?'🍱 Marmitas':'🥤 Bebidas' ?></span>
            <div class="grupo-sep-linha"></div>
        </div>
        <?php foreach ($itens_grp as $chave => $item): ?>
        <div class="item-carrinho">
            <?php if (!empty($item['img'])): ?>
            <img class="item-thumb" src="<?= htmlspecialchars($item['img']) ?>" alt="">
            <?php endif; ?>
            <div class="item-info">
                <div class="item-nome"><?= htmlspecialchars($item['nome']) ?></div>
                <div class="item-detalhe">
                    <?php if (!empty($item['tamanho'])): ?>
                        <span>📦 <?= htmlspecialchars($item['tamanho']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($item['sabor'])): ?>
                        <span>🥤 <?= htmlspecialchars($item['sabor']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($item['proteinas'])): ?>
                        <span>🥩 <?= htmlspecialchars(implode(', ', $item['proteinas'])) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($item['obs'])): ?>
                        <span>📝 <?= htmlspecialchars($item['obs']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="item-ctrl">
                    <a class="ctrl-btn" href="cardapio.php?acao=menos&chave=<?= urlencode($chave) ?>">
                        <i class="fa-solid fa-minus" style="font-size:10px"></i>
                    </a>
                    <span class="ctrl-qtd"><?= $item['qtd'] ?></span>
                    <a class="ctrl-btn" href="cardapio.php?acao=mais&chave=<?= urlencode($chave) ?>">
                        <i class="fa-solid fa-plus" style="font-size:10px"></i>
                    </a>
                    <a class="ctrl-btn remover" href="cardapio.php?acao=remover&chave=<?= urlencode($chave) ?>">
                        <i class="fa-solid fa-trash-can" style="font-size:11px"></i>
                    </a>
                </div>
                <?php if ($podeFinalizarItem): ?>
                <?php
                $linkItem = montarWhatsApp(
                    [$chave => $item], $cliente, $metodo,
                    ($item['preco'] * $item['qtd']) + $taxaEntrega,
                    $taxaEntrega, $restaurante, $pagamento, $troco_para
                );
                ?>
                <a href="<?= $linkItem ?>" target="_blank" rel="noopener"
                   class="btn-item-individual">
                    <i class="fa-brands fa-whatsapp"></i> Pedir só este item
                </a>
                <?php endif; ?>
            </div>
            <div class="item-preco">R$ <?= number_format($item['preco']*$item['qtd'],2,',','.') ?></div>
        </div>
        <?php endforeach; ?>
        <?php endforeach; ?>

        <div class="resumo">
            <div class="resumo-linha"><span>Subtotal</span><span>R$ <?= number_format($subtotal,2,',','.') ?></span></div>
            <?php if ($taxaEntrega > 0): ?>
            <div class="resumo-linha"><span>🛵 Entrega</span><span>R$ <?= number_format($taxaEntrega,2,',','.') ?></span></div>
            <?php endif; ?>
            <div class="resumo-linha total"><span>Total</span><span>R$ <?= number_format($total,2,',','.') ?></span></div>
        </div>
    <?php endif; ?>
    </div>

    <?php if (!empty($_SESSION['carrinho'])): ?>
    <div class="modal-footer">
        <?php if (!$temCliente): ?>
            <div class="alerta"><i class="fa-solid fa-circle-info"></i> Preencha seu perfil antes de finalizar.</div>
            <a href="login.php" class="btn btn-outline"><i class="fa-solid fa-user"></i> Criar conta / entrar</a>
        <?php elseif ($metodo==='entrega' && empty($cliente['endereco'])): ?>
            <div class="alerta erro"><i class="fa-solid fa-location-dot"></i> Adicione um endereço de entrega.</div>
            <a href="login.php" class="btn btn-outline"><i class="fa-solid fa-location-dot"></i> Entrar e adicionar endereço</a>
        <?php else: ?>

            <?php if ($metodo === 'entrega'): ?>
            <!-- SELEÇÃO DE PAGAMENTO (só para entrega) -->
            <form method="POST" id="form-pagamento" style="margin-bottom:14px">
                <div class="pagamento-wrap">
                    <div class="pagamento-titulo">💳 Forma de pagamento</div>
                    <div class="pagamento-opcoes">
                        <label class="pagamento-btn <?= $pagamento==='dinheiro'?'ativo':'' ?>" id="pg-dinheiro">
                            <input type="radio" name="pagamento" value="dinheiro" hidden <?= $pagamento==='dinheiro'?'checked':'' ?>>
                            <i class="fa-solid fa-money-bill-wave"></i>
                            <span>Dinheiro</span>
                        </label>
                        <label class="pagamento-btn <?= $pagamento==='pix'?'ativo':'' ?>" id="pg-pix">
                            <input type="radio" name="pagamento" value="pix" hidden <?= $pagamento==='pix'?'checked':'' ?>>
                            <i class="fa-brands fa-pix"></i>
                            <span>Pix</span>
                        </label>
                        <label class="pagamento-btn <?= $pagamento==='cartao'?'ativo':'' ?>" id="pg-cartao">
                            <input type="radio" name="pagamento" value="cartao" hidden <?= $pagamento==='cartao'?'checked':'' ?>>
                            <i class="fa-solid fa-credit-card"></i>
                            <span>Cartão</span>
                        </label>
                    </div>
                    <div class="troco-campo <?= $pagamento==='dinheiro'?'visivel':'' ?>" id="troco-campo">
                        <label>Precisa de troco? Para quanto? (deixe em branco se não precisar)</label>
                        <input type="text" name="troco_para" id="troco_para"
                               placeholder="Ex: 50,00"
                               value="<?= htmlspecialchars($troco_para) ?>">
                    </div>
                    <input type="hidden" name="salvar_pagamento" value="1">
                </div>
                <button type="submit" class="btn btn-outline" style="width:100%;margin-top:6px;font-size:13px">
                    <i class="fa-solid fa-check"></i> Confirmar pagamento
                </button>
            </form>
            <?php endif; ?>

            <!-- Abre WhatsApp do RESTAURANTE -->
            <a class="btn btn-whats"
               href="<?= $linkWhats ?>"
               target="_blank" rel="noopener"
               id="btn-finalizar"
               <?php if ($metodo==='entrega' && empty($pagamento)): ?>
               onclick="return confirm('Selecione a forma de pagamento antes de finalizar!');"
               <?php endif; ?>>
                <i class="fa-brands fa-whatsapp" style="font-size:18px"></i> Finalizar pedido
            </a>

            <?php if (!empty($cliente['telefone'])): ?>
            <!-- Botão para enviar confirmação ao CLIENTE -->
            <a class="btn"
               href="<?= $linkConfirmCliente ?>"
               target="_blank" rel="noopener"
               id="btn-confirmar-cliente"
               style="background:#f0fdf4;color:#166534;border:1.5px solid #86efac;margin-top:8px;font-size:13px">
                <i class="fa-solid fa-paper-plane"></i> Enviar confirmação para mim
            </a>
            <?php endif; ?>

            <script>
            document.getElementById('btn-finalizar').addEventListener('click', function() {
                // Salva o pedido no banco em segundo plano após abrir o WhatsApp
                setTimeout(function() {
                    fetch('cardapio.php?finalizar=1&ajax=1', {headers:{'X-Requested-With':'fetch'}})
                        .then(function(r) { return r.json(); })
                        .then(function(data) {
                            window.location.href = (data && data.acompanhar) ? data.acompanhar : 'cardapio.php';
                        })
                        .catch(function(){ window.location.href = 'cardapio.php'; });
                }, 1500);
            });

            // Interatividade dos botões de pagamento
            document.querySelectorAll('.pagamento-btn input[type=radio]').forEach(function(radio) {
                radio.addEventListener('change', function() {
                    document.querySelectorAll('.pagamento-btn').forEach(function(b) { b.classList.remove('ativo'); });
                    this.closest('.pagamento-btn').classList.add('ativo');
                    var troco = document.getElementById('troco-campo');
                    if (troco) troco.classList.toggle('visivel', this.value === 'dinheiro');
                });
            });
            </script>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
</div>

<!-- MODAL PERFIL -->
<div class="overlay" id="modal-perfil" role="dialog" aria-modal="true">
<div class="modal">
    <div class="modal-header">
        <span class="modal-titulo">👤 Meu Perfil</span>
        <a href="#" class="btn-modal-fechar"><i class="fa-solid fa-xmark"></i></a>
    </div>
    <div class="modal-body">
        <?php if ($temCliente): ?>
        <div class="perfil-card">
            <p><strong><?= htmlspecialchars($cliente['nome']) ?></strong></p>
            <p><i class="fa-solid fa-phone"></i> <?= htmlspecialchars(formatarTel($cliente['telefone'])) ?></p>
            <?php if (!empty($cliente['endereco'])): ?>
            <p><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($cliente['endereco']) ?></p>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($erros_perfil)): ?>
        <div style="margin-bottom:14px;display:flex;flex-direction:column;gap:6px">
            <?php foreach ($erros_perfil as $e): ?>
            <div class="erro-campo"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($e) ?></div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>


        <div class="alerta" style="margin-bottom:14px">
            <i class="fa-solid fa-user-check"></i>
            Você também pode criar uma conta ou entrar em uma já existente.
        </div>
        <a href="login.php" class="btn btn-outline" style="margin-bottom:14px">
            <i class="fa-solid fa-right-to-bracket"></i> Criar conta / entrar
        </a>

        <form method="post" novalidate>
            <div class="form-group">
                <label class="form-label" for="campo-nome">Nome completo <span class="req">*</span></label>
                <div class="input-wrap">
                    <i class="fa-solid fa-user input-icon"></i>
                    <input class="form-input" type="text" id="campo-nome" name="nome"
                           placeholder="Seu nome completo" minlength="3" required
                           value="<?= htmlspecialchars($form_tmp['nome'] ?? $cliente['nome'] ?? '') ?>"
                           autocomplete="name">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="campo-telefone">WhatsApp <span class="req">*</span></label>
                <div class="input-wrap">
                    <i class="fa-brands fa-whatsapp input-icon"></i>
                    <input class="form-input" type="tel" id="campo-telefone" name="telefone"
                           placeholder="(11) 99999-9999" maxlength="15" required
                           value="<?= htmlspecialchars($form_tmp['telefone'] ?? ($temCliente ? formatarTel($cliente['telefone']) : '')) ?>"
                           autocomplete="tel">
                </div>
                <div class="tel-contador" id="tel-contador">Digite DDD + número (10 ou 11 dígitos)</div>
            </div>
            <?php if ($metodo === 'entrega'): ?>
            <div class="form-group">
                <label class="form-label" for="campo-endereco">Endereço de entrega <span class="req">*</span></label>
                <div class="input-wrap">
                    <i class="fa-solid fa-location-dot input-icon"></i>
                    <input class="form-input" type="text" id="campo-endereco" name="endereco"
                           placeholder="Ex: Rua das Flores, 123, Centro"
                           value="<?= htmlspecialchars($form_tmp['endereco'] ?? $cliente['endereco'] ?? '') ?>"
                           required autocomplete="street-address">
                </div>
            </div>
            <?php else: ?>
                <input type="hidden" name="endereco" value="<?= htmlspecialchars($cliente['endereco'] ?? '') ?>">
                <div class="alerta" style="margin-bottom:14px">
                    <i class="fa-solid fa-store"></i>
                    Modo <strong>Retirada</strong>: endereço não é necessário.
                </div>
            <?php endif; ?>
            <input type="hidden" name="salvar_cliente" value="1">
            <button type="submit" class="btn btn-primary" style="margin-top:4px">
                <i class="fa-solid fa-floppy-disk"></i> Salvar dados
            </button>
        </form>
    </div>
    <?php if ($temCliente): ?>
    <div class="modal-footer">
        <a href="cardapio.php?logout_perfil=1" class="btn btn-outline btn-sm" style="width:auto">
            <i class="fa-solid fa-right-from-bracket"></i> Limpar perfil
        </a>
    </div>
    <?php endif; ?>
</div>
</div>

<?php if (!empty($erros_perfil)): ?>
<script>
    if (!window.location.hash || window.location.hash !== '#modal-perfil')
        window.location.hash = 'modal-perfil';
</script>
<?php endif; ?>

<script>
(function () {
    var el  = document.getElementById('campo-telefone');
    var cnt = document.getElementById('tel-contador');
    if (!el) return;
    function digits(v) { return v.replace(/\D/g, ''); }
    function mask(v) {
        v = digits(v).slice(0, 11);
        if (!v) return '';
        if (v.length <= 2)  return '(' + v;
        if (v.length <= 6)  return '(' + v.slice(0,2) + ') ' + v.slice(2);
        if (v.length <= 10) return '(' + v.slice(0,2) + ') ' + v.slice(2,6) + '-' + v.slice(6);
        return '(' + v.slice(0,2) + ') ' + v.slice(2,7) + '-' + v.slice(7);
    }
    el.addEventListener('input', function () {
        var d  = digits(this.value);
        this.value = mask(this.value);
        var ok = d.length === 10 || d.length === 11;
        if (cnt) {
            cnt.textContent = d.length + ' dígito' + (d.length !== 1 ? 's' : '') +
                (d.length < 10 ? ' (mínimo 10)' : d.length > 11 ? ' (máximo 11)' : ' ✓');
            cnt.className = 'tel-contador' + (ok ? ' ok' : d.length > 0 ? ' err' : '');
        }
        this.classList.toggle('invalido', !ok && d.length > 0);
        this.classList.toggle('valido',    ok);
    });
    el.addEventListener('keydown', function (e) {
        var allow = ['Backspace','Delete','Tab','ArrowLeft','ArrowRight','ArrowUp','ArrowDown','Home','End'];
        if (!allow.includes(e.key) && !/^\d$/.test(e.key)) e.preventDefault();
    });
    if (el.value) el.dispatchEvent(new Event('input'));
})();
</script>

</body>
</html>