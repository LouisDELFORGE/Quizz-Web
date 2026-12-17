<?php
$db = new PDO('sqlite:' . dirname(__DIR__) . '/database.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');
$db->exec(
    "UPDATE utilisateur SET role = 'school'
         WHERE id_utilisateur IN (SELECT DISTINCT id_utilisateur FROM quizz)
             AND (role IS NULL OR role NOT IN ('entreprise', 'admin'))"
);
$quizColumns = $db->query('PRAGMA table_info(quizz)')->fetchAll(PDO::FETCH_COLUMN, 1);
if (!in_array('public_token', $quizColumns, true)) {
    $db->exec('ALTER TABLE quizz ADD COLUMN public_token TEXT');
}
$db->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_quizz_public_token ON quizz (public_token)');
$missingTokenIds = $db->query('SELECT id_quizz FROM quizz WHERE public_token IS NULL')->fetchAll(PDO::FETCH_COLUMN);
$tokenUpdate = $db->prepare('UPDATE quizz SET public_token = :token WHERE id_quizz = :id_quizz');
foreach ($missingTokenIds as $quizId) {
    $tokenUpdate->execute([
        'token' => bin2hex(random_bytes(32)),
        'id_quizz' => $quizId,
    ]);
}
$db->exec(
    "UPDATE quizz SET statut = 'pending'
     WHERE statut NOT IN ('pending', 'started', 'finished')"
);
$tentativeColumns = $db->query('PRAGMA table_info(tentative)')->fetchAll(PDO::FETCH_COLUMN, 1);
if (!in_array('score_total', $tentativeColumns, true)) {
    $db->exec('ALTER TABLE tentative ADD COLUMN score_total INTEGER NOT NULL DEFAULT 0');
}
$db->exec(
    'CREATE TABLE IF NOT EXISTS reponse_tentative (
        id_tentative INTEGER NOT NULL,
        id_question INTEGER NOT NULL,
        id_reponse INTEGER NOT NULL,
        PRIMARY KEY (id_tentative, id_question, id_reponse),
        FOREIGN KEY (id_tentative) REFERENCES tentative(id_tentative),
        FOREIGN KEY (id_question) REFERENCES question(id_question),
        FOREIGN KEY (id_reponse) REFERENCES reponse(id_reponse)
    )'
);
$db->exec(
    'CREATE TABLE IF NOT EXISTS participation_quizz (
        id_quizz INTEGER NOT NULL,
        id_utilisateur INTEGER NOT NULL,
        PRIMARY KEY (id_quizz, id_utilisateur),
        FOREIGN KEY (id_quizz) REFERENCES quizz(id_quizz),
        FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur)
    )'
);
$db->exec(
    'INSERT OR IGNORE INTO participation_quizz (id_quizz, id_utilisateur)
     SELECT DISTINCT id_quizz, id_utilisateur FROM tentative'
);
?>