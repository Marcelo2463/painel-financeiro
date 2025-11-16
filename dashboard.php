<?php

require 'includes/db_conexao.php';

// --- DEFINIÇÃO DO PERÍODO DE FILTRO PADRÃO (7 meses anteriores) ---
$hoje = new DateTime();
$data_fim_default = $hoje->format('Y-m-t'); 
$data_inicio_default = (new DateTime('-6 months first day of this month'))->format('Y-m-01');

// --- LEITURA E VALIDAÇÃO DOS FILTROS ---
$data_inicio_filtro = isset($_GET['data_inicio']) ? $_GET['data_inicio'] : $data_inicio_default;
$data_fim_filtro = isset($_GET['data_fim']) ? $_GET['data_fim'] : $data_fim_default;
$tipo_grafico_selecionado = isset($_GET['tipo_grafico']) ? $_GET['tipo_grafico'] : 'balanco_mensal'; // Padrão

// Armazenador de dados JSON para o JS
$dados_grafico_json = [];
$titulo_grafico = "";

// --- 1. CÁLCULO DO BALANÇO LÍQUIDO GERAL ---
$sql_balanco_geral = "SELECT
    IFNULL(SUM(CASE 
        WHEN tipo = 'Receita' THEN valor
        WHEN tipo = 'Despesa' THEN -valor
        ELSE 0
    END), 0) AS balanco_liquido_geral 
FROM transacoes;";

$stmt_balanco_geral = $pdo->prepare($sql_balanco_geral);
$stmt_balanco_geral->execute();
$balanco_liquido_geral = $stmt_balanco_geral->fetchColumn();
$balanco_formatado_geral = number_format($balanco_liquido_geral, 2, ",", ".");

// --- 2. LÓGICA DE CARREGAMENTO DOS DADOS DO GRÁFICO SELECIONADO ---
if ($tipo_grafico_selecionado === 'balanco_mensal') {
    $titulo_grafico = "Balanço Líquido Mensal (Tendência)";
    
    $sql_dados = "
        SELECT 
            DATE_FORMAT(data_gasto, '%Y-%m') AS rotulo,
            SUM(CASE WHEN tipo = 'Receita' THEN valor WHEN tipo = 'Despesa' THEN -valor ELSE 0 END) AS valor
        FROM transacoes
        WHERE data_gasto BETWEEN :data_inicio AND :data_fim
        GROUP BY rotulo
        ORDER BY rotulo ASC;
    ";
    
    $stmt_dados = $pdo->prepare($sql_dados);
    $stmt_dados->execute([
        ':data_inicio' => $data_inicio_filtro,
        ':data_fim' => $data_fim_filtro
    ]);
    $resultados = $stmt_dados->fetchAll(PDO::FETCH_ASSOC);

    $labels = [];
    $data = [];
    foreach ($resultados as $item) {
        $dt = new DateTime($item['rotulo'] . '-01');
        $labels[] = $dt->format('M/Y'); 
        $data[] = (float)$item['valor'];
    }

    $dados_grafico_json = json_encode([
        'type' => 'line',
        'labels' => $labels,
        'data' => $data,
        'title' => $titulo_grafico
    ]);

} elseif ($tipo_grafico_selecionado === 'despesas_categoria') {
    $titulo_grafico = "Despesas por Categoria (Período Filtrado)";
    
    $sql_dados = "
        SELECT 
            c.nome AS rotulo,
            SUM(t.valor) AS valor
        FROM transacoes t
        INNER JOIN categorias c ON t.categoria_id = c.id
        WHERE t.tipo = 'Despesa' AND t.data_gasto BETWEEN :data_inicio AND :data_fim
        GROUP BY c.nome
        ORDER BY valor DESC;
    ";

    $stmt_dados = $pdo->prepare($sql_dados);
    $stmt_dados->execute([
        ':data_inicio' => $data_inicio_filtro,
        ':data_fim' => $data_fim_filtro
    ]);
    $resultados = $stmt_dados->fetchAll(PDO::FETCH_ASSOC);
    
    $labels = array_column($resultados, 'rotulo');
    $data = array_column($resultados, 'valor');
    
    $cores_padrao = ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40', '#E7E9ED', '#8B4513', '#20B2AA', '#7CFC00']; 
    $cores = array_map(function($index) use ($cores_padrao) {
        return $cores_padrao[$index % count($cores_padrao)];
    }, array_keys($data));

    $dados_grafico_json = json_encode([
        'type' => 'pie',
        'labels' => $labels,
        'data' => $data,
        'backgroundColor' => $cores,
        'title' => $titulo_grafico
    ]);
    
} elseif ($tipo_grafico_selecionado === 'dias_recorrentes') {
    $titulo_grafico = "Balanço Líquido por Dia do Mês (Média)";
    
    $sql_dados = "
        SELECT 
            DAY(data_gasto) AS rotulo,
            SUM(CASE WHEN tipo = 'Receita' THEN valor WHEN tipo = 'Despesa' THEN -valor ELSE 0 END) AS valor
        FROM transacoes
        WHERE data_gasto BETWEEN :data_inicio AND :data_fim
        GROUP BY rotulo
        ORDER BY rotulo ASC;
    ";

    $stmt_dados = $pdo->prepare($sql_dados);
    $stmt_dados->execute([
        ':data_inicio' => $data_inicio_filtro,
        ':data_fim' => $data_fim_filtro
    ]);
    $resultados = $stmt_dados->fetchAll(PDO::FETCH_ASSOC);
    
    $labels = array_column($resultados, 'rotulo');
    $data = array_column($resultados, 'valor');
    
    $dados_grafico_json = json_encode([
        'type' => 'bar',
        'labels' => $labels,
        'data' => $data,
        'title' => $titulo_grafico
    ]);
}

