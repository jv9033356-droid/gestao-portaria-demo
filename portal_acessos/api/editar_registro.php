<?php
/**
 * Portal de Acessos | API de edição de agendamentos
 *
 * Permite alterações pelo RH, Portaria e administradores.
 * Registra o histórico das alterações no banco de dados.
 * Responde somente em JSON.
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function responder(
    int $codigo,
    bool $sucesso,
    string $mensagem,
    array $extra = []
): void {
    http_response_code($codigo);

    echo json_encode(
        array_merge(
            [
                'sucesso' => $sucesso,
                'mensagem' => $mensagem
            ],
            $extra
        ),
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

// ======================================================
// 1. MÉTODO HTTP
// ======================================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');

    responder(
        405,
        false,
        'Método não permitido. Utilize POST.'
    );
}

// ======================================================
// 2. AUTENTICAÇÃO
// ======================================================

$usuario = $_SESSION['usuario'] ?? '';

if (is_array($usuario)) {
    $usuario = $usuario['usuario']
        ?? $usuario['login']
        ?? $usuario['nome']
        ?? '';
}

$usuario = trim((string) $usuario);

if ($usuario === '' || mb_strlen($usuario) > 100) {
    responder(
        401,
        false,
        'Sessão expirada. Faça login novamente.'
    );
}

$perfil = strtolower(
    trim((string) ($_SESSION['tipoUsuario'] ?? ''))
);

$ehAdmin = $perfil === 'admin';
$ehRH = $perfil === 'rh';
$ehPortaria = strtolower($usuario) === 'portaria';

if (!$ehAdmin && !$ehRH && !$ehPortaria) {
    responder(
        403,
        false,
        'Você não possui permissão para editar agendamentos.'
    );
}

// ======================================================
// 3. VALIDAÇÃO CSRF
// ======================================================

$tokenSessao = (string) (
    $_SESSION['csrf_portal_acessos'] ?? ''
);

$tokenRecebido = (string) (
    $_POST['csrf_token'] ?? ''
);

if (
    $tokenSessao === '' ||
    $tokenRecebido === '' ||
    !hash_equals($tokenSessao, $tokenRecebido)
) {
    responder(
        419,
        false,
        'Validação de segurança inválida. Atualize a página.'
    );
}

// ======================================================
// 4. IDENTIFICAÇÃO DO AGENDAMENTO
// ======================================================

$id = filter_var(
    $_POST['id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($id === false || $id === null) {
    responder(
        422,
        false,
        'Identificador do agendamento inválido.'
    );
}

// ======================================================
// 5. CAMPOS PERMITIDOS
// ======================================================

// Campos que RH e administradores podem corrigir.
$camposRH = [
    'tipo_atendimento',
    'nome_completo',
    'tipo_documento',
    'documento',
    'data_agendada',
    'horario_agendado',
    'responsavel',
    'observacoes_internas'
];

// Campos que a Portaria pode corrigir.
$camposPortaria = [
    'nome_completo',
    'tipo_documento',
    'documento'
];

$camposPermitidos = ($ehAdmin || $ehRH)
    ? $camposRH
    : $camposPortaria;

// A API aceita apenas campos autorizados.
$camposRecebidos = [];

foreach ($_POST as $campo => $valor) {
    if ($campo === 'id' || $campo === 'csrf_token') {
        continue;
    }

    if (!in_array($campo, $camposPermitidos, true)) {
        responder(
            403,
            false,
            'Campo não autorizado para edição: ' . $campo
        );
    }

    if (!is_string($valor)) {
        responder(
            422,
            false,
            'Valor inválido para o campo: ' . $campo
        );
    }

    $camposRecebidos[$campo] = trim($valor);
}

if ($camposRecebidos === []) {
    responder(
        422,
        false,
        'Nenhum campo foi enviado para edição.'
    );
}

// ======================================================
// 6. VALIDAÇÃO DO CPF
// ======================================================

function cpfValido(string $cpf): bool
{
    $cpf = preg_replace('/\D/', '', $cpf);

    if (
        strlen($cpf) !== 11 ||
        preg_match('/^(\d)\1{10}$/', $cpf)
    ) {
        return false;
    }

    for ($t = 9; $t < 11; $t++) {
        $soma = 0;

        for ($i = 0; $i < $t; $i++) {
            $soma += (int) $cpf[$i] * (($t + 1) - $i);
        }

        $digito = ((10 * $soma) % 11) % 10;

        if ((int) $cpf[$t] !== $digito) {
            return false;
        }
    }

    return true;
}

// ======================================================
// 7. CONEXÃO E EDIÇÃO
// ======================================================

try {
    require_once __DIR__ . '/../conexao.php';

    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new RuntimeException('Conexão PDO indisponível.');
    }

    // A edição e a auditoria devem ser salvas juntas.
    $pdo->beginTransaction();

    // Bloqueia o registro durante a atualização.
    $sqlConsulta = '
        SELECT *
        FROM portal_acessos_agendamentos
        WHERE id = :id
        FOR UPDATE
    ';

    $stmt = $pdo->prepare($sqlConsulta);
    $stmt->execute([':id' => $id]);

    $registroAtual = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$registroAtual) {
        $pdo->rollBack();

        responder(
            404,
            false,
            'Agendamento não encontrado.'
        );
    }

    // ==================================================
    // 8. VALIDAÇÃO DOS DADOS
    // ==================================================

    if (isset($camposRecebidos['tipo_atendimento'])) {
        $tipo = strtoupper(
            $camposRecebidos['tipo_atendimento']
        );

        if (!in_array($tipo, ['CANDIDATO', 'DESLIGADO'], true)) {
            $pdo->rollBack();

            responder(
                422,
                false,
                'Tipo de atendimento inválido.'
            );
        }

        $camposRecebidos['tipo_atendimento'] = $tipo;
    }

    if (isset($camposRecebidos['nome_completo'])) {
        $nome = $camposRecebidos['nome_completo'];

        if ($nome === '' || mb_strlen($nome) > 150) {
            $pdo->rollBack();

            responder(
                422,
                false,
                'Informe um nome com até 150 caracteres.'
            );
        }
    }

    // Utiliza o tipo atual caso ele não tenha sido alterado.
    $tipoDocumento = strtoupper(
        $camposRecebidos['tipo_documento']
        ?? (string) ($registroAtual['tipo_documento'] ?? '')
    );

    if (
        isset($camposRecebidos['tipo_documento']) ||
        isset($camposRecebidos['documento'])
    ) {
       if (!in_array($tipoDocumento, ['CPF', 'RG', 'SD'], true)) {
            $pdo->rollBack();

            responder(
                422,
                false,
                'Selecione CPF, RG ou Sem Documento (S/D).'
            );
        }

        $documento = strtoupper(
            $camposRecebidos['documento']
            ?? (string) $registroAtual['documento']
        );

        if ($tipoDocumento === 'SD') {

            // Cadastro sem documento.
            // O banco armazena NULL, nunca um documento fictício.
            $documento = null;

        } elseif ($tipoDocumento === 'CPF') {
           $cpfNumeros = preg_replace('/\D/', '', $documento);

            if (
                strlen($cpfNumeros) !== 11 ||
                preg_match('/^(\d)\1{10}$/', $cpfNumeros)
            ) {
                $pdo->rollBack();

                responder(
                    422,
                    false,
                    'CPF inválido. Verifique os dígitos informados.'
                );
            }

            $cpf = preg_replace('/\D/', '', $documento);

            $documento = substr($cpf, 0, 3) . '.' .
                         substr($cpf, 3, 3) . '.' .
                         substr($cpf, 6, 3) . '-' .
                         substr($cpf, 9, 2);

        } else {
            // RG pode ter formatos diferentes por estado.
            $rg = preg_replace('/[^0-9A-Z]/', '', $documento);

            if (
                strlen($rg) < 5 ||
                strlen($rg) > 20 ||
                !preg_match('/\d/', $rg)
            ) {
                $pdo->rollBack();

                responder(
                    422,
                    false,
                    'RG inválido. Informe de 5 a 20 caracteres.'
                );
            }

            $documento = $rg;
        }

        // Verifica duplicidade somente quando o documento for alterado.
        $tipoAnterior = strtoupper(
            (string) ($registroAtual['tipo_documento'] ?? '')
        );

        $documentoAnterior = strtoupper(
            preg_replace(
                '/[^0-9A-Z]/',
                '',
                (string) ($registroAtual['documento'] ?? '')
            )
        );

        $documentoNovo = $documento === null
            ? ''
            : preg_replace('/[^0-9A-Z]/', '', $documento);

        $documentoAlterado = (
            $tipoDocumento !== $tipoAnterior ||
            $documentoNovo !== $documentoAnterior
        );

        if ($tipoDocumento !== 'SD' && $documentoAlterado) {

            $sqlDuplicidade = "
                SELECT id
                FROM portal_acessos_agendamentos
                WHERE id <> :id
                AND tipo_documento = :tipo_documento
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
                ':id' => $id,
                ':tipo_documento' => $tipoDocumento,
                ':documento' => $documentoNovo
            ]);

            if ($stmtDuplicidade->fetchColumn() !== false) {
                $pdo->rollBack();

                responder(
                    409,
                    false,
                    'Este documento já está cadastrado em outro registro.'
                );
            }
        }

        $camposRecebidos['tipo_documento'] = $tipoDocumento;
        $camposRecebidos['documento'] = $documento;
    }

    if (isset($camposRecebidos['data_agendada'])) {
        $data = $camposRecebidos['data_agendada'];

        $dataObj = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $data
        );

        if (!$dataObj || $dataObj->format('Y-m-d') !== $data) {
            $pdo->rollBack();

            responder(
                422,
                false,
                'Data inválida.'
            );
        }
    }

    if (isset($camposRecebidos['horario_agendado'])) {
        $horario = $camposRecebidos['horario_agendado'];

        if (
            !preg_match(
                '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/',
                $horario
            )
        ) {
            $pdo->rollBack();

            responder(
                422,
                false,
                'Horário inválido. Utilize HH:MM.'
            );
        }

        $camposRecebidos['horario_agendado'] = $horario . ':00';
    }

    if (isset($camposRecebidos['responsavel'])) {
        $responsavel = $camposRecebidos['responsavel'];

        if (
            $responsavel === '' ||
            mb_strlen($responsavel) > 150
        ) {
            $pdo->rollBack();

            responder(
                422,
                false,
                'Responsável inválido.'
            );
        }
    }

    if (array_key_exists('observacoes_internas', $camposRecebidos)) {
        $observacoes = $camposRecebidos['observacoes_internas'];

        if (mb_strlen($observacoes) > 300) {
            $pdo->rollBack();

            responder(
                422,
                false,
                'Observações devem ter até 300 caracteres.'
            );
        }

        $camposRecebidos['observacoes_internas'] =
            $observacoes === '' ? null : $observacoes;
    }

    // ==================================================
    // 9. IDENTIFICAR ALTERAÇÕES REAIS
    // ==================================================

    $alteracoes = [];

    foreach ($camposRecebidos as $campo => $novoValor) {
        $valorAnterior = $registroAtual[$campo] ?? null;

        if ((string) ($valorAnterior ?? '') !==
            (string) ($novoValor ?? '')) {

            $alteracoes[$campo] = [
                'anterior' => $valorAnterior,
                'novo' => $novoValor
            ];
        }
    }

    if ($alteracoes === []) {
        $pdo->commit();

        responder(
            200,
            true,
            'Nenhuma alteração foi necessária.',
            ['alteracoes' => 0]
        );
    }

    // ==================================================
    // 10. ATUALIZAR AGENDAMENTO
    // ==================================================

    $definicoes = [];
    $parametros = [':id' => $id];

    foreach ($alteracoes as $campo => $valores) {
        $parametro = ':novo_' . $campo;

        $definicoes[] = $campo . ' = ' . $parametro;
        $parametros[$parametro] = $valores['novo'];
    }

    $sqlAtualizar = '
        UPDATE portal_acessos_agendamentos
        SET ' . implode(', ', $definicoes) . '
        WHERE id = :id
    ';

    $stmtAtualizar = $pdo->prepare($sqlAtualizar);
    $stmtAtualizar->execute($parametros);

    // ==================================================
    // 11. REGISTRAR AUDITORIA
    // ==================================================

    $sqlAuditoria = '
        INSERT INTO portal_acessos_auditoria (
            agendamento_id,
            usuario,
            campo,
            valor_anterior,
            valor_novo,
            alterado_em
        ) VALUES (
            :agendamento_id,
            :usuario,
            :campo,
            :valor_anterior,
            :valor_novo,
            NOW()
        )
    ';

    $stmtAuditoria = $pdo->prepare($sqlAuditoria);

    foreach ($alteracoes as $campo => $valores) {
        $stmtAuditoria->execute([
            ':agendamento_id' => $id,
            ':usuario' => $usuario,
            ':campo' => $campo,
            ':valor_anterior' => $valores['anterior'],
            ':valor_novo' => $valores['novo']
        ]);
    }

    // Confirma atualização e histórico juntos.
    $pdo->commit();

    responder(
        200,
        true,
        'Agendamento atualizado com sucesso.',
        [
            'id' => $id,
            'alteracoes' => count($alteracoes)
        ]
    );

} catch (Throwable $erro) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        '[Portal Acessos] Erro ao editar registro: ' .
        $erro->getMessage()
    );

    responder(
        500,
        false,
        'Não foi possível atualizar o agendamento.'
    );
}
