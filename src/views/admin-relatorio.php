
<?php
require_once '../routes/conexao.php';
require_once '../models/pedidos.php';

// =========================================================
// CONEXÃO E OBJETO
// =========================================================

$pedidosObj = new Pedidos($conn);

// =========================================================
// FUNÇÕES AUXILIARES
// =========================================================

$validarData = static function ($data) {
    if (!is_string($data)) {
        return false;
    }

    $dataObj = DateTime::createFromFormat('!Y-m-d', $data);
    $erros = DateTime::getLastErrors();

    return $dataObj !== false &&
        ($erros === false ||
        ($erros['warning_count'] === 0 &&
        $erros['error_count'] === 0)) &&
        $dataObj->format('Y-m-d') === $data;
};

$moeda = static function ($valor) {
    return 'R$ ' . number_format((float) $valor, 2, ',', '.');
};

$escapar = static function ($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
};

// =========================================================
// FILTRO DE DATAS
// =========================================================

$data_inicio = $_GET['data_inicio'] ?? date('Y-m-01');
$data_fim = $_GET['data_fim'] ?? date('Y-m-t');

if (!$validarData($data_inicio)) {
    $data_inicio = date('Y-m-01');
}

if (!$validarData($data_fim)) {
    $data_fim = date('Y-m-t');
}

if ($data_inicio > $data_fim) {
    [$data_inicio, $data_fim] = [$data_fim, $data_inicio];
}

// =========================================================
// CONSULTAS AO BANCO
// =========================================================

$resumo = $pedidosObj->obterResumoVendas($data_inicio, $data_fim);

$produtos = $pedidosObj->obterProdutosMaisVendidos(
    $data_inicio,
    $data_fim
);

$produtos = is_array($produtos) ? $produtos : [];

$total_pedidos = (int) ($resumo['total_pedidos'] ?? 0);
$total_vendido = (float) ($resumo['total_vendido'] ?? 0);

// =========================================================
// INDICADORES
// =========================================================

$total_itens_vendidos = (int) ($resumo['total_itens'] ?? 0);

$total_produtos = count($produtos);

$mais_vendido = !empty($produtos)
    ? ($produtos[0]['nome_produto'] ?? 'Nenhum produto')
    : 'Nenhum produto';

$maior_qtd = 0;

if (!empty($produtos)) {
    $maior_qtd = max(array_map(
        fn($produto) => (int) ($produto['qtd_vendida'] ?? 0),
        $produtos
    ));
}

// =========================================================
// GRÁFICO
// =========================================================

$cores = [
    '#6366f1',
    '#0ea5e9',
    '#10b981',
    '#f59e0b',
    '#ec4899'
];

$produtos_grafico = array_slice($produtos, 0, 5);

