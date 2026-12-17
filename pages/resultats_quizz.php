<?php
if (!defined('QUIZZ_WEB_ENTRY')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../Scripts/database.php';
require_once __DIR__ . '/../Scripts/auth.php';

$userId = requireQuizCreatorUser($db);
$quizId = filter_var($_GET['id_quizz'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($quizId === false) {
    http_response_code(400);
    exit('Identifiant de quiz invalide.');
}
$quiz = requireOwnedQuiz($db, $quizId, $userId);

$stmt = $db->prepare(
    'SELECT t.id_tentative, t.score, t.score_total, t.date_passage, u.username
     FROM tentative t
     JOIN utilisateur u ON u.id_utilisateur = t.id_utilisateur
     WHERE t.id_quizz = :id_quizz
     ORDER BY t.date_passage DESC, t.id_tentative DESC'
);
$stmt->execute(['id_quizz' => $quizId]);
$attempts = $stmt->fetchAll(PDO::FETCH_ASSOC);

$questionsStmt = $db->prepare(
    'SELECT q.id_question, q.enonce, r.id_reponse, r.texte, r.est_correcte,
            rt.id_reponse AS id_reponse_selectionnee
     FROM question q
     JOIN reponse r ON r.id_question = q.id_question
     LEFT JOIN reponse_tentative rt
       ON rt.id_question = q.id_question
      AND rt.id_reponse = r.id_reponse
      AND rt.id_tentative = :id_tentative
     WHERE q.id_quizz = :id_quizz
     ORDER BY q.id_question, r.id_reponse'
);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Résultats du quiz</title>
    <link rel="stylesheet" href="./assets/css/quizz.css">
</head>
<body class="take-quiz-page">
    <main class="take-quiz-container quiz-results">
        <h1>Résultats : <?= htmlspecialchars($quiz['titre'], ENT_QUOTES, 'UTF-8') ?></h1>
        <?php if ($attempts === []): ?>
            <p class="quiz-state">Personne n'a encore répondu à ce quiz.</p>
        <?php else: ?>
        <?php foreach ($attempts as $attempt): ?>
            <section class="quiz-result-card">
                <header class="quiz-result-header">
                    <h2><?= htmlspecialchars($attempt['username'], ENT_QUOTES, 'UTF-8') ?></h2>
                    <p class="quiz-result-score">
                        Score : <strong><?= (int) $attempt['score'] ?> / <?= (int) $attempt['score_total'] ?></strong>
                    </p>
                    <time><?= htmlspecialchars($attempt['date_passage'], ENT_QUOTES, 'UTF-8') ?></time>
                </header>
                <?php
                $questionsStmt->execute([
                    'id_tentative' => $attempt['id_tentative'],
                    'id_quizz' => $quizId,
                ]);
                $attemptQuestions = [];
                foreach ($questionsStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $questionId = (int) $row['id_question'];
                    if (!isset($attemptQuestions[$questionId])) {
                        $attemptQuestions[$questionId] = [
                            'enonce' => $row['enonce'],
                            'answers' => [],
                        ];
                    }
                    $attemptQuestions[$questionId]['answers'][] = $row;
                }
                ?>
                <div class="quiz-result-questions">
                    <?php foreach ($attemptQuestions as $attemptQuestion): ?>
                        <section class="take-quiz-question quiz-result-question">
                            <h3><?= htmlspecialchars($attemptQuestion['enonce'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <ul>
                                <?php foreach ($attemptQuestion['answers'] as $answer): ?>
                                    <?php if ($answer['id_reponse_selectionnee'] !== null || (int) $answer['est_correcte'] === 1): ?>
                                        <?php
                                        $answerClasses = ['take-quiz-answer', 'quiz-result-answer'];
                                        if ($answer['id_reponse_selectionnee'] !== null) {
                                            $answerClasses[] = 'quiz-answer-selected';
                                        }
                                        if ((int) $answer['est_correcte'] === 1) {
                                            $answerClasses[] = 'quiz-answer-correct';
                                        }
                                        ?>
                                        <li class="<?= implode(' ', $answerClasses) ?>">
                                            <span><?= htmlspecialchars($answer['texte'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php if ($answer['id_reponse_selectionnee'] !== null): ?><span class="answer-label">Choisie</span><?php endif; ?>
                                            <?php if ((int) $answer['est_correcte'] === 1): ?><span class="answer-label">Correcte</span><?php endif; ?>
                                        </li>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </ul>
                        </section>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
        <?php endif; ?>
        <p class="take-quiz-back"><a href="quizz.php">Retour à vos quiz</a></p>
    </main>
</body>
</html>
