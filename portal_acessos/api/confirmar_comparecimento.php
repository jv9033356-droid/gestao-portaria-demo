<?php
/** Confirma comparecimento sem permitir edição de dados cadastrais do RH. */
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
if (empty($_SESSION['usuario'])) resposta(401, ['sucesso' => false, 'mensagem' => 'Sessão expirada.']);

// Identifica o usuário autenticado.
$usuarioLogado = strtolower(
    trim((string) ($_SESSION['usuario'] ?? ''))
);

// Identifica o perfil do usuário.
$tipoUsuario = strtolower(
    trim((string) ($_SESSION['tipoUsuario'] ?? ''))
);

// Permite somente PORTARIA e administradores.
if (
    $tipoUsuario !== 'admin' &&
    $usuarioLogado !== 'portaria'
) {
    resposta(
        403,
        [
            'sucesso' => false,
            'mensagem' => 'Você não possui permissão para confirmar comparecimentos.'
        ]
    );
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') resposta(405, ['sucesso' => false, 'mensagem' => 'Método inválido.']);
$token = (string) ($_POST['csrf_token'] ?? '');
if (empty($_SESSION['portal_portaria_csrf']) || !hash_equals($_SESSION['portal_portaria_csrf'], $token)) {
    resposta(403, ['sucesso' => false, 'mensagem' => 'Validação de segurança inválida. Atualize a página.']);
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $id === null) resposta(422, ['sucesso' => false, 'mensagem' => 'Registro inválido.']);

function cpfValidoConfirmacao(string $documento): bool
{
    $cpf = preg_replace('/\D/', '', $documento);

    // Exige 11 dígitos e bloqueia CPFs zerados ou repetidos.
    return (
        strlen($cpf) === 11 &&
        !preg_match('/^(\d)\1{10}$/', $cpf)
    );
}

try {
    require_once __DIR__ . '/../conexao.php';

    $pdo->beginTransaction();

    // Consulta o documento antes de confirmar o comparecimento.
   $stmtDocumento = $pdo->prepare('
        SELECT tipo_documento, documento
        FROM portal_acessos_agendamentos
        WHERE id = :id
        FOR UPDATE
    ');

    $stmtDocumento->execute([':id' => $id]);

    $registroDocumento = $stmtDocumento->fetch(PDO::FETCH_ASSOC);

    if ($registroDocumento) {

        $tipo = strtoupper(
            (string) ($registroDocumento['tipo_documento'] ?? '')
        );

        $documento = trim(
            (string) ($registroDocumento['documento'] ?? '')
        );

        $documentoValido = false;

        if ($tipo === 'CPF') {
            $documentoValido = cpfValidoConfirmacao($documento);
        } elseif ($tipo === 'RG') {

            $rg = preg_replace('/[^0-9A-Z]/', '', strtoupper($documento));

            $documentoValido = (
                strlen($rg) >= 5 &&
                strlen($rg) <= 20 &&
                preg_match('/\d/', $rg) === 1
            );
        }

        if (!$documentoValido) {
            $pdo->rollBack();
            resposta(409, [
                'sucesso' => false,
                'mensagem' => 'Atenção, controlador! Antes de confirmar o comparecimento, solicite o documento do candidato e atualize os dados em Editar nome / documento.'
            ]);
        }
    }
    // Atualização condicional evita dupla confirmação e preserva agendamentos cancelados.
    $stmt = $pdo->prepare('
    UPDATE portal_acessos_agendamentos
    SET
        status = :compareceu,
        confirmado_por = :usuario,
        confirmado_em = NOW()
    WHERE id = :id
      AND status = :aguardando
');
    
    $stmt->execute([
        ':compareceu' => 'COMPARECEU',
        ':usuario' => (string) $_SESSION['usuario'],
        ':id' => $id,
        ':aguardando' => 'AGUARDANDO'
    ]);

    if ($stmt->rowCount() !== 1) {

        // Encerra a transação sem confirmar alterações.
        $pdo->rollBack();

        resposta(
            409,
            [
                'sucesso' => false,
                'mensagem' => 'Registro já confirmado, cancelado ou inexistente. Atualize a lista.'
            ]
        );
    }

    // Confirma definitivamente a alteração no banco.
    $pdo->commit();

    resposta(
        200,
        [
            'sucesso' => true,
            'mensagem' => 'Comparecimento confirmado com sucesso.'
        ]
    );

} catch (Throwable $e) {

    // Desfaz a transação caso ocorra algum erro.
    if (
        isset($pdo) &&
        $pdo instanceof PDO &&
        $pdo->inTransaction()
    ) {
        $pdo->rollBack();
    }

    error_log(
        '[Portal Acessos/Portaria] Falha na confirmação: ' .
        $e->getMessage()
    );

    resposta(
        500,
        [
            'sucesso' => false,
            'mensagem' => 'Não foi possível confirmar o comparecimento.'
        ]
    );
}