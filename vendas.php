<?php
require_once "auth.php";
$paginaAtual = 'vendas.php';

$stmt = $conexao->prepare("SELECT id, nome, preco_venda, quantidade, codigo FROM produtos WHERE empresa_id = ? AND ativo = 1 AND quantidade > 0 ORDER BY nome");
$stmt->bind_param("i", $empresaId);
$stmt->execute();
$produtosDisponiveis = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt = $conexao->prepare("SELECT id, nome FROM clientes WHERE empresa_id = ? ORDER BY nome");
$stmt->bind_param("i", $empresaId);
$stmt->execute();
$clientesLista = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Vendas — AgroControl</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="app.css">
</head>
<body>
<div class="app-layout">
    <?php include "menu.php"; ?>

    <main class="conteudo">
        <div class="conteudo-topo">
            <div>
                <h1>Vendas (PDV)</h1>
                <div class="sub">Pesquise produtos, monte o carrinho e finalize a venda.</div>
            </div>
        </div>

        <?php if (isset($_GET['sucesso'])): ?>
            <div class="alerta alerta-sucesso" style="max-width:780px">Venda registrada com sucesso! Estoque atualizado automaticamente.</div>
        <?php endif; ?>
        <?php if (isset($_GET['erro'])): ?>
            <div class="alerta alerta-erro" style="max-width:780px">Não foi possível concluir a venda. Verifique o estoque disponível.</div>
        <?php endif; ?>

        <div class="pdv-layout">
            <div class="caixa">
                <div class="caixa-topo">
                    <h3>Produtos</h3>
                    <div class="busca-inline">
                        <input type="text" id="buscaProduto" placeholder="Buscar produto ou código..." onkeyup="filtrarProdutos()">
                    </div>
                </div>
                <div class="pdv-produtos" id="listaProdutos">
                    <?php if (empty($produtosDisponiveis)): ?>
                        <div class="vazio"><div class="ic">▣</div>Nenhum produto disponível em estoque. <a href="produtos.php?novo=1">Cadastrar produto →</a></div>
                    <?php else: foreach ($produtosDisponiveis as $p): ?>
                        <div class="pdv-produto-item" data-nome="<?php echo htmlspecialchars(mb_strtolower($p['nome'])); ?>" data-codigo="<?php echo htmlspecialchars(mb_strtolower($p['codigo'] ?? '')); ?>"
                             onclick="adicionarItem(<?php echo $p['id']; ?>, '<?php echo htmlspecialchars(addslashes($p['nome'])); ?>', <?php echo $p['preco_venda']; ?>, <?php echo $p['quantidade']; ?>)">
                            <div class="info">
                                <b><?php echo htmlspecialchars($p['nome']); ?></b>
                                <span>Disponível: <?php echo (float)$p['quantidade']; ?> un.</span>
                            </div>
                            <span class="preco"><?php echo formatarMoeda($p['preco_venda']); ?></span>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>

            <div class="caixa">
                <div class="caixa-topo"><h3>Carrinho</h3></div>
                <div style="padding:20px">
                    <div id="carrinhoVazio" class="vazio" style="padding:30px 10px"><div class="ic">$</div>Nenhum item adicionado ainda.</div>
                    <div id="itensCarrinho"></div>

                    <div class="campo" style="margin-top:16px">
                        <label>Cliente (opcional)</label>
                        <select id="clienteSelect">
                            <option value="">Consumidor não identificado</option>
                            <?php foreach ($clientesLista as $c): ?>
                                <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['nome']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo-linha">
                        <div class="campo">
                            <label>Desconto (R$)</label>
                            <input type="number" id="descontoInput" step="0.01" min="0" value="0" onchange="atualizarTotal()">
                        </div>
                        <div class="campo">
                            <label>Pagamento</label>
                            <select id="pagamentoSelect">
                                <option value="dinheiro">Dinheiro</option>
                                <option value="pix">Pix</option>
                                <option value="debito">Cartão de débito</option>
                                <option value="credito">Cartão de crédito</option>
                                <option value="outro">Outro</option>
                            </select>
                        </div>
                    </div>

                    <div class="pdv-total">
                        <span>Total</span>
                        <span id="totalVenda">R$ 0,00</span>
                    </div>

                    <form method="POST" action="venda-finalizar.php" id="formVenda">
                        <input type="hidden" name="itens" id="itensInput">
                        <input type="hidden" name="cliente_id" id="clienteInput">
                        <input type="hidden" name="desconto" id="descontoOculto">
                        <input type="hidden" name="forma_pagamento" id="pagamentoOculto">
                        <button type="submit" class="btn btn-primario btn-bloco" id="btnFinalizar" disabled>Finalizar venda</button>
                    </form>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
let carrinho = {}; // { produtoId: {nome, preco, qtd, maxQtd} }

function filtrarProdutos() {
    const termo = document.getElementById('buscaProduto').value.toLowerCase();
    document.querySelectorAll('#listaProdutos .pdv-produto-item').forEach(item => {
        const nome = item.dataset.nome || '';
        const codigo = item.dataset.codigo || '';
        item.style.display = (nome.includes(termo) || codigo.includes(termo)) ? 'flex' : 'none';
    });
}

function adicionarItem(id, nome, preco, maxQtd) {
    if (carrinho[id]) {
        if (carrinho[id].qtd < maxQtd) carrinho[id].qtd += 1;
    } else {
        carrinho[id] = { nome, preco, qtd: 1, maxQtd };
    }
    renderizarCarrinho();
}

function alterarQtd(id, delta) {
    if (!carrinho[id]) return;
    carrinho[id].qtd += delta;
    if (carrinho[id].qtd <= 0) delete carrinho[id];
    else if (carrinho[id].qtd > carrinho[id].maxQtd) carrinho[id].qtd = carrinho[id].maxQtd;
    renderizarCarrinho();
}

function renderizarCarrinho() {
    const container = document.getElementById('itensCarrinho');
    const vazio = document.getElementById('carrinhoVazio');
    const ids = Object.keys(carrinho);

    if (ids.length === 0) {
        vazio.style.display = 'block';
        container.innerHTML = '';
        document.getElementById('btnFinalizar').disabled = true;
    } else {
        vazio.style.display = 'none';
        document.getElementById('btnFinalizar').disabled = false;
        container.innerHTML = ids.map(id => {
            const item = carrinho[id];
            const subtotal = (item.preco * item.qtd).toFixed(2).replace('.', ',');
            return `<div class="pdv-carrinho-item">
                <span>${item.nome}</span>
                <div class="qtd">
                    <button type="button" onclick="alterarQtd(${id}, -1)">−</button>
                    <span>${item.qtd}</span>
                    <button type="button" onclick="alterarQtd(${id}, 1)">+</button>
                    <b style="margin-left:10px">R$ ${subtotal}</b>
                </div>
            </div>`;
        }).join('');
    }
    atualizarTotal();
}

function atualizarTotal() {
    const desconto = parseFloat(document.getElementById('descontoInput').value) || 0;
    let total = 0;
    Object.values(carrinho).forEach(item => total += item.preco * item.qtd);
    total = Math.max(total - desconto, 0);
    document.getElementById('totalVenda').textContent = 'R$ ' + total.toFixed(2).replace('.', ',');
}

document.getElementById('formVenda').addEventListener('submit', function(e) {
    const ids = Object.keys(carrinho);
    if (ids.length === 0) { e.preventDefault(); return; }
    const itens = ids.map(id => ({ produto_id: parseInt(id), quantidade: carrinho[id].qtd, preco_unitario: carrinho[id].preco }));
    document.getElementById('itensInput').value = JSON.stringify(itens);
    document.getElementById('clienteInput').value = document.getElementById('clienteSelect').value;
    document.getElementById('descontoOculto').value = document.getElementById('descontoInput').value || 0;
    document.getElementById('pagamentoOculto').value = document.getElementById('pagamentoSelect').value;
});
</script>
</body>
</html>
