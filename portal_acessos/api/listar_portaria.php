<?php
/** Consulta restrita da Portaria: nunca retorna observacoes internas. */
ob_start();
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
function resposta(int $http, array $dados): void {
    http_response_code($http);
    ob_clean();
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
if (empty($_SESSION['usuario'])) resposta(401, ['sucesso' => false, 'mensagem' => 'Faça login novamente.']);
// Identifica o usuário autenticado.
$usuarioLogado = strtolower(
    trim((string) ($_SESSION['usuario'] ?? ''))
);

// Identifica o perfil do usuário.
$tipoUsuario = strtolower(
    trim((string) ($_SESSION['tipoUsuario'] ?? ''))
);

if (
    $tipoUsuario !== 'admin' &&
    $usuarioLogado !== 'portaria'
) {
    resposta(
        403,
        [
            'sucesso' => false,
            'mensagem' => 'Você não possui permissão para consultar os agendamentos da Portaria.'
        ]
    );
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') resposta(405, ['sucesso' => false, 'mensagem' => 'Método inválido.']);
$data = (string) ($_GET['data'] ?? date('Y-m-d'));
if (!DateTimeImmutable::createFromFormat('!Y-m-d', $data) || DateTimeImmutable::createFromFormat('!Y-m-d', $data)->format('Y-m-d') !== $data) {
    resposta(422, ['sucesso' => false, 'mensagem' => 'Data inválida.']);
}
try {
    require_once __DIR__ . '/../conexao.php';

        // ==========================================================
        // AUSÊNCIA AUTOMÁTICA — TOLERÂNCIA DE 2 HORAS
        // ==========================================================

        $pdo->beginTransaction();

        try {
            // Localiza agendamentos vencidos e bloqueia as linhas
            // para evitar processamento simultâneo.
            $sqlAusencias = "
                SELECT id
                FROM portal_acessos_agendamentos
                WHERE status = 'AGUARDANDO'
                AND TIMESTAMP(data_agendada, horario_agendado)
                    <= NOW() - INTERVAL 2 HOUR
                FOR UPDATE
            ";

            $stmtAusencias = $pdo->query($sqlAusencias);
            $ausencias = $stmtAusencias->fetchAll(PDO::FETCH_COLUMN);

            $stmtAuditoria = $pdo->prepare("
                INSERT INTO portal_acessos_auditoria (
                    agendamento_id,
                    usuario,
                    campo,
                    valor_anterior,
                    valor_novo
                )
                VALUES (
                    :id,
                    'SISTEMA',
                    'status',
                    'AGUARDANDO',
                    'AUSENTE'
                )
            ");

            $stmtAtualizar = $pdo->prepare("
                UPDATE portal_acessos_agendamentos
                SET status = 'AUSENTE'
                WHERE id = :id
                AND status = 'AGUARDANDO'
            ");

            foreach ($ausencias as $id) {
                $stmtAuditoria->execute([
                    ':id' => $id
                ]);

                $stmtAtualizar->execute([
                    ':id' => $id
                ]);
            }

            $pdo->commit();

        } catch (Throwable $erro) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $erro;
        }

        // ==========================================================
        // FIM DA VERIFICAÇÃO DE AUSÊNCIAS
        // ==========================================================
        
    $sql = 'SELECT id, nome_completo, tipo_documento, documento, tipo_atendimento, data_agendada, '
         . 'TIME_FORMAT(horario_agendado, "%H:%i") AS horario_agendado, responsavel, status, '
         . 'confirmado_por, confirmado_em '
         . 'FROM portal_acessos_agendamentos '
         . 'WHERE data_agendada = :data '
         . "AND status = 'AGUARDANDO' "
         . 'ORDER BY horario_agendado ASC, id ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':data' => $data]);
    $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $sqlResumo = "
        SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status = 'AGUARDANDO' THEN 1 ELSE 0 END) AS aguardando,
            SUM(CASE WHEN status = 'COMPARECEU' THEN 1 ELSE 0 END) AS compareceram,
            SUM(CASE WHEN status = 'AUSENTE' THEN 1 ELSE 0 END) AS ausentes,
            SUM(CASE WHEN status = 'CANCELADO' THEN 1 ELSE 0 END) AS cancelados
        FROM portal_acessos_agendamentos
        WHERE data_agendada = :data
    ";

    $stmtResumo = $pdo->prepare($sqlResumo);
    $stmtResumo->execute([':data' => $data]);

    $resumo = $stmtResumo->fetch(PDO::FETCH_ASSOC);

    foreach ($resumo as $campo => $valor) {
        $resumo[$campo] = (int) $valor;
    }

    resposta(200, [
        'sucesso' => true,
        'data' => $data,
        'total' => $resumo['total'],
        'resumo' => $resumo,
        'registros' => $registros
    ]);
} catch (Throwable $e) {
    error_log('[Portal Acessos/Portaria] Falha na consulta: ' . $e->getMessage());
    resposta(500, ['sucesso' => false, 'mensagem' => 'Não foi possível consultar os agendamentos.']);
}
