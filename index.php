<?php 

require 'includes/db_conexao.php'; // 1. Conexão estabelecida

$sql = "SELECT id, nome FROM categorias ORDER BY nome ASC";
$stmt = $pdo->prepare($sql);

$stmt->execute(); // 2. Executa a consulta no banco de dados

$categorias = $stmt->fetchAll();

// VARIÁVEL GLOBAL PARA RASTREAR O SUCESSO DE QUALQUER INSERÇÃO
$sucesso_insercao = false; 

if ($_SERVER['REQUEST_METHOD'] == 'POST') { 
    $descricao = htmlspecialchars($_POST['descricao']);
    $valor = (float)$_POST['valor'];
    $categoria_id = (int)$_POST['categoria']; 
    $data = $_POST['data'];
    $tipo_transacao = $_POST['tipo_transacao']; // <<< NOVO: Captura o tipo (Receita/Despesa)
    
    if (isset($_POST['tipogasto'])) {
        $fixo = 1;

        // --- INÍCIO DA LÓGICA DE GASTO PARCELADO ---
        if (!empty($_POST['totalparcela']) && (int)$_POST['totalparcela'] > 0) {
            $parcelas_total = (int)$_POST['totalparcela']; 
            $parcelas_pagas = (int)$_POST['parcelaatual'];

            // 1. Cria o objeto DateTime e retrocede para a data da primeira parcela
            $data_base = new DateTime($data); 
            $meses_a_retroceder = $parcelas_pagas - 1;
            $data_base->sub(new DateInterval('P' . $meses_a_retroceder . 'M'));

            // NOVO SQL: Adiciona a coluna 'tipo'
            $sql_insercao = "INSERT INTO transacoes (descricao, valor, data_gasto, categoria_id, fixo, parcelas_total, parcelas_pagas, tipo)
                             VALUES (:descricao, :valor, :data, :categoria_id, :fixo, :parcelas_total, :parcelas_pagas, :tipo);";
            $stmt_insert = $pdo->prepare($sql_insercao);
            
            // Loop para todas as parcelas
            for ($i = 1; $i <= $parcelas_total; $i++) {
                $data_parcela = $data_base->format('Y-m-d');

                $dados_parcela = [
                    ':descricao' => $descricao . ' (Parc ' . $i . '/' . $parcelas_total . ')',
                    ':valor' => $valor,
                    ':data' => $data_parcela,
                    ':categoria_id' => $categoria_id,
                    ':fixo' => 1,
                    ':parcelas_total' => $parcelas_total,
                    ':parcelas_pagas' => $i,
                    ':tipo' => $tipo_transacao // <<< NOVO: Inclui o tipo
                ];

                $executou_agora = $stmt_insert->execute($dados_parcela);
                if ($i === 1) {
                    $sucesso_insercao = $executou_agora;
                } elseif (!$executou_agora) {
                    $sucesso_insercao = false;
                }
                
                $data_base->add(new DateInterval('P1M'));
            }
            // --- FIM DA LÓGICA DE GASTO PARCELADO ---


        } else {
            // --- INÍCIO DA LÓGICA DE GASTO FIXO PERMANENTE ---
            $parcelas_total = NULL;
            $parcelas_pagas = 1; 
            
            // NOVO SQL: Adiciona a coluna 'tipo'
            $sql_insercao = "INSERT INTO transacoes (descricao, valor, data_gasto, categoria_id, fixo, parcelas_total, parcelas_pagas, tipo)
                             VALUES (:descricao, :valor, :data, :categoria_id, :fixo, :parcelas_total, :parcelas_pagas, :tipo);";
            $stmt_insert = $pdo->prepare($sql_insercao);
            $dados = [
                ':descricao' => $descricao,
                ':valor' => $valor,
                ':data' => $data,
                ':categoria_id' => $categoria_id,
                ':fixo' => $fixo,
                ':parcelas_total' => $parcelas_total,
                ':parcelas_pagas' => $parcelas_pagas,
                ':tipo' => $tipo_transacao // <<< NOVO: Inclui o tipo
            ];
            $sucesso_insercao = $stmt_insert->execute($dados);
            // --- FIM DA LÓGICA DE GASTO FIXO PERMANENTE ---
        }
        
    } else {
        // --- INÍCIO DA LÓGICA DE GASTO COMUM (ÚNICO) ---
        $fixo = 0;
        $parcelas_total = NULL; 
        $parcelas_pagas = NULL;

        // NOVO SQL: Adiciona a coluna 'tipo'
        $sql_insercao = "INSERT INTO transacoes (descricao, valor, data_gasto, categoria_id, fixo, parcelas_total, parcelas_pagas, tipo)
                         VALUES (:descricao, :valor, :data, :categoria_id, :fixo, :parcelas_total, :parcelas_pagas, :tipo);";
        $stmt_insert = $pdo->prepare($sql_insercao);
        $dados = [
            ':descricao' => $descricao,
            ':valor' => $valor,
            ':data' => $data,
            ':categoria_id' => $categoria_id,
            ':fixo' => $fixo,
            ':parcelas_total' => $parcelas_total,
            ':parcelas_pagas' => $parcelas_pagas,
            ':tipo' => $tipo_transacao // <<< NOVO: Inclui o tipo
        ];
        $sucesso_insercao = $stmt_insert->execute($dados);
        // --- FIM DA LÓGICA DE GASTO COMUM (ÚNICO) ---
    }


    // --- REDIRECIONAMENTO FINAL (AQUI É O ÚNICO LUGAR ONDE DEVE FICAR!) ---
    if ($sucesso_insercao) {
        header("Location: index.php?msg=sucesso");
        exit;
    } else {
        // Em um sistema real, você registraria o erro para debug!
        header("Location: index.php?msg=erro");
        exit; 
    }
}

