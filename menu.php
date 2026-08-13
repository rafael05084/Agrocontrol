<?php
// ============================================================
// AGROCONTROL - Menu lateral (incluir após auth.php)
// Espera que $paginaAtual esteja definida na página que inclui
// ============================================================
$paginaAtual = $paginaAtual ?? '';
$itensMenu = [
    'dashboard.php'     => ['ic' => '◆', 'label' => 'Painel'],
    'produtos.php'      => ['ic' => '▣', 'label' => 'Produtos'],
    'estoque.php'       => ['ic' => '▤', 'label' => 'Estoque'],
    'vendas.php'        => ['ic' => '$', 'label' => 'Vendas (PDV)'],
    'clientes.php'      => ['ic' => '☺', 'label' => 'Clientes'],
    'fornecedores.php'  => ['ic' => '⚑', 'label' => 'Fornecedores'],
    'relatorios.php'    => ['ic' => '▦', 'label' => 'Relatórios'],
];
?>
<aside class="menu-lateral">
    <a href="dashboard.php" class="marca">
        <span class="marca-selo">A</span>
        <span class="marca-nome">AgroControl</span>
    </a>

    <nav class="menu-nav">
        <?php foreach ($itensMenu as $arquivo => $item): ?>
            <a href="<?php echo $arquivo; ?>" class="menu-link <?php echo ($paginaAtual === $arquivo) ? 'ativo' : ''; ?>">
                <span class="ic"><?php echo $item['ic']; ?></span> <?php echo $item['label']; ?>
            </a>
        <?php endforeach; ?>

        <?php if (($usuarioNivel ?? '') === 'proprietario'): ?>
            <div class="menu-secao-label">Administração</div>
            <a href="configuracoes.php" class="menu-link <?php echo ($paginaAtual === 'configuracoes.php') ? 'ativo' : ''; ?>">
                <span class="ic">⚙</span> Configurações
            </a>
        <?php endif; ?>
    </nav>

    <div class="menu-rodape">
        <div class="menu-usuario">
            <div class="avatar"><?php echo strtoupper(substr($usuarioNome ?? '?', 0, 1)); ?></div>
            <div>
                <div class="nome"><?php echo htmlspecialchars($usuarioNome ?? ''); ?></div>
                <div class="cargo"><?php echo ($usuarioNivel === 'proprietario') ? 'Proprietário' : 'Funcionário'; ?></div>
            </div>
        </div>
        <a href="logout.php" class="menu-sair">↩ Sair</a>
    </div>
</aside>
