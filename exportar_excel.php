<?php
// exportar_excel.php
require_once 'config/conexao.php';
require_once 'config/verifica_login.php';

$data_inicio = $_GET['data_inicio'] ?? '';
$data_fim = $_GET['data_fim'] ?? '';

if (!$data_inicio || !$data_fim) {
    die("Período inválido para exportação.");
}

$dt1 = new DateTime($data_inicio);
$dt2 = new DateTime($data_fim);

if ($dt1 > $dt2 || $dt1->diff($dt2)->days > 31) {
    die("O intervalo de exportação não pode ultrapassar 31 dias.");
}

$sql = "SELECT os.*, f.nome AS nome_fornecedor,
               i.tipo_item, i.descricao AS item_descricao, i.quantidade, i.valor_unitario, i.valor_total
        FROM m_ordens_servico os
        LEFT JOIN m_fornecedores f ON os.fornecedor_id = f.id
        LEFT JOIN m_itens_manutencao i ON os.id = i.ordem_servico_id
        WHERE os.data_solicitacao BETWEEN :inicio AND :fim
        ORDER BY os.data_solicitacao DESC, os.id DESC, i.id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':inicio' => $data_inicio,
    ':fim' => $data_fim
]);
$linhas = $stmt->fetchAll();

$nomeArquivo = "manutencoes_{$data_inicio}_a_{$data_fim}.xls";
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$nomeArquivo\"");
header("Pragma: no-cache");
header("Expires: 0");

echo "\xEF\xBB\xBF";
?>

<table border="1">
    <thead>
        <tr style="background-color: #1e3a5f; color: #ffffff; font-weight: bold;">
            <th>OS</th>
            <th>Data Solicitação</th>
            <th>Categoria</th>
            <th>Veículo / Equipamento</th>
            <th>Placa</th>
            <th>Local / Setor</th>
            <th>Solicitante</th>
            <th>Procurar Por</th>
            <th>Líder Setor</th>
            <th>Técnico / Mecânico</th>
            <th>Tipo Mão de Obra</th>
            <th>Fornecedor</th>
            <th>Descrição do Serviço</th>
            <th>Status</th>
            <th>Início</th>
            <th>Final</th>
            <th>Prazo</th>
            <th>Conclusão</th>
            <th>Tipo Item</th>
            <th>Item / Peça / Serviço</th>
            <th>Qtd</th>
            <th>Valor Unitário (R$)</th>
            <th>Valor Total Item (R$)</th>
            <th>Observações</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($linhas as $l): ?>
            <tr>
                <td><?= htmlspecialchars($l['numero_os'] ?: $l['id']) ?></td>
                <td><?= date('d/m/Y', strtotime($l['data_solicitacao'])) ?></td>
                <td><?= htmlspecialchars($l['categoria']) ?></td>
                <td><?= htmlspecialchars($l['veiculo_modelo'] ?: $l['equipamento']) ?></td>
                <td><?= htmlspecialchars($l['placa']) ?></td>
                <td><?= htmlspecialchars($l['local_setor']) ?></td>
                <td><?= htmlspecialchars($l['solicitante']) ?></td>
                <td><?= htmlspecialchars($l['procurar_por']) ?></td>
                <td><?= htmlspecialchars($l['lider_setor']) ?></td>
                <td><?= htmlspecialchars($l['responsavel_tecnico']) ?></td>
                <td><?= htmlspecialchars($l['tipo_mao_obra']) ?></td>
                <td><?= htmlspecialchars($l['nome_fornecedor'] ?? '') ?></td>
                <td><?= htmlspecialchars($l['descricao_servico']) ?></td>
                <td><?= htmlspecialchars($l['status']) ?></td>
                <td><?= $l['data_inicio'] ? date('d/m/Y H:i', strtotime($l['data_inicio'])) : '' ?></td>
                <td><?= $l['data_final'] ? date('d/m/Y H:i', strtotime($l['data_final'])) : '' ?></td>
                <td><?= $l['prazo'] ? date('d/m/Y', strtotime($l['prazo'])) : '' ?></td>
                <td><?= $l['data_conclusao'] ? date('d/m/Y', strtotime($l['data_conclusao'])) : '' ?></td>
                <td><?= ($l['tipo_item'] ?? '') === 'MAO_DE_OBRA' ? 'Mão de Obra' : (($l['tipo_item'] ?? '') ? 'Peça / Material' : '') ?></td>
                <td><?= htmlspecialchars($l['item_descricao'] ?? '') ?></td>
                <td><?= $l['quantidade'] !== null ? number_format($l['quantidade'], 2, ',', '.') : '' ?></td>
                <td><?= $l['valor_unitario'] !== null ? number_format($l['valor_unitario'], 2, ',', '.') : '' ?></td>
                <td><?= $l['valor_total'] !== null ? number_format($l['valor_total'], 2, ',', '.') : '' ?></td>
                <td><?= htmlspecialchars($l['observacoes'] ?? '') ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
