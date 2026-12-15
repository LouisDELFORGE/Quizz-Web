<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
<h1>Créer votre question</h1>
<p><a href="quizz.php">Retour au quizz </a></p>
<form method="post" action="quizz.php">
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
</section>

<script>
    const selectNombre = document.getElementById("nombre_reponses");
    const champsReponses = document.getElementById("champs_reponses");

    selectNombre.addEventListener("change", function () {
        const nombre = Number(this.value);
        champsReponses.innerHTML = ""; 

        for (let i = 1; i <= nombre; i++) {
            const label = document.createElement("label");
            label.htmlFor = "reponse_" + i;
            label.textContent = "Reponse " + i;

            const input = document.createElement("input");
            input.type = "text";
            input.id = "reponse_" + i;
            input.name = "reponses[]";
            input.maxLength = 100;
            input.required = true;

            champsReponses.append(label, input);
        }
    });
</script>

</body>
</html>