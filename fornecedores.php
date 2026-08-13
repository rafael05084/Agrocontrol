<?php
require_once "auth.php";
$paginaAtual = 'fornecedores.php';

$fornecedorEditar = null;
if (isset($_GET['editar'])) {
    $stmt = $conexao->prepare("SELECT * FROM fornecedores WHERE id = ? AND empresa_id = ?");
    $stmt->bind_param("ii", $_GET['editar'], $empresaId);
    $stmt->execute();
    $fornecedorEditar = $stmt->get_result()->fetch_assoc();
}
$modoFormulario = isset($_GET['novo']) || $fornecedorEditar !== null;

$busca = trim($_GET['busca'] ?? '');
$sql = "SELECT f.*, (SELECT COUNT(*) FROM produtos p WHERE p.fornecedor_id = f.id AND p.ativo = 1) AS total_produtos
        FROM fornecedores f WHERE f.empresa_id = ?";
$tipos = "i"; $params = [$empresaId];
if ($busca !== '') { $sql .= " AND f.nome LIKE ?"; $tipos .= "s"; $params[] = "%$busca%"; }
$sql .= " ORDER BY f.nome LIMIT 100";
$stmt = $conexao->prepare($sql);
$stmt->bind_param($tipos, ...$params);
$stmt->execute();
$fornecedores = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Fornecedores — AgroControl</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="app.css">
</head>
<body>
<div class="app-layout">
    <?php include "menu.php"; ?>

    <main class="conteudo">
        <div class="conteudo-topo">
            <div>
                <h1>Fornecedores</h1>
                <div class="sub">Cadastro de empresas fornecedoras vinculadas aos produtos.</div>
            </div>
            <?php if (!$modoFormulario): ?>
                <a href="fornecedores.php?novo=1" class="btn btn-primario">+ Novo fornecedor</a>
            <?php else: ?>
                <a href="fornecedores.php" class="btn btn-secundario" style="border-color:var(--borda);color:var(--verde-escuro)">← Voltar à lista</a>
            <?php endif; ?>
        </div>

        <?php if (isset($_GET['sucesso'])): ?>
            <div class="alerta alerta-sucesso" style="max-width:780px">Fornecedor salvo com sucesso.</div>
        <?php endif; ?>

        <?php if ($modoFormulario): ?>
            <div class="form-caixa">
                <form method="POST" action="fornecedor-salvar.php">
                    <?php if ($fornecedorEditar): ?><input type="hidden" name="id" value="<?php echo $fornecedorEditar['id']; ?>"><?php endif; ?>
                    <div class="form-grade-2">
                        <div class="campo">
                            <label>Nome da empresa *</label>
                            <input type="text" name="nome" required value="<?php echo htmlspecialchars($fornecedorEditar['nome'] ?? ''); ?>">
                        </div>
                        <div class="campo">
                            <label>CNPJ</label>
                            <input type="text" name="cnpj" value="<?php echo htmlspecialchars($fornecedorEditar['cnpj'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-grade-2">
                        <div class="campo">
                            <label>Telefone</label>
                            <input type="text" name="telefone" value="<?php echo htmlspecialchars($fornecedorEditar['telefone'] ?? ''); ?>">
                        </div>
                        <div class="campo">
                            <label>E-mail</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($fornecedorEditar['email'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="campo">
                        <label>Endereço</label>
                        <input type="text" name="endereco" value="<?php echo htmlspecialchars($fornecedorEditar['endereco'] ?? ''); ?>">
                    </div>
                    <div class="form-acoes">
                        <button type="submit" class="btn btn-primario">Salvar fornecedor</button>
                        <a href="fornecedores.php" class="btn btn-secundario" style="border-color:var(--borda);color:var(--verde-escuro)">Cancelar</a>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="caixa">
                <div class="caixa-topo">
                    <h3>Todos os fornecedores</h3>
                    <form class="busca-inline" method="GET" action="fornecedores.php">
                        <input type="text" name="busca" placeholder="Buscar por nome..." value="<?php echo htmlspecialchars($busca); ?>">
                        <button type="submit" class="btn btn-secundario" style="border-color:var(--borda);color:var(--verde-escuro);padding:9px 16px">Buscar</button>
                    </form>
                </div>
                <?php if ($fornecedores->num_rows === 0): ?>
                    <div class="vazio"><div class="ic">⚑</div>Nenhum fornecedor cadastrado. <a href="fornecedores.php?novo=1">Cadastrar o primeiro fornecedor →</a></div>
                <?php else: ?>
                <table>
                    <thead><tr><th>Nome</th><th>CNPJ</th><th>Telefone</th><th>Produtos vinculados</th><th></th></tr></thead>
                    <tbody>
                        <?php while ($f = $fornecedores->fetch_assoc()): ?>
                        <tr>
                            <td><b><?php echo htmlspecialchars($f['nome']); ?></b></td>
                            <td><?php echo htmlspecialchars($f['cnpj'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($f['telefone'] ?? '-'); ?></td>
                            <td><?php echo (int)$f['total_produtos']; ?></td>
                            <td>
                                <div class="acoes-tabela">
                                    <a href="fornecedores.php?editar=<?php echo $f['id']; ?>" class="btn-icone" title="Editar">✎</a>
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
