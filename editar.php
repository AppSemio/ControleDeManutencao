<?php
// editar.php
require_once 'config/conexao.php';
require_once 'config/verifica_login.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_POST['id']) ? (int)$_POST['id'] : 0);

if ($id <= 0) {
    die("ID de ordem de serviço inválido.");
}

$erro = '';

// Processa a atualização quando o formulário é enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $categoria = $_POST['categoria'] ?? '';
    $numero_os = trim($_POST['numero_os'] ?? '');
    $data_solicitacao = $_POST['data_solicitacao'] ?? '';
    $data_inicio = !empty($_POST['data_inicio']) ? $_POST['data_inicio'] : null;
    $data_final = !empty($_POST['data_final']) ? $_POST['data_final'] : null;
    $prazo = !empty($_POST['prazo']) ? $_POST['prazo'] : null;
    $data_conclusao = !empty($_POST['data_conclusao']) ? $_POST['data_conclusao'] : null;

    $veiculo_modelo = trim($_POST['veiculo_modelo'] ?? '');
    $placa = strtoupper(trim($_POST['placa'] ?? ''));
    $local_setor = trim($_POST['local_setor'] ?? '');
    $equipamento = trim($_POST['equipamento'] ?? '');

    $solicitante = trim($_POST['solicitante'] ?? '');
    $procurar_por = trim($_POST['procurar_por'] ?? '');
    $lider_setor = trim($_POST['lider_setor'] ?? '');
    $responsavel_tecnico = trim($_POST['responsavel_tecnico'] ?? '');
    $tipo_mao_obra = trim($_POST['tipo_mao_obra'] ?? '');
    $fornecedor_id = !empty($_POST['fornecedor_id']) ? (int)$_POST['fornecedor_id'] : null;

    $descricao_servico = trim($_POST['descricao_servico'] ?? '');
    $status = $_POST['status'] ?? 'PENDENTE';
    $observacoes = trim($_POST['observacoes'] ?? '');

    if (empty($categoria) || empty($data_solicitacao) || empty($descricao_servico)) {
        $erro = "Preencha os campos obrigatórios: Categoria, Data de Solicitação e Descrição do Serviço.";
    } else {
        try {
            $pdo->beginTransaction();

            $sqlUp = "UPDATE m_ordens_servico SET
                        numero_os = :numero_os,
                        categoria = :categoria,
                        data_solicitacao = :data_solicitacao,
                        data_inicio = :data_inicio,
                        data_final = :data_final,
                        prazo = :prazo,
                        data_conclusao = :data_conclusao,
                        veiculo_modelo = :veiculo_modelo,
                        placa = :placa,
                        local_setor = :local_setor,
                        equipamento = :equipamento,
                        solicitante = :solicitante,
                        procurar_por = :procurar_por,
                        lider_setor = :lider_setor,
                        responsavel_tecnico = :responsavel_tecnico,
                        tipo_mao_obra = :tipo_mao_obra,
                        descricao_servico = :descricao_servico,
                        status = :status,
                        observacoes = :observacoes,
                        fornecedor_id = :fornecedor_id
                      WHERE id = :id";

            $stmtUp = $pdo->prepare($sqlUp);
            $stmtUp->execute([
                ':numero_os' => $numero_os,
                ':categoria' => $categoria,
                ':data_solicitacao' => $data_solicitacao,
                ':data_inicio' => $data_inicio,
                ':data_final' => $data_final,
                ':prazo' => $prazo,
                ':data_conclusao' => $data_conclusao,
                ':veiculo_modelo' => $veiculo_modelo,
                ':placa' => $placa,
                ':local_setor' => $local_setor,
                ':equipamento' => $equipamento,
                ':solicitante' => $solicitante,
                ':procurar_por' => $procurar_por,
                ':lider_setor' => $lider_setor,
                ':responsavel_tecnico' => $responsavel_tecnico,
                ':tipo_mao_obra' => $tipo_mao_obra,
                ':descricao_servico' => $descricao_servico,
                ':status' => $status,
                ':observacoes' => $observacoes,
                ':fornecedor_id' => $fornecedor_id,
                ':id' => $id
            ]);

            // Remove itens antigos e reinsere a lista atualizada da tela
            $stmtDel = $pdo->prepare("DELETE FROM m_itens_manutencao WHERE ordem_servico_id = :id");
            $stmtDel->execute([':id' => $id]);

            $tipos = $_POST['item_tipo'] ?? [];
            $descricoes = $_POST['item_descricao'] ?? [];
            $quantidades = $_POST['item_quantidade'] ?? [];
            $valores = $_POST['item_valor'] ?? [];

            $sqlItem = "INSERT INTO m_itens_manutencao (ordem_servico_id, tipo_item, descricao, quantidade, valor_unitario)
                        VALUES (:os_id, :tipo, :descricao, :qtd, :valor)";
            $stmtItem = $pdo->prepare($sqlItem);

            for ($i = 0; $i < count($descricoes); $i++) {
                $desc = trim($descricoes[$i] ?? '');
                if ($desc !== '') {
                    $qtd = str_replace(',', '.', $quantidades[$i] ?? '1');
                    $val = str_replace(',', '.', $valores[$i] ?? '0');
                    $stmtItem->execute([
                        ':os_id' => $id,
                        ':tipo' => $tipos[$i] ?? 'PECA_MATERIAL',
                        ':descricao' => $desc,
                        ':qtd' => is_numeric($qtd) ? (float)$qtd : 1,
                        ':valor' => is_numeric($val) ? (float)$val : 0.00
                    ]);
                }
            }

            $pdo->commit();
            header("Location: index.php");
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Erro ao atualizar OS: " . $e->getMessage());
            $erro = "Erro ao atualizar o registro no banco de dados.";
        }
    }
}

