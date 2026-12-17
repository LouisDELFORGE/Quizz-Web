<?php
if (!defined('QUIZZ_WEB_ENTRY')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../Scripts/database.php';
require_once __DIR__ . '/../Scripts/auth.php';

function createQuiz(PDO $db, int $userId, string $title): int
{
    $stmt = $db->prepare(
        'INSERT INTO quizz (statut, titre, date_creation, public_token, id_utilisateur)
         VALUES (:statut, :titre, :date_creation, :public_token, :id_utilisateur)'
    );
    $stmt->execute([
        'statut' => 'pending',
        'titre' => $title,
        'date_creation' => date('Y-m-d H:i:s'),
        'public_token' => bin2hex(random_bytes(32)),
        'id_utilisateur' => $userId,
    ]);

    return (int) $db->lastInsertId();
}

function changeQuizStatus(PDO $db, int $quizId, int $userId, string $action): void
{
    $fromStatus = $action === 'start_quizz' ? 'pending' : 'started';
    $toStatus = $action === 'start_quizz' ? 'started' : 'finished';

    if ($action === 'start_quizz') {
        $stmt = $db->prepare(
            'SELECT COUNT(*)
             FROM question q
             WHERE q.id_quizz = :id_quizz
               AND (
                   NOT EXISTS (SELECT 1 FROM reponse r WHERE r.id_question = q.id_question)
                   OR NOT EXISTS (
                       SELECT 1 FROM reponse r
                       WHERE r.id_question = q.id_question AND r.est_correcte = 1
                   )
               )'
        );
        $stmt->execute(['id_quizz' => $quizId]);
        $invalidQuestionCount = (int) $stmt->fetchColumn();

        $stmt = $db->prepare('SELECT COUNT(*) FROM question WHERE id_quizz = :id_quizz');
        $stmt->execute(['id_quizz' => $quizId]);
        if ((int) $stmt->fetchColumn() === 0 || $invalidQuestionCount > 0) {
            http_response_code(400);
            exit('pas de dquestions');
        }
    }

    $stmt = $db->prepare(
        'UPDATE quizz SET statut = :new_status
         WHERE id_quizz = :id_quizz
           AND id_utilisateur = :id_utilisateur
           AND statut = :old_status'
    );
    $stmt->execute([
        'new_status' => $toStatus,
        'id_quizz' => $quizId,
        'id_utilisateur' => $userId,
        'old_status' => $fromStatus,
    ]);
    if ($stmt->rowCount() !== 1) {
        http_response_code(409);
        exit('Le statut du quiz a changé. Recharge la page et réessaie.');
    }
}

function deleteQuiz(PDO $db, int $quizId, int $userId): void
{
    $stmt = $db->prepare(
        'SELECT statut FROM quizz
         WHERE id_quizz = :id_quizz AND id_utilisateur = :id_utilisateur'
    );
    $stmt->execute(['id_quizz' => $quizId, 'id_utilisateur' => $userId]);
    $status = $stmt->fetchColumn();
    if ($status !== 'pending' && $status !== 'finished') { // je suis vraiment oblige de check ca?
        http_response_code(409);
        exit('Seuls les quiz en attente peuvent être supprimés.');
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

        $stmt = $db->prepare(
            'DELETE FROM quizz WHERE id_quizz = :id_quizz AND id_utilisateur = :id_utilisateur'
        );
        $stmt->execute(['id_quizz' => $quizId, 'id_utilisateur' => $userId]);
        $db->commit();
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $exception;
    }
}

function updateQuizTitle(PDO $db, int $quizId, int $userId, string $title): void
{
    if ($title === '') {
        http_response_code(400);
        exit('Le titre du quiz est requis.');
    }

    $stmt = $db->prepare(
        'UPDATE quizz SET titre = :titre
         WHERE id_quizz = :id_quizz AND id_utilisateur = :id_utilisateur AND statut = :statut'
    );
    $stmt->execute([
        'titre' => $title,
        'id_quizz' => $quizId,
        'id_utilisateur' => $userId,
        'statut' => 'pending',
    ]);
    if ($stmt->rowCount() !== 1) {
        http_response_code(409);
        exit('Seuls les quiz en attente peuvent être modifiés.');
    }
}

function addQuestion(PDO $db, int $quizId, mixed $questionInput, mixed $answers, mixed $correct): void
{
    $stmt = $db->prepare('SELECT statut FROM quizz WHERE id_quizz = :id_quizz');
    $stmt->execute(['id_quizz' => $quizId]);
    if ($stmt->fetchColumn() !== 'pending') {
        http_response_code(409);
        exit('Seuls les quiz en attente peuvent être modifiés.');
    }

    if (!is_string($questionInput) || trim($questionInput) === ''
        || !is_array($answers) || count($answers) < 1 || count($answers) > 4
    ) {
        http_response_code(400);
        exit('Une question et une à quatre réponses sont requises.');
    }
    if (!is_array($correct) || $correct === []) {
        http_response_code(400);
        exit('Coche au moins une bonne réponse.');
    }

    $answers = array_values($answers);
    foreach ($answers as $answer) {
        if (!is_string($answer) || trim($answer) === '') {
            http_response_code(400);
            exit('Chaque réponse doit être renseignée.');
        }
    }
    foreach ($correct as $index) {
        if (!is_string($index) || !ctype_digit($index) || !array_key_exists((int) $index, $answers)) {
            http_response_code(400);
            exit('Sélection de bonne réponse invalide.');
        }
    }

    $db->beginTransaction();
    try {
        $stmt = $db->prepare('INSERT INTO question (enonce, id_quizz) VALUES (:enonce, :id_quizz)');
        $stmt->execute(['enonce' => trim($questionInput), 'id_quizz' => $quizId]);
        $questionId = (int) $db->lastInsertId();

        $stmt = $db->prepare(
            'INSERT INTO reponse (texte, est_correcte, id_question)
             VALUES (:texte, :est_correcte, :id_question)'
        );
        foreach ($answers as $index => $answer) {
            $stmt->execute([
                'texte' => trim($answer),
                'est_correcte' => in_array((string) $index, $correct, true) ? 1 : 0,
                'id_question' => $questionId,
            ]);
        }
        $db->commit();
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $exception;
    }
}

function fetchQuizQuestions(PDO $db, int $quizId): array
{
    $stmt = $db->prepare(
        'SELECT q.id_question, q.enonce, r.texte
         FROM question q
         LEFT JOIN reponse r ON r.id_question = q.id_question
         WHERE q.id_quizz = :id_quizz
         ORDER BY q.id_question, r.id_reponse'
    );
    $stmt->execute(['id_quizz' => $quizId]);

    $questions = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $questionId = (int) $row['id_question'];
        if (!isset($questions[$questionId])) {
            $questions[$questionId] = [
                'id_question' => $questionId,
                'enonce' => $row['enonce'],
                'reponses' => [],
            ];
        }
        if ($row['texte'] !== null) {
            $questions[$questionId]['reponses'][] = $row['texte'];
        }
    }

    return array_values($questions);
}

