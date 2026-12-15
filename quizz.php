
<?php
require_once __DIR__ . '/Scripts/database.php';
session_start();

$idQuizz = $db->query('SELECT id_quizz FROM quizz ORDER BY id_quizz LIMIT 1')->fetchColumn();
if ($idQuizz === false) {
    $idUtilisateur = $db->query(
        'SELECT id_utilisateur FROM utilisateur ORDER BY id_utilisateur LIMIT 1'
    )->fetchColumn();

    if ($idUtilisateur !== false) {
        $stmt = $db->prepare(
            'INSERT INTO quizz (statut, titre, date_creation, id_utilisateur)
             VALUES (:statut, :titre, :date_creation, :id_utilisateur)'
        );
        $stmt->execute([
            'statut' => 'actif',
            'titre' => 'Mon quiz',
            'date_creation' => date('Y-m-d H:i:s'),
            'id_utilisateur' => $idUtilisateur,
        ]);
        $idQuizz = (int) $db->lastInsertId();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $questionEnvoyee = $_POST['question'] ?? null;
    $reponsesEnvoyees = $_POST['reponses'] ?? null;
    $bonnesReponses = $_POST['bonnes'] ?? null;

    if (!is_string($questionEnvoyee) || trim($questionEnvoyee) === '') {
        http_response_code(400);
        exit('La question est requise.');
    }

    if (!is_array($reponsesEnvoyees) || count($reponsesEnvoyees) < 1 || count($reponsesEnvoyees) > 4) {
        http_response_code(400);
        exit('Entre une et quatre réponses sont requises.');
    }

    if (!is_array($bonnesReponses) || $bonnesReponses === []) {
        http_response_code(400);
        exit('Coche au moins une bonne réponse.');
    }

    $reponsesEnvoyees = array_values($reponsesEnvoyees);
    foreach ($reponsesEnvoyees as $index => $reponse) {
        if (!is_string($reponse) || trim($reponse) === '') {
            http_response_code(400);
            exit('Chaque réponse doit être renseignée.');
        }
        $reponsesEnvoyees[$index] = trim($reponse);
    }

    foreach ($bonnesReponses as $bonneReponse) {
        if (
            !is_string($bonneReponse)
            || !ctype_digit($bonneReponse)
            || !array_key_exists((int) $bonneReponse, $reponsesEnvoyees)
        ) {
            http_response_code(400);
            exit('Sélection de bonne réponse invalide.');
        }
    }

    if ($idQuizz === false) {
        http_response_code(400);
        exit('Aucun quiz n’existe dans la base de données.');
    }

    $db->beginTransaction();
    try {
        $stmt = $db->prepare(
            'INSERT INTO question (enonce, id_quizz) VALUES (:enonce, :id_quizz)'
        );
        $stmt->execute([
            'enonce' => trim($questionEnvoyee),
            'id_quizz' => $idQuizz,
        ]);
        $idQuestion = (int) $db->lastInsertId();

        $stmtReponse = $db->prepare(
            'INSERT INTO reponse (texte, est_correcte, id_question)
             VALUES (:texte, :est_correcte, :id_question)'
        );

        foreach ($reponsesEnvoyees as $index => $texte) {
            $stmtReponse->execute([
                'texte' => $texte,
                'est_correcte' => in_array((string) $index, $bonnesReponses, true) ? 1 : 0,
                'id_question' => $idQuestion,
            ]);
        }

        $db->commit();
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $exception;
    }

    header('Location: quizz.php');
    exit;
}

$questions = [];
if ($idQuizz !== false) {
    $stmt = $db->prepare(
        'SELECT id_question, enonce FROM question WHERE id_quizz = :id_quizz ORDER BY id_question'
    );
    $stmt->execute(['id_quizz' => $idQuizz]);
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
$questionsSession = $_SESSION['questions'] ?? [];
if (!is_array($questionsSession)) {
    $questionsSession = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Votre quizz</title>
    <link rel="stylesheet" href="./assets/css/quizz.css" />
</head>
<body>
    <h1>Votre Quizz</h1>
    <?php if ($idQuizz !== false): ?>
        <form method="get" action="créer_question.php">
            <button type="submit" class="add_question">Ajoutez une question</button>
        </form>
    <?php else: ?>
        <p>Aucun compte n’existe. <a href="register.html">Crée un compte</a> pour initialiser le quiz.</p>
    <?php endif; ?>
    <?php if ($questions === [] && $questionsSession === []): ?>
        <p>Aucune question pour le moment.</p>
    <?php else: ?>
        <?php foreach ($questions as $question): ?>
            <section>
                <h2><?= htmlspecialchars($question['enonce'], ENT_QUOTES, 'UTF-8') ?></h2>
                <?php
                $stmt = $db->prepare(
                    'SELECT texte FROM reponse WHERE id_question = :id_question ORDER BY id_reponse'
                );
                $stmt->execute(['id_question' => $question['id_question']]);
                $reponses = $stmt->fetchAll(PDO::FETCH_COLUMN);
                ?>
                <?php if ($reponses !== []): ?>
                    <ul>
                        <?php foreach ($reponses as $reponse): ?>
                            <li><?= htmlspecialchars($reponse, ENT_QUOTES, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <form action="supprimer.php" method="post" onsubmit="return confirm('Supprimer cette question ?');">
                    <input type="hidden" name="id_question" value="<?= (int) $question['id_question'] ?>">
                    <button type="submit">Supprimer</button>
                </form>
            </section>
        <?php endforeach; ?>
        <?php foreach ($questionsSession as $idQuestionSession => $questionSession): ?>
            <?php if (!is_array($questionSession) || !is_string($questionSession['enonce'] ?? null) || !is_array($questionSession['reponses'] ?? null)) {
                continue;
            } ?>
            <section>
                <h2><?= htmlspecialchars($questionSession['enonce'], ENT_QUOTES, 'UTF-8') ?></h2>
                <?php if ($questionSession['reponses'] !== []): ?>
                    <ul>
                        <?php foreach ($questionSession['reponses'] as $reponseSession): ?>
                            <?php if (is_string($reponseSession)): ?>
                                <li><?= htmlspecialchars($reponseSession, ENT_QUOTES, 'UTF-8') ?></li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <form action="supprimer.php" method="post" onsubmit="return confirm('Supprimer cette question ?');">
                    <input type="hidden" name="id_question_session" value="<?= htmlspecialchars((string) $idQuestionSession, ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit">Supprimer</button>
                </form>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
<style> 
body { 
    
}

</style>
</html>