
<?php
session_start();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$config = require_once(__DIR__ . '/api/file.php');
require_once(__DIR__ . '/routes/conexao.php');

$access_token = trim($config['acesstoken']);

if (empty($_SESSION['usuario_id'])) {
    die("Você precisa estar logado para finalizar o pedido. <a href='views/index.php'>Voltar</a>");
}

$id_usuario = (int) $_SESSION['usuario_id'];

// =====================================================
// IDENTIFICA A MODALIDADE DA COMPRA
// =====================================================

$compraDireta = isset($_GET['direto']) && $_GET['direto'] === '1';

$itensCompra = [];
$valor_total = 0;

if ($compraDireta) {
    $chavePedido = 'id_pedido_direto_atual';
} else {
    $chavePedido = 'id_pedido_atual';
}

$chaveContexto = $chavePedido . '_contexto';

// =====================================================
// BUSCA USUÁRIO
// =====================================================

$stmtUser = $conn->prepare(
    "SELECT nome_completo, email
     FROM usuarios
     WHERE id_usuario = :id"
);

$stmtUser->execute([':id' => $id_usuario]);

$usuario = $stmtUser->fetch(PDO::FETCH_ASSOC);

if (!$usuario) {
    die("Usuário não encontrado.");
}

// =====================================================
// BUSCA PRODUTOS NO BANCO
// =====================================================

$stmtProd = $conn->prepare(
    "SELECT id_produto, nome, preco, estoque
     FROM produtos
     WHERE id_produto = :id"
);

// =====================================================
// COMPRA DIRETA
// =====================================================

if ($compraDireta) {

    $id_produto = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    $qtd = filter_input(INPUT_GET, 'qtd', FILTER_VALIDATE_INT);

    if (!$id_produto || !$qtd || $qtd < 1) {
        die("Produto ou quantidade inválida.");
    }

    $stmtProd->execute([':id' => $id_produto]);

    $produto = $stmtProd->fetch(PDO::FETCH_ASSOC);

    if (!$produto) {
        die("Produto não encontrado.");
    }

    if ($qtd > (int) $produto['estoque']) {
        die("Estoque insuficiente.");
    }

    $preco = (float) $produto['preco'];

    $itensCompra[$id_produto] = [
        'quantidade' => $qtd,
        'preco' => $preco
    ];

    $valor_total = $preco * $qtd;

// =====================================================
// COMPRA PELO CARRINHO
// =====================================================

} else {

    if (empty($_SESSION['carrinho'])) {
        die("Seu carrinho está vazio! <a href='views/index.php'>Voltar</a>");
    }

    foreach ($_SESSION['carrinho'] as $id_produto => $qtd) {

        $id_produto = (int) $id_produto;
        $qtd = (int) $qtd;

        if ($id_produto <= 0 || $qtd <= 0) {
            continue;
        }

        $stmtProd->execute([':id' => $id_produto]);

        $produto = $stmtProd->fetch(PDO::FETCH_ASSOC);

        if (!$produto) {
            continue;
        }

        if ($qtd > (int) $produto['estoque']) {
            die(
                "Estoque insuficiente para o produto: " .
                htmlspecialchars($produto['nome'])
            );
        }

        $preco = (float) $produto['preco'];

        $itensCompra[$id_produto] = [
            'quantidade' => $qtd,
            'preco' => $preco
        ];

        $valor_total += $preco * $qtd;
    }
}

$valor_total = round($valor_total, 2);

if (empty($itensCompra) || $valor_total <= 0) {
    die("Nenhum produto válido para finalizar a compra.");
}

// =====================================================
// IDENTIFICA OS ITENS DA COMPRA
// =====================================================

$contextoCompra = md5(json_encode($itensCompra));

$id_pedido = $_SESSION[$chavePedido] ?? null;

// Se os produtos ou quantidades mudaram, cria outro pedido
if (
    isset($_SESSION[$chaveContexto]) &&
    $_SESSION[$chaveContexto] !== $contextoCompra
) {
    $id_pedido = null;
}

// =====================================================
// VERIFICA PEDIDO PENDENTE
// =====================================================

