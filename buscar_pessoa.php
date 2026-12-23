<?php
/**
 * Busca de pessoas por nome, matrícula, documento ou placa.
 */
require_once __DIR__ . '/acesso_comum.php';
exigirPortaria(true);

$termo = trim((string) ($_GET['identificador'] ?? ''));
if (mb_strlen($termo) < 2 || mb_strlen($termo) > 100) {
    responderJson(['success' => false, 'error' => 'Digite pelo menos 2 caracteres.'], 422);
}

try {
    $codigo = normalizarCodigo($termo);
    $stmt = $pdo->prepare("
        SELECT p.*,
               r.id AS acesso_aberto_id, r.entrada_em, r.local_entrada, r.veiculo_id AS veiculo_aberto_id
        FROM acesso_pessoas p
        LEFT JOIN acesso_registros r
               ON r.pessoa_id = p.id AND r.saida_em IS NULL AND r.encerrado_sem_saida_em IS NULL
        WHERE p.nome LIKE :nome
           OR p.matricula = :matricula
           OR (:codigo <> '' AND (
                p.documento_normalizado = :documento
                OR EXISTS (SELECT 1 FROM acesso_veiculos v WHERE v.pessoa_id = p.id AND v.placa = :placa)
           ))
        ORDER BY p.nome
        LIMIT 20
    ");
    $stmt->execute([
        ':nome' => '%' . addcslashes($termo, '%_\\') . '%',
        ':matricula' => $termo,
        ':codigo' => $codigo,
        ':documento' => $codigo,
        ':placa' => $codigo,
    ]);
    $pessoas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmtVeiculos = $pdo->prepare('SELECT id, tipo, marca, modelo, placa, cor FROM acesso_veiculos WHERE pessoa_id = ? ORDER BY id');
    foreach ($pessoas as &$pessoa) {
        unset($pessoa['documento_normalizado']);
        $stmtVeiculos->execute([$pessoa['id']]);
        $pessoa['veiculos'] = $stmtVeiculos->fetchAll(PDO::FETCH_ASSOC);
    }
    unset($pessoa);

    responderJson(['success' => true, 'pessoas' => $pessoas]);
} catch (PDOException $e) {
    error_log('[Controle de acesso] ' . $e->getMessage());
    responderJson(['success' => false, 'error' => 'Não foi possível buscar.'], 500);
}
