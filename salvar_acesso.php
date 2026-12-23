<?php
/**
 * Registra entrada ou saída e cadastra pessoa e veículo quando necessário.
 */
require_once __DIR__ . '/acesso_comum.php';
$usuario = exigirPortaria(true);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJson(['success' => false, 'error' => 'Método não permitido.'], 405);
}
if (!hash_equals(tokenAcesso(), (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) {
    responderJson(['success' => false, 'error' => 'Validação de segurança inválida. Atualize a página.'], 419);
}

$dados = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($dados)) {
    responderJson(['success' => false, 'error' => 'Dados inválidos.'], 422);
}

$campo = static fn(string $nome): string => is_scalar($dados[$nome] ?? null) ? trim((string) $dados[$nome]) : '';
$falhar = static fn(string $erro, int $status = 422): never => responderJson(['success' => false, 'error' => $erro], $status);

$acao = strtoupper($campo('acao'));
$local = $campo('local');
$pessoaId = (int) $campo('pessoa_id');
$observacao = $campo('observacao');

if (!in_array($acao, ['ENTRADA', 'SAIDA'], true)) $falhar('Ação inválida.');
if (!in_array($local, PORTARIAS, true)) $falhar('Selecione a portaria.');
if (mb_strlen($observacao) > 500) $falhar('A observação deve ter até 500 caracteres.');

try {
    $pdo->beginTransaction();

    if ($acao === 'SAIDA') {
        $stmt = $pdo->prepare('
            SELECT id FROM acesso_registros
            WHERE pessoa_id = ? AND saida_em IS NULL AND encerrado_sem_saida_em IS NULL
            FOR UPDATE
        ');
        $stmt->execute([$pessoaId]);
        $acessoId = $stmt->fetchColumn();
        if (!$acessoId) {
            $pdo->rollBack();
            $falhar('Não há entrada aberta para esta pessoa.', 409);
        }
        $pdo->prepare('UPDATE acesso_registros SET saida_em = NOW(), local_saida = ?, usuario_saida = ? WHERE id = ?')
            ->execute([$local, $usuario, $acessoId]);
        $pdo->commit();
        responderJson(['success' => true, 'message' => 'Saída registrada com sucesso.']);
    }

    // ENTRADA: usa o cadastro existente ou cria um novo.
    if ($pessoaId > 0) {
        $stmt = $pdo->prepare('SELECT id, tipo FROM acesso_pessoas WHERE id = ? FOR UPDATE');
        $stmt->execute([$pessoaId]);
        $pessoa = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$pessoa) {
            $pdo->rollBack();
            $falhar('Pessoa não encontrada.', 404);
        }
        $tipo = $pessoa['tipo'];
    } else {
        $tipo = $campo('tipo');
        $nome = $campo('nome');
        $tipoDocumento = strtoupper($campo('tipo_documento'));
        $documento = normalizarCodigo($campo('documento'));
        $matricula = $campo('matricula');
        $fornecedor = $campo('nome_fornecedor');

        $erro = match (true) {
            !isset(TIPOS_PESSOA[$tipo]) => 'Selecione o tipo de pessoa.',
            $nome === '' || mb_strlen($nome) > 150 => 'Informe o nome completo.',
            !in_array($tipoDocumento, ['CPF', 'RG'], true) => 'Selecione CPF ou RG.',
            $tipoDocumento === 'CPF' && (!preg_match('/^\d{11}$/', $documento) || preg_match('/^(\d)\1{10}$/', $documento)) => 'CPF inválido.',
            $tipoDocumento === 'RG' && !preg_match('/^(?=.*\d)[A-Z0-9]{5,20}$/', $documento) => 'RG inválido.',
            $tipo === 'MOTORISTA_FORNECEDOR' && $fornecedor === '' => 'Informe o nome do fornecedor.',
            mb_strlen($matricula) > 50 || mb_strlen($fornecedor) > 150 => 'Campo acima do tamanho permitido.',
            default => null,
        };
        if ($erro) {
            $pdo->rollBack();
            $falhar($erro);
        }

        $exibicao = $tipoDocumento === 'CPF'
            ? preg_replace('/^(\d{3})(\d{3})(\d{3})(\d{2})$/', '$1.$2.$3-$4', $documento)
            : $documento;
        $pdo->prepare('
            INSERT INTO acesso_pessoas (tipo, nome, tipo_documento, documento, documento_normalizado, matricula, fornecedor)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ')->execute([$tipo, $nome, $tipoDocumento, $exibicao, $documento, $matricula ?: null, $fornecedor ?: null]);
        $pessoaId = (int) $pdo->lastInsertId();
    }

    $stmt = $pdo->prepare('
        SELECT 1 FROM acesso_registros
        WHERE pessoa_id = ? AND saida_em IS NULL AND encerrado_sem_saida_em IS NULL
    ');
    $stmt->execute([$pessoaId]);
    if ($stmt->fetchColumn()) {
        $pdo->rollBack();
        $falhar('Esta pessoa já está dentro. Registre a saída antes.', 409);
    }

    // Veículo: existente, novo ou nenhum.
    $veiculoId = null;
    if (($dados['cadastrar_veiculo'] ?? false) === true) {
        $placa = normalizarCodigo($campo('placa'));
        $tipoVeiculo = $campo('tipo_veiculo');
        $marca = $campo('marca');
        $modelo = $campo('modelo');
        if (!in_array($tipoVeiculo, TIPOS_VEICULO, true) || $marca === '' || $modelo === ''
            || mb_strlen($marca) > 100 || mb_strlen($modelo) > 100 || mb_strlen($campo('cor')) > 40
            || !preg_match('/^[A-Z]{3}\d[A-Z0-9]\d{2}$/', $placa)) {
            $pdo->rollBack();
            $falhar('Preencha tipo, marca, modelo e uma placa válida.');
        }
        $pdo->prepare('INSERT INTO acesso_veiculos (pessoa_id, tipo, marca, modelo, placa, cor) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$pessoaId, $tipoVeiculo, $marca, $modelo, $placa, $campo('cor') ?: null]);
        $veiculoId = (int) $pdo->lastInsertId();
    } elseif ((int) $campo('veiculo_id') > 0) {
        $stmt = $pdo->prepare('SELECT id FROM acesso_veiculos WHERE id = ? AND pessoa_id = ?');
        $stmt->execute([(int) $campo('veiculo_id'), $pessoaId]);
        $veiculoId = $stmt->fetchColumn() ?: null;
    }

    // Regra: motorista não entra sem veículo.
    if (str_starts_with($tipo, 'MOTORISTA') && !$veiculoId) {
        $pdo->rollBack();
        $falhar('Motoristas só podem entrar com um veículo registrado.');
    }

    $ajudante = in_array($campo('possui_ajudante'), ['SIM', 'NAO'], true) ? $campo('possui_ajudante') : null;
    $pdo->prepare('
        INSERT INTO acesso_registros (pessoa_id, veiculo_id, possui_ajudante, entrada_em, local_entrada, usuario_entrada, observacao)
        VALUES (?, ?, ?, NOW(), ?, ?, ?)
    ')->execute([$pessoaId, $veiculoId, $ajudante, $local, $usuario, $observacao ?: null]);

    $pdo->commit();
    responderJson(['success' => true, 'message' => 'Entrada registrada com sucesso.']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($e->getCode() === '23000') {
        $falhar('Documento ou placa já cadastrado. Faça uma busca antes.', 409);
    }
    error_log('[Controle de acesso] ' . $e->getMessage());
    $falhar('Não foi possível registrar o acesso.', 500);
}
