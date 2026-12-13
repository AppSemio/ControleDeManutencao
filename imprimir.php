<?php
// imprimir.php
require_once 'config/conexao.php';
require_once 'config/verifica_login.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    die("ID de ordem de serviço inválido.");
}

// Busca os dados completos da OS e do fornecedor vinculado
$sql = "SELECT os.*, 
               f.nome AS nome_fornecedor, 
               f.contato AS contato_fornecedor, 
               f.telefone AS telefone_fornecedor,
               f.forma_pagamento AS pgto_fornecedor,
               f.dados_pagamento AS dados_pgto_fornecedor
        FROM m_ordens_servico os
        LEFT JOIN m_fornecedores f ON os.fornecedor_id = f.id
        WHERE os.id = :id";

$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $id]);
$os = $stmt->fetch();

if (!$os) {
    die("Ordem de serviço não encontrada.");
}

// Busca os itens, peças e custos vinculados
$stmtItens = $pdo->prepare("SELECT * FROM m_itens_manutencao WHERE ordem_servico_id = :id ORDER BY id ASC");
$stmtItens->execute([':id' => $id]);
$itens = $stmtItens->fetchAll();

$totalGeral = 0;
foreach ($itens as $item) {
    $totalGeral += (float)$item['valor_total'];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Impressão OS #<?= htmlspecialchars($os['numero_os'] ?: $os['id']) ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; color: #000; background: #fff; font-size: 12px; }
        .barra-acoes { text-align: right; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px dashed #ccc; }
        .btn { padding: 8px 14px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; font-size: 13px; font-weight: bold; display: inline-block; }
        .btn-imprimir { background: #1e3a5f; color: #fff; }
        .btn-fechar { background: #6c757d; color: #fff; }
        
        .folha-os { max-width: 800px; margin: auto; border: 2px solid #000; padding: 15px; }
        .cabecalho { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 12px; }
        .cabecalho h1 { margin: 0; font-size: 18px; text-transform: uppercase; }
        .numero-box { border: 1px solid #000; padding: 6px 12px; text-align: center; font-size: 14px; font-weight: bold; background: #f2f2f2; }
        
        .secao-titulo { background: #e6e6e6; font-weight: bold; padding: 5px 8px; border: 1px solid #000; margin-top: 10px; text-transform: uppercase; font-size: 11px; }
        .tabela-dados { width: 100%; border-collapse: collapse; }
        .tabela-dados td { border: 1px solid #000; padding: 6px 8px; vertical-align: top; }
        .rotulo { font-weight: bold; font-size: 10px; text-transform: uppercase; color: #333; display: block; margin-bottom: 2px; }
        
        .tabela-itens { width: 100%; border-collapse: collapse; margin-top: -1px; }
        .tabela-itens th, .tabela-itens td { border: 1px solid #000; padding: 6px 8px; text-align: left; }
        .tabela-itens th { background: #f2f2f2; font-size: 11px; }
        .texto-direita { text-align: right; }
        .linha-total { font-weight: bold; font-size: 13px; background: #f2f2f2; }
        
        .assinaturas { display: flex; justify-content: space-between; margin-top: 45px; padding-top: 10px; }
        .bloco-assinatura { width: 42%; text-align: center; border-top: 1px solid #000; padding-top: 5px; font-size: 11px; }

        @media print {
            .barra-acoes { display: none; }
            body { margin: 0; }
            .folha-os { border: 2px solid #000; width: 100%; max-width: 100%; box-sizing: border-box; }
        }
    </style>
</head>
<body>

<div class="barra-acoes">
    <button type="button" onclick="window.print()" class="btn btn-imprimir">Imprimir / Salvar PDF</button>
    <button type="button" onclick="window.close()" class="btn btn-fechar">Fechar Aba</button>
</div>
<div class="folha-os">
    <div class="cabecalho">
        <div>
            <h1>Ordem de Serviço de Manutenção</h1>
            <div>Categoria: <strong><?= htmlspecialchars($os['categoria']) ?></strong> | Status: <strong><?= htmlspecialchars($os['status']) ?></strong></div>
        </div>
        <div class="numero-box">
            OS Nº <?= htmlspecialchars($os['numero_os'] ?: $os['id']) ?><br>
            <small>Data: <?= date('d/m/Y', strtotime($os['data_solicitacao'])) ?></small>
        </div>
    </div>

    <div class="secao-titulo">1. Identificação do Bem / Local</div>
    <table class="tabela-dados">
        <?php if ($os['categoria'] === 'VEICULAR'): ?>
            <tr>
                <td style="width: 60%;"><span class="rotulo">Veículo / Modelo</span><?= htmlspecialchars($os['veiculo_modelo'] ?: '-') ?></td>
                <td style="width: 40%;"><span class="rotulo">Placa</span><?= htmlspecialchars($os['placa'] ?: '-') ?></td>
            </tr>
        <?php elseif ($os['categoria'] === 'PREDIAL'): ?>
            <tr>
                <td><span class="rotulo">Local / Setor</span><?= htmlspecialchars($os['local_setor'] ?: '-') ?></td>
            </tr>
        <?php else: ?>
            <tr>
                <td style="width: 60%;"><span class="rotulo">Equipamento</span><?= htmlspecialchars($os['equipamento'] ?: '-') ?></td>
                <td style="width: 40%;"><span class="rotulo">Setor</span><?= htmlspecialchars($os['local_setor'] ?: '-') ?></td>
            </tr>
        <?php endif; ?>
    </table>

    <div class="secao-titulo">2. Responsáveis, Execução e Prazos</div>
    <table class="tabela-dados">
        <tr>
            <td style="width: 25%;"><span class="rotulo">Solicitante</span><?= htmlspecialchars($os['solicitante'] ?: '-') ?></td>
            <td style="width: 25%;"><span class="rotulo">Procurar Por</span><?= htmlspecialchars($os['procurar_por'] ?: '-') ?></td>
            <td style="width: 25%;"><span class="rotulo">Líder do Setor</span><?= htmlspecialchars($os['lider_setor'] ?: '-') ?></td>
            <td style="width: 25%;"><span class="rotulo">Técnico / Mecânico</span><?= htmlspecialchars($os['responsavel_tecnico'] ?: '-') ?></td>
        </tr>
        <tr>
            <td colspan="2"><span class="rotulo">Tipo de Mão de Obra</span><?= htmlspecialchars($os['tipo_mao_obra'] ?: '-') ?></td>
            <td colspan="2">
                <span class="rotulo">Fornecedor / Prestador</span>
                <?php if ($os['nome_fornecedor']): ?>
                    <?= htmlspecialchars($os['nome_fornecedor']) ?>
                    <?= $os['telefone_fornecedor'] ? ' - Tel: ' . htmlspecialchars($os['telefone_fornecedor']) : '' ?>
                <?php else: ?>
                    Interno / Não informado
                <?php endif; ?>
            </td>
        </tr>
        <?php if ($os['nome_fornecedor'] && ($os['pgto_fornecedor'] || $os['dados_pgto_fornecedor'])): ?>
            <tr>
                <td colspan="4">
                    <span class="rotulo">Dados de Pagamento do Fornecedor</span>
                    <?= htmlspecialchars($os['pgto_fornecedor']) ?>: <?= htmlspecialchars($os['dados_pgto_fornecedor']) ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td><span class="rotulo">Início</span><?= $os['data_inicio'] ? date('d/m/Y H:i', strtotime($os['data_inicio'])) : '-' ?></td>
            <td><span class="rotulo">Final</span><?= $os['data_final'] ? date('d/m/Y H:i', strtotime($os['data_final'])) : '-' ?></td>
            <td><span class="rotulo">Prazo</span><?= $os['prazo'] ? date('d/m/Y', strtotime($os['prazo'])) : '-' ?></td>
            <td><span class="rotulo">Conclusão</span><?= $os['data_conclusao'] ? date('d/m/Y', strtotime($os['data_conclusao'])) : '-' ?></td>
        </tr>
        <tr>
            <td colspan="4">
                <span class="rotulo">Descrição do Serviço Solicitado</span>
                <?= nl2br(htmlspecialchars($os['descricao_servico'])) ?>
            </td>
        </tr>
        <?php if ($os['observacoes']): ?>
            <tr>
                <td colspan="4">
                    <span class="rotulo">Observações</span>
                    <?= nl2br(htmlspecialchars($os['observacoes'])) ?>
                </td>
            </tr>
        <?php endif; ?>
    </table>

    <div class="secao-titulo">3. Peças, Materiais e Serviços Utilizados</div>
    <table class="tabela-itens">
        <thead>
            <tr>
                <th style="width: 130px;">Tipo</th>
                <th>Descrição do Item / Serviço</th>
                <th class="texto-direita" style="width: 70px;">Qtd</th>
                <th class="texto-direita" style="width: 110px;">Valor Unit.</th>
                <th class="texto-direita" style="width: 110px;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($itens)): ?>
                <tr>
                    <td colspan="5" style="text-align: center;">Nenhum item ou custo registrado nesta ordem de serviço.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($itens as $item): ?>
                    <tr>
                        <td><?= $item['tipo_item'] === 'MAO_DE_OBRA' ? 'Mão de Obra' : 'Peça / Material' ?></td>
                        <td><?= htmlspecialchars($item['descricao']) ?></td>
                        <td class="texto-direita"><?= number_format($item['quantidade'], 2, ',', '.') ?></td>
                        <td class="texto-direita">R$ <?= number_format($item['valor_unitario'], 2, ',', '.') ?></td>
                        <td class="texto-direita">R$ <?= number_format($item['valor_total'], 2, ',', '.') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            <tr class="linha-total">
                <td colspan="4" class="texto-direita">TOTAL GERAL DA ORDEM DE SERVIÇO:</td>
                <td class="texto-direita">R$ <?= number_format($totalGeral, 2, ',', '.') ?></td>
            </tr>
        </tbody>
    </table>

    <div class="assinaturas">
        <div class="bloco-assinatura">
            Responsável Técnico / Mecânico<br>
            <small><?= htmlspecialchars($os['responsavel_tecnico'] ?: '') ?></small>
        </div>
        <div class="bloco-assinatura">
            Solicitante / Conferência<br>
            <small><?= htmlspecialchars($os['solicitante'] ?: '') ?></small>
        </div>
    </div>
</div>

<script>
    window.onload = function() {
        window.print();
    };
</script>

</body>
</html>
