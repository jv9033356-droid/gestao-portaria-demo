<?php
/**
 * Controle de acesso: busca, cadastro e registro de entrada e saída.
 */
require_once __DIR__ . '/acesso_comum.php';
$usuarioLogado = exigirPortaria();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="csrf" content="<?= h(tokenAcesso()) ?>">
    <title>Controle de Acesso</title>

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
    >

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap');

        /* =========================
           VARIÁVEIS E BASE
        ========================== */
        :root {
            --primary: #0a3d62;
            --accent: #00a8ff;
            --success: #168a52;
            --danger: #c0392b;
            --border: #d8dee5;
            --text: #25313c;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            padding: 35px 18px;
            font-family: Roboto, sans-serif;
            background: url('background.svg') center/cover fixed;
            color: var(--text);
        }

        /* =========================
           CONTAINER PRINCIPAL
        ========================== */
        .card {
            width: 100%;
            max-width: 930px;
            margin: auto;
            background: rgba(255, 255, 255, .98);
            border-radius: 14px;
            padding: 30px 40px;
            box-shadow: 0 12px 35px rgba(0, 0, 0, .24);
        }

        header {
            text-align: center;
        }

        .logo {
            height: 58px;
            max-width: 180px;
        }

        .title {
            color: var(--primary);
            margin: 12px 0 8px;
        }

        .subtitle {
            color: #617181;
            margin: 0 0 25px;
        }

        /* =========================
           BUSCA
        ========================== */
        .lookup {
            display: flex;
            gap: 10px;
            padding: 18px;
            background: #eef7fc;
            border-radius: 10px;
            margin-bottom: 22px;
        }

        .lookup input {
            flex: 1;
        }

        /* =========================
           FORMULÁRIO
        ========================== */
        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .full {
            grid-column: 1 / -1;
        }

        .field {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        label {
            font-weight: 700;
            color: var(--primary);
            font-size: .86rem;
            text-transform: uppercase;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 13px;
            border: 1px solid var(--border);
            border-radius: 7px;
            font: inherit;
            background: #fff;
        }

        input:focus,
        select:focus,
        textarea:focus {
            outline: 0;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(0, 168, 255, .18);
        }

        input[readonly] {
            background: #edf1f4;
            color: #5b6670;
        }

        /* =========================
           DOCUMENTO
        ========================== */
        .documento-titulo {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .documento-titulo #trocarDocumento {
            border: 0;
            background: transparent;
            color: var(--accent);
            font-size: .76rem;
            font-weight: 700;
            cursor: pointer;
            padding: 2px 0;
            text-decoration: underline;
            text-transform: none;
        }

        .documento-titulo #trocarDocumento:hover {
            color: var(--primary);
        }

        /* =========================
        MODAL DA CÂMERA
        ========================== */
        .camera-modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, .65);
            align-items: center;
            justify-content: center;
            padding: 20px;
            z-index: 9999;
        }

        .camera-modal.aberto {
            display: flex;
        }

        .camera-box {
            width: 100%;
            max-width: 620px;
            background: #fff;
            border-radius: 14px;
            padding: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, .35);
        }

        .camera-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 15px;
            color: var(--primary);
            font-size: 1.1rem;
        }

        .camera-fechar {
            border: 0;
            background: transparent;
            font-size: 22px;
            color: var(--danger);
            cursor: pointer;
        }

        .camera-video-area {
            width: 100%;
            background: #111;
            border-radius: 10px;
            overflow: hidden;
            min-height: 320px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        #cameraVideo {
            width: 100%;
            max-height: 460px;
            display: block;
        }

        .camera-acoes {
            display: flex;
            justify-content: center;
            margin-top: 15px;
        }

        /* =========================
           BOTÕES
        ========================== */
        .buttons {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin-top: 10px;
            flex-wrap: wrap;
        }

        .btn {
            border: 0;
            border-radius: 8px;
            padding: 13px 22px;
            font-weight: 700;
            text-transform: uppercase;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .primary {
            background: var(--primary);
            color: #fff;
        }

        .secondary {
            background: var(--accent);
            color: var(--primary);
        }

        .success {
            background: var(--success);
            color: #fff;
        }

        .danger {
            background: var(--danger);
            color: #fff;
        }

        .btn:disabled {
            opacity: .45;
            cursor: not-allowed;
        }

        /* =========================
           MENSAGENS E STATUS
        ========================== */
        .feedback {
            display: none;
            margin: 18px 0 0;
            padding: 13px;
            border-radius: 7px;
            text-align: center;
            font-weight: 700;
        }

        .feedback.ok {
            display: block;
            background: #d8f3e5;
            color: #12663e;
        }

        .feedback.error {
            display: block;
            background: #f8dddd;
            color: #8d2720;
        }

        .person-status {
            display: none;
            margin-bottom: 18px;
            padding: 12px;
            border-radius: 7px;
            background: #e8f5fe;
            color: #164f70;
            font-weight: 700;
        }

        .usuario-rodape {
            display: flex;
            flex-direction: column;
            gap: 7px;
            width: calc(50% - 9px);
            margin-top: 12px;
        }

        /* =========================
           RESPONSIVIDADE
        ========================== */
        @media (max-width: 650px) {
            .card {
                padding: 22px 16px;
            }

            .grid {
                grid-template-columns: 1fr;
            }

            .full {
                grid-column: auto;
            }

            .lookup {
                flex-direction: column;
            }
        }

        /* =========================
        DADOS DO VEÍCULO
        ========================= */

        #novoVeiculo {
            margin-top: -4px;
            padding: 14px;
            gap: 10px 14px;

            background: #f7fbff;
            border: 1px solid #d8e7f3;
            border-radius: 10px;
        }

        #novoVeiculo .field {
            gap: 4px;
        }

        #novoVeiculo label {
            font-size: 11px;
            font-weight: 700;
            color: #0a3d62;
        }

        #novoVeiculo input,
        #novoVeiculo select {
            min-height: 38px;
            padding: 8px 10px;
            background: #fff;
        }

        #novoVeiculo input:focus,
        #novoVeiculo select:focus {
            outline: none;
            border-color: #00a8ff;
            box-shadow: 0 0 0 2px rgba(0, 168, 255, .10);
        }

        #veiculo_id:disabled {
            background: #eef3f6;
            color: #263746;
            opacity: 1;
            cursor: not-allowed;
        }

        /* =========================
        SELEÇÃO DE PESSOAS
        ========================== */

        .lista-candidatos {
            display: none;

            margin: -10px 0 20px;
            padding: 12px;

            border: 1px solid #d8dee5;
            border-radius: 10px;

            background: #f7fafc;
        }

        .lista-candidatos.aberta {
            display: block;
        }

        .lista-candidatos__titulo {
            margin-bottom: 10px;

            color: #0a3d62;

            font-size: 13px;
            font-weight: 700;
        }

        .lista-candidatos__item {
            width: 100%;

            display: flex;
            align-items: center;
            justify-content: space-between;

            padding: 11px 13px;
            margin-top: 7px;

            border: 1px solid #d8dee5;
            border-radius: 7px;

            background: #ffffff;

            color: #25313c;
            text-align: left;

            cursor: pointer;
        }

        .lista-candidatos__item:hover {
            border-color: #00a8ff;
            background: #eef7fc;
        }

        .lista-candidatos__nome {
            font-weight: 700;
        }

        .lista-candidatos__detalhe {
            color: #617181;
            font-size: 11px;
}
    </style>
