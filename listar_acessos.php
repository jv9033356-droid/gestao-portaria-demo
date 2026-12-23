<?php
/**
 * Histórico de entradas e saídas, separado por categoria.
 */
require_once __DIR__ . '/acesso_comum.php';
exigirPortaria();

function dataFiltro(string $campo): string
{
    $valor = $_GET[$campo] ?? '';
    $data = is_string($valor) ? DateTimeImmutable::createFromFormat('!Y-m-d', $valor) : false;
    return $data && $data->format('Y-m-d') === $valor ? $valor : date('Y-m-d');
}

function textoFiltro(string $campo, string $padrao = ''): string
{
    return is_string($_GET[$campo] ?? null) ? trim($_GET[$campo]) : $padrao;
}

$categoria = strtoupper(textoFiltro('categoria', 'FUNCIONARIOS'));
if (!isset(CATEGORIAS[$categoria])) $categoria = 'FUNCIONARIOS';
$situacao = strtoupper(textoFiltro('situacao'));
$busca = textoFiltro('busca');
$dataInicio = dataFiltro('data_inicio');
$dataFim = dataFiltro('data_fim');

$onde = ['r.entrada_em >= ?', 'r.entrada_em < DATE_ADD(?, INTERVAL 1 DAY)'];
$parametros = [$dataInicio, $dataFim];

if ($tipos = CATEGORIAS[$categoria][1]) {
    $onde[] = 'p.tipo IN (' . implode(',', array_fill(0, count($tipos), '?')) . ')';
    array_push($parametros, ...$tipos);
}
$filtrosSituacao = [
    'DENTRO' => 'r.saida_em IS NULL AND r.encerrado_sem_saida_em IS NULL',
    'SAIU' => 'r.saida_em IS NOT NULL',
    'INCOMPLETO' => 'r.encerrado_sem_saida_em IS NOT NULL',
];
if (isset($filtrosSituacao[$situacao])) $onde[] = $filtrosSituacao[$situacao];
if ($busca !== '') {
    $onde[] = "CONCAT_WS(' ', p.nome, p.matricula, p.documento, p.documento_normalizado, p.departamento, p.fornecedor, v.placa, v.marca, v.modelo) LIKE ?";
    $parametros[] = '%' . addcslashes($busca, '%_\\') . '%';
}

