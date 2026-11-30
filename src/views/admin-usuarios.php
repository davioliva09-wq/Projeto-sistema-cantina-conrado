<?php 
ini_set('display_errors', 1); 
ini_set('display_startup_errors', 1); 
error_reporting(E_ALL); 

require_once '../routes/conexao.php'; 
// Lembre-se de conferir se o nome do arquivo na pasta models é usuario.php ou usuarios.php
require_once '../models/usuario.php'; 

$usuarioService = new UsuarioComum($conn); 
$termoPesquisa = isset($_GET['campo-busca']) ? trim($_GET['campo-busca']) : ''; 
$usuarios = $usuarioService->buscaUsuario($termoPesquisa); 
?>
<!DOCTYPE html> 
<html lang="pt-br"> 
<head> 
    <meta charset="UTF-8"> 
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> 
    <title>Usuários Cadastrados - Cantina Conrado</title> 
    <link rel="stylesheet" href="css/style.css"> 
</head> 
<body> 
    <?php include 'admin-header.php'; ?> 
    <div id="wrapper"> 
        <aside id="sidebar"> 
            <a href="javascript:void(0)" class="fechar-sidebar" onclick="alternarSidebar()">×</a>
            <nav> 
                <a href="admin-dashboard.php">Dashboard</a> 
                <a href="admin-pedidos.php">Pedidos</a> 
                <a href="admin-estoque.php">Estoque</a> 
                <a href="admin-relatorio.php">Relatórios</a> 
                <a href="admin-usuarios.php" class="ativo">Usuários</a> 
            </nav> 
        </aside> 
        
        <div class="conteudo-usuarios"> 
            <h1 style="color: var(--azul-marinho);">Usuários</h1> 
            <div class="barra-de-pesquisa"> 
                <form action="" method="get"> 
                    <input type="text" class="campo-busca" id="campo-busca" name="campo-busca" value="<?php echo htmlspecialchars($termoPesquisa); ?>" placeholder="Pesquisar usuário..."> 
                    <button type="submit">Enviar</button> 
                </form> 
            </div> 
            
            <table class="tabela"> 
                <thead> 
                    <tr> 
                        <th>ID</th> 
                        <th>Nome completo</th> 
                        <th>E-mail</th> 
                        <th>Telefone</th> 
                        <th>Status</th> 
                    </tr> 
                </thead> 
                <tbody> 
                    <?php if (empty($usuarios)): ?> 
                        <tr>
                            <td colspan="5" style="text-align: center;">Nenhum estudante encontrado no momento!</td>
                        </tr>
                    <?php else: ?> 
                        <?php foreach ($usuarios as $user): ?> 
                            <tr> 
                                <td><?php echo htmlspecialchars($user['id_usuario'] ?? ''); ?></td> 
                                <td><?php echo htmlspecialchars($user['nome_completo'] ?? ''); ?></td> 
                                <td><?php echo htmlspecialchars($user['email'] ?? ''); ?></td> 
                                <td><?php echo htmlspecialchars($user['telefone'] ?? ''); ?></td> 
                                <td><?php echo htmlspecialchars($user['status'] ?? ($user['cargo'] ?? 'Ativo')); ?></td> 
                            </tr> 
                        <?php endforeach; ?> 
                    <?php endif; ?> 
                </tbody> 
            </table> 
        </div> 
    </div> 
</body> 
</html>
