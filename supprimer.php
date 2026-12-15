<?php
require_once __DIR__ . '/Scripts/database.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Méthode non autorisée.');
}

$idQuestionSession = $_POST['id_question_session'] ?? null;
if (is_string($idQuestionSession) && $idQuestionSession !== '') {
    if (!isset($_SESSION['questions'][$idQuestionSession])) {
        http_response_code(404);
        exit('Question introuvable.');
    }

    unset($_SESSION['questions'][$idQuestionSession]);
    header('Location: quizz.php');
    exit;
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