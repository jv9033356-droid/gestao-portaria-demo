<?php
/**
 * Portal de Acessos | Cadastro RH
 * Formulário de agendamento integrado à API de salvamento.
 */

declare(strict_types=1);

session_start();

// Identifica o perfil do usuário autenticado.
$tipoUsuario = strtolower(
    trim((string) ($_SESSION['tipoUsuario'] ?? ''))
);

// Somente RH e administradores podem acessar.
if (!in_array($tipoUsuario, ['rh', 'admin'], true)) {
    http_response_code(403);
    exit('Acesso negado. Área exclusiva do RH.');
}

if (empty($_SESSION['usuario'])) {
    header('Location: ../login.php');
    exit;
}

if (empty($_SESSION['csrf_portal_acessos'])) {
    $_SESSION['csrf_portal_acessos'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_portal_acessos'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal de Acessos | Cadastro RH</title>
   <style>
    /* ==========================================================
       PORTAL DE ACESSOS | RH
       Identidade visual azul corporativo + dourado
       Preserva todas as classes existentes no cadastro e na edição
       ========================================================== */

    :root {
        color-scheme: dark;
        --bg: #123c75;
        --surface: #102c52;
        --surface-2: #184170;
        --border: #4778b2;
        --text: #f4f8ff;
        --muted: #bbd1ec;
        --blue: #117af5;
        --blue-soft: #154d91;
        --gold: #f4b52d;
        --red: #ff8b96;
        --green: #79e4ae;
        --field-bg: rgba(6, 27, 56, .93);
        --card-bg: rgba(8, 35, 75, .94);
        --card-border: rgba(103, 165, 239, .72);
    }

    * { box-sizing: border-box; }

    body {
        margin: 0;
        min-height: 100vh;
        background-color: var(--bg);
        background-image: url('../background.svg');
        background-position: center center;
        background-repeat: no-repeat;
        background-size: cover;
        background-attachment: fixed;
        color: var(--text);
        font: 15px/1.5 system-ui, -apple-system, 'Segoe UI', sans-serif;
    }

    button, input, textarea, select { font: inherit; }
    button { cursor: pointer; }
    p { margin: 0; color: var(--muted); }
    h1 { margin: 0 0 3px; font-size: clamp(23px, 3vw, 32px); line-height: 1.2; }
    h2 { font-size: 19px; margin: 0 0 3px; }

    /* CABEÇALHO E IDENTIFICAÇÃO */
    .topbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        padding: 17px clamp(18px, 4vw, 64px);
        background: linear-gradient(95deg, rgba(6, 30, 67, .97), rgba(11, 53, 110, .92));
        border-bottom: 1px solid rgba(112, 175, 245, .47);
        box-shadow: 0 7px 26px rgba(2, 17, 39, .18);
    }

    .brand { display: flex; align-items: center; gap: 13px; }
    .brand-icon {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        display: grid;
        place-items: center;
        color: var(--gold);
        background: rgba(15, 69, 137, .9);
        border: 1px solid rgba(244, 181, 45, .3);
        font-size: 25px;
    }
    .brand strong { display: block; letter-spacing: .04em; font-size: 16px; }
    .brand small, .context { color: var(--muted); font-size: 12px; }
    .context { display: flex; align-items: center; gap: 10px; }
    .context span { color: var(--gold); font-weight: 700; }

    .container { max-width: 1200px; margin: 0 auto; padding: 38px 24px 80px; }
    .heading { display: flex; align-items: center; gap: 16px; margin-bottom: 25px; text-shadow: 0 2px 12px rgba(0, 18, 51, .25); }
    .heading-mark {
        width: 58px;
        height: 58px;
        border-radius: 16px;
        display: grid;
        place-items: center;
        font-size: 27px;
        color: #fff;
        background: linear-gradient(145deg, #126aca, #0b3c7b);
        border: 1px solid #419af7;
        box-shadow: 0 8px 19px rgba(0, 36, 92, .23);
    }

    /* CARDS PRINCIPAIS */
    .panel {
        overflow: hidden;
        border: 1px solid var(--card-border);
        border-top: 3px solid var(--gold);
        border-radius: 16px;
        background: linear-gradient(145deg, rgba(9, 40, 83, .96), rgba(6, 26, 57, .93));
        box-shadow: 0 18px 43px rgba(2, 17, 40, .38);
        backdrop-filter: blur(8px);
    }
    .panel-header {
        padding: 23px 27px 20px;
        background: linear-gradient(90deg, rgba(25, 79, 140, .6), rgba(10, 48, 100, .24));
        border-bottom: 1px solid rgba(108, 168, 240, .32);
    }
    .panel-header h2 { color: #fff; font-weight: 750; }
    .panel-header p, .registros-count { color: #c5daf2; }
    .panel-body { padding: 25px 27px 28px; }

    /* FORMULÁRIO */
    .grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 22px 18px; }
    .field { min-width: 0; }
    .field label, .legend { display: block; font-size: 13px; font-weight: 650; margin-bottom: 8px; color: #f4f8ff; }
    .required { color: var(--red); }

    input:not([type='radio']), textarea, .documento-container select, .registros-toolbar select, .edicao-grid select {
        border: 1px solid #4c7db5;
        border-radius: 9px;
        background: var(--field-bg);
        color: var(--text);
        outline: none;
    }
    input:not([type='radio']), textarea { display: block; width: 100%; padding: 12px 13px; }
    input::placeholder, textarea::placeholder { color: #a3bfdc; }
    input[type='date'], input[type='time'] { min-height: 47px; }
    input[type='date']::-webkit-calendar-picker-indicator,
    input[type='time']::-webkit-calendar-picker-indicator { filter: invert(.88) sepia(.25); cursor: pointer; }

    input:focus-visible, textarea:focus-visible, select:focus-visible,
    button:focus-visible, .option:focus-within {
        outline: 2px solid var(--gold);
        outline-offset: 2px;
    }
    input:not([type='radio']):focus, textarea:focus, select:focus {
        border-color: var(--gold);
        box-shadow: 0 0 0 2px rgba(244, 181, 45, .13);
    }

    .options { display: grid; grid-template-columns: 1fr 1fr; gap: 9px; }
    .option {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        min-height: 47px;
        margin: 0;
        border: 1px solid #4c7db5;
        border-radius: 9px;
        background: var(--field-bg);
        cursor: pointer;
        transition: background .2s, border-color .2s;
    }
    .option:has(input:checked) {
        border-color: #69b1ff;
        background: linear-gradient(145deg, #115eb8, #104884);
        box-shadow: inset 0 0 0 1px rgba(110, 180, 255, .18);
    }
    .option input { accent-color: #65b5ff; }
    .full { grid-column: 1 / -1; }
    textarea { resize: vertical; min-height: 98px; }
    .hint { margin-top: 7px; color: #b6cce7; font-size: 12px; }

    .documento-container { display: flex; gap: 8px; }
    .documento-container select {
        width: 95px;
        min-height: 47px;
        flex-shrink: 0;
        padding: 11px 9px;
    }
    .documento-container input { flex: 1; min-width: 0; }

    /* BOTÕES E MENSAGENS */
    .actions { display: flex; gap: 11px; justify-content: flex-end; margin-top: 26px; }
    .button {
        border: 1px solid #5785ba;
        border-radius: 9px;
        padding: 11px 21px;
        background: #1b497c;
        color: var(--text);
        font-weight: 650;
        transition: background .2s, transform .2s;
    }
    .button:hover { background: #275d99; }
    .button-primary {
        background: linear-gradient(135deg, #137ff7, #0963d7);
        border-color: #5ca6ff;
        color: #fff;
        box-shadow: 0 5px 13px rgba(6, 72, 169, .23);
    }
    .button-primary:hover { background: linear-gradient(135deg, #3294ff, #1474e9); }
    .button:disabled { opacity: .55; cursor: not-allowed; }
    .notice { margin-top: 17px; color: var(--muted); font-size: 13px; }
    .notice.success { color: var(--green); }
    .notice.error { color: var(--red); }
    .notice.info { color: var(--gold); }

    /* FILTROS E TABELA DO RH */
    .registros-panel { margin-top: 25px; }
    .registros-toolbar { display: flex; align-items: end; gap: 12px; flex-wrap: wrap; padding: 20px 26px; }
    .registros-toolbar .field { flex: 1 1 160px; }
    .registros-toolbar .field.search { flex: 2 1 250px; }
    .registros-toolbar label { display: block; font-size: 12px; font-weight: 650; margin-bottom: 6px; }
    .registros-toolbar input, .registros-toolbar select {
        width: 100%;
        min-height: 44px;
        padding: 11px 12px;
        border: 1px solid #4c7db5;
        border-radius: 9px;
        background: var(--field-bg);
        color: var(--text);
    }
    .table-scroll { overflow-x: auto; padding: 0 26px 22px; }
    .registros-table { width: 100%; border-collapse: collapse; min-width: 820px; font-size: 13px; }
    .registros-table th {
        padding: 12px 10px;
        background: #164a87;
        border-bottom: 2px solid rgba(244, 181, 45, .75);
        color: #f6faff;
        font-size: 11px;
        text-align: left;
        text-transform: uppercase;
        letter-spacing: .04em;
    }
    .registros-table td { padding: 12px 10px; border-bottom: 1px solid rgba(108, 168, 240, .25); }
    .registros-table tr:hover td { background: rgba(40, 111, 195, .27); }
    .table-feedback { padding: 0 26px 22px; color: var(--muted); font-size: 13px; }
    .registros-count { font-size: 12px; margin-top: 4px; }
    .tipo-tag { color: #9ecbff; }
    .tipo-tag.DESLIGADO { color: #dec3ff; }
    .status-tag {
        display: inline-block;
        padding: 4px 9px;
        border-radius: 999px;
        background: #5a421c;
        color: #ffda88;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }
    
    .status-tag.COMPARECEU { background: #13543e; color: #9af5c8; }
    .status-tag.CANCELADO { background: #54283b; color: #ffb2c2; }

    .status-tag.AUSENTE {
        background: #652b35;
        color: #ffb6c1;
        border: 1px solid #b94b5d;
    }

    .botao-editar {
        padding: 7px 12px;
        border: 1px solid #6aa9f5;
        border-radius: 8px;
        background: #164f97;
        color: #f4f8ff;
        font: inherit;
        font-size: 12px;
        font-weight: 650;
        white-space: nowrap;
    }
    .botao-editar:hover { background: #2166bc; }

    /* MODAL DE EDIÇÃO */
    .edicao-overlay {
        position: fixed;
        inset: 0;
        z-index: 1000;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
        background: rgba(1, 13, 34, .83);
    }
    .edicao-overlay[hidden] { display: none; }
    .edicao-modal {
        width: 100%;
        max-width: 750px;
        max-height: 90vh;
        overflow-y: auto;
        padding: 26px;
        border: 1px solid #5590d1;
        border-top: 3px solid var(--gold);
        border-radius: 16px;
        background: linear-gradient(145deg, #133761, #0a2444);
        box-shadow: 0 24px 70px rgba(0, 9, 27, .75);
    }
    .edicao-cabecalho {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        margin-bottom: 24px;
    }
    .edicao-cabecalho h2 { margin: 0; }
    .edicao-fechar {
        border: 0;
        background: transparent;
        color: #ffb4bd;
        font-size: 26px;
        cursor: pointer;
    }
    .edicao-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
    .edicao-grid select {
        width: 100%;
        min-height: 47px;
        padding: 11px;
        font: inherit;
    }
    .edicao-grid .field.full { grid-column: 1 / -1; }

    /* RESPONSIVIDADE */
    @media (max-width: 860px) {
        .grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 570px) {
        .container { padding: 23px 14px 60px; }
        .panel-header, .panel-body { padding: 20px 16px; }
        .grid, .edicao-grid { grid-template-columns: 1fr; }
        .full, .edicao-grid .field.full { grid-column: auto; }
        .actions { flex-direction: column-reverse; }
        .button { width: 100%; }
        .registros-toolbar { padding: 16px; }
        .table-scroll { padding: 0 16px 16px; }
        .table-feedback { padding: 0 16px 18px; }
        .edicao-modal { padding: 18px; }
    }

    input[type="date"],
    input[type="time"] {
        color-scheme: white;
    }

    input[type="date"]::-webkit-calendar-picker-indicator,
    input[type="time"]::-webkit-calendar-picker-indicator {
        filter: invert(1) brightness(100%);
        opacity: 1;
        cursor: pointer;
    }

</style>

</head>
<body>
    <header class="topbar">
        <div class="brand">
            <div class="brand-icon" aria-hidden="true">⬡</div>
            <div>
                <strong>PORTAL DE ACESSOS</strong>
                <small>Gestão de candidatos e pessoas desligadas</small>
            </div>
        </div>
        <div class="context"><span>RH</span> / Cadastro de entrada</div>
    </header>

    <main class="container">
        <div class="heading">
            <div class="heading-mark" aria-hidden="true">♙</div>
            <div>
                <h1>Cadastro de entrada</h1>
                <p>Agende o comparecimento de candidatos e pessoas desligadas.</p>
            </div>
        </div>

        <section class="panel" aria-labelledby="form-title">
            <div class="panel-header">
                <h2 id="form-title">Novo registro</h2>
                <p>Preencha as informações que serão utilizadas pela Portaria para conferência.</p>
            </div>
            <div class="panel-body">
                <form id="cadastroRH" autocomplete="on" method="post" action="api/salvar_registro.php">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="grid">
                        <div class="field">
                            <span class="legend" id="tipo-label">Tipo de atendimento <span class="required">*</span></span>
                            <div class="options" role="group" aria-labelledby="tipo-label">
                                <label class="option"><input type="radio" name="tipo" value="candidato" checked required> Candidato</label>
                                <label class="option"><input type="radio" name="tipo" value="desligado" required> Desligado</label>
                            </div>
                        </div>
                        <div class="field">
                            <label for="nome">Nome completo <span class="required">*</span></label>
                            <input id="nome" name="nome" type="text" maxlength="150" autocomplete="name" required placeholder="Digite o nome completo">
                        </div>
                            <div class="field">
                                <label for="documento">
                                    Documento de identificação <span class="required">*</span>
                                </label>

                                <div class="documento-container">
                                    <select id="tipoDocumento" name="tipo_documento" required>
                                        <option value="CPF">CPF</option>
                                        <option value="RG">RG</option>
                                          <option value="SD">(S/D)</option>
                                    </select>

                                    <input
                                        id="documento"
                                        name="documento"
                                        type="text"
                                        maxlength="14"
                                        inputmode="numeric"
                                        autocomplete="off"
                                        placeholder="000.000.000-00"
                                        required
                                    >
                                </div>
                            </div>
                        <div class="field">
                            <label for="data">Data agendada <span class="required">*</span></label>
                            <input id="data" name="data" type="date" required>
                        </div>
                        <div class="field">
                            <label for="horario">Horário agendado <span class="required">*</span></label>
                            <input id="horario" name="horario" type="time" required>
                        </div>
                        <div class="field">
                            <label for="responsavel">Procurar por / Responsável <span class="required">*</span></label>
                            <input id="responsavel" name="responsavel" type="text" maxlength="150" required placeholder="Nome do responsável">
                        </div>
                        <div class="field full">
                            <label for="observacoes">Observações internas (opcional)</label>
                            <textarea id="observacoes" name="observacoes" maxlength="300" placeholder="Informações internas para o RH; este campo não será exibido à Portaria."></textarea>
                            <div class="hint">As observações internas devem permanecer restritas ao RH também na futura API.</div>
                        </div>
                    </div>
                    <div class="actions">
                        <button class="button" type="reset">Limpar campos</button>
                        <button class="button button-primary" type="submit" id="salvarRegistro">Salvar registro</button>
                    </div>
                    <p class="notice" id="mensagem" role="status" aria-live="polite">Preencha os dados e clique em Salvar registro.</p>
                </form>
            </div>
        </section>

        <section class="panel registros-panel" aria-labelledby="registros-titulo">
            <div class="panel-header">
                <h2 id="registros-titulo">Registros do RH</h2>
                <p>Agendamentos cadastrados e situação do comparecimento.</p>
                <div class="registros-count" id="contadorRegistros">Carregando registros...</div>
            </div>
            <div class="registros-toolbar">
                <div class="field"><label for="filtroData">Data agendada</label><input type="date" id="filtroData"></div>
                <div class="field"><label for="filtroTipo">Tipo</label><select id="filtroTipo"><option value="">Todos</option><option value="CANDIDATO">Candidato</option><option value="DESLIGADO">Desligado</option></select></div>
                <div class="field search"><label for="filtroBusca">Pesquisar</label><input type="search" id="filtroBusca" maxlength="100" placeholder="Nome, documento ou responsável"></div>
                <button class="button" type="button" id="todosRegistros">Todas as datas</button>
                <button class="button" type="button" id="atualizarRegistros">Atualizar</button>
            </div>
            <div class="table-scroll">
                <table class="registros-table">
                    <thead><tr><th>Nome</th><th>Tipo</th><th>Documento</th><th>Data</th><th>Horário</th><th>Responsável</th><th>Status</th><th>Ações</th></tr></thead>
                    <tbody id="tabelaRegistros"></tbody>
                </table>
            </div>
            <p class="table-feedback" id="estadoRegistros" role="status" aria-live="polite"></p>
        </section>
    </main>

    <!-- Janela de edição de agendamento RH -->
    <div id="edicaoOverlay" class="edicao-overlay" hidden>

        <div
            class="edicao-modal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="tituloEdicao"
        >

            <div class="edicao-cabecalho">
                <div>
                    <h2 id="tituloEdicao">Editar agendamento</h2>
                    <p>Corrija as informações necessárias.</p>
                </div>

                <button
                    type="button"
                    class="edicao-fechar"
                    id="fecharEdicao"
                    aria-label="Fechar edição"
                >×</button>
            </div>

            <form id="formularioEdicao">

                <input type="hidden" name="id" id="edicaoId">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
                >

                <div class="edicao-grid">

                    <div class="field">
                        <label for="edicaoTipo">Tipo de atendimento</label>
                        <select id="edicaoTipo" name="tipo_atendimento" required>
                            <option value="CANDIDATO">Candidato</option>
                            <option value="DESLIGADO">Desligado</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="edicaoNome">Nome completo</label>
                        <input
                            type="text"
                            id="edicaoNome"
                            name="nome_completo"
                            maxlength="150"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="edicaoTipoDocumento">Tipo de documento</label>
                        <select
                            id="edicaoTipoDocumento"
                            name="tipo_documento"
                            required
                        >
                            <option value="">Selecione</option>
                            <option value="CPF">CPF</option>
                            <option value="RG">RG</option>
                            <option value="SD">Sem documento (S/D)</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="edicaoDocumento">Documento</label>
                        <input
                            type="text"
                            id="edicaoDocumento"
                            name="documento"
                            maxlength="20"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="edicaoData">Data agendada</label>
                        <input
                            type="date"
                            id="edicaoData"
                            name="data_agendada"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="edicaoHorario">Horário agendado</label>
                        <input
                            type="time"
                            id="edicaoHorario"
                            name="horario_agendado"
                            required
                        >
                    </div>

                    <div class="field full">
                        <label for="edicaoResponsavel">Responsável</label>
                        <input
                            type="text"
                            id="edicaoResponsavel"
                            name="responsavel"
                            maxlength="150"
                            required
                        >
                    </div>

                    <div class="field full">
                        <label for="edicaoObservacoes">Observações internas</label>
                        <textarea
                            id="edicaoObservacoes"
                            name="observacoes_internas"
                            maxlength="300"
                            rows="3"
                        ></textarea>
                    </div>

                </div>

                <p
                    class="notice"
                    id="mensagemEdicao"
                    role="status"
                    aria-live="polite"
                ></p>

                <div class="actions">
                    <button
                        type="button"
                        class="button"
                        id="cancelarEdicao"
                    >Cancelar</button>

                    <button
                        type="submit"
                        class="button button-primary"
                        id="salvarEdicao"
                    >Salvar alterações</button>
                </div>

            </form>
        </div>
    </div>
    <script>
        const formulario = document.getElementById('cadastroRH');
        const botaoSalvar = document.getElementById('salvarRegistro');
        const mensagem = document.getElementById('mensagem');
        const campoData = document.getElementById('data');

        const tipoDocumento = document.getElementById('tipoDocumento');
        const campoDocumento = document.getElementById('documento');

        function formatarDocumento() {
            const tipo = tipoDocumento.value;

            if (tipo === 'SD') {
                campoDocumento.value = 'S/D';
                return;
            }

            if (tipo === 'CPF') {
                // CPF: mantém a máscara automática.
                let valor = campoDocumento.value
                    .replace(/\D/g, '')
                    .slice(0, 11);

                valor = valor.replace(/^(\d{3})(\d)/, '$1.$2');
                valor = valor.replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3');
                valor = valor.replace(/\.(\d{3})(\d)/, '.$1-$2');

                campoDocumento.value = valor;

            } else {
                // RG: aceita números e letras de diferentes estados.
                // Não força a máscara do estado de São Paulo.
                let valor = campoDocumento.value
                    .toUpperCase()
                    .replace(/[^0-9A-Z]/g, '')
                    .slice(0, 20);

                campoDocumento.value = valor;
            }
        }

      function configurarTipoDocumento() {

        const tipo = tipoDocumento.value;

        if (tipo === 'SD') {

            // Exibe a sigla sem documento.
            campoDocumento.value = 'S/D';

            // Impede edição manual.
            campoDocumento.readOnly = true;

            // Mantém o campo habilitado para envio no formulário.
            campoDocumento.required = false;
            campoDocumento.placeholder = 'Sem documento informado';

            campoDocumento.maxLength = 20;
            campoDocumento.inputMode = 'text';

            return;
        }

        // CPF ou RG: campo editável normalmente.
        campoDocumento.readOnly = false;
        campoDocumento.required = true;
        campoDocumento.value = '';

        campoDocumento.maxLength = tipo === 'CPF' ? 14 : 20;

        campoDocumento.placeholder = tipo === 'CPF'
            ? '000.000.000-00'
            : 'Digite o RG';

        campoDocumento.inputMode = tipo === 'CPF'
            ? 'numeric'
            : 'text';
    }

    tipoDocumento.addEventListener('change', configurarTipoDocumento);

    formulario.addEventListener('reset', () => {
            setTimeout(() => {
                configurarTipoDocumento();
            }, 0);
        });
        campoDocumento.addEventListener('input', formatarDocumento);

        // Data mínima é uma ajuda no navegador; a API também valida a data.
        const agora = new Date();
        const dataLocal = [
            agora.getFullYear(),
            String(agora.getMonth() + 1).padStart(2, '0'),
            String(agora.getDate()).padStart(2, '0')
        ].join('-');
        campoData.min = dataLocal;

        function mostrarMensagem(texto, tipo) {
            mensagem.textContent = texto;
            mensagem.className = 'notice ' + tipo;
        }

        formulario.addEventListener('submit', async function (evento) {
            evento.preventDefault();

            if (!formulario.reportValidity()) {
                return;
            }

            botaoSalvar.disabled = true;
            botaoSalvar.textContent = 'Salvando...';
            mostrarMensagem('Validando e enviando o registro...', 'info');

            try {
                const resposta = await fetch(formulario.action, {
                    method: 'POST',
                    body: new FormData(formulario),
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json' }
                });

                const resultado = await resposta.json();

                if (!resposta.ok || !resultado.sucesso) {

                    // Documento já cadastrado: abre o modal.
                    if (
                        resposta.status === 409 &&
                        resultado.mensagem?.includes('já está cadastrado')
                    ) {
                        const modal = document.getElementById('modalDocumentoDuplicado');

                        if (modal && !modal.open) {
                            modal.showModal();
                        }

                        return;
                    }

                    // Outros erros continuam aparecendo normalmente.
                    mostrarMensagem(
                        resultado.mensagem || 'Não foi possível salvar.',
                        'error'
                    );

                    return;
                }

                mostrarMensagem('Registro nº ' + resultado.id + ' salvo com sucesso!', 'success');
                formulario.reset();
                configurarTipoDocumento();
                await carregarRegistros();
            } catch (erro) {
                mostrarMensagem('Falha ao comunicar com o servidor. Verifique a conexão e tente novamente.', 'error');
            } finally {
                botaoSalvar.disabled = false;
                botaoSalvar.textContent = 'Salvar registro';
            }
        });

        // A API retorna os registros; textContent impede interpretar dados do banco como HTML.
        const filtroData = document.getElementById('filtroData');
        const filtroTipo = document.getElementById('filtroTipo');
        const filtroBusca = document.getElementById('filtroBusca');
        const tabelaRegistros = document.getElementById('tabelaRegistros');
        const estadoRegistros = document.getElementById('estadoRegistros');
        const contadorRegistros = document.getElementById('contadorRegistros');
        filtroData.value = dataLocal;

        function formatarData(valor) {
            if (!/^\d{4}-\d{2}-\d{2}$/.test(valor || '')) return '-';
            const [ano, mes, dia] = valor.split('-');
            return `${dia}/${mes}/${ano}`;
        }

        function adicionarCelula(linha, conteudo, classe = '') {
            const celula = document.createElement('td');
            if (classe) celula.className = classe;
            celula.textContent = conteudo ?? '-';
            linha.appendChild(celula);
            return celula;
        }

        async function carregarRegistros() {
            estadoRegistros.textContent = 'Consultando agendamentos...';
            const parametros = new URLSearchParams({
                data: filtroData.value,
                tipo: filtroTipo.value,
                busca: filtroBusca.value.trim(),
                limite: '200'
            });

            try {
                const resposta = await fetch('api/listar_registros.php?' + parametros.toString(), {
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store'
                });
                const resultado = await resposta.json();
                if (!resposta.ok || !resultado.sucesso || !Array.isArray(resultado.registros)) {
                    throw new Error(resultado.mensagem || 'Falha ao consultar registros.');
                }
                tabelaRegistros.replaceChildren();
                for (const registro of resultado.registros) {
                    const linha = document.createElement('tr');
                    adicionarCelula(linha, registro.nome_completo);
                    adicionarCelula(linha, registro.tipo_atendimento, 'tipo-tag ' + registro.tipo_atendimento);
                    const tipoDocumento = ['CPF', 'RG'].includes(registro.tipo_documento)
                        ? registro.tipo_documento + ': '
                        : '';

                    adicionarCelula(
                        linha,
                        tipoDocumento + (registro.documento || '-')
                    );
                    adicionarCelula(linha, formatarData(registro.data_agendada));
                    adicionarCelula(linha, registro.horario_agendado);
                    adicionarCelula(linha, registro.responsavel);
                    const celulaStatus = document.createElement('td');
                    const status = document.createElement('span');
                    const tiposStatus = {
                        AGUARDANDO: 'Aguardando',
                        COMPARECEU: 'Compareceu',
                        AUSENTE: 'Não compareceu',
                        CANCELADO: 'Cancelado'
                    };
                    status.className = 'status-tag ' + (tiposStatus[registro.status] ? registro.status : '');
                    status.textContent = tiposStatus[registro.status] || registro.status || '-';
                    celulaStatus.appendChild(status);
                    linha.appendChild(celulaStatus);

                    // Coluna de ações
                    const celulaAcoes = document.createElement('td');

                    const botaoEditar = document.createElement('button');
                    botaoEditar.type = 'button';
                    botaoEditar.className = 'botao-editar';
                    botaoEditar.textContent = '✎ Editar';

                    botaoEditar.addEventListener('click', () => {
                        abrirEdicao(registro);
                    });

                    celulaAcoes.appendChild(botaoEditar);
                    linha.appendChild(celulaAcoes);

                    tabelaRegistros.appendChild(linha);
                }
                contadorRegistros.textContent = `${resultado.registros.length} registro(s) encontrado(s)`;
                estadoRegistros.textContent = resultado.registros.length ? '' : 'Nenhum agendamento encontrado para os filtros selecionados.';
            } catch (erro) {
                tabelaRegistros.replaceChildren();
                contadorRegistros.textContent = 'Consulta indisponível';
                estadoRegistros.textContent = erro.message || 'Não foi possível carregar os registros.';
            }
        }

        document.getElementById('atualizarRegistros').addEventListener('click', carregarRegistros);
        document.getElementById('todosRegistros').addEventListener('click', function () {
            filtroData.value = '';
            carregarRegistros();
        });
        filtroData.addEventListener('change', carregarRegistros);
        filtroTipo.addEventListener('change', carregarRegistros);
        let pesquisaPendente;
        filtroBusca.addEventListener('input', function () {
            clearTimeout(pesquisaPendente);
            pesquisaPendente = setTimeout(carregarRegistros, 350);
        });

        // ======================================================
// EDIÇÃO DOS AGENDAMENTOS DO RH
// ======================================================

const edicaoOverlay = document.getElementById('edicaoOverlay');
const formularioEdicao = document.getElementById('formularioEdicao');
const mensagemEdicao = document.getElementById('mensagemEdicao');
const salvarEdicao = document.getElementById('salvarEdicao');

const edicaoTipoDocumento = document.getElementById('edicaoTipoDocumento');
const edicaoDocumento = document.getElementById('edicaoDocumento');

let botaoOrigemEdicao = null;

function ajustarDocumentoEdicao(limpar = false) {

    const tipo = edicaoTipoDocumento.value;

    if (tipo === 'SD') {

        edicaoDocumento.value = 'S/D';
        edicaoDocumento.readOnly = true;
        edicaoDocumento.required = false;
        edicaoDocumento.maxLength = 20;
        edicaoDocumento.inputMode = 'text';
        edicaoDocumento.placeholder = 'Sem documento informado';

        return;
    }

    edicaoDocumento.readOnly = false;
    edicaoDocumento.required = true;
    edicaoDocumento.maxLength = tipo === 'CPF' ? 14 : 20;
    edicaoDocumento.inputMode = tipo === 'CPF'
        ? 'numeric'
        : 'text';

    edicaoDocumento.placeholder = tipo === 'CPF'
        ? '000.000.000-00'
        : 'Digite o RG';

    if (limpar) {
        edicaoDocumento.value = '';
    }
}

function formatarDocumentoEdicao() {

    if (edicaoTipoDocumento.value === 'SD') {
        edicaoDocumento.value = 'S/D';
        return;
    }

    if (edicaoTipoDocumento.value === 'CPF') {
        let valor = edicaoDocumento.value
            .replace(/\D/g, '')
            .slice(0, 11);

        valor = valor.replace(/^(\d{3})(\d)/, '$1.$2');
        valor = valor.replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3');
        valor = valor.replace(/\.(\d{3})(\d)/, '.$1-$2');

        edicaoDocumento.value = valor;
    } else {
        edicaoDocumento.value = edicaoDocumento.value
            .toUpperCase()
            .replace(/[^0-9A-Z]/g, '')
            .slice(0, 20);
    }
}

function abrirEdicao(registro) {
    botaoOrigemEdicao = document.activeElement;

    document.getElementById('edicaoId').value = registro.id;

    document.getElementById('edicaoTipo').value =
        registro.tipo_atendimento || 'CANDIDATO';

    document.getElementById('edicaoNome').value =
        registro.nome_completo || '';

    edicaoTipoDocumento.value = registro.tipo_documento || '';

    ajustarDocumentoEdicao();

    edicaoDocumento.value = edicaoTipoDocumento.value === 'SD'
    ? 'S/D'
    : (registro.documento || '');

    document.getElementById('edicaoData').value =
        registro.data_agendada || '';

    document.getElementById('edicaoHorario').value =
        (registro.horario_agendado || '').slice(0, 5);

    document.getElementById('edicaoResponsavel').value =
        registro.responsavel || '';

    document.getElementById('edicaoObservacoes').value =
        registro.observacoes_internas || '';

    mensagemEdicao.textContent = '';
    mensagemEdicao.className = 'notice';

    edicaoOverlay.hidden = false;
    document.getElementById('edicaoNome').focus();
}

function fecharJanelaEdicao() {
    edicaoOverlay.hidden = true;
    formularioEdicao.reset();

    if (botaoOrigemEdicao && botaoOrigemEdicao.isConnected) {
        botaoOrigemEdicao.focus();
    }

    botaoOrigemEdicao = null;
}

edicaoTipoDocumento.addEventListener('change', () => {
    ajustarDocumentoEdicao(true);
    edicaoDocumento.focus();
});

edicaoDocumento.addEventListener('input', formatarDocumentoEdicao);

document.getElementById('fecharEdicao').addEventListener(
    'click',
    fecharJanelaEdicao
);

document.getElementById('cancelarEdicao').addEventListener(
    'click',
    fecharJanelaEdicao
);

edicaoOverlay.addEventListener('click', (evento) => {
    if (evento.target === edicaoOverlay) {
        fecharJanelaEdicao();
    }
});

document.addEventListener('keydown', (evento) => {
    if (evento.key === 'Escape' && !edicaoOverlay.hidden) {
        fecharJanelaEdicao();
    }
});

        formularioEdicao.addEventListener('submit', async (evento) => {
            evento.preventDefault();

            if (!formularioEdicao.reportValidity()) {
                return;
            }

            salvarEdicao.disabled = true;
            salvarEdicao.textContent = 'Salvando...';

            mensagemEdicao.textContent = 'Salvando alterações...';
            mensagemEdicao.className = 'notice info';

            try {
                const resposta = await fetch('api/editar_registro.php', {
                    method: 'POST',
                    body: new FormData(formularioEdicao),
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json'
                    }
                });

                const resultado = await resposta.json();

                if (!resposta.ok || !resultado.sucesso) {
                    throw new Error(
                        resultado.mensagem || 'Não foi possível salvar as alterações.'
                    );
                }

                fecharJanelaEdicao();

                await carregarRegistros();

                estadoRegistros.textContent =
                    resultado.mensagem || 'Agendamento atualizado com sucesso.';

            } catch (erro) {
                mensagemEdicao.textContent =
                    erro.message || 'Erro ao atualizar agendamento.';

                mensagemEdicao.className = 'notice error';

            } finally {
                salvarEdicao.disabled = false;
                salvarEdicao.textContent = 'Salvar alterações';
            }
        });
        // Carrega os registros ao abrir a página.
        carregarRegistros();

        // Atualiza automaticamente a listagem a cada 5 segundos.
        setInterval(() => {
            if (!document.hidden) {
                carregarRegistros();
            }
        }, 5000);

        document.addEventListener('DOMContentLoaded', () => {

            const modalDuplicado = document.getElementById('modalDocumentoDuplicado');

            const botaoFechar = document.getElementById('fecharModalDuplicado');

            const botaoEntendi = document.getElementById('entendiModalDuplicado');

            if (!modalDuplicado || !botaoFechar || !botaoEntendi) {
                console.error('Elementos do modal de documento duplicado não encontrados.');
                return;
            }

            botaoFechar.addEventListener('click', () => {
                modalDuplicado.close();
            });

            botaoEntendi.addEventListener('click', () => {
                modalDuplicado.close();
            });

        });
        
    </script>
    <!-- Modal de documento duplicado -->
    <dialog
        id="modalDocumentoDuplicado"
        style="
            width: calc(100% - 32px);
            max-width: 440px;
            padding: 28px;
            border: 1px solid #5689bf;
            border-top: 4px solid #f4b52d;
            border-radius: 16px;
            background: #102b50;
            color: #ffffff;
            text-align: center;
            box-shadow: 0 25px 70px rgba(0,0,0,.6);
        "
    >
        <div style="text-align: right;">
            <button
                type="button"
                id="fecharModalDuplicado"
                style="
                    background: transparent;
                    border: none;
                    color: white;
                    font-size: 26px;
                    cursor: pointer;
                "
            >×</button>
        </div>

        <div style="font-size: 42px;">⚠️</div>

        <h2 style="color: #f4b52d;">
            Documento já cadastrado!
        </h2>

        <p style="line-height: 1.7;">
            O CPF ou RG informado já está registrado no sistema.
        </p>

        <p>
            Confira os dados antes de continuar.
            Não é permitido cadastrar outro candidato
            com o mesmo documento.
        </p>

        <button
            type="button"
            id="entendiModalDuplicado"
            style="
                margin-top: 15px;
                padding: 11px 24px;
                background: #1479ee;
                border: none;
                border-radius: 8px;
                color: white;
                font-weight: bold;
                cursor: pointer;
            "
        >
            Entendi
        </button>
    </dialog>
</body>
</html>