?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Financeiro</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/js/all.min.js"></script>
    
    <link rel="shortcut icon" href="src/img/icon-painel.png" type="image/x-icon">

    <link rel="stylesheet" href="public/css/dashboard.css">
</head>
<body>

<div class="container">
    <h1>Dashboard Financeiro</h1>
    
    <p class="balanco-geral">**Balanço Líquido TOTAL:** <span style="font-weight: bold; color: <?= $balanco_liquido_geral >= 0 ? 'green' : 'red'; ?>;">
            R$ <?= $balanco_formatado_geral; ?>
        </span>
    </p>

    <form action="" method="get" class="filtro-data">
        <label for="id_tipo_grafico">Mostrar:</label>
        <select name="tipo_grafico" id="id_tipo_grafico">
            <option value="balanco_mensal" <?= ($tipo_grafico_selecionado === 'balanco_mensal') ? 'selected' : ''; ?>>Balanço Mensal (Linha)</option>
            <option value="despesas_categoria" <?= ($tipo_grafico_selecionado === 'despesas_categoria') ? 'selected' : ''; ?>>Despesas por Categoria (Pizza)</option>
            <option value="dias_recorrentes" <?= ($tipo_grafico_selecionado === 'dias_recorrentes') ? 'selected' : ''; ?>>Balanço por Dia do Mês (Barra)</option>
        </select>
        
        <label for="id_data_inicio">De</label>
        <input type="date" name="data_inicio" id="id_data_inicio" value="<?= $data_inicio_filtro ?>">
        <label for="id_data_fim">Até</label>
        <input type="date" name="data_fim" id="id_data_fim" value="<?= $data_fim_filtro ?>">
        
        <button type="submit"><i class="fa-solid fa-chart-line"></i> Gerar Gráfico</button>
        <a href="dashboard.php">Redefinir Filtros</a>
    </form>

    <div class="chart-box">
        <h2 id="chart-title"><?= $titulo_grafico ?></h2>
        <div id="chart-container">
            <canvas id="mainChart"></canvas>
        </div>
    </div>
</div>

<script>
    const graphData = <?= $dados_grafico_json ?>;
    let mainChart;

    function renderChart(data) {
        if (mainChart) mainChart.destroy();
        
        const ctx = document.getElementById('mainChart').getContext('2d');
        const chartType = data.type;
        const labels = data.labels;
        const values = data.data;

        let chartConfig = {
            type: chartType,
            data: {
                labels: labels,
                datasets: [{
                    label: data.title,
                    data: values,
                    borderWidth: 1,
                    ...((chartType === 'line' || chartType === 'bar') ? 
                        { 
                            backgroundColor: (chartType === 'line' ? 'rgba(0, 123, 255, 0.3)' : (values.map(v => v >= 0 ? 'rgba(40, 167, 69, 0.7)' : 'rgba(220, 53, 69, 0.7)'))),
                            borderColor: (chartType === 'line' ? '#007bff' : 'white'),
                            fill: (chartType === 'line' ? true : false),
                            tension: (chartType === 'line' ? 0.2 : 0)
                        } : 
                        {
                            backgroundColor: data.backgroundColor,
                            hoverOffset: 4
                        }
                    )
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: (chartType === 'pie' ? 'right' : 'top') },
                    title: { display: false }
                },
                scales: {
                    y: (chartType === 'pie' ? { display: false } : { beginAtZero: false, title: { display: true, text: 'Valor (R$)' } }),
                    x: (chartType === 'pie' ? { display: false } : {})
                }
            }
        };

        mainChart = new Chart(ctx, chartConfig);
    }

    document.addEventListener('DOMContentLoaded', function() {
        if (graphData && graphData.data && graphData.data.length > 0) {
            renderChart(graphData);
        } else {
             document.getElementById('chart-container').innerHTML = '<p>Não há dados suficientes no período selecionado para o gráfico ' + graphData.title + '.</p>';
        }
    });
</script>

</body>
</html>