$stmt = $pdo->prepare('
    SELECT r.*, p.nome, p.tipo, p.matricula, p.departamento, p.fornecedor, v.placa, v.marca, v.modelo,
           TIMESTAMPDIFF(MINUTE, r.entrada_em, COALESCE(r.saida_em, NOW())) AS minutos
    FROM acesso_registros r
    INNER JOIN acesso_pessoas p ON p.id = r.pessoa_id
    LEFT JOIN acesso_veiculos v ON v.id = r.veiculo_id
    WHERE ' . implode(' AND ', $onde) . '
    ORDER BY r.entrada_em DESC, r.id DESC
');
$stmt->execute($parametros);
$acessos = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totais = ['DENTRO' => 0, 'SAIU' => 0, 'INCOMPLETO' => 0];
foreach ($acessos as &$a) {
    $a['situacao'] = match (true) {
        $a['saida_em'] !== null => 'SAIU',
        $a['encerrado_sem_saida_em'] !== null => 'INCOMPLETO',
        default => 'DENTRO',
    };
    $totais[$a['situacao']]++;
    $a['permanencia'] = $a['situacao'] === 'INCOMPLETO'
        ? '-'
        : intdiv((int) $a['minutos'], 60) . 'h ' . ((int) $a['minutos'] % 60) . 'min';
    $a['descricao'] = implode(' · ', array_filter([
        $a['departamento'] ?: TIPOS_PESSOA[$a['tipo']],
        $a['fornecedor'],
        $a['placa'] ? "{$a['marca']} {$a['modelo']} {$a['placa']}" : null,
    ]));
}
unset($a);

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=relatorio_acessos.csv');
    // Impede que o Excel interprete um texto cadastrado como fórmula.
    $seguro = static fn($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : $v;
    $saida = fopen('php://output', 'w');
    fwrite($saida, "\xEF\xBB\xBF");
    fputcsv($saida, ['ID', 'Nome', 'Tipo', 'Matricula', 'Placa', 'Entrada', 'Saida', 'Situacao', 'Permanencia', 'Local entrada', 'Local saida'], ';');
    foreach ($acessos as $a) {
        fputcsv($saida, array_map($seguro, [
            $a['id'], $a['nome'], TIPOS_PESSOA[$a['tipo']], $a['matricula'], $a['placa'], $a['entrada_em'], $a['saida_em'],
            $a['situacao'], $a['situacao'] === 'INCOMPLETO' ? '' : $a['permanencia'], $a['local_entrada'], $a['local_saida'],
        ]), ';');
    }
    exit;
}

$url = static fn(array $extra): string => '?' . http_build_query(array_merge([
    'categoria' => $categoria, 'situacao' => $situacao, 'busca' => $busca,
    'data_inicio' => $dataInicio, 'data_fim' => $dataFim,
], $extra));
$dataHora = static fn(?string $v): string => $v ? date('d/m/Y H:i:s', strtotime($v)) : '-';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Histórico de Acessos</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap');

:root {
    --p: #12365a;
    --a: #087bb5;
    --verde: #4ade80;
    --vermelho: #fb7185;
    --cinza: #94a3b8;

    --bg: #0b2440;
    --surface: #193553;
    --surface2: #1c3959;
    --linha: #172e49;
    --borda: #35516d;
    --texto: #eef5fc;
    --muted: #a9bfd5;
    --dourado: #f5a623;
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 14px 10px;
    background: var(--bg) url('background.svg')
        center center / cover fixed no-repeat;
    font-family: Roboto, sans-serif;
    color: var(--texto);
}

.card {
    width: 100%;
    max-width: none;
    margin: 0 auto;
    background: rgba(12, 40, 68, .96);
    border: 1px solid var(--borda);
    border-radius: 12px;
    padding: 22px;
    box-shadow: 0 8px 25px rgba(0, 0, 0, .20);
}

h1 {
    margin: 0 0 12px;
    color: #f1f7ff;
    text-align: center;
    font-size: 25px;
    font-weight: 700;
}

.subtitulo {
    margin: -5px 0 22px;
    color: var(--muted);
    text-align: center;
    font-size: 13px;
}

.status-coletor {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    color: var(--verde);
    font-size: .86rem;
    font-weight: 700;
}

.status-coletor::before {
    content: '';
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: var(--verde);
}

.resumo {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 18px;
}

.resumo-card {
    padding: 15px 18px;
    background: var(--surface);
    border: 1px solid var(--borda);
    border-top: 3px solid var(--dourado);
    border-radius: 9px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, .12);
    transition: border-color .2s;
}

.resumo-card:hover {
    border-color: #5e7894;
}

.resumo-label {
    color: var(--muted);
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
}

.resumo-valor {
    margin-top: 6px;
    color: #ffffff;
    font-size: 27px;
    font-weight: 700;
}

.nav {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 40px;
    padding: 10px 15px;
    background: var(--a);
    border: 1px solid #258dc2;
    border-radius: 6px;
    color: #ffffff;
    font-family: inherit;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    text-align: center;
    white-space: nowrap;
    cursor: pointer;
    transition: background .2s, border-color .2s;
}

.btn:hover {
    background: #0a5c92;
    border-color: var(--dourado);
}

.btn-categoria.ativo {
    background: #075078;
    border-color: var(--dourado);
    box-shadow: 0 0 0 2px rgba(245, 166, 35, .14);
}

.filters {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr auto;
    align-items: center;
    gap: 10px;
    margin: 18px 0;
}

.filters input,
.filters select {
    width: 100%;
    min-width: 0;
    min-height: 41px;
    padding: 10px 12px;
    background: var(--surface);
    border: 1px solid #46637e;
    border-radius: 7px;
    color: var(--texto);
    font-family: inherit;
    font-size: 13px;
    transition: border-color .2s, box-shadow .2s;
}

