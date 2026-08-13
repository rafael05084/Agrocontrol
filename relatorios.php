<?php
require_once "auth.php";
$paginaAtual = 'relatorios.php';

$periodo = $_GET['periodo'] ?? 'mes'; // hoje | semana | mes | personalizado
$dataInicio = $_GET['data_inicio'] ?? '';
$dataFim = $_GET['data_fim'] ?? '';

switch ($periodo) {
    case 'hoje':
        $inicio = date('Y-m-d 00:00:00');
        $fim = date('Y-m-d 23:59:59');
        break;
    case 'semana':
        $inicio = date('Y-m-d 00:00:00', strtotime('-6 days'));
        $fim = date('Y-m-d 23:59:59');
        break;
    case 'personalizado':
        $inicio = $dataInicio !== '' ? $dataInicio . ' 00:00:00' : date('Y-m-01 00:00:00');
        $fim = $dataFim !== '' ? $dataFim . ' 23:59:59' : date('Y-m-d 23:59:59');
        break;
    default: // mes
        $inicio = date('Y-m-01 00:00:00');
        $fim = date('Y-m-d 23:59:59');
}

// Resumo do período
$stmt = $conexao->prepare("SELECT COUNT(*) AS qtd_vendas, COALESCE(SUM(total),0) AS faturamento, COALESCE(AVG(total),0) AS ticket_medio
                            FROM vendas WHERE empresa_id = ? AND criado_em BETWEEN ? AND ?");
$stmt->bind_param("iss", $empresaId, $inicio, $fim);
$stmt->execute();
$resumo = $stmt->get_result()->fetch_assoc();

// Produtos mais vendidos no período
$stmt = $conexao->prepare("SELECT p.nome, SUM(vi.quantidade) AS qtd, SUM(vi.subtotal) AS total
                            FROM venda_itens vi INNER JOIN vendas v ON v.id = vi.venda_id INNER JOIN produtos p ON p.id = vi.produto_id
                            WHERE v.empresa_id = ? AND v.criado_em BETWEEN ? AND ?
                            GROUP BY vi.produto_id ORDER BY qtd DESC LIMIT 8");
$stmt->bind_param("iss", $empresaId, $inicio, $fim);
$stmt->execute();
$maisVendidos = $stmt->get_result();

// Produtos menos vendidos (que tiveram ao menos 1 venda) no período
$stmt = $conexao->prepare("SELECT p.nome, SUM(vi.quantidade) AS qtd
                            FROM venda_itens vi INNER JOIN vendas v ON v.id = vi.venda_id INNER JOIN produtos p ON p.id = vi.produto_id
                            WHERE v.empresa_id = ? AND v.criado_em BETWEEN ? AND ?
                            GROUP BY vi.produto_id ORDER BY qtd ASC LIMIT 5");
$stmt->bind_param("iss", $empresaId, $inicio, $fim);
$stmt->execute();
$menosVendidos = $stmt->get_result();

// Categorias com maior saída
$stmt = $conexao->prepare("SELECT COALESCE(c.nome,'Sem categoria') AS categoria, SUM(vi.subtotal) AS total
                            FROM venda_itens vi INNER JOIN vendas v ON v.id = vi.venda_id INNER JOIN produtos p ON p.id = vi.produto_id
                            LEFT JOIN categorias c ON c.id = p.categoria_id
                            WHERE v.empresa_id = ? AND v.criado_em BETWEEN ? AND ?
                            GROUP BY c.id ORDER BY total DESC LIMIT 6");
$stmt->bind_param("iss", $empresaId, $inicio, $fim);
$stmt->execute();
$categorias = $stmt->get_result();

// Vendas por dia (para o gráfico)
$stmt = $conexao->prepare("SELECT DATE(criado_em) AS dia, SUM(total) AS total FROM vendas WHERE empresa_id = ? AND criado_em BETWEEN ? AND ? GROUP BY DATE(criado_em) ORDER BY dia ASC");
$stmt->bind_param("iss", $empresaId, $inicio, $fim);
$stmt->execute();
$vendasPorDia = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Situação geral do estoque
$stmt = $conexao->prepare("SELECT
    SUM(CASE WHEN quantidade <= 0 THEN 1 ELSE 0 END) AS zerados,
    SUM(CASE WHEN quantidade > 0 AND quantidade <= estoque_minimo THEN 1 ELSE 0 END) AS baixos,
    SUM(CASE WHEN quantidade > estoque_minimo THEN 1 ELSE 0 END) AS ok,
    SUM(quantidade * preco_custo) AS valor_estoque
    FROM produtos WHERE empresa_id = ? AND ativo = 1");
$stmt->bind_param("i", $empresaId);
$stmt->execute();
$situacaoEstoque = $stmt->get_result()->fetch_assoc();

$maiorValorDia = 1;
foreach ($vendasPorDia as $v) { if ($v['total'] > $maiorValorDia) $maiorValorDia = $v['total']; }
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Relatórios — AgroControl</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="app.css">
</head>
<body>
<div class="app-layout">
    <?php include "menu.php"; ?>

    <main class="conteudo">
        <div class="conteudo-topo">
            <div>
                <h1>Relatórios</h1>
                <div class="sub">Desempenho de vendas, produtos e estoque por período.</div>
            </div>
        </div>

        <div class="caixa" style="margin-bottom:22px">
            <form method="GET" action="relatorios.php" class="caixa-topo" style="flex-wrap:wrap">
                <div class="busca-inline" style="flex-wrap:wrap">
                    <select name="periodo" onchange="this.form.submit()">
                        <option value="hoje" <?php echo $periodo==='hoje'?'selected':''; ?>>Hoje</option>
                        <option value="semana" <?php echo $periodo==='semana'?'selected':''; ?>>Últimos 7 dias</option>
                        <option value="mes" <?php echo $periodo==='mes'?'selected':''; ?>>Este mês</option>
                        <option value="personalizado" <?php echo $periodo==='personalizado'?'selected':''; ?>>Personalizado</option>
                    </select>
                    <?php if ($periodo === 'personalizado'): ?>
                        <input type="date" name="data_inicio" value="<?php echo htmlspecialchars($dataInicio); ?>">
                        <input type="date" name="data_fim" value="<?php echo htmlspecialchars($dataFim); ?>">
                        <button type="submit" class="btn btn-secundario" style="border-color:var(--borda);color:var(--verde-escuro);padding:9px 16px">Aplicar</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="grade-indicadores">
            <div class="indicador">
                <div class="rotulo">Faturamento do período</div>
                <div class="valor"><?php echo formatarMoeda($resumo['faturamento']); ?></div>
            </div>
            <div class="indicador">
                <div class="rotulo">Vendas realizadas</div>
                <div class="valor"><?php echo (int)$resumo['qtd_vendas']; ?></div>
            </div>
            <div class="indicador">
                <div class="rotulo">Ticket médio</div>
                <div class="valor"><?php echo formatarMoeda($resumo['ticket_medio']); ?></div>
            </div>
            <div class="indicador">
                <div class="rotulo">Valor em estoque (custo)</div>
                <div class="valor"><?php echo formatarMoeda($situacaoEstoque['valor_estoque'] ?? 0); ?></div>
            </div>
        </div>

        <div class="painel" style="margin-bottom:22px">
            <h3>Vendas por dia</h3>
            <?php if (empty($vendasPorDia)): ?>
                <div class="vazio"><div class="ic">▦</div>Nenhuma venda registrada neste período.</div>
            <?php else: ?>
            <div style="display:flex;align-items:flex-end;gap:8px;height:160px;padding-top:10px">
                <?php foreach ($vendasPorDia as $v):
                    $altura = max(6, round(($v['total'] / $maiorValorDia) * 140));
                ?>
                <div style="flex:1;text-align:center">
                    <div style="height:<?php echo $altura; ?>px;background:linear-gradient(180deg,var(--grao-claro),var(--grao));border-radius:5px 5px 0 0" title="<?php echo formatarMoeda($v['total']); ?>"></div>
                    <div style="font-size:10.5px;color:var(--texto-suave);margin-top:6px"><?php echo date('d/m', strtotime($v['dia'])); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <div class="grade-painel">
            <div class="painel">
                <h3>Produtos mais vendidos</h3>
                <?php if ($maisVendidos->num_rows === 0): ?>
                    <div class="vazio"><div class="ic">▦</div>Sem dados para este período.</div>
                <?php else: while ($m = $maisVendidos->fetch_assoc()): ?>
                    <div class="painel-lista-item">
                        <span><?php echo htmlspecialchars($m['nome']); ?></span>
                        <span><b><?php echo (float)$m['qtd']; ?> un.</b> · <?php echo formatarMoeda($m['total']); ?></span>
                    </div>
                <?php endwhile; endif; ?>
            </div>

            <div class="painel">
                <h3>Categorias com maior saída</h3>
                <?php if ($categorias->num_rows === 0): ?>
                    <div class="vazio"><div class="ic">▦</div>Sem dados para este período.</div>
                <?php else: while ($c = $categorias->fetch_assoc()): ?>
                    <div class="painel-lista-item">
                        <span><?php echo htmlspecialchars($c['categoria']); ?></span>
                        <b><?php echo formatarMoeda($c['total']); ?></b>
                    </div>
                <?php endwhile; endif; ?>
            </div>
        </div>

        <div class="grade-painel">
            <div class="painel">
                <h3>Produtos com menor saída</h3>
                <?php if ($menosVendidos->num_rows === 0): ?>
                    <div class="vazio"><div class="ic">▦</div>Sem dados para este período.</div>
                <?php else: while ($m = $menosVendidos->fetch_assoc()): ?>
                    <div class="painel-lista-item">
                        <span><?php echo htmlspecialchars($m['nome']); ?></span>
                        <b><?php echo (float)$m['qtd']; ?> un.</b>
                    </div>
                <?php endwhile; endif; ?>
            </div>

            <div class="painel">
                <h3>Situação do estoque</h3>
                <div class="painel-lista-item"><span>Produtos ok</span><span class="tag tag-ok"><?php echo (int)($situacaoEstoque['ok'] ?? 0); ?></span></div>
                <div class="painel-lista-item"><span>Estoque baixo</span><span class="tag tag-baixo"><?php echo (int)($situacaoEstoque['baixos'] ?? 0); ?></span></div>
                <div class="painel-lista-item"><span>Estoque zerado</span><span class="tag tag-zero"><?php echo (int)($situacaoEstoque['zerados'] ?? 0); ?></span></div>
                <div class="painel-lista-item"><span><a href="estoque.php">Ver detalhes no módulo de estoque →</a></span></div>
            </div>
        </div>
    </main>
</div>
</body>
</html>
