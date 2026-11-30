
<?php

class Pedidos
{
    private PDO $db;

    public function __construct(PDO $conexao)
    {
        $this->db = $conexao;
    }

    // =========================================================
    // LISTAR TODOS OS PEDIDOS
    // =========================================================

    public function listarPedidos()
    {
        $sql = "SELECT *
                FROM pedidos
                ORDER BY data_pedido DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // =========================================================
    // BUSCAR PEDIDO PELO ID
    // =========================================================

    public function buscarPedido($idPedido)
    {
        $sql = "SELECT *
                FROM pedidos
                WHERE id_pedidos = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $idPedido, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // =========================================================
    // ATUALIZAR STATUS DO PEDIDO
    // =========================================================

    public function atualizarStatus($idPedido, $novoStatus)
    {
        $statusPermitidos = [
            'novo',
            'em preparo',
            'pronto',
            'entregue',
            'cancelado'
        ];

        if (!in_array($novoStatus, $statusPermitidos, true)) {
            return false;
        }

        $sql = "UPDATE pedidos
                SET status_pedido = :status
                WHERE id_pedidos = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':status' => $novoStatus,
            ':id' => $idPedido
        ]);
    }

    // =========================================================
    // LISTAR PEDIDOS POR STATUS
    // =========================================================

    public function listarPorStatus($status)
    {
        $sql = "SELECT *
                FROM pedidos
                WHERE status_pedido = :status
                ORDER BY data_pedido DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':status', $status);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // =========================================================
    // LISTAR ITENS DE UM PEDIDO
    // =========================================================

    public function listarItensPedido($idPedido)
    {
        $sql = "SELECT
                    ip.ID_item,
                    ip.ID_pedido,
                    ip.ID_produto,
                    ip.Quantidade,
                    ip.Preco_Unit,
                    ip.Subtotal,
                    p.nome AS nome_produto
                FROM itens_pedidos ip
                INNER JOIN produtos p
                    ON p.id_produto = ip.ID_produto
                WHERE ip.ID_pedido = :id
                ORDER BY ip.ID_item ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $idPedido, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // =========================================================
    // OBTER RESUMO DAS VENDAS
    // =========================================================

    public function obterResumoVendas($dataInicio, $dataFim)
    {
        $sql = "SELECT
                    COUNT(*) AS total_pedidos,
                    COALESCE(SUM(valor_total), 0) AS total_vendido,
                    COALESCE((
                        SELECT SUM(ip.Quantidade)
                        FROM itens_pedidos ip
                        INNER JOIN pedidos p2
                            ON p2.id_pedidos = ip.ID_pedido
                        WHERE p2.status_pagamento = 'aprovado'
                          AND p2.data_pedido >= :inicio_itens
                          AND p2.data_pedido < DATE_ADD(
                              :fim_itens, INTERVAL 1 DAY
                          )
                    ), 0) AS total_itens
                FROM pedidos
                WHERE status_pagamento = 'aprovado'
                  AND data_pedido >= :inicio
                  AND data_pedido < DATE_ADD(
                      :fim, INTERVAL 1 DAY
                  )";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':inicio' => $dataInicio,
            ':fim' => $dataFim,
            ':inicio_itens' => $dataInicio,
            ':fim_itens' => $dataFim
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // =========================================================
    // OBTER PRODUTOS MAIS VENDIDOS
    // =========================================================

    public function obterProdutosMaisVendidos($dataInicio, $dataFim)
    {
        $sql = "SELECT
                    pr.id_produto,
                    pr.nome AS nome_produto,
                    SUM(ip.Quantidade) AS qtd_vendida,
                    SUM(ip.Subtotal) AS total_vendido
                FROM itens_pedidos ip
                INNER JOIN pedidos p
                    ON p.id_pedidos = ip.ID_pedido
                INNER JOIN produtos pr
                    ON pr.id_produto = ip.ID_produto
                WHERE p.status_pagamento = 'aprovado'
                  AND p.data_pedido >= :inicio
                  AND p.data_pedido < DATE_ADD(
                      :fim, INTERVAL 1 DAY
                  )
                GROUP BY pr.id_produto, pr.nome
                ORDER BY qtd_vendida DESC
                LIMIT 5";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':inicio' => $dataInicio,
            ':fim' => $dataFim
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
