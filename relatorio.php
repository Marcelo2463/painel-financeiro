<?php 
require 'includes/db_conexao.php';

// --- FUNÇÃO PARA CONSTRUIR A STRING DE FILTROS (PERSISTÊNCIA) ---
function build_filter_query_string($exclude = []) {
    $queryString = '';
    $params = [];
    foreach ($_GET as $key => $value) {
        if (in_array($key, $exclude)) {
            continue;
        }
        // Trata arrays como 'categoria[]'
        if (is_array($value)) {
            foreach ($value as $val) {
                $params[] = urlencode($key) . '[]=' . urlencode($val);
            }
        } else {
            $params[] = urlencode($key) . '=' . urlencode($value);
        }
    }
    if (!empty($params)) {
        // Usamos '?' se não houver 'id' ou 'msg', mas '?' em links de ação é mais seguro
        $queryString = '&' . implode('&', $params);
    }
    return $queryString;
}
$filter_query_string = build_filter_query_string(['id', 'msg']); // String de filtros para botões de ação

$data_inicio_mes = date('Y-m-01');
$data_fim_mes = date('Y-m-t');

// --- FILTROS ---
$tipo_selecionado = (isset($_GET['tipo_filtro']) && in_array($_GET['tipo_filtro'], ['Receita', 'Despesa'])) ? $_GET['tipo_filtro'] : 'Todos';
$busca_texto = isset($_GET['busca_texto']) ? trim($_GET['busca_texto']) : '';
$data_inicio_filtro = (isset($_GET['data_inicio_filtro']) && !empty($_GET['data_inicio_filtro'])) ? $_GET['data_inicio_filtro'] : $data_inicio_mes;
$data_fim_filtro = (isset($_GET['data_fim_filtro']) && !empty($_GET['data_fim_filtro'])) ? $_GET['data_fim_filtro'] : $data_fim_mes;


// --- CONSTRUÇÃO DA QUERY SQL ---
$filtro_tipo_sql = ($tipo_selecionado !== 'Todos') ? " AND g.tipo = :tipo_filtro_param " : '';

$filtro_busca_sql = (!empty($busca_texto)) ? " AND g.descricao LIKE :busca_texto " : '';

$filtro_categoria_sql = '';
if (isset($_GET['categoria']) && is_array($_GET['categoria'])) {
    $categorias_ids = array_map('intval', $_GET['categoria']);
    $filtro_categoria_sql = " AND g.categoria_id IN (" . implode(",", $categorias_ids) . ")";
}


// Busca categorias para o filtro
$sql_categorias = "SELECT id, nome FROM categorias ORDER BY nome ASC";
$stmt_categorias = $pdo->prepare($sql_categorias);
$stmt_categorias->execute();
$categorias = $stmt_categorias->fetchAll();

// Busca transações
$sql = "SELECT 
    g.id, g.descricao, g.valor, g.data_gasto, g.fixo, g.parcelas_total, g.parcelas_pagas, 
    g.tipo, c.nome AS nome_categoria 
FROM transacoes g 
INNER JOIN categorias c ON g.categoria_id = c.id
WHERE 
(
    ((g.parcelas_total IS NOT NULL OR g.fixo != 1) AND g.data_gasto BETWEEN :data_inicio AND :data_fim)
    OR
    (g.fixo = 1 AND g.parcelas_total IS NULL AND g.data_gasto <= :data_fim_fixo)
)
$filtro_categoria_sql
$filtro_tipo_sql
$filtro_busca_sql
ORDER BY g.data_gasto DESC";

$stmt = $pdo->prepare($sql);

$params = [
    ':data_inicio' => $data_inicio_filtro,
    ':data_fim' => $data_fim_filtro,
    ':data_fim_fixo' => $data_fim_filtro
];

if ($tipo_selecionado !== 'Todos') {
    $params[':tipo_filtro_param'] = $tipo_selecionado;
}
if (!empty($busca_texto)) {
    $params[':busca_texto'] = '%' . $busca_texto . '%'; // Busca parcial
}

$stmt->execute($params);
$transacoes = $stmt->fetchAll();

