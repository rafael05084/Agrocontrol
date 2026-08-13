<?php
require_once "auth.php";
$paginaAtual = 'dashboard.php';

// ------------------------------------------------------------
// Indicadores principais
// ------------------------------------------------------------
$hoje = date('Y-m-d');
$inicioMes = date('Y-m-01');

// Vendas de hoje
$stmt = $conexao->prepare("SELECT COUNT(*) AS qtd, COALESCE(SUM(total),0) AS total FROM vendas WHERE empresa_id = ? AND DATE(criado_em) = ?");
$stmt->bind_param("is", $empresaId, $hoje);
$stmt->execute();
$vendasHoje = $stmt->get_result()->fetch_assoc();

// Faturamento do mês
$stmt = $conexao->prepare("SELECT COALESCE(SUM(total),0) AS total, COUNT(*) AS qtd FROM vendas WHERE empresa_id = ? AND criado_em >= ?");
$stmt->bind_param("is", $empresaId, $inicioMes);
$stmt->execute();
$faturamentoMes = $stmt->get_result()->fetch_assoc();

// Produtos cadastrados
$stmt = $conexao->prepare("SELECT COUNT(*) AS qtd FROM produtos WHERE empresa_id = ? AND ativo = 1");
$stmt->bind_param("i", $empresaId);
$stmt->execute();
$totalProdutos = $stmt->get_result()->fetch_assoc()['qtd'];

// Estoque baixo / zerado
$stmt = $conexao->prepare("SELECT COUNT(*) AS qtd FROM produtos WHERE empresa_id = ? AND ativo = 1 AND quantidade <= estoque_minimo AND quantidade > 0");
$stmt->bind_param("i", $empresaId);
$stmt->execute();
$estoqueBaixo = $stmt->get_result()->fetch_assoc()['qtd'];

$stmt = $conexao->prepare("SELECT COUNT(*) AS qtd FROM produtos WHERE empresa_id = ? AND ativo = 1 AND quantidade <= 0");
$stmt->bind_param("i", $empresaId);
$stmt->execute();
$estoqueZerado = $stmt->get_result()->fetch_assoc()['qtd'];

// Produtos próximos do vencimento (30 dias)
$stmt = $conexao->prepare("SELECT nome, validade, quantidade FROM produtos WHERE empresa_id = ? AND ativo = 1 AND validade IS NOT NULL AND validade <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) ORDER BY validade ASC LIMIT 6");
$stmt->bind_param("i", $empresaId);
$stmt->execute();
$vencendo = $stmt->get_result();

// Lista de produtos com estoque crítico (para o painel)
$stmt = $conexao->prepare("SELECT nome, quantidade, estoque_minimo FROM produtos WHERE empresa_id = ? AND ativo = 1 AND quantidade <= estoque_minimo ORDER BY quantidade ASC LIMIT 6");
$stmt->bind_param("i", $empresaId);
$stmt->execute();
$criticos = $stmt->get_result();

