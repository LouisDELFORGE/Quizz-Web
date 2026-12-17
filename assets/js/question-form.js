const answerCount = document.getElementById("nombre_reponses");
const answerFields = document.getElementById("champs_reponses");

answerCount.addEventListener("change", function () {
    const count = Number(this.value);
    answerFields.replaceChildren();

    for (let index = 0; index < count; index++) {
        const number = index + 1;
        const block = document.createElement("div");

        const answerLabel = document.createElement("label");
        answerLabel.htmlFor = `reponse_${number}`;
        answerLabel.textContent = `Reponse ${number}`;

        const answerInput = document.createElement("input");
        answerInput.type = "text";
        answerInput.id = `reponse_${number}`;
        answerInput.name = "reponses[]";
        answerInput.maxLength = 100;
        answerInput.required = true;

        const correctCheckbox = document.createElement("input");
        correctCheckbox.type = "checkbox";
        correctCheckbox.id = `bonne_${number}`;
        correctCheckbox.name = "bonnes[]";
        correctCheckbox.value = index;

        const correctLabel = document.createElement("label");
        correctLabel.htmlFor = `bonne_${number}`;
        correctLabel.textContent = " Bonne réponse";

        block.append(answerLabel, answerInput, correctCheckbox, correctLabel);
        answerFields.append(block);
    }
});
