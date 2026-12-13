<?php
// config/conexao.php

function carregarEnv($caminho) {
    if (!file_exists($caminho)) {
        die("Erro: Arquivo .env não encontrado na raiz do projeto.");
    }
    $linhas = file($caminho, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($linhas as $linha) {
        if (strpos(trim($linha), '#') === 0) continue;
        list($nome, $valor) = explode('=', $linha, 2);
        $_ENV[trim($nome)] = trim($valor);
    }
}

carregarEnv(__DIR__ . '/../.env');

try {
    $dsn = "pgsql:host=" . $_ENV['DB_HOST'] . ";port=" . $_ENV['DB_PORT'] . ";dbname=" . $_ENV['DB_NAME'];
    $pdo = new PDO($dsn, $_ENV['DB_USER'], $_ENV['DB_PASS'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    error_log("Erro de conexão DB: " . $e->getMessage());
    die("Falha ao conectar com o banco de dados.");
}
