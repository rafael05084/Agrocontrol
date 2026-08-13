<?php
require_once "auth.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: estoque.php");
    exit;
}

$produtoId  = (int)($_POST['produto_id'] ?? 0);
$tipo       = ($_POST['tipo'] ?? '') === 'saida' ? 'saida' : 'entrada';
$quantidade = (float)($_POST['quantidade'] ?? 0);
$motivo     = trim($_POST['motivo'] ?? '');

if ($produtoId <= 0 || $quantidade <= 0) {
    header("Location: estoque.php?erro=1");
    exit;
}

// Confirma que o produto pertence à empresa logada
$stmt = $conexao->prepare("SELECT quantidade FROM produtos WHERE id = ? AND empresa_id = ?");
$stmt->bind_param("ii", $produtoId, $empresaId);
$stmt->execute();
$produto = $stmt->get_result()->fetch_assoc();

if (!$produto) {
    header("Location: estoque.php?erro=1");
    exit;
}

$conexao->begin_transaction();
try {
    if ($tipo === 'entrada') {
        $stmt = $conexao->prepare("UPDATE produtos SET quantidade = quantidade + ? WHERE id = ? AND empresa_id = ?");
    } else {
        $stmt = $conexao->prepare("UPDATE produtos SET quantidade = GREATEST(quantidade - ?, 0) WHERE id = ? AND empresa_id = ?");
    }
    $stmt->bind_param("dii", $quantidade, $produtoId, $empresaId);
    $stmt->execute();

    $stmt = $conexao->prepare("INSERT INTO estoque_movimentacoes (empresa_id, produto_id, usuario_id, tipo, quantidade, motivo) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iiisds", $empresaId, $produtoId, $usuarioId, $tipo, $quantidade, $motivo);
    $stmt->execute();

    $conexao->commit();
    header("Location: estoque.php?sucesso=1");
} catch (Exception $e) {
    $conexao->rollback();
    header("Location: estoque.php?erro=1");
}
exit;
