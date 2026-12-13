<?php
// alterar_senha.php
require_once 'config/conexao.php';
require_once 'config/verifica_login.php';

$mensagem = '';
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $senha_atual = trim($_POST['senha_atual'] ?? '');
    $nova_senha = trim($_POST['nova_senha'] ?? '');
    $confirmar_senha = trim($_POST['confirmar_senha'] ?? '');
    $usuario_id = (int)($_SESSION['usuario_id'] ?? 0);

    if (empty($senha_atual) || empty($nova_senha) || empty($confirmar_senha)) {
        $erro = "Preencha todos os campos.";
    } elseif ($nova_senha !== $confirmar_senha) {
        $erro = "A nova senha e a confirmação não coincidem.";
    } else {
        $stmt = $pdo->prepare("SELECT senha FROM m_usuarios WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $usuario_id]);
        $user = $stmt->fetch();

        if (!$user || $senha_atual !== $user['senha']) {
            $erro = "A senha atual digitada está incorreta.";
        } else {
            $stmtUp = $pdo->prepare("UPDATE m_usuarios SET senha = :nova_senha WHERE id = :id");
            $stmtUp->execute([
                ':nova_senha' => $nova_senha,
                ':id' => $usuario_id
            ]);
            $mensagem = "Senha alterada com sucesso!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Alterar Senha - Controle de Manutenção</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f6f9; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; color: #333; }
        .box { background: #fff; padding: 30px; border-radius: 6px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); width: 100%; max-width: 380px; }
        .box h2 { margin-top: 0; color: #1e3a5f; text-align: center; font-size: 20px; border-bottom: 1px solid #eee; padding-bottom: 10px; }
        .info-user { text-align: center; font-size: 13px; color: #555; margin-bottom: 15px; }
        .campo { margin-bottom: 14px; display: flex; flex-direction: column; }
        .campo label { font-size: 13px; font-weight: bold; margin-bottom: 5px; }
        .campo input { padding: 9px; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; }
        .btn { width: 100%; padding: 10px; border: none; border-radius: 4px; font-size: 14px; font-weight: bold; cursor: pointer; text-decoration: none; display: block; text-align: center; box-sizing: border-box; }
        .btn-verde { background: #218838; color: #fff; margin-bottom: 10px; }
        .btn-cinza { background: #6c757d; color: #fff; }
        .sucesso { background: #d4edda; color: #155724; padding: 10px; border-radius: 4px; margin-bottom: 15px; font-size: 13px; text-align: center; border: 1px solid #c3e6cb; }
        .alerta { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 4px; margin-bottom: 15px; font-size: 13px; text-align: center; border: 1px solid #f5c6cb; }
    </style>
</head>
<body>

<div class="box">
    <h2>Alterar Minha Senha</h2>
    <div class="info-user">Usuário conectado: <strong><?= htmlspecialchars($_SESSION['usuario_nome'] ?? '') ?></strong></div>

    <?php if ($mensagem): ?>
        <div class="sucesso"><?= htmlspecialchars($mensagem) ?></div>
    <?php endif; ?>

    <?php if ($erro): ?>
        <div class="alerta"><?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <form method="POST" action="alterar_senha.php">
        <div class="campo">
            <label for="senha_atual">Senha Atual</label>
            <input type="password" id="senha_atual" name="senha_atual" required autofocus>
        </div>
        <div class="campo">
            <label for="nova_senha">Nova Senha</label>
            <input type="password" id="nova_senha" name="nova_senha" required>
        </div>
        <div class="campo">
            <label for="confirmar_senha">Confirmar Nova Senha</label>
            <input type="password" id="confirmar_senha" name="confirmar_senha" required>
        </div>
        <button type="submit" class="btn btn-verde">Salvar Nova Senha</button>
        <a href="index.php" class="btn btn-cinza">Voltar para Início</a>
    </form>
</div>

</body>
</html>
