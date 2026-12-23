<?php

session_start();

if (empty($_SESSION['usuario'])) {

    header('Location: ../login.php');

    exit;

}

// Identifica o usuário logado.

$usuarioLogado = strtolower(

    trim((string) ($_SESSION['usuario'] ?? ''))

);



// Identifica o perfil do usuário.

$tipoUsuario = strtolower(

    trim((string) ($_SESSION['tipoUsuario'] ?? ''))

);



// Permite somente PORTARIA e ADMIN.

if (

    $tipoUsuario !== 'admin' &&

    $usuarioLogado !== 'portaria'

) {

    http_response_code(403);

    exit('Acesso negado. Área exclusiva da Portaria.');

}



if (empty($_SESSION['portal_portaria_csrf'])) {

    $_SESSION['portal_portaria_csrf'] = bin2hex(random_bytes(32));

}



$csrf = $_SESSION['portal_portaria_csrf'];



// Token utilizado pela API de edição.

if (empty($_SESSION['csrf_portal_acessos'])) {

    $_SESSION['csrf_portal_acessos'] = bin2hex(random_bytes(32));

}



$csrfEdicao = $_SESSION['csrf_portal_acessos'];

?>

<!doctype html>

<html lang="pt-BR">

<head>

<meta charset="utf-8">

<meta name="viewport" content="width=device-width,initial-scale=1">

<title>Portal de Acessos | Portaria</title>

