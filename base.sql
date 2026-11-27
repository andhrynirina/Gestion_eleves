CREATE DATABASE IF NOT EXISTS ecole CHARACTER SET utf8mb4;
USE ecole;

CREATE TABLE IF NOT EXISTS classes (
    id_classe INT AUTO_INCREMENT PRIMARY KEY,
    nom_classe VARCHAR(60) NOT NULL,
    ordre INT NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS eleves (
    id_eleve INT AUTO_INCREMENT PRIMARY KEY,
    matricule VARCHAR(30) NOT NULL UNIQUE,
    nom VARCHAR(80) NOT NULL,
    prenom VARCHAR(80) NOT NULL,
    date_naissance DATE NULL,
    nom_pere VARCHAR(100) NULL,
    profession_pere VARCHAR(100) NULL,
    nom_mere VARCHAR(100) NULL,
    profession_mere VARCHAR(100) NULL,
    adresse VARCHAR(255) NULL,
    contact_parent VARCHAR(80) NULL,
    id_classe INT NULL,
    ecolage_total DECIMAL(12,2) NOT NULL DEFAULT 0,
    decision_fin_annee ENUM('en_attente','passe','redouble') NOT NULL DEFAULT 'en_attente',
    appreciation VARCHAR(255) NULL,
    FOREIGN KEY (id_classe) REFERENCES classes(id_classe) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS incidents (
    id_incident INT AUTO_INCREMENT PRIMARY KEY,
    id_eleve INT NOT NULL,
    type_incident ENUM('penalisation','avertissement','retard','absence') NOT NULL,
    motif VARCHAR(255) NOT NULL,
    date_incident DATE NOT NULL,
    FOREIGN KEY (id_eleve) REFERENCES eleves(id_eleve) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS paiements (
    id_paiement INT AUTO_INCREMENT PRIMARY KEY,
    id_eleve INT NOT NULL,
    mois CHAR(7) NOT NULL,
    montant DECIMAL(12,2) NOT NULL,
    date_paiement DATE NOT NULL,
    FOREIGN KEY (id_eleve) REFERENCES eleves(id_eleve) ON DELETE CASCADE
);

INSERT INTO classes (nom_classe, ordre) VALUES
    ('12ème', 1),
    ('11ème', 2),
    ('10ème', 3),
    ('9ème', 4),
    ('8ème', 5),
    ('7ème', 6),
    ('6ème', 7),
    ('5ème', 8),
    ('4ème', 9),
    ('3ème', 10),
    ('2ème', 11),
    ('1ère', 12),
    ('Terminale A', 13),
    ('Terminale C', 14),
    ('Terminale D', 15);
