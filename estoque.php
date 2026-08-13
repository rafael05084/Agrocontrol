<?php
require_once "auth.php";
$paginaAtual = 'estoque.php';

$stmt = $conexao->prepare("SELECT id, nome, quantidade FROM produtos WHERE empresa_id = ? AND ativo = 1 ORDER BY nome");
$stmt->bind_param("i", $empresaId);
$stmt->execute();
$produtosLista = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Filtro da listagem principal
$filtro = $_GET['filtro'] ?? 'todos'; // todos | baixo | zerado
$sql = "SELECT * FROM produtos WHERE empresa_id = ? AND ativo = 1";
if ($filtro === 'baixo') $sql .= " AND quantidade <= estoque_minimo AND quantidade > 0";
if ($filtro === 'zerado') $sql .= " AND quantidade <= 0";
$sql .= " ORDER BY quantidade ASC LIMIT 100";
$stmt = $conexao->prepare($sql);
$stmt->bind_param("i", $empresaId);
$stmt->execute();
$produtosEstoque = $stmt->get_result();

// Histórico recente de movimentações
$stmt = $conexao->prepare("SELECT m.*, p.nome AS produto_nome, u.nome AS usuario_nome
                            FROM estoque_movimentacoes m
                            INNER JOIN produtos p ON p.id = m.produto_id
                            LEFT JOIN usuarios u ON u.id = m.usuario_id
                            WHERE m.empresa_id = ? ORDER BY m.criado_em DESC LIMIT 15");
$stmt->bind_param("i", $empresaId);
$stmt->execute();
$movimentacoes = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Estoque — AgroControl</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="app.css">
</head>
<body>
<div class="app-layout">
    <?php include "menu.php"; ?>

    <main class="conteudo">
        <div class="conteudo-topo">
            <div>
                <h1>Estoque</h1>
                <div class="sub">Registre entradas e saídas e acompanhe o histórico de movimentações.</div>
            </div>
            <button class="btn btn-primario" onclick="document.getElementById('modalMov').style.display='flex'">+ Movimentar estoque</button>
        </div>

        <?php if (isset($_GET['sucesso'])): ?>
            <div class="alerta alerta-sucesso" style="max-width:780px">Movimentação registrada com sucesso.</div>
        <?php endif; ?>

        <div class="grade-painel" style="grid-template-columns:1.5fr 1fr">
            <div class="caixa">
                <div class="caixa-topo">
                    <h3>Situação atual</h3>
                    <div class="busca-inline">
                        <a href="estoque.php?filtro=todos" class="btn btn-secundario" style="border-color:var(--borda);color:var(--verde-escuro);padding:8px 14px;<?php echo $filtro==='todos'?'background:var(--areia)':''; ?>">Todos</a>
                        <a href="estoque.php?filtro=baixo" class="btn btn-secundario" style="border-color:var(--borda);color:var(--verde-escuro);padding:8px 14px;<?php echo $filtro==='baixo'?'background:var(--areia)':''; ?>">Baixo</a>
                        <a href="estoque.php?filtro=zerado" class="btn btn-secundario" style="border-color:var(--borda);color:var(--verde-escuro);padding:8px 14px;<?php echo $filtro==='zerado'?'background:var(--areia)':''; ?>">Zerado</a>
                    </div>
                </div>
                <?php if ($produtosEstoque->num_rows === 0): ?>
                    <div class="vazio"><div class="ic">▤</div>Nenhum produto encontrado para este filtro.</div>
                <?php else: ?>
                <table>
                    <thead><tr><th>Produto</th><th>Qtd. atual</th><th>Mínimo</th><th>Situação</th></tr></thead>
                    <tbody>
                        <?php while ($p = $produtosEstoque->fetch_assoc()):
                            if ($p['quantidade'] <= 0) { $tag = '<span class="tag tag-zero">Zerado</span>'; }
                            elseif ($p['quantidade'] <= $p['estoque_minimo']) { $tag = '<span class="tag tag-baixo">Baixo</span>'; }
                            else { $tag = '<span class="tag tag-ok">Ok</span>'; }
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($p['nome']); ?></td>
                            <td><b><?php echo (float)$p['quantidade']; ?></b></td>
                            <td><?php echo (float)$p['estoque_minimo']; ?></td>
                            <td><?php echo $tag; ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>

            <div class="painel">
                <h3>Últimas movimentações</h3>
                <?php if ($movimentacoes->num_rows === 0): ?>
                    <div class="vazio"><div class="ic">▤</div>Nenhuma movimentação registrada ainda.</div>
                <?php else: while ($m = $movimentacoes->fetch_assoc()): ?>
                    <div class="painel-lista-item">
                        <div>
                            <div><?php echo htmlspecialchars($m['produto_nome']); ?></div>
                            <div style="font-size:11.5px;color:var(--texto-suave)"><?php echo date('d/m H:i', strtotime($m['criado_em'])); ?> · <?php echo htmlspecialchars($m['usuario_nome'] ?? 'Sistema'); ?></div>
                        </div>
                        <span class="tag <?php echo $m['tipo']==='entrada'?'tag-ok':'tag-baixo'; ?>"><?php echo $m['tipo']==='entrada' ? '+' : '-'; ?><?php echo (float)$m['quantidade']; ?></span>
                    </div>
                <?php endwhile; endif; ?>
            </div>
        </div>
    </main>
</div>

<!-- Modal de movimentação -->
<div id="modalMov" style="display:none;position:fixed;inset:0;background:rgba(31,61,43,.55);align-items:center;justify-content:center;z-index:100">
    <div class="form-caixa" style="width:100%;max-width:440px">
        <h3 style="margin-bottom:16px">Movimentar estoque</h3>
        <form method="POST" action="estoque-movimentar.php">
            <div class="campo">
                <label>Produto</label>
                <select name="produto_id" required>
                    <option value="">Selecione...</option>
                    <?php foreach ($produtosLista as $p): ?>
                        <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['nome']); ?> (atual: <?php echo (float)$p['quantidade']; ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="campo-linha">
                <div class="campo">
                    <label>Tipo</label>
                    <select name="tipo" required>
                        <option value="entrada">Entrada</option>
                        <option value="saida">Saída</option>
                    </select>
                </div>
                <div class="campo">
                    <label>Quantidade</label>
                    <input type="number" step="0.01" min="0.01" name="quantidade" required>
                </div>
            </div>
            <div class="campo">
                <label>Motivo (opcional)</label>
                <input type="text" name="motivo" placeholder="Ex: compra de reposição, perda, ajuste...">
            </div>
            <div class="form-acoes">
                <button type="submit" class="btn btn-primario">Registrar</button>
                <button type="button" class="btn btn-secundario" style="border-color:var(--borda);color:var(--verde-escuro)" onclick="document.getElementById('modalMov').style.display='none'">Cancelar</button>
            </div>
        </form>
    </div>
</div>
</body>
</html>
