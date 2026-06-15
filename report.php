<?php
/**
 * CampusVérité — Signalement d'un avis (AJAX)
 * Au-delà du seuil HIDE_THRESHOLD, l'avis est masqué du fil public
 * en attendant une revue (modération basique, sans panneau d'admin).
 */

require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Méthode non autorisée']);
    exit;
}

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Identifiant invalide']);
    exit;
}

$pdo = get_db();

$pdo->prepare('UPDATE avis SET reports = reports + 1 WHERE id = :id')
    ->execute([':id' => $id]);

$stmt = $pdo->prepare('SELECT reports, hidden FROM avis WHERE id = :id');
$stmt->execute([':id' => $id]);
$row = $stmt->fetch();

if (!$row) {
    http_response_code(404);
    echo json_encode(['error' => 'Avis introuvable']);
    exit;
}

if ((int) $row['reports'] >= HIDE_THRESHOLD && (int) $row['hidden'] === 0) {
    $pdo->prepare('UPDATE avis SET hidden = 1 WHERE id = :id')
        ->execute([':id' => $id]);
    $row['hidden'] = 1;
}

echo json_encode([
    'reports' => (int) $row['reports'],
    'hidden'  => (bool) $row['hidden'],
]);
