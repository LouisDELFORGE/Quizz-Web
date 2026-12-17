<?php
require_once __DIR__ . '/Scripts/database.php';
require_once __DIR__ . '/Scripts/auth.php';

$userId = requireQuizCreatorUser($db);
$quizId = filter_var($_GET['id_quizz'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($quizId === false) {
    http_response_code(400);
    exit('Identifiant de quiz invalide.');
}
requireOwnedQuiz($db, $quizId, $userId);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="./assets/css/création_quizz.css" />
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
<main class="question-page">
<h1>Créer votre question</h1>
<p><a href="quizz.php?id_quizz=<?= (int) $quizId ?>">Retour au quiz</a></p>
<form method="post" action="quizz.php">
    <input type="hidden" name="action" value="add_question">
    <input type="hidden" name="id_quizz" value="<?= (int) $quizId ?>">
    <label for="question">votre question</label>
    <input
        type="text"
        id="question"
        name="question"
        maxlength="50"
        required
    >

    <label for="nombre_reponses">Nombre de reponses</label>
    <select id="nombre_reponses" name="nombre_reponses" required>
        <option value="">-- Choisissez le nombre de reponses --</option>
        <option value="1">1</option>
        <option value="2">2</option>
        <option value="3">3</option>
        <option value="4">4</option>
    </select>

    <div id="champs_reponses"></div>
    <button type="submit">Créer la question</button>
</form>
</main>

<script>
    const selectNombre = document.getElementById("nombre_reponses");
    const champsReponses = document.getElementById("champs_reponses");

    selectNombre.addEventListener("change", function () {
        const nombre = Number(this.value);
        champsReponses.innerHTML = "";

        for (let i = 1; i <= nombre; i++) {
            const bloc = document.createElement("div");

            const label = document.createElement("label");
            label.htmlFor = "reponse_" + i;
            label.textContent = "Reponse " + i;

            const input = document.createElement("input");
            input.type = "text";
            input.id = "reponse_" + i;
            input.name = "reponses[]";
            input.maxLength = 100;
            input.required = true;

            // Case à cocher "bonne réponse"
            const checkbox = document.createElement("input");
            checkbox.type = "checkbox";
            checkbox.id = "bonne_" + i;
            checkbox.name = "bonnes[]";
            checkbox.value = i - 1; // index de la réponse (0, 1, 2...)

            const labelCheck = document.createElement("label");
            labelCheck.htmlFor = "bonne_" + i;
            labelCheck.textContent = " Bonne réponse";

            bloc.append(label, input, checkbox, labelCheck);
            champsReponses.append(bloc);
        }
    });
</script>
<script src="./Scripts/checklogin.js"></script>

</body>
</html>