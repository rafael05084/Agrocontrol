<?php
require_once "auth.php";
$paginaAtual = 'clientes.php';

$clienteEditar = null;
if (isset($_GET['editar'])) {
    $stmt = $conexao->prepare("SELECT * FROM clientes WHERE id = ? AND empresa_id = ?");
    $stmt->bind_param("ii", $_GET['editar'], $empresaId);
    $stmt->execute();
    $clienteEditar = $stmt->get_result()->fetch_assoc();
}

// Histórico de compras de um cliente específico
$historico = null;
$clienteHistorico = null;
if (isset($_GET['historico'])) {
    $stmt = $conexao->prepare("SELECT * FROM clientes WHERE id = ? AND empresa_id = ?");
    $stmt->bind_param("ii", $_GET['historico'], $empresaId);
    $stmt->execute();
    $clienteHistorico = $stmt->get_result()->fetch_assoc();

    $stmt = $conexao->prepare("SELECT * FROM vendas WHERE cliente_id = ? AND empresa_id = ? ORDER BY criado_em DESC");
    $stmt->bind_param("ii", $_GET['historico'], $empresaId);
    $stmt->execute();
    $historico = $stmt->get_result();
}

$modoFormulario = isset($_GET['novo']) || $clienteEditar !== null;

$busca = trim($_GET['busca'] ?? '');
$sql = "SELECT c.*, (SELECT COUNT(*) FROM vendas v WHERE v.cliente_id = c.id) AS total_compras,
        (SELECT COALESCE(SUM(v.total),0) FROM vendas v WHERE v.cliente_id = c.id) AS total_gasto
        FROM clientes c WHERE c.empresa_id = ?";
$tipos = "i"; $params = [$empresaId];
if ($busca !== '') { $sql .= " AND c.nome LIKE ?"; $tipos .= "s"; $params[] = "%$busca%"; }
$sql .= " ORDER BY c.nome LIMIT 100";
$stmt = $conexao->prepare($sql);
$stmt->bind_param($tipos, ...$params);
$stmt->execute();
$clientes = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Clientes — AgroControl</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="app.css">
</head>
<body>
<div class="app-layout">
    <?php include "menu.php"; ?>

    <main class="conteudo">
        <div class="conteudo-topo">
            <div>
                <h1>Clientes</h1>
                <div class="sub">Cadastro de consumidores e histórico de compras.</div>
            </div>
            <?php if (!$modoFormulario && !$clienteHistorico): ?>
                <a href="clientes.php?novo=1" class="btn btn-primario">+ Novo cliente</a>
            <?php else: ?>
                <a href="clientes.php" class="btn btn-secundario" style="border-color:var(--borda);color:var(--verde-escuro)">← Voltar à lista</a>
            <?php endif; ?>
        </div>

        <?php if (isset($_GET['sucesso'])): ?>
            <div class="alerta alerta-sucesso" style="max-width:780px">Cliente salvo com sucesso.</div>
        <?php endif; ?>

        <?php if ($clienteHistorico): ?>
            <!-- ==================== HISTÓRICO DE COMPRAS ==================== -->
            <div class="caixa">
                <div class="caixa-topo">
                    <h3>Histórico de <?php echo htmlspecialchars($clienteHistorico['nome']); ?></h3>
                </div>
                <?php if ($historico->num_rows === 0): ?>
                    <div class="vazio"><div class="ic">$</div>Este cliente ainda não realizou nenhuma compra.</div>
                <?php else: ?>
                <table>
                    <thead><tr><th>Data</th><th>Forma de pagamento</th><th>Desconto</th><th>Total</th></tr></thead>
                    <tbody>
                        <?php while ($v = $historico->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date('d/m/Y H:i', strtotime($v['criado_em'])); ?></td>
                            <td><?php echo ucfirst($v['forma_pagamento']); ?></td>
                            <td><?php echo formatarMoeda($v['desconto']); ?></td>
                            <td><b><?php echo formatarMoeda($v['total']); ?></b></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>

        <?php elseif ($modoFormulario): ?>
            <!-- ==================== FORMULÁRIO ==================== -->
            <div class="form-caixa">
                <form method="POST" action="cliente-salvar.php">
                    <?php if ($clienteEditar): ?><input type="hidden" name="id" value="<?php echo $clienteEditar['id']; ?>"><?php endif; ?>
                    <div class="form-grade-2">
                        <div class="campo">
                            <label>Nome *</label>
                            <input type="text" name="nome" required value="<?php echo htmlspecialchars($clienteEditar['nome'] ?? ''); ?>">
                        </div>
                        <div class="campo">
                            <label>Telefone</label>
                            <input type="text" name="telefone" value="<?php echo htmlspecialchars($clienteEditar['telefone'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-grade-2">
                        <div class="campo">
                            <label>CPF / CNPJ</label>
                            <input type="text" name="documento" value="<?php echo htmlspecialchars($clienteEditar['documento'] ?? ''); ?>">
                        </div>
                        <div class="campo">
                            <label>E-mail</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($clienteEditar['email'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="campo">
                        <label>Endereço</label>
                        <input type="text" name="endereco" value="<?php echo htmlspecialchars($clienteEditar['endereco'] ?? ''); ?>">
                    </div>
                    <div class="campo">
                        <label>Observações</label>
                        <textarea name="observacoes" rows="3"><?php echo htmlspecialchars($clienteEditar['observacoes'] ?? ''); ?></textarea>
                    </div>
                    <div class="form-acoes">
                        <button type="submit" class="btn btn-primario">Salvar cliente</button>
                        <a href="clientes.php" class="btn btn-secundario" style="border-color:var(--borda);color:var(--verde-escuro)">Cancelar</a>
                    </div>
                </form>
            </div>

        <?php else: ?>
            <!-- ==================== LISTAGEM ==================== -->
            <div class="caixa">
                <div class="caixa-topo">
                    <h3>Todos os clientes</h3>
                    <form class="busca-inline" method="GET" action="clientes.php">
                        <input type="text" name="busca" placeholder="Buscar por nome..." value="<?php echo htmlspecialchars($busca); ?>">
                        <button type="submit" class="btn btn-secundario" style="border-color:var(--borda);color:var(--verde-escuro);padding:9px 16px">Buscar</button>
                    </form>
                </div>
                <?php if ($clientes->num_rows === 0): ?>
                    <div class="vazio"><div class="ic">☺</div>Nenhum cliente cadastrado. <a href="clientes.php?novo=1">Cadastrar o primeiro cliente →</a></div>
                <?php else: ?>
                <table>
                    <thead><tr><th>Nome</th><th>Telefone</th><th>Compras</th><th>Total gasto</th><th></th></tr></thead>
                    <tbody>
                        <?php while ($c = $clientes->fetch_assoc()): ?>
                        <tr>
                            <td><b><?php echo htmlspecialchars($c['nome']); ?></b></td>
                            <td><?php echo htmlspecialchars($c['telefone'] ?? '-'); ?></td>
                            <td><?php echo (int)$c['total_compras']; ?></td>
                            <td><?php echo formatarMoeda($c['total_gasto']); ?></td>
                            <td>
                                <div class="acoes-tabela">
                                    <a href="clientes.php?historico=<?php echo $c['id']; ?>" class="btn-icone" title="Histórico">▦</a>
                                    <a href="clientes.php?editar=<?php echo $c['id']; ?>" class="btn-icone" title="Editar">✎</a>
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