$texto_periodo =
    date('d/m/Y', strtotime($data_inicio)) .
    ' até ' .
    date('d/m/Y', strtotime($data_fim));

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Relatórios de Vendas</title>

    <link rel="stylesheet" href="css/style.css">

    <style>
        main {
            flex: 1;
            display: block;
            justify-content: initial;
            padding: 30px 40px;
        }

        main h1 {
            margin: 0;
            font-size: 1.8rem;
            color: #222;
        }

        main h2 {
            margin: 0 0 15px;
            font-size: 1.1rem;
            color: #222;
        }

        main p {
            color: #777;
        }

        main section {
            margin-bottom: 30px;
            background-color: #fff;
            width: 100%;
            max-width: none;
            box-sizing: border-box;
        }

        /* FILTROS */

        .filtros {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: end;
        }

        .filtros div {
            display: flex;
            flex-direction: column;
        }

        .filtros label {
            margin-bottom: 5px;
            font-size: 0.85rem;
            color: #555;
        }

        .filtros input {
            height: 38px;
            padding: 0 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
        }

        .filtros button {
            height: 38px;
            padding: 0 20px;
            border: none;
            border-radius: 6px;
            background-color: var(--laranja);
            color: #040227;
            font-weight: bold;
            cursor: pointer;
        }

        .filtros button:hover {
            background-color: #e09304;
        }

        .btn-limpar {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            height: 38px;
            padding: 0 16px;
            border-radius: 6px;
            background: #f2f2f2;
            color: #555;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
            box-sizing: border-box;
        }

        .btn-limpar:hover {
            background: #e5e5e5;
        }

        /* PAINEL */

        .painel {
            background-color: #fff;
            border: 1.5px solid #eee;
            border-radius: 12px;
            padding: 20px 25px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .painel-topo {
            display: flex;
            justify-content: space-between;
            align-items: start;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 10px;
        }

        .painel-topo h2 {
            margin: 0;
        }

        .subtitulo {
            margin: 5px 0 0;
            font-size: 0.85rem;
            color: #888;
        }

        .badge-periodo {
            background-color: #f2f2f2;
            color: #555;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            white-space: nowrap;
        }

        /* ÁREA DE CONTEÚDO */

        .conteudo {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 20px;
            align-items: start;
        }

        /* GRÁFICO HORIZONTAL */

        .grafico {
            display: flex;
            flex-direction: column;
            gap: 22px;
            padding: 20px 5px 5px;
            width: 100%;
            box-sizing: border-box;
        }

        .barra-item {
            display: flex;
            flex-direction: column;
            gap: 8px;
            width: 100%;
        }

        .barra-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }

        .barra-nome {
            font-size: 0.9rem;
            font-weight: 600;
            color: #333;
            overflow-wrap: anywhere;
        }

        .barra-quantidade {
            font-size: 0.8rem;
            color: #777;
            white-space: nowrap;
        }

        .barra-fundo {
            width: 100%;
            height: 13px;
            background-color: #f0f0f0;
            border-radius: 20px;
            overflow: hidden;
        }

        .barra-preenchida {
            height: 100%;
            border-radius: 20px;
            transition: width 0.3s ease;
        }

        /* RESUMO */

        .cards-resumo {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .stat-card {
            display: flex;
            align-items: center;
            gap: 15px;
            background-color: #fff;
            border: 1.5px solid #eee;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            min-width: 0;
        }

        .stat-card .icone {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            color: #fff;
            flex-shrink: 0;
        }

        .stat-card .valor {
            margin: 0;
            font-size: 1.4rem;
            font-weight: bold;
            color: #222;
            overflow-wrap: anywhere;
        }

        .stat-card .rotulo {
            margin: 2px 0 0;
            font-size: 0.85rem;
            color: #888;
        }

        .stat-card.laranja .icone {
            background-color: var(--laranja);
        }

        .stat-card.verde .icone {
            background-color: var(--verde);
        }

        .stat-card.azul .icone {
            background-color: var(--azul);
        }

        .stat-card.vermelho .icone {
            background-color: var(--vermelho);
        }

        /* RESUMO RÁPIDO */

        .resumo-lista {
            display: flex;
            flex-direction: column;
            gap: 0;
            margin-top: 15px;
        }

        .resumo-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 13px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .resumo-item:last-child {
            border-bottom: none;
        }

        .resumo-label {
            font-size: 0.85rem;
            color: #777;
        }

        .resumo-valor {
            font-size: 0.9rem;
            font-weight: bold;
            color: #333;
            text-align: right;
            overflow-wrap: anywhere;
        }

        /* TABELA */

        .tabela-container {
            padding: 0;
            overflow: hidden;
        }

        .tabela-container table {
            width: 100%;
            border-collapse: collapse;
        }

        .tabela-container th,
        .tabela-container td {
            padding: 12px 15px;
            text-align: left;
            font-size: 0.9rem;
            color: #333;
            border-bottom: 1px solid #f2f2f2;
        }

        .tabela-container th {
            font-size: 0.75rem;
            text-transform: uppercase;
            color: #999;
            border-bottom: 2px solid #eee;
        }

        .tabela-container tr:last-child td {
            border-bottom: none;
        }

        .posicao {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 27px;
            height: 27px;
            border-radius: 50%;
            background: #eef2ff;
            color: #4338ca;
            font-weight: bold;
        }

        .sem-dados {
            text-align: center;
            padding: 35px 15px;
            color: #94a3b8;
            font-size: 14px;
        }

        /* RESPONSIVIDADE */

        @media screen and (max-width: 768px) {
            main {
                width: 100%;
                box-sizing: border-box;
                padding: 20px 15px;
            }

            main > div:first-child h1 {
                font-size: 1.5rem !important;
                line-height: 1.25;
            }

            main > div:first-child p {
                font-size: 0.9rem;
                line-height: 1.4;
            }

            main section {
                width: 100%;
                margin-bottom: 20px;
            }

            .filtros {
                width: 100%;
                flex-direction: column;
                align-items: stretch;
                gap: 12px;
            }

            .filtros div {
                width: 100%;
            }

            .filtros input {
                width: 100%;
                height: 42px;
                font-size: 16px;
            }

            .filtros button,
            .btn-limpar {
                width: 100%;
                height: 42px;
                margin-top: 2px;
            }

            .painel {
                width: 100%;
                box-sizing: border-box;
                padding: 15px;
            }

            .painel-topo {
                width: 100%;
                gap: 8px;
            }

            .painel-topo h2 {
                font-size: 1.05rem;
            }

            .subtitulo {
                font-size: 0.8rem;
                line-height: 1.4;
            }

            .badge-periodo {
                font-size: 0.75rem;
                padding: 5px 12px;
            }

            .conteudo {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .grafico {
                gap: 20px;
                padding: 15px 5px;
            }

            .cards-resumo {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .stat-card {
                min-width: 0;
                padding: 12px;
                gap: 10px;
            }

            .stat-card .icone {
                width: 38px;
                height: 38px;
                font-size: 1rem;
            }

            .stat-card .valor {
                font-size: 1rem;
            }

            .stat-card .rotulo {
                font-size: 0.75rem;
                line-height: 1.25;
            }

            .tabela-container {
                width: 100%;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }

            .tabela-container table {
                min-width: 380px;
            }

            .tabela-container th,
            .tabela-container td {
                padding: 10px 8px;
                font-size: 0.8rem;
            }
        }

        @media screen and (max-width: 480px) {
            main {
                padding: 15px 10px;
            }

            main > div:first-child h1 {
                font-size: 1.3rem !important;
            }

            main > div:first-child p {
                font-size: 0.82rem;
            }

            .painel {
                padding: 12px;
                border-radius: 10px;
            }

            .cards-resumo {
                grid-template-columns: 1fr;
            }

            .stat-card {
                width: 100%;
                box-sizing: border-box;
            }

            .resumo-item {
                align-items: flex-start;
            }

            .resumo-label,
            .resumo-valor {
                font-size: 0.78rem;
            }

            .tabela-container table {
                min-width: 350px;
            }

            .tabela-container th,
            .tabela-container td {
                padding: 9px 7px;
                font-size: 0.75rem;
            }
        }

        @media screen and (max-width: 360px) {
            main {
                padding: 12px 8px;
            }

            main > div:first-child h1 {
                font-size: 1.2rem !important;
            }

            .painel {
                padding: 10px;
            }

            .cards-resumo {
                gap: 8px;
            }

            .stat-card {
                padding: 10px;
            }

            .stat-card .icone {
                width: 34px;
                height: 34px;
                font-size: 0.9rem;
            }

            .stat-card .valor {
                font-size: 0.95rem;
            }

            .stat-card .rotulo {
                font-size: 0.7rem;
            }
        }
    </style>
</head>

<body>

<?php include 'admin-header.php'; ?>

<div id="wrapper">

    <aside id="sidebar">

        <a href="javascript:void(0)"
           class="fechar-sidebar"
           onclick="alternarSidebar()">×</a>

        <nav>
            <a href="admin-dashboard.php">Dashboard</a>
            <a href="admin-pedidos.php">Pedidos</a>
            <a href="admin-estoque.php">Estoque</a>
            <a href="admin-relatorio.php" class="ativo">Relatórios</a>
            <a href="admin-usuarios.php">Usuários</a>
        </nav>

    </aside>

    <main>

        <div style="margin-bottom: 25px;">
            <h1>Relatórios de Vendas</h1>
            <p>Acompanhe o desempenho da cantina.</p>
        </div>

        <!-- FILTROS -->

        <section class="painel">

            <h2>Filtrar relatório</h2>

            <form method="GET" class="filtros">

                <div>
                    <label for="data_inicio">Data inicial</label>
                    <input
                        type="date"
                        name="data_inicio"
                        id="data_inicio"
                        value="<?= $escapar($data_inicio) ?>"
                        required
                    >
                </div>

                <div>
                    <label for="data_fim">Data final</label>
                    <input
                        type="date"
                        name="data_fim"
                        id="data_fim"
                        value="<?= $escapar($data_fim) ?>"
                        required
                    >
                </div>

                <div>
                    <button type="submit">Aplicar filtro</button>
                </div>

                <div>
                    <a href="admin-relatorio.php" class="btn-limpar">
                        Limpar filtros
                    </a>
                </div>

            </form>

        </section>

        <!-- INDICADORES -->

        <section class="cards-resumo">

            <div class="stat-card laranja">
                <div class="icone">💰</div>
                <div>
                    <p class="rotulo">Faturamento</p>
                    <p class="valor"><?= $moeda($total_vendido) ?></p>
                </div>
            </div>

            <div class="stat-card verde">
                <div class="icone">🛒</div>
                <div>
                    <p class="rotulo">Pedidos aprovados</p>
                    <p class="valor">
                        <?= number_format($total_pedidos, 0, ',', '.') ?>
                    </p>
                </div>
            </div>

            <div class="stat-card azul">
                <div class="icone">📦</div>
                <div>
                    <p class="rotulo">Itens vendidos</p>
                    <p class="valor">
                        <?= number_format($total_itens_vendidos, 0, ',', '.') ?>
                    </p>
                </div>
            </div>

            <div class="stat-card vermelho">
                <div class="icone">🏆</div>
                <div>
                    <p class="rotulo">Produto mais vendido</p>
                    <p class="valor"><?= $escapar($mais_vendido) ?></p>
                </div>
            </div>

        </section>

        <!-- GRÁFICO E RESUMO -->

        <section class="conteudo">

            <div class="painel">

                <div class="painel-topo">
                    <div>
                        <h2>Produtos mais vendidos</h2>
                        <p class="subtitulo">
                            Ranking dos cinco produtos com maior quantidade vendida.
                        </p>
                    </div>

                    <span class="badge-periodo">
                        <?= $escapar($texto_periodo) ?>
                    </span>
                </div>

                <?php if (!empty($produtos_grafico)): ?>

                    <div class="grafico">

                        <?php foreach ($produtos_grafico as $indice => $produto): ?>

                            <?php
                            $quantidade = (int) ($produto['qtd_vendida'] ?? 0);

                            $porcentagem = $maior_qtd > 0
                                ? ($quantidade / $maior_qtd) * 100
                                : 0;

                            $cor = $cores[$indice % count($cores)];
                            ?>

                            <div class="barra-item">

                                <div class="barra-info">

                                    <span class="barra-nome">
                                        <?= $escapar($produto['nome_produto'] ?? 'Produto sem nome') ?>
                                    </span>

                                    <span class="barra-quantidade">
                                        <?= number_format($quantidade, 0, ',', '.') ?>
                                        vendidos
                                    </span>

                                </div>

                                <div class="barra-fundo">
                                    <div
                                        class="barra-preenchida"
                                        style="width: <?= $porcentagem ?>%; background: <?= $cor ?>;"
                                    ></div>
                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="sem-dados">
                        Nenhuma venda aprovada neste período.
                    </div>

                <?php endif; ?>

            </div>

            <!-- RESUMO RÁPIDO -->

            <div class="painel">

                <h2>Resumo rápido</h2>

                <p class="subtitulo">
                    Informações gerais do período selecionado.
                </p>

                <div class="resumo-lista">

                    <div class="resumo-item">
                        <span class="resumo-label">Faturamento total</span>
                        <span class="resumo-valor">
                            <?= $moeda($total_vendido) ?>
                        </span>
                    </div>

                    <div class="resumo-item">
                        <span class="resumo-label">Pedidos aprovados</span>
                        <span class="resumo-valor">
                            <?= number_format($total_pedidos, 0, ',', '.') ?>
                        </span>
                    </div>

                    <div class="resumo-item">
                        <span class="resumo-label">Quantidade de itens</span>
                        <span class="resumo-valor">
                            <?= number_format($total_itens_vendidos, 0, ',', '.') ?>
                        </span>
                    </div>

                    <div class="resumo-item">
                        <span class="resumo-label">Produtos diferentes vendidos</span>
                        <span class="resumo-valor">
                            <?= number_format($total_produtos, 0, ',', '.') ?>
                        </span>
                    </div>

                    <div class="resumo-item">
                        <span class="resumo-label">Produto destaque</span>
                        <span class="resumo-valor">
                            <?= $escapar($mais_vendido) ?>
                        </span>
                    </div>

                </div>

            </div>

        </section>

        <!-- TABELA DE PRODUTOS -->

        <section class="painel">

            <h2>Detalhamento de vendas</h2>

            <p class="subtitulo">
                Quantidade de cada produto vendido no período.
            </p>

            <div class="tabela-container">

                <table>

                    <thead>
                        <tr>
                            <th>Posição</th>
                            <th>Produto</th>
                            <th>Quantidade vendida</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (!empty($produtos)): ?>

                            <?php foreach ($produtos as $indice => $produto): ?>

                                <tr>

                                    <td>
                                        <span class="posicao">
                                            <?= $indice + 1 ?>
                                        </span>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= $escapar($produto['nome_produto'] ?? 'Produto sem nome') ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= number_format(
                                            (int) ($produto['qtd_vendida'] ?? 0),
                                            0,
                                            ',',
                                            '.'
                                        ) ?>
                                        unidades
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="3" class="sem-dados">
                                    Nenhum produto vendido no período selecionado.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <footer style="text-align:center; color:#888; font-size:12px; margin:25px 0;">
            Cantina Conrado — Relatório de vendas
        </footer>

    </main>

</div>

</body>
</html>
