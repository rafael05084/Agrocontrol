<?php
require_once "auth.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: clientes.php");
    exit;
}

$id          = $_POST['id'] ?? null;
$nome        = trim($_POST['nome'] ?? '');
$telefone    = trim($_POST['telefone'] ?? '');
$documento   = trim($_POST['documento'] ?? '');
$email       = trim($_POST['email'] ?? '');
$endereco    = trim($_POST['endereco'] ?? '');
$observacoes = trim($_POST['observacoes'] ?? '');

if ($nome === '') {
    header("Location: clientes.php?erro=1");
    exit;
}

if ($id) {
    $stmt = $conexao->prepare("UPDATE clientes SET nome=?, telefone=?, documento=?, email=?, endereco=?, observacoes=? WHERE id=? AND empresa_id=?");
    $stmt->bind_param("ssssssii", $nome, $telefone, $documento, $email, $endereco, $observacoes, $id, $empresaId);
} else {
    $stmt = $conexao->prepare("INSERT INTO clientes (empresa_id, nome, telefone, documento, email, endereco, observacoes) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssss", $empresaId, $nome, $telefone, $documento, $email, $endereco, $observacoes);
}
$stmt->execute();

header("Location: clientes.php?sucesso=1");
exit;
