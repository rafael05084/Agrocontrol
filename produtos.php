<?php
require_once "auth.php";
$paginaAtual = 'produtos.php';

// Carrega categorias e fornecedores da empresa (para filtros e formulário)
$stmt = $conexao->prepare("SELECT id, nome FROM categorias WHERE empresa_id = ? ORDER BY nome");
$stmt->bind_param("i", $empresaId);
$stmt->execute();
$categorias = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt = $conexao->prepare("SELECT id, nome FROM fornecedores WHERE empresa_id = ? ORDER BY nome");
$stmt->bind_param("i", $empresaId);
$stmt->execute();
$fornecedores = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Se veio ?editar=ID, carrega o produto para edição
$produtoEditar = null;
if (isset($_GET['editar'])) {
    $stmt = $conexao->prepare("SELECT * FROM produtos WHERE id = ? AND empresa_id = ?");
    $stmt->bind_param("ii", $_GET['editar'], $empresaId);
    $stmt->execute();
    $produtoEditar = $stmt->get_result()->fetch_assoc();
}

$modoFormulario = isset($_GET['novo']) || $produtoEditar !== null;

// ------------------------------------------------------------
// Listagem com busca e filtro de categoria
// ------------------------------------------------------------
$busca = trim($_GET['busca'] ?? '');
$filtroCategoria = $_GET['categoria'] ?? '';

$sql = "SELECT p.*, c.nome AS categoria_nome FROM produtos p
        LEFT JOIN categorias c ON c.id = p.categoria_id
        WHERE p.empresa_id = ? AND p.ativo = 1";
$tipos = "i";
$params = [$empresaId];

if ($busca !== '') {
    $sql .= " AND (p.nome LIKE ? OR p.codigo LIKE ? OR p.codigo_barras LIKE ?)";
    $like = "%$busca%";
    $tipos .= "sss";
    array_push($params, $like, $like, $like);
}
if ($filtroCategoria !== '') {
    $sql .= " AND p.categoria_id = ?";
    $tipos .= "i";
    $params[] = $filtroCategoria;
}
$sql .= " ORDER BY p.nome ASC LIMIT 100";

$stmt = $conexao->prepare($sql);
$stmt->bind_param($tipos, ...$params);
$stmt->execute();
$produtos = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Produtos — AgroControl</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="app.css">
</head>
<body>
<div class="app-layout">
    <?php include "menu.php"; ?>

    <main class="conteudo">
        <div class="conteudo-topo">
            <div>
                <h1>Produtos</h1>
                <div class="sub">Cadastre e gerencie os produtos comercializados pela agropecuária.</div>
            </div>
            <?php if (!$modoFormulario): ?>
                <a href="produtos.php?novo=1" class="btn btn-primario">+ Novo produto</a>
            <?php else: ?>
                <a href="produtos.php" class="btn btn-secundario" style="border-color:var(--borda);color:var(--verde-escuro)">← Voltar à lista</a>
            <?php endif; ?>
        </div>

        <?php if (isset($_GET['sucesso'])): ?>
            <div class="alerta alerta-sucesso" style="max-width:780px"><?php echo $_GET['sucesso'] === 'excluido' ? 'Produto excluído com sucesso.' : 'Produto salvo com sucesso.'; ?></div>
        <?php endif; ?>

        <?php if ($modoFormulario): ?>
            <!-- ==================== FORMULÁRIO ==================== -->
            <div class="form-caixa">
                <form method="POST" action="produto-salvar.php" enctype="multipart/form-data">
                    <?php if ($produtoEditar): ?>
                        <input type="hidden" name="id" value="<?php echo $produtoEditar['id']; ?>">
                    <?php endif; ?>

                    <div class="form-grade-2">
                        <div class="campo">
                            <label>Nome do produto *</label>
                            <input type="text" name="nome" required value="<?php echo htmlspecialchars($produtoEditar['nome'] ?? ''); ?>">
                        </div>
                        <div class="campo">
                            <label>Categoria</label>
                            <select name="categoria_id">
                                <option value="">Selecione...</option>
                                <?php foreach ($categorias as $c): ?>
                                    <option value="<?php echo $c['id']; ?>" <?php echo (isset($produtoEditar['categoria_id']) && $produtoEditar['categoria_id'] == $c['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['nome']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-grade-3">
                        <div class="campo">
                            <label>Código interno</label>
                            <input type="text" name="codigo" value="<?php echo htmlspecialchars($produtoEditar['codigo'] ?? ''); ?>">
                        </div>
                        <div class="campo">
                            <label>Código de barras</label>
                            <input type="text" name="codigo_barras" value="<?php echo htmlspecialchars($produtoEditar['codigo_barras'] ?? ''); ?>">
                        </div>
                        <div class="campo">
                            <label>Fornecedor</label>
                            <select name="fornecedor_id">
                                <option value="">Selecione...</option>
                                <?php foreach ($fornecedores as $f): ?>
                                    <option value="<?php echo $f['id']; ?>" <?php echo (isset($produtoEditar['fornecedor_id']) && $produtoEditar['fornecedor_id'] == $f['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($f['nome']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="campo">
                        <label>Descrição</label>
                        <textarea name="descricao" rows="3"><?php echo htmlspecialchars($produtoEditar['descricao'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-grade-3">
                        <div class="campo">
                            <label>Preço de custo (R$)</label>
                            <input type="number" step="0.01" min="0" name="preco_custo" value="<?php echo $produtoEditar['preco_custo'] ?? '0'; ?>">
                        </div>
                        <div class="campo">
                            <label>Preço de venda (R$) *</label>
                            <input type="number" step="0.01" min="0" name="preco_venda" required value="<?php echo $produtoEditar['preco_venda'] ?? '0'; ?>">
                        </div>
                        <div class="campo">
                            <label>Quantidade em estoque</label>
                            <input type="number" step="0.01" min="0" name="quantidade" value="<?php echo $produtoEditar['quantidade'] ?? '0'; ?>">
                        </div>
                    </div>

                    <div class="form-grade-3">
                        <div class="campo">
                            <label>Estoque mínimo</label>
                            <input type="number" step="0.01" min="0" name="estoque_minimo" value="<?php echo $produtoEditar['estoque_minimo'] ?? '0'; ?>">
                        </div>
                        <div class="campo">
                            <label>Lote</label>
                            <input type="text" name="lote" value="<?php echo htmlspecialchars($produtoEditar['lote'] ?? ''); ?>">
                        </div>
                        <div class="campo">
                            <label>Validade</label>
                            <input type="date" name="validade" value="<?php echo $produtoEditar['validade'] ?? ''; ?>">
                        </div>
                    </div>

                    <div class="campo">
                        <label>Imagem do produto</label>
                        <input type="file" name="imagem" accept="image/*">
                        <?php if (!empty($produtoEditar['imagem'])): ?>
                            <div style="margin-top:8px"><img src="<?php echo htmlspecialchars($produtoEditar['imagem']); ?>" style="width:70px;border-radius:8px;border:1px solid var(--borda)"></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-acoes">
                        <button type="submit" class="btn btn-primario">Salvar produto</button>
                        <a href="produtos.php" class="btn btn-secundario" style="border-color:var(--borda);color:var(--verde-escuro)">Cancelar</a>
                    </div>
                </form>
            </div>

        <?php else: ?>
            <!-- ==================== LISTAGEM ==================== -->
            <div class="caixa">
                <div class="caixa-topo">
                    <h3>Todos os produtos</h3>
                    <form class="busca-inline" method="GET" action="produtos.php">
                        <input type="text" name="busca" placeholder="Buscar por nome ou código..." value="<?php echo htmlspecialchars($busca); ?>">
                        <select name="categoria">
                            <option value="">Todas categorias</option>
                            <?php foreach ($categorias as $c): ?>
                                <option value="<?php echo $c['id']; ?>" <?php echo ($filtroCategoria == $c['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['nome']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-secundario" style="border-color:var(--borda);color:var(--verde-escuro);padding:9px 16px">Filtrar</button>
                    </form>
                </div>

                <?php if ($produtos->num_rows === 0): ?>
                    <div class="vazio"><div class="ic">▣</div>Nenhum produto encontrado. <a href="produtos.php?novo=1">Cadastrar o primeiro produto →</a></div>
                <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Produto</th>
                            <th>Categoria</th>
                            <th>Preço venda</th>
                            <th>Estoque</th>
                            <th>Situação</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($p = $produtos->fetch_assoc()):
                            if ($p['quantidade'] <= 0) { $tag = '<span class="tag tag-zero">Zerado</span>'; }
                            elseif ($p['quantidade'] <= $p['estoque_minimo']) { $tag = '<span class="tag tag-baixo">Estoque baixo</span>'; }
                            else { $tag = '<span class="tag tag-ok">Ok</span>'; }
                        ?>
                        <tr>
                            <td><b><?php echo htmlspecialchars($p['nome']); ?></b><?php if ($p['codigo']): ?><br><span style="color:var(--texto-suave);font-size:12px">Cód: <?php echo htmlspecialchars($p['codigo']); ?></span><?php endif; ?></td>
                            <td><?php echo htmlspecialchars($p['categoria_nome'] ?? '-'); ?></td>
                            <td><?php echo formatarMoeda($p['preco_venda']); ?></td>
                            <td><?php echo (float)$p['quantidade']; ?></td>
                            <td><?php echo $tag; ?></td>
                            <td>
                                <div class="acoes-tabela">
                                    <a href="produtos.php?editar=<?php echo $p['id']; ?>" class="btn-icone" title="Editar">✎</a>
                                    <a href="produto-excluir.php?id=<?php echo $p['id']; ?>" class="btn-icone excluir" title="Excluir" onclick="return confirm('Excluir este produto?');">✕</a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
