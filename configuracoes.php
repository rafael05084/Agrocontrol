<?php
require_once "auth.php";
$paginaAtual = 'configuracoes.php';
exigirProprietario($usuarioNivel);

$stmt = $conexao->prepare("SELECT * FROM empresas WHERE id = ?");
$stmt->bind_param("i", $empresaId);
$stmt->execute();
$empresa = $stmt->get_result()->fetch_assoc();

$stmt = $conexao->prepare("SELECT id, nome, email, nivel, ativo FROM usuarios WHERE empresa_id = ? ORDER BY nivel DESC, nome");
$stmt->bind_param("i", $empresaId);
$stmt->execute();
$usuarios = $stmt->get_result();

$stmt = $conexao->prepare("SELECT id, nome FROM categorias WHERE empresa_id = ? ORDER BY nome");
$stmt->bind_param("i", $empresaId);
$stmt->execute();
$categorias = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Configurações — AgroControl</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="app.css">
</head>
<body>
<div class="app-layout">
    <?php include "menu.php"; ?>

    <main class="conteudo">
        <div class="conteudo-topo">
            <div>
                <h1>Configurações</h1>
                <div class="sub">Dados da agropecuária, categorias e usuários da conta.</div>
            </div>
        </div>

        <?php if (isset($_GET['sucesso'])): ?>
            <div class="alerta alerta-sucesso" style="max-width:780px">Alterações salvas com sucesso.</div>
        <?php endif; ?>

        <div class="grade-painel" style="grid-template-columns:1fr 1fr;align-items:start">
            <div class="form-caixa" style="max-width:none">
                <h3 style="margin-bottom:16px">Dados da agropecuária</h3>
                <form method="POST" action="configuracoes-salvar.php">
                    <input type="hidden" name="acao" value="empresa">
                    <div class="campo">
                        <label>Nome da agropecuária</label>
                        <input type="text" name="nome" value="<?php echo htmlspecialchars($empresa['nome']); ?>" required>
                    </div>
                    <div class="form-grade-2">
                        <div class="campo">
                            <label>CNPJ</label>
                            <input type="text" name="cnpj" value="<?php echo htmlspecialchars($empresa['cnpj'] ?? ''); ?>">
                        </div>
                        <div class="campo">
                            <label>Telefone</label>
                            <input type="text" name="telefone" value="<?php echo htmlspecialchars($empresa['telefone'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="campo">
                        <label>E-mail comercial</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($empresa['email'] ?? ''); ?>">
                    </div>
                    <div class="campo">
                        <label>Endereço</label>
                        <input type="text" name="endereco" value="<?php echo htmlspecialchars($empresa['endereco'] ?? ''); ?>">
                    </div>
                    <div class="form-acoes">
                        <button type="submit" class="btn btn-primario">Salvar dados</button>
                    </div>
                </form>
            </div>

            <div>
                <div class="caixa" style="margin-bottom:18px">
                    <div class="caixa-topo"><h3>Categorias de produtos</h3></div>
                    <div style="padding:18px 22px">
                        <?php while ($c = $categorias->fetch_assoc()): ?>
                            <span class="tag tag-neutro" style="margin:0 6px 6px 0;display:inline-block"><?php echo htmlspecialchars($c['nome']); ?></span>
                        <?php endwhile; ?>
                    </div>
                    <form method="POST" action="configuracoes-salvar.php" style="padding:0 22px 20px;display:flex;gap:8px">
                        <input type="hidden" name="acao" value="categoria">
                        <input type="text" name="nome_categoria" placeholder="Nova categoria..." required style="flex:1;padding:10px 12px;border-radius:8px;border:1.5px solid var(--borda)">
                        <button type="submit" class="btn btn-secundario" style="border-color:var(--borda);color:var(--verde-escuro);padding:9px 16px">Adicionar</button>
                    </form>
                </div>

                <div class="caixa">
                    <div class="caixa-topo"><h3>Usuários da conta</h3></div>
                    <table>
                        <thead><tr><th>Nome</th><th>Nível</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php while ($u = $usuarios->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($u['nome']); ?><br><span style="font-size:11.5px;color:var(--texto-suave)"><?php echo htmlspecialchars($u['email']); ?></span></td>
                                <td><span class="tag tag-neutro"><?php echo $u['nivel']==='proprietario'?'Proprietário':'Funcionário'; ?></span></td>
                                <td><span class="tag <?php echo $u['ativo']?'tag-ok':'tag-zero'; ?>"><?php echo $u['ativo']?'Ativo':'Inativo'; ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    <form method="POST" action="configuracoes-salvar.php" style="padding:18px 22px;border-top:1px solid var(--borda)">
                        <input type="hidden" name="acao" value="novo_usuario">
                        <div class="campo-linha" style="margin-bottom:10px">
                            <input type="text" name="nome_usuario" placeholder="Nome do funcionário" required style="padding:10px 12px;border-radius:8px;border:1.5px solid var(--borda)">
                            <input type="email" name="email_usuario" placeholder="E-mail" required style="padding:10px 12px;border-radius:8px;border:1.5px solid var(--borda)">
                        </div>
                        <input type="password" name="senha_usuario" placeholder="Senha inicial (mín. 6 caracteres)" required minlength="6" style="width:100%;padding:10px 12px;border-radius:8px;border:1.5px solid var(--borda);margin-bottom:10px">
                        <button type="submit" class="btn btn-secundario btn-bloco" style="border-color:var(--borda);color:var(--verde-escuro)">+ Adicionar funcionário</button>
                    </form>
                </div>
            </div>
        </div>
    </main>
</div>
</body>
</html>
