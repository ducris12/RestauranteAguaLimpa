<?php
session_start();
require_once __DIR__ . '/conexao.php';

$pedido_id = (int)($_GET['pedido'] ?? $_POST['pedido_id'] ?? 0);
$mensagem  = '';

$statusLabel = [
    'novo'         => 'Aguardando confirmação',
    'em_preparo'   => 'Em preparo',
    'pronto'       => 'Pronto para retirada',
    'saiu_entrega' => 'Saiu para entrega',
    'entregue'     => 'Entregue',
    'cancelado'    => 'Cancelado',
];

// Ordem das etapas do rastreador (sem cancelado)
$etapas = [
    'novo'         => ['icone' => 'fa-clock',          'label' => 'Pedido recebido'],
    'em_preparo'   => ['icone' => 'fa-fire-burner',    'label' => 'Em preparo'],
    'pronto'       => ['icone' => 'fa-bell',           'label' => 'Pronto'],
    'saiu_entrega' => ['icone' => 'fa-motorcycle',     'label' => 'Saiu p/ entrega'],
    'entregue'     => ['icone' => 'fa-circle-check',   'label' => 'Entregue'],
];

// Cancelar pedido
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancelar_pedido']) && $pedido_id > 0) {
    $stmt = $pdo->prepare('SELECT status FROM pedidos WHERE id = ?');
    $stmt->execute([$pedido_id]);
    $pedidoAtual = $stmt->fetch();
    if ($pedidoAtual && $pedidoAtual['status'] === 'novo') {
        $pdo->prepare("UPDATE pedidos SET status = 'cancelado' WHERE id = ?")->execute([$pedido_id]);
        $pdo->prepare("INSERT INTO pedido_status_log (pedido_id, status_novo) VALUES (?, 'cancelado')")->execute([$pedido_id]);
        $mensagem = 'sucesso|Pedido cancelado com sucesso.';
    } else {
        $mensagem = 'erro|Este pedido não pode mais ser cancelado.';
    }
}

// Buscar pedido e itens
$pedido = null; $itens = []; $proteinas_item = [];
if ($pedido_id > 0) {
    $stmt = $pdo->prepare("
        SELECT p.*, c.nome AS cliente_nome, c.telefone AS cliente_tel, c.endereco AS cliente_endereco
        FROM pedidos p LEFT JOIN clientes c ON c.id = p.cliente_id WHERE p.id = ?
    ");
    $stmt->execute([$pedido_id]);
    $pedido = $stmt->fetch();

    if ($pedido) {
        $stmt = $pdo->prepare('SELECT * FROM itens_pedido WHERE pedido_id = ? ORDER BY id');
        $stmt->execute([$pedido_id]);
        $itens = $stmt->fetchAll();

        foreach ($itens as $it) {
            $stmt2 = $pdo->prepare('SELECT nome_proteina FROM item_proteinas WHERE item_pedido_id = ?');
            $stmt2->execute([$it['id']]);
            $proteinas_item[$it['id']] = $stmt2->fetchAll(PDO::FETCH_COLUMN);
        }
    }
}

$podeCancelar  = $pedido && $pedido['status'] === 'novo';
$statusAtual   = $pedido['status'] ?? '';
$cancelado     = $statusAtual === 'cancelado';

// Índice da etapa atual
$ordemEtapas = array_keys($etapas);
$idxAtual    = array_search($statusAtual, $ordemEtapas);
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pedido #<?= $pedido_id ?> — Água Limpa</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="style.css">
<style>
/* ── Página ── */
.pg-wrap   { max-width: 680px; margin: 0 auto; padding: 24px 16px 60px; }

/* ── Card principal ── */
.ped-card  { background:#fff; border-radius:20px; box-shadow:var(--sombra); border:1px solid rgba(61,43,31,.08); overflow:hidden; margin-bottom:18px; }
.ped-head  { padding:20px 22px 16px; border-bottom:1px solid rgba(61,43,31,.08); display:flex; align-items:flex-start; justify-content:space-between; gap:12px; flex-wrap:wrap; }
.ped-num   { font-family:'Playfair Display',serif; font-size:22px; font-weight:700; color:var(--marrom); }
.ped-data  { font-size:12px; color:var(--marrom-claro); margin-top:2px; }
.ped-body  { padding:20px 22px; }

/* ── Status pill ── */
.s-pill { display:inline-flex; align-items:center; gap:7px; padding:7px 14px; border-radius:999px; font-size:13px; font-weight:700; }
.s-novo         { background:#EFF6FF; color:#1D4ED8; }
.s-em_preparo   { background:#FFFBEB; color:#B45309; }
.s-pronto       { background:#F0FDF4; color:#15803D; }
.s-saiu_entrega { background:#FFF7ED; color:#C2410C; }
.s-entregue     { background:#F0FDF4; color:#14532D; }
.s-cancelado    { background:#FEF2F2; color:#991B1B; }

/* ── Rastreador ── */
.tracker       { display:flex; align-items:flex-start; justify-content:center; gap:0; margin:24px 0 8px; position:relative; }
.tracker-step  { display:flex; flex-direction:column; align-items:center; flex:1; position:relative; }
.tracker-step:not(:last-child)::after {
    content:''; position:absolute; top:18px; left:calc(50% + 18px);
    width:calc(100% - 36px); height:2px; background:#E8E0D5; z-index:0;
}
.tracker-step.concluido:not(:last-child)::after { background:var(--verde); }
.tracker-circulo {
    width:38px; height:38px; border-radius:50%; display:flex; align-items:center; justify-content:center;
    font-size:14px; border:2px solid #E8E0D5; background:#fff; color:#C5B9AD; z-index:1; position:relative;
    transition:all .3s;
}
.tracker-step.concluido .tracker-circulo { background:var(--verde); border-color:var(--verde); color:#fff; }
.tracker-step.atual     .tracker-circulo { background:#FFF7ED; border-color:#C2410C; color:#C2410C; box-shadow:0 0 0 4px rgba(194,65,12,.12); }
.tracker-label { font-size:10px; font-weight:600; color:#C5B9AD; text-align:center; margin-top:6px; line-height:1.3; max-width:60px; }
.tracker-step.concluido .tracker-label,
.tracker-step.atual     .tracker-label { color:var(--marrom); }

/* ── Cancelado banner ── */
.cancel-banner { background:#FEF2F2; border:1px solid #FECACA; border-radius:14px; padding:18px 20px; display:flex; gap:12px; align-items:flex-start; margin-bottom:18px; }
.cancel-banner i { color:#DC2626; font-size:20px; flex-shrink:0; margin-top:2px; }
.cancel-banner strong { display:block; color:#991B1B; font-size:15px; margin-bottom:3px; }
.cancel-banner p { color:#B91C1C; font-size:13px; margin:0; }

/* ── Resumo itens ── */
.itens-lista  { margin-top:4px; }
.item-row     { display:flex; align-items:flex-start; gap:12px; padding:12px 0; border-top:1px solid rgba(61,43,31,.07); }
.item-row:first-child { border-top:none; }
.item-qtd     { min-width:28px; height:28px; background:var(--fundo); border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:12px; font-weight:700; color:var(--marrom); flex-shrink:0; }
.item-info    { flex:1; }
.item-nome    { font-weight:600; font-size:14px; color:var(--marrom); }
.item-det     { font-size:12px; color:var(--marrom-claro); margin-top:2px; line-height:1.5; }
.item-preco   { font-weight:700; font-size:14px; color:var(--marrom); white-space:nowrap; }

/* ── Totais ── */
.totais       { border-top:1px solid rgba(61,43,31,.1); margin-top:4px; padding-top:12px; display:flex; flex-direction:column; gap:5px; }
.totais-linha { display:flex; justify-content:space-between; font-size:13px; color:var(--marrom-claro); }
.totais-linha.total { font-size:15px; font-weight:700; color:var(--marrom); margin-top:4px; }

/* ── Info cliente ── */
.info-grid  { display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-top:4px; }
.info-item  { background:var(--fundo,#FAF6EE); border-radius:10px; padding:10px 14px; }
.info-label { font-size:11px; text-transform:uppercase; letter-spacing:.04em; color:var(--marrom-claro); margin-bottom:3px; }
.info-val   { font-size:13px; font-weight:600; color:var(--marrom); }

/* ── Ações ── */
.acoes      { display:flex; flex-direction:column; gap:10px; margin-top:6px; }
.btn-cancel { background:#FEF2F2; color:#DC2626; border:1.5px solid #FECACA; border-radius:12px; padding:12px; font-size:14px; font-weight:600; cursor:pointer; width:100%; display:flex; align-items:center; justify-content:center; gap:8px; font-family:inherit; }
.btn-cancel:hover { background:#FEE2E2; }

/* ── Seção título ── */
.sec-label { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--marrom-claro); margin-bottom:12px; display:flex; align-items:center; gap:6px; }
</style>
</head>
<body>

<header class="site-header">
    <a href="cardapio.php" class="btn-voltar"><i class="fa-solid fa-arrow-left"></i></a>
    <div class="header-logo">🌿 Água <em>Limpa</em><small>Acompanhar pedido</small></div>
</header>

<div class="pg-wrap">

<?php if (!$pedido): ?>
    <div class="ped-card">
        <div class="ped-body">
            <p style="font-size:15px;color:var(--marrom);font-weight:600;margin-bottom:6px">Pedido não encontrado</p>
            <p style="color:var(--marrom-claro);font-size:13px">Confira o número ou entre em contato pelo WhatsApp do restaurante.</p>
            <a class="btn btn-outline" href="cardapio.php" style="margin-top:16px;display:inline-flex">
                <i class="fa-solid fa-utensils"></i> Voltar ao cardápio
            </a>
        </div>
    </div>

<?php else: ?>

    <?php if ($mensagem): 
        [$tipo_msg, $txt_msg] = explode('|', $mensagem, 2);
    ?>
    <div class="alerta <?= $tipo_msg === 'sucesso' ? 'sucesso' : 'erro' ?>" style="margin-bottom:14px">
        <i class="fa-solid fa-circle-info"></i> <?= htmlspecialchars($txt_msg) ?>
    </div>
    <?php endif; ?>

    <!-- CARD PRINCIPAL: STATUS + RASTREADOR -->
    <div class="ped-card">
        <div class="ped-head">
            <div>
                <div class="ped-num">Pedido #<?= str_pad($pedido['id'], 4, '0', STR_PAD_LEFT) ?></div>
                <div class="ped-data">
                    <?= date('d/m/Y \à\s H:i', strtotime($pedido['criado_em'])) ?>
                    &nbsp;·&nbsp;
                    <?= $pedido['metodo_entrega'] === 'entrega' ? '🛵 Entrega' : '🏠 Retirada' ?>
                </div>
            </div>
            <span class="s-pill s-<?= htmlspecialchars($statusAtual) ?>">
                <?php
                $icone_status = match($statusAtual) {
                    'novo'         => 'fa-clock',
                    'em_preparo'   => 'fa-fire-burner',
                    'pronto'       => 'fa-bell',
                    'saiu_entrega' => 'fa-motorcycle',
                    'entregue'     => 'fa-circle-check',
                    'cancelado'    => 'fa-ban',
                    default        => 'fa-circle',
                };
                ?>
                <i class="fa-solid <?= $icone_status ?>"></i>
                <?= htmlspecialchars($statusLabel[$statusAtual] ?? $statusAtual) ?>
            </span>
        </div>

        <div class="ped-body">

            <?php if ($cancelado): ?>
            <div class="cancel-banner">
                <i class="fa-solid fa-ban"></i>
                <div>
                    <strong>Pedido cancelado</strong>
                    <p>Este pedido foi cancelado e não será preparado. Faça um novo pedido se desejar.</p>
                </div>
            </div>
            <?php else: ?>
            <!-- RASTREADOR -->
            <div class="tracker">
                <?php foreach ($etapas as $slug => $etapa):
                    $idxEtapa = array_search($slug, $ordemEtapas);
                    $classe = '';
                    if ($idxAtual !== false) {
                        if ($idxEtapa < $idxAtual)       $classe = 'concluido';
                        elseif ($idxEtapa === $idxAtual)  $classe = 'atual concluido';
                    }
                ?>
                <div class="tracker-step <?= $classe ?>">
                    <div class="tracker-circulo">
                        <i class="fa-solid <?= $etapa['icone'] ?>"></i>
                    </div>
                    <div class="tracker-label"><?= $etapa['label'] ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

        </div>
    </div>

    <!-- CARD: ITENS DO PEDIDO -->
    <div class="ped-card">
        <div class="ped-body">
            <div class="sec-label"><i class="fa-solid fa-list-ul"></i> Itens do pedido</div>
            <div class="itens-lista">
            <?php foreach ($itens as $item): ?>
                <div class="item-row">
                    <div class="item-qtd"><?= (int)$item['quantidade'] ?>×</div>
                    <div class="item-info">
                        <div class="item-nome"><?= htmlspecialchars($item['nome_produto']) ?></div>
                        <div class="item-det">
                            <?php if (!empty($item['tamanho'])): ?>
                                <span>📦 <?= htmlspecialchars($item['tamanho']) ?></span><br>
                            <?php endif; ?>
                            <?php if (!empty($item['sabor'])): ?>
                                <span>🥤 <?= htmlspecialchars($item['sabor']) ?></span><br>
                            <?php endif; ?>
                            <?php if (!empty($proteinas_item[$item['id']])): ?>
                                <span>🥩 <?= htmlspecialchars(implode(', ', $proteinas_item[$item['id']])) ?></span><br>
                            <?php endif; ?>
                            <?php if (!empty($item['obs'])): ?>
                                <span>📝 <?= htmlspecialchars($item['obs']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="item-preco">R$ <?= number_format($item['preco_unit'] * $item['quantidade'], 2, ',', '.') ?></div>
                </div>
            <?php endforeach; ?>
            </div>

            <div class="totais">
                <div class="totais-linha">
                    <span>Subtotal</span>
                    <span>R$ <?= number_format((float)$pedido['subtotal'], 2, ',', '.') ?></span>
                </div>
                <?php if ((float)$pedido['taxa_entrega'] > 0): ?>
                <div class="totais-linha">
                    <span>🛵 Taxa de entrega</span>
                    <span>R$ <?= number_format((float)$pedido['taxa_entrega'], 2, ',', '.') ?></span>
                </div>
                <?php endif; ?>
                <div class="totais-linha total">
                    <span>Total</span>
                    <span>R$ <?= number_format((float)$pedido['total'], 2, ',', '.') ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- CARD: DADOS DO CLIENTE -->
    <div class="ped-card">
        <div class="ped-body">
            <div class="sec-label"><i class="fa-solid fa-user"></i> Dados do pedido</div>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Cliente</div>
                    <div class="info-val"><?= htmlspecialchars($pedido['cliente_nome'] ?? '-') ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">WhatsApp</div>
                    <div class="info-val"><?= htmlspecialchars($pedido['cliente_tel'] ?? '-') ?></div>
                </div>
                <div class="info-item" style="<?= $pedido['metodo_entrega']==='entrega'?'':'grid-column:span 2' ?>">
                    <div class="info-label">Tipo</div>
                    <div class="info-val"><?= $pedido['metodo_entrega']==='entrega' ? '🛵 Entrega' : '🏠 Retirada no local' ?></div>
                </div>
                <?php if ($pedido['metodo_entrega'] === 'entrega' && !empty($pedido['endereco_entrega'])): ?>
                <div class="info-item">
                    <div class="info-label">Endereço</div>
                    <div class="info-val"><?= htmlspecialchars($pedido['endereco_entrega']) ?></div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- AÇÕES -->
    <div class="acoes">
        <?php if ($podeCancelar): ?>
        <form method="post">
            <input type="hidden" name="pedido_id" value="<?= (int)$pedido['id'] ?>">
            <button class="btn-cancel" name="cancelar_pedido" value="1"
                    onclick="return confirm('Tem certeza que deseja cancelar este pedido?')">
                <i class="fa-solid fa-ban"></i> Cancelar pedido
            </button>
        </form>
        <?php endif; ?>
        <a class="btn btn-outline" href="cardapio.php">
            <i class="fa-solid fa-utensils"></i> Voltar ao cardápio
        </a>
    </div>

<?php endif; ?>
</div>

</body>
</html>