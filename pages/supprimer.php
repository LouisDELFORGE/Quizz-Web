<?php
if (!defined('QUIZZ_WEB_ENTRY')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../Scripts/database.php';
require_once __DIR__ . '/../Scripts/auth.php';

$userId = requireQuizCreatorUser($db);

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

$stmt = $db->prepare(
    'SELECT q.id_quizz
     FROM question question
     JOIN quizz q ON q.id_quizz = question.id_quizz
     WHERE question.id_question = :id_question
       AND q.id_utilisateur = :id_utilisateur
       AND q.statut = \'pending\''
);
$stmt->execute(['id_question' => $idQuestion, 'id_utilisateur' => $userId]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if ($row === false) {
    http_response_code(404);
    exit('Question introuvable ou son quiz ne peut plus être modifié.');
}
$quizId = (int) $row['id_quizz'];

$db->beginTransaction();

$stmt = $db->prepare(
    'DELETE FROM reponse_tentative
     WHERE id_question = :id_question'
);
$stmt->execute(['id_question' => $idQuestion]);

$stmt = $db->prepare('DELETE FROM reponse WHERE id_question = :id_question');
$stmt->execute(['id_question' => $idQuestion]);

$stmt = $db->prepare('DELETE FROM question WHERE id_question = :id_question');
$stmt->execute(['id_question' => $idQuestion]);

$db->commit();

header('Location: quizz.php?id_quizz=' . $quizId);
exit;