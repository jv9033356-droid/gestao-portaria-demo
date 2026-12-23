<?php
/**
 * Portal de Acessos | API de cadastro do RH
 * Recebe, valida e grava um agendamento.
 * Responde apenas em JSON.
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function responder(int $httpStatus, bool $sucesso, string $mensagem, array $extra = []): void
{
    http_response_code($httpStatus);
    echo json_encode(
        array_merge(['sucesso' => $sucesso, 'mensagem' => $mensagem], $extra),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    responder(405, false, 'Método não permitido. Utilize POST.');
}

session_start();

// 1. Autenticação: exige a mesma sessão usada pelo Livro de Ocorrências.
if (empty($_SESSION['usuario'])) {
    responder(401, false, 'Sessão expirada. Entre novamente na intranet.');
}

// Identifica o usuário autenticado.
$usuarioLogado = $_SESSION['usuario'] ?? null;

error_log(
    '[Portal Acessos] Usuario autenticado: ' .
    (string) $usuarioLogado
);

// Verifica o perfil do usuário autenticado.
$tipoUsuario = strtolower(
    trim((string) ($_SESSION['tipoUsuario'] ?? ''))
);

// Somente RH e administradores podem salvar registros.
if (!in_array($tipoUsuario, ['rh', 'admin'], true)) {
    responder(
        403,
        false,
        'Você não possui permissão para cadastrar agendamentos.'
    );
}

// Verifica se existe uma sessão autenticada.
if (!$usuarioLogado) {
    responder(
        401,
        false,
        'Sua sessão expirou. Faça login novamente.'
    );
}

// 3. Proteção contra requisições feitas por outros sites (CSRF).
//    O cadastro_rh.php receberá o token de sessão na próxima etapa.
$tokenSessao = (string) ($_SESSION['csrf_portal_acessos'] ?? '');
$tokenRecebido = (string) ($_POST['csrf_token'] ?? '');
if ($tokenSessao === '' || $tokenRecebido === '' || !hash_equals($tokenSessao, $tokenRecebido)) {
    responder(419, false, 'Validação de segurança inválida. Atualize a página e tente novamente.');
}

// 4. Leitura dos campos: usamos os names existentes no cadastro_rh.php.
$tipo = strtoupper(trim((string) ($_POST['tipo'] ?? '')));
$nome = trim((string) ($_POST['nome'] ?? ''));
$tipoDocumento = strtoupper(
    trim((string) ($_POST['tipo_documento'] ?? ''))
);

$documento = strtoupper(
    trim((string) ($_POST['documento'] ?? ''))
);
$data = trim((string) ($_POST['data'] ?? ''));
$horario = trim((string) ($_POST['horario'] ?? ''));
$responsavel = trim((string) ($_POST['responsavel'] ?? ''));
$observacoes = trim((string) ($_POST['observacoes'] ?? ''));

// 5. Validação no servidor, independentemente do navegador.
if (!in_array($tipo, ['CANDIDATO', 'DESLIGADO'], true)) {
    responder(422, false, 'Selecione um tipo de atendimento válido.');
}

if ($nome === '' || mb_strlen($nome) > 150) {
    responder(422, false, 'Informe um nome completo com até 150 caracteres.');
}

if (!in_array($tipoDocumento, ['CPF', 'RG', 'SD'], true)) {
    responder(
        422,
        false,
        'Selecione CPF, RG ou Sem Documento (S/D).'
    );
}

if ($tipoDocumento === 'SD') {

    // Cadastro sem documento informado.
    // Não gera CPF ou RG fictício.
    $documento = null;

} elseif ($tipoDocumento === 'CPF') {
    // Remove pontos, traços e outros caracteres.
    $cpf = preg_replace('/\D/', '', $documento);

  // Valida o tamanho e impede CPFs com dígitos repetidos.
    if (
        strlen($cpf) !== 11 ||
        preg_match('/^(\d)\1{10}$/', $cpf)
    ) {
        responder(
            422,
            false,
            'CPF inválido. Informe um CPF válido ou selecione S/D.'
        );
    }

    // Formata o CPF automaticamente.
    $documento = substr($cpf, 0, 3) . '.' .
                 substr($cpf, 3, 3) . '.' .
                 substr($cpf, 6, 3) . '-' .
                 substr($cpf, 9, 2);

} else {
    // RG: aceita formatos alfanuméricos de diferentes estados.
    $rg = preg_replace('/[^0-9A-Z]/', '', $documento);

    if (
        strlen($rg) < 5 ||
        strlen($rg) > 20 ||
        !preg_match('/\d/', $rg)
    ) {
        responder(
            422,
            false,
            'Informe um RG com 5 a 20 caracteres, contendo números.'
        );
    }

    $documento = $rg;
}

if ($responsavel === '' || mb_strlen($responsavel) > 150) {
    responder(422, false, 'Informe o responsável com até 150 caracteres.');
}

if (mb_strlen($observacoes) > 300) {
    responder(422, false, 'As observações devem ter até 300 caracteres.');
}

$fuso = new DateTimeZone('America/Sao_Paulo');
$dataObj = DateTimeImmutable::createFromFormat('!Y-m-d', $data, $fuso);
if (!$dataObj || $dataObj->format('Y-m-d') !== $data) {
    responder(422, false, 'Informe uma data válida.');
}

if (!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $horario)) {
    responder(422, false, 'Informe um horário válido no formato HH:MM.');
}

// Não criar agendamentos com data passada.
$hoje = new DateTimeImmutable('today', $fuso);
if ($dataObj < $hoje) {
    responder(422, false, 'A data agendada não pode ser anterior a hoje.');
}

$usuario = $_SESSION['usuario'];
if (is_array($usuario)) {
    $usuario = $usuario['usuario'] ?? $usuario['login'] ?? $usuario['nome'] ?? '';
}
$usuario = trim((string) $usuario);
if ($usuario === '' || mb_strlen($usuario) > 100) {
    responder(403, false, 'Não foi possível identificar o usuário responsável.');
}

// 6. Persistência: conexão PDO centralizada e INSERT parametrizado.
try {
    require_once __DIR__ . '/../conexao.php';

    // Impede novos cadastros com CPF ou RG já registrado.
if ($tipoDocumento !== 'SD') {

    $documentoNormalizado = preg_replace(
        '/[^0-9A-Z]/',
        '',
        $documento
    );

    $sqlDuplicidade = "
        SELECT id
        FROM portal_acessos_agendamentos
        WHERE tipo_documento = :tipo_documento
          AND UPPER(
              REPLACE(
                  REPLACE(
                      REPLACE(documento, '.', ''),
                      '-', ''
                  ),
                  ' ', ''
              )
          ) = :documento
        LIMIT 1
    ";

    $stmtDuplicidade = $pdo->prepare($sqlDuplicidade);

    $stmtDuplicidade->execute([
        ':tipo_documento' => $tipoDocumento,
        ':documento' => $documentoNormalizado
    ]);

    if ($stmtDuplicidade->fetchColumn() !== false) {
        responder(
            409,
            false,
            'Este documento já está cadastrado no sistema.'
        );
    }
}

 $sql = 'INSERT INTO portal_acessos_agendamentos (
                tipo_atendimento,
                nome_completo,
                tipo_documento,
                documento,
                data_agendada,
                horario_agendado,
                responsavel,
                observacoes_internas,
                status,
                cadastrado_por
            ) VALUES (
                :tipo,
                :nome,
                :tipo_documento,
                :documento,
                :data_agendada,
                :horario_agendado,
                :responsavel,
                :observacoes,
                :status,
                :cadastrado_por
            )';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':tipo' => $tipo,
        ':nome' => $nome,
        ':tipo_documento' => $tipoDocumento,
        ':documento' => $documento,
        ':data_agendada' => $data,
        ':horario_agendado' => $horario . ':00',
        ':responsavel' => $responsavel,
        ':observacoes' => $observacoes === '' ? null : $observacoes,
        ':status' => 'AGUARDANDO',
        ':cadastrado_por' => $usuario,
    ]);

    responder(201, true, 'Agendamento registrado com sucesso.', [
        'id' => (int) $pdo->lastInsertId(),
    ]);
} catch (Throwable $e) {
    // Detalhes ficam somente nos logs do servidor, nunca na resposta HTTP.
    error_log('Portal de Acessos - falha ao cadastrar agendamento: ' . $e->getMessage());
    responder(500, false, 'Não foi possível salvar o agendamento. Contate o suporte.');
}
