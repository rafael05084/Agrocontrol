<?php
require_once "auth.php";
exigirProprietario($usuarioNivel);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: configuracoes.php");
    exit;
}

$acao = $_POST['acao'] ?? '';

if ($acao === 'empresa') {
    $nome = trim($_POST['nome'] ?? '');
    $cnpj = trim($_POST['cnpj'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');

    if ($nome !== '') {
        $stmt = $conexao->prepare("UPDATE empresas SET nome=?, cnpj=?, telefone=?, email=?, endereco=? WHERE id=?");
        $stmt->bind_param("sssssi", $nome, $cnpj, $telefone, $email, $endereco, $empresaId);
        $stmt->execute();
        $_SESSION['empresa_nome'] = $nome;
    }
} elseif ($acao === 'categoria') {
    $nomeCategoria = trim($_POST['nome_categoria'] ?? '');
    if ($nomeCategoria !== '') {
        $stmt = $conexao->prepare("INSERT INTO categorias (empresa_id, nome) VALUES (?, ?)");
        $stmt->bind_param("is", $empresaId, $nomeCategoria);
        $stmt->execute();
    }
} elseif ($acao === 'novo_usuario') {
    $nomeUsuario = trim($_POST['nome_usuario'] ?? '');
    $emailUsuario = trim($_POST['email_usuario'] ?? '');
    $senhaUsuario = $_POST['senha_usuario'] ?? '';

    if ($nomeUsuario !== '' && $emailUsuario !== '' && strlen($senhaUsuario) >= 6) {
        $stmt = $conexao->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt->bind_param("s", $emailUsuario);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows === 0) {
            $senhaHash = password_hash($senhaUsuario, PASSWORD_DEFAULT);
            $stmt2 = $conexao->prepare("INSERT INTO usuarios (empresa_id, nome, email, senha, nivel) VALUES (?, ?, ?, ?, 'funcionario')");
            $stmt2->bind_param("isss", $empresaId, $nomeUsuario, $emailUsuario, $senhaHash);
            $stmt2->execute();
        }
    }
}

header("Location: configuracoes.php?sucesso=1");
exit;
