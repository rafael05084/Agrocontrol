<?php
// ============================================================
// AGROCONTROL - Cadastro de nova empresa (agropecuária) + proprietário
// ============================================================
session_start();
require_once "conexao.php";

$erro = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nomeEmpresa = trim($_POST['nome_empresa'] ?? '');
    $nomeUsuario = trim($_POST['nome_usuario'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $senha       = $_POST['senha'] ?? '';
    $confirmar   = $_POST['confirmar_senha'] ?? '';

    if ($nomeEmpresa === '' || $nomeUsuario === '' || $email === '' || $senha === '') {
        $erro = "Preencha todos os campos obrigatórios.";
    } elseif (strlen($senha) < 6) {
        $erro = "A senha deve ter pelo menos 6 caracteres.";
    } elseif ($senha !== $confirmar) {
        $erro = "As senhas não coincidem.";
    } else {
        // Verifica se o e-mail já está em uso
        $stmt = $conexao->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $erro = "Este e-mail já está cadastrado.";
        } else {
            $conexao->begin_transaction();
            try {
                $stmtEmpresa = $conexao->prepare("INSERT INTO empresas (nome, email, plano) VALUES (?, ?, 'teste')");
                $stmtEmpresa->bind_param("ss", $nomeEmpresa, $email);
                $stmtEmpresa->execute();
                $empresaId = $conexao->insert_id;

                $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
                $stmtUsuario = $conexao->prepare("INSERT INTO usuarios (empresa_id, nome, email, senha, nivel) VALUES (?, ?, ?, ?, 'proprietario')");
                $stmtUsuario->bind_param("isss", $empresaId, $nomeUsuario, $email, $senhaHash);
                $stmtUsuario->execute();
                $usuarioId = $conexao->insert_id;

                // Categorias padrão para agilizar o primeiro uso
                $categoriasPadrao = ['Rações', 'Medicamentos Veterinários', 'Produtos para Cães', 'Produtos para Gatos', 'Produtos para Cavalos', 'Produtos para Bovinos', 'Sementes', 'Ferramentas', 'Produtos Agrícolas', 'Acessórios'];
                $stmtCat = $conexao->prepare("INSERT INTO categorias (empresa_id, nome) VALUES (?, ?)");
                foreach ($categoriasPadrao as $cat) {
                    $stmtCat->bind_param("is", $empresaId, $cat);
                    $stmtCat->execute();
                }

                $conexao->commit();

                $_SESSION['usuario_id']    = $usuarioId;
                $_SESSION['empresa_id']    = $empresaId;
                $_SESSION['usuario_nome']  = $nomeUsuario;
                $_SESSION['usuario_nivel'] = 'proprietario';
                $_SESSION['empresa_nome']  = $nomeEmpresa;

                header("Location: dashboard.php");
                exit;
            } catch (Exception $e) {
                $conexao->rollback();
                $erro = "Não foi possível concluir o cadastro. Tente novamente.";
            }
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Criar conta — AgroControl</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="auth-tela">
    <div class="auth-hero">
        <a href="index.php" class="marca">
            <span class="marca-selo">A</span>
            <span class="marca-nome">AgroControl</span>
        </a>
        <h2>Sua agropecuária organizada desde o primeiro dia.</h2>
        <p>Crie sua conta gratuitamente e comece a cadastrar produtos, controlar estoque e registrar vendas em poucos minutos.</p>
    </div>
    <div class="auth-lado">
        <div class="auth-cartao">
            <h1>Criar conta</h1>
            <p class="sub">Comece seu teste grátis de 14 dias.</p>

            <?php if ($erro): ?>
                <div class="alerta alerta-erro"><?php echo htmlspecialchars($erro); ?></div>
            <?php endif; ?>

            <form method="POST" action="cadastro.php">
                <div class="campo">
                    <label for="nome_empresa">Nome da agropecuária</label>
                    <input type="text" id="nome_empresa" name="nome_empresa" placeholder="Ex: Agropecuária Boa Vista" value="<?php echo htmlspecialchars($_POST['nome_empresa'] ?? ''); ?>" required>
                </div>
                <div class="campo">
                    <label for="nome_usuario">Seu nome</label>
                    <input type="text" id="nome_usuario" name="nome_usuario" placeholder="Nome completo" value="<?php echo htmlspecialchars($_POST['nome_usuario'] ?? ''); ?>" required>
                </div>
                <div class="campo">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" placeholder="voce@empresa.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                </div>
                <div class="campo-linha">
                    <div class="campo">
                        <label for="senha">Senha</label>
                        <input type="password" id="senha" name="senha" placeholder="Mínimo 6 caracteres" required>
                    </div>
                    <div class="campo">
                        <label for="confirmar_senha">Confirmar senha</label>
                        <input type="password" id="confirmar_senha" name="confirmar_senha" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primario btn-bloco">Criar conta gratuita</button>
            </form>

            <div class="auth-rodape">
                Já tem uma conta? <a href="login.php">Entrar</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
