
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario_id']) || empty($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../routes/conexao.php';
require_once '../models/produtos.php';

$produtoService = new Produto($conn);

$termoPesquisa = isset($_GET['q']) ? $_GET['q'] : '';

$produtos = $produtoService->buscaProdNome($termoPesquisa);

// FILTRAR PRODUTOS DISPONÍVEIS
$produtosDisponiveis = array_filter($produtos, function($item) {
    $temEstoque = isset($item['estoque']) && (int)$item['estoque'] > 0;

    $estaDisponivel =
        !isset($item['disponivel']) ||
        $item['disponivel'] == 1 ||
        $item['disponivel'] === true ||
        $item['disponivel'] === 'disponivel';

    return $temEstoque && $estaDisponivel;
});

// =============================================
// RESPOSTA AJAX
// =============================================

if (isset($_GET['ajax']) && $_GET['ajax'] === '1') {

    header('Content-Type: application/json; charset=utf-8');

    $resultado = [];

    foreach ($produtosDisponiveis as $item) {

        $resultado[] = [
            'id' => $item['id'] ?? '',
            'nome' => $item['nome'] ?? '',
            'descricao' => $item['descricao'] ?? 'Sem descrição disponível.',
            'categoria' => $item['categoria'] ?? 'Geral',
            'preco' => number_format((float)$item['preco'], 2, ',', '.'),
            'estoque' => (int)$item['estoque'],
            'imagem' => !empty($item['imagem'])
                ? basename($item['imagem'])
                : 'sem-foto.jpg'
        ];
    }

    echo json_encode([
        'success' => true,
        'produtos' => $resultado
    ], JSON_UNESCAPED_UNICODE |
       JSON_HEX_TAG |
       JSON_HEX_APOS |
       JSON_HEX_AMP |
       JSON_HEX_QUOT);

    exit();
}
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Catálogo - Cantina Conrado</title>

    <link rel="stylesheet" href="css/style.css">

    <style>

        /* =========================================
           BARRA DE PESQUISA
        ========================================= */

        .form-busca {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            max-width: 650px;
            width: 100%;
            margin: 25px auto 35px;
        }

        .busca-input-container {
            display: flex;
            align-items: center;
            flex: 1;
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 10px;
            padding: 0 15px;
            height: 48px;
            transition: all 0.25s ease;
        }

        .busca-input-container:focus-within {
            border-color: #16a34a;
            box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.12);
        }

        .icone-busca {
            font-size: 25px;
            color: #888;
            margin-right: 10px;
            line-height: 1;
        }

        .campo-busca {
            flex: 1;
            width: 100%;
            height: 100%;
            border: none;
            outline: none;
            background: transparent;
            font-size: 15px;
            color: #333;
        }

        .campo-busca::placeholder {
            color: #aaa;
        }

        .btn-busca {
            height: 48px;
            padding: 0 25px;
            border: none;
            border-radius: 10px;
            background: #16a34a;
            color: white;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-busca:hover {
            background: #15803d;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(22, 163, 74, 0.2);
        }

        .btn-busca:disabled {
            opacity: 0.6;
            cursor: wait;
            transform: none;
        }

        @media (max-width: 480px) {
            .form-busca {
                gap: 8px;
            }

            .btn-busca {
                padding: 0 16px;
            }

            .campo-busca {
                font-size: 13px;
            }
        }

        /* =========================================
           CARDS DOS PRODUTOS
        ========================================= */

        .produto-card {
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .produto-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 6px 15px rgba(0,0,0,0.12);
        }

        .mensagem-pesquisa {
            text-align: center;
            color: #666;
            padding: 25px;
            grid-column: 1 / -1;
        }

        /* =========================================
           MODAL DO PRODUTO
        ========================================= */

        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.65);
            z-index: 1000;
            justify-content: center;
            align-items: center;
            padding: 15px;
        }

        .modal-conteudo {
            background: #fff;
            border-radius: 12px;
            max-width: 480px;
            width: 100%;
            padding: 25px;
            position: relative;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            text-align: center;
            animation: abrirModal 0.25s ease-out;
        }

        @keyframes abrirModal {
            from {
                opacity: 0;
                transform: scale(0.92);
            }

            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .modal-fechar {
            position: absolute;
            top: 12px;
            right: 16px;
            font-size: 28px;
            font-weight: bold;
            color: #666;
            cursor: pointer;
            line-height: 1;
        }

        .modal-fechar:hover {
            color: #000;
        }

        .modal-conteudo img {
            width: 100%;
            max-height: 240px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .modal-conteudo h2 {
            margin: 0 0 8px;
            color: #222;
            font-size: 1.5rem;
        }

        .modal-descricao {
            color: #555;
            font-size: 0.95rem;
            margin-bottom: 15px;
            line-height: 1.4;
        }

        .modal-preco {
            font-size: 1.5rem;
            font-weight: bold;
            color: #2e7d32;
            margin-bottom: 15px;
        }

        .modal-qtd-box {
            margin-bottom: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            color: #333;
        }

        .modal-qtd-box input {
            width: 65px;
            padding: 6px;
            text-align: center;
            font-size: 1rem;
            border: 1px solid #ccc;
            border-radius: 6px;
        }

        .modal-acoes {
            display: flex;
            gap: 12px;
        }

        .btn-carrinho,
        .btn-comprar {
            flex: 1;
            padding: 12px 15px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            transition: opacity 0.2s;
        }

        .btn-carrinho:hover,
        .btn-comprar:hover {
            opacity: 0.9;
        }

        .btn-carrinho {
            background-color: #f59e0b;
            color: #fff;
        }

        .btn-comprar {
            background-color: #16a34a;
            color: #fff;
        }

    </style>
</head>

<body>

    <?php require_once("header.php"); ?>

    <main class="catalogo-container">

        <h1>Nosso Cardápio</h1>

        <!-- BARRA DE PESQUISA -->

        <form action="" method="GET" class="form-busca" id="formBusca">

            <div class="busca-input-container">

                <span class="icone-busca">⌕</span>

                <input
                    name="q"
                    id="campoPesquisa"
                    class="campo-busca"
                    type="text"
                    placeholder="O que você está procurando?"
                    value="<?php echo htmlspecialchars($termoPesquisa, ENT_QUOTES, 'UTF-8'); ?>"
                    autocomplete="off"
                >

            </div>

            <button class="btn-busca" type="submit" id="btnBusca">
                Pesquisar
            </button>

        </form>

        <!-- RESULTADOS DOS PRODUTOS -->

        <div class="produtos-grid" id="produtosGrid">

            <?php if (empty($produtosDisponiveis)): ?>

                <p class="mensagem-pesquisa">
                    Nenhum produto disponível encontrado no momento.
                </p>

            <?php else: ?>

                <?php foreach ($produtosDisponiveis as $item): ?>

                    <?php
                    $arquivoImagem = !empty($item['imagem'])
                        ? basename($item['imagem'])
                        : 'sem-foto.jpg';

                    $urlImagem = "images/" . htmlspecialchars($arquivoImagem, ENT_QUOTES, 'UTF-8');

                    $precoFormatado = "R$ " . number_format(
                        (float)$item['preco'],
                        2,
                        ',',
                        '.'
                    );
                    ?>

                    <div
                        class="produto-card"
                        onclick="abrirProduto(this)"
                        data-id="<?php echo htmlspecialchars($item['id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                        data-nome="<?php echo htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8'); ?>"
                        data-descricao="<?php echo htmlspecialchars($item['descricao'] ?? 'Sem descrição disponível.', ENT_QUOTES, 'UTF-8'); ?>"
                        data-preco="<?php echo htmlspecialchars($precoFormatado, ENT_QUOTES, 'UTF-8'); ?>"
                        data-estoque="<?php echo htmlspecialchars($item['estoque'], ENT_QUOTES, 'UTF-8'); ?>"
                        data-imagem="<?php echo $urlImagem; ?>"
                    >

                        <img
                            src="<?php echo $urlImagem; ?>"
                            alt="<?php echo htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8'); ?>"
                        >

                        <h3>
                            <?php echo htmlspecialchars($item['nome']); ?>
                        </h3>

                        <p class="categoria">
                            <?php echo htmlspecialchars($item['categoria'] ?? 'Geral'); ?>
                        </p>

                        <p class="descricao">
                            <?php echo htmlspecialchars($item['descricao'] ?? ''); ?>
                        </p>

                        <p class="preco">
                            <?php echo $precoFormatado; ?>
                        </p>

                        <p class="estoque">
                            Qtd: <?php echo htmlspecialchars($item['estoque']); ?>
                        </p>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    </main>

    <!-- MODAL DO PRODUTO -->

    <div
        id="modalProduto"
        class="modal-overlay"
        onclick="fecharModalFora(event)"
    >

        <div class="modal-conteudo">

            <span class="modal-fechar" onclick="fecharModal()">
                &times;
            </span>

            <img id="modalImg" src="" alt="Imagem do Produto">

            <h2 id="modalNome"></h2>

            <p id="modalDesc" class="modal-descricao"></p>

            <p id="modalPreco" class="modal-preco"></p>

            <div class="modal-qtd-box">

                <label for="modalQtd">Quantidade:</label>

                <input
                    type="number"
                    id="modalQtd"
                    value="1"
                    min="1"
                    max="1"
                >

            </div>

            <div class="modal-acoes">

                <button
                    type="button"
                    class="btn-carrinho"
                    onclick="adicionarCarrinho()"
                >
                    Adicionar ao Carrinho
                </button>

                <button
                    type="button"
                    class="btn-comprar"
                    onclick="comprarDireto()"
                >
                    Comprar Agora
                </button>

            </div>

        </div>

    </div>

    <?php require_once("footer.php"); ?>

    <script>

        // =============================================
        // VARIÁVEIS
        // =============================================

        let produtoAtualId = null;

        const formBusca = document.getElementById('formBusca');
        const campoPesquisa = document.getElementById('campoPesquisa');
        const produtosGrid = document.getElementById('produtosGrid');
        const btnBusca = document.getElementById('btnBusca');

        let tempoPesquisa = null;
        let requisicaoAtual = null;

        // =============================================
        // PESQUISA AJAX
        // =============================================

        async function pesquisarProdutos(termo) {

            // Cancelar requisição anterior, se existir
            if (requisicaoAtual) {
                requisicaoAtual.abort();
            }

            requisicaoAtual = new AbortController();

            btnBusca.disabled = true;

            produtosGrid.innerHTML = `
                <p class="mensagem-pesquisa">
                    Pesquisando produtos...
                </p>
            `;

            try {

                const url = new URL(window.location.href);

                url.searchParams.set('ajax', '1');
                url.searchParams.set('q', termo);

                const resposta = await fetch(url, {
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    signal: requisicaoAtual.signal
                });

                if (!resposta.ok) {
                    throw new Error('Erro ao consultar os produtos.');
                }

                const dados = await resposta.json();

                if (!dados.success) {
                    throw new Error('Não foi possível realizar a pesquisa.');
                }

                renderizarProdutos(dados.produtos);

                // Atualizar endereço sem recarregar a página
                const novaUrl = new URL(window.location.href);

                novaUrl.searchParams.delete('ajax');

                if (termo.trim() !== '') {
                    novaUrl.searchParams.set('q', termo);
                } else {
                    novaUrl.searchParams.delete('q');
                }

                window.history.replaceState({}, '', novaUrl);

            } catch (erro) {

                if (erro.name === 'AbortError') {
                    return;
                }

                console.error('Erro AJAX:', erro);

                produtosGrid.innerHTML = `
                    <p class="mensagem-pesquisa">
                        Erro ao pesquisar produtos. Tente novamente.
                    </p>
                `;

            } finally {

                if (requisicaoAtual && !requisicaoAtual.signal.aborted) {
                    btnBusca.disabled = false;
                    requisicaoAtual = null;
                }

            }
        }

        // =============================================
        // RENDERIZAR PRODUTOS
        // =============================================

        function renderizarProdutos(produtos) {

            produtosGrid.innerHTML = '';

            if (!produtos || produtos.length === 0) {

                produtosGrid.innerHTML = `
                    <p class="mensagem-pesquisa">
                        Nenhum produto disponível encontrado no momento.
                    </p>
                `;

                return;
            }

            produtos.forEach(produto => {

                const card = document.createElement('div');

                card.className = 'produto-card';

                card.dataset.id = produto.id;
                card.dataset.nome = produto.nome;
                card.dataset.descricao = produto.descricao;
                card.dataset.preco = 'R$ ' + produto.preco;
                card.dataset.estoque = produto.estoque;
                card.dataset.imagem = 'images/' + encodeURIComponent(produto.imagem);

                card.addEventListener('click', function() {
                    abrirProduto(this);
                });

                // Imagem
                const imagem = document.createElement('img');

                imagem.src = card.dataset.imagem;
                imagem.alt = produto.nome;

                // Nome
                const nome = document.createElement('h3');

                nome.textContent = produto.nome;

                // Categoria
                const categoria = document.createElement('p');

                categoria.className = 'categoria';
                categoria.textContent = produto.categoria;

                // Descrição
                const descricao = document.createElement('p');

                descricao.className = 'descricao';
                descricao.textContent = produto.descricao || '';

                // Preço
                const preco = document.createElement('p');

                preco.className = 'preco';
                preco.textContent = 'R$ ' + produto.preco;

                // Estoque
                const estoque = document.createElement('p');

                estoque.className = 'estoque';
                estoque.textContent = 'Qtd: ' + produto.estoque;

                card.append(
                    imagem,
                    nome,
                    categoria,
                    descricao,
                    preco,
                    estoque
                );

                produtosGrid.appendChild(card);

            });
        }

        // =============================================
        // EVENTOS DA PESQUISA
        // =============================================

        // Pesquisa enquanto digita, com atraso de 350ms
        campoPesquisa.addEventListener('input', function() {

            clearTimeout(tempoPesquisa);

            const termo = this.value;

            tempoPesquisa = setTimeout(function() {
                pesquisarProdutos(termo);
            }, 350);

        });

        // Pesquisa ao clicar no botão ou pressionar Enter
        formBusca.addEventListener('submit', function(event) {

            event.preventDefault();

            clearTimeout(tempoPesquisa);

            pesquisarProdutos(campoPesquisa.value);

        });

        // =============================================
        // ABRIR MODAL
        // =============================================

        function abrirProduto(card) {

            produtoAtualId = card.getAttribute('data-id');

            const nome = card.getAttribute('data-nome');
            const descricao = card.getAttribute('data-descricao');
            const preco = card.getAttribute('data-preco');
            const imagem = card.getAttribute('data-imagem');
            const estoque = card.getAttribute('data-estoque');

            document.getElementById('modalImg').src = imagem;

            document.getElementById('modalNome').textContent = nome;

            document.getElementById('modalDesc').textContent = descricao;

            document.getElementById('modalPreco').textContent = preco;

            const inputQtd = document.getElementById('modalQtd');

            inputQtd.value = 1;
            inputQtd.max = estoque;

            document.getElementById('modalProduto').style.display = 'flex';
        }

        // =============================================
        // FECHAR MODAL
        // =============================================

        function fecharModal() {

            document.getElementById('modalProduto').style.display = 'none';

        }

        function fecharModalFora(event) {

            if (event.target.id === 'modalProduto') {
                fecharModal();
            }

        }

        // =============================================
        // ADICIONAR AO CARRINHO
        // =============================================

        function adicionarCarrinho() {

            const qtd = parseInt(
                document.getElementById('modalQtd').value,
                10
            );

            if (!produtoAtualId || parseInt(produtoAtualId, 10) <= 0) {
                alert('Produto não reconhecido.');
                return;
            }

            if (!qtd || qtd < 1) {
                alert('Quantidade inválida.');
                return;
            }

            window.location.href =
                `carrinho-usuario.php?acao=add&id=${encodeURIComponent(produtoAtualId)}&qtd=${encodeURIComponent(qtd)}`;

        }

        // =============================================
        // COMPRAR DIRETAMENTE
        // =============================================

        function comprarDireto() {

            const qtd = parseInt(
                document.getElementById('modalQtd').value,
                10
            );

            if (!produtoAtualId || parseInt(produtoAtualId, 10) <= 0) {
                alert('Produto não reconhecido.');
                return;
            }

            if (!qtd || qtd < 1) {
                alert('Quantidade inválida.');
                return;
            }

            window.location.href =
                `../pix.php?id=${encodeURIComponent(produtoAtualId)}&qtd=${encodeURIComponent(qtd)}&direto=1`;

        }

    </script>

</body>
</html>