// Calcula o Balanço Líquido
$balanco_liquido = 0;
foreach ($transacoes as $transacao) {
    $balanco_liquido += ($transacao['tipo'] === 'Receita') ? (float)$transacao['valor'] : -(float)$transacao['valor'];
}
$balanco_formatado = number_format($balanco_liquido, 2, ',', '.');

?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de Transações</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <link rel="stylesheet" href="public/css/relatorio.css">

    <link rel="shortcut icon" href="src/img/icon-painel.png" type="image/x-icon">

    <style>
        .valor-receita { color: green; font-weight: bold; }
        .valor-despesa { color: red; }
        .btn-acao {
            display: inline-block; padding: 5px 8px; margin: 0 2px;
            border-radius: 4px; text-decoration: none; color: white;
            font-size: 14px; line-height: 1;
        }
        .btn-editar { background-color: #007bff; }
        .btn-excluir { background-color: #dc3545; }
        
        /* Estilos do Modal */
        .modal {
            display: none; position: fixed; z-index: 10; left: 0; top: 0;
            width: 100%; height: 100%; overflow: auto; 
            background-color: rgba(0,0,0,0.4); padding-top: 50px;
        }
        .modal-content {
            background-color: #fefefe; margin: 5% auto; padding: 20px;
            border: 1px solid #888; width: 80%; max-width: 600px;
            border-radius: 8px; position: relative;
        }
        .close-button {
            color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;
        }
        /* Estilos para o formulário de filtro */
        .filtro-form-container {
            display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; margin-bottom: 20px;
            padding: 15px; border: 1px solid #e0e0e0; border-radius: 8px;
        }
        .filtro-form-container input, .filtro-form-container select {
            padding: 5px; border: 1px solid #ccc; border-radius: 4px;
        }
        .filtro-form-container button, .filtro-form-container a {
            padding: 8px 15px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none;
        }
    </style>

</head>
<body>

    <div id="total-gastos">
        Balanco Líquido: 
        <span style="color: <?= $balanco_liquido >= 0 ? 'green' : 'red'; ?>;">
            <?php echo "R$ " . $balanco_formatado; ?>
        </span>
    </div>

    <form action="" method="get" class="filtro-form-container">
        
        <div>
            <label for="id_busca_texto">Buscar Descrição:</label>
            <input type="text" name="busca_texto" id="id_busca_texto" value="<?= htmlspecialchars($busca_texto) ?>" placeholder="Pesquisar..." style="width: 150px;">
        </div>
        
        <div>
            <label for="id_data_inicio_filtro">De</label>
            <input type="date" name="data_inicio_filtro" id="id_data_inicio_filtro" value="<?= $data_inicio_filtro ?>">
        </div>
        <div>
            <label for="id_data_fim_filtro">Até</label>
            <input type="date" name="data_fim_filtro" id="id_data_fim_filtro" value="<?= $data_fim_filtro ?>">
        </div>

        <div>
            <label for="id_tipo_filtro">Tipo:</label>
            <select name="tipo_filtro" id="id_tipo_filtro">
                <option value="Todos" <?= ($tipo_selecionado === 'Todos') ? 'selected' : ''; ?>>Todos</option>
                <option value="Receita" <?= ($tipo_selecionado === 'Receita') ? 'selected' : ''; ?>>Receita</option>
                <option value="Despesa" <?= ($tipo_selecionado === 'Despesa') ? 'selected' : ''; ?>>Despesa</option>
            </select>
        </div>
        
        <button type="submit" style="background-color: #007bff; color: white;">
            <i class="fa-solid fa-filter"></i> Filtrar
        </button>
        
        <a href="relatorio.php" style="background-color: #6c757d; color: white;">
            <i class="fa-solid fa-times"></i> Limpar Filtro
        </a>

        <div id="filtro-categoria" style="width: 100%; margin-top: 10px;">
            <p style="font-weight: bold; margin-bottom: 5px;">Filtrar por categoria:</p>
            <?php 
                $categorias_selecionadas = (isset($_GET['categoria']) && is_array($_GET['categoria'])) ? $_GET['categoria'] : [];

                foreach ($categorias as $categoria):
                    $checked = in_array($categoria['id'], $categorias_selecionadas) ? "checked" : ""; 
            ?>
            <label style="margin-right: 15px;">
                <input type="checkbox" 
                    name="categoria[]" 
                    value="<?= $categoria['id'] ?>" 
                    <?= $checked ?>> 
                <?= $categoria['nome'] ?>
            </label>
            <?php endforeach ;?>
        </div>

    </form>

    <table id="tabela-gastos">
        <thead>
            <tr>
                <th>Tipo</th> 
                <th>Descrição</th>
                <th>Categoria</th>
                <th>Valor</th>
                <th>Data</th>
                <th>Status</th> 
                <th>Ações</th> 
            </tr>
        </thead>
        <tbody>
            <?php foreach ($transacoes as $transacao) :
                $data_gasto_formatada = (new DateTime($transacao['data_gasto']))->format('d/m/Y');
                
                $valor_class = ($transacao['tipo'] === 'Receita') ? 'valor-receita' : 'valor-despesa';
                $valor_formatado = number_format($transacao['valor'], 2, ',', '.');
                
                $status = "Único";
                if ($transacao['fixo'] === 1 && $transacao['parcelas_total'] > 0) {
                    $status = "Parcela " . $transacao['parcelas_pagas'] . "/" . $transacao['parcelas_total'];
                } elseif ($transacao['fixo'] === 1 && $transacao['parcelas_total'] === NULL) {
                    $status = "Fixo permanente";
                }
            ?>
                <tr>
                    <td><?= $transacao['tipo'] ?></td>
                    <td><?= $transacao['descricao'] ?></td>
                    <td><?= $transacao['nome_categoria'] ?></td>
                    <td class="<?= $valor_class ?>">R$ <?= $valor_formatado ?></td>
                    <td><?= $data_gasto_formatada ?></td> 
                    <td><?= $status ?></td>
                    
                    <td>
                        <a href="#editar-<?= $transacao['id'] ?>" data-id="<?= $transacao['id'] ?>" data-filters="<?= htmlspecialchars($filter_query_string) ?>" title="Editar Transação" class="btn-acao btn-editar">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </a>
                        
                        <a href="excluir.php?id=<?= $transacao['id'] ?><?= $filter_query_string ?>" 
                           title="Excluir Transação" 
                           class="btn-acao btn-excluir" 
                           onclick="return confirm('Tem certeza que deseja excluir esta transação? Esta ação é irreversível.');">
                            <i class="fa-solid fa-trash"></i>
                        </a>
                    </td>
                    </tr>
            <?php endforeach;?>
        </tbody>
    </table>

    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close-button" id="closeModalBtn">&times;</span>
            <h2>Editar Transação</h2>
            
            <div id="modal-form-container">
                <p>Carregando formulário...</p>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('editModal');
            const closeModalBtn = document.getElementById('closeModalBtn');
            const modalFormContainer = document.getElementById('modal-form-container');
            
            // 1. Abre o modal e carrega o formulário via AJAX
            document.querySelectorAll('.btn-editar').forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    const id = this.getAttribute('data-id'); 
                    // NOVO: Pega a string de filtro do data-filters
                    const filterQueryString = this.getAttribute('data-filters'); 
                    
                    modal.style.display = 'block';
                    modalFormContainer.innerHTML = '<p>Carregando formulário...</p>';

                    // Requisição AJAX para carregar o formulário (form_edicao.php) com os filtros
                    fetch(`form_edicao.php?id=${id}${filterQueryString}`)
                        .then(response => {
                            if (!response.ok) {
                                throw new Error('Erro ao carregar formulário de edição.');
                            }
                            return response.text();
                        })
                        .then(html => {
                            modalFormContainer.innerHTML = html;
                        })
                        .catch(error => {
                            modalFormContainer.innerHTML = `<p style="color: red;">${error.message}</p>`;
                            console.error('Erro de fetch:', error);
                        });
                });
            });

            // 2. Fechar o modal no botão X 
            closeModalBtn.onclick = function() {
                modal.style.display = 'none';
            }

            // 3. Fechar o modal clicando fora dele
            window.onclick = function(event) {
                if (event.target == modal) {
                    modal.style.display = 'none';
                }
            }
        });
    </script>
</body>
</html>