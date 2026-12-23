<?php
// PACOTE AJUSTADO V3: SCROLL INTERNO, CABECALHO FIXO E ESPACAMENTOS REVISADOS.
session_start();
if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/db.php';

// Filtros
$where = [];
$params = [];

// Busca geral
$search = $_GET['search'] ?? '';
if ($search) {
    $where[] = "(id = :id_search OR 
        occurrenceDate LIKE :search OR 
        occurrenceTime LIKE :search OR 
        location LIKE :search OR 
        securityOfficer LIKE :search OR 
        description LIKE :search OR 
        involvedPeople LIKE :search OR 
        involvedVehicles LIKE :search OR 
        actionsTaken LIKE :search OR 
        status LIKE :search OR 
        operationalLeadNotified LIKE :search)";
    $params[':search'] = "%$search%";
    $params[':id_search'] = $search;
}

// Filtros individuais
$columns = [
    'id', 'occurrenceDate', 'occurrenceTime', 'location', 'securityOfficer', 'description',
    'involvedPeople', 'involvedVehicles', 'actionsTaken', 'status', 'operationalLeadNotified'
];
foreach ($columns as $col) {
    if (!empty($_GET[$col])) {
        $where[] = "$col LIKE :$col";
        $params[":$col"] = "%{$_GET[$col]}%";
    }
}

$sql = "SELECT * FROM ocorrencias";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$ocorrencias = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Gera valores únicos para cada coluna para os selects
$uniqueValues = [];
foreach ($columns as $col) {
    $stmt = $pdo->query("SELECT DISTINCT $col FROM ocorrencias ORDER BY $col");
    $uniqueValues[$col] = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Exportar CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=relatorio_ocorrencias.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID','Data','Hora','Local/Setor','Agente Responsável','Descrição','Pessoas Envolvidas','Veículos Envolvidos','Providências','Status','Líder Notificado']);
    foreach ($ocorrencias as $o) {
        fputcsv($output, [
            $o['id'],
            $o['occurrenceDate'],
            $o['occurrenceTime'],
            $o['location'],
            $o['securityOfficer'],
            $o['description'],
            $o['involvedPeople'],
            $o['involvedVehicles'],
            $o['actionsTaken'],
            $o['status'],
            $o['operationalLeadNotified']
        ]);
    }
    fclose($output);
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Ocorrências Registradas</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer"/>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap');
    :root {
        --primary-color: #0a3d62;
        --secondary-color: #ffffff;
        --accent-color: #00a8ff;
        --text-color: #333333;
        --border-color: #cccccc;
        --shadow-color-medium: rgba(0, 0, 0, 0.2);
    }
    body {
        font-family: 'Roboto', sans-serif;
        background: url('background.svg') no-repeat center center fixed;
        background-size: cover;
        background-blend-mode: lighten;
        color: #eee;
        padding: 24px 20px;
        display: flex;
        justify-content: center;
        align-items: flex-start;
        min-height: 100vh;
        overflow-x: hidden;
    }
    .logbook-container {
        background-color: rgba(255, 255, 255, 0.97);
        color: var(--text-color);
        padding: 28px 34px 32px;
        border-radius: 12px;
        box-shadow: 0 10px 30px var(--shadow-color-medium);
        width: 100%;
        max-width: 1400px; /* aumente aqui para 1300~1500px conforme desejar */
        margin-top: 12px;
    }
    .header-logo-title {
      display: flex;
      flex-direction: column;
      align-items: center;
      margin-bottom: 25px;
    }
    .header-logo {
      height: 60px;
      max-width: 180px;
      margin-bottom: 10px;
    }
    h1 {
        color: var(--primary-color);
        text-align: center;
        margin-bottom: 35px;
        font-weight: 700;
        font-size: 1.8rem;
        border-bottom: 3px solid var(--accent-color);
        padding-bottom: 15px;
        display: flex;
        justify-content: center;
        align-items: center;
    }
    h1 .fa-table-list {
        margin-right: 15px;
        font-size: 1.8rem;
        color: var(--primary-color);
    }
    .secondary-btn {
      display: inline-block;
      background-color: var(--accent-color);
      color: var(--primary-color);
      border: none;
      padding: 12px 18px;
      border-radius: 8px;
      font-size: 0.9rem;
      font-weight: 700;
      cursor: pointer;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
      text-transform: uppercase;
      letter-spacing: 1px;
      margin-left: 0;
      text-decoration: none;
      transition: background 0.2s, color 0.2s, transform 0.2s;
      min-width: 0;
    }
    .secondary-btn:hover {
      background-color: var(--primary-color);
      color: var(--secondary-color);
      transform: translateY(-4px) scale(1.03);
      box-shadow: 0 8px 15px rgba(0, 0, 0, 0.25);
    }
    table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 0;
        background: #fff;
        border-radius: 8px;
        min-width: 1250px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.07);
    }
    th, td {
        padding: 9px 8px;
        border-bottom: 1px solid #e0e0e0;
        text-align: left;
        font-size: 0.88rem;
        vertical-align: top;
    }
    th {
        background: var(--accent-color);
        color: #fff;
        font-weight: 700;
        text-transform: uppercase;
        position: sticky;
        top: 0;
        z-index: 4;
    }
    tr:last-child td {
        border-bottom: none;
    }
    .no-data {
        text-align: center;
        color: #888;
        font-size: 1.1rem;
        padding: 40px 0;
    }
    .button-container {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }
    .filter-row input, .filter-row select {
        width: 100%;
        padding: 4px 6px;
        font-size: 0.95rem;
        border: 1px solid #ccc;
        border-radius: 4px;
        margin-bottom: 2px;
    }
    .search-bar {
        margin-bottom: 18px;
        display: flex;
        gap: 10px;
        align-items: center;
    }
    .search-bar input[type="text"] {
        flex: 1;
        padding: 10px 12px;
        font-size: 1rem;
        border-radius: 6px;
        border: 1px solid #ccc;
    }
    .search-bar button {
        padding: 10px 22px;
        font-size: 1rem;
        border-radius: 6px;
        border: none;
        background: var(--accent-color);
        color: var(--primary-color);
        font-weight: 700;
        cursor: pointer;
        transition: background 0.2s, color 0.2s;
    }
    .search-bar button:hover {
        background: var(--primary-color);
        color: #fff;
    }
    .filter-row td {
      padding: 2px 4px !important;
      background: #eaf6fb;
      position: sticky;
      top: 44px;
      z-index: 3;
    }
    .table-responsive {
      overflow: auto;
      width: 100%;
      max-height: calc(100vh - 345px);
      min-height: 320px;
      border: 1px solid #dce4e9;
      border-radius: 8px;
      scrollbar-gutter: stable;
    }
    tbody tr:nth-child(even) { background: #f8fafb; }
    tbody tr:hover { background: #eaf6fb; }
    @media (max-width: 900px) {
      .logbook-container {
        padding: 15px 2vw;
        max-width: 100vw;
      }
      .search-bar {
        flex-direction: column;
        gap: 6px;
      }
      table, th, td {
        font-size: 0.95rem;
      }
      .header-logo {
        max-width: 120px;
        height: 40px;
      }
    }
    @media (max-width: 600px) {
      .logbook-container {
        padding: 5px 0;
        border-radius: 0;
      }
      .search-bar input[type="text"] {
        font-size: 0.95rem;
      }
      table, th, td {
        font-size: 0.85rem;
        padding: 6px 4px;
      }
      .secondary-btn, .search-bar button {
        font-size: 0.95rem;
        padding: 8px 10px;
      }
      .header-logo-title h1 {
        font-size: 1.1rem;
        padding-bottom: 8px;
      }
    }
    @media (min-width: 1200px) {
      .logbook-container {
        padding-left: 80px;
        padding-right: 80px;
      }
    }
    .limpar-btn {
      padding: 10px 12px !important;
      font-size: 1rem !important;
      margin-left: 0 !important;
    }
  </style>
</head>
<body>
  <div class="logbook-container">
    <div class="header-logo-title">
      <img src="logo.svg" alt="Logo" class="header-logo" />
      <h1><i class="fa-solid fa-table-list"></i> Ocorrências Registradas</h1>
    </div>
    <div class="button-container">
      <a href="controle_acesso.php" class="secondary-btn"><i class="fa-solid fa-door-open"></i> Controle de Acesso</a>
      <a href="livro_ocorrencias.php" class="secondary-btn"><i class="fa-solid fa-plus"></i> Nova Ocorrência</a>
      <a href="?<?= http_build_query(array_merge($_GET, ['export'=>'csv'])) ?>" class="secondary-btn" style="margin-left:10px;"><i class="fa-solid fa-file-csv"></i> Gerar Relatório CSV</a>
    </div>
    <form method="get" id="filterForm">
      <div class="search-bar">
        <input type="text" name="search" placeholder="Buscar por texto ou ID..." value="<?= htmlspecialchars($search) ?>">
        <button type="submit"><i class="fa fa-search"></i> Buscar</button>
        <a href="listar_ocorrencias.php" class="secondary-btn limpar-btn">Limpar</a>
      </div>
      <div class="table-responsive">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Data</th>
              <th>Hora</th>
              <th>Local/Setor</th>
              <th>Agente Responsável</th>
              <th>Descrição</th>
              <th>Pessoas Envolvidas</th>
              <th>Veículos Envolvidos</th>
              <th>Providências</th>
              <th>Status</th>
              <th>Líder Notificado</th>
            </tr>
            <tr class="filter-row">
              <?php foreach ($columns as $col): ?>
                <td>
                  <select name="<?= $col ?>" style="width:100%;padding:4px 6px;">
                    <option value="">Todos</option>
                    <?php foreach ($uniqueValues[$col] as $val): ?>
                      <?php if ($val === null || $val === '') continue; ?>
                      <option value="<?= htmlspecialchars($val) ?>" <?= (($_GET[$col] ?? '') === $val) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($val) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </td>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
          <?php if (empty($ocorrencias)): ?>
            <tr><td colspan="11" class="no-data">Nenhuma ocorrência encontrada.</td></tr>
          <?php else: foreach ($ocorrencias as $o): ?>
            <tr>
              <td><?= htmlspecialchars($o['id']) ?></td>
              <td><?= htmlspecialchars($o['occurrenceDate']) ?></td>
              <td><?= htmlspecialchars($o['occurrenceTime']) ?></td>
              <td><?= htmlspecialchars($o['location']) ?></td>
              <td><?= htmlspecialchars($o['securityOfficer']) ?></td>
              <td><?= nl2br(htmlspecialchars($o['description'])) ?></td>
              <td><?= htmlspecialchars($o['involvedPeople']) ?></td>
              <td><?= htmlspecialchars($o['involvedVehicles']) ?></td>
              <td><?= nl2br(htmlspecialchars($o['actionsTaken'])) ?></td>
              <td><?= htmlspecialchars($o['status']) ?></td>
              <td><?= htmlspecialchars($o['operationalLeadNotified']) ?></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </form>
  </div>
  <script>
  document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('#filterForm select').forEach(function(sel) {
      sel.addEventListener('change', function() {
        document.getElementById('filterForm').submit();
      });
    });
  });
  </script>
</body>

</html>
