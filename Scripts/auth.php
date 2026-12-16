<?php

function requireAuthenticatedUser(): int
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $userId = filter_var(
        $_SESSION['id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($userId === false) {
        $returnTo = $_SERVER['REQUEST_URI'] ?? '/quizz.php';
        header('Location: /login.html?redirect=' . rawurlencode($returnTo));
        exit;
    }

    return $userId;
}

function requireOwnedQuiz(PDO $db, int $quizId, int $userId): array
{
    $stmt = $db->prepare(
        'SELECT id_quizz, titre
         FROM quizz
         WHERE id_quizz = :id_quizz AND id_utilisateur = :id_utilisateur'
    );
    $stmt->execute([
        'id_quizz' => $quizId,
        'id_utilisateur' => $userId,
    ]);

    $quiz = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($quiz === false) {
        http_response_code(404);
        exit('Quiz introuvable.');
    }

    return $quiz;
}
