<?php
if (!defined('QUIZZ_WEB_ENTRY')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../Scripts/database.php';
require_once __DIR__ . '/../Scripts/auth.php';

$adminId = requireAdminUser($db);

if (!isset($_SESSION['admin_csrf_token'])) {
    $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? null;
    if (!is_string($csrfToken) || !hash_equals($_SESSION['admin_csrf_token'], $csrfToken)) {
        http_response_code(403);
        exit('Jeton de sécurité invalide.');
    }

    $action = $_POST['action'] ?? '';
    if ($action === 'delete_quiz') {
        $quizId = filter_var(
            $_POST['id_quizz'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($quizId === false) {
            http_response_code(400);
            exit('Identifiant de quiz invalide.');
        }

        $quizStmt = $db->prepare('SELECT 1 FROM quizz WHERE id_quizz = :id_quizz');
        $quizStmt->execute(['id_quizz' => $quizId]);
        if ($quizStmt->fetchColumn() === false) {
            http_response_code(404);
            exit('Quiz introuvable.');
        }

        $db->beginTransaction();
        try {
            $stmt = $db->prepare(
                'DELETE FROM reponse_tentative
                 WHERE id_tentative IN (
                     SELECT id_tentative FROM tentative WHERE id_quizz = :id_quizz
                 )'
            );
            $stmt->execute(['id_quizz' => $quizId]);

            $stmt = $db->prepare('DELETE FROM participation_quizz WHERE id_quizz = :id_quizz');
            $stmt->execute(['id_quizz' => $quizId]);

            $stmt = $db->prepare('DELETE FROM tentative WHERE id_quizz = :id_quizz');
            $stmt->execute(['id_quizz' => $quizId]);

            $stmt = $db->prepare('DELETE FROM admin_quizz WHERE id_quizz = :id_quizz');
            $stmt->execute(['id_quizz' => $quizId]);

            $stmt = $db->prepare(
                'DELETE FROM reponse
                 WHERE id_question IN (SELECT id_question FROM question WHERE id_quizz = :id_quizz)'
            );
            $stmt->execute(['id_quizz' => $quizId]);

            $stmt = $db->prepare('DELETE FROM question WHERE id_quizz = :id_quizz');
            $stmt->execute(['id_quizz' => $quizId]);

            $stmt = $db->prepare('DELETE FROM quizz WHERE id_quizz = :id_quizz');
            $stmt->execute(['id_quizz' => $quizId]);
            $db->commit();
        } catch (Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }

        header('Location: admin.php?quiz_deleted=1');
        exit;
    }

    if ($action !== 'terminate_account') {
        http_response_code(400);
        exit('Action invalide.');
    }

    $targetUserId = filter_var(
        $_POST['id_utilisateur'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    if ($targetUserId === false || $targetUserId === $adminId) {
        http_response_code(400);
        exit('Compte invalide.');
    }

    $targetStmt = $db->prepare('SELECT role FROM utilisateur WHERE id_utilisateur = :id_utilisateur');
    $targetStmt->execute(['id_utilisateur' => $targetUserId]);
    $targetRole = $targetStmt->fetchColumn();
    if ($targetRole === false) {
        http_response_code(404);
        exit('Compte introuvable.');
    }

    if ($targetRole === 'admin' && (int) $db->query("SELECT COUNT(*) FROM utilisateur WHERE role = 'admin'")->fetchColumn() <= 1) {
        http_response_code(409);
    }

    $db->beginTransaction();
    try {
        $stmt = $db->prepare(
            'DELETE FROM reponse_tentative
             WHERE id_tentative IN (
                 SELECT id_tentative FROM tentative
                 WHERE id_utilisateur = :attempt_user
                    OR id_quizz IN (SELECT id_quizz FROM quizz WHERE id_utilisateur = :attempt_quiz_owner)
             )
                OR id_question IN (
                    SELECT id_question FROM question
                    WHERE id_quizz IN (SELECT id_quizz FROM quizz WHERE id_utilisateur = :answer_quiz_owner)
                )'
        );
        $stmt->execute([
            'attempt_user' => $targetUserId,
            'attempt_quiz_owner' => $targetUserId,
            'answer_quiz_owner' => $targetUserId,
        ]);

        $stmt = $db->prepare(
            'DELETE FROM admin_quizz
             WHERE id_utilisateur = :mapping_user
                OR id_quizz IN (SELECT id_quizz FROM quizz WHERE id_utilisateur = :mapping_quiz_owner)'
        );
        $stmt->execute([
            'mapping_user' => $targetUserId,
            'mapping_quiz_owner' => $targetUserId,
        ]);

        $stmt = $db->prepare(
            'DELETE FROM participation_quizz
             WHERE id_utilisateur = :completion_user
                OR id_quizz IN (SELECT id_quizz FROM quizz WHERE id_utilisateur = :completion_quiz_owner)'
        );
        $stmt->execute([
            'completion_user' => $targetUserId,
            'completion_quiz_owner' => $targetUserId,
        ]);

        $stmt = $db->prepare(
            'DELETE FROM tentative
             WHERE id_utilisateur = :attempt_user
                OR id_quizz IN (SELECT id_quizz FROM quizz WHERE id_utilisateur = :attempt_quiz_owner)'
        );
        $stmt->execute([
            'attempt_user' => $targetUserId,
            'attempt_quiz_owner' => $targetUserId,
        ]);

        $stmt = $db->prepare(
            'DELETE FROM reponse
             WHERE id_question IN (
                 SELECT id_question FROM question
                 WHERE id_quizz IN (SELECT id_quizz FROM quizz WHERE id_utilisateur = :quiz_owner)
             )'
        );
        $stmt->execute(['quiz_owner' => $targetUserId]);

        $stmt = $db->prepare(
            'DELETE FROM question
             WHERE id_quizz IN (SELECT id_quizz FROM quizz WHERE id_utilisateur = :quiz_owner)'
        );
        $stmt->execute(['quiz_owner' => $targetUserId]);

        $stmt = $db->prepare('DELETE FROM quizz WHERE id_utilisateur = :id_utilisateur');
        $stmt->execute(['id_utilisateur' => $targetUserId]);

        $stmt = $db->prepare('DELETE FROM utilisateur WHERE id_utilisateur = :id_utilisateur');
        $stmt->execute(['id_utilisateur' => $targetUserId]);

        $db->commit();
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $exception;
    }

    header('Location: admin.php?deleted=1');
    exit;
}

function adminEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$users = $db->query(
    'SELECT id_utilisateur, username, email, role
     FROM utilisateur
     ORDER BY username, id_utilisateur'
)->fetchAll(PDO::FETCH_ASSOC);

$quizzes = $db->query(
    'SELECT q.id_quizz, q.titre, q.statut, q.date_creation, u.username, u.email
     FROM quizz q
     JOIN utilisateur u ON u.id_utilisateur = q.id_utilisateur
     ORDER BY q.id_quizz DESC'
)->fetchAll(PDO::FETCH_ASSOC);

$quizDetails = [];
foreach ($quizzes as $quiz) {
    $quizDetails[(int) $quiz['id_quizz']] = [
        'quiz' => $quiz,
        'questions' => [],
        'attempts' => [],
    ];
}

$questionStmt = $db->query(
    'SELECT q.id_quizz, question.id_question, question.enonce,
            answer.id_reponse, answer.texte, answer.est_correcte
     FROM quizz q
     JOIN question ON question.id_quizz = q.id_quizz
     LEFT JOIN reponse answer ON answer.id_question = question.id_question
     ORDER BY q.id_quizz DESC, question.id_question, answer.id_reponse'
);
foreach ($questionStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $quizId = (int) $row['id_quizz'];
    $questionId = (int) $row['id_question'];
    if (!isset($quizDetails[$quizId]['questions'][$questionId])) {
        $quizDetails[$quizId]['questions'][$questionId] = [
            'enonce' => $row['enonce'],
            'answers' => [],
        ];
    }
    if ($row['id_reponse'] !== null) {
        $quizDetails[$quizId]['questions'][$questionId]['answers'][] = [
            'texte' => $row['texte'],
            'est_correcte' => (int) $row['est_correcte'] === 1,
        ];
    }
}

$attemptStmt = $db->query(
    'SELECT t.id_tentative, t.id_quizz, t.score, t.score_total, t.date_passage,
            u.username, u.email
     FROM tentative t
     JOIN utilisateur u ON u.id_utilisateur = t.id_utilisateur
     ORDER BY t.date_passage DESC, t.id_tentative DESC'
);
foreach ($attemptStmt->fetchAll(PDO::FETCH_ASSOC) as $attempt) {
    $quizId = (int) $attempt['id_quizz'];
    if (isset($quizDetails[$quizId])) {
        $quizDetails[$quizId]['attempts'][] = $attempt;
    }
}

$selectedAnswerStmt = $db->query(
    'SELECT t.id_tentative, question.id_question, question.enonce, answer.texte
     FROM reponse_tentative selected
     JOIN tentative t ON t.id_tentative = selected.id_tentative
     JOIN question ON question.id_question = selected.id_question
     JOIN reponse answer ON answer.id_reponse = selected.id_reponse
     ORDER BY t.id_tentative, question.id_question, answer.id_reponse'
);
$selectedAnswers = [];
foreach ($selectedAnswerStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $attemptId = (int) $row['id_tentative'];
    $questionId = (int) $row['id_question'];
    if (!isset($selectedAnswers[$attemptId][$questionId])) {
        $selectedAnswers[$attemptId][$questionId] = [
            'enonce' => $row['enonce'],
            'answers' => [],
        ];
    }
    $selectedAnswers[$attemptId][$questionId]['answers'][] = $row['texte'];
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration</title>
</head>
<body>
    <h1>Administration</h1>
    <p><a href="./index.php">Accueil</a></p>

    <?php if (isset($_GET['deleted'])): ?>
        <p>Le compte et ses données associées ont été supprimés.</p>
    <?php endif; ?>
    <?php if (isset($_GET['quiz_deleted'])): ?>
        <p>Le quiz et ses données associées ont été supprimés.</p>
    <?php endif; ?>

    <h2>Comptes</h2>
    <?php if ($users === []): ?>
        <p>Aucun compte.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr><th>Nom</th><th>Email</th><th>Rôle</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= adminEscape($user['username']) ?></td>
                        <td><?= adminEscape($user['email']) ?></td>
                        <td><?= adminEscape($user['role']) ?></td>
                        <td>
                            <?php if ((int) $user['id_utilisateur'] === $adminId): ?>
                                Compte actif
                            <?php else: ?>
                                <form method="post" onsubmit="return confirm('Supprimer ce compte et toutes ses données ?');">
                                    <input type="hidden" name="csrf_token" value="<?= adminEscape($_SESSION['admin_csrf_token']) ?>">
                                    <input type="hidden" name="action" value="terminate_account">
                                    <input type="hidden" name="id_utilisateur" value="<?= (int) $user['id_utilisateur'] ?>">
                                    <button type="submit">Supprimer le compte</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <h2>Tous les quiz et réponses</h2>
    <?php if ($quizDetails === []): ?>
        <p>Aucun quiz.</p>
    <?php else: ?>
        <?php foreach ($quizDetails as $quizDetail): ?>
            <?php $quiz = $quizDetail['quiz']; ?>
            <section>
                <h3><?= adminEscape($quiz['titre']) ?></h3>
                <form method="post" onsubmit="return confirm('Supprimer ce quiz et toutes ses données associées ?');">
                    <input type="hidden" name="csrf_token" value="<?= adminEscape($_SESSION['admin_csrf_token']) ?>">
                    <input type="hidden" name="action" value="delete_quiz">
                    <input type="hidden" name="id_quizz" value="<?= (int) $quiz['id_quizz'] ?>">
                    <button type="submit">Supprimer le quiz</button>
                </form>
                <p>
                    Créé par <?= adminEscape($quiz['username']) ?> (<?= adminEscape($quiz['email']) ?>),
                    statut : <?= adminEscape($quiz['statut']) ?>,
                    créé le <?= adminEscape($quiz['date_creation']) ?>.
                </p>

                <h4>Questions et choix</h4>
                <?php if ($quizDetail['questions'] === []): ?>
                    <p>Aucune question.</p>
                <?php else: ?>
                    <?php foreach ($quizDetail['questions'] as $question): ?>
                        <h5><?= adminEscape($question['enonce']) ?></h5>
                        <?php if ($question['answers'] === []): ?>
                            <p>Aucun choix de réponse.</p>
                        <?php else: ?>
                            <ul>
                                <?php foreach ($question['answers'] as $answer): ?>
                                    <li>
                                        <?= adminEscape($answer['texte']) ?>
                                        <?= $answer['est_correcte'] ? '(correcte)' : '' ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>

                <h4>Tentatives et réponses des participants</h4>
                <?php if ($quizDetail['attempts'] === []): ?>
                    <p>Aucune tentative.</p>
                <?php else: ?>
                    <?php foreach ($quizDetail['attempts'] as $attempt): ?>
                        <h5><?= adminEscape($attempt['username']) ?> (<?= adminEscape($attempt['email']) ?>)</h5>
                        <p>
                            Score : <?= (int) $attempt['score'] ?> / <?= (int) $attempt['score_total'] ?>,
                            date : <?= adminEscape($attempt['date_passage']) ?>.
                        </p>
                        <?php $attemptAnswers = $selectedAnswers[(int) $attempt['id_tentative']] ?? []; ?>
                        <?php if ($attemptAnswers === []): ?>
                            <p>Aucune réponse sélectionnée enregistrée.</p>
                        <?php else: ?>
                            <ul>
                                <?php foreach ($attemptAnswers as $attemptAnswer): ?>
                                    <li>
                                        <?= adminEscape($attemptAnswer['enonce']) ?> :
                                        <?= adminEscape(implode(', ', $attemptAnswer['answers'])) ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>