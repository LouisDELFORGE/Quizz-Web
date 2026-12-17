<?php
require_once __DIR__ . '/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$userId = filter_var(
    $_SESSION['id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($userId === false) {
    echo json_encode(null);
    exit;
}

$stmt = $db->prepare('SELECT role FROM utilisateur WHERE id_utilisateur = :id_utilisateur');
$stmt->execute(['id_utilisateur' => $userId]);
$role = $stmt->fetchColumn();

echo json_encode($role === false ? null : $role);
?>