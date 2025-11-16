<?php
require 'includes/db_conexao.php';

// --- FUNÇÃO PARA RECONSTRUIR A STRING DE FILTRO ---
function build_redirect_query_string() {
    $queryString = '';
    $params = [];
    foreach ($_POST as $key => $value) {
        // Ignora campos principais da transação que não são filtros
        if (in_array($key, ['id', 'descricao', 'valor', 'categoria_id', 'data', 'tipo_transacao', 'tipogasto', 'totalparcela', 'parcelaatual'])) {
            continue;
        }
        
        if (is_array($value)) {
            foreach ($value as $val) {
                $params[] = urlencode($key) . '[]=' . urlencode($val);
            }
        } else {
            $params[] = urlencode($key) . '=' . urlencode($value);
        }
    }
    if (!empty($params)) {
        $queryString = '&' . implode('&', $params);
    }
    return $queryString;
}

$filter_query_string = build_redirect_query_string();
// -------------------------------------------------------------


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    
    $id = $_POST['id'];
    $descricao = $_POST['descricao'];
    $valor = $_POST['valor'];
    $data_gasto = $_POST['data'];
    $tipo = $_POST['tipo_transacao'];
    $categoria_id = $_POST['categoria_id'];

    $sql_update = "
        UPDATE transacoes SET 
            descricao = :descricao,
            valor = :valor,
            data_gasto = :data_gasto,
            tipo = :tipo,
            categoria_id = :categoria_id
        WHERE id = :id";
    
    $stmt_update = $pdo->prepare($sql_update);
    
    $dados_update = [
        ':descricao' => $descricao,
        ':valor' => $valor,
        ':data_gasto' => $data_gasto,
        ':tipo' => $tipo,
        ':categoria_id' => $categoria_id,
        ':id' => $id
    ];
    
    try {
        $sucesso_atualizacao = $stmt_update->execute($dados_update);

        if ($sucesso_atualizacao) {
            header("Location: relatorio.php?msg=edicao_sucesso" . $filter_query_string);
            exit;
        } else {
            header("Location: relatorio.php?msg=erro_atualizacao" . $filter_query_string);
            exit;
        }
    } catch (PDOException $e) {
        // Em produção, registre o erro
        header("Location: relatorio.php?msg=erro_db_atualizacao" . $filter_query_string);
        exit;
    }

} else {
    header("Location: relatorio.php?msg=erro_requisicao_invalida" . $filter_query_string);
    exit;
}
?>