$userId = requireQuizCreatorUser($db);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_quizz') {
        $titre = trim((string) ($_POST['titre'] ?? ''));
        if ($titre === '') {
            http_response_code(400);
            exit('Le titre du quiz est requis.');
        }

        $quizId = createQuiz($db, $userId, $titre);
        header('Location: quizz.php?id_quizz=' . $quizId);
        exit;
    }

    if (in_array($action, ['start_quizz', 'stop_quizz'], true)) {
        $quizId = filter_var($_POST['id_quizz'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($quizId === false) {
            http_response_code(400);
            exit('Identifiant de quiz invalide.');
        }
        requireOwnedQuiz($db, $quizId, $userId);

        changeQuizStatus($db, $quizId, $userId, $action);

        header('Location: quizz.php');
        exit;
    }

    $quizId = filter_var($_POST['id_quizz'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($quizId === false) {
        http_response_code(400);
        exit('Identifiant de quiz invalide.');
    }
    requireOwnedQuiz($db, $quizId, $userId);

    if ($action === 'delete_quizz') {
        deleteQuiz($db, $quizId, $userId);
        header('Location: quizz.php');
        exit;
    }

    if ($action === 'update_title') {
        $titre = trim((string) ($_POST['titre'] ?? ''));
        updateQuizTitle($db, $quizId, $userId, $titre);
        header('Location: quizz.php?id_quizz=' . $quizId);
        exit;
    }

    if ($action !== 'add_question') {
        http_response_code(400);
        exit('Action invalide.');
    }

    $question = $_POST['question'] ?? null;
    $answers = $_POST['reponses'] ?? null;
    $correct = $_POST['bonnes'] ?? null;
    addQuestion($db, $quizId, $question, $answers, $correct);

    header('Location: quizz.php?id_quizz=' . $quizId);
    exit;
}

$stmt = $db->prepare('SELECT id_quizz, titre, statut, public_token FROM quizz WHERE id_utilisateur = :id_utilisateur ORDER BY id_quizz DESC');
$stmt->execute(['id_utilisateur' => $userId]);
$quizzes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$quizId = filter_var($_GET['id_quizz'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$quiz = null;
$questions = [];
if (isset($_GET['id_quizz'])) {
    if ($quizId === false) {
        http_response_code(400);
        exit('Identifiant de quiz invalide.');
    }
    $quiz = requireOwnedQuiz($db, $quizId, $userId);
    $questions = fetchQuizQuestions($db, $quizId);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vos quiz</title>
    <link rel="stylesheet" href="./assets/css/accueil.css">
</head>
<body>
<header>
    <ul>
        <li id="login"><a href="./login.html">CONNEXION</a></li>
        <li id="register"><a href="./register.html">CREER UN COMPTE</a></li>
        <li id="logout" hidden>
            <form class="site-logout-form" method="post" action="./Scripts/logout.php">
                <button class="site-logout-button" type="submit">Déconnexion</button>
            </form>
        </li>
        <a href="./index.php">
            <img src="assets/image/logo.png" alt="Logo">
        </a>
    </ul>
</header>
<main class="quiz-page">
<?php if ($quiz === null): ?>
    <h1>Vos quiz</h1>
    <form method="post" action="quizz.php" data-no-popup="true">
        <input type="hidden" name="action" value="create_quizz">
        <label for="titre">Titre du quiz</label>
        <input type="text" id="titre" name="titre" maxlength="100" required>
        <button type="submit">Créer un quiz</button>
    </form>

    <?php if ($quizzes === []): ?>
        <p>Vous n'avez pas encore créé de quiz.</p>
    <?php else: ?>
        <h2>Vos quiz existants</h2>
        <?php foreach ($quizzes as $ownedQuiz): ?>
            <p class="quiz-list-item">
                <strong><?= htmlspecialchars($ownedQuiz['titre'], ENT_QUOTES, 'UTF-8') ?></strong>
                <span class="quiz-status<?= $ownedQuiz['statut'] === 'pending' ? ' quiz-status-pending' : '' ?>">
                    Status: <?= htmlspecialchars($ownedQuiz['statut'], ENT_QUOTES, 'UTF-8') ?>
                </span>
                <?php if ($ownedQuiz['statut'] === 'pending'): ?>
                    <a class="quiz-button" href="quizz.php?id_quizz=<?= (int) $ownedQuiz['id_quizz'] ?>">Modifier</a>
                <?php endif; ?>
                <a class="quiz-button" href="resultats_quizz.php?id_quizz=<?= (int) $ownedQuiz['id_quizz'] ?>">Réponses</a>
                <?php if ($ownedQuiz['statut'] === 'pending' || $ownedQuiz['statut'] === 'finished'): ?>
                    <button type="submit" form="delete-quiz-<?= (int) $ownedQuiz['id_quizz'] ?>">Supprimer</button>
                <?php endif; ?>
                <?php if ($ownedQuiz['statut'] === 'pending'): ?>
                    <button type="submit" form="start-quiz-<?= (int) $ownedQuiz['id_quizz'] ?>">Commencer</button>
                <?php elseif ($ownedQuiz['statut'] === 'started'): ?>
                    <button type="submit" form="stop-quiz-<?= (int) $ownedQuiz['id_quizz'] ?>">Stop quiz</button>
                    <label class="share-link-label" for="share-link-<?= (int) $ownedQuiz['id_quizz'] ?>">Answer link</label>
                    <input class="share-link" id="share-link-<?= (int) $ownedQuiz['id_quizz'] ?>"
                           type="text" readonly
                           value="/prendre_quizz.php?token=<?= rawurlencode($ownedQuiz['public_token']) ?>">
                    <button type="button" class="copy-link-button"
                            data-link-input="share-link-<?= (int) $ownedQuiz['id_quizz'] ?>">Copy link</button>
                <?php endif; ?>
            </p>
            <form hidden id="delete-quiz-<?= (int) $ownedQuiz['id_quizz'] ?>" method="post" action="quizz.php" data-no-popup="true"
                  onsubmit="return confirm('Delete this quiz and all its answers?');">
                <input type="hidden" name="action" value="delete_quizz">
                <input type="hidden" name="id_quizz" value="<?= (int) $ownedQuiz['id_quizz'] ?>">
            </form>
            <?php if ($ownedQuiz['statut'] === 'pending'): ?>
                <form hidden id="start-quiz-<?= (int) $ownedQuiz['id_quizz'] ?>" method="post" action="quizz.php" data-no-popup="true">
                    <input type="hidden" name="action" value="start_quizz">
                    <input type="hidden" name="id_quizz" value="<?= (int) $ownedQuiz['id_quizz'] ?>">
                </form>
            <?php elseif ($ownedQuiz['statut'] === 'started'): ?>
                <form hidden id="stop-quiz-<?= (int) $ownedQuiz['id_quizz'] ?>" method="post" action="quizz.php" data-no-popup="true">
                    <input type="hidden" name="action" value="stop_quizz">
                    <input type="hidden" name="id_quizz" value="<?= (int) $ownedQuiz['id_quizz'] ?>">
                </form>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>
<?php else: ?>
    <h1 class="quiz-title"><?= htmlspecialchars($quiz['titre'], ENT_QUOTES, 'UTF-8') ?></h1>
    <p><a href="quizz.php">Retour à vos quiz</a></p>

    <?php if ($quiz['statut'] === 'pending'): ?>
        <form method="post" action="quizz.php" data-no-popup="true">
            <input type="hidden" name="action" value="update_title">
            <input type="hidden" name="id_quizz" value="<?= (int) $quizId ?>">
            <label for="titre">Modifier le titre</label>
            <input type="text" id="titre" name="titre" maxlength="100"
                   value="<?= htmlspecialchars($quiz['titre'], ENT_QUOTES, 'UTF-8') ?>" required>
            <button type="submit">Enregistrer le titre</button>
        </form>

        <form method="get" action="créer_question.php">
            <input type="hidden" name="id_quizz" value="<?= (int) $quizId ?>">
            <button type="submit">Ajouter une question</button>
        </form>
    <?php else: ?>
        <p>Ce quiz ne peut plus être modifié.</p>
    <?php endif; ?>

    <?php if ($questions === []): ?>
        <p>Aucune question pour le moment.</p>
    <?php else: ?>
        <?php foreach ($questions as $question): ?>
            <section>
                <h2><?= htmlspecialchars($question['enonce'], ENT_QUOTES, 'UTF-8') ?></h2>
                <?php $answers = $question['reponses']; ?>
                <?php if ($answers !== []): ?>
                    <ul>
                        <?php foreach ($answers as $answer): ?>
                            <li><?= htmlspecialchars($answer, ENT_QUOTES, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <?php if ($quiz['statut'] === 'pending'): ?>
                    <form action="supprimer.php" method="post" data-no-popup="true" onsubmit="return confirm('Supprimer cette question ?');">
                        <input type="hidden" name="id_question" value="<?= (int) $question['id_question'] ?>">
                        <button type="submit">Supprimer</button>
                    </form>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
<?php endif; ?>
</main>
<script>
document.querySelectorAll('.copy-link-button').forEach(function (button) {
    button.addEventListener('click', function () {
        var input = document.getElementById(button.dataset.linkInput);
        var link = window.location.origin + input.value;

        navigator.clipboard.writeText(link).then(function () {
            button.textContent = 'Copied';
            setTimeout(function () { button.textContent = 'Copy link'; }, 1500);
        }).catch(function () {
            input.value = link;
            input.focus();
            input.select();
        });
    });
});
</script>
<script src="./assets/js/checklogin.js" defer></script>
</body>
</html>
