<?php

require_once __DIR__ . '/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Méthode non autorisée');
}

$nom = trim($_POST['nom'] ?? '');
$prenom = trim($_POST['prenom'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$role = $_POST['role'] ?? '';

if ($nom === '' || $prenom === '' || $email === '' || $password === '') {
    http_response_code(400);
    exit('Tous les champs sont requis.');
}

if (!in_array($role, ['user', 'school', 'entreprise'], true)) {
    http_response_code(400);
    exit('Type de compte invalide.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    exit('Adresse mail invalide.');
}

if (strlen($password) < 8) {
    http_response_code(400);
    exit('Le mot de passe doit contenir au moins 8 caractères.');
}

$sql = 'INSERT INTO utilisateur
        (username, email, mot_de_passe, role)
        VALUES (:username, :email, :password, :role)';

try {
    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':username' => $prenom . ' ' . $nom,
        ':email' => $email,
        ':password' => password_hash($password, PASSWORD_DEFAULT),
        ':role' => $role
    ]);
} catch (PDOException $exception) {
    if ((int) $exception->getCode() === 23000) {
        http_response_code(409);
        exit('Cette adresse mail est déjà utilisée.');
    }

    http_response_code(500);
    exit('Impossible de créer le compte.');
}

header('Location: ../login.html');
exit;
?>