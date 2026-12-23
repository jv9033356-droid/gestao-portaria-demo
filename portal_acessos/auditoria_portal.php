<?php
/**
 * Auditoria do Portal de Acessos - painel independente, somente leitura.
 * Coloque este arquivo na mesma pasta de conexao.php.
 * Acesso restrito ao perfil de administrador.
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Frame-Options: DENY');

$usuarioLogado = strtolower(trim((string) ($_SESSION['usuario'] ?? '')));
$perfil = strtolower(trim((string) ($_SESSION['tipoUsuario'] ?? '')));

if ($usuarioLogado === '') {
    http_response_code(401);
    exit('Sessão não identificada. Entre no sistema antes de acessar a auditoria.');
}
if ($perfil !== 'admin') {
    http_response_code(403);
    exit('Acesso não autorizado ao painel de auditoria.');
}

function h($valor): string {
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function dataBr($valor): string {
    if (!$valor) return '—';
    try { return (new DateTimeImmutable((string) $valor))->format('d/m/Y H:i:s'); }
    catch (Throwable $e) { return '—'; }
}
function dataValida($valor): bool {
    if (!is_string($valor)) return false;
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
    return $d !== false && $d->format('Y-m-d') === $valor;
}
function nomeAcao($acao): string {
    return [
        'CADASTRO' => 'Cadastro',
        'EDICAO' => 'Alteração',
        'CONFIRMACAO' => 'Comparecimento',
        'AUSENCIA' => 'Ausência',
        'CANCELAMENTO' => 'Cancelamento',
    ][$acao] ?? 'Evento';
}
function rotuloCampo($campo): string {
    return [
        'nome_completo'=>'Nome completo',
        'documento'=>'Documento',
        'tipo_documento'=>'Tipo de documento',
        'data_agendada'=>'Data agendada',
        'horario_agendado'=>'Horário agendado',
        'responsavel'=>'Responsável',
        'status'=>'Status',
        'tipo_atendimento'=>'Tipo de atendimento',
        'observacoes_internas'=>'Observações internas',
    ][$campo] ?? str_replace('_', ' ', (string) $campo);
}

function valorProtegido($campo, $valor): string
{
    if ($valor === null || $valor === '') {
        return '—';
    }

    $texto = (string) $valor;

    // Documento: exibe somente os 4 últimos caracteres.
    if ($campo === 'documento') {
        $limpo = preg_replace('/[^a-zA-Z0-9]/', '', $texto);

        if ($limpo === '') {
            return 'Documento não informado';
        }

        return '••••••' . substr($limpo, -4);
    }

    // Observações internas: permite conferir a alteração
    // para usuários autorizados do painel de auditoria.
    if ($campo === 'observacoes_internas') {
        return $texto;
    }

    // Demais campos: exibe anterior e novo.
    return mb_strlen($texto, 'UTF-8') > 150
        ? mb_substr($texto, 0, 150, 'UTF-8') . '…'
        : $texto;
}

$hoje = date('Y-m-d');
$inicio = (string) ($_GET['inicio'] ?? date('Y-m-01'));
$fim = (string) ($_GET['fim'] ?? $hoje);
$filtroAcao = (string) ($_GET['acao'] ?? 'TODOS');
$filtroUsuario = trim((string) ($_GET['usuario'] ?? ''));
$filtroPessoa = trim((string) ($_GET['pessoa'] ?? ''));
$filtroId = trim((string) ($_GET['id'] ?? ''));
$acoes = ['TODOS', 'CADASTRO', 'EDICAO', 'CONFIRMACAO', 'AUSENCIA', 'CANCELAMENTO'];
$erro = '';
$eventos = [];
$resumo = ['CADASTRO'=>0, 'EDICAO'=>0, 'CONFIRMACAO'=>0, 'AUSENCIA'=>0, 'CANCELAMENTO'=>0];
$limite = 500;

if (!dataValida($inicio) || !dataValida($fim) || $inicio > $fim) {
    $erro = 'Informe um período válido.';
} elseif (!in_array($filtroAcao, $acoes, true)) {
    $erro = 'Filtro de ação inválido.';
} elseif ($filtroId !== '' && (!ctype_digit($filtroId) || strlen($filtroId) > 10)) {
    $erro = 'ID de agendamento inválido.';
} else {
    try {
        require_once __DIR__ . '/conexao.php';
        if (!isset($pdo) || !($pdo instanceof PDO)) {
            throw new RuntimeException('A conexão $pdo não está disponível.');
        }
        // Eventos de cadastro/comparecimento vêm dos carimbos já existentes.
        // Alterações e ausências vêm da auditoria. Evita duplicar confirmações
        // e cancelamentos eventualmente registrados também como alteração de status.
        $sql = "
            SELECT * FROM (
                SELECT
                    a.id AS agendamento_id,
                    a.nome_completo AS pessoa,
                    a.tipo_atendimento,
                    a.cadastrado_por AS usuario,
                    'CADASTRO' AS acao,
                    'cadastro' AS campo,
                    NULL AS valor_anterior,
                    NULL AS valor_novo,
                    a.criado_em AS momento,
                    CONCAT('C-', a.id) AS evento_id
                FROM portal_acessos_agendamentos a
                WHERE a.cadastrado_por IS NOT NULL AND a.criado_em IS NOT NULL

                UNION ALL

                SELECT
                    a.id, a.nome_completo, a.tipo_atendimento,
                    a.confirmado_por, 'CONFIRMACAO', 'status',
                    'AGUARDANDO', 'COMPARECEU', a.confirmado_em,
                    CONCAT('P-', a.id)
                FROM portal_acessos_agendamentos a
                WHERE a.confirmado_em IS NOT NULL
                  AND a.confirmado_por IS NOT NULL

                UNION ALL

                SELECT
                    a.id, a.nome_completo, a.tipo_atendimento,
                    au.usuario,
                    CASE
                        WHEN au.campo = 'status' AND au.valor_novo = 'AUSENTE' THEN 'AUSENCIA'
                        WHEN au.campo = 'status' AND au.valor_novo = 'CANCELADO' THEN 'CANCELAMENTO'
                        ELSE 'EDICAO'
                    END,
                    au.campo, au.valor_anterior, au.valor_novo,
                    au.alterado_em, CONCAT('A-', au.id)
                FROM portal_acessos_auditoria au
                INNER JOIN portal_acessos_agendamentos a ON a.id = au.agendamento_id
                WHERE NOT (au.campo = 'status' AND au.valor_novo = 'COMPARECEU'
                           AND a.confirmado_em IS NOT NULL)
            ) eventos
            WHERE momento >= :inicio
              AND momento < DATE_ADD(:fim, INTERVAL 1 DAY)
        ";
        $params = [':inicio'=>$inicio, ':fim'=>$fim];
        if ($filtroAcao !== 'TODOS') {
            $sql .= ' AND acao = :acao';
            $params[':acao'] = $filtroAcao;
        }
        if ($filtroUsuario !== '') {
            $sql .= ' AND usuario LIKE :usuario';
            $params[':usuario'] = '%' . $filtroUsuario . '%';
        }
        if ($filtroPessoa !== '') {
            $sql .= ' AND pessoa LIKE :pessoa';
            $params[':pessoa'] = '%' . $filtroPessoa . '%';
        }
        if ($filtroId !== '') {
            $sql .= ' AND agendamento_id = :id';
            $params[':id'] = (int)$filtroId;
        }
        $sql .= ' ORDER BY momento DESC, evento_id DESC LIMIT ' . $limite;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $eventos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($eventos as $e) {
            if (isset($resumo[$e['acao']])) $resumo[$e['acao']]++;
        }
    } catch (Throwable $e) {
        error_log('[Auditoria Portal] ' . $e->getMessage());
        $erro = 'Não foi possível carregar a auditoria. Confira a conexão e a estrutura do banco.';
    }
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Auditoria | Portal de Acessos</title>
<style>
:root{color-scheme:dark;--bg:#133b73;--panel:#0c294e;--panel2:#153f76;--line:#477bab;--txt:#f4f8ff;--muted:#bfd1e9;--gold:#f4b52d;--blue:#2284f4}
*{box-sizing:border-box}body{margin:0;min-height:100vh;background:radial-gradient(ellipse at 20% 0%,#1d5897 0%,#153c73 45%,#08264a 100%);font:14px/1.5 system-ui,-apple-system,'Segoe UI',sans-serif;color:var(--txt)}
.top{padding:22px clamp(18px,4vw,58px);background:linear-gradient(100deg,#092650,#164b86);border-bottom:1px solid #c39a4e;display:flex;justify-content:space-between;gap:16px;align-items:center;flex-wrap:wrap}.brand{font-weight:800;letter-spacing:.045em;font-size:16px}.brand small{display:block;font-weight:400;letter-spacing:0;color:var(--muted)}.user{font-weight:700;color:#ffd06b}
.main{max-width:1500px;margin:auto;padding:28px 22px 65px}.heading{margin-bottom:20px}.heading h1{font-size:29px;margin:0}.heading p{color:var(--muted);margin:4px 0}
.cards{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:13px;margin:22px 0}.card,.panel{background:linear-gradient(145deg,rgba(17,56,104,.97),rgba(7,29,61,.98));border:1px solid rgba(145,190,234,.5);border-top:3px solid var(--gold);border-radius:13px;box-shadow:0 14px 32px rgba(3,16,38,.22)}.card{padding:19px}.card strong{display:block;font-size:30px;line-height:1.2}.card span{color:var(--muted);font-size:12px}.panel{padding:21px}.panel h2{margin:0 0 13px;font-size:19px}.filters{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:12px;margin-bottom:18px}.filter{display:flex;flex-direction:column;gap:5px}.filter label{font-size:12px;color:var(--muted);font-weight:650}.filter input,.filter select{min-width:0;width:100%;background:#071d3c;color:var(--txt);border:1px solid #5b8ec5;border-radius:8px;padding:10px;min-height:42px}.filters .action{display:flex;align-items:flex-end}.btn{display:inline-flex;align-items:center;justify-content:center;width:100%;min-height:42px;border-radius:8px;border:1px solid #67a4e7;background:#1479ee;color:#fff;font-weight:700;cursor:pointer}.btn:hover{background:#328fff}.notice{font-size:12px;color:var(--muted);margin:8px 0 16px}.error{padding:12px 15px;background:#6c2838;color:#ffe5e8;border-radius:8px;margin-bottom:16px}.scroll{overflow-x:auto}table{border-collapse:collapse;width:100%;min-width:900px}th{text-align:left;background:#1b4b86;color:#fff;font-size:11px;letter-spacing:.04em;padding:13px 12px;border-bottom:2px solid var(--gold)}td{padding:13px 12px;font-size:13px;border-bottom:1px solid rgba(143,190,234,.21);vertical-align:top}tbody tr:hover{background:rgba(47,105,171,.22)}.sub{font-size:11px;color:var(--muted);margin-top:3px}.pill{display:inline-block;padding:4px 9px;border-radius:30px;font-size:11px;font-weight:750;white-space:nowrap}.CADASTRO{background:#1c5289;color:#d3eaff}.EDICAO{background:#54401f;color:#ffdf88}.CONFIRMACAO{background:#134936;color:#90edbb}.AUSENCIA{background:#55283a;color:#ffbac4}.CANCELAMENTO{background:#583149;color:#ffc4d7}.changes{font-size:12px;max-width:420px;overflow-wrap:anywhere}.before{color:#ffb7c1}.after{color:#91e9bd}.empty{padding:24px;text-align:center;color:var(--muted)}
@media(max-width:1150px){.cards{grid-template-columns:repeat(3,minmax(0,1fr))}.filters{grid-template-columns:repeat(3,minmax(0,1fr))}}@media(max-width:650px){.main{padding:20px 12px}.heading h1{font-size:23px}.cards{grid-template-columns:repeat(2,minmax(0,1fr))}.filters{grid-template-columns:repeat(2,minmax(0,1fr))}.filters .action{grid-column:1/-1}.panel{padding:13px}.top{padding:17px}}
.linha-auditoria {
    cursor: pointer;
    transition: background 0.2s;
}

.linha-auditoria:hover,
.linha-auditoria:focus-visible {
    background: rgba(43, 112, 192, 0.45);
    outline: 1px solid var(--gold);
}

.modal-auditoria {
    width: min(580px, calc(100% - 28px));
    max-height: 90vh;
    overflow-y: auto;
    padding: 26px;
    background: linear-gradient(145deg, #153a69, #09264a);
    color: #ffffff;
    border: 1px solid #6496cb;
    border-top: 4px solid #f4b52d;
    border-radius: 16px;
    box-shadow: 0 25px 70px rgba(0, 0, 0, 0.65);
}

.modal-auditoria::backdrop {
    background: rgba(2, 10, 27, 0.85);
    backdrop-filter: blur(5px);
}

.modal-topo {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    border-bottom: 1px solid #457bac;
    padding-bottom: 15px;
    margin-bottom: 18px;
}

.modal-topo h2 {
    margin: 0;
    font-size: 21px;
}

.modal-topo p {
    color: #bdd1e7;
    margin: 5px 0 0;
}

.modal-fechar {
    background: transparent;
    border: none;
    color: #ffffff;
    font-size: 28px;
    cursor: pointer;
}

.modal-conteudo {
    display: grid;
    gap: 16px;
    margin-bottom: 22px;
}

.modal-campo span,
.modal-comparacao span {
    display: block;
    font-size: 12px;
    color: #bdd1e7;
    margin-bottom: 5px;
}

.modal-campo strong,
.modal-comparacao strong {
    display: block;
    font-size: 15px;
    overflow-wrap: anywhere;
}

.modal-comparacao {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}

.modal-comparacao > div {
    padding: 14px;
    background: #071e3d;
    border: 1px solid #457bac;
    border-radius: 9px;
}

#modalAnterior {
    color: #ffb7c1;
}

#modalNovo {
    color: #91e9bd;
}

@media (max-width: 480px) {
    .modal-comparacao {
        grid-template-columns: 1fr;
    }

    .modal-auditoria {
        padding: 18px;
    }
}
</style>
</head>
<body>
<header class="top"><div class="brand">🛡 PORTAL DE ACESSOS <small>Painel administrativo de auditoria e rastreabilidade</small></div><div class="user">ACESSO RESTRITO &nbsp;|&nbsp; <?= h($usuarioLogado) ?></div></header>
<main class="main">
    <div class="heading"><h1>Auditoria — Portal de Acessos</h1><p>Quem realizou a ação, qual pessoa foi afetada, o que mudou e quando.</p></div>
    <?php if ($erro): ?><div class="error" role="alert"><?= h($erro) ?></div><?php endif; ?>
    <section class="cards" aria-label="Indicadores do período e filtros">
        <?php foreach (['CADASTRO'=>'Cadastros','EDICAO'=>'Alterações','CONFIRMACAO'=>'Comparecimentos','AUSENCIA'=>'Ausências','CANCELAMENTO'=>'Cancelamentos'] as $key=>$label): ?>
        <div class="card"><strong><?= (int)$resumo[$key] ?></strong><span><?= h($label) ?></span></div>
        <?php endforeach; ?>
    </section>
    <section class="panel">
        <h2>Histórico detalhado de atividades</h2>
        <form method="get" class="filters" autocomplete="off">
            <div class="filter"><label for="inicio">De</label><input id="inicio" type="date" name="inicio" value="<?= h($inicio) ?>" required></div>
            <div class="filter"><label for="fim">Até</label><input id="fim" type="date" name="fim" value="<?= h($fim) ?>" required></div>
            <div class="filter"><label for="acao">Ação</label><select id="acao" name="acao"><?php foreach ($acoes as $ac): ?><option value="<?= h($ac) ?>" <?= $filtroAcao===$ac?'selected':'' ?>><?= h($ac==='TODOS'?'Todas':nomeAcao($ac)) ?></option><?php endforeach; ?></select></div>
            <div class="filter"><label for="usuario">Usuário responsável</label><input id="usuario" type="search" maxlength="100" name="usuario" placeholder="Ex.: rh" value="<?= h($filtroUsuario) ?>"></div>
            <div class="filter"><label for="pessoa">Pessoa afetada</label><input id="pessoa" type="search" maxlength="100" name="pessoa" placeholder="Nome do candidato" value="<?= h($filtroPessoa) ?>"></div>
            <div class="filter"><label for="id">ID agendamento</label><input id="id" type="text" inputmode="numeric" maxlength="10" name="id" placeholder="Ex.: 27" value="<?= h($filtroId) ?>"></div>
            <div class="action" style="grid-column:1/-1;justify-self:end;width:min(100%,200px)"><button class="btn" type="submit">Filtrar registros</button></div>
        </form>
        <p class="notice">Somente leitura. Documentos e observações internas permanecem protegidos. Exibindo até <?= $limite ?> eventos mais recentes do período filtrado. Indicadores correspondem aos eventos exibidos.</p>
        <div class="scroll"><table>
            <thead><tr><th>DATA / HORA</th><th>USUÁRIO</th><th>AÇÃO</th><th>PESSOA AFETADA</th><th>ID</th><th>O QUE ACONTECEU / ALTERAÇÃO</th></tr></thead>
            <tbody>
            <?php if (!$eventos): ?><tr><td colspan="6" class="empty">Nenhum evento encontrado para os filtros selecionados.</td></tr><?php endif; ?>
            <?php foreach ($eventos as $e): ?>
                <tr
                    class="linha-auditoria"
                    tabindex="0"
                    role="button"
                    aria-label="Ver detalhes da auditoria do agendamento <?= (int) $e['agendamento_id'] ?>"
                    data-detalhes="<?= h(json_encode([
                        'id' => $e['agendamento_id'],
                        'usuario' => $e['usuario'] ?: 'Não identificado',
                        'acao' => nomeAcao($e['acao']),
                        'pessoa' => $e['pessoa'],
                        'tipo' => $e['tipo_atendimento'],
                        'campo' => $e['acao'] === 'EDICAO'
                            ? rotuloCampo($e['campo'])
                            : 'Status / operação',
                        'anterior' => valorProtegido($e['campo'], $e['valor_anterior']),
                        'novo' => valorProtegido($e['campo'], $e['valor_novo']),
                        'momento' => dataBr($e['momento'])
                    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)) ?>"
                >
                    <td style="white-space:nowrap"><?= h(dataBr($e['momento'])) ?></td>
                    <td><strong><?= h($e['usuario'] ?: 'Não identificado') ?></strong></td>
                    <td><span class="pill <?= h($e['acao']) ?>"><?= h(nomeAcao($e['acao'])) ?></span></td>
                    <td><strong><?= h($e['pessoa']) ?></strong><div class="sub"><?= h($e['tipo_atendimento']==='CANDIDATO'?'Candidato':'Desligado') ?></div></td>
                    <td>#<?= (int)$e['agendamento_id'] ?></td>
                    <td class="changes">
                        <?php if ($e['acao']==='CADASTRO'): ?>Agendamento cadastrado.
                        <?php elseif ($e['acao']==='CONFIRMACAO'): ?>Comparecimento confirmado pela Portaria.
                        <?php elseif ($e['acao']==='AUSENCIA'): ?>Prazo de tolerância encerrado. <span class="before">AGUARDANDO</span> → <span class="after">AUSENTE</span>.
                        <?php elseif ($e['acao']==='CANCELAMENTO'): ?>Agendamento cancelado.
                        <?php else: ?>
                            <strong><?= h(rotuloCampo($e['campo'])) ?></strong><div class="sub">Anterior: <span class="before"><?= h(valorProtegido($e['campo'],$e['valor_anterior'])) ?></span></div><div class="sub">Novo: <span class="after"><?= h(valorProtegido($e['campo'],$e['valor_novo'])) ?></span></div>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </section>
</main>
<dialog id="modalAuditoria" class="modal-auditoria">
    <div class="modal-topo">
        <div>
            <h2>Detalhes da auditoria</h2>
            <p id="modalId"></p>
        </div>

        <button
            type="button"
            id="fecharModal"
            class="modal-fechar"
            aria-label="Fechar detalhes"
        >×</button>
    </div>

    <div class="modal-conteudo">
        <div class="modal-campo">
            <span>Usuário responsável</span>
            <strong id="modalUsuario"></strong>
        </div>

        <div class="modal-campo">
            <span>Ação realizada</span>
            <strong id="modalAcao"></strong>
        </div>

        <div class="modal-campo">
            <span>Pessoa afetada</span>
            <strong id="modalPessoa"></strong>
        </div>

        <div class="modal-campo">
            <span>Campo alterado</span>
            <strong id="modalCampo"></strong>
        </div>

        <div class="modal-comparacao">
            <div>
                <span>Valor anterior</span>
                <strong id="modalAnterior"></strong>
            </div>

            <div>
                <span>Valor novo</span>
                <strong id="modalNovo"></strong>
            </div>
        </div>

        <div class="modal-campo">
            <span>Data e hora da ação</span>
            <strong id="modalMomento"></strong>
        </div>
    </div>

    <button type="button" class="btn" id="botaoVoltar">
        Fechar detalhes
    </button>
</dialog>

<script>
    const modal = document.getElementById('modalAuditoria');

    function abrirAuditoria(linha) {
        const dados = JSON.parse(linha.dataset.detalhes);

        const campos = {
            modalId: 'Agendamento #' + dados.id,
            modalUsuario: dados.usuario,
            modalAcao: dados.acao,
            modalPessoa: dados.pessoa,
            modalCampo: dados.campo,
            modalAnterior: dados.anterior,
            modalNovo: dados.novo,
            modalMomento: dados.momento
        };

        for (const [id, valor] of Object.entries(campos)) {
            document.getElementById(id).textContent = valor || '—';
        }

        modal.showModal();
    }

    document.querySelectorAll('.linha-auditoria').forEach((linha) => {
        linha.addEventListener('click', () => {
            abrirAuditoria(linha);
        });

        linha.addEventListener('keydown', (evento) => {
            if (evento.key === 'Enter' || evento.key === ' ') {
                evento.preventDefault();
                abrirAuditoria(linha);
            }
        });
    });

    function fecharAuditoria() {
        modal.close();
    }

    document.getElementById('fecharModal').onclick = fecharAuditoria;
    document.getElementById('botaoVoltar').onclick = fecharAuditoria;

    modal.addEventListener('click', (evento) => {
        if (evento.target === modal) {
            fecharAuditoria();
        }
    });
</script>

</body>
</html>
