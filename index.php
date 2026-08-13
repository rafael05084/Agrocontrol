<?php
// ============================================================
// AGROCONTROL - Página institucional (landing page)
// ============================================================
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AgroControl — Sua agropecuária em um único lugar</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<header class="topo">
    <div class="topo-conteudo">
        <a href="index.php" class="marca">
            <span class="marca-selo">A</span>
            <span class="marca-nome">AgroControl</span>
        </a>
        <nav class="topo-nav">
            <a href="#beneficios">Benefícios</a>
            <a href="#sistema">O sistema</a>
            <a href="#funcionalidades">Funcionalidades</a>
            <a href="#planos">Planos</a>
        </nav>
        <div class="topo-acoes">
            <a href="login.php" class="btn btn-secundario">Entrar</a>
            <a href="cadastro.php" class="btn btn-primario">Começar agora</a>
        </div>
    </div>
</header>

<section class="hero">
    <div class="container hero-grid">
        <div>
            <span class="hero-eyebrow">● Feito para agropecuárias</span>
            <h1>Controle sua agropecuária <em>em um único lugar</em></h1>
            <p class="lead">Vendas, estoque, clientes e fornecedores organizados em um sistema simples, rápido e feito para o dia a dia de quem trabalha no balcão — não para quem entende de planilha.</p>
            <div class="hero-acoes">
                <a href="cadastro.php" class="btn btn-primario">Começar agora</a>
                <a href="#sistema" class="btn btn-secundario">Conhecer o sistema</a>
            </div>
            <div class="hero-stats">
                <div class="hero-stat"><b>100%</b><span>dados de cada empresa isolados</span></div>
                <div class="hero-stat"><b>&lt; 5 min</b><span>para registrar uma venda</span></div>
                <div class="hero-stat"><b>Qualquer</b><span>tela: PC, tablet ou celular</span></div>
            </div>
        </div>
        <div>
            <div class="silo-wrap">
                <div>
                    <div class="silo"><div class="silo-nivel" style="height:82%"><span>Ração</span></div></div>
                    <div class="silo-legenda"><b>82%</b>estoque</div>
                </div>
                <div>
                    <div class="silo"><div class="silo-nivel" style="height:34%"><span>Vet.</span></div></div>
                    <div class="silo-legenda"><b>34%</b>repor logo</div>
                </div>
                <div>
                    <div class="silo"><div class="silo-nivel" style="height:63%"><span>Sement.</span></div></div>
                    <div class="silo-legenda"><b>63%</b>estoque</div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="beneficios">
    <div class="container">
        <span class="eyebrow">Por que o AgroControl</span>
        <h2 class="titulo-secao">Menos planilha, menos caderno, menos perda de estoque</h2>
        <p class="subtitulo-secao">O sistema foi pensado para o ritmo de uma agropecuária: venda registrada já baixa o estoque, e o que precisa de atenção aparece sozinho no painel.</p>
        <div class="grade-3">
            <div class="cartao">
                <div class="icone">✓</div>
                <h3>Baixa automática de estoque</h3>
                <p>Cada venda registrada atualiza a quantidade disponível na hora, sem depender de conferência manual no fim do dia.</p>
            </div>
            <div class="cartao">
                <div class="icone">⚠</div>
                <h3>Alertas de estoque e validade</h3>
                <p>Produtos com estoque baixo, zerados ou próximos do vencimento aparecem destacados assim que você abre o painel.</p>
            </div>
            <div class="cartao">
                <div class="icone">⌂</div>
                <h3>Cada empresa no seu ambiente</h3>
                <p>Sua conta é privada: nenhuma outra agropecuária que usa o AgroControl tem acesso aos seus dados de vendas ou clientes.</p>
            </div>
        </div>
    </div>
</section>

<section id="sistema" class="secao-escura">
    <div class="container">
        <span class="eyebrow" style="color:var(--grao-claro)">Visão geral</span>
        <h2 class="titulo-secao" style="color:var(--areia-clara)">O painel que mostra a operação inteira em um relance</h2>
        <p class="subtitulo-secao">Vendas do dia, faturamento do mês e produtos que pedem atenção — tudo em cartões simples de entender.</p>
        <div class="mockup">
            <div class="mockup-topo"><span></span><span></span><span></span></div>
            <div class="mockup-cards">
                <div class="mockup-card"><b>R$ 3.420</b><span>Vendas hoje</span></div>
                <div class="mockup-card"><b>R$ 48.9k</b><span>Faturamento do mês</span></div>
                <div class="mockup-card"><b>612</b><span>Produtos cadastrados</span></div>
                <div class="mockup-card"><b>14</b><span>Estoque baixo</span></div>
            </div>
            <div class="mockup-tabela">
                <div class="mockup-linha"><span>Ração para cães 15kg</span><span class="tag baixo">Estoque baixo</span></div>
                <div class="mockup-linha"><span>Vermífugo bovino 500ml</span><span class="tag">Vence em 12 dias</span></div>
                <div class="mockup-linha"><span>Semente de milho 20kg</span><span class="tag">Ok</span></div>
            </div>
        </div>
    </div>
