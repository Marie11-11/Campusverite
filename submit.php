<?php
/**
 * CampusVérité — Réception d'un nouvel avis
 * Aucun champ nom / prénom / email n'est lu ni stocké.
 */

require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$category = $_POST['category'] ?? '';
$type     = $_POST['type'] ?? '';
$content  = trim($_POST['content'] ?? '');

$errors = [];

if (!isset(CATEGORIES[$category])) {
    $errors[] = 'Catégorie invalide.';
}

if (!isset(TYPES[$type])) {
    $errors[] = 'Type de publication invalide.';
}

$contentLength = function_exists('mb_strlen') ? mb_strlen($content) : strlen($content);

if ($content === '') {
    $errors[] = 'Le message ne peut pas être vide.';
} elseif ($contentLength > 1000) {
    $errors[] = 'Le message est trop long (1000 caractères maximum).';
}

if (!empty($_POST['charte_accepted']) === false) {
    $errors[] = 'Vous devez accepter la charte d\'utilisation.';
}

if (!empty($errors)) {
    // En cas d'erreur, on revient au formulaire avec un message simple.
    $_SESSION_ERROR = implode(' ', $errors);
    header('Location: index.php?error=' . urlencode($_SESSION_ERROR) . '#soumettre');
    exit;
}

$pdo = get_db();
$stmt = $pdo->prepare('
    INSERT INTO avis (category, type, content)
    VALUES (:category, :type, :content)
');
$stmt->execute([
    ':category' => $category,
    ':type'     => $type,
    ':content'  => $content,
]);

header('Location: index.php?posted=1#fil');
exit;
