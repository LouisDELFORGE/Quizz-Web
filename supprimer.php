<?php
require_once __DIR__ . '/Scripts/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Méthode non autorisée.');
}

$idQuestion = filter_var(
    $_POST['id_question'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($idQuestion === false) {
    http_response_code(400);
    exit('Identifiant de question invalide.');
}

$db->beginTransaction();

$stmt = $db->prepare('DELETE FROM reponse WHERE id_question = :id_question');
$stmt->execute(['id_question' => $idQuestion]);

$stmt = $db->prepare('DELETE FROM question WHERE id_question = :id_question');
$stmt->execute(['id_question' => $idQuestion]);

$db->commit();

header('Location: quizz.php');
exit;