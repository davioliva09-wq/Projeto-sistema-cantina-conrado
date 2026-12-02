<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/routes/conexao.php';
require_once __DIR__ . '/models/produtos.php';

$config = require __DIR__ . '/api/file.php';

$access_token = trim($config['acesstoken'] ?? '');

function responder($status, $mensagem = null)
{
    echo json_encode([
        'status' => $status,
        'mensagem' => $mensagem
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

if (empty($_SESSION['usuario_id'])) {
    http_response_code(401);
    responder('erro', 'Usuário não autenticado.');
}

if (empty($access_token)) {
    http_response_code(500);
    responder('erro', 'Token do Mercado Pago não configurado.');
}

$id_pedido = isset($_GET['id_pedido'])
    ? (int) $_GET['id_pedido']
    : 0;

if ($id_pedido <= 0) {
    responder('erro', 'ID do pedido inválido.');
}

try {

    /*
    |--------------------------------------------------------------------------
    | LOCALIZA O PEDIDO E CONFERE O PROPRIETÁRIO
    |--------------------------------------------------------------------------
    */

    $stmt = $conn->prepare("
        SELECT
            id_pedidos,
            id_login,
            valor_total,
            status_pagamento,
            mp_payment_id,
            estoque_baixado
        FROM pedidos
        WHERE id_pedidos = :id
          AND id_login = :usuario
        LIMIT 1
    ");

    $stmt->execute([
        ':id' => $id_pedido,
        ':usuario' => $_SESSION['usuario_id']
    ]);

    $pedido = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pedido) {
        responder('erro', 'Pedido não encontrado para este usuário.');
    }

    /*
    |--------------------------------------------------------------------------
    | EVITA BAIXAR O ESTOQUE MAIS DE UMA VEZ
    |--------------------------------------------------------------------------
    */

    if ((int) $pedido['estoque_baixado'] === 1) {
        responder('pago', 'Pagamento já processado e estoque atualizado.');
    }

    $payment_id = trim((string) ($pedido['mp_payment_id'] ?? ''));

    if ($payment_id === '') {
        responder('pendente', 'Pagamento ainda não identificado.');
    }

    /*
    |--------------------------------------------------------------------------
    | CONSULTA O PAGAMENTO NO MERCADO PAGO
    |--------------------------------------------------------------------------
    */

    $curl = curl_init(
        'https://api.mercadopago.com/v1/payments/' . rawurlencode($payment_id)
    );

    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $access_token,
            'Content-Type: application/json'
        ],
        CURLOPT_TIMEOUT => 20
    ]);

    $respostaMP = curl_exec($curl);

    $erroCurl = curl_error($curl);
    $codigoHTTP = curl_getinfo($curl, CURLINFO_HTTP_CODE);

    curl_close($curl);

    if ($respostaMP === false) {
        error_log('Erro Mercado Pago: ' . $erroCurl);
        responder('erro', 'Não foi possível consultar o pagamento.');
    }

    if ($codigoHTTP < 200 || $codigoHTTP >= 300) {
        error_log('Mercado Pago HTTP ' . $codigoHTTP . ': ' . $respostaMP);
        responder('erro', 'O Mercado Pago não confirmou a consulta.');
    }

    $pagamento = json_decode($respostaMP, true);

    if (!is_array($pagamento)) {
        responder('erro', 'Resposta inválida do Mercado Pago.');
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAÇÕES DE SEGURANÇA
    |--------------------------------------------------------------------------
    */

    if ((string) ($pagamento['id'] ?? '') !== $payment_id) {
        responder('erro', 'Identificação do pagamento inválida.');
    }

    if ((string) ($pagamento['external_reference'] ?? '') !== (string) $id_pedido) {
        responder('erro', 'Pagamento não corresponde ao pedido.');
    }

    $valorPago = (float) ($pagamento['transaction_amount'] ?? 0);
    $valorPedido = (float) $pedido['valor_total'];

    if (abs($valorPago - $valorPedido) > 0.01) {
        responder('erro', 'Valor do pagamento diferente do pedido.');
    }

    if (($pagamento['currency_id'] ?? '') !== 'BRL') {
        responder('erro', 'Moeda do pagamento inválida.');
    }

    /*
    |--------------------------------------------------------------------------
    | AGUARDA A APROVAÇÃO
    |--------------------------------------------------------------------------
    */

    if (($pagamento['status'] ?? '') !== 'approved') {

        $statusMP = $pagamento['status'] ?? 'pending';

        responder(
            'pendente',
            'Pagamento ainda não aprovado. Status: ' . $statusMP
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PAGAMENTO APROVADO: BAIXA DO ESTOQUE
    |--------------------------------------------------------------------------
    */

    $conn->beginTransaction();

    $stmt = $conn->prepare("
        SELECT estoque_baixado
        FROM pedidos
        WHERE id_pedidos = :id
        FOR UPDATE
    ");

    $stmt->execute([':id' => $id_pedido]);

    $pedidoBloqueado = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pedidoBloqueado) {
        throw new Exception('Pedido não encontrado durante a baixa.');
    }

    if ((int) $pedidoBloqueado['estoque_baixado'] === 1) {
        $conn->commit();
        responder('pago', 'Estoque já havia sido atualizado.');
    }

    /*
    |--------------------------------------------------------------------------
    | AGRUPA OS PRODUTOS DO PEDIDO
    |--------------------------------------------------------------------------
    */

    $stmt = $conn->prepare("
        SELECT
            ID_produto,
            SUM(Quantidade) AS quantidade_total
        FROM itens_pedidos
        WHERE ID_pedido = :id
        GROUP BY ID_produto
    ");

    $stmt->execute([':id' => $id_pedido]);

    $itens = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($itens)) {
        throw new Exception('O pedido não possui itens.');
    }

    /*
    |--------------------------------------------------------------------------
    | DIMINUI O ESTOQUE USANDO O MÉTODO CRUD DA CLASSE PRODUTO
    |--------------------------------------------------------------------------
    */

    $produtoService = new Produto($conn);

    foreach ($itens as $item) {

        $idProduto = (int) $item['ID_produto'];
        $quantidade = (int) $item['quantidade_total'];

        if ($idProduto <= 0 || $quantidade <= 0) {
            throw new Exception('Item do pedido inválido.');
        }

        if (!$produtoService->deduzirEstoque($idProduto, $quantidade)) {
            throw new Exception(
                'Estoque insuficiente ou erro ao atualizar produto: ' . $idProduto
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | REGISTRA QUE O ESTOQUE JÁ FOI BAIXADO
    |--------------------------------------------------------------------------
    */

    $stmt = $conn->prepare("
        UPDATE pedidos
        SET
            status_pagamento = 'aprovado',
            status_pedido = 'Pago',
            estoque_baixado = 1
        WHERE id_pedidos = :id
    ");

    $stmt->execute([':id' => $id_pedido]);

    $conn->commit();

    /*
    |--------------------------------------------------------------------------
    | LIMPA OS DADOS DO CARRINHO E DA COMPRA DIRETA
    |--------------------------------------------------------------------------
    */

    unset($_SESSION['id_pedido_atual']);
    unset($_SESSION['id_pedido_atual_contexto']);
    unset($_SESSION['id_pedido_direto_atual']);
    unset($_SESSION['id_pedido_direto_atual_contexto']);
    unset($_SESSION['hash_carrinho']);
    unset($_SESSION['carrinho']);

    responder('pago', 'Pagamento aprovado e estoque atualizado.');

} catch (Throwable $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log('Erro ao processar pagamento: ' . $e->getMessage());
    responder('erro', 'Erro ao processar pagamento: ' . $e->getMessage());
}
