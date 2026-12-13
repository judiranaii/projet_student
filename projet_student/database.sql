-- Base de données du projet Gestion Etudiant
-- ATTENTION : ce fichier supprime et recrée les tables (les anciennes données sont perdues)
CREATE DATABASE IF NOT EXISTS gestion_etudiants CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE gestion_etudiants;

DROP TABLE IF EXISTS etudiants;
DROP TABLE IF EXISTS parcours;
DROP TABLE IF EXISTS departements;
DROP TABLE IF EXISTS admin;

-- Administrateur
CREATE TABLE admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
);

-- Départements (prefixe = début des matricules)
CREATE TABLE departements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL UNIQUE,
    prefixe INT NOT NULL UNIQUE
);

-- Parcours : chaque parcours appartient à un département
-- (supprimer un département supprime aussi ses parcours)
CREATE TABLE parcours (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    departement_id INT NOT NULL,
    UNIQUE (departement_id, nom),
    FOREIGN KEY (departement_id) REFERENCES departements(id) ON DELETE CASCADE
);

-- Étudiants (deleted_at rempli = étudiant dans la corbeille)
CREATE TABLE etudiants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    matricule INT NOT NULL UNIQUE,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NULL,
    email VARCHAR(150) NULL UNIQUE,
    telephone VARCHAR(15) NULL,
    date_naissance DATE NOT NULL,
    lieu_naissance VARCHAR(100) NULL,
    sexe CHAR(1) NOT NULL,
    nationalite VARCHAR(50) NOT NULL,
    cin VARCHAR(12) NULL UNIQUE,
    departement_id INT NOT NULL,
    parcours_id INT NOT NULL,
    niveau VARCHAR(5) NOT NULL,
    adresse VARCHAR(200) NULL,
    ville VARCHAR(100) NULL,
    code_postal VARCHAR(10) NULL,
    contact_urgence VARCHAR(100) NULL,
    interets VARCHAR(255) NULL,
    newsletter TINYINT(1) NOT NULL DEFAULT 0,
    photo VARCHAR(255) NULL,
    deleted_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (departement_id) REFERENCES departements(id),
    FOREIGN KEY (parcours_id) REFERENCES parcours(id)
);

-- Départements de départ
INSERT INTO departements (nom, prefixe) VALUES
('Nurse', 10000),
('Gestion', 20000),
('Informatique', 30000),
('Droit', 40000),
('Communication', 70000);

-- Parcours de départ
INSERT INTO parcours (nom, departement_id) VALUES
('Infirmière générale', (SELECT id FROM departements WHERE nom = 'Nurse')),
('Sage-femme', (SELECT id FROM departements WHERE nom = 'Nurse')),
('Marketing', (SELECT id FROM departements WHERE nom = 'Gestion')),
('Finance', (SELECT id FROM departements WHERE nom = 'Gestion')),
('Génie logiciel', (SELECT id FROM departements WHERE nom = 'Informatique')),
('Réseaux et cybersécurité', (SELECT id FROM departements WHERE nom = 'Informatique')),
('Droit privé', (SELECT id FROM departements WHERE nom = 'Droit')),
('Droit public', (SELECT id FROM departements WHERE nom = 'Droit')),
('Journalisme', (SELECT id FROM departements WHERE nom = 'Communication'));

-- Administrateur : judiranaivoson@gmail.com / mot de passe : judi1234
INSERT INTO admin (name, email, password) VALUES
('Judi Ranaivoson', 'judiranaivoson@gmail.com', '$2y$12$n1EJAP1zYJEZspVkLqWU4eAOw/u5PXddNtkHIfqPwD9ArgMEgwSQC');