</section>

<section id="funcionalidades">
    <div class="container">
        <span class="eyebrow">Funcionalidades</span>
        <h2 class="titulo-secao">Tudo que a rotina do balcão precisa</h2>
        <p class="subtitulo-secao">Os módulos essenciais para controlar produtos, estoque, vendas, clientes e fornecedores em um único sistema.</p>
        <div class="lista-func">
            <div class="func-item"><div class="func-num">•</div><div><h4>Produtos e categorias</h4><p>Cadastro completo com preço de custo, venda, lote, validade e imagem, organizado por categorias como ração, veterinário e sementes.</p></div></div>
            <div class="func-item"><div class="func-num">•</div><div><h4>Estoque em tempo real</h4><p>Entradas, saídas e histórico de movimentações, com estoque mínimo configurável por produto.</p></div></div>
            <div class="func-item"><div class="func-num">•</div><div><h4>Vendas rápidas (PDV)</h4><p>Busca de produto, carrinho, desconto, forma de pagamento e baixa automática no estoque.</p></div></div>
            <div class="func-item"><div class="func-num">•</div><div><h4>Clientes e histórico</h4><p>Cadastro de consumidores com histórico de compras para acompanhar o relacionamento comercial.</p></div></div>
            <div class="func-item"><div class="func-num">•</div><div><h4>Fornecedores</h4><p>Vincule cada produto ao seu fornecedor e centralize os dados de contato e reposição.</p></div></div>
            <div class="func-item"><div class="func-num">•</div><div><h4>Relatórios e gráficos</h4><p>Vendas por período, produtos mais vendidos, categorias que mais vendem e situação geral do estoque.</p></div></div>
        </div>
    </div>
</section>

<section id="planos">
    <div class="container">
        <span class="eyebrow">Planos</span>
        <h2 class="titulo-secao">Comece grátis, cresça quando precisar</h2>
        <p class="subtitulo-secao">Sem contrato de fidelidade. Cancele quando quiser.</p>
        <div class="grade-planos">
            <div class="plano">
                <h3>Teste grátis</h3>
                <div class="preco">R$ 0<span>/ 14 dias</span></div>
                <ul>
                    <li>1 usuário</li>
                    <li>Até 100 produtos</li>
                    <li>Vendas e estoque</li>
                    <li>Suporte por e-mail</li>
                </ul>
                <a href="cadastro.php" class="btn btn-outline-escuro btn-bloco">Começar agora</a>
            </div>
            <div class="plano destaque">
                <h3>Básico</h3>
                <div class="preco">R$ 79<span>/ mês</span></div>
                <ul>
                    <li>Até 3 usuários</li>
                    <li>Produtos ilimitados</li>
                    <li>Vendas, estoque, clientes e fornecedores</li>
                    <li>Relatórios completos</li>
                    <li>Suporte prioritário</li>
                </ul>
                <a href="cadastro.php" class="btn btn-primario btn-bloco">Começar agora</a>
            </div>
            <div class="plano">
                <h3>Profissional</h3>
                <div class="preco">R$ 149<span>/ mês</span></div>
                <ul>
                    <li>Usuários ilimitados</li>
                    <li>Tudo do plano Básico</li>
                    <li>Múltiplas unidades</li>
                    <li>Relatórios avançados</li>
                    <li>Suporte via WhatsApp</li>
                </ul>
                <a href="cadastro.php" class="btn btn-outline-escuro btn-bloco">Começar agora</a>
            </div>
        </div>
    </div>
</section>

<section>
    <div class="cta-final">
        <h2>Pronto para tirar sua agropecuária do papel?</h2>
        <p>Crie sua conta gratuitamente e comece a cadastrar seus produtos agora mesmo.</p>
        <div class="cta-acoes">
            <a href="cadastro.php" class="btn btn-primario">Começar agora</a>
            <a href="login.php" class="btn btn-secundario">Já tenho conta</a>
        </div>
    </div>
</section>

<footer>
    <div class="container rodape-conteudo">
        <span>© <?php echo date("Y"); ?> AgroControl. Todos os direitos reservados.</span>
        <span>Sistema de gestão para agropecuárias</span>
    </div>
</footer>

</body>
</html>
