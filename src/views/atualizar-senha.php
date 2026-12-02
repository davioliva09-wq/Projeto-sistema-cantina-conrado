<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . "/../routes/conexao.php";
require_once __DIR__ . "/../models/Recuperacao.php";

$token = $_POST["token"] ?? '';
$password = $_POST["password"] ?? '';

if (empty($token) || empty($password)) {
    die("Um dos campos está vazio");
}

$troca = new Recuperacao($conn);
$sucesso = $troca->atualizarSenha($token, $password);

$mensagem = $sucesso ? "Senha atualizada com sucesso!" : "Erro ao atualizar a senha.";
$corStatus = $sucesso ? "#4eae7b" : "#e74c3c";
$destino = $sucesso ? "login.php" : "javascript:history.back()";
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php if ($sucesso): ?>
        <!-- Redireciona para login.php após 3 segundos -->
        <meta http-equiv="refresh" content="3;url=login.php">
    <?php endif; ?>
    <title>Atualização de Senha</title>
    <style>
        @import url('https://googleapis.com');

        body {
            background-color: #070442;
            color: #ffffff;
            margin: 0;
            font-family: "Fredoka", sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            box-sizing: border-box;
        }

        main {
            width: 100%;
            max-width: 420px;
            background-color: #040227;
            padding: 35px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.4);
            border: 1px solid #0a056b;
            text-align: center;
        }

        h2 {
            font-family: "Rammetto One", sans-serif;
            color: <?= $corStatus ?>;
            font-size: 20px;
            margin: 0 0 15px 0;
        }

        p {
            font-size: 16px;
            color: #cccccc;
            margin: 0 0 25px 0;
        }

        a {
            display: inline-block;
            background-color: #ffa805;
            color: #040227;
            text-decoration: none;
            padding: 12px 24px;
            font-size: 15px;
            font-weight: bold;
            font-family: "Rammetto One", sans-serif;
            border-radius: 6px;
            transition: background 0.2s, transform 0.1s;
        }

        a:hover {
            background-color: #e09304;
            transform: scale(1.02);
        }
    </style>
</head>
<body>
    <main>
        <h2><?= $mensagem ?></h2>
        <?php if ($sucesso): ?>
            <p>Você será redirecionado para o login em 3 segundos...</p>
            <a href="login.php">Ir para o Login agora</a>
        <?php else: ?>
            <p>Não foi possível concluir a alteração. Tente novamente.</p>
            <a href="javascript:history.back()">Voltar</a>
        <?php endif; ?>
    </main>
</body>
</html>
