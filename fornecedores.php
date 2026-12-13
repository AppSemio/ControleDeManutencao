<?php
// fornecedores.php
require_once 'config/conexao.php';
require_once 'config/verifica_login.php';

$mensagem = '';
$erro = '';
$editando = null;

// Carrega dados se clicar em "Editar"
if (isset($_GET['editar'])) {
    $idEdit = (int)$_GET['editar'];
    $stmt = $pdo->prepare("SELECT * FROM m_fornecedores WHERE id = :id");
    $stmt->execute([':id' => $idEdit]);
    $editando = $stmt->fetch();
}

// Processa o envio do formulário (Novo ou Atualização)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    $nome = trim($_POST['nome'] ?? '');
    $contato = trim($_POST['contato'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');
    $area_atuacao = trim($_POST['area_atuacao'] ?? '');
    $forma_pagamento = trim($_POST['forma_pagamento'] ?? '');
    $dados_pagamento = trim($_POST['dados_pagamento'] ?? '');

    if (empty($nome)) {
        $erro = "O nome do fornecedor ou prestador é obrigatório.";
    } else {
        try {
            if (!empty($id)) {
                $sql = "UPDATE m_fornecedores SET 
                        nome = :nome, contato = :contato, telefone = :telefone, 
                        endereco = :endereco, area_atuacao = :area_atuacao, 
                        forma_pagamento = :forma_pagamento, dados_pagamento = :dados_pagamento
                        WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':nome' => $nome, ':contato' => $contato, ':telefone' => $telefone,
                    ':endereco' => $endereco, ':area_atuacao' => $area_atuacao,
                    ':forma_pagamento' => $forma_pagamento, ':dados_pagamento' => $dados_pagamento,
                    ':id' => (int)$id
                ]);
                $mensagem = "Fornecedor atualizado com sucesso!";
                $editando = null;
            } else {
                $sql = "INSERT INTO m_fornecedores 
                        (nome, contato, telefone, endereco, area_atuacao, forma_pagamento, dados_pagamento)
                        VALUES (:nome, :contato, :telefone, :endereco, :area_atuacao, :forma_pagamento, :dados_pagamento)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':nome' => $nome, ':contato' => $contato, ':telefone' => $telefone,
                    ':endereco' => $endereco, ':area_atuacao' => $area_atuacao,
                    ':forma_pagamento' => $forma_pagamento, ':dados_pagamento' => $dados_pagamento
                ]);
                $mensagem = "Fornecedor cadastrado com sucesso!";
            }
        } catch (PDOException $e) {
            error_log("Erro ao salvar fornecedor: " . $e->getMessage());
            $erro = "Erro ao salvar os dados no banco.";
        }
    }
}

// Lista todos os fornecedores cadastrados
$fornecedores = $pdo->query("SELECT * FROM m_fornecedores ORDER BY nome ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Cadastro de Fornecedores</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f4f6f9; color: #333; }
        .container { max-width: 1200px; margin: auto; background: #fff; padding: 20px; border-radius: 6px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .topo { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #ddd; padding-bottom: 12px; margin-bottom: 20px; }
        h1 { margin: 0; font-size: 20px; color: #1e3a5f; }
        .grid-form { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 12px; margin-bottom: 15px; }
        .campo { display: flex; flex-direction: column; }
        .campo label { font-size: 12px; font-weight: bold; margin-bottom: 4px; }
        .campo input, .campo select, .campo textarea { padding: 7px; border: 1px solid #ccc; border-radius: 4px; font-size: 13px; }
        .btn { padding: 8px 14px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; font-size: 13px; font-weight: bold; display: inline-block; }
        .btn-azul { background: #0056b3; color: #fff; }
        .btn-verde { background: #218838; color: #fff; }
        .btn-cinza { background: #6c757d; color: #fff; }
        .btn-editar { background: #e0a800; color: #000; padding: 4px 8px; font-size: 12px; }
        .sucesso { background: #d4edda; color: #155724; padding: 10px; border-radius: 4px; margin-bottom: 15px; border: 1px solid #c3e6cb; }
        .alerta { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 4px; margin-bottom: 15px; border: 1px solid #f5c6cb; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; vertical-align: top; }
        th { background-color: #1e3a5f; color: #fff; }
        tr:nth-child(even) { background-color: #f9f9f9; }
    </style>
</head>
<body>

<div class="container">
    <div class="topo">
        <h1><?= $editando ? 'Editar Fornecedor' : 'Cadastro de Fornecedores e Prestadores' ?></h1>
        <div>
            <a href="cadastro.php" class="btn btn-azul">Ir para Nova Ordem de Serviço</a>
            <a href="index.php" class="btn btn-cinza">Voltar para Início</a>
        </div>
    </div>

    <?php if ($mensagem): ?>
        <div class="sucesso"><?= htmlspecialchars($mensagem) ?></div>
    <?php endif; ?>
    <?php if ($erro): ?>
        <div class="alerta"><?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <form method="POST" action="fornecedores.php">
        <input type="hidden" name="id" value="<?= htmlspecialchars($editando['id'] ?? '') ?>">
        
        <div class="grid-form">
            <div class="campo">
                <label for="nome">Nome / Empresa *</label>
                <input type="text" id="nome" name="nome" value="<?= htmlspecialchars($editando['nome'] ?? '') ?>" required>
            </div>
            <div class="campo">
                <label for="contato">Pessoa de Contato</label>
                <input type="text" id="contato" name="contato" value="<?= htmlspecialchars($editando['contato'] ?? '') ?>">
            </div>
            <div class="campo">
                <label for="telefone">Telefone / WhatsApp</label>
                <input type="text" id="telefone" name="telefone" value="<?= htmlspecialchars($editando['telefone'] ?? '') ?>">
            </div>
            <div class="campo">
                <label for="area_atuacao">Área de Atuação</label>
                <input type="text" id="area_atuacao" name="area_atuacao" placeholder="Ex: Serralheria, Elétrica, Mecânica" value="<?= htmlspecialchars($editando['area_atuacao'] ?? '') ?>">
            </div>
        </div>

        <div class="grid-form">
            <div class="campo">
                <label for="endereco">Endereço</label>
                <input type="text" id="endereco" name="endereco" value="<?= htmlspecialchars($editando['endereco'] ?? '') ?>">
            </div>
            <div class="campo">
                <label for="forma_pagamento">Forma de Pagamento</label>
                <select id="forma_pagamento" name="forma_pagamento">
                    <?php $fp = $editando['forma_pagamento'] ?? ''; ?>
                    <option value="">Selecione...</option>
                    <option value="Pix" <?= $fp === 'Pix' ? 'selected' : '' ?>>Pix</option>
                    <option value="Transferência Bancária" <?= $fp === 'Transferência Bancária' ? 'selected' : '' ?>>Transferência Bancária</option>
                    <option value="Boleto" <?= $fp === 'Boleto' ? 'selected' : '' ?>>Boleto</option>
                    <option value="Dinheiro / Cartão" <?= $fp === 'Dinheiro / Cartão' ? 'selected' : '' ?>>Dinheiro / Cartão</option>
                </select>
            </div>
            <div class="campo">
                <label for="dados_pagamento">Dados de Pagamento (Chave Pix / Banco / Conta)</label>
                <input type="text" id="dados_pagamento" name="dados_pagamento" value="<?= htmlspecialchars($editando['dados_pagamento'] ?? '') ?>">
            </div>
        </div>

        <button type="submit" class="btn btn-verde"><?= $editando ? 'Salvar Alterações' : 'Cadastrar Fornecedor' ?></button>
        <?php if ($editando): ?>
            <a href="fornecedores.php" class="btn btn-cinza">Cancelar Edição</a>
        <?php endif; ?>
    </form>
    <table>
        <thead>
            <tr>
                <th>Nome</th>
                <th>Contato</th>
                <th>Telefone</th>
                <th>Endereço</th>
                <th>Área de Atuação</th>
                <th>Forma Pgto</th>
                <th>Dados de Pagamento</th>
                <th style="width: 70px;">Ação</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($fornecedores)): ?>
                <tr>
                    <td colspan="8" style="text-align: center; padding: 15px;">Nenhum fornecedor cadastrado ainda.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($fornecedores as $f): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($f['nome']) ?></strong></td>
                        <td><?= htmlspecialchars($f['contato']) ?></td>
                        <td><?= htmlspecialchars($f['telefone']) ?></td>
                        <td><?= htmlspecialchars($f['endereco']) ?></td>
                        <td><?= htmlspecialchars($f['area_atuacao']) ?></td>
                        <td><?= htmlspecialchars($f['forma_pagamento']) ?></td>
                        <td><?= htmlspecialchars($f['dados_pagamento']) ?></td>
                        <td>
                            <a href="fornecedores.php?editar=<?= $f['id'] ?>" class="btn btn-editar">Alterar</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>
