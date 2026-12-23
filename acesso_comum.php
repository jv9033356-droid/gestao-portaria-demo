<?php
/**
 * Regras compartilhadas pelo controle de acesso: sessão, tipos e categorias.
 */
session_start();
require_once __DIR__ . '/db.php';

const TIPOS_PESSOA = [
    'FUNCIONARIO' => 'Funcionário',
    'VISITANTE' => 'Visitante',
    'PRESTADOR_SERVICO' => 'Prestador de Serviço',
    'VISITANTE_FORNECEDOR' => 'Fornecedor',
    'MOTORISTA_AGREGADO' => 'Motorista / Agregado',
    'MOTORISTA_FORNECEDOR' => 'Motorista / Fornecedor',
];

const CATEGORIAS = [
    'FUNCIONARIOS' => ['Funcionários', ['FUNCIONARIO']],
    'MOTORISTAS' => ['Motoristas', ['MOTORISTA_AGREGADO', 'MOTORISTA_FORNECEDOR']],
    'VISITANTES' => ['Visitantes', ['VISITANTE', 'PRESTADOR_SERVICO', 'VISITANTE_FORNECEDOR']],
    'TODOS' => ['Todos', []],
];

const PORTARIAS = ['PORTARIA P1', 'PORTARIA P2'];
const TIPOS_VEICULO = ['MOTO', 'CARRO', 'CAMINHAO', 'OUTRO'];

function h($valor): string
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function normalizarCodigo(?string $valor): string
{
    return preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $valor));
}

function responderJson(array $dados, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/** Portaria e administradores usam estas telas; o RH tem o próprio portal. */
function exigirPortaria(bool $api = false): string
{
    $usuario = (string) ($_SESSION['usuario'] ?? '');
    $perfil = strtolower(trim((string) ($_SESSION['tipoUsuario'] ?? '')));

    if ($usuario === '') {
        if ($api) {
            responderJson(['success' => false, 'error' => 'Sessão expirada. Entre novamente.'], 401);
        }
        header('Location: login.php');
        exit;
    }
    if ($perfil === 'rh') {
        if ($api) {
            responderJson(['success' => false, 'error' => 'Acesso não autorizado.'], 403);
        }
        header('Location: portal_acessos/cadastro_rh.php');
        exit;
    }
    return $usuario;
}

function tokenAcesso(): string
{
    return $_SESSION['csrf_controle_acesso'] ??= bin2hex(random_bytes(32));
}
