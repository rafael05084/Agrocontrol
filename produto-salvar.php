<?php
require_once "auth.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: produtos.php");
    exit;
}

$id            = $_POST['id'] ?? null;
$nome          = trim($_POST['nome'] ?? '');
$categoriaId   = $_POST['categoria_id'] !== '' ? (int)$_POST['categoria_id'] : null;
$fornecedorId  = $_POST['fornecedor_id'] !== '' ? (int)$_POST['fornecedor_id'] : null;
$codigo        = trim($_POST['codigo'] ?? '');
$codigoBarras  = trim($_POST['codigo_barras'] ?? '');
$descricao     = trim($_POST['descricao'] ?? '');
$precoCusto    = (float)($_POST['preco_custo'] ?? 0);
$precoVenda    = (float)($_POST['preco_venda'] ?? 0);
$quantidade    = (float)($_POST['quantidade'] ?? 0);
$estoqueMinimo = (float)($_POST['estoque_minimo'] ?? 0);
$lote          = trim($_POST['lote'] ?? '');
$validade      = $_POST['validade'] !== '' ? $_POST['validade'] : null;

if ($nome === '') {
    header("Location: produtos.php?erro=1");
    exit;
}

// Upload de imagem (opcional)
$imagemNome = null;
if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
    $extensao = strtolower(pathinfo($_FILES['imagem']['name'], PATHINFO_EXTENSION));
    $permitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (in_array($extensao, $permitidas)) {
        $imagemNome = "produto_" . $empresaId . "_" . uniqid() . "." . $extensao;
        move_uploaded_file($_FILES['imagem']['tmp_name'], __DIR__ . "/uploads_" . $imagemNome);
        $imagemNome = "uploads_" . $imagemNome; // arquivo salvo na raiz (estrutura sem subpastas)
    }
}

if ($id) {
    // Atualização - garante que o produto pertence à empresa logada
    if ($imagemNome) {
        $stmt = $conexao->prepare("UPDATE produtos SET nome=?, categoria_id=?, fornecedor_id=?, codigo=?, codigo_barras=?, descricao=?, preco_custo=?, preco_venda=?, quantidade=?, estoque_minimo=?, lote=?, validade=?, imagem=? WHERE id=? AND empresa_id=?");
        $stmt->bind_param("siisssddddsssii", $nome, $categoriaId, $fornecedorId, $codigo, $codigoBarras, $descricao, $precoCusto, $precoVenda, $quantidade, $estoqueMinimo, $lote, $validade, $imagemNome, $id, $empresaId);
    } else {
        $stmt = $conexao->prepare("UPDATE produtos SET nome=?, categoria_id=?, fornecedor_id=?, codigo=?, codigo_barras=?, descricao=?, preco_custo=?, preco_venda=?, quantidade=?, estoque_minimo=?, lote=?, validade=? WHERE id=? AND empresa_id=?");
        $stmt->bind_param("siisssddddssii", $nome, $categoriaId, $fornecedorId, $codigo, $codigoBarras, $descricao, $precoCusto, $precoVenda, $quantidade, $estoqueMinimo, $lote, $validade, $id, $empresaId);
    }
    $stmt->execute();
} else {
    $stmt = $conexao->prepare("INSERT INTO produtos (empresa_id, categoria_id, fornecedor_id, nome, codigo, codigo_barras, descricao, imagem, preco_custo, preco_venda, quantidade, estoque_minimo, lote, validade)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iiisssssddddss", $empresaId, $categoriaId, $fornecedorId, $nome, $codigo, $codigoBarras, $descricao, $imagemNome, $precoCusto, $precoVenda, $quantidade, $estoqueMinimo, $lote, $validade);
    $stmt->execute();
}

header("Location: produtos.php?sucesso=1");
exit;
