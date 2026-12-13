<?php
// login.php
session_start();
require_once 'config/conexao.php';

// Se já estiver logado, vai direto para a index
if (isset($_SESSION['autorizado']) && $_SESSION['autorizado'] === true) {
    header("Location: index.php");
    exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $senha = trim($_POST['senha'] ?? '');

    if (empty($usuario) || empty($senha)) {
        $erro = "Informe o usuário e a senha.";
    } else {
        $stmt = $pdo->prepare("SELECT id, usuario, senha, nome FROM m_usuarios WHERE usuario = :usuario LIMIT 1");
        $stmt->execute([':usuario' => $usuario]);
        $user = $stmt->fetch();

        // Comparação direta da senha em texto simples
        if ($user && $senha === $user['senha']) {
            $_SESSION['autorizado'] = true;
            $_SESSION['usuario_id'] = $user['id'];
            $_SESSION['usuario_nome'] = $user['nome'] ?: $user['usuario'];
            
            header("Location: index.php");
            exit;
        } else {
            $erro = "Usuário ou senha inválidos.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Acesso ao Sistema - Semio</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f6f9; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-box { background: #fff; padding: 30px; border-radius: 6px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); width: 100%; max-width: 340px; }
        .login-box h2 { margin-top: 0; color: #1e3a5f; text-align: center; font-size: 20px; }
        .campo { margin-bottom: 15px; display: flex; flex-direction: column; }
        .campo label { font-size: 13px; font-weight: bold; margin-bottom: 5px; color: #333; }
        .campo input { padding: 9px; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; }
        .btn-entrar { width: 100%; padding: 10px; background: #1e3a5f; color: #fff; border: none; border-radius: 4px; font-size: 14px; font-weight: bold; cursor: pointer; }
        .btn-entrar:hover { background: #152b47; }
        .alerta { background: #f8d7da; color: #721c24; padding: 8px; border-radius: 4px; margin-bottom: 15px; font-size: 13px; text-align: center; border: 1px solid #f5c6cb; }
    </style>
</head>
<body>

<div class="login-box">
    <h2>Controle de Manutenção</h2>
    
    <?php if ($erro): ?>
        <div class="alerta"><?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <div class="campo">
            <label for="usuario">Usuário</label>
            <input type="text" id="usuario" name="usuario" required autofocus>
        </div>
        <div class="campo">
            <label for="senha">Senha</label>
            <input type="password" id="senha" name="senha" required>
        </div>
        <button type="submit" class="btn-entrar">Entrar</button>
    </form>
</div>

</body>
</html>