if ($id_pedido) {

    $stmtCheck = $conn->prepare(
        "SELECT status_pagamento, mp_payment_id
         FROM pedidos
         WHERE id_pedidos = :id
           AND id_login = :usuario"
    );

    $stmtCheck->execute([
        ':id' => $id_pedido,
        ':usuario' => $id_usuario
    ]);

    $pedExistente = $stmtCheck->fetch(PDO::FETCH_ASSOC);

    if (
        !$pedExistente ||
        $pedExistente['status_pagamento'] !== 'pendente' ||
        !empty($pedExistente['mp_payment_id'])
    ) {
        $id_pedido = null;
    }
}

// =====================================================
// CRIA PEDIDO E REGISTRA ITENS
// =====================================================

if (!$id_pedido) {

    try {

        $conn->beginTransaction();

        $sql = "INSERT INTO pedidos
                (
                    id_login,
                    data_pedido,
                    status_pedido,
                    valor_subtotal,
                    valor_total,
                    forma_pagamento,
                    status_pagamento
                )
                VALUES
                (
                    :id_login,
                    NOW(),
                    'Aguardando Pagamento',
                    :subtotal,
                    :total,
                    'Pix',
                    'pendente'
                )";

        $stmtPed = $conn->prepare($sql);

        $stmtPed->execute([
            ':id_login' => $id_usuario,
            ':subtotal' => $valor_total,
            ':total' => $valor_total
        ]);

        $id_pedido = $conn->lastInsertId();

        $stmtItem = $conn->prepare(
            "INSERT INTO itens_pedidos
            (
                ID_pedido,
                ID_produto,
                Quantidade,
                Preco_Unit,
                Subtotal
            )
            VALUES
            (
                :pedido,
                :produto,
                :quantidade,
                :preco,
                :subtotal
            )"
        );

        foreach ($itensCompra as $id_produto => $item) {

            $subtotal = round(
                $item['preco'] * $item['quantidade'],
                2
            );

            $stmtItem->execute([
                ':pedido' => $id_pedido,
                ':produto' => $id_produto,
                ':quantidade' => $item['quantidade'],
                ':preco' => $item['preco'],
                ':subtotal' => $subtotal
            ]);
        }

        $conn->commit();

        $_SESSION[$chavePedido] = $id_pedido;
        $_SESSION[$chaveContexto] = $contextoCompra;

    } catch (Throwable $e) {

        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        die("Erro ao registrar pedido: " . $e->getMessage());
    }

} else {

    $stmtAtualizaValor = $conn->prepare(
        "UPDATE pedidos
         SET valor_subtotal = :sub,
             valor_total = :tot
         WHERE id_pedidos = :id
           AND id_login = :usuario"
    );

    $stmtAtualizaValor->execute([
        ':sub' => $valor_total,
        ':tot' => $valor_total,
        ':id' => $id_pedido,
        ':usuario' => $id_usuario
    ]);
}

// =====================================================
// GERA PAGAMENTO PIX
// =====================================================

$cpf_pagador = preg_replace(
    '/\D/',
    '',
    $_POST['cpf'] ?? '49269081826'
);

$idempotency_key = uniqid('pix_' . $id_pedido . '_', true);

$partes_nome = explode(' ', trim($usuario['nome_completo']));
$primeiro_nome = $partes_nome[0];

$dados_pagamento = [
    "transaction_amount" => round($valor_total, 2),
    "description" => "Pedido #" . $id_pedido . " - Cantina Conrado",
    "payment_method_id" => "pix",

    // Identifica o pedido dentro do Mercado Pago
    "external_reference" => (string) $id_pedido,

    // Quando ligar o ngrok, coloque seu link HTTPS:
    // "notification_url" => "https://seu-link-ngrok",

    "payer" => [
        "email" => $usuario['email'],
        "first_name" => $primeiro_nome,
        "identification" => [
            "type" => "CPF",
            "number" => $cpf_pagador
        ]
    ]
];

$opcoes = [
    'http' => [
        'method' => 'POST',

        'header' =>
            "Content-Type: application/json\r\n" .
            "Authorization: Bearer " . $access_token . "\r\n" .
            "X-Idempotency-Key: " . $idempotency_key . "\r\n",

        'content' => json_encode($dados_pagamento),

        'ignore_errors' => true
    ],

    'ssl' => [
        'verify_peer' => false,
        'verify_peer_name' => false
    ]
];

$contexto = stream_context_create($opcoes);

$url_api = 'https://api.mercadopago.com/v1/payments';

$response = file_get_contents(
    $url_api,
    false,
    $contexto
);

if ($response === false) {
    die("Não foi possível conectar ao Mercado Pago.");
}

$resultado = json_decode($response, true);

// =====================================================
// RETORNO DO MERCADO PAGO
// =====================================================

if (
    isset($resultado['point_of_interaction']['transaction_data']) &&
    isset($resultado['id'])
) {

    $id_pagamento_mp = (string) $resultado['id'];

    $qr_code_copia_cola =
        $resultado['point_of_interaction']['transaction_data']['qr_code'];

    $qr_code_base64 =
        $resultado['point_of_interaction']['transaction_data']['qr_code_base64'];

    // Salva o ID do pagamento na coluna correta
    $stmtUpd = $conn->prepare(
        "UPDATE pedidos
         SET mp_payment_id = :payment_id
         WHERE id_pedidos = :id_pedido
           AND id_login = :usuario"
    );

    $stmtUpd->execute([
        ':payment_id' => $id_pagamento_mp,
        ':id_pedido' => $id_pedido,
        ':usuario' => $id_usuario
    ]);

    ?>

    <!DOCTYPE html>
    <html lang="pt-BR">

    <head>
        <meta charset="UTF-8">

        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>Pagamento Pix - Pedido #<?= htmlspecialchars((string)$id_pedido) ?></title>

        <style>
            body {
                font-family: Arial, sans-serif;
                text-align: center;
                padding: 30px;
                background: #f8f9fa;
            }

            .card {
                background: #fff;
                max-width: 420px;
                margin: auto;
                padding: 25px;
                border-radius: 10px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            }

            textarea {
                width: 100%;
                margin-top: 10px;
                padding: 8px;
                font-size: 12px;
                box-sizing: border-box;
            }

            button {
                margin-top: 10px;
                padding: 10px 20px;
                background: #009ee3;
                color: #fff;
                border: none;
                border-radius: 5px;
                cursor: pointer;
                font-weight: bold;
            }

            #status-msg {
                margin-top: 15px;
                font-weight: bold;
                color: #d97706;
            }
        </style>
    </head>

    <body>

        <div class="card">

            <h2>Pedido #<?= htmlspecialchars((string)$id_pedido) ?></h2>

            <p>
                Total a pagar:
                <strong>
                    R$ <?= number_format($valor_total, 2, ',', '.') ?>
                </strong>
            </p>

            <img
                src="data:image/png;base64,<?= htmlspecialchars($qr_code_base64) ?>"
                alt="QR Code Pix"
                style="width:240px;"
            />

            <br>

            <label>
                <strong>Pix Copia e Cola:</strong>
            </label>

            <textarea id="pix-code" rows="4" readonly><?= htmlspecialchars($qr_code_copia_cola) ?></textarea>

            <button onclick="copiarPix()">
                Copiar Código Pix
            </button>

            <div id="status-msg">
                Aguardando confirmação do pagamento...
            </div>

        </div>

        <script>
            function copiarPix() {

                const textarea = document.getElementById('pix-code');

                textarea.select();

                document.execCommand('copy');

                alert('Código Pix copiado!');
            }

            setInterval(() => {

                fetch('verificar_status.php?id_pedido=<?= urlencode((string)$id_pedido) ?>')

                    .then(res => res.json())

                    .then(data => {

                        if (data.status === 'pago') {

                            document.getElementById('status-msg').style.color = 'green';

                            document.getElementById('status-msg').innerText =
                                'Pagamento aprovado! Redirecionando...';

                            setTimeout(() => {

                                window.location.href =
                                    'views/index.php?pagamento=sucesso';

                            }, 2000);
                        }

                        if (data.status === 'erro') {
                            console.error(data.mensagem);
                        }

                    })

                    .catch(error => {
                        console.error('Erro ao verificar pagamento:', error);
                    });

            }, 5000);
        </script>

    </body>
    </html>

    <?php

} else {

    echo "<h4>Erro ao gerar Pix no Mercado Pago:</h4><pre>";

    print_r($resultado);

    echo "</pre>";
}
?>
