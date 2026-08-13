<?php
require_once "auth.php";

$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    // Soft delete: mantém histórico de vendas intacto
    $stmt = $conexao->prepare("UPDATE produtos SET ativo = 0 WHERE id = ? AND empresa_id = ?");
    $stmt->bind_param("ii", $id, $empresaId);
    $stmt->execute();
}

header("Location: produtos.php?sucesso=excluido");
exit;
