<?php
// index.php
require_once 'config/conexao.php';
require_once 'config/verifica_login.php';

$hoje = date('Y-m-d');
$trinta_dias_atras = date('Y-m-d', strtotime('-30 days'));

$data_inicio = $_GET['data_inicio'] ?? $trinta_dias_atras;
$data_fim = $_GET['data_fim'] ?? $hoje;
$erro = '';
$registros = [];

// Validação do limite de 1 mês (31 dias)
if ($data_inicio && $data_fim) {
    $dt1 = new DateTime($data_inicio);
    $dt2 = new DateTime($data_fim);
    
    if ($dt1 > $dt2) {
        $erro = "A data inicial não pode ser maior que a data final.";
    } else {
        $diferenca = $dt1->diff($dt2)->days;
        if ($diferenca > 31) {
            $erro = "O intervalo máximo permitido para pesquisa é de 1 mês (31 dias).";
        }
    }
}

if (empty($erro)) {
    $sql = "SELECT os.*, f.nome AS nome_fornecedor 
            FROM m_ordens_servico os
            LEFT JOIN m_fornecedores f ON os.fornecedor_id = f.id
            WHERE os.data_solicitacao BETWEEN :inicio AND :fim
            ORDER BY os.data_solicitacao DESC, os.id DESC";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':inicio' => $data_inicio,
        ':fim' => $data_fim
    ]);
    $registros = $stmt->fetchAll();

    if (!empty($registros)) {
        $ids = array_column($registros, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        
        $sqlItens = "SELECT * FROM m_itens_manutencao WHERE ordem_servico_id IN ($placeholders) ORDER BY id ASC";
        $stmtItens = $pdo->prepare($sqlItens);
        $stmtItens->execute($ids);
        $todosItens = $stmtItens->fetchAll();

        $itensPorOs = [];
        foreach ($todosItens as $item) {
            $itensPorOs[$item['ordem_servico_id']][] = $item;
        }
        foreach ($registros as &$reg) {
            $reg['itens'] = $itensPorOs[$reg['id']] ?? [];
        }
        unset($reg);
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Controle de Manutenção</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f4f6f9; color: #333; }
        .container { max-width: 1400px; margin: auto; background: #fff; padding: 20px; border-radius: 6px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        h1 { margin-top: 0; font-size: 22px; color: #1e3a5f; }
        .barra-topo { display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 15px; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #ddd; }
        .form-filtro { display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap; }
        .campo { display: flex; flex-direction: column; }
        .campo label { font-size: 12px; font-weight: bold; margin-bottom: 4px; }
        .campo input { padding: 7px; border: 1px solid #ccc; border-radius: 4px; }
        .btn { padding: 8px 14px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; font-size: 13px; font-weight: bold; display: inline-block; }
        .btn-azul { background: #0056b3; color: #fff; }
        .btn-verde { background: #218838; color: #fff; }
        .btn-excel { background: #1d6f42; color: #fff; }
        .btn-editar { background: #e0a800; color: #000; padding: 5px 10px; margin-bottom: 4px; display: block; text-align: center; }
        .btn-imprimir { background: #5a6268; color: #fff; padding: 5px 10px; display: block; text-align: center; }
        .alerta { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 4px; margin-bottom: 15px; border: 1px solid #f5c6cb; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th, td { border: 1px solid #ccc; padding: 8px; vertical-align: top; text-align: left; }
        th { background-color: #1e3a5f; color: #fff; }
        tr:nth-child(even) { background-color: #f9f9f9; }
        .badge { padding: 3px 6px; border-radius: 3px; font-size: 11px; font-weight: bold; color: #fff; display: inline-block; }
        .cat-VEICULAR { background: #007bff; }
        .cat-PREDIAL { background: #6f42c1; }
        .cat-EQUIPAMENTO { background: #fd7e14; }
        .lista-itens { margin: 0; padding-left: 15px; }
        .lista-itens li { margin-bottom: 3px; }
        .total-os { font-weight: bold; color: #155724; margin-top: 6px; border-top: 1px dashed #ccc; padding-top: 4px; }
    </style>
</head>
<body>

<div class="container">
    <h1>Controle de Manutenção Predial, Veicular e Equipamentos</h1>

    <div class="barra-topo">
        <form method="GET" action="index.php" class="form-filtro" onsubmit="return validarPeriodo()">
            <div class="campo">
                <label for="data_inicio">Data Inicial:</label>
                <input type="date" id="data_inicio" name="data_inicio" value="<?= htmlspecialchars($data_inicio) ?>" required>
            </div>
            <div class="campo">
                <label for="data_fim">Data Final (Máx. 31 dias):</label>
                <input type="date" id="data_fim" name="data_fim" value="<?= htmlspecialchars($data_fim) ?>" required>
            </div>
            <button type="submit" class="btn btn-azul">Pesquisar</button>
        </form>

        <div>
            <a href="cadastro.php" class="btn btn-verde">+ Novo Cadastro</a>
            <a href="fornecedores.php" class="btn btn-azul">Fornecedores</a>
            <?php if (!empty($registros)): ?>
                <a href="exportar_excel.php?data_inicio=<?= urlencode($data_inicio) ?>&data_fim=<?= urlencode($data_fim) ?>" class="btn btn-excel">Exportar para Excel</a>
            <?php endif; ?>
            <a href="alterar_senha.php" class="btn" style="background:#6c757d; color:#fff;">Alterar Senha</a>
            <a href="logout.php" class="btn" style="background:#dc3545; color:#fff;">Sair</a>
        </div>
    </div>


    <?php if ($erro): ?>
        <div class="alerta"><?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>OS / Data</th>
                <th>Categoria</th>
                <th>Veículo / Local / Equipamento</th>
                <th>Serviço Solicitado e Responsáveis</th>
                <th>Itens, Peças e Custos</th>
                <th>Status / Prazos</th>
                <th style="width: 90px;">Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($registros)): ?>
                <tr>
                    <td colspan="7" style="text-align: center; padding: 20px;">Nenhum registro encontrado para o período selecionado.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($registros as $row): ?>
                    <?php $somaOs = 0; ?>
                    <tr>
                        <td>
                            <strong>OS:</strong> <?= htmlspecialchars($row['numero_os'] ?: $row['id']) ?><br>
                            <strong>Data:</strong> <?= date('d/m/Y', strtotime($row['data_solicitacao'])) ?>
                        </td>
                        <td>
                            <div class="badge cat-<?= htmlspecialchars($row['categoria']) ?>">
                                <?= htmlspecialchars($row['categoria']) ?>
                            </div>
                        </td>
                        <td>
                            <?php if ($row['categoria'] === 'VEICULAR'): ?>
                                <strong>Veículo:</strong> <?= htmlspecialchars($row['veiculo_modelo']) ?><br>
                                <strong>Placa:</strong> <?= htmlspecialchars($row['placa']) ?>
                            <?php elseif ($row['categoria'] === 'PREDIAL'): ?>
                                <strong>Local/Setor:</strong> <?= htmlspecialchars($row['local_setor']) ?>
                            <?php else: ?>
                                <strong>Equipamento:</strong> <?= htmlspecialchars($row['equipamento']) ?><br>
                                <strong>Setor:</strong> <?= htmlspecialchars($row['local_setor']) ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong>Serviço:</strong> <?= nl2br(htmlspecialchars($row['descricao_servico'])) ?><br>
                            <?php if ($row['solicitante']): ?><strong>Solicitante:</strong> <?= htmlspecialchars($row['solicitante']) ?> | <?php endif; ?>
                            <?php if ($row['procurar_por']): ?><strong>Procurar:</strong> <?= htmlspecialchars($row['procurar_por']) ?><br><?php endif; ?>
                            <?php if ($row['lider_setor']): ?><strong>Líder:</strong> <?= htmlspecialchars($row['lider_setor']) ?> | <?php endif; ?>
                            <?php if ($row['responsavel_tecnico']): ?><strong>Técnico/Mecânico:</strong> <?= htmlspecialchars($row['responsavel_tecnico']) ?><br><?php endif; ?>
                            <?php if ($row['tipo_mao_obra']): ?><strong>Mão de Obra:</strong> <?= htmlspecialchars($row['tipo_mao_obra']) ?><br><?php endif; ?>
                            <?php if ($row['nome_fornecedor']): ?><strong>Fornecedor:</strong> <?= htmlspecialchars($row['nome_fornecedor']) ?><br><?php endif; ?>
                            <?php if ($row['observacoes']): ?><strong>Obs:</strong> <?= htmlspecialchars($row['observacoes']) ?><?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($row['itens'])): ?>
                                <ul class="lista-itens">
                                    <?php foreach ($row['itens'] as $item): ?>
                                        <?php $somaOs += (float)$item['valor_total']; ?>
                                        <li>
                                            <?= htmlspecialchars($item['descricao']) ?> 
                                            (<?= number_format($item['quantidade'], 2, ',', '.') ?>x R$ <?= number_format($item['valor_unitario'], 2, ',', '.') ?>) = 
                                            <strong>R$ <?= number_format($item['valor_total'], 2, ',', '.') ?></strong>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                <div class="total-os">Total Geral: R$ <?= number_format($somaOs, 2, ',', '.') ?></div>
                            <?php else: ?>
                                <em>Sem itens/custos lançados</em>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong>Status:</strong> <?= htmlspecialchars($row['status']) ?><br>
                            <?php if ($row['data_inicio']): ?><strong>Início:</strong> <?= date('d/m/Y H:i', strtotime($row['data_inicio'])) ?><br><?php endif; ?>
                            <?php if ($row['data_final']): ?><strong>Fim:</strong> <?= date('d/m/Y H:i', strtotime($row['data_final'])) ?><br><?php endif; ?>
                            <?php if ($row['prazo']): ?><strong>Prazo:</strong> <?= date('d/m/Y', strtotime($row['prazo'])) ?><br><?php endif; ?>
                            <?php if ($row['data_conclusao']): ?><strong>Concluído:</strong> <?= date('d/m/Y', strtotime($row['data_conclusao'])) ?><?php endif; ?>
                        </td>
                        <td>
                            <a href="editar.php?id=<?= $row['id'] ?>" class="btn btn-editar">Alterar</a>
                            <a href="imprimir.php?id=<?= $row['id'] ?>" target="_blank" class="btn btn-imprimir">Imprimir</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
function validarPeriodo() {
    const inicio = new Date(document.getElementById('data_inicio').value);
    const fim = new Date(document.getElementById('data_fim').value);
    if (inicio > fim) {
        alert("A data inicial não pode ser maior que a data final.");
        return false;
    }
    const diffDias = Math.ceil((fim - inicio) / (1000 * 60 * 60 * 24));
    if (diffDias > 31) {
        alert("A pesquisa é limitada a no máximo 1 mês (31 dias).");
        return false;
    }
    return true;
}
</script>

</body>
</html>
