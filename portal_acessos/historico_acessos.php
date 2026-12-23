<?php

session_start();

$usuario = strtolower(trim((string) ($_SESSION['usuario'] ?? '')));
$perfil = strtolower(trim((string) ($_SESSION['tipoUsuario'] ?? '')));

if ($usuario === '') {
    header('Location: ../login.php');
    exit;
}

if ($perfil !== 'admin' && $usuario !== 'portaria') {
    http_response_code(403);
    exit('Acesso negado.');
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal de Acessos | Histórico</title>

    <style>
        :root {
            color-scheme: dark;
            --bg: #163e78;
            --panel: #102b50;
            --gold: #f4b52d;
            --text: #ffffff;
            --muted: #bdd1e7;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: var(--bg) url('../background.svg') center / cover fixed;
            color: var(--text);
            font-family: system-ui, sans-serif;
        }

        .container {
            max-width: 1500px;
            margin: auto;
            padding: 30px 24px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 25px;
        }

        h1 {
            margin: 0;
            font-size: 27px;
        }

        .subtitle {
            color: var(--muted);
            font-size: 13px;
        }

        .btn {
            padding: 11px 18px;
            border: 1px solid var(--gold);
            background: var(--panel);
            color: white;
            border-radius: 9px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 600;
        }

        .btn:hover {
            background: #1c487a;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 15px;
            margin-bottom: 22px;
        }

        .card {
            padding: 22px;
            background: var(--panel);
            border: 1px solid #457bac;
            border-top: 3px solid var(--gold);
            border-radius: 12px;
        }

        .card strong {
            display: block;
            font-size: 30px;
        }

        .card span {
            color: var(--muted);
            font-size: 13px;
        }

        .panel {
            background: var(--panel);
            border: 1px solid #457bac;
            border-top: 3px solid var(--gold);
            border-radius: 13px;
            padding: 22px;
        }

        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .tab {
            padding: 12px 20px;
            background: #183e70;
            border: 1px solid #457bac;
            border-radius: 8px;
            color: white;
            cursor: pointer;
        }

        .tab.ativa {
            background: #1479ee;
            border-color: #f4b52d;
        }

        .filtros {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        input {
            padding: 11px;
            background: #071e3d;
            color: white;
            border: 1px solid #5185bb;
            border-radius: 8px;
        }

        .tabela-scroll {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        th {
            background: #1b4b86;
            color: white;
            text-align: left;
            padding: 13px;
            font-size: 12px;
            border-bottom: 2px solid var(--gold);
        }

        td {
            padding: 13px;
            border-bottom: 1px solid #345c89;
            font-size: 13px;
        }

        .status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 11px;
        }

        .compareceu {
            background: #134936;
            color: #8becbc;
        }

        .ausente {
            background: #58302e;
            color: #ffadb6;
        }

        @media (max-width: 700px) {
            .cards {
                grid-template-columns: 1fr;
            }

            .container {
                padding: 18px 12px;
            }
        }
    </style>
</head>

<body>
    <main class="container">
        <div class="header">
            <div>
                <h1>🕘 Histórico de Agendamentos</h1>
                <div class="subtitle">
                    Controle de comparecimentos e ausências
                </div>
            </div>

            <a href="painel_portaria.php" class="btn">
                ← Voltar para Portaria
            </a>
        </div>

        <section class="cards">
            <div class="card">
                <strong id="total">—</strong>
                <span>Total finalizado</span>
            </div>

            <div class="card">
                <strong id="compareceram">—</strong>
                <span>Compareceram</span>
            </div>

            <div class="card">
                <strong id="ausentes">—</strong>
                <span>Ausentes</span>
            </div>
        </section>

        <section class="panel">
            <div class="tabs">
                <button type="button" class="tab ativa" data-status="COMPARECEU">
                    ✓ Compareceram
                </button>

                <button type="button" class="tab" data-status="AUSENTE">
                    ✕ Ausentes
                </button>
            </div>

            <div class="filtros">
                <input type="date" id="data">

                <input
                    type="search"
                    id="busca"
                    placeholder="Buscar por nome ou responsável"
                >

                <button type="button" class="btn" id="atualizar">
                    Atualizar
                </button>
            </div>

            <div class="tabela-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>HORÁRIO</th>
                            <th>NOME</th>
                            <th>TIPO</th>
                            <th>PROCURAR POR</th>
                            <th>STATUS</th>
                            <th>CONFIRMADO POR</th>
                        </tr>
                    </thead>

                    <tbody id="linhas">
                        <tr>
                            <td colspan="6">
                                Aguardando consulta...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p id="mensagem" class="subtitle" role="status"></p>
        </section>
    </main>
    <script>
    const $ = (id) => document.getElementById(id);

    let registros = [];
    let statusAtivo = 'COMPARECEU';

    const hoje = new Date();

    $('data').value = [
        hoje.getFullYear(),
        String(hoje.getMonth() + 1).padStart(2, '0'),
        String(hoje.getDate()).padStart(2, '0')
    ].join('-');

    async function carregarHistorico() {
        $('mensagem').textContent = 'Consultando histórico...';

        try {
            const resposta = await fetch(
                'api/listar_historico.php?data=' +
                encodeURIComponent($('data').value),
                {
                    credentials: 'same-origin',
                    cache: 'no-store'
                }
            );

            const dados = await resposta.json();

            if (!resposta.ok || !dados.sucesso) {
                throw new Error(
                    dados.mensagem || 'Erro ao consultar histórico.'
                );
            }

            registros = dados.registros;

            $('total').textContent = dados.total;
            $('compareceram').textContent = dados.compareceram;
            $('ausentes').textContent = dados.ausentes;

            renderizarHistorico();

            $('mensagem').textContent = '';

        } catch (erro) {
            registros = [];

            $('total').textContent = '—';
            $('compareceram').textContent = '—';
            $('ausentes').textContent = '—';

            renderizarHistorico();

            $('mensagem').textContent = erro.message;
        }
    }

    function renderizarHistorico() {
        const tbody = $('linhas');
        tbody.replaceChildren();

        const busca = $('busca').value
            .toLocaleLowerCase('pt-BR')
            .trim();

        const filtrados = registros.filter((registro) => {
            const correspondeStatus = registro.status === statusAtivo;

            const correspondeBusca = [
                registro.nome_completo,
                registro.responsavel
            ].some((valor) =>
                String(valor || '')
                    .toLocaleLowerCase('pt-BR')
                    .includes(busca)
            );

            return correspondeStatus && correspondeBusca;
        });

        if (filtrados.length === 0) {
            const linha = document.createElement('tr');
            const coluna = document.createElement('td');

            coluna.colSpan = 6;
            coluna.textContent = 'Nenhum registro encontrado.';

            linha.appendChild(coluna);
            tbody.appendChild(linha);
            return;
        }

        for (const registro of filtrados) {
            const linha = document.createElement('tr');

            const valores = [
                registro.horario_agendado,
                registro.nome_completo,
                registro.tipo_atendimento === 'CANDIDATO'
                    ? 'Candidato'
                    : 'Desligado',
                registro.responsavel,
                registro.status === 'COMPARECEU'
                    ? 'Compareceu'
                    : 'Ausente',
                registro.confirmado_por || '—'
            ];

            valores.forEach((valor, indice) => {
                const coluna = document.createElement('td');

                if (indice === 4) {
                    const etiqueta = document.createElement('span');

                    etiqueta.className = 'status ' +
                        (registro.status === 'COMPARECEU'
                            ? 'compareceu'
                            : 'ausente');

                    etiqueta.textContent = valor;
                    coluna.appendChild(etiqueta);
                } else {
                    coluna.textContent = valor || '—';
                }

                linha.appendChild(coluna);
            });

            tbody.appendChild(linha);
        }
    }

    document.querySelectorAll('.tab').forEach((botao) => {
        botao.addEventListener('click', () => {
            statusAtivo = botao.dataset.status;

            document.querySelectorAll('.tab').forEach((aba) => {
                aba.classList.toggle('ativa', aba === botao);
            });

            renderizarHistorico();
        });
    });

    $('data').addEventListener('change', carregarHistorico);
    $('atualizar').addEventListener('click', carregarHistorico);
    $('busca').addEventListener('input', renderizarHistorico);

    carregarHistorico();
</script>
</body>
</html>