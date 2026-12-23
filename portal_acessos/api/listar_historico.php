<?php

ob_start();
session_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

function responder(int $codigo, array $dados): void
{
    http_response_code($codigo);
    ob_clean();

    echo json_encode(
        $dados,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

$usuario = strtolower(trim((string) ($_SESSION['usuario'] ?? '')));
$perfil = strtolower(trim((string) ($_SESSION['tipoUsuario'] ?? '')));

if ($usuario === '') {
    responder(401, [
        'sucesso' => false,
        'mensagem' => 'Sessão expirada.'
    ]);
}

if ($perfil !== 'admin' && $usuario !== 'portaria') {
    responder(403, [
        'sucesso' => false,
        'mensagem' => 'Acesso não autorizado.'
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responder(405, [
        'sucesso' => false,
        'mensagem' => 'Método não permitido.'
    ]);
}

$data = (string) ($_GET['data'] ?? date('Y-m-d'));

$dataValida = DateTimeImmutable::createFromFormat('!Y-m-d', $data);

if (!$dataValida || $dataValida->format('Y-m-d') !== $data) {
    responder(422, [
        'sucesso' => false,
        'mensagem' => 'Data inválida.'
    ]);
}

try {
    require_once __DIR__ . '/../conexao.php';

    $sql = "
        SELECT
            id,
            nome_completo,
            tipo_atendimento,
            data_agendada,
            TIME_FORMAT(horario_agendado, '%H:%i') AS horario_agendado,
            responsavel,
            status,
            confirmado_por,
            confirmado_em
        FROM portal_acessos_agendamentos
        WHERE data_agendada = :data
          AND status IN ('COMPARECEU', 'AUSENTE')
        ORDER BY horario_agendado ASC, id ASC
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':data' => $data
    ]);

    $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $compareceram = 0;
    $ausentes = 0;

    foreach ($registros as $registro) {
        if ($registro['status'] === 'COMPARECEU') {
            $compareceram++;
        }

        if ($registro['status'] === 'AUSENTE') {
            $ausentes++;
        }
    }

    responder(200, [
        'sucesso' => true,
        'data' => $data,
        'total' => count($registros),
        'compareceram' => $compareceram,
        'ausentes' => $ausentes,
        'registros' => $registros
    ]);

} catch (Throwable $e) {

    error_log(
        '[Portal Acessos/Histórico] ' . $e->getMessage()
    );

    responder(500, [
        'sucesso' => false,
        'mensagem' => 'Erro ao consultar histórico.'
    ]);
}