.filters input::placeholder {
    color: var(--muted);
}

.filters input:focus,
.filters select:focus {
    outline: none;
    border-color: var(--dourado);
    box-shadow: 0 0 0 2px rgba(245, 166, 35, .16);
}

.filters input[type="date"] {
    color-scheme: dark;
}

.filters select option {
    background: var(--surface);
    color: var(--texto);
}

.filters .btn {
    min-height: 41px;
}

.table {
    overflow: auto;
    max-height: 66vh;
    min-height: 160px;
    background: var(--linha);
    border: 1px solid var(--borda);
    border-radius: 9px;
    scrollbar-color: #46637e #172e49;
    scrollbar-width: thin;
}

table {
    width: 100%;
    border-collapse: collapse;
    background: var(--linha);
}

th,
td {
    padding: 10px 12px;
    font-size: 12px;
    text-align: left;
    vertical-align: middle;
    white-space: nowrap;
}

th {
    position: sticky;
    top: 0;
    z-index: 2;
    background: #087bb5;
    border-bottom: 2px solid var(--dourado);
    color: #ffffff;
    font-weight: 700;
}

td {
    background: #172e49;
    border-bottom: 1px solid var(--borda);
    color: var(--texto);
}

tbody tr:nth-child(even) td {
    background: #1c3959;
}

tbody tr:hover td {
    background: #285072;
}

.colaborador {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 225px;
}

.foto,
.sem-foto {
    width: 44px;
    height: 44px;
    min-width: 44px;
    border: 2px solid #dba34a;
    border-radius: 50%;
    background: #263953;
}

.foto {
    display: block;
    object-fit: cover;
}

.sem-foto {
    display: flex;
    align-items: center;
    justify-content: center;
    color: #b9c9dd;
    font-size: 16px;
    font-weight: 700;
}

.nome {
    color: #f2f7fd;
    font-size: 12px;
    font-weight: 700;
}

.departamento {
    margin-top: 4px;
    color: var(--muted);
    font-size: 11px;
}

.origem {
    color: var(--muted);
    font-size: 11px;
}

