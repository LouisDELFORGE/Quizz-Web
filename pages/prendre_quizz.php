<?php
if (!defined('QUIZZ_WEB_ENTRY')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../Scripts/database.php';
require_once __DIR__ . '/../Scripts/auth.php';

function correctQuizAnswers(PDO $db, array $questions, mixed $submittedAnswers): array
{
    if ($questions === [] || !is_array($submittedAnswers)) {
        http_response_code(400);
        exit('Ce quiz ne contient aucune question à répondre.');
    }

    $correctStmt = $db->prepare(
        'SELECT id_reponse FROM reponse
         WHERE id_question = :id_question AND est_correcte = 1'
    );
    $score = 0;
    $validatedAnswers = [];
    foreach ($questions as $questionId => $question) {
        $selected = $submittedAnswers[$questionId] ?? null;
        if (!is_array($selected) || $selected === []) {
            http_response_code(400);
            exit('Réponds à chaque question avant de valider.');
        }

        $selectedIds = [];
        foreach ($selected as $answerId) {
            $answerId = filter_var($answerId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($answerId === false || !array_key_exists($answerId, $question['reponses'])) {
                http_response_code(400);
                exit('Une réponse sélectionnée est invalide.');
            }
            $selectedIds[] = $answerId;
        }
        $selectedIds = array_values(array_unique($selectedIds));

        $correctStmt->execute(['id_question' => $questionId]);
        $correctIds = array_map('intval', $correctStmt->fetchAll(PDO::FETCH_COLUMN));
        sort($selectedIds, SORT_NUMERIC);
        sort($correctIds, SORT_NUMERIC);
        if ($selectedIds === $correctIds) {
            $score++;
        }
        $validatedAnswers[$questionId] = $selectedIds;
    }

    return [
        'score' => $score,
        'answers' => $validatedAnswers,
    ];
}

$userId = requireAuthenticatedUser();
$token = $_POST['token'] ?? $_GET['token'] ?? null;
if (!is_string($token) || preg_match('/\A[a-f0-9]{64}\z/D', $token) !== 1) {
    http_response_code(400);
    exit('Lien de quiz invalide.');
}

$stmt = $db->prepare('SELECT id_quizz, titre, statut FROM quizz WHERE public_token = :token');
$stmt->execute(['token' => $token]);
$quiz = $stmt->fetch(PDO::FETCH_ASSOC);
if ($quiz === false) {
    http_response_code(404);
    exit('Quiz introuvable.');
}
$quizId = (int) $quiz['id_quizz'];

$stmt = $db->prepare(
    'SELECT 1 FROM participation_quizz
     WHERE id_quizz = :id_quizz AND id_utilisateur = :id_utilisateur'
);
$stmt->execute(['id_quizz' => $quizId, 'id_utilisateur' => $userId]);
$alreadyTaken = $stmt->fetchColumn() !== false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $alreadyTaken) {
    http_response_code(409);
}

$stmt = $db->prepare(
    'SELECT q.id_question, q.enonce, r.id_reponse, r.texte
     FROM question q
     JOIN reponse r ON r.id_question = q.id_question
     WHERE q.id_quizz = :id_quizz
     ORDER BY q.id_question, r.id_reponse'
);
$stmt->execute(['id_quizz' => $quizId]);
$questions = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $questionId = (int) $row['id_question'];
    if (!isset($questions[$questionId])) {
        $questions[$questionId] = [
            'enonce' => $row['enonce'],
            'reponses' => [],
        ];
    }
    $questions[$questionId]['reponses'][(int) $row['id_reponse']] = $row['texte'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$alreadyTaken) {
    if ($quiz['statut'] !== 'started') {
        http_response_code(409);
        exit('Ce quiz ne prend pas de réponses actuellement.');
    }

    $submittedAnswers = $_POST['answers'] ?? null;
    $correction = correctQuizAnswers($db, $questions, $submittedAnswers);
    $score = $correction['score'];
    $validatedAnswers = $correction['answers'];

    $db->beginTransaction();
    try {
        $stmt = $db->prepare(
            "SELECT statut FROM quizz WHERE id_quizz = :id_quizz AND public_token = :token"
        );
        $stmt->execute(['id_quizz' => $quizId, 'token' => $token]);
        if ($stmt->fetchColumn() !== 'started') {
            $db->rollBack();
            http_response_code(409);
            exit('Ce quiz a été arrêté avant l’enregistrement de tes réponses.');
        }

        $stmt = $db->prepare(
            'INSERT INTO participation_quizz (id_quizz, id_utilisateur)
             VALUES (:id_quizz, :id_utilisateur)'
        );
        $stmt->execute(['id_quizz' => $quizId, 'id_utilisateur' => $userId]);

        $stmt = $db->prepare(
            'INSERT INTO tentative (score, score_total, date_passage, id_quizz, id_utilisateur)
             VALUES (:score, :score_total, :date_passage, :id_quizz, :id_utilisateur)'
        );
        $stmt->execute([
            'score' => $score,
            'score_total' => count($questions),
            'date_passage' => date('Y-m-d H:i:s'),
            'id_quizz' => $quizId,
            'id_utilisateur' => $userId,
        ]);
        $attemptId = (int) $db->lastInsertId();

        $stmt = $db->prepare(
            'INSERT INTO reponse_tentative (id_tentative, id_question, id_reponse)
             VALUES (:id_tentative, :id_question, :id_reponse)'
        );
        foreach ($validatedAnswers as $questionId => $answerIds) {
            foreach ($answerIds as $answerId) {
                $stmt->execute([
                    'id_tentative' => $attemptId,
                    'id_question' => $questionId,
                    'id_reponse' => $answerId,
                ]);
            }
        }
        $db->commit();
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $stmt = $db->prepare(
            'SELECT 1 FROM participation_quizz
             WHERE id_quizz = :id_quizz AND id_utilisateur = :id_utilisateur'
        );
        $stmt->execute(['id_quizz' => $quizId, 'id_utilisateur' => $userId]);
        if ($stmt->fetchColumn() !== false) {
            http_response_code(409);
            exit('Tu as déjà répondu à ce quiz. Tu ne peux pas le recommencer.');
        }
        throw $exception;
    }

    $_SESSION['last_quiz_result'] = [
        'attempt_id' => $attemptId,
        'quiz_id' => $quizId,
        'user_id' => $userId,
    ];
    header('Location: prendre_quizz.php?token=' . rawurlencode($token));
    exit;
}

$result = null;
if (is_array($_SESSION['last_quiz_result'] ?? null)
    && (int) ($_SESSION['last_quiz_result']['quiz_id'] ?? 0) === $quizId
    && (int) ($_SESSION['last_quiz_result']['user_id'] ?? 0) === $userId
) {
    $stmt = $db->prepare(
        'SELECT score, score_total FROM tentative
         WHERE id_tentative = :id_tentative
           AND id_quizz = :id_quizz
           AND id_utilisateur = :id_utilisateur'
    );
    $stmt->execute([
        'id_tentative' => $_SESSION['last_quiz_result']['attempt_id'],
        'id_quizz' => $quizId,
        'id_utilisateur' => $userId,
    ]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    unset($_SESSION['last_quiz_result']);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Répondre au quiz</title>
    <link rel="stylesheet" href="./assets/css/quizz.css">
</head>
<body>
    <main class="take-quiz-page">
        <div class="take-quiz-container">
            <h1><?= htmlspecialchars($quiz['titre'], ENT_QUOTES, 'UTF-8') ?></h1>

            <?php if ($result !== null): ?>
                <p class="quiz-result">
                    Ton score : <strong><?= (int) $result['score'] ?> / <?= (int) $result['score_total'] ?></strong>.
                    Ta tentative a été enregistrée.
                </p>
            <?php endif; ?>

    <?php if ($quiz['statut'] === 'pending'): ?>
        <p>Ce quiz n'a pas encore commencé.</p>
    <?php elseif ($quiz['statut'] === 'finished'): ?>
        <p>Ce quiz est terminé et n'accepte plus de réponses.</p>
    <?php elseif ($questions === []): ?>
        <p>Ce quiz ne contient pas encore de questions.</p>
    <?php else: ?>
        <form method="post" action="prendre_quizz.php?token=<?= rawurlencode($token) ?>">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
            <?php foreach ($questions as $questionId => $question): ?>
                <fieldset>
                    <legend><?= htmlspecialchars($question['enonce'], ENT_QUOTES, 'UTF-8') ?></legend>
                    <?php foreach ($question['reponses'] as $answerId => $answerText): ?>
                        <label>
                            <input type="checkbox" name="answers[<?= $questionId ?>][]"
                                   value="<?= $answerId ?>">
                            <?= htmlspecialchars($answerText, ENT_QUOTES, 'UTF-8') ?>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
            <?php endforeach; ?>
            <button type="submit">Valider mes réponses</button>
        </form>
    <?php endif; ?>
</body>
</html>
