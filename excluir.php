<?php 
require 'includes/db_conexao.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: relatorio.php?msg=erro_id_invalido");
    exit;
}

$id_transacao = (int)$_GET['id'];

// --- LÓGICA PARA MANTER OS FILTROS APÓS O REDIRECIONAMENTO ---
$filter_query_string = '';
$params = [];
if (!empty($_GET)) {
    foreach ($_GET as $key => $value) {
        // Ignora o ID da transação que está sendo excluída
        if ($key === 'id' || $key === 'msg') {
            continue;
        }
        
        // Trata arrays (ex: categoria[])
        if (is_array($value)) {
            foreach ($value as $val) {
                $params[] = urlencode($key) . '[]=' . urlencode($val);
            }
        } else {
            $params[] = urlencode($key) . '=' . urlencode($value);
        }
    }
    if (!empty($params)) {
        $filter_query_string = '&' . implode('&', $params);
    }
}
// -------------------------------------------------------------

// Query de exclusão
$sql = "DELETE FROM transacoes WHERE id = :id";
$stmt = $pdo->prepare($sql);

try {
    $sucesso = $stmt->execute([':id' => $id_transacao]);

    if ($sucesso && $stmt->rowCount() > 0) {
        // Redireciona de volta para o relatório, mantendo os filtros
        header("Location: relatorio.php?msg=exclusao_sucesso" . $filter_query_string);
        exit;
    } else {
        header("Location: relatorio.php?msg=erro_exclusao_nao_encontrado" . $filter_query_string);
        exit;
    }

} catch (PDOException $e) {
    // Em produção, registre o erro
    header("Location: relatorio.php?msg=erro_db_exclusao" . $filter_query_string);
    exit;
}
?>