.badge {
    display: inline-flex;
    align-items: center;
    padding: 5px 9px;
    border-radius: 14px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.dentro {
    background: #174b72;
    color: #b8e1ff;
}

.saiu {
    background: #184a39;
    color: #9df1b8;
}

.incompleto {
    background: #66501f;
    color: #ffe6a1;
}

.vazio {
    padding: 30px !important;
    color: var(--muted);
    text-align: center;
}

@media (max-width: 1100px) {
    .filters {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .filters input:first-of-type {
        grid-column: 1 / -1;
    }

    .filters .btn {
        width: 100%;
    }
}

@media (max-width: 900px) {
    body {
        padding: 8px;
    }

    .card {
        padding: 14px;
    }

    .resumo {
        gap: 8px;
    }

    .resumo-card {
        padding: 12px;
    }

    .table {
        max-height: 65vh;
    }

    table {
        min-width: 1000px;
    }
}

@media (max-width: 650px) {
    h1 {
        font-size: 21px;
    }

    .subtitulo {
        font-size: 12px;
    }

    .resumo {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 6px;
    }

    .resumo-card {
        padding: 10px 8px;
    }

    .resumo-label {
        font-size: 9px;
    }

    .resumo-valor {
        font-size: 22px;
    }

    .filters {
        grid-template-columns: 1fr;
    }

    .filters input:first-of-type {
        grid-column: auto;
    }

    .nav {
        justify-content: flex-start;
        gap: 7px;
    }

    .btn {
        font-size: 11px;
        padding: 9px 11px;
    }
}
</style>
</head>
<body>
<main class="card">
    <h1>Histórico de Entradas e Saídas</h1>
    <div class="subtitulo">
        <span class="status-coletor">Atualização automática a cada 5 segundos</span>
    </div>

    <div class="resumo" id="resumo">
        <div class="resumo-card">
            <div class="resumo-label">Dentro agora</div>
            <div class="resumo-valor"><?= $totais['DENTRO'] ?></div>
        </div>
        <div class="resumo-card">
            <div class="resumo-label">Entradas no período</div>
            <div class="resumo-valor"><?= count($acessos) ?></div>
        </div>
        <div class="resumo-card">
            <div class="resumo-label">Saídas no período</div>
            <div class="resumo-valor"><?= $totais['SAIU'] ?></div>
        </div>
    </div>

    <div class="nav">
        <a class="btn" href="controle_acesso.php">Novo acesso</a>
        <a class="btn" href="livro_ocorrencias.php">Ocorrências</a>
    </div>

    <div class="nav" style="justify-content:flex-start; margin:18px 0 8px;">
        <?php foreach (CATEGORIAS as $chave => [$rotulo]): ?>
            <a class="btn btn-categoria <?= $categoria === $chave ? 'ativo' : '' ?>" href="<?= h($url(['categoria' => $chave])) ?>"><?= h($rotulo) ?></a>
        <?php endforeach; ?>
    </div>

    <form class="filters">
        <input type="hidden" name="categoria" value="<?= h($categoria) ?>">
        <input name="busca" placeholder="Nome, matrícula, departamento, CPF, RG ou veículo" value="<?= h($busca) ?>">
        <select name="situacao">
            <?php foreach (['' => 'Todas as situações', 'DENTRO' => 'Dentro', 'SAIU' => 'Saiu', 'INCOMPLETO' => 'Saída não registrada'] as $valor => $rotulo): ?>
                <option value="<?= $valor ?>" <?= $situacao === $valor ? 'selected' : '' ?>><?= $rotulo ?></option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="data_inicio" value="<?= h($dataInicio) ?>">
        <input type="date" name="data_fim" value="<?= h($dataFim) ?>">
        <button class="btn">Filtrar</button>
    </form>

    <div class="nav" style="margin-bottom:12px">
        <a class="btn" href="<?= h($url(['export' => 'csv'])) ?>">Exportar CSV</a>
    </div>

    <div class="table" id="tabela">
        <table>
            <thead>
                <tr>
                    <th>Pessoa</th>
                    <th>Matrícula</th>
                    <th>Entrada</th>
                    <th>Saída</th>
                    <th>Permanência</th>
                    <th>Local entrada</th>
                    <th>Local saída</th>
                    <th>Situação</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$acessos): ?>
                <tr><td colspan="8" class="vazio">Nenhum acesso encontrado.</td></tr>
            <?php endif; ?>
            <?php foreach ($acessos as $a): ?>
                <tr>
                    <td>
                        <div class="colaborador">
                            <div class="sem-foto"><?= h(mb_substr($a['nome'], 0, 1)) ?></div>
                            <div>
                                <div class="nome"><?= h($a['nome']) ?></div>
                                <div class="departamento"><?= h($a['descricao']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td><?= h($a['matricula'] ?: '-') ?></td>
                    <td><?= $dataHora($a['entrada_em']) ?></td>
                    <td><?= $a['situacao'] === 'INCOMPLETO' ? '<strong>NÃO REGISTRADA</strong>' : $dataHora($a['saida_em']) ?></td>
                    <td><?= h($a['permanencia']) ?></td>
                    <td><?= h($a['local_entrada']) ?></td>
                    <td><?= h($a['local_saida'] ?: '-') ?></td>
                    <td><span class="badge <?= strtolower($a['situacao']) ?>"><?= $a['situacao'] ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>

<script>
// Atualiza só os números e a tabela, sem mexer nos filtros.
setInterval(async () => {
    if (document.hidden) return;
    try {
        const r = await fetch(location.href, { cache: 'no-store', credentials: 'same-origin' });
        if (!r.ok || r.redirected) return;
        const novo = new DOMParser().parseFromString(await r.text(), 'text/html');
        ['resumo', 'tabela'].forEach(id => {
            const atual = novo.getElementById(id);
            if (atual) document.getElementById(id).innerHTML = atual.innerHTML;
        });
    } catch (e) {
        console.error('Falha ao atualizar os acessos:', e);
    }
}, 5000);
</script>
</body>
</html>
