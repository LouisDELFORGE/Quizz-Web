
PRAGMA foreign_keys = ON;

CREATE TABLE utilisateur (
    id_utilisateur INTEGER PRIMARY KEY AUTOINCREMENT,
    username VARCHAR(50) NOT NULL,
    email VARCHAR(50) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role VARCHAR(50)
);

CREATE TABLE quizz (
    id_quizz INTEGER PRIMARY KEY AUTOINCREMENT,
    statut VARCHAR(50) NOT NULL,
    titre VARCHAR(100) NOT NULL,
    date_creation DATETIME NOT NULL,
    id_utilisateur INTEGER NOT NULL,
    FOREIGN KEY (id_utilisateur)
        REFERENCES utilisateur(id_utilisateur)
);

CREATE TABLE question (
    id_question INTEGER PRIMARY KEY AUTOINCREMENT,
    enonce TEXT NOT NULL,
    id_quizz INTEGER NOT NULL,
    FOREIGN KEY (id_quizz)
        REFERENCES quizz(id_quizz)
);

CREATE TABLE reponse (
    id_reponse INTEGER PRIMARY KEY AUTOINCREMENT,
    texte VARCHAR(255) NOT NULL,
    est_correcte INTEGER NOT NULL,
    id_question INTEGER NOT NULL,
    FOREIGN KEY (id_question)
        REFERENCES question(id_question),
    CHECK (est_correcte IN (0, 1))
);

CREATE TABLE tentative (
    id_tentative INTEGER PRIMARY KEY AUTOINCREMENT,
    score INTEGER,
    date_passage DATETIME,
    id_quizz INTEGER NOT NULL,
    id_utilisateur INTEGER NOT NULL,
    FOREIGN KEY (id_quizz)
        REFERENCES quizz(id_quizz),
    FOREIGN KEY (id_utilisateur)
        REFERENCES utilisateur(id_utilisateur)
);

CREATE TABLE admin_quizz (
    id_utilisateur INTEGER,
    id_quizz INTEGER,
    PRIMARY KEY (id_utilisateur, id_quizz),
    FOREIGN KEY (id_utilisateur)
        REFERENCES utilisateur(id_utilisateur),
    FOREIGN KEY (id_quizz)
        REFERENCES quizz(id_quizz)
);