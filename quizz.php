
<?php
require_once __DIR__ . '/Scripts/database.php';

$questions = $db->query(
    'SELECT id_question, enonce FROM question ORDER BY id_question'
)->fetchAll(PDO::FETCH_ASSOC);

$questionEnvoyee = $_POST['question'] ?? '';
$reponsesEnvoyees = $_POST['reponses'] ?? [];
if (!is_array($reponsesEnvoyees)) {
    $reponsesEnvoyees = [];
}
$aUneQuestionEnvoyee = is_string($questionEnvoyee) && trim($questionEnvoyee) !== '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Votre quizz</title>
</head>
<body>
    <h1>Votre Quizz</h1>
    <form method="get" action="créer_question.php">
        <button type="submit" class="add_question">Ajoutez une question</button>
    </form>
    <?php if ($aUneQuestionEnvoyee): ?>
        <h2><?= htmlspecialchars($questionEnvoyee, ENT_QUOTES, 'UTF-8') ?></h2>
        <?php if ($reponsesEnvoyees !== []): ?>
            <ul>
                <?php foreach ($reponsesEnvoyees as $reponseEnvoyee): ?>
                    <?php if (is_string($reponseEnvoyee)): ?>
                        <li><?= htmlspecialchars($reponseEnvoyee, ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    <?php endif; ?>
    <?php if ($questions === [] && !$aUneQuestionEnvoyee): ?>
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
    <?php endif; ?>
</body>
</html>