?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Financeiro</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <link rel="stylesheet" href="public\css\style.css">

    <link rel="shortcut icon" href="src/img/icon-painel.png" type="image/x-icon">
</head>
<body>
    <div id="container-form">
        <div id="content-form">
            <form action="" method="post" id="form-gastos">
                
                <div class="tipo-selector">
                    <input type="radio" id="idtipo_despesa" name="tipo_transacao" value="Despesa" checked> 
                    <label for="idtipo_despesa"><i class="fa-solid fa-minus"></i> Despesa</label>

                    <input type="radio" id="idtipo_receita" name="tipo_transacao" value="Receita">
                    <label for="idtipo_receita"><i class="fa-solid fa-plus"></i> Receita</label>
                </div>
                <br>
                <label for="iddescricao">Descrição:</label>
                <input type="text" id="iddescricao" name="descricao" placeholder="Descrição da transação" required> <br>
                <label for="idvalor">Valor:</label>
                <input type="number" name="valor" id="idvalor" placeholder="Valor da transação" required step="0.01"> <br>
                <label for="idcategoria">Categoria:</label>
                <select id="idcategoria" name="categoria" required>
                    <option value="" selected disabled >Selecione uma categoria</option>
                    <?php foreach ($categorias as $categoria):?>
                        <option value="<?= $categoria['id']; ?>">
                            <?= $categoria['nome']; ?>
                        </option>
                    <?php endforeach;?>
                </select> <br>
            
                <label for="iddata">Data:</label>
                <input type="date" name="data" id="iddata" value="<?= date('Y-m-d'); ?>" required> <br>
                <label for="idtipogasto">Parcelado/Fixo:</label>
                <input type="checkbox" name="tipogasto" id="idtipogasto"> <br>
            
                <div id="ancora_parcelas"></div>
                <button type="submit">
                    <i class="fa-solid fa-money-bill-transfer"></i>
                    Cadastrar transação
                </button>
            </form>
        </div>
    </div>



    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const checkbox = document.getElementById('idtipogasto');
            const ancora = document.getElementById('ancora_parcelas');

            // 💡 HTML para os campos de Total de Parcelas
            const totalParcelasHTML = `
                <div id="div_total_parcelas">
                    <label for="idtotalparcela">Total de parcelas (deixe em branco para transação fixa permanente):</label>
                    <input type="number" name="totalparcela" id="idtotalparcela" min="1">
                </div> 
                <div id="div_parcela_atual">
                    <label for="idparecelaatual">Parcela Atual (ou paga):</label>
                    <select name="parcelaatual" id="idparecelaatual" disabled required>
                        <option value="" disabled selected>Digite o total de parcelas</option>
                    </select>
                </div> 
            `;

            // 📌 Função que monitora o checkbox
            checkbox.addEventListener('change', function() {
                if (this.checked) {
                    // Adiciona a classe que ativa a transição
                    ancora.classList.add('ativo');
                    // Injeta os campos na âncora
                    ancora.innerHTML = totalParcelasHTML;
                    // Configura o ouvinte de evento para o campo recém-criado
                    setupTotalParcelasListener();
                } else {
                    // Remove a classe e limpa a âncora com delay para respeitar a transição
                    ancora.classList.remove('ativo');
                    setTimeout(() => {
                        ancora.innerHTML = '';
                    }, 400); // tempo da transição definido no CSS
                }
            });

            // 🔢 Função que monitora o campo "Total de Parcelas"
            function setupTotalParcelasListener() {
                const totalInput = document.getElementById('idtotalparcela');
                const parcelaSelect = document.getElementById('idparecelaatual');

                totalInput.addEventListener('input', function() {
                    const total = parseInt(this.value);
                    
                    // Limpa o select
                    parcelaSelect.innerHTML = ''; 

                    if (total > 0) {
                        // Habilita o select
                        parcelaSelect.disabled = false;
                        
                        // Cria as opções de 1 até o número total digitado
                        for (let i = 1; i <= total; i++) {
                            const option = document.createElement('option');
                            option.value = i;
                            option.textContent = i;
                            parcelaSelect.appendChild(option);
                        }
                    } else {
                        // Se o campo estiver vazio ou zero (gasto fixo permanente)
                        parcelaSelect.disabled = true;
                        parcelaSelect.innerHTML = '<option value="" disabled selected>Transação Fixa Permanente</option>';
                    }
                });
            }
        });
    </script>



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
    $toast = "<div id='toast' class='toast toast-sucesso'>
                <i class='fa-solid fa-circle-check'></i>
                Transação cadastrada com sucesso!
              </div>"; // <<< MENSAGEM ATUALIZADA
}

if (isset($_GET['msg']) && $_GET['msg'] === 'erro') {
    $toast = "<div id='toast' class='toast toast-erro'>
                <i class='fa-solid fa-circle-xmark'></i>
                Erro ao cadastrar a transação!
              </div>"; // <<< MENSAGEM ATUALIZADA
}

echo $toast;
?>

</html>