<?php
require_once "auth.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: vendas.php");
    exit;
}

$itensJson = $_POST['itens'] ?? '[]';
$clienteId = $_POST['cliente_id'] !== '' ? (int)$_POST['cliente_id'] : null;
$desconto  = (float)($_POST['desconto'] ?? 0);
$pagamento = $_POST['forma_pagamento'] ?? 'dinheiro';
$formasValidas = ['dinheiro', 'pix', 'debito', 'credito', 'outro'];
if (!in_array($pagamento, $formasValidas)) $pagamento = 'outro';

$itens = json_decode($itensJson, true);
if (!is_array($itens) || count($itens) === 0) {
    header("Location: vendas.php?erro=1");
    exit;
}

$conexao->begin_transaction();
try {
    $total = 0;
    $itensValidados = [];

    // Valida estoque disponível e recalcula preços a partir do banco (segurança)
    foreach ($itens as $item) {
        $produtoId = (int)$item['produto_id'];
        $quantidade = (float)$item['quantidade'];

        $stmt = $conexao->prepare("SELECT id, preco_venda, quantidade FROM produtos WHERE id = ? AND empresa_id = ? AND ativo = 1 FOR UPDATE");
        $stmt->bind_param("ii", $produtoId, $empresaId);
        $stmt->execute();
        $produto = $stmt->get_result()->fetch_assoc();

        if (!$produto || $quantidade <= 0 || $produto['quantidade'] < $quantidade) {
            throw new Exception("Estoque insuficiente para um dos produtos.");
        }

        $subtotal = $produto['preco_venda'] * $quantidade;
        $total += $subtotal;
        $itensValidados[] = [
            'produto_id' => $produtoId,
            'quantidade' => $quantidade,
            'preco_unitario' => $produto['preco_venda'],
            'subtotal' => $subtotal,
        ];
    }

    $totalComDesconto = max($total - $desconto, 0);

    $stmt = $conexao->prepare("INSERT INTO vendas (empresa_id, cliente_id, usuario_id, total, desconto, forma_pagamento) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iiidds", $empresaId, $clienteId, $usuarioId, $totalComDesconto, $desconto, $pagamento);
    $stmt->execute();
    $vendaId = $conexao->insert_id;

    foreach ($itensValidados as $item) {
        $stmt = $conexao->prepare("INSERT INTO venda_itens (venda_id, produto_id, quantidade, preco_unitario, subtotal) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iiddd", $vendaId, $item['produto_id'], $item['quantidade'], $item['preco_unitario'], $item['subtotal']);
        $stmt->execute();

        // Baixa automática de estoque
        $stmt = $conexao->prepare("UPDATE produtos SET quantidade = quantidade - ? WHERE id = ? AND empresa_id = ?");
        $stmt->bind_param("dii", $item['quantidade'], $item['produto_id'], $empresaId);
        $stmt->execute();

        $stmt = $conexao->prepare("INSERT INTO estoque_movimentacoes (empresa_id, produto_id, usuario_id, tipo, quantidade, motivo) VALUES (?, ?, ?, 'saida', ?, 'Venda #{$vendaId}')");
        $stmt->bind_param("iiid", $empresaId, $item['produto_id'], $usuarioId, $item['quantidade']);
        $stmt->execute();
    }

    $conexao->commit();
    header("Location: vendas.php?sucesso=1");
} catch (Exception $e) {
    $conexao->rollback();
    header("Location: vendas.php?erro=1");
}
exit;
