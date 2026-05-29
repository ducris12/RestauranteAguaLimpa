<?php
session_start();

require_once __DIR__ . '/conexao.php';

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

if (!isset($_SESSION['carrinho'])) $_SESSION['carrinho'] = [];
if (!isset($_SESSION['cliente']))  $_SESSION['cliente']  = [];
if (!isset($_SESSION['metodo']))   $_SESSION['metodo']   = 'retirada';

$cat = $_GET['cat'] ?? '';
$id  = $_GET['id']  ?? '';
if (!isset($produtos[$cat][$id])) {
    header('Location: cardapio.php'); exit;
}

$p      = $produtos[$cat][$id];
$metodo = $_SESSION['metodo'];

$ehMarmita = ($p['tipo'] === 'marmita');
$ehBebida  = ($p['tipo'] === 'bebida');

if ($ehMarmita && is_array($p['preco'])) {
    $tamanhoFixo  = array_key_first($p['preco']);
    $precoInicial = (float) reset($p['preco']);
} else {
    $tamanhoFixo  = '';
    $precoInicial = (float) $p['preco'];
}

$cfgTamanho   = $tamanhos[$tamanhoFixo] ?? ['max_proteinas' => 1, 'salada' => false];
$maxProteinas = (int)($cfgTamanho['max_proteinas'] ?? 1);

$saboresBebida = $p['sabores'] ?? [];

$erros = [];

if (isset($_POST['adicionar'])) {
    $qtdRaw   = trim($_POST['qtd']   ?? '1');
    $obs      = $ehMarmita ? trim($_POST['obs'] ?? '') : '';
    $escolhas = $_POST['proteinas']  ?? [];
    $sabor    = trim($_POST['sabor'] ?? '');

    $qtd = (int) $qtdRaw;
    if ($qtd < 1 || !ctype_digit($qtdRaw) || $qtd > 99) {
        $erros[] = 'Quantidade inválida. Informe um número entre 1 e 99.';
    }

    if ($ehMarmita) {
        $escolhas = array_slice(array_values($escolhas), 0, $maxProteinas);
        if (empty($escolhas)) {
            $erros[] = 'Escolha pelo menos 1 proteína.';
        }
    }

    if ($ehBebida && !empty($saboresBebida)) {
        if ($sabor === '' || !in_array($sabor, $saboresBebida, true)) {
            $erros[] = 'Escolha uma opção de bebida.';
        }
    }

    if (empty($erros)) {
        $chave = $id . '_' . $tamanhoFixo . '_' . md5(implode('|', $escolhas) . '|' . $obs . '|' . $sabor);
        if (isset($_SESSION['carrinho'][$chave])) {
            $_SESSION['carrinho'][$chave]['qtd'] += $qtd;
        } else {
            $_SESSION['carrinho'][$chave] = [
                'nome'      => $p['nome'],
                'img'       => $p['img'],
                'tamanho'   => $tamanhoFixo,
                'sabor'     => $sabor,
                'proteinas' => $ehMarmita ? $escolhas : [],
                'obs'       => $obs,
                'preco'     => $precoInicial,
                'qtd'       => $qtd,
                'tipo'      => $p['tipo'],
            ];
        }
        header('Location: cardapio.php'); exit;
    }
    $_SESSION['_prod_tmp'] = compact('qtdRaw', 'obs', 'escolhas', 'sabor');
}

$form_tmp = $_SESSION['_prod_tmp'] ?? [];
unset($_SESSION['_prod_tmp']);

$totalQtd = 0;
foreach ($_SESSION['carrinho'] as $i) $totalQtd += $i['qtd'];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($p['nome']) ?> – <?= htmlspecialchars($restaurante['nome'] ?? 'Água Limpa') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="style.css">
<style>
.aviso-proteina {
    background:#FFF8EC; border:1px solid #E8C97B;
    border-radius:var(--radius-sm);
    padding:10px 13px; font-size:12px; color:#7A5500;
    margin-top:12px; display:none;
}
.aviso-proteina.visivel { display:block; }

.erro-inline {
    display:flex; align-items:flex-start; gap:7px;
    background:#FEF2F2; border:1px solid #FECACA;
    border-radius:var(--radius-sm); padding:10px 13px;
    font-size:13px; color:#991B1B; margin-bottom:14px;
    line-height:1.4;
}
.erro-inline i { flex-shrink:0; margin-top:1px; }

