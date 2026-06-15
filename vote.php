<?php
/**
 * CampusVérité — Vote "Utile" (AJAX)
 * Aucune authentification, aucune IP n'est stockée ni renvoyée.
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

$pdo->prepare('UPDATE avis SET votes = votes + 1 WHERE id = :id')
    ->execute([':id' => $id]);

$stmt = $pdo->prepare('SELECT votes, is_petition FROM avis WHERE id = :id');
$stmt->execute([':id' => $id]);
$row = $stmt->fetch();

if (!$row) {
    http_response_code(404);
    echo json_encode(['error' => 'Avis introuvable']);
    exit;
}

if ((int) $row['votes'] >= PETITION_THRESHOLD && (int) $row['is_petition'] === 0) {
    $pdo->prepare('UPDATE avis SET is_petition = 1 WHERE id = :id')
        ->execute([':id' => $id]);
    $row['is_petition'] = 1;
}

echo json_encode([
    'votes'       => (int) $row['votes'],
    'is_petition' => (bool) $row['is_petition'],
]);
