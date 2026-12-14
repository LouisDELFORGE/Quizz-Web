
<?php
$question = $_POST["question"] ?? "";
$reponses = $_POST["reponses"] ?? [];
if (!is_array($reponses)) {
    $reponses = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>création quizz</title>
</head>
<body>
    <h1>Votre Quizz</h1>
    <form method="get" action="créer_question.php">
        <button type="submit" class="add_question">Ajoutez une question</button>
    </form>

    <?php if ($question === ""): ?>
        <p>Aucune question pour le moment.</p>
    <?php else: ?>
        <h2><?= htmlspecialchars($question, ENT_QUOTES, "UTF-8") ?></h2>
        <?php if ($reponses !== []): ?>
            <ul>
                <?php foreach ($reponses as $reponse): ?>
                    <li><?= htmlspecialchars($reponse, ENT_QUOTES, "UTF-8") ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    <?php endif; ?>
</body>
</html>