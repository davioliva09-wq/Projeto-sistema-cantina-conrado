<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$token = $_GET["token"] ?? "";

   
require_once __DIR__ . "/../routes/conexao.php";
require_once __DIR__ . "/../models/Recuperacao.php";



$tok = new Recuperacao($conn);
$tok->veriToken();

if(!$tok){
    die("ink inválido ou expirado.");
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Redefinir Senha</title>
    <style>
     body {
    background-color: #070442;
    color: #ffffff;
    margin: 0;
    font-family: "Fredoka", sans-serif;
    min-height: 100vh;
    display: flex;
    flex-direction: column; /* Coloca o título acima do formulário */
    align-items: center;
    justify-content: center;
    padding: 20px;
    box-sizing: border-box;
}

h2 {
    font-family: "Rammetto One", sans-serif;
    color: #ffa805;
    font-size: 24px;
    margin: 0 0 20px 0;
    text-align: center;
}

form {
    width: 100%;
    max-width: 420px;
    background-color: #040227;
    padding: 35px;
    border-radius: 8px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.4);
    border: 1px solid #0a056b;
    display: flex;
    flex-direction: column;
    gap: 15px;
    box-sizing: border-box;
}

label {
    font-weight: 600;
    color: #ffa805;
    margin-bottom: -8px;
    font-size: 16px;
}

input[type="password"] {
    width: 100%;
    padding: 12px;
    border: 1px solid #ffa805;
    border-radius: 4px;
    background-color: #ffffff;
    color: #333333;
    font-size: 16px;
    box-sizing: border-box;
    outline: none;
    transition: box-shadow 0.2s;
}

input[type="password"]:focus {
    box-shadow: 0 0 0 3px rgba(255, 168, 5, 0.3);
}

button[type="submit"] {
    background-color: #ffa805;
    color: #040227;
    border: none;
    padding: 14px 20px;
    font-size: 16px;
    font-weight: bold;
    font-family: "Rammetto One", sans-serif;
    border-radius: 6px;
    cursor: pointer;
    transition: background 0.2s, transform 0.1s;
    margin-top: 10px;
}

button[type="submit"]:hover {
    background-color: #e09304;
    transform: scale(1.02);
}

    </style>
</head>
<body>
    <h2>Digite sua nova senha</h2>
    <form action="atualizar-senha.php" method="POST">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
        <label for="password">Nova Senha:</label>
        <input type="password" id="password" name="password" required>
        <button type="submit">Alterar Senha</button>
    </form>
</body>
</html>