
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
    return 'R$ ' . number_format(
        (float) $valor,
        2,
        ',',
        '.'
    );
};

$escapar = static function ($valor) {
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        'UTF-8'
    );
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

// Se a data inicial for maior que a final, inverter
if ($data_inicio > $data_fim) {
    [$data_inicio, $data_fim] = [$data_fim, $data_inicio];
}

// =========================================================
// CONSULTAS AO BANCO
// =========================================================

$resumo = $pedidosObj->obterResumoVendas(
    $data_inicio,
    $data_fim
);

$produtos = $pedidosObj->obterProdutosMaisVendidos(
    $data_inicio,
    $data_fim
);

// Garantir valores padrão
$total_pedidos = (int) ($resumo['total_pedidos'] ?? 0);
$total_vendido = (float) ($resumo['total_vendido'] ?? 0);

$produtos = is_array($produtos) ? $produtos : [];

// =========================================================
// CÁLCULOS DOS INDICADORES
// =========================================================

$total_itens_vendidos = 0;

foreach ($produtos as $produto) {
    $total_itens_vendidos += (int) ($produto['qtd_vendida'] ?? 0);
}

$total_produtos = count($produtos);

$mais_vendido = 'Nenhum produto';

if (!empty($produtos)) {
    $mais_vendido = $produtos[0]['nome'] ?? 'Nenhum produto';
}

$maior_qtd = 0;

if (!empty($produtos)) {
    $maior_qtd = max(
        array_map(
            fn($produto) => (int) ($produto['qtd_vendida'] ?? 0),
            $produtos
        )
    );
}

// =========================================================
// CONFIGURAÇÕES DO GRÁFICO
// =========================================================

$cores = [
    '#6366f1',
    '#0ea5e9',
    '#10b981',
    '#f59e0b',
    '#ec4899'
];

$produtos_grafico = array_slice($produtos, 0, 5);

