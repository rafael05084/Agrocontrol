<?php
// ============================================================
// AGROCONTROL - Login
// ============================================================
session_start();
require_once "conexao.php";

$erro = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if ($email === '' || $senha === '') {
        $erro = "Informe e-mail e senha.";
    } else {
        $stmt = $conexao->prepare("SELECT u.id, u.nome, u.senha, u.nivel, u.ativo, u.empresa_id, e.nome AS empresa_nome, e.ativo AS empresa_ativa
                                    FROM usuarios u
                                    INNER JOIN empresas e ON e.id = u.empresa_id
                                    WHERE u.email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $resultado = $stmt->get_result();

        if ($resultado->num_rows === 0) {
            $erro = "E-mail ou senha incorretos.";
        } else {
            $usuario = $resultado->fetch_assoc();
            if (!password_verify($senha, $usuario['senha'])) {
                $erro = "E-mail ou senha incorretos.";
            } elseif (!$usuario['ativo']) {
                $erro = "Seu usuário está desativado. Fale com o proprietário da conta.";
            } elseif (!$usuario['empresa_ativa']) {
                $erro = "Esta conta está desativada. Entre em contato com o suporte.";
            } else {
                $_SESSION['usuario_id']    = $usuario['id'];
                $_SESSION['empresa_id']    = $usuario['empresa_id'];
                $_SESSION['usuario_nome']  = $usuario['nome'];
                $_SESSION['usuario_nivel'] = $usuario['nivel'];
                $_SESSION['empresa_nome']  = $usuario['empresa_nome'];

                header("Location: dashboard.php");
                exit;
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
<title>Entrar — AgroControl</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="auth-tela">
    <div class="auth-hero">
        <a href="index.php" class="marca">
            <span class="marca-selo">A</span>
            <span class="marca-nome">AgroControl</span>
        </a>
        <h2>Bem-vindo de volta.</h2>
        <p>Acesse o painel da sua agropecuária para acompanhar vendas, estoque e clientes.</p>
    </div>
    <div class="auth-lado">
        <div class="auth-cartao">
            <h1>Entrar</h1>
            <p class="sub">Informe seus dados de acesso.</p>

            <?php if ($erro): ?>
                <div class="alerta alerta-erro"><?php echo htmlspecialchars($erro); ?></div>
            <?php endif; ?>
            <?php if (isset($_GET['saiu'])): ?>
                <div class="alerta alerta-sucesso">Você saiu da sua conta com segurança.</div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="campo">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" placeholder="voce@empresa.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required autofocus>
                </div>
                <div class="campo">
                    <label for="senha">Senha</label>
                    <input type="password" id="senha" name="senha" placeholder="Sua senha" required>
                </div>
                <button type="submit" class="btn btn-primario btn-bloco">Entrar</button>
            </form>

            <div class="auth-rodape">
                Ainda não tem conta? <a href="cadastro.php">Criar conta gratuita</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
