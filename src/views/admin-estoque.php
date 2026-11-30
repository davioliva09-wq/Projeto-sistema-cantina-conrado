
<?php

// =============================================
// 1. INICIALIZAÇÃO
// =============================================

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// =============================================
// 2. CONEXÃO E MODEL
// =============================================

require_once '../routes/conexao.php';
require_once '../models/produtos.php';

$produtoService = new Produto($conn);

// =============================================
// 3. PESQUISA DE PRODUTOS
// =============================================

$termoPesquisa = trim($_GET['busca'] ?? '');

$produtosDoEstoque = $produtoService->buscaProdNome($termoPesquisa);

// =============================================
// 4. FUNÇÃO DE ESCAPE
// =============================================

$escapar = static function ($valor): string {
    return htmlspecialchars(
        (string) ($valor ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Produtos - Cantina Conrado</title>

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/style-estoque.css">

</head>

<body>

    <?php include "admin-header.php"; ?>

    <div id="wrapper">

        <!-- =====================================
             SIDEBAR
        ====================================== -->

        <aside id="sidebar">

            <a
                href="javascript:void(0)"
                class="fechar-sidebar"
                onclick="alternarSidebar()"
                aria-label="Fechar menu"
            >
                ×
            </a>

            <nav>

                <a href="admin-dashboard.php">
                    Dashboard
                </a>

                <a href="admin-pedidos.php">
                    Pedidos
                </a>

                <a href="admin-estoque.php" class="ativo">
                    Estoque
                </a>

                <a href="admin-relatorio.php">
                    Relatórios
                </a>

                <a href="admin-usuarios.php">
                    Usuários
                </a>

            </nav>

        </aside>

        <!-- =====================================
             CONTEÚDO PRINCIPAL
        ====================================== -->

        <main>

            <!-- =================================
                 TOPO E PESQUISA
            ================================== -->

            <div id="topo-produtos">

                <form
                    id="form-busca"
                    role="search"
                    method="GET"
                    action=""
                >

                    <i class="bi bi-search"></i>

                    <input
                        type="search"
                        name="busca"
                        placeholder="Pesquisar..."
                        value="<?= $escapar($termoPesquisa) ?>"
                        autocomplete="off"
                    >

                </form>

                <form action="admin-prod-cad.php" method="get">

                    <button type="submit" id="btn-add-produto">
                        + Produto
                    </button>

                </form>

            </div>

            <!-- =================================
                 GRADE DE PRODUTOS
            ================================== -->

            <section id="grade-produtos">

                <?php if (!empty($produtosDoEstoque)): ?>

                    <?php foreach ($produtosDoEstoque as $item): ?>

                        <article class="produto-card">

                            <!-- IMAGEM -->

                    <?php
$arquivoImagem = !empty($item['imagem'])
    ? basename($item['imagem'])
    : 'sem-foto.jpg';

$urlImagem = "images/" . rawurlencode($arquivoImagem);
?>

<img
    class="smolpng"
    src="<?= $urlImagem ?>"
    alt="<?= $escapar($item['nome']) ?>"
    loading="lazy"
    decoding="async"
>

                            <!-- INFORMAÇÕES -->

                            <div class="produto-info">

                                <h3>
                                    <?= $escapar($item['nome']) ?>
                                </h3>

                                <p class="categoria">
                                    <?= $escapar($item['categoria']) ?>
                                </p>

                                <p class="descricao">
                                    <?= $escapar($item['descricao']) ?>
                                </p>

                                <p class="preco">
                                    R$
                                    <?= number_format(
                                        (float) $item['preco'],
                                        2,
                                        ',',
                                        '.'
                                    ) ?>
                                </p>

                                <p class="estoque">
                                    Qtd:
                                    <?= (int) $item['estoque'] ?>
                                </p>

                            </div>

                            <!-- EDITAR PRODUTO -->

                            <form action="admin-edicao.php" method="get">

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= (int) $item['id'] ?>"
                                >

                                <button
                                    type="submit"
                                    class="btn-editar"
                                    aria-label="Editar <?= $escapar($item['nome']) ?>"
                                >

                                    <img
                                        src="images/pen_placeholder.png"
                                        alt=""
                                        loading="lazy"
                                        decoding="async"
                                    >

                                </button>

                            </form>

                        </article>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p class="sem-produtos">

                        Nenhum produto cadastrado ou encontrado.

                    </p>

                <?php endif; ?>

            </section>

        </main>

    </div>

    <!-- =====================================
         JAVASCRIPT
    ====================================== -->

    <script>

        function alternarSidebar() {

            const sidebar = document.getElementById('sidebar');

            sidebar.classList.toggle('aberta');

        }

    </script>

</body>

</html>
