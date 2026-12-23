<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Sessão expirada.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'error' => 'Dados inválidos']);
    exit;
}

try {
    require_once __DIR__ . '/db.php';
    
    $stmt = $pdo->prepare("INSERT INTO ocorrencias 
        (occurrenceDate, occurrenceTime, location, securityOfficer, description, involvedPeople, involvedVehicles, actionsTaken, status, operationalLeadNotified)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    $stmt->execute([
        $data['occurrenceDate'],
        $data['occurrenceTime'],
        $data['location'],
        (string) $_SESSION['usuario'],
        $data['description'],
        $data['involvedPeople'] ?? '',
        $data['involvedVehicles'] ?? '',
        $data['actionsTaken'] ?? '',
        $data['status'] ?? '',
        $data['operationalLeadNotified'] ?? ''
    ]);

    echo json_encode(['success' => true]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Não foi possível salvar a ocorrência.']);
}