// =========================================================
// FORMATAÇÃO
// =========================================================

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

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #f4f6fa;
            color: #1e293b;
        }

        .container {
            width: 92%;
            max-width: 1400px;
            margin: 35px auto;
        }

        .cabecalho {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 30px;
        }

        .cabecalho h1 {
            font-size: 28px;
            margin-bottom: 7px;
        }

        .cabecalho p {
            color: #64748b;
            font-size: 14px;
        }

        .periodo {
            background: #e0e7ff;
            color: #4338ca;
            padding: 10px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: bold;
        }

        /* FILTRO */

        .filtro {
            background: white;
            padding: 22px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .filtro h2 {
            font-size: 17px;
            margin-bottom: 16px;
        }

        .filtro-form {
            display: flex;
            align-items: end;
            flex-wrap: wrap;
            gap: 15px;
        }

        .campo {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .campo label {
            font-size: 13px;
            font-weight: bold;
            color: #475569;
        }

        .campo input {
            padding: 11px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 14px;
        }

        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 7px;
            background: #4f46e5;
            color: white;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            font-size: 13px;
        }

        .btn:hover {
            background: #4338ca;
        }

        .btn-limpar {
            background: #64748b;
        }

        .btn-limpar:hover {
            background: #475569;
        }

        /* CARDS */

        .cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 25px;
        }

        .card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
            min-width: 0;
        }

        .card-titulo {
            color: #64748b;
            font-size: 13px;
            margin-bottom: 13px;
        }

        .card-valor {
            font-size: 25px;
            font-weight: bold;
            color: #1e293b;
            overflow-wrap: anywhere;
        }

        .card-descricao {
            color: #94a3b8;
            font-size: 12px;
            margin-top: 9px;
        }

        .card-icone {
            font-size: 22px;
            margin-bottom: 12px;
        }

        /* CONTEÚDO */

        .conteudo {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 20px;
            margin-bottom: 25px;
        }

        .painel {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
            min-width: 0;
        }

        .painel h2 {
            font-size: 18px;
            margin-bottom: 8px;
        }

        .painel-subtitulo {
            font-size: 13px;
            color: #94a3b8;
            margin-bottom: 25px;
        }

        /* GRÁFICO */

        .grafico {
            display: flex;
            flex-direction: column;
            gap: 19px;
        }

        .barra-item {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .barra-info {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            font-size: 13px;
        }

        .barra-nome {
            font-weight: bold;
            color: #334155;
            overflow-wrap: anywhere;
        }

        .barra-quantidade {
            color: #64748b;
            white-space: nowrap;
        }

        .barra-fundo {
            height: 11px;
            background: #e2e8f0;
            border-radius: 20px;
            overflow: hidden;
        }

        .barra-preenchida {
            height: 100%;
            border-radius: 20px;
            transition: width 0.4s ease;
        }

        /* RESUMO */

        .resumo-lista {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .resumo-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e2e8f0;
        }

        .resumo-item:last-child {
            border-bottom: none;
        }

        .resumo-label {
            color: #64748b;
            font-size: 13px;
        }

        .resumo-valor {
            font-weight: bold;
            text-align: right;
            overflow-wrap: anywhere;
        }

        /* TABELA */

        .tabela-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 550px;
        }

        th {
            text-align: left;
            color: #64748b;
            font-size: 12px;
            padding: 15px 12px;
            background: #f8fafc;
        }

        td {
            padding: 16px 12px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 13px;
        }

        tr:last-child td {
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

        .rodape {
            text-align: center;
            color: #94a3b8;
            font-size: 12px;
            margin: 25px 0;
        }

        @media (max-width: 1000px) {
            .cards {
                grid-template-columns: repeat(2, 1fr);
            }

            .conteudo {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 600px) {
            .container {
                width: 94%;
                margin: 20px auto;
            }

            .cabecalho h1 {
                font-size: 23px;
            }

            .cards {
                grid-template-columns: 1fr;
            }

            .filtro-form {
                flex-direction: column;
                align-items: stretch;
            }

            .campo input {
                width: 100%;
            }

            .btn {
                text-align: center;
            }

            .card-valor {
                font-size: 23px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <!-- CABEÇALHO -->

    <header class="cabecalho">

        <div>
            <h1>Relatórios de Vendas</h1>
            <p>Acompanhe o desempenho da cantina.</p>
        </div>

        <div class="periodo">
            Período: <?= $escapar($texto_periodo) ?>
        </div>

    </header>

    <!-- FILTRO DE DATAS -->

    <section class="filtro">

        <h2>Filtrar relatório</h2>

        <form method="GET" class="filtro-form">

            <div class="campo">
                <label for="data_inicio">Data inicial</label>

                <input
                    type="date"
                    name="data_inicio"
                    id="data_inicio"
                    value="<?= $escapar($data_inicio) ?>"
                    required
                >
            </div>

            <div class="campo">
                <label for="data_fim">Data final</label>

                <input
                    type="date"
                    name="data_fim"
                    id="data_fim"
                    value="<?= $escapar($data_fim) ?>"
                    required
                >
            </div>

            <button type="submit" class="btn">
                Aplicar filtro
            </button>

            <a href="admin-relatorio.php" class="btn btn-limpar">
                Limpar
            </a>

        </form>

    </section>

    <!-- INDICADORES -->

    <section class="cards">

        <div class="card">

            <div class="card-icone">💰</div>

            <div class="card-titulo">
                Faturamento
            </div>

            <div class="card-valor">
                <?= $moeda($total_vendido) ?>
            </div>

            <div class="card-descricao">
                Total de vendas aprovadas
            </div>

        </div>

        <div class="card">

            <div class="card-icone">🛒</div>

            <div class="card-titulo">
                Pedidos aprovados
            </div>

            <div class="card-valor">
                <?= number_format($total_pedidos, 0, ',', '.') ?>
            </div>

            <div class="card-descricao">
                Pedidos no período selecionado
            </div>

        </div>

        <div class="card">

            <div class="card-icone">📦</div>

            <div class="card-titulo">
                Itens vendidos
            </div>

            <div class="card-valor">
                <?= number_format($total_itens_vendidos, 0, ',', '.') ?>
            </div>

            <div class="card-descricao">
                Soma das quantidades dos produtos
            </div>

        </div>

        <div class="card">

            <div class="card-icone">🏆</div>

            <div class="card-titulo">
                Produto mais vendido
            </div>

            <div class="card-valor">
                <?= $escapar($mais_vendido) ?>
            </div>

            <div class="card-descricao">
                Produto com maior quantidade vendida
            </div>

        </div>

    </section>

    <!-- GRÁFICO E RESUMO -->

    <section class="conteudo">

        <!-- GRÁFICO -->

        <div class="painel">

            <h2>Produtos mais vendidos</h2>

            <p class="painel-subtitulo">
                Ranking dos cinco produtos com maior quantidade vendida.
            </p>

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
                                    <?= $escapar($produto['nome'] ?? '') ?>
                                </span>

                                <span class="barra-quantidade">
                                    <?= number_format($quantidade, 0, ',', '.') ?>
                                    vendidos
                                </span>

                            </div>

                            <div class="barra-fundo">

                                <div
                                    class="barra-preenchida"
                                    style="
                                        width: <?= $porcentagem ?>%;
                                        background: <?= $cor ?>;
                                    "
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

            <p class="painel-subtitulo">
                Informações gerais do período selecionado.
            </p>

            <div class="resumo-lista">

                <div class="resumo-item">

                    <span class="resumo-label">
                        Faturamento total
                    </span>

                    <span class="resumo-valor">
                        <?= $moeda($total_vendido) ?>
                    </span>

                </div>

                <div class="resumo-item">

                    <span class="resumo-label">
                        Pedidos aprovados
                    </span>

                    <span class="resumo-valor">
                        <?= number_format($total_pedidos, 0, ',', '.') ?>
                    </span>

                </div>

                <div class="resumo-item">

                    <span class="resumo-label">
                        Quantidade de itens
                    </span>

                    <span class="resumo-valor">
                        <?= number_format($total_itens_vendidos, 0, ',', '.') ?>
                    </span>

                </div>

                <div class="resumo-item">

                    <span class="resumo-label">
                        Produtos diferentes vendidos
                    </span>

                    <span class="resumo-valor">
                        <?= number_format($total_produtos, 0, ',', '.') ?>
                    </span>

                </div>

                <div class="resumo-item">

                    <span class="resumo-label">
                        Produto destaque
                    </span>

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

        <p class="painel-subtitulo">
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
                                        <?= $escapar($produto['nome'] ?? '') ?>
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

    <footer class="rodape">
        Cantina Conrado — Relatório de vendas
    </footer>

</div>

</body>
</html>
