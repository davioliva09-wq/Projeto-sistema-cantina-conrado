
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

    // =========================================================
    // DADOS DO DASHBOARD
    // =========================================================

    public function obterDadosDashboard()
    {
        // 1. Pedidos pendentes hoje

        $sql = "SELECT COUNT(*)
                FROM pedidos
                WHERE data_pedido >= CURDATE()
                  AND data_pedido < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
                  AND status_pagamento = 'aprovado'
                  AND status_pedido IN ('novo', 'em preparo', 'pronto')";

        $pendentes = (int) $this->db->query($sql)->fetchColumn();

        // 2. Pedidos concluídos hoje

        $sql = "SELECT COUNT(*)
                FROM pedidos
                WHERE data_pedido >= CURDATE()
                  AND data_pedido < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
                  AND status_pedido = 'entregue'
                  AND status_pagamento = 'aprovado'";

        $concluidos = (int) $this->db->query($sql)->fetchColumn();

        // 3. Faturamento do dia

        $sql = "SELECT COALESCE(SUM(valor_total), 0)
                FROM pedidos
                WHERE data_pedido >= CURDATE()
                  AND data_pedido < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
                  AND status_pagamento = 'aprovado'";

        $faturamento = (float) $this->db->query($sql)->fetchColumn();

        // 4. Produtos com estoque baixo

        $sql = "SELECT COUNT(*)
                FROM produtos
                WHERE estoque <= 5";

        $estoqueBaixo = (int) $this->db->query($sql)->fetchColumn();

        // 5. Pedidos recentes

        $sql = "SELECT
                    p.id_pedidos,
                    p.data_pedido,
                    p.status_pedido,
                    COALESCE(
                        u.nome_completo,
                        CONCAT('Cliente #', p.id_login)
                    ) AS nome_cliente,
                    GROUP_CONCAT(
                        CONCAT(ip.Quantidade, 'x ', pr.nome)
                        SEPARATOR ', '
                    ) AS resumo_itens
                FROM pedidos p
                LEFT JOIN usuarios u
                    ON p.id_login = u.id_usuario
                LEFT JOIN itens_pedidos ip
                    ON p.id_pedidos = ip.ID_pedido
                LEFT JOIN produtos pr
                    ON ip.ID_produto = pr.id_produto
                WHERE p.status_pagamento = 'aprovado'
                GROUP BY
                    p.id_pedidos,
                    p.data_pedido,
                    p.status_pedido,
                    u.nome_completo,
                    p.id_login
                ORDER BY p.data_pedido DESC
                LIMIT 5";

        $recentes = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        // 6. Vendas por categoria

        $categorias = [
            'Salgados' => 0,
            'Bebidas' => 0,
            'Doces' => 0
        ];

        $sql = "SELECT
                    TRIM(pr.categoria) AS categoria,
                    SUM(ip.Quantidade) AS qtd_vendida
                FROM itens_pedidos ip
                INNER JOIN pedidos p
                    ON ip.ID_pedido = p.id_pedidos
                INNER JOIN produtos pr
                    ON ip.ID_produto = pr.id_produto
                WHERE p.status_pagamento = 'aprovado'
                GROUP BY TRIM(pr.categoria)";

        $rowsCat = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        $totalItens = 0;

        foreach ($rowsCat as $r) {
            $totalItens += (int) $r['qtd_vendida'];
        }

        if ($totalItens > 0) {
            foreach ($rowsCat as $r) {

                $nome = mb_strtolower(
                    trim($r['categoria'] ?? ''),
                    'UTF-8'
                );

                foreach ($categorias as $nomeCat => $valor) {

                    if ($nome === mb_strtolower($nomeCat, 'UTF-8')) {

                        $categorias[$nomeCat] = round(
                            ((int) $r['qtd_vendida'] / $totalItens) * 100
                        );
                    }
                }
            }
        }

        return [
            'pendentes' => $pendentes,
            'concluidos' => $concluidos,
            'faturamento' => $faturamento,
            'estoque_baixo' => $estoqueBaixo,
            'recentes' => $recentes,
            'categorias' => $categorias
        ];
    }
}