<style>

    /* ==========================================================

       PORTAL DE ACESSOS | PORTARIA

       Identidade visual corporativa: azul, dourado e branco

       ========================================================== */



    :root {

        color-scheme: dark;

        --bg: #163e78;

        --panel: #102b50;

        --panel-alt: #153c70;

        --border: #457bac;

        --text: #f4f8ff;

        --muted: #bdd1e7;

        --blue: #1479ee;

        --blue-hover: #328fff;

        --gold: #f4b52d;

        --green: #70dfad;

        --red: #ff8793;

        --input: #071e3d;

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

        font: 14px/1.5 system-ui, -apple-system, 'Segoe UI', sans-serif;

    }



    button, input, select { font: inherit; }

    button { cursor: pointer; }

    button:disabled { opacity: .55; cursor: not-allowed; }

    button:focus-visible, input:focus-visible, select:focus-visible {

        outline: 2px solid var(--gold);

        outline-offset: 2px;

    }



    /* Cabeçalho */

    .bar {

        background: linear-gradient(100deg, rgba(8, 33, 70, .97), rgba(13, 58, 112, .95));

        border-bottom: 1px solid rgba(244, 181, 45, .55);

        padding: 17px clamp(20px, 4vw, 60px);

        display: flex;

        justify-content: space-between;

        gap: 16px;

        align-items: center;

        flex-wrap: wrap;

        box-shadow: 0 8px 28px rgba(4, 18, 42, .2);

    }



    .brand { font-weight: 800; font-size: 17px; letter-spacing: .03em; }

    .brand small { display: block; color: var(--muted); font-weight: 400; font-size: 12px; }

    .tag { color: var(--gold); font-weight: 700; }



    /* Área principal e indicadores */

    .wrap { max-width: 1600px; margin: auto; padding: 30px 26px 65px; }

    .intro {

        display: flex;

        justify-content: space-between;

        gap: 20px;

        flex-wrap: wrap;

        align-items: center;

        margin-bottom: 22px;

        text-shadow: 0 2px 8px rgba(4, 22, 50, .15);

    }

    .intro h1 { font-size: 28px; margin: 0; color: #fff; }

    .muted { color: var(--muted); }

    .metrics { display: flex; gap: 12px; flex-wrap: wrap; }

    .metric {

        padding: 12px 22px;

        min-width: 140px;

        background: linear-gradient(145deg, rgba(17, 57, 104, .96), rgba(10, 38, 78, .96));

        border: 1px solid rgba(131, 179, 233, .5);

        border-top: 2px solid var(--gold);

        border-radius: 11px;

        box-shadow: 0 10px 24px rgba(6, 24, 55, .22);

    }

    .metric strong { display: block; font-size: 25px; color: #fff; line-height: 1.2; }

    .metric span { color: var(--muted); font-size: 12px; }



    /* Cards / tabela / detalhes */

    .layout {

        display: grid;

        grid-template-columns: minmax(0, 1fr) 310px;

        gap: 16px;

        align-items: start;

    }

    .card {

        min-width: 0;

        background: linear-gradient(145deg, rgba(15, 45, 86, .96), rgba(7, 29, 62, .97));

        border: 1px solid rgba(137, 185, 235, .5);

        border-top: 3px solid var(--gold);

        border-radius: 15px;

        overflow: hidden;

        box-shadow: 0 18px 42px rgba(3, 17, 42, .32);

        backdrop-filter: blur(7px);

    }

    .card h2 { font-size: 18px; margin: 0; color: #fff; }

    .cardhead {

        padding: 19px 20px;

        border-bottom: 1px solid rgba(142, 188, 238, .27);

        background: rgba(38, 88, 153, .32);

        display: flex;

        justify-content: space-between;

        align-items: center;

        gap: 16px;

        flex-wrap: wrap;

    }

    .tools { display: flex; gap: 9px; align-items: center; flex-wrap: wrap; }

    input {

        background: var(--input);

        color: var(--text);

        border: 1px solid #5185bb;

        border-radius: 8px;

        padding: 10px 11px;

        min-height: 42px;

        outline: none;

    }

    input::placeholder { color: #9bb9d8; }

    input[type='search'] { min-width: 250px; }

    input[type='date']::-webkit-calendar-picker-indicator { filter: invert(.85); cursor: pointer; }



    /* Botões */

    .btn {

        background: #1c487a;

        color: #f4f8ff;

        padding: 9px 12px;

        border: 1px solid #5c91c7;

        border-radius: 8px;

        transition: background-color .18s, border-color .18s, transform .18s;

    }

    .btn:hover:not(:disabled) { background: #275e9d; border-color: #8bbdf1; }

    .btn:active:not(:disabled) { transform: translateY(1px); }

    .primary { background: var(--blue); border-color: #429cff; color: #fff; font-weight: 700; }

    .primary:hover:not(:disabled) { background: var(--blue-hover); border-color: #82bcff; }



    /* Tabela */

    .scroll { overflow-x: auto; }

    table { width: 100%; border-collapse: collapse; min-width: 780px; }

    th {

        text-align: left;

        background: #1b4b86;

        border-bottom: 2px solid rgba(244, 181, 45, .8);

        font-size: 11px;

        color: #f4f8ff;

        letter-spacing: .05em;

        padding: 12px;

        white-space: nowrap;

    }

    td {

        padding: 12px;

        border-bottom: 1px solid rgba(143, 190, 234, .22);

        font-size: 13px;

    }

    tr[data-id] { cursor: pointer; }

    tr.selected { background: rgba(39, 106, 183, .54); }

    tr:hover { background: rgba(47, 105, 171, .30); }

    tr.selected:hover { background: rgba(43, 112, 192, .63); }



    /* Etiquetas */

    .pill {

        display: inline-block;

        padding: 4px 9px;

        border-radius: 20px;

        white-space: nowrap;

        font-size: 11px;

        font-weight: 700;

    }

    .wait { background: #58421b; color: #ffdc7b; }

    .ok { background: #134936; color: #8becbc; }

    .cancel { background: #4c2536; color: #ffb0bd; }

    .candidate { background: #165c9a; color: #d0e9ff; }

    .terminated { background: #4b347c; color: #e4d0ff; }



    /* Detalhamento lateral */

    .detail { padding: 22px; }

    .detail h2 { margin-bottom: 17px; }

    .info { margin: 0 0 16px; }

    .info label { display: block; font-size: 12px; color: #bdd1e7; margin-bottom: 3px; }

    .info div { overflow-wrap: anywhere; font-size: 15px; color: #fff; font-weight: 550; }

    .statusbox {

        padding: 14px;

        background: rgba(5, 25, 53, .72);

        border: 1px solid #517eb0;

        border-left: 3px solid var(--gold);

        border-radius: 10px;

        margin: 18px 0;

    }

    .message { margin: 14px 20px; font-size: 13px; min-height: 22px; }

    .error { color: var(--red); }

    .success { color: var(--green); }

    .hide { display: none !important; }



    /* Modal de edição */

    .edicao-overlay {

        position: fixed;

        inset: 0;

        z-index: 1000;

        display: flex;

        align-items: center;

        justify-content: center;

        padding: 20px;

        background: rgba(2, 10, 27, .82);

        backdrop-filter: blur(5px);

    }

    .edicao-overlay[hidden] { display: none; }

    .edicao-modal {

        width: 100%;

        max-width: 540px;

        max-height: 90vh;

        overflow-y: auto;

        padding: 26px;

        border: 1px solid #6496cb;

        border-top: 3px solid var(--gold);

        border-radius: 16px;

        background: linear-gradient(145deg, #153a69, #09264a);

        box-shadow: 0 25px 70px rgba(0, 8, 28, .8);

    }

    .edicao-cabecalho {

        display: flex;

        justify-content: space-between;

        align-items: center;

        gap: 16px;

        margin-bottom: 22px;

    }

    .edicao-cabecalho h2 { margin: 0; font-size: 19px; }

    .edicao-cabecalho button {

        border: 0;

        background: transparent;

        color: #ffadb6;

        font-size: 26px;

        line-height: 1;

        cursor: pointer;

    }

    .edicao-field { margin-bottom: 17px; }

    .edicao-field label { display: block; margin-bottom: 7px; font-size: 12px; font-weight: 650; }

    .edicao-field input,

    .edicao-field select {

        width: 100%;

        min-height: 44px;

        padding: 11px 12px;

        border: 1px solid #5689bf;

        border-radius: 9px;

        background: var(--input);

        color: var(--text);

        font: inherit;

    }

    .edicao-field input:focus,

    .edicao-field select:focus { border-color: var(--gold); outline: 1px solid var(--gold); }

    .edicao-acoes { display: flex; justify-content: flex-end; flex-wrap: wrap; gap: 10px; margin-top: 23px; }

    .edicao-feedback { font-size: 13px; min-height: 20px; margin-top: 10px; }



    /* Responsividade */

    @media (max-width: 950px) {

        .layout { grid-template-columns: 1fr; }

        .detail { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px 18px; }

        .detail h2, .detail .statusbox, .detail button { grid-column: 1 / -1; }

        .detail #vazio, .detail #selecionado { grid-column: 1 / -1; }

    }

    @media (max-width: 540px) {

        .bar { padding: 15px 16px; }

        .wrap { padding: 20px 12px 45px; }

        .intro h1 { font-size: 23px; }

        .tools { width: 100%; }

        .tools input[type='search'] { min-width: 0; width: 100%; }

        .metric { min-width: calc(50% - 8px); padding: 11px 15px; }

        .detail { display: block; }

        .edicao-modal { padding: 20px 16px; }

        .edicao-acoes .btn { flex: 1 1 auto; }

    }


    /* Botão de histórico ao lado dos indicadores */
    .intro-actions { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
    .btn-historico { display: inline-flex; align-items: center; justify-content: center; min-height: 46px; padding: 11px 19px; border: 1px solid #e4b844; border-radius: 10px; background: linear-gradient(145deg, #153c70, #0c2850); color: #fff; font-size: 14px; font-weight: 700; text-decoration: none; white-space: nowrap; }
    .btn-historico:hover { background: #245d9d; border-color: #ffcf56; }
    .btn-historico:focus-visible { outline: 2px solid var(--gold); outline-offset: 3px; }
    @media (max-width: 540px) { .intro-actions { width: 100%; } .btn-historico { width: 100%; } }
</style><style>

    /* ==========================================================

       PORTAL DE ACESSOS | PORTARIA

       Identidade visual corporativa: azul, dourado e branco

       ========================================================== */



    :root {

        color-scheme: dark;

        --bg: #163e78;

        --panel: #102b50;

        --panel-alt: #153c70;

        --border: #457bac;

        --text: #f4f8ff;

        --muted: #bdd1e7;

        --blue: #1479ee;

        --blue-hover: #328fff;

        --gold: #f4b52d;

        --green: #70dfad;

        --red: #ff8793;

        --input: #071e3d;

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

        font: 14px/1.5 system-ui, -apple-system, 'Segoe UI', sans-serif;

    }



    button, input, select { font: inherit; }

    button { cursor: pointer; }

    button:disabled { opacity: .55; cursor: not-allowed; }

    button:focus-visible, input:focus-visible, select:focus-visible {

        outline: 2px solid var(--gold);

        outline-offset: 2px;

    }



    /* Cabeçalho */

    .bar {

        background: linear-gradient(100deg, rgba(8, 33, 70, .97), rgba(13, 58, 112, .95));

        border-bottom: 1px solid rgba(244, 181, 45, .55);

        padding: 17px clamp(20px, 4vw, 60px);

        display: flex;

        justify-content: space-between;

        gap: 16px;

        align-items: center;

        flex-wrap: wrap;

        box-shadow: 0 8px 28px rgba(4, 18, 42, .2);

    }



    .brand { font-weight: 800; font-size: 17px; letter-spacing: .03em; }

    .brand small { display: block; color: var(--muted); font-weight: 400; font-size: 12px; }

    .tag { color: var(--gold); font-weight: 700; }



    /* Área principal e indicadores */

    .wrap { max-width: 1600px; margin: auto; padding: 30px 26px 65px; }

    .intro {

        display: flex;

        justify-content: space-between;

        gap: 20px;

        flex-wrap: wrap;

        align-items: center;

        margin-bottom: 22px;

        text-shadow: 0 2px 8px rgba(4, 22, 50, .15);

    }

    .intro h1 { font-size: 28px; margin: 0; color: #fff; }

    .muted { color: var(--muted); }

    .metrics { display: flex; gap: 12px; flex-wrap: wrap; }

    .metric {

        padding: 12px 22px;

        min-width: 140px;

        background: linear-gradient(145deg, rgba(17, 57, 104, .96), rgba(10, 38, 78, .96));

        border: 1px solid rgba(131, 179, 233, .5);

        border-top: 2px solid var(--gold);

        border-radius: 11px;

        box-shadow: 0 10px 24px rgba(6, 24, 55, .22);

    }

    .metric strong { display: block; font-size: 25px; color: #fff; line-height: 1.2; }

    .metric span { color: var(--muted); font-size: 12px; }



    /* Cards / tabela / detalhes */

    .layout {

        display: grid;

        grid-template-columns: minmax(0, 1fr) 310px;

        gap: 16px;

        align-items: start;

    }

    .card {

        min-width: 0;

        background: linear-gradient(145deg, rgba(15, 45, 86, .96), rgba(7, 29, 62, .97));

        border: 1px solid rgba(137, 185, 235, .5);

        border-top: 3px solid var(--gold);

        border-radius: 15px;

        overflow: hidden;

        box-shadow: 0 18px 42px rgba(3, 17, 42, .32);

        backdrop-filter: blur(7px);

    }

    .card h2 { font-size: 18px; margin: 0; color: #fff; }

    .cardhead {

        padding: 19px 20px;

        border-bottom: 1px solid rgba(142, 188, 238, .27);

        background: rgba(38, 88, 153, .32);

        display: flex;

        justify-content: space-between;

        align-items: center;

        gap: 16px;

        flex-wrap: wrap;

    }

    .tools { display: flex; gap: 9px; align-items: center; flex-wrap: wrap; }

    input {

        background: var(--input);

        color: var(--text);

        border: 1px solid #5185bb;

        border-radius: 8px;

        padding: 10px 11px;

        min-height: 42px;

        outline: none;

    }

    input::placeholder { color: #9bb9d8; }

    input[type='search'] { min-width: 250px; }

    input[type='date']::-webkit-calendar-picker-indicator { filter: invert(.85); cursor: pointer; }



    /* Botões */

    .btn {

        background: #1c487a;

        color: #f4f8ff;

        padding: 9px 12px;

        border: 1px solid #5c91c7;

        border-radius: 8px;

        transition: background-color .18s, border-color .18s, transform .18s;

    }

    .btn:hover:not(:disabled) { background: #275e9d; border-color: #8bbdf1; }

    .btn:active:not(:disabled) { transform: translateY(1px); }

    .primary { background: var(--blue); border-color: #429cff; color: #fff; font-weight: 700; }

    .primary:hover:not(:disabled) { background: var(--blue-hover); border-color: #82bcff; }



    /* Tabela */

    .scroll { overflow-x: auto; }

    table { width: 100%; border-collapse: collapse; min-width: 780px; }

    th {

        text-align: left;

        background: #1b4b86;

        border-bottom: 2px solid rgba(244, 181, 45, .8);

        font-size: 11px;

        color: #f4f8ff;

        letter-spacing: .05em;

        padding: 12px;

        white-space: nowrap;

    }

    td {

        padding: 12px;

        border-bottom: 1px solid rgba(143, 190, 234, .22);

        font-size: 13px;

    }

    tr[data-id] { cursor: pointer; }

    tr.selected { background: rgba(39, 106, 183, .54); }

    tr:hover { background: rgba(47, 105, 171, .30); }

    tr.selected:hover { background: rgba(43, 112, 192, .63); }



    /* Etiquetas */

    .pill {

        display: inline-block;

        padding: 4px 9px;

        border-radius: 20px;

        white-space: nowrap;

        font-size: 11px;

        font-weight: 700;

    }

    .wait { background: #58421b; color: #ffdc7b; }

    .ok { background: #134936; color: #8becbc; }

    .cancel { background: #4c2536; color: #ffb0bd; }

    .candidate { background: #165c9a; color: #d0e9ff; }

    .terminated { background: #4b347c; color: #e4d0ff; }



    /* Detalhamento lateral */

    .detail { padding: 22px; }

    .detail h2 { margin-bottom: 17px; }

    .info { margin: 0 0 16px; }

    .info label { display: block; font-size: 12px; color: #bdd1e7; margin-bottom: 3px; }

    .info div { overflow-wrap: anywhere; font-size: 15px; color: #fff; font-weight: 550; }

    .statusbox {

        padding: 14px;

        background: rgba(5, 25, 53, .72);

        border: 1px solid #517eb0;

        border-left: 3px solid var(--gold);

        border-radius: 10px;

        margin: 18px 0;

    }

    .message { margin: 14px 20px; font-size: 13px; min-height: 22px; }

    .error { color: var(--red); }

    .success { color: var(--green); }

    .hide { display: none !important; }



    /* Modal de edição */

    .edicao-overlay {

        position: fixed;

        inset: 0;

        z-index: 1000;

        display: flex;

        align-items: center;

        justify-content: center;

        padding: 20px;

        background: rgba(2, 10, 27, .82);

        backdrop-filter: blur(5px);

    }

    .edicao-overlay[hidden] { display: none; }

    .edicao-modal {

        width: 100%;

        max-width: 540px;

        max-height: 90vh;

        overflow-y: auto;

        padding: 26px;

        border: 1px solid #6496cb;

        border-top: 3px solid var(--gold);

        border-radius: 16px;

        background: linear-gradient(145deg, #153a69, #09264a);

        box-shadow: 0 25px 70px rgba(0, 8, 28, .8);

    }

    .edicao-cabecalho {

        display: flex;

        justify-content: space-between;

        align-items: center;

        gap: 16px;

        margin-bottom: 22px;

    }

    .edicao-cabecalho h2 { margin: 0; font-size: 19px; }

    .edicao-cabecalho button {

        border: 0;

        background: transparent;

        color: #ffadb6;

        font-size: 26px;

        line-height: 1;

        cursor: pointer;

    }

    .edicao-field { margin-bottom: 17px; }

    .edicao-field label { display: block; margin-bottom: 7px; font-size: 12px; font-weight: 650; }

    .edicao-field input,

    .edicao-field select {

        width: 100%;

        min-height: 44px;

        padding: 11px 12px;

        border: 1px solid #5689bf;

        border-radius: 9px;

        background: var(--input);

        color: var(--text);

        font: inherit;

    }

    .edicao-field input:focus,

    .edicao-field select:focus { border-color: var(--gold); outline: 1px solid var(--gold); }

    .edicao-acoes { display: flex; justify-content: flex-end; flex-wrap: wrap; gap: 10px; margin-top: 23px; }

    .edicao-feedback { font-size: 13px; min-height: 20px; margin-top: 10px; }



    /* Responsividade */

    @media (max-width: 950px) {

        .layout { grid-template-columns: 1fr; }

        .detail { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px 18px; }

        .detail h2, .detail .statusbox, .detail button { grid-column: 1 / -1; }

        .detail #vazio, .detail #selecionado { grid-column: 1 / -1; }

    }

    @media (max-width: 540px) {

        .bar { padding: 15px 16px; }

        .wrap { padding: 20px 12px 45px; }

        .intro h1 { font-size: 23px; }

        .tools { width: 100%; }

        .tools input[type='search'] { min-width: 0; width: 100%; }

        .metric { min-width: calc(50% - 8px); padding: 11px 15px; }

        .detail { display: block; }

        .edicao-modal { padding: 20px 16px; }

        .edicao-acoes .btn { flex: 1 1 auto; }

    }

</style>



</head>

<body>

<header class="bar"><div class="brand">🛡 PORTAL DE ACESSOS <small>Controle de entrada e confirmação de comparecimento</small></div><div class="tag">PORTARIA &nbsp;|&nbsp; <?= htmlspecialchars((string) $_SESSION['usuario'], ENT_QUOTES, 'UTF-8') ?></div></header>

<main class="wrap">

 <div class="intro"><div><h1>Controle de entrada</h1><div class="muted">Confira nome, documento e horário antes de confirmar o comparecimento.</div></div><div class="intro-actions"><a class="btn btn-historico" href="historico_acessos.php" title="Consultar histórico de comparecimentos e ausências">🕘 Histórico</a><div class="metrics"><div class="metric"><strong id="aguardando">—</strong><span>Aguardando</span></div><div class="metric"><strong id="compareceram">—</strong><span>Compareceram</span></div><div class="metric"><strong id="total">—</strong><span>Total agendado</span></div></div></div></div>

 <div class="layout"><section class="card"><div class="cardhead"><div><h2>Agendamentos</h2><div class="muted">Pessoas previstas para comparecimento</div></div><div class="tools"><input type="date" id="data"><input type="search" id="busca" placeholder="Buscar por nome, documento ou responsável" aria-label="Buscar agendamentos"><button class="btn" id="atualizar" type="button">Atualizar</button></div></div><div class="scroll"><table><thead><tr><th>HORÁRIO</th><th>NOME</th><th>DOCUMENTO</th><th>TIPO</th><th>PROCURAR POR</th><th>STATUS</th><th>CONFIRMAÇÃO</th></tr></thead><tbody id="linhas"><tr><td colspan="7">Carregando agendamentos...</td></tr></tbody></table></div><div id="aviso" class="message" role="status" aria-live="polite"></div></section>

 <aside class="card">

    <div class="detail">



        <h2>Detalhes da pessoa</h2>



        <div id="vazio" class="muted">

            Selecione uma pessoa na tabela para conferir os dados.

        </div>



        <div id="selecionado" class="hide">



            <!-- Nome completo -->

            <div class="info">

                <label>Nome completo</label>

                <div id="dNome"></div>

            </div>



            <!-- Documento -->

            <div class="info">

                <label>Documento</label>

                <div id="dDocumento"></div>

            </div>



            <!-- Data e horário -->

            <div class="info">

                <label>Data / Horário agendado</label>

                <div id="dAgendamento"></div>

            </div>



            <!-- Responsável -->

            <div class="info">

                <label>Procurar por</label>

                <div id="dResponsavel"></div>

            </div>



            <!-- Tipo de atendimento -->

            <div class="info">

                <label>Tipo</label>

                <div id="dTipo"></div>

            </div>



            <!-- Status -->

            <div class="statusbox" id="dStatus"></div>



            <!-- NOVO: Botão de edição -->

            <button

                class="btn"

                id="abrirEdicao"

                type="button"

                style="width: 100%; margin-bottom: 10px;"

            >

                ✎ Editar nome / documento

            </button>



            <!-- Confirmar comparecimento -->

            <button

                class="btn primary"

                id="confirmar"

                type="button"

                style="width: 100%;"

            >

                ✓ Dados conferem — confirmar comparecimento

            </button>



            <p

                class="muted"

                style="font-size: 12px; margin-top: 12px;"

            >

                A confirmação registra o usuário e a data/hora reais.

                Não altera o cadastro do RH.

            </p>



        </div>



    </div>

</aside>



</div>

</main>



<!-- Janela de edição da Portaria -->

<div id="edicaoOverlay" class="edicao-overlay" hidden>



    <div

        class="edicao-modal"

        role="dialog"

        aria-modal="true"

        aria-labelledby="tituloEdicao"

    >



        <div class="edicao-cabecalho">

            <h2 id="tituloEdicao">Editar identificação</h2>



            <button

                type="button"

                id="fecharEdicao"

                aria-label="Fechar"

            >×</button>

        </div>



        <form id="formularioEdicao">



            <input type="hidden" id="edicaoId" name="id">



            <input

                type="hidden"

                name="csrf_token"

                value="<?= htmlspecialchars($csrfEdicao, ENT_QUOTES, 'UTF-8') ?>"

            >



            <div class="edicao-field">

                <label for="edicaoNome">Nome completo</label>

                <input

                    id="edicaoNome"

                    name="nome_completo"

                    type="text"

                    maxlength="150"

                    required

                >

            </div>



            <div class="edicao-field">

                <label for="edicaoTipoDocumento">Tipo de documento</label>



                <select

                    id="edicaoTipoDocumento"

                    name="tipo_documento"

                    required

                >

                    <option value="">Selecione</option>

                    <option value="CPF">CPF</option>

                    <option value="RG">RG</option>

                </select>

            </div>



            <div class="edicao-field">

                <label for="edicaoDocumento">Número do documento</label>



                <input

                    id="edicaoDocumento"

                    name="documento"

                    type="text"

                    maxlength="20"

                    required

                >

            </div>



            <p

                id="mensagemEdicao"

                class="edicao-feedback"

                role="status"

                aria-live="polite"

            ></p>



            <div class="edicao-acoes">

                <button

                    class="btn"

                    type="button"

                    id="cancelarEdicao"

                >Cancelar</button>



                <button

                    class="btn primary"

                    type="submit"

                    id="salvarEdicao"

                >Salvar alterações</button>

            </div>



        </form>

    </div>

</div>



<!-- Aviso de documento obrigatório -->

<dialog

    id="modalDocumentoObrigatorio"

    style="

        max-width: 440px;

        width: calc(100% - 32px);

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

            id="fecharAvisoDocumento"

            style="

                background: transparent;

                border: none;

                color: #ffffff;

                font-size: 26px;

                cursor: pointer;

            "

        >×</button>

    </div>



    <div style="font-size: 42px;">⚠️</div>



    <h2 style="color: #f4b52d;">

        Atenção, controlador!

    </h2>



    <p style="line-height: 1.7;">

        O documento deste candidato ainda não foi informado

        ou precisa ser corrigido.

    </p>



    <p>

        Solicite o documento apresentado e atualize os dados

        em <strong>Editar nome / documento</strong> antes de

        confirmar o comparecimento.

    </p>



    <button

        type="button"

        class="btn primary"

        id="entendiAvisoDocumento"

        style="margin-top: 15px;"

    >

        Entendi

    </button>

</dialog>

<script>

const csrf = <?= json_encode($csrf) ?>;

const $ = id => document.getElementById(id);

let registros = [], atual = null;

const hoje = new Date();

const localHoje = [hoje.getFullYear(),String(hoje.getMonth()+1).padStart(2,'0'),String(hoje.getDate()).padStart(2,'0')].join('-');

$('data').value = localHoje;

function texto(el, valor){el.textContent = valor == null ? '' : String(valor)}

function aviso(msg, erro=false){texto($('aviso'),msg);$('aviso').className='message '+(erro?'error':'success')}



function exibirDocumento(registro) {



    if (registro.tipo_documento === 'SD') {

        return 'S/D';

    }



    const tipo = ['CPF', 'RG'].includes(registro.tipo_documento)

        ? registro.tipo_documento + ': '

        : '';



    return tipo + (registro.documento || '-');

}



function situacao(s){return s==='COMPARECEU'?'Compareceu':s==='CANCELADO'?'Cancelado':'Aguardando'}

function badge(t,classe){const x=document.createElement('span');x.className='pill '+classe;x.textContent=t;return x}

async function carregar(){

 aviso('');

 const selecionadoId=atual?.id;

 try{

  const resp=await fetch('api/listar_portaria.php?data='+encodeURIComponent($('data').value),{credentials:'same-origin',cache:'no-store'});

  const dados=await resp.json();

  if(!resp.ok||!dados.sucesso)throw Error(dados.mensagem||'Falha na consulta');

  registros=dados.registros;

  const resumo = dados.resumo;

  texto($('total'), resumo.total);
  texto($('aguardando'), resumo.aguardando);
  texto($('compareceram'), resumo.compareceram);

  render();

  if(selecionadoId){const mesmo=registros.find(r=>r.id==selecionadoId);selecionar(mesmo||null)}

 }catch(e){registros=[];render();selecionar(null);aviso(e.message,true)}

}

function render(){

 const body=$('linhas');body.replaceChildren();

 const termo=$('busca').value.toLocaleLowerCase('pt-BR').trim();

 const lista=registros.filter(r=>[r.nome_completo,r.documento,r.responsavel].some(v=>String(v||'').toLocaleLowerCase('pt-BR').includes(termo)));

 if(!lista.length){const tr=document.createElement('tr'),td=document.createElement('td');td.colSpan=7;td.textContent='Nenhum agendamento encontrado.';tr.append(td);body.append(tr);return}

 for(const r of lista){const tr=document.createElement('tr');tr.dataset.id=r.id;if(atual&&atual.id==r.id)tr.classList.add('selected');

 for(const v of [r.horario_agendado,r.nome_completo,exibirDocumento(r)]){const td=document.createElement('td');texto(td,v);tr.append(td)}

  let td=document.createElement('td');td.append(badge(r.tipo_atendimento==='CANDIDATO'?'Candidato':'Desligado',r.tipo_atendimento==='CANDIDATO'?'candidate':'terminated'));tr.append(td);

  td=document.createElement('td');texto(td,r.responsavel);tr.append(td);

  td=document.createElement('td');td.append(badge(situacao(r.status),r.status==='COMPARECEU'?'ok':r.status==='CANCELADO'?'cancel':'wait'));tr.append(td);

  td=document.createElement('td');const b=document.createElement('button');b.className='btn'+(r.status==='AGUARDANDO'?' primary':'');b.textContent=r.status==='AGUARDANDO'?'Conferir':'Conferido';b.disabled=r.status!=='AGUARDANDO';b.onclick=e=>{e.stopPropagation();selecionar(r)};td.append(b);tr.append(td);

  tr.onclick=()=>selecionar(r);body.append(tr)

 }

}

function selecionar(r){atual=r;$('vazio').classList.toggle('hide',!!r);$('selecionado').classList.toggle('hide',!r);if(!r){render();return}

 texto($('dNome'),r.nome_completo);texto($('dDocumento'),exibirDocumento(r));texto($('dAgendamento'),r.data_agendada.split('-').reverse().join('/')+' às '+r.horario_agendado);texto($('dResponsavel'),r.responsavel);texto($('dTipo'),r.tipo_atendimento==='CANDIDATO'?'Candidato':'Desligado');texto($('dStatus'),situacao(r.status));

 $('confirmar').disabled=r.status!=='AGUARDANDO';$('confirmar').textContent=r.status==='AGUARDANDO'?'✓ Dados conferem — confirmar comparecimento':'Comparecimento já finalizado';render();

}

$('confirmar').onclick=async()=>{

 if(!atual||atual.status!=='AGUARDANDO')return;

 if(!window.confirm('Nome, documento e horário foram conferidos? Confirmar comparecimento de '+atual.nome_completo+'?'))return;

 $('confirmar').disabled=true;

 try{const dados=new URLSearchParams({id:String(atual.id),csrf_token:csrf});const resp=await fetch('api/confirmar_comparecimento.php',{method:'POST',body:dados,credentials:'same-origin'});const json=await resp.json();if(!resp.ok||!json.sucesso)throw Error(json.mensagem||'Falha na confirmação');await carregar();aviso('Comparecimento confirmado com sucesso.')

} catch (e) {

    if (

        e.message.includes('Atenção, controlador!') &&

        e.message.includes('documento')

    ) {

        mostrarAvisoDocumento();

    } else {

        aviso(e.message, true);

    }



    $('confirmar').disabled = false;

}

};



const modalDocumento = $('modalDocumentoObrigatorio');



$('fecharAvisoDocumento').onclick = () => {

    modalDocumento.close();

};



$('entendiAvisoDocumento').onclick = () => {

    modalDocumento.close();

};



function mostrarAvisoDocumento() {

    if (!modalDocumento.open) {

        modalDocumento.showModal();

    }

}



// Atualiza a listagem quando a data for alterada.

$('data').onchange = () => {

    selecionar(null);

    carregar();

};



// Botão de atualização manual.

$('atualizar').onclick = carregar;



// Pesquisa na tabela.

$('busca').oninput = render;



// ==========================================================

// EDIÇÃO DE IDENTIFICAÇÃO — PORTARIA

// ==========================================================



const overlayEdicao = $('edicaoOverlay');

const formularioEdicao = $('formularioEdicao');

const mensagemEdicao = $('mensagemEdicao');

const botaoSalvarEdicao = $('salvarEdicao');



function abrirJanelaEdicao() {

    if (!atual) {

        aviso('Selecione uma pessoa antes de editar.', true);

        return;

    }



    $('edicaoId').value = String(atual.id);

    $('edicaoNome').value = atual.nome_completo || '';

    $('edicaoTipoDocumento').value =

        atual.tipo_documento === 'SD' ? '' : (atual.tipo_documento || '');



    $('edicaoDocumento').value =

        atual.tipo_documento === 'SD' ? '' : (atual.documento || '');

    mensagemEdicao.textContent = '';

    mensagemEdicao.className = 'edicao-feedback';

    botaoSalvarEdicao.disabled = false;

    botaoSalvarEdicao.textContent = 'Salvar alterações';



    overlayEdicao.hidden = false;

    $('edicaoNome').focus();

}



function fecharJanelaEdicao() {

    if (botaoSalvarEdicao.disabled) return;

    overlayEdicao.hidden = true;

}



$('abrirEdicao').addEventListener('click', abrirJanelaEdicao);

$('fecharEdicao').addEventListener('click', fecharJanelaEdicao);

$('cancelarEdicao').addEventListener('click', fecharJanelaEdicao);



overlayEdicao.addEventListener('click', (evento) => {

    if (evento.target === overlayEdicao) fecharJanelaEdicao();

});



document.addEventListener('keydown', (evento) => {

    if (evento.key === 'Escape' && !overlayEdicao.hidden) {

        fecharJanelaEdicao();

    }

});



$('edicaoTipoDocumento').addEventListener('change', () => {



    const tipo = $('edicaoTipoDocumento').value;

    const campo = $('edicaoDocumento');



    campo.value = '';

    campo.readOnly = false;

    campo.required = true;

    campo.maxLength = tipo === 'CPF' ? 14 : 20;

    campo.inputMode = tipo === 'CPF' ? 'numeric' : 'text';

    campo.placeholder = tipo === 'CPF'

        ? '000.000.000-00'

        : 'Informe o RG';

});



$('edicaoDocumento').addEventListener('input', () => {

    if ($('edicaoTipoDocumento').value !== 'CPF') return;



    let valor = $('edicaoDocumento').value.replace(/\D/g, '').slice(0, 11);

    valor = valor.replace(/^(\d{3})(\d)/, '$1.$2');

    valor = valor.replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3');

    valor = valor.replace(/\.(\d{3})(\d)/, '.$1-$2');

    $('edicaoDocumento').value = valor;

});



formularioEdicao.addEventListener('submit', async (evento) => {

    evento.preventDefault();



    const tipo = $('edicaoTipoDocumento').value;

    const documento = $('edicaoDocumento').value.trim();

    const nome = $('edicaoNome').value.trim();



    if (!nome || !['CPF', 'RG'].includes(tipo) || !documento) {

        mensagemEdicao.textContent = 'Preencha nome, tipo e documento.';

        mensagemEdicao.className = 'edicao-feedback error';

        return;

    }



    // Apenas formato e quantidade de dígitos; não valida CPF matematicamente.

    if (tipo === 'CPF' && documento.replace(/\D/g, '').length !== 11) {

        mensagemEdicao.textContent = 'Informe um CPF com 11 números.';

        mensagemEdicao.className = 'edicao-feedback error';

        return;

    }



    botaoSalvarEdicao.disabled = true;

    botaoSalvarEdicao.textContent = 'Salvando...';

    mensagemEdicao.textContent = '';



    try {

        const resposta = await fetch('api/editar_registro.php', {

            method: 'POST',

            credentials: 'same-origin',

            cache: 'no-store',

            body: new FormData(formularioEdicao),

            headers: { 'Accept': 'application/json' }

        });



        const resultado = await resposta.json();



        if (!resposta.ok || !resultado.sucesso) {

            throw new Error(resultado.mensagem || 'Não foi possível salvar a edição.');

        }



        overlayEdicao.hidden = true;

        await carregar();

        aviso('Identificação atualizada com sucesso.');

    } catch (erro) {

        mensagemEdicao.textContent = erro.message || 'Erro ao salvar a edição.';

        mensagemEdicao.className = 'edicao-feedback error';

    } finally {

        botaoSalvarEdicao.disabled = false;

        botaoSalvarEdicao.textContent = 'Salvar alterações';

    }

});



// Carregamento inicial.

carregar();



// Atualização automática a cada 5 segundos.

setInterval(() => {

    if (!document.hidden) {

        carregar();

    }

}, 5000);

</script>

</body>

</html>
