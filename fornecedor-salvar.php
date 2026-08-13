<?php
require_once "auth.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: fornecedores.php");
    exit;
}

$id        = $_POST['id'] ?? null;
$nome      = trim($_POST['nome'] ?? '');
$cnpj      = trim($_POST['cnpj'] ?? '');
$telefone  = trim($_POST['telefone'] ?? '');
$email     = trim($_POST['email'] ?? '');
$endereco  = trim($_POST['endereco'] ?? '');

if ($nome === '') {
    header("Location: fornecedores.php?erro=1");
    exit;
}

if ($id) {
    $stmt = $conexao->prepare("UPDATE fornecedores SET nome=?, cnpj=?, telefone=?, email=?, endereco=? WHERE id=? AND empresa_id=?");
    $stmt->bind_param("sssssii", $nome, $cnpj, $telefone, $email, $endereco, $id, $empresaId);
} else {
    $stmt = $conexao->prepare("INSERT INTO fornecedores (empresa_id, nome, cnpj, telefone, email, endereco) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssss", $empresaId, $nome, $cnpj, $telefone, $email, $endereco);
}
$stmt->execute();

header("Location: fornecedores.php?sucesso=1");
exit;
