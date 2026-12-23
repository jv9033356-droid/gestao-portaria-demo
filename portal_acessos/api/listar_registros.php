<?php
/**
 * Portal de Acessos - Listagem de agendamentos do RH.
 * GET: data (AAAA-MM-DD), tipo (CANDIDATO|DESLIGADO), busca, limite.
 * Não exibe dados de sessão nem informações técnicas em erros.
 */

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');

function responder(int $codigo, bool $sucesso, string $mensagem, array $extra = []): void
{
    http_response_code($codigo);
    echo json_encode(
        array_merge(['sucesso' => $sucesso, 'mensagem' => $mensagem], $extra),
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    responder(405, false, 'Método não permitido.');
}

$usuarioLogado = trim((string) ($_SESSION['usuario'] ?? ''));
if ($usuarioLogado === '') {
    responder(401, false, 'Sessão expirada. Faça login novamente.');
}

// Identifica o perfil do usuário autenticado.
$tipoUsuario = strtolower(
    trim((string) ($_SESSION['tipoUsuario'] ?? ''))
);

// Permite a consulta somente ao RH e aos administradores.
if (!in_array($tipoUsuario, ['rh', 'admin'], true)) {
    responder(
        403,
        false,
        'Você não possui permissão para consultar registros do RH.'
    );
}

$data = trim((string) ($_GET['data'] ?? date('Y-m-d')));
$tipo = strtoupper(trim((string) ($_GET['tipo'] ?? '')));
$busca = trim((string) ($_GET['busca'] ?? ''));
$limite = filter_var($_GET['limite'] ?? 100, FILTER_VALIDATE_INT);

// data vazia significa "todas as datas" (limite de 100 registros por padrão).
if ($data !== '') {
    $dataValida = DateTimeImmutable::createFromFormat('!Y-m-d', $data);
    if (!$dataValida || $dataValida->format('Y-m-d') !== $data) {
        responder(422, false, 'Data inválida. Utilize AAAA-MM-DD.');
    }
}
if (!in_array($tipo, ['', 'CANDIDATO', 'DESLIGADO'], true)) {
    responder(422, false, 'Tipo de atendimento inválido.');
}
if (mb_strlen($busca, 'UTF-8') > 100) {
    responder(422, false, 'Pesquisa deve ter no máximo 100 caracteres.');
}
if ($limite === false || $limite < 1 || $limite > 200) {
    responder(422, false, 'Limite deve estar entre 1 e 200.');
}

try {
    require_once __DIR__ . '/../conexao.php';

    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new RuntimeException('Conexão PDO indisponível.');
    }

    $condicoes = [];
    $parametros = [];

    if ($data !== '') {
        $condicoes[] = 'data_agendada = :data';
        $parametros[':data'] = $data;
    }
    if ($tipo !== '') {
        $condicoes[] = 'tipo_atendimento = :tipo';
        $parametros[':tipo'] = $tipo;
    }
    if ($busca !== '') {
        $condicoes[] = '(nome_completo LIKE :busca_nome OR documento LIKE :busca_documento OR responsavel LIKE :busca_responsavel)';
        $termo = '%' . $busca . '%';
        $parametros[':busca_nome'] = $termo;
        $parametros[':busca_documento'] = $termo;
        $parametros[':busca_responsavel'] = $termo;
    }

    $sql = 'SELECT id, tipo_atendimento, nome_completo, tipo_documento, documento,
                   DATE_FORMAT(data_agendada, "%Y-%m-%d") AS data_agendada,
                   TIME_FORMAT(horario_agendado, "%H:%i") AS horario_agendado,
                   responsavel, observacoes_internas, status, cadastrado_por,
                   DATE_FORMAT(criado_em, "%Y-%m-%d %H:%i:%s") AS criado_em,
                   confirmado_por, confirmado_em
            FROM portal_acessos_agendamentos';

    if ($condicoes !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $condicoes);
    }

    $sql .= ' ORDER BY data_agendada DESC, horario_agendado ASC, id DESC LIMIT ' . (int) $limite;

    $stmt = $pdo->prepare($sql);
    foreach ($parametros as $chave => $valor) {
        $stmt->bindValue($chave, $valor, PDO::PARAM_STR);
    }
    $stmt->execute();
    $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);

    responder(200, true, 'Registros consultados com sucesso.', [
        'total' => count($registros),
        'registros' => $registros,
    ]);
} catch (Throwable $erro) {
    error_log('[Portal de Acessos] Erro ao listar agendamentos: ' . $erro->getMessage());
    responder(500, false, 'Não foi possível consultar os agendamentos.');
}
