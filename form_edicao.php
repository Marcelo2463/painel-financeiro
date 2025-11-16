<?php 
require 'includes/db_conexao.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "<p style='color:red;'>Erro: ID de transação inválido.</p>";
    exit;
}

$id_transacao = (int)$_GET['id'];

// --- Lógica para injetar campos ocultos de filtro ---
$hidden_fields = '';
foreach ($_GET as $key => $value) {
    // Ignora 'id' e 'msg', mas inclui todos os filtros
    if ($key !== 'id' && $key !== 'msg') {
        
        if (is_array($value)) {
            // Se for um array (como categoria[]), cria um input hidden para cada valor
             foreach ($value as $val) {
                $hidden_fields .= '<input type="hidden" name="' . htmlspecialchars($key) . '[]" value="' . htmlspecialchars($val) . '">' . "\n";
            }
        } else {
            // Se for um valor simples (data_inicio_filtro, busca_texto, tipo_filtro)
            $hidden_fields .= '<input type="hidden" name="' . htmlspecialchars($key) . '" value="' . htmlspecialchars($value) . '">' . "\n";
        }
    }
}
// -----------------------------------------------------

// Busca dados da transação
$sql_transacao = "SELECT * FROM transacoes WHERE id = :id";
$stmt_transacao = $pdo->prepare($sql_transacao);
$stmt_transacao->execute([':id' => $id_transacao]);
$transacao = $stmt_transacao->fetch(PDO::FETCH_ASSOC);

if (!$transacao) {
    echo "<p style='color:red;'>Transação não encontrada.</p>";
    exit;
}

// Busca categorias
$sql_categorias = "SELECT id, nome FROM categorias ORDER BY nome ASC";
$stmt_categorias = $pdo->prepare($sql_categorias);
$stmt_categorias->execute();
$categorias = $stmt_categorias->fetchAll(PDO::FETCH_ASSOC);

?>

<form action="processa_edicao.php" method="post" id="form-edicao-modal">
    
    <?= $hidden_fields ?>
    <input type="hidden" name="id" value="<?= $transacao['id'] ?>">

    <label for="descricao">Descrição:</label>
    <input type="text" name="descricao" id="descricao" value="<?= htmlspecialchars($transacao['descricao']) ?>" required>

    <label for="valor">Valor:</label>
    <input type="number" name="valor" id="valor" value="<?= htmlspecialchars($transacao['valor']) ?>" step="0.01" required>

    <label for="data">Data:</label>
    <input type="date" name="data" id="data" value="<?= htmlspecialchars($transacao['data_gasto']) ?>" required>

    <label for="tipo_transacao">Tipo:</label>
    <select name="tipo_transacao" id="tipo_transacao" required>
        <option value="Receita" <?= ($transacao['tipo'] === 'Receita') ? 'selected' : '' ?>>Receita</option>
        <option value="Despesa" <?= ($transacao['tipo'] === 'Despesa') ? 'selected' : '' ?>>Despesa</option>
    </select>

    <label for="categoria_id">Categoria:</label>
    <select name="categoria_id" id="categoria_id" required>
        <?php foreach ($categorias as $categoria): ?>
            <option value="<?= $categoria['id'] ?>" <?= ($transacao['categoria_id'] == $categoria['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($categoria['nome']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <p style="margin-top: 20px;">
        <button type="submit" style="background-color: #28a745; color: white;">Salvar Alterações</button>
        <button type="button" onclick="document.getElementById('editModal').style.display='none';" style="background-color: #f0ad4e; color: white;">Cancelar</button>
    </p>
</form>