</head>

<body>
    <main class="card">

        <!-- Cabeçalho -->
        <header>
            <img src="logo.svg" class="logo" alt="Logo">

            <h1 class="title">
                <i class="fa-solid fa-door-open"></i>
                Controle de Acesso
            </h1>

            <p class="subtitle">
                Identifique a pessoa para registrar a entrada ou a saída
            </p>
        </header>

        <!-- Busca por matrícula, documento ou placa -->
        <div class="lookup">
            <input
                id="identificador"
                placeholder="Digite o nome, matrícula, CPF, RG ou placa"
                autocomplete="off"
            >

            <button type="button" class="btn secondary" id="buscar">
                <i class="fa-solid fa-magnifying-glass"></i>
                Buscar
            </button>
        </div>

        <div id="listaCandidatos" class="lista-candidatos"></div>

        <div id="personStatus" class="person-status"></div> 

        <form id="accessForm">
            <input type="hidden" id="pessoa_id">

            <div class="grid">

                <!-- Tipo de pessoa -->
                <div class="field">
                    <label for="tipo">Tipo de pessoa *</label>

                    <select id="tipo" required>
                        <option value="">Selecione</option>
                        <option value="FUNCIONARIO">Funcionário</option>
                        <option value="VISITANTE">Visitante</option>
                        <option value="PRESTADOR_SERVICO">Prestador de Serviço</option>
                        <option value="VISITANTE_FORNECEDOR">Fornecedor</option>
                        <option value="MOTORISTA_AGREGADO">Motorista / Agregado</option>
                        <option value="MOTORISTA_FORNECEDOR">Motorista / Fornecedor</option>
                    </select>
                </div>

                <!-- Nome -->
                <div class="field">
                    <label for="nome">Nome completo *</label>
                    <input id="nome" required maxlength="150">
                </div>

                <!-- Documento -->
                <div class="field">
                    <div class="documento-titulo">
                        <label id="labelDocumento" for="tipo_documento">
                            Tipo de documento *
                        </label>

                        <button
                            type="button"
                            id="trocarDocumento"
                            style="display:none"
                        >
                            Trocar documento
                        </button>
                    </div>

                    <select id="tipo_documento" required>
                        <option value="">Selecione CPF / RG</option>
                        <option value="CPF">CPF</option>
                        <option value="RG">RG</option>
                    </select>

                    <input
                        id="documento"
                        maxlength="20"
                        required
                        disabled
                        placeholder="Selecione CPF ou RG"
                        style="display:none"
                    >
                </div>

                <!-- Matrícula / Fornecedor -->
                <div class="field">
                    <div id="campoMatriculaDiv">
                        <label for="matricula">Matrícula</label>
                        <input id="matricula" maxlength="50">
                    </div>

                    <div id="campoFornecedorDiv" style="display:none;">
                        <label for="nome_fornecedor">Nome do fornecedor *</label>

                        <input
                            id="nome_fornecedor"
                            maxlength="150"
                            placeholder="Digite o nome da empresa fornecedora"
                        >
                    </div>
                </div>

                <!-- Portaria -->
                <div class="field">
                    <label for="local">Portaria/local *</label>

                    <select id="local" required>
                        <option value="">Selecione a portaria</option>
                        <option value="PORTARIA P1">PORTARIA P1</option>
                        <option value="PORTARIA P2">PORTARIA P2</option>
                    </select>
                </div>

                <!-- Ajudante -->
                <div class="field" style="display:none">
                    <label for="veiculo_ajudante">Possui ajudante? *</label>

                    <select id="veiculo_ajudante">
                        <option value="">Selecione</option>
                        <option value="SIM">Sim</option>
                        <option value="NAO">Não</option>
                    </select>
                </div>

                <!-- Veículo -->
                <div class="field full">
                    <label for="veiculo_id">Veículo utilizado</label>

                    <select id="veiculo_id">
                        <option value="">Sem veículo</option>
                        <option value="NOVO">+ Registrar novo veículo</option>
                    </select>
                </div>

                

                <!-- Cadastro de novo veículo -->
                <div id="novoVeiculo" class="full grid" style="display:none">

                    <div class="field">
                        <label for="tipo_veiculo">Tipo *</label>

                        <select id="tipo_veiculo">
                            <option value="">Selecione</option>
                            <option value="MOTO">Moto</option>
                            <option value="CARRO">Carro</option>
                            <option value="CAMINHAO">Caminhão</option>
                            <option value="OUTRO">Outro</option>
                        </select>
                    </div>

                  <div class="field">
                    <label for="marca">Marca *</label>

                    <input
                        id="marca"
                        maxlength="100"
                        placeholder="Ex.: Volkswagen"
                    >
                </div>

                <div class="field">
                    <label for="modelo">Modelo *</label>

                    <input
                        id="modelo"
                        maxlength="100"
                        placeholder="Ex.: Delivery"
                    >
                </div>

                    <div class="field">
                        <label for="placa">Placa *</label>

                        <input
                            id="placa"
                            maxlength="8"
                            placeholder="ABC1D23"
                        >
                    </div>

                    <div class="field">
                        <label for="cor">Cor</label>
                        <input id="cor" maxlength="40">
                    </div>
                </div>

                

                <!-- Observação -->
                <div class="field full">
                    <label for="observacao">Observação</label>
                    <textarea id="observacao" rows="3" maxlength="500"></textarea>
                </div>

            </div>

            <!-- Usuário logado -->
            <div class="usuario-rodape">
                <label for="usuario_responsavel">Usuário responsável</label>

                <input
                    id="usuario_responsavel"
                    value="<?= h($usuarioLogado) ?>"
                    readonly
                >
            </div>

            <!-- Ações -->
            <div class="buttons">
                <button type="button" id="entrada" class="btn success" disabled>
                    <i class="fa-solid fa-right-to-bracket"></i>
                    Registrar entrada
                </button>

                <button type="button" id="saida" class="btn danger" disabled>
                    <i class="fa-solid fa-right-from-bracket"></i>
                    Registrar saída
                </button>

                <a href="listar_acessos.php" class="btn secondary">
                    <i class="fa-solid fa-list"></i>
                    Ver acessos
                </a>

                <a href="livro_ocorrencias.php" class="btn primary">
                    <i class="fa-solid fa-clipboard-list"></i>
                    Ocorrências
                </a>
            </div>
        </form>

        <div id="feedback" class="feedback"></div>

    </main>



        <!-- MODAL - VEÍCULO OBRIGATÓRIO PARA MOTORISTAS -->
        <div id="modalVeiculoObrigatorio"
            class="camera-modal"
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="tituloVeiculoObrigatorio">

            <div class="camera-box"
                style="max-width:750px; text-align:center; padding:40px; border-top:8px solid #c0392b;">

                <i class="fa-solid fa-triangle-exclamation"
                style="font-size:80px; color:#c0392b; margin-bottom:20px;">
                </i>

                <h1 id="tituloVeiculoObrigatorio"
                    style="font-size:30px; color:#c0392b; margin:0 0 25px;">
                    ATENÇÃO, CONTROLADOR!
                </h1>

                <p style="font-size:23px; font-weight:800; line-height:1.5; color:#25313c;">
                    VOCÊ NÃO PODE REGISTRAR A ENTRADA DE MOTORISTAS SEM REGISTRAR OS DADOS DO VEÍCULO.
                </p>

                <p style="font-size:19px; font-weight:600; line-height:1.5; color:#555;">
                    POR FAVOR, PREENCHA E SALVE OS DADOS DO VEÍCULO PARA PROSSEGUIR COM A AÇÃO.
                </p>

                <button type="button"
                        class="btn danger"
                        style="width:100%; justify-content:center; font-size:18px; padding:20px; margin-top:20px;"
                        onclick="fecharModalVeiculoObrigatorio()">

                    <i class="fa-solid fa-car-side"></i>
                    ENTENDI — PREENCHER VEÍCULO

                </button>

            </div>
        </div>

    <script>
        const $ = id => document.getElementById(id);
        const TOKEN = document.querySelector('meta[name="csrf"]').content;
        const TIPOS = <?= json_encode(TIPOS_PESSOA, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
        const CAMPOS_PESSOA = ['tipo', 'nome', 'tipo_documento', 'documento', 'matricula', 'nome_fornecedor'];
        const CAMPOS_VEICULO = ['tipo_veiculo', 'marca', 'modelo', 'placa', 'cor'];
        let veiculos = [];
        let dentro = false;
        let salvando = false;

        function formatarCpf(valor) {
            return valor.replace(/\D/g, '').slice(0, 11)
                .replace(/^(\d{3})(\d)/, '$1.$2')
                .replace(/^(\d{3}\.\d{3})(\d)/, '$1.$2')
                .replace(/^(\d{3}\.\d{3}\.\d{3})(\d)/, '$1-$2');
        }

        function formatarDataHora(valor) {
            const [data, hora] = valor.split(' ');
            return `${data.split('-').reverse().join('/')} às ${hora.slice(0, 5)}`;
        }

        function feedback(msg, type) {
            $('feedback').textContent = msg;
            $('feedback').className = msg ? 'feedback ' + type : 'feedback';
        }

        // =========================
        // TIPO DE PESSOA E DOCUMENTO
        // =========================
        function ajustarTipo() {
            const tipo = $('tipo').value;
            const fornecedor = tipo === 'MOTORISTA_FORNECEDOR';
            $('campoMatriculaDiv').style.display = fornecedor ? 'none' : 'block';
            $('campoFornecedorDiv').style.display = fornecedor ? 'block' : 'none';
            const pedeAjudante = tipo === 'PRESTADOR_SERVICO' || tipo.startsWith('MOTORISTA');
            $('veiculo_ajudante').closest('.field').style.display = pedeAjudante ? 'block' : 'none';
            if (!pedeAjudante) $('veiculo_ajudante').value = '';
        }

        function mostrarDocumento(tipo) {
            $('tipo_documento').style.display = tipo ? 'none' : 'block';
            $('documento').style.display = tipo ? 'block' : 'none';
            $('documento').disabled = !tipo;
            $('documento').placeholder = tipo === 'CPF' ? '000.000.000-00' : 'Digite o RG';
            $('labelDocumento').textContent = (tipo || 'Tipo de documento') + ' *';
            $('trocarDocumento').style.display = tipo && !$('pessoa_id').value ? 'inline-block' : 'none';
        }

        // =========================
        // VEÍCULOS
        // =========================
        function carregarVeiculos(lista) {
            veiculos = lista;
            const novo = $('veiculo_id').querySelector('option[value="NOVO"]');
            $('veiculo_id').querySelectorAll('option.cadastrado').forEach(o => o.remove());
            lista.forEach(v => {
                const o = new Option(`${v.tipo} - ${v.marca} ${v.modelo} - ${v.placa}`, v.id);
                o.className = 'cadastrado';
                $('veiculo_id').insertBefore(o, novo);
            });
        }

        function mostrarVeiculo() {
            const valor = $('veiculo_id').value;
            const v = veiculos.find(x => String(x.id) === valor);
            $('novoVeiculo').style.display = valor ? 'grid' : 'none';
            CAMPOS_VEICULO.forEach(id => {
                $(id).value = v ? (v[id === 'tipo_veiculo' ? 'tipo' : id] ?? '') : '';
                $(id).disabled = Boolean(v);
            });
        }

        // =========================
        // PESQUISA
        // =========================
        function novoCadastro() {
            $('pessoa_id').value = '';
            dentro = false;
            [...CAMPOS_PESSOA, 'observacao', 'veiculo_id'].forEach(id => {
                $(id).value = '';
                $(id).disabled = false;
            });
            $('listaCandidatos').replaceChildren();
            $('listaCandidatos').style.display = 'none';
            $('personStatus').style.display = 'none';
            carregarVeiculos([]);
            mostrarVeiculo();
            ajustarTipo();
            mostrarDocumento('');
            $('entrada').disabled = false;
            $('saida').disabled = true;
        }

        function status(texto, classe) {
            $('personStatus').textContent = texto;
            $('personStatus').className = 'person-status ' + classe;
            $('personStatus').style.display = 'block';
        }

        function preencher(p) {
            novoCadastro();
            $('pessoa_id').value = p.id;
            $('tipo').value = p.tipo;
            $('nome').value = p.nome;
            $('tipo_documento').value = p.tipo_documento;
            $('documento').value = p.documento;
            $('matricula').value = p.matricula ?? '';
            $('nome_fornecedor').value = p.fornecedor ?? '';
            ajustarTipo();
            mostrarDocumento(p.tipo_documento);
            CAMPOS_PESSOA.forEach(id => { $(id).disabled = true; });
            carregarVeiculos(p.veiculos);

            dentro = Boolean(p.acesso_aberto_id);
            const veiculo = dentro ? p.veiculo_aberto_id : (p.veiculos.length === 1 ? p.veiculos[0].id : '');
            $('veiculo_id').value = veiculo ?? '';
            $('veiculo_id').disabled = dentro;
            mostrarVeiculo();
            $('entrada').disabled = dentro;
            $('saida').disabled = !dentro;
            status(
                dentro
                    ? `${p.nome} está DENTRO desde ${formatarDataHora(p.entrada_em)} (${p.local_entrada}). Registre a saída.`
                    : `${p.nome} já tem cadastro. Confira os dados e registre a entrada.`,
                'ok'
            );
        }

        function mostrarCandidatos(lista) {
            const caixa = $('listaCandidatos');
            caixa.replaceChildren(...lista.map(p => {
                const botao = document.createElement('button');
                botao.type = 'button';
                botao.className = 'lista-candidatos__item';
                const nome = document.createElement('div');
                nome.className = 'lista-candidatos__nome';
                nome.textContent = p.nome;
                const info = document.createElement('div');
                info.className = 'lista-candidatos__detalhe';
                info.textContent = `${TIPOS[p.tipo] ?? p.tipo} · ${p.acesso_aberto_id ? 'DENTRO' : 'FORA'}`;
                botao.append(nome, info);
                botao.addEventListener('click', () => preencher(p));
                return botao;
            }));
            caixa.style.display = 'block';
        }

        async function buscar() {
            const termo = $('identificador').value.trim();
            feedback('');
            novoCadastro();
            if (!termo) return;
            try {
                const r = await fetch('buscar_pessoa.php?identificador=' + encodeURIComponent(termo), { cache: 'no-store' });
                const d = await r.json();
                if (!d.success) throw new Error(d.error);
                if (d.pessoas.length === 1) preencher(d.pessoas[0]);
                else if (d.pessoas.length > 1) mostrarCandidatos(d.pessoas);
                else status('Pessoa não encontrada. Preencha os dados para fazer um novo cadastro.', 'new');
            } catch (e) {
                feedback(e.message || 'Erro ao buscar.', 'error');
            }
        }

        function fecharModalVeiculoObrigatorio() {
            $('modalVeiculoObrigatorio').classList.remove('aberto');
            $('veiculo_id').focus();
        }

        // =========================
        // REGISTRO DE ENTRADA/SAÍDA
        // =========================
        async function salvar(acao) {
            if (salvando) return;
            const novoVeiculo = $('veiculo_id').value === 'NOVO';

            // REGRA: MOTORISTA NÃO PODE ENTRAR SEM VEÍCULO
            const placa = $('placa').value.replace(/[^A-Z0-9]/gi, '');
            const incompleto = novoVeiculo && (!$('tipo_veiculo').value || !$('marca').value.trim() || !$('modelo').value.trim() || placa.length !== 7);
            if (acao === 'ENTRADA' && $('tipo').value.startsWith('MOTORISTA') && (!$('veiculo_id').value || incompleto)) {
                $('modalVeiculoObrigatorio').classList.add('aberto');
                $('modalVeiculoObrigatorio').querySelector('button').focus();
                return;
            }

            const payload = { acao, pessoa_id: $('pessoa_id').value, cadastrar_veiculo: novoVeiculo, possui_ajudante: $('veiculo_ajudante').value };
            [...CAMPOS_PESSOA, ...CAMPOS_VEICULO, 'local', 'observacao', 'veiculo_id'].forEach(id => { payload[id] = $(id).value; });

            salvando = true;
            $('entrada').disabled = $('saida').disabled = true;
            try {
                const r = await fetch('salvar_acesso.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': TOKEN },
                    body: JSON.stringify(payload)
                });
                const d = await r.json();
                if (!d.success) throw new Error(d.error);
                novoCadastro();
                $('identificador').value = '';
                feedback(d.message + ' Pronto para uma nova pesquisa.', 'ok');
            } catch (e) {
                $('entrada').disabled = dentro;
                $('saida').disabled = !dentro;
                feedback(e.message || 'Erro ao registrar acesso.', 'error');
            } finally {
                salvando = false;
            }
        }

        $('buscar').addEventListener('click', buscar);
        $('identificador').addEventListener('keydown', e => {
            if (e.key === 'Enter') { e.preventDefault(); buscar(); }
        });
        $('accessForm').addEventListener('submit', e => e.preventDefault());
        $('entrada').addEventListener('click', () => salvar('ENTRADA'));
        $('saida').addEventListener('click', () => salvar('SAIDA'));
        $('tipo').addEventListener('change', ajustarTipo);
        $('veiculo_id').addEventListener('change', mostrarVeiculo);
        $('tipo_documento').addEventListener('change', e => {
            mostrarDocumento(e.target.value);
            $('documento').focus();
        });
        $('trocarDocumento').addEventListener('click', () => {
            $('tipo_documento').value = $('documento').value = '';
            mostrarDocumento('');
        });
        $('documento').addEventListener('input', e => {
            e.target.value = $('tipo_documento').value === 'CPF' ? formatarCpf(e.target.value) : e.target.value.toUpperCase();
        });
        $('placa').addEventListener('input', e => {
            const v = e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 7);
            e.target.value = v.length > 3 ? v.slice(0, 3) + '-' + v.slice(3) : v;
        });
        novoCadastro();
    </script>
</body>
</html>