.tamanho-badge {
    display:inline-flex; align-items:center; gap:8px;
    background:#F0F7F4; border:1px solid #C3DDD1;
    border-radius:var(--radius-sm); padding:10px 14px;
    font-size:13px; color:#2E7D52; font-weight:500;
    margin-top:4px;
}

.qtd-ctrl { display:flex; align-items:center; gap:10px; }
.qtd-btn {
    width:40px; height:40px; border-radius:50%;
    border:2px solid rgba(61,43,31,.15); background:var(--branco);
    color:var(--marrom); font-size:16px;
    display:flex; align-items:center; justify-content:center;
    cursor:pointer; transition:all var(--trans); flex-shrink:0;
}
.qtd-btn:hover { border-color:var(--vermelho); color:var(--vermelho); }

.qtd-input {
    width:64px; height:42px;
    text-align:center;
    border:2px solid rgba(61,43,31,.15);
    border-radius:var(--radius-sm);
    font-family:var(--font-sans);
    font-size:20px; font-weight:700;
    color:var(--marrom); background:var(--creme);
    outline:none; transition:border-color var(--trans);
    -moz-appearance:textfield;
}
.qtd-input::-webkit-outer-spin-button,
.qtd-input::-webkit-inner-spin-button { -webkit-appearance:none; }
.qtd-input:focus { border-color:var(--vermelho); }
.qtd-input.invalido { border-color:#F87171 !important; }

.sabor-select {
    width:100%; padding:11px 14px;
    border:2px solid rgba(61,43,31,.12);
    border-radius:var(--radius-sm);
    font-family:var(--font-sans); font-size:14px;
    color:var(--marrom); background:var(--creme);
    outline:none; cursor:pointer;
    transition:border-color var(--trans);
    appearance:none;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath fill='%236B4C3B' d='M6 8L0 0h12z'/%3E%3C/svg%3E");
    background-repeat:no-repeat;
    background-position:right 14px center;
    padding-right:38px;
}
.sabor-select:focus { border-color:var(--vermelho); }

.sabor-input {
    width:100%; padding:11px 14px;
    border:2px solid rgba(61,43,31,.12);
    border-radius:var(--radius-sm);
    font-family:var(--font-sans); font-size:14px;
    color:var(--marrom); background:var(--creme);
    outline:none; transition:border-color var(--trans);
}
.sabor-input:focus { border-color:var(--vermelho); }

.proteinas-grid {
    display:grid; grid-template-columns:repeat(2,1fr); gap:8px;
}
.proteina-card { position:relative; }
.proteina-card input[type=checkbox] { position:absolute; opacity:0; width:0; height:0; }
.proteina-label {
    display:flex; align-items:center; gap:9px;
    border:2px solid rgba(61,43,31,.10);
    border-radius:var(--radius-sm); padding:10px 12px;
    cursor:pointer; font-size:13px; font-weight:500;
    transition:all var(--trans); background:var(--creme); user-select:none;
}
.proteina-card input:checked + .proteina-label {
    border-color:var(--vermelho); background:rgba(122,20,20,.06); color:var(--vermelho);
}
.proteina-card input:disabled + .proteina-label { opacity:.42; cursor:not-allowed; }
.proteina-label:hover { border-color:var(--dourado); }
.check-icon {
    width:18px; height:18px; border-radius:4px;
    border:2px solid rgba(61,43,31,.2);
    display:flex; align-items:center; justify-content:center;
    flex-shrink:0; font-size:10px; transition:all var(--trans);
}
.proteina-card input:checked + .proteina-label .check-icon {
    background:var(--vermelho); border-color:var(--vermelho); color:var(--branco);
}

.sabor-grid {
    display:grid; grid-template-columns:repeat(2,1fr); gap:8px;
}
.sabor-card { position:relative; }
.sabor-card input[type=radio] { position:absolute; opacity:0; width:0; height:0; }
.sabor-label {
    display:flex; align-items:center; gap:9px;
    border:2px solid rgba(61,43,31,.10);
    border-radius:var(--radius-sm); padding:10px 12px;
    cursor:pointer; font-size:13px; font-weight:500;
    transition:all var(--trans); background:var(--creme); user-select:none;
}
.sabor-card input:checked + .sabor-label {
    border-color:var(--vermelho); background:rgba(122,20,20,.06); color:var(--vermelho);
}
.sabor-label:hover { border-color:var(--dourado); }
.radio-icon {
    width:18px; height:18px; border-radius:50%;
    border:2px solid rgba(61,43,31,.2);
    display:flex; align-items:center; justify-content:center;
    flex-shrink:0; font-size:8px; transition:all var(--trans);
}
.radio-icon i { opacity:0; }
.sabor-card input:checked + .sabor-label .radio-icon {
    background:var(--vermelho); border-color:var(--vermelho); color:var(--branco);
}
.sabor-card input:checked + .sabor-label .radio-icon i { opacity:1; }
.sabor-erro { margin-bottom:10px; }

.prot-contador {
    font-size:12px; font-weight:600;
    padding:3px 10px; border-radius:20px;
    background:var(--creme-escuro); color:var(--marrom-medio);
    margin-left:auto;
}
.prot-contador.ok  { background:rgba(46,125,82,.1); color:var(--verde); }
.prot-contador.err { background:rgba(122,20,20,.1); color:var(--vermelho); }
</style>
</head>
<body>

<header class="site-header">
    <a href="cardapio.php" class="btn-voltar" aria-label="Voltar">
        <i class="fa-solid fa-arrow-left"></i>
    </a>
    <h1 class="header-titulo"><?= htmlspecialchars($p['nome']) ?></h1>
    <a href="cardapio.php" class="icon-btn" title="Carrinho">
        <i class="fa-solid fa-basket-shopping"></i>
        <?php if ($totalQtd > 0): ?>
        <span class="badge"><?= $totalQtd ?></span>
        <?php endif; ?>
    </a>
</header>

<div class="produto-hero-wrap">
    <img class="produto-hero-img"
         src="<?= htmlspecialchars($p['img']) ?>"
         alt="<?= htmlspecialchars($p['nome']) ?>">
</div>

<form method="post" id="form-produto" novalidate>
<input type="hidden" name="adicionar" value="1">

<div class="pagina-container" style="max-width:560px;margin:0 auto;padding:0 16px">

    <div class="produto-info-card">
        <h2 class="produto-nome"><?= htmlspecialchars($p['nome']) ?></h2>
        <p class="produto-desc"><?= htmlspecialchars($p['descricao']) ?></p>
    </div>

    <?php if (!empty($erros)): ?>
    <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:4px">
        <?php foreach ($erros as $e): ?>
        <div class="erro-inline"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ($ehMarmita): ?>

    <div class="secao">
        <div class="secao-titulo">📦 Tamanho</div>
        <div class="tamanho-badge">
            <i class="fa-solid fa-box-open"></i>
            <?= htmlspecialchars($tamanhoFixo) ?> —
            <?php if ($tamanhoFixo === 'Família'): ?>
                até <?= $maxProteinas ?> proteínas + salada
            <?php else: ?>
                <?= $maxProteinas ?> proteína<?= $maxProteinas > 1 ? 's' : '' ?>
            <?php endif; ?>
        </div>
        <input type="hidden" name="tamanho" value="<?= htmlspecialchars($tamanhoFixo) ?>">
    </div>

    <div class="secao">
        <div class="secao-titulo">
            🥩 Escolha a(s) proteína(s)
            <span class="prot-contador" id="prot-contador">0 / <?= $maxProteinas ?></span>
        </div>

        <?php if (in_array('Escolha pelo menos 1 proteína.', $erros)): ?>
        <div class="erro-inline" style="margin-bottom:10px">
            <i class="fa-solid fa-circle-exclamation"></i> Escolha pelo menos 1 proteína.
        </div>
        <?php endif; ?>

        <div class="proteinas-grid">
        <?php foreach ($proteinas as $prot): ?>
        <div class="proteina-card">
            <input type="checkbox"
                   name="proteinas[]"
                   id="prot-<?= md5($prot) ?>"
                   value="<?= htmlspecialchars($prot) ?>"
                   <?= in_array($prot, $form_tmp['escolhas'] ?? []) ? 'checked' : '' ?>>
            <label class="proteina-label" for="prot-<?= md5($prot) ?>">
                <span class="check-icon"><i class="fa-solid fa-check"></i></span>
                <?= htmlspecialchars($prot) ?>
            </label>
        </div>
        <?php endforeach; ?>
        </div>

        <div class="aviso-proteina" id="aviso-proteina">
            ⚠️ Limite atingido: máximo <?= $maxProteinas ?> proteína<?= $maxProteinas>1?'s':'' ?> para este tamanho.
        </div>
    </div>

    <div class="secao">
        <div class="secao-titulo">
            📝 Observações
            <span class="secao-sub">opcional</span>
        </div>
        <textarea class="form-textarea" name="obs" rows="3"
                  placeholder="Ex: sem cebola, bem passado, sem pimenta…"
                  maxlength="300"><?= htmlspecialchars($form_tmp['obs'] ?? '') ?></textarea>
        <div style="font-size:11px;color:var(--marrom-claro);margin-top:4px;text-align:right" id="obs-contador">
            0 / 300 caracteres
        </div>
    </div>

    <?php else: ?>
    <input type="hidden" name="tamanho" value="">

    <div class="secao">
        <div class="secao-titulo">🥤 Escolha o refrigerante</div>
        <?php if (!empty($saboresBebida)): ?>
            <?php if (in_array('Escolha uma opção de bebida.', $erros)): ?>
            <div class="erro-inline sabor-erro">
                <i class="fa-solid fa-circle-exclamation"></i> Escolha uma opção de bebida.
            </div>
            <?php endif; ?>

            <div class="sabor-grid">
            <?php foreach ($saboresBebida as $sb): ?>
                <?php $saborId = 'sabor-' . md5($sb); ?>
                <div class="sabor-card">
                    <input type="radio"
                           name="sabor"
                           id="<?= $saborId ?>"
                           value="<?= htmlspecialchars($sb) ?>"
                           required
                           <?= ($form_tmp['sabor'] ?? '') === $sb ? 'checked' : '' ?>>
                    <label class="sabor-label" for="<?= $saborId ?>">
                        <span class="radio-icon"><i class="fa-solid fa-check"></i></span>
                        <?= htmlspecialchars($sb) ?>
                    </label>
                </div>
            <?php endforeach; ?>
            </div>

            <div style="font-size:11px;color:var(--marrom-claro);margin-top:6px">
                <i class="fa-solid fa-circle-info"></i> Toque em uma opção para selecionar, igual às proteínas.
            </div>
        <?php else: ?>
            <input class="sabor-input" type="text" name="sabor"
                   placeholder="Ex: sem gás, com gás…"
                   value="<?= htmlspecialchars($form_tmp['sabor'] ?? '') ?>">
            <div style="font-size:11px;color:var(--marrom-claro);margin-top:6px">
                <i class="fa-solid fa-circle-info"></i>
                Opcional — informe sua preferência.
            </div>
        <?php endif; ?>
    </div>

    <?php endif; ?>

    <div class="secao">
        <div class="secao-titulo">🔢 Quantidade</div>
        <div class="qtd-ctrl" role="group" aria-label="Controle de quantidade">
            <button type="button" class="qtd-btn" id="btn-menos" aria-label="Diminuir">
                <i class="fa-solid fa-minus" style="font-size:13px"></i>
            </button>
            <input type="number"
                   class="qtd-input"
                   name="qtd"
                   id="qtd-input"
                   value="<?= max(1, (int)($form_tmp['qtdRaw'] ?? 1)) ?>"
                   min="1" max="99"
                   inputmode="numeric"
                   pattern="[0-9]*"
                   aria-label="Quantidade">
            <button type="button" class="qtd-btn" id="btn-mais" aria-label="Aumentar">
                <i class="fa-solid fa-plus" style="font-size:13px"></i>
            </button>
            <span style="font-size:12px;color:var(--marrom-claro)">un.</span>
        </div>
        <div style="font-size:11px;color:var(--marrom-claro);margin-top:6px">
            <i class="fa-solid fa-circle-info"></i> Digite ou use os botões (máx. 99).
        </div>
    </div>

</div>

<div class="pb-cta"></div>

<div class="produto-cta">
    <div class="cta-preco-wrap">
        <div class="cta-preco-label">Total</div>
        <div class="cta-preco-valor" id="preco-display">
            R$ <?= number_format($precoInicial, 2, ',', '.') ?>
        </div>
    </div>
    <button type="submit" class="btn-add-cart" id="btn-add">
        <i class="fa-solid fa-basket-shopping"></i> Adicionar ao carrinho
    </button>
</div>

</form>

<script>
var precoBase    = <?= $precoInicial ?>;
var maxProteinas = <?= $maxProteinas ?>;
var ehMarmita    = <?= $ehMarmita ? 'true' : 'false' ?>;

var qtdEl    = document.getElementById('qtd-input');
var btnMenos = document.getElementById('btn-menos');
var btnMais  = document.getElementById('btn-mais');

function getQtd() {
    var v = parseInt(qtdEl.value, 10);
    return isNaN(v) || v < 1 ? 1 : v > 99 ? 99 : v;
}

function setQtd(n) {
    n = Math.max(1, Math.min(99, n));
    qtdEl.value = n;
    qtdEl.classList.toggle('invalido', false);
    atualizarPreco();
}

btnMenos.addEventListener('click', function () { setQtd(getQtd() - 1); });
btnMais.addEventListener ('click', function () { setQtd(getQtd() + 1); });

qtdEl.addEventListener('input', function () {
    var v  = parseInt(this.value, 10);
    var ok = !isNaN(v) && v >= 1 && v <= 99;
    this.classList.toggle('invalido', !ok && this.value !== '');
    atualizarPreco();
});

qtdEl.addEventListener('keydown', function (e) {
    var allow = ['Backspace','Delete','Tab','ArrowLeft','ArrowRight','ArrowUp','ArrowDown','Home','End'];
    if (!allow.includes(e.key) && !/^\d$/.test(e.key)) e.preventDefault();
});

function atualizarProteinas() {
    if (!ehMarmita) return;
    var cbs      = document.querySelectorAll('input[name="proteinas[]"]');
    var marcados = document.querySelectorAll('input[name="proteinas[]"]:checked').length;
    var aviso    = document.getElementById('aviso-proteina');
    var cont     = document.getElementById('prot-contador');

    cbs.forEach(function (cb) {
        cb.disabled = (!cb.checked && marcados >= maxProteinas);
    });

    if (aviso) aviso.classList.toggle('visivel', marcados >= maxProteinas);
    if (cont) {
        cont.textContent = marcados + ' / ' + maxProteinas;
        cont.className   = 'prot-contador' + (marcados === 0 ? '' : marcados <= maxProteinas ? ' ok' : ' err');
    }
}

if (ehMarmita) {
    document.querySelectorAll('input[name="proteinas[]"]').forEach(function (cb) {
        cb.addEventListener('change', atualizarProteinas);
    });
    atualizarProteinas();
}

function atualizarPreco() {
    var q     = getQtd();
    var total = precoBase * q;
    var el    = document.getElementById('preco-display');
    if (el) el.textContent = 'R$ ' + total.toFixed(2).replace('.', ',');
}
atualizarPreco();

(function () {
    var ta  = document.querySelector('textarea[name="obs"]');
    var cnt = document.getElementById('obs-contador');
    if (!ta || !cnt) return;
    function update() { cnt.textContent = ta.value.length + ' / 300 caracteres'; }
    ta.addEventListener('input', update);
    update();
})();

document.getElementById('form-produto').addEventListener('submit', function (e) {
    var qtd = getQtd();
    if (qtd < 1 || qtd > 99) {
        e.preventDefault();
        qtdEl.classList.add('invalido');
        qtdEl.focus();
        return;
    }
    if (ehMarmita) {
        var marcados = document.querySelectorAll('input[name="proteinas[]"]:checked').length;
        if (marcados === 0) {
            e.preventDefault();
            var grid = document.querySelector('.proteinas-grid');
            if (grid) grid.scrollIntoView({ behavior:'smooth', block:'center' });
        }
    } else {
        var opcoesSabor = document.querySelectorAll('input[name="sabor"][type="radio"]');
        var saborMarcado = document.querySelector('input[name="sabor"][type="radio"]:checked');
        if (opcoesSabor.length && !saborMarcado) {
            e.preventDefault();
            var saborGrid = document.querySelector('.sabor-grid');
            if (saborGrid) saborGrid.scrollIntoView({ behavior:'smooth', block:'center' });
        }
    }
});
</script>

</body>
</html>