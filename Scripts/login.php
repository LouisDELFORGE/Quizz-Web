<?php

require_once __DIR__ . '/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Méthode non autorisée');
}

$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

if ($email != '' && $password != '') {
    $stmt = $db->prepare('SELECT id_utilisateur,username,email,mot_de_passe FROM utilisateur WHERE email = :email');
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user && password_verify($password,$user['mot_de_passe'])){
        session_start();
        $_SESSION['id'] = $user['id_utilisateur'];
        $_SESSION['name'] = $user['username'];
        header("Location: ../../index.html");
        exit;
    }
echo "existe pas";
}
?>