// Busca os dados atuais da Ordem de Serviço
$stmtOs = $pdo->prepare("SELECT * FROM m_ordens_servico WHERE id = :id");
$stmtOs->execute([':id' => $id]);
$os = $stmtOs->fetch();

if (!$os) {
    die("Ordem de serviço não encontrada.");
}

// Busca os itens já cadastrados para esta OS
$stmtItens = $pdo->prepare("SELECT * FROM m_itens_manutencao WHERE ordem_servico_id = :id ORDER BY id ASC");
$stmtItens->execute([':id' => $id]);
$itens = $stmtItens->fetchAll();

// Busca fornecedores para o select
$fornecedores = $pdo->query("SELECT id, nome, area_atuacao FROM m_fornecedores ORDER BY nome ASC")->fetchAll();
?>


<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Editar Ordem de Serviço #<?= htmlspecialchars($os['numero_os'] ?: $os['id']) ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f4f6f9; color: #333; }
        .container { max-width: 1100px; margin: auto; background: #fff; padding: 20px; border-radius: 6px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .topo { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #ddd; padding-bottom: 12px; margin-bottom: 20px; }
        h1 { margin: 0; font-size: 20px; color: #1e3a5f; }
        h2 { font-size: 15px; color: #1e3a5f; border-bottom: 1px solid #eee; padding-bottom: 5px; margin-top: 20px; }
        .grid-form { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; margin-bottom: 12px; }
        .campo { display: flex; flex-direction: column; }
        .campo label { font-size: 12px; font-weight: bold; margin-bottom: 4px; }
        .campo input, .campo select, .campo textarea { padding: 7px; border: 1px solid #ccc; border-radius: 4px; font-size: 13px; }
        .btn { padding: 8px 14px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; font-size: 13px; font-weight: bold; display: inline-block; }
        .btn-verde { background: #218838; color: #fff; }
        .btn-azul { background: #0056b3; color: #fff; }
        .btn-cinza { background: #6c757d; color: #fff; }
        .btn-vermelho { background: #dc3545; color: #fff; padding: 5px 9px; }
        .alerta { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 4px; margin-bottom: 15px; border: 1px solid #f5c6cb; }
        .tabela-itens { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 13px; }
        .tabela-itens th, .tabela-itens td { border: 1px solid #ccc; padding: 6px; text-align: left; }
        .tabela-itens th { background: #e9ecef; }
        .tabela-itens input, .tabela-itens select { width: 100%; box-sizing: border-box; padding: 6px; border: 1px solid #ccc; border-radius: 3px; }
        .resumo-total { text-align: right; font-size: 16px; font-weight: bold; color: #155724; margin-top: 10px; }
    </style>
</head>
<body>

<div class="container">
    <div class="topo">
        <h1>Editar Ordem de Serviço #<?= htmlspecialchars($os['numero_os'] ?: $os['id']) ?></h1>
        <div>
            <a href="imprimir.php?id=<?= $os['id'] ?>" target="_blank" class="btn btn-azul">Imprimir OS</a>
            <a href="index.php" class="btn btn-cinza">Voltar para Início</a>
        </div>
    </div>

    <?php if ($erro): ?>
        <div class="alerta"><?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <form method="POST" action="editar.php?id=<?= $os['id'] ?>">
        <input type="hidden" name="id" value="<?= $os['id'] ?>">

        <h2>1. Identificação da Ordem de Serviço</h2>
        <div class="grid-form">
            <div class="campo">
                <label for="categoria">Categoria da Manutenção *</label>
                <select id="categoria" name="categoria" onchange="ajustarCamposCategoria()" required>
                    <option value="VEICULAR" <?= $os['categoria'] === 'VEICULAR' ? 'selected' : '' ?>>VEICULAR</option>
                    <option value="PREDIAL" <?= $os['categoria'] === 'PREDIAL' ? 'selected' : '' ?>>PREDIAL</option>
                    <option value="EQUIPAMENTO" <?= $os['categoria'] === 'EQUIPAMENTO' ? 'selected' : '' ?>>EQUIPAMENTO</option>
                </select>
            </div>
            <div class="campo">
                <label for="numero_os">Número da OS</label>
                <input type="text" id="numero_os" name="numero_os" value="<?= htmlspecialchars($os['numero_os'] ?? '') ?>">
            </div>
            <div class="campo">
                <label for="data_solicitacao">Data da Solicitação *</label>
                <input type="date" id="data_solicitacao" name="data_solicitacao" value="<?= htmlspecialchars($os['data_solicitacao']) ?>" required>
            </div>
            <div class="campo">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="PENDENTE" <?= $os['status'] === 'PENDENTE' ? 'selected' : '' ?>>PENDENTE</option>
                    <option value="EM ANDAMENTO" <?= $os['status'] === 'EM ANDAMENTO' ? 'selected' : '' ?>>EM ANDAMENTO</option>
                    <option value="FINALIZADO" <?= $os['status'] === 'FINALIZADO' ? 'selected' : '' ?>>FINALIZADO</option>
                </select>
            </div>
        </div>

        <div class="grid-form">
            <div class="campo campo-veicular">
                <label for="veiculo_modelo">Veículo / Modelo</label>
                <input type="text" id="veiculo_modelo" name="veiculo_modelo" value="<?= htmlspecialchars($os['veiculo_modelo'] ?? '') ?>">
            </div>
            <div class="campo campo-veicular">
                <label for="placa">Placa</label>
                <input type="text" id="placa" name="placa" value="<?= htmlspecialchars($os['placa'] ?? '') ?>">
            </div>
            <div class="campo campo-predial-equip">
                <label for="local_setor">Local / Setor</label>
                <input type="text" id="local_setor" name="local_setor" value="<?= htmlspecialchars($os['local_setor'] ?? '') ?>">
            </div>
            <div class="campo campo-equip">
                <label for="equipamento">Equipamento</label>
                <input type="text" id="equipamento" name="equipamento" value="<?= htmlspecialchars($os['equipamento'] ?? '') ?>">
            </div>
        </div>

        <h2>2. Responsáveis e Execução</h2>
        <div class="grid-form">
            <div class="campo">
                <label for="solicitante">Solicitante</label>
                <input type="text" id="solicitante" name="solicitante" value="<?= htmlspecialchars($os['solicitante'] ?? '') ?>">
            </div>
            <div class="campo">
                <label for="procurar_por">Procurar Por</label>
                <input type="text" id="procurar_por" name="procurar_por" value="<?= htmlspecialchars($os['procurar_por'] ?? '') ?>">
            </div>
            <div class="campo">
                <label for="lider_setor">Líder do Setor</label>
                <input type="text" id="lider_setor" name="lider_setor" value="<?= htmlspecialchars($os['lider_setor'] ?? '') ?>">
            </div>
            <div class="campo">
                <label for="responsavel_tecnico">Mecânico / Técnico Responsável</label>
                <input type="text" id="responsavel_tecnico" name="responsavel_tecnico" value="<?= htmlspecialchars($os['responsavel_tecnico'] ?? '') ?>">
            </div>
        </div>

        <div class="grid-form">
            <div class="campo">
                <label for="tipo_mao_obra">Tipo de Mão de Obra</label>
                <input type="text" id="tipo_mao_obra" name="tipo_mao_obra" value="<?= htmlspecialchars($os['tipo_mao_obra'] ?? '') ?>">
            </div>
            <div class="campo">
                <label for="fornecedor_id">Fornecedor / Prestador Vinculado</label>
                <select id="fornecedor_id" name="fornecedor_id">
                    <option value="">-- Nenhum / Interno --</option>
                    <?php foreach ($fornecedores as $f): ?>
                        <option value="<?= $f['id'] ?>" <?= ($os['fornecedor_id'] == $f['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($f['nome']) ?><?= $f['area_atuacao'] ? ' (' . htmlspecialchars($f['area_atuacao']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <?php
        $dtInicioVal = $os['data_inicio'] ? date('Y-m-d\TH:i', strtotime($os['data_inicio'])) : '';
        $dtFinalVal = $os['data_final'] ? date('Y-m-d\TH:i', strtotime($os['data_final'])) : '';
        ?>
        <div class="grid-form">
            <div class="campo">
                <label for="data_inicio">Data / Hora Início</label>
                <input type="datetime-local" id="data_inicio" name="data_inicio" value="<?= $dtInicioVal ?>">
            </div>
            <div class="campo">
                <label for="data_final">Data / Hora Final</label>
                <input type="datetime-local" id="data_final" name="data_final" value="<?= $dtFinalVal ?>">
            </div>
            <div class="campo">
                <label for="prazo">Prazo</label>
                <input type="date" id="prazo" name="prazo" value="<?= htmlspecialchars($os['prazo'] ?? '') ?>">
            </div>
            <div class="campo">
                <label for="data_conclusao">Data Conclusão</label>
                <input type="date" id="data_conclusao" name="data_conclusao" value="<?= htmlspecialchars($os['data_conclusao'] ?? '') ?>">
            </div>
        </div>

        <div class="campo" style="margin-bottom: 12px;">
            <label for="descricao_servico">Descrição do Serviço Solicitado *</label>
            <textarea id="descricao_servico" name="descricao_servico" rows="3" required><?= htmlspecialchars($os['descricao_servico']) ?></textarea>
        </div>

        <div class="campo" style="margin-bottom: 15px;">
            <label for="observacoes">Observações</label>
            <input type="text" id="observacoes" name="observacoes" value="<?= htmlspecialchars($os['observacoes'] ?? '') ?>">
        </div>
        <h2>3. Peças, Materiais e Custos Utilizados</h2>
        <button type="button" class="btn btn-azul" onclick="adicionarLinhaItem()">+ Adicionar Peça / Material / Serviço</button>

        <table class="tabela-itens" id="tabelaItens">
            <thead>
                <tr>
                    <th style="width: 170px;">Tipo</th>
                    <th>Descrição da Peça / Material / Serviço</th>
                    <th style="width: 100px;">Qtd</th>
                    <th style="width: 140px;">Valor Unit. (R$)</th>
                    <th style="width: 130px;">Subtotal (R$)</th>
                    <th style="width: 60px;">Remover</th>
                </tr>
            </thead>
            <tbody id="corpoItens">
                <?php if (empty($itens)): ?>
                    <tr>
                        <td>
                            <select name="item_tipo[]">
                                <option value="PECA_MATERIAL">Peça / Material</option>
                                <option value="MAO_DE_OBRA">Mão de Obra / Serviço</option>
                            </select>
                        </td>
                        <td><input type="text" name="item_descricao[]" placeholder="Descrição do item"></td>
                        <td><input type="number" step="0.01" name="item_quantidade[]" value="1" oninput="calcularTotalGeral()"></td>
                        <td><input type="number" step="0.01" name="item_valor[]" value="0.00" oninput="calcularTotalGeral()"></td>
                        <td class="subtotal-linha">0,00</td>
                        <td><button type="button" class="btn btn-vermelho" onclick="removerLinha(this)">X</button></td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($itens as $item): ?>
                        <tr>
                            <td>
                                <select name="item_tipo[]">
                                    <option value="PECA_MATERIAL" <?= $item['tipo_item'] === 'PECA_MATERIAL' ? 'selected' : '' ?>>Peça / Material</option>
                                    <option value="MAO_DE_OBRA" <?= $item['tipo_item'] === 'MAO_DE_OBRA' ? 'selected' : '' ?>>Mão de Obra / Serviço</option>
                                </select>
                            </td>
                            <td><input type="text" name="item_descricao[]" value="<?= htmlspecialchars($item['descricao']) ?>"></td>
                            <td><input type="number" step="0.01" name="item_quantidade[]" value="<?= htmlspecialchars($item['quantidade']) ?>" oninput="calcularTotalGeral()"></td>
                            <td><input type="number" step="0.01" name="item_valor[]" value="<?= htmlspecialchars($item['valor_unitario']) ?>" oninput="calcularTotalGeral()"></td>
                            <td class="subtotal-linha"><?= number_format($item['valor_total'], 2, ',', '.') ?></td>
                            <td><button type="button" class="btn btn-vermelho" onclick="removerLinha(this)">X</button></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="resumo-total">Total Geral da OS: R$ <strong id="totalGeral">0,00</strong></div>

        <div style="margin-top: 20px;">
            <button type="submit" class="btn btn-verde">Salvar Alterações</button>
        </div>
    </form>
</div>

<script>
function ajustarCamposCategoria() {
    const cat = document.getElementById('categoria').value;
    const veiculares = document.querySelectorAll('.campo-veicular');
    const predialEquip = document.querySelectorAll('.campo-predial-equip');
    const equip = document.querySelectorAll('.campo-equip');

    veiculares.forEach(el => el.style.display = (cat === 'VEICULAR') ? 'flex' : 'none');
    predialEquip.forEach(el => el.style.display = (cat === 'PREDIAL' || cat === 'EQUIPAMENTO') ? 'flex' : 'none');
    equip.forEach(el => el.style.display = (cat === 'EQUIPAMENTO') ? 'flex' : 'none');
}

function adicionarLinhaItem() {
    const tbody = document.getElementById('corpoItens');
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td>
            <select name="item_tipo[]">
                <option value="PECA_MATERIAL">Peça / Material</option>
                <option value="MAO_DE_OBRA">Mão de Obra / Serviço</option>
            </select>
        </td>
        <td><input type="text" name="item_descricao[]" placeholder="Descrição do item ou serviço"></td>
        <td><input type="number" step="0.01" name="item_quantidade[]" value="1" oninput="calcularTotalGeral()"></td>
        <td><input type="number" step="0.01" name="item_valor[]" value="0.00" oninput="calcularTotalGeral()"></td>
        <td class="subtotal-linha">0,00</td>
        <td><button type="button" class="btn btn-vermelho" onclick="removerLinha(this)">X</button></td>
    `;
    tbody.appendChild(tr);
}

function removerLinha(botao) {
    const tbody = document.getElementById('corpoItens');
    if (tbody.rows.length > 1) {
        botao.closest('tr').remove();
        calcularTotalGeral();
    } else {
        const linha = tbody.rows[0];
        linha.querySelector('input[name="item_descricao[]"]').value = '';
        linha.querySelector('input[name="item_quantidade[]"]').value = '1';
        linha.querySelector('input[name="item_valor[]"]').value = '0.00';
        calcularTotalGeral();
    }
}

function calcularTotalGeral() {
    let total = 0;
    const linhas = document.querySelectorAll('#corpoItens tr');
    linhas.forEach(linha => {
        const qtd = parseFloat(linha.querySelector('input[name="item_quantidade[]"]').value) || 0;
        const val = parseFloat(linha.querySelector('input[name="item_valor[]"]').value) || 0;
        const sub = qtd * val;
        total += sub;
        linha.querySelector('.subtotal-linha').textContent = sub.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    });
    document.getElementById('totalGeral').textContent = total.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

ajustarCamposCategoria();
calcularTotalGeral();
</script>

</body>
</html>
