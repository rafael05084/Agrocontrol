# AgroControl

Sistema web de gestão para agropecuárias (SaaS multiempresa), desenvolvido em PHP + MySQL, seguindo a mesma estrutura "flat" (sem subpastas) usada no seu projeto Caminhos da História.

## Como instalar

1. **Banco de dados**
   - Crie o banco importando o arquivo `schema.sql` (ele já cria o banco `agrocontrol` e todas as tabelas).
   - Via linha de comando: `mysql -u root -p < schema.sql`
   - Ou pelo phpMyAdmin: crie um banco vazio e importe o arquivo `schema.sql`.

2. **Conexão**
   - Abra `conexao.php` e ajuste `$DB_HOST`, `$DB_USUARIO`, `$DB_SENHA` e `$DB_NOME` conforme o seu servidor (XAMPP, hospedagem, etc).

3. **Upload dos arquivos**
   - Envie todos os arquivos `.php`, `.css` e o `schema.sql` para a raiz do seu servidor (ex: `htdocs/agrocontrol` no XAMPP, ou a pasta `public_html` na hospedagem).
   - A pasta precisa ter permissão de escrita, pois as imagens de produtos são salvas na própria raiz (arquivos `uploads_produto_*.jpg`).

4. **Primeiro acesso**
   - Acesse `index.php` (página institucional).
   - Clique em "Começar agora" para criar a primeira empresa e o usuário proprietário (`cadastro.php`).
   - Após o cadastro você já entra direto no painel (`dashboard.php`).

## Estrutura de arquivos

```
index.php              → Página institucional (landing page)
cadastro.php            → Criação de conta (empresa + proprietário)
login.php / logout.php  → Autenticação
auth.php                → Guarda de sessão (incluído em toda página interna)
menu.php                → Menu lateral reutilizado nas páginas internas
conexao.php              → Conexão com o banco (mysqli)
schema.sql               → Estrutura completa do banco de dados

dashboard.php            → Painel com indicadores, alertas e últimas vendas

produtos.php              → Lista + formulário de produtos
produto-salvar.php        → Salvar (criar/editar) produto
produto-excluir.php       → Excluir (desativar) produto

estoque.php                → Situação do estoque + histórico de movimentações
estoque-movimentar.php     → Registrar entrada/saída manual

vendas.php                 → PDV (ponto de venda)
venda-finalizar.php        → Processa a venda e baixa o estoque automaticamente

clientes.php / cliente-salvar.php         → Cadastro de clientes + histórico de compras
fornecedores.php / fornecedor-salvar.php  → Cadastro de fornecedores

relatorios.php              → Vendas por período, mais/menos vendidos, categorias, estoque

configuracoes.php               → Dados da empresa, categorias e usuários (só proprietário)
configuracoes-salvar.php        → Processa as alterações de configurações

style.css   → Identidade visual da landing page e telas de login/cadastro
app.css     → Identidade visual do painel interno (dashboard, tabelas, PDV)
```

## Como o sistema funciona (visão geral)

- **Multiempresa (SaaS):** cada empresa cadastrada em `cadastro.php` tem seu próprio `empresa_id`. Todas as consultas do sistema filtram por esse ID, então uma empresa nunca vê dados de outra.
- **Níveis de acesso:** `proprietario` tem acesso total, incluindo Configurações; `funcionario` acessa produtos, estoque, vendas, clientes e fornecedores, mas não Configurações.
- **Baixa automática de estoque:** ao finalizar uma venda no PDV (`venda-finalizar.php`), o sistema desconta a quantidade vendida do produto dentro de uma transação (`begin_transaction`/`commit`), evitando inconsistência caso algo falhe no meio do processo.
- **Alertas de estoque:** o dashboard calcula em tempo real quantos produtos estão com `quantidade <= estoque_minimo` (estoque baixo) ou `quantidade <= 0` (zerado), e quais produtos vencem nos próximos 30 dias.

## Próximos passos sugeridos (não incluídos nesta primeira versão)

O documento de especificação já indica isso como evolução futura do produto:
- Leitura de código de barras
- Impressão de etiquetas
- Integração com WhatsApp e notificações
- Relatórios financeiros mais avançados (fluxo de caixa, DRE)
- Cadastro de animais e funcionalidades específicas para produtos veterinários
- Versão PWA / aplicativo para celular
- Cobrança recorrente dos planos (integração com gateway de pagamento)

Qualquer um desses pode ser adicionado de forma modular sem precisar reestruturar o que já existe.
