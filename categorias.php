<?php 

require 'includes/db_conexao.php'; // 1. Conexão estabelecida

// --- Lógica de Ação (POST) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    if (isset($_POST['acao']) && $_POST['acao'] === 'excluir') {
        $id = $_POST['id_categoria'];

        $sql_reomcao = "DELETE FROM categorias WHERE id = :id";
        $stmt_remove = $pdo->prepare($sql_reomcao);
        $dados = [
            ':id' => $id,
        ];
        $sucesso_remocao = $stmt_remove->execute($dados);

        // --- REDIRECIONAMENTO COM AÇÃO ESPECÍFICA ---
        if ($sucesso_remocao) {
            header("Location: categorias.php?msg=sucesso&acao=excluir"); // Adicionado &acao=excluir
            exit;
        } else {
            header("Location: categorias.php?msg=erro"); 
            exit; 
        }

    } elseif (isset($_POST['acao']) && $_POST['acao'] === 'adicionar') {

        $nome_categoria = $_POST['nome_categoria'];

        $sql_insercao = "INSERT INTO categorias (nome) VALUES (:nome);";
        $stmt_insert = $pdo->prepare($sql_insercao);
        $dados = [
            ':nome' => $nome_categoria,
        ];
        $sucesso_insercao = $stmt_insert->execute($dados);

        // --- REDIRECIONAMENTO COM AÇÃO ESPECÍFICA ---
        if ($sucesso_insercao) {
            header("Location: categorias.php?msg=sucesso&acao=adicionar"); // Adicionado &acao=adicionar
            exit;
        } else {
            header("Location: categorias.php?msg=erro");
            exit; 
        }
    }        
}

// --- Busca categorias para Exibição (GET) ---
$sql = "SELECT id, nome FROM categorias ORDER BY id ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute(); 
$categorias = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar categoria</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <link rel="stylesheet" href="public\css\categorias.css">

    <link rel="shortcut icon" href="src/img/icon-painel.png" type="image/x-icon">
</head>
<body>
    <div id="container-gerenciamento">
        <h2>🛠️ Adicionar Nova Categoria</h2>
        <form action="" method="post">
            <label for="idnome">Nome da Categoria:</label>
            <input type="text" id="idnome" name="nome_categoria" placeholder="Ex: Alimentação, Transporte" required>
            <button type="submit" name="acao" value="adicionar">
                <i class="fa-solid fa-plus"></i> Adicionar
            </button>
        </form>

        <hr>

        <h2>📋 Categorias Existentes</h2>
        <table id="tabela-categorias">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nome</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categorias as $categoria): ?>
                <tr>
                    <td><?= $categoria['id'] ?></td>
                    <td><?= $categoria['nome'] ?></td>
                    <td>
                        <form action="" method="post">
                            <input type="hidden" name="acao" value="excluir">
                            <input type="hidden" name="id_categoria" value="<?= $categoria['id'] ?>">
                            <button type="submit" class="btn-acao btn-excluir" data-id="<?= $categoria['id'] ?>">Excluir</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Remover mensaggem de sucesso ou erro no cadastro -->
    <script>
        setTimeout(() => {
            const toast = document.getElementById('toast');
            if (toast) {
                // Animação de saída
                toast.style.animation = 'toastFadeOut .5s forwards';

                // Remove o toast após a animação
                setTimeout(() => toast.remove(), 500);
            }

            // Remove o parâmetro GET da URL sem recarregar
            const url = new URL(window.location.href);
            if (url.searchParams.has('msg')) {
                url.searchParams.delete('msg');
                window.history.replaceState({}, document.title, url.pathname);
            }

        }, 3000);
    </script>

</body>
<?php 
    $toast = '';

    if (isset($_GET['msg']) && $_GET['msg'] === 'sucesso') {
        $acao = $_GET['acao'] ?? ''; // Captura a ação, se existir

        if ($acao === 'adicionar') {
            $mensagem = "Categoria adicionada com sucesso!";
        } elseif ($acao === 'excluir') {
            $mensagem = "Categoria removida com sucesso!"; // Mensagem de exclusão corrigida
        } else {
             $mensagem = "Operação realizada com sucesso!";
        }
        
        $toast = "<div id='toast' class='toast toast-sucesso'>
                    <i class='fa-solid fa-circle-check'></i>
                    $mensagem
                  </div>";
    }

    if (isset($_GET['msg']) && $_GET['msg'] === 'erro') {
        $toast = "<div id='toast' class='toast toast-erro'>
                    <i class='fa-solid fa-circle-xmark'></i>
                    Erro ao processar a categoria!
                  </div>";
    }

    echo $toast;
?>
</html>