// Produtos mais vendidos (mês atual)
$stmt = $conexao->prepare("SELECT p.nome, SUM(vi.quantidade) AS qtd_vendida
                            FROM venda_itens vi
                            INNER JOIN vendas v ON v.id = vi.venda_id
                            INNER JOIN produtos p ON p.id = vi.produto_id
                            WHERE v.empresa_id = ? AND v.criado_em >= ?
                            GROUP BY vi.produto_id ORDER BY qtd_vendida DESC LIMIT 5");
$stmt->bind_param("is", $empresaId, $inicioMes);
$stmt->execute();
$maisVendidos = $stmt->get_result();

// Últimas vendas
$stmt = $conexao->prepare("SELECT v.id, v.total, v.forma_pagamento, v.criado_em, c.nome AS cliente_nome
                            FROM vendas v LEFT JOIN clientes c ON c.id = v.cliente_id
                            WHERE v.empresa_id = ? ORDER BY v.criado_em DESC LIMIT 6");
$stmt->bind_param("i", $empresaId);
$stmt->execute();
$ultimasVendas = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Painel — AgroControl</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="app.css">
</head>
<body>
<div class="app-layout">
    <?php include "menu.php"; ?>

    <main class="conteudo">
        <div class="conteudo-topo">
            <div>
                <h1>Olá, <?php echo htmlspecialchars(explode(' ', $usuarioNome)[0]); ?></h1>
                <div class="sub"><?php echo htmlspecialchars($empresaNome); ?> · <?php echo date('d/m/Y'); ?></div>
            </div>
            <a href="vendas.php" class="btn btn-primario">+ Nova venda</a>
        </div>

        <div class="grade-indicadores">
            <div class="indicador">
                <div class="rotulo">Vendas hoje <span class="badge-ic">$</span></div>
                <div class="valor"><?php echo formatarMoeda($vendasHoje['total']); ?></div>
                <div class="rodape"><?php echo (int)$vendasHoje['qtd']; ?> venda(s) registradas</div>
            </div>
            <div class="indicador">
                <div class="rotulo">Faturamento do mês <span class="badge-ic">▲</span></div>
                <div class="valor"><?php echo formatarMoeda($faturamentoMes['total']); ?></div>
                <div class="rodape"><?php echo (int)$faturamentoMes['qtd']; ?> venda(s) no mês</div>
            </div>
            <div class="indicador">
                <div class="rotulo">Produtos cadastrados <span class="badge-ic">▣</span></div>
                <div class="valor"><?php echo (int)$totalProdutos; ?></div>
                <div class="rodape"><a href="produtos.php">Ver todos →</a></div>
            </div>
            <div class="indicador <?php echo ($estoqueBaixo + $estoqueZerado) > 0 ? 'alerta' : ''; ?>">
                <div class="rotulo">Estoque baixo / zerado <span class="badge-ic">⚠</span></div>
                <div class="valor"><?php echo (int)$estoqueBaixo + (int)$estoqueZerado; ?></div>
                <div class="rodape"><?php echo (int)$estoqueZerado; ?> zerado(s) · <?php echo (int)$estoqueBaixo; ?> baixo(s)</div>
            </div>
        </div>

        <div class="grade-painel">
            <div class="painel">
                <h3>Produtos com estoque crítico</h3>
                <?php if ($criticos->num_rows === 0): ?>
                    <div class="vazio"><div class="ic">✓</div>Nenhum produto com estoque baixo no momento.</div>
                <?php else: while ($p = $criticos->fetch_assoc()):
                    $pct = $p['estoque_minimo'] > 0 ? min(100, round(($p['quantidade'] / max($p['estoque_minimo']*2,1)) * 100)) : 15;
                ?>
                    <div class="painel-lista-item">
                        <div style="flex:1">
                            <div><?php echo htmlspecialchars($p['nome']); ?></div>
                            <div class="silo-mini" style="margin-top:6px;max-width:220px">
                                <div class="silo-mini-barra"><div class="silo-mini-fill baixo" style="width:<?php echo $pct; ?>%"></div></div>
                            </div>
                        </div>
                        <span class="tag tag-baixo"><?php echo (float)$p['quantidade']; ?> un.</span>
                    </div>
                <?php endwhile; endif; ?>
            </div>

            <div class="painel">
                <h3>Vencendo em até 30 dias</h3>
                <?php if ($vencendo->num_rows === 0): ?>
                    <div class="vazio"><div class="ic">✓</div>Nenhum produto próximo do vencimento.</div>
                <?php else: while ($v = $vencendo->fetch_assoc()): ?>
                    <div class="painel-lista-item">
                        <span><?php echo htmlspecialchars($v['nome']); ?></span>
                        <span class="tag tag-neutro"><?php echo formatarData($v['validade']); ?></span>
                    </div>
                <?php endwhile; endif; ?>
            </div>
        </div>

        <div class="grade-painel">
            <div class="painel">
                <h3>Últimas vendas</h3>
                <?php if ($ultimasVendas->num_rows === 0): ?>
                    <div class="vazio"><div class="ic">$</div>Nenhuma venda registrada ainda. <a href="vendas.php">Registrar a primeira venda →</a></div>
                <?php else: while ($v = $ultimasVendas->fetch_assoc()): ?>
                    <div class="painel-lista-item">
                        <span><?php echo htmlspecialchars($v['cliente_nome'] ?? 'Cliente não identificado'); ?> · <?php echo date('d/m H:i', strtotime($v['criado_em'])); ?></span>
                        <b><?php echo formatarMoeda($v['total']); ?></b>
                    </div>
                <?php endwhile; endif; ?>
            </div>

            <div class="painel">
                <h3>Mais vendidos no mês</h3>
                <?php if ($maisVendidos->num_rows === 0): ?>
                    <div class="vazio"><div class="ic">▦</div>Ainda sem dados suficientes.</div>
                <?php else: while ($m = $maisVendidos->fetch_assoc()): ?>
                    <div class="painel-lista-item">
                        <span><?php echo htmlspecialchars($m['nome']); ?></span>
                        <span class="tag tag-ok"><?php echo (float)$m['qtd_vendida']; ?> un.</span>
                    </div>
                <?php endwhile; endif; ?>
            </div>
        </div>
    </main>
</div>
</body>
</html>
