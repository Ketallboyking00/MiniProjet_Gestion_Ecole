-- =====================================================================
--  MINI-PROJET : Application de gestion d'une école (Sujet 2)
--  Base de données relationnelle, SQL et Structures de données
--  CDP IT 3 - Année académique 2026-2027
--  Réalisé par : AMAOU-TALLE Kevin & LARE George
--  SGBD : MySQL 8 / MariaDB 10.4 - Moteur : InnoDB - Encodage : utf8mb4
-- =====================================================================
--  Ce script crée la base complète : tables, contraintes d'intégrité,
--  index, vue, référentiel des niveaux, comptes de l'application et
--  données de démonstration (établissement préconfiguré).
--  ATTENTION : il supprime la base existante avant de la recréer.
--  Sans la partie 4, l'application propose l'assistant de préconfiguration.
-- =====================================================================

DROP DATABASE IF EXISTS gestion_ecole;
CREATE DATABASE gestion_ecole
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE gestion_ecole;

SET NAMES utf8mb4;

-- =====================================================================
-- 1. TABLES
-- =====================================================================

-- 1.1 NIVEAU : référentiel des niveaux d'études (primaire, collège, lycée, université)
CREATE TABLE niveau (
    id_niveau INT AUTO_INCREMENT PRIMARY KEY,
    code      VARCHAR(10) NOT NULL UNIQUE,
    libelle   VARCHAR(40) NOT NULL,
    cycle     ENUM('primaire','college','lycee','universite') NOT NULL,
    ordre     TINYINT     NOT NULL,
    CONSTRAINT chk_niveau_ordre CHECK (ordre BETWEEN 1 AND 20),
    INDEX idx_niveau_cycle (cycle)
) ENGINE=InnoDB;

-- 1.2 ETABLISSEMENT : paramétrage de l'établissement (une seule ligne, id = 1)
--     Absente tant que l'administrateur n'a pas lancé l'assistant de préconfiguration.
CREATE TABLE etablissement (
    id_etablissement   TINYINT      NOT NULL PRIMARY KEY,
    nom                VARCHAR(100) NOT NULL,
    type_etablissement ENUM('primaire','college','lycee','secondaire','universite') NOT NULL,
    annee_scolaire     VARCHAR(9)   NOT NULL,
    bareme             TINYINT      NOT NULL DEFAULT 20,
    date_configuration DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_etablissement_ligne  CHECK (id_etablissement = 1),
    CONSTRAINT chk_etablissement_bareme CHECK (bareme IN (10, 20))
) ENGINE=InnoDB;

-- 1.3 ENSEIGNANT : les professeurs de l'établissement
CREATE TABLE enseignant (
    id_enseignant  INT AUTO_INCREMENT PRIMARY KEY,
    matricule      VARCHAR(20) NOT NULL UNIQUE,
    nom            VARCHAR(50) NOT NULL,
    prenom         VARCHAR(50) NOT NULL,
    telephone      VARCHAR(20) NOT NULL,
    specialite     VARCHAR(60) NOT NULL,
    date_embauche  DATE        NOT NULL
) ENGINE=InnoDB;

-- 1.4 CLASSE : les classes de l'année scolaire et leur professeur titulaire
CREATE TABLE classe (
    id_classe      INT AUTO_INCREMENT PRIMARY KEY,
    code           VARCHAR(10) NOT NULL UNIQUE,
    libelle        VARCHAR(60) NOT NULL,
    id_niveau      INT         NOT NULL,
    annee_scolaire VARCHAR(9)  NOT NULL,
    capacite       SMALLINT    NOT NULL,
    id_enseignant  INT         NULL DEFAULT NULL,
    CONSTRAINT chk_classe_capacite CHECK (capacite BETWEEN 1 AND 60),
    CONSTRAINT fk_classe_niveau FOREIGN KEY (id_niveau)
        REFERENCES niveau(id_niveau) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_classe_enseignant FOREIGN KEY (id_enseignant)
        REFERENCES enseignant(id_enseignant) ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_classe_niveau (id_niveau)
) ENGINE=InnoDB;

-- 1.5 ELEVE : les élèves inscrits, rattachés à une classe
CREATE TABLE eleve (
    id_eleve         INT AUTO_INCREMENT PRIMARY KEY,
    matricule        VARCHAR(20) NOT NULL UNIQUE,
    nom              VARCHAR(50) NOT NULL,
    prenom           VARCHAR(50) NOT NULL,
    date_naissance   DATE        NOT NULL,
    sexe             ENUM('M','F') NOT NULL,
    telephone        VARCHAR(20) NOT NULL,
    date_inscription DATE        NOT NULL,
    id_classe        INT         NOT NULL,
    CONSTRAINT fk_eleve_classe FOREIGN KEY (id_classe)
        REFERENCES classe(id_classe) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_eleve_dates CHECK (date_naissance < date_inscription),
    INDEX idx_eleve_classe (id_classe),
    INDEX idx_eleve_nom (nom)
) ENGINE=InnoDB;

-- 1.6 MATIERE : les matières (ou UE à l'université) enseignées et leur coefficient
CREATE TABLE matiere (
    id_matiere  INT AUTO_INCREMENT PRIMARY KEY,
    code        VARCHAR(10) NOT NULL UNIQUE,
    libelle     VARCHAR(60) NOT NULL,
    coefficient TINYINT     NOT NULL,
    CONSTRAINT chk_matiere_coefficient CHECK (coefficient BETWEEN 1 AND 10)
) ENGINE=InnoDB;

-- 1.7 ENSEIGNER : association [n,n] entre ENSEIGNANT et MATIERE (règle 3 du MLD)
CREATE TABLE enseigner (
    id_enseignant INT NOT NULL,
    id_matiere    INT NOT NULL,
    PRIMARY KEY (id_enseignant, id_matiere),
    CONSTRAINT fk_enseigner_enseignant FOREIGN KEY (id_enseignant)
        REFERENCES enseignant(id_enseignant) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_enseigner_matiere FOREIGN KEY (id_matiere)
        REFERENCES matiere(id_matiere) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- 1.8 NOTE : les évaluations notées (0 à 20, barème de l'établissement) d'un élève dans une matière
CREATE TABLE note (
    id_note         INT AUTO_INCREMENT PRIMARY KEY,
    type_evaluation ENUM('interrogation','devoir','examen') NOT NULL DEFAULT 'devoir',
    valeur          DECIMAL(4,2) NOT NULL,
    date_evaluation DATE NOT NULL,
    id_eleve        INT  NOT NULL,
    id_matiere      INT  NOT NULL,
    CONSTRAINT fk_note_eleve FOREIGN KEY (id_eleve)
        REFERENCES eleve(id_eleve) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_note_matiere FOREIGN KEY (id_matiere)
        REFERENCES matiere(id_matiere) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_note_valeur CHECK (valeur >= 0 AND valeur <= 20),
    INDEX idx_note_eleve (id_eleve),
    INDEX idx_note_matiere (id_matiere),
    INDEX idx_note_date (date_evaluation)
) ENGINE=InnoDB;

-- 1.9 PAIEMENT : les frais payés par un élève
CREATE TABLE paiement (
    id_paiement   INT AUTO_INCREMENT PRIMARY KEY,
    type_frais    ENUM('inscription','scolarite','cantine','transport','autre') NOT NULL DEFAULT 'scolarite',
    montant       DECIMAL(10,2) NOT NULL,
    date_paiement DATE NOT NULL,
    id_eleve      INT  NOT NULL,
    CONSTRAINT fk_paiement_eleve FOREIGN KEY (id_eleve)
        REFERENCES eleve(id_eleve) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_paiement_montant CHECK (montant > 0),
    INDEX idx_paiement_eleve (id_eleve),
    INDEX idx_paiement_date (date_paiement)
) ENGINE=InnoDB;

-- 1.10 UTILISATEUR : table technique pour l'authentification de l'application
--     (hors domaine du MCD ; les mots de passe sont hachés avec password_hash)
CREATE TABLE utilisateur (
    id_utilisateur INT AUTO_INCREMENT PRIMARY KEY,
    nom_complet    VARCHAR(100) NOT NULL,
    login          VARCHAR(50)  NOT NULL UNIQUE,
    mot_de_passe   VARCHAR(255) NOT NULL,
    role           ENUM('admin','agent') NOT NULL DEFAULT 'agent',
    date_creation  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================================
-- 2. VUE : moyennes générales des élèves (pondérées par les coefficients)
-- =====================================================================
CREATE OR REPLACE VIEW v_moyennes_eleves AS
SELECT e.id_eleve,
       e.matricule,
       e.nom,
       e.prenom,
       c.id_classe,
       c.libelle AS classe,
       COUNT(n.id_note) AS nb_notes,
       ROUND(SUM(n.valeur * m.coefficient) / NULLIF(SUM(m.coefficient), 0), 2) AS moyenne_generale
FROM eleve e
JOIN classe c       ON c.id_classe = e.id_classe
LEFT JOIN note n    ON n.id_eleve = e.id_eleve
LEFT JOIN matiere m ON m.id_matiere = n.id_matiere
GROUP BY e.id_eleve, e.matricule, e.nom, e.prenom, c.id_classe, c.libelle;

-- =====================================================================
-- 3. RÉFÉRENTIEL ET COMPTES DE L'APPLICATION
-- =====================================================================

-- 3.1 Niveaux d'études (référentiel commun aux quatre cycles)
INSERT INTO niveau (id_niveau, code, libelle, cycle, ordre) VALUES
(1,  'CP1',  'CP1',       'primaire',    1),
(2,  'CP2',  'CP2',       'primaire',    2),
(3,  'CE1',  'CE1',       'primaire',    3),
(4,  'CE2',  'CE2',       'primaire',    4),
(5,  'CM1',  'CM1',       'primaire',    5),
(6,  'CM2',  'CM2',       'primaire',    6),
(7,  '6E',   '6ème',      'college',     7),
(8,  '5E',   '5ème',      'college',     8),
(9,  '4E',   '4ème',      'college',     9),
(10, '3E',   '3ème',      'college',    10),
(11, '2ND',  '2nde',      'lycee',      11),
(12, '1ERE', '1ère',      'lycee',      12),
(13, 'TLE',  'Terminale', 'lycee',      13),
(14, 'L1',   'Licence 1', 'universite', 14),
(15, 'L2',   'Licence 2', 'universite', 15),
(16, 'L3',   'Licence 3', 'universite', 16),
(17, 'M1',   'Master 1',  'universite', 17),
(18, 'M2',   'Master 2',  'universite', 18);

-- 3.2 Comptes de l'application (mots de passe hachés avec password_hash)
--     admin / admin123  (administrateur : tous les droits)
--     agent / agent123  (agent de scolarité : élèves, notes et paiements)
INSERT INTO utilisateur (id_utilisateur, nom_complet, login, mot_de_passe, role) VALUES
(1, 'Kevin AMAOU-TALLE', 'admin', '$2y$10$oedeij2ieH2lyjH3HMB4IuD6UoQE8I5MZ8il.c88Y.HXimjOQEiWq', 'admin'),
(2, 'George LARE',       'agent', '$2y$10$07QGnCPt6ouRymw.VsUPUutWiUf16L30sELVawEADKQxqvB..MqXy', 'agent');

-- =====================================================================
-- 4. DONNÉES DE DÉMONSTRATION
--    (établissement préconfiguré : collège & lycée, année 2026-2027,
--     situation cohérente au 15 décembre 2026)
--    Sans cette partie, l'administrateur lance l'assistant de préconfiguration.
-- =====================================================================

-- 4.1 Établissement (préconfiguration : type « secondaire » = collège & lycée)
INSERT INTO etablissement
(id_etablissement, nom, type_etablissement, annee_scolaire, bareme, date_configuration) VALUES
(1, 'Complexe scolaire Les Palmiers', 'secondaire', '2026-2027', 20, '2026-09-01 08:00:00');

-- 4.2 Enseignants
INSERT INTO enseignant
(id_enseignant, matricule, nom, prenom, telephone, specialite, date_embauche) VALUES
(1, 'ENS-001', 'KOFFI', 'Mensah', '90 11 22 33', 'Mathématiques', '2019-09-02'),
(2, 'ENS-002', 'AYIVI', 'Adjo', '90 22 33 44', 'Français', '2020-09-01'),
(3, 'ENS-003', 'DANYI', 'Komlan', '90 33 44 55', 'Anglais', '2018-09-03'),
(4, 'ENS-004', 'AKAKPO', 'Yao', '91 44 55 66', 'Physique-Chimie', '2021-09-01'),
(5, 'ENS-005', 'TETTEY', 'Afi', '91 55 66 77', 'Sciences de la vie et de la Terre', '2022-09-05'),
(6, 'ENS-006', 'BODJONA', 'Kossi', '91 66 77 88', 'Histoire-Géographie', '2023-09-04');

-- 4.3 Classes (id_niveau : 7 = 6ème, 8 = 5ème, 9 = 4ème, 10 = 3ème, 13 = Terminale)
INSERT INTO classe
(id_classe, code, libelle, id_niveau, annee_scolaire, capacite, id_enseignant) VALUES
(1, '6A', '6ème A', 7, '2026-2027', 30, 1),
(2, '6B', '6ème B', 7, '2026-2027', 30, 2),
(3, '5A', '5ème A', 8, '2026-2027', 28, 3),
(4, '4A', '4ème A', 9, '2026-2027', 26, 4),
(5, '3A', '3ème A', 10, '2026-2027', 24, 5),
(6, 'TD', 'Terminale D', 13, '2026-2027', 22, 6);

-- 4.4 Élèves
INSERT INTO eleve
(id_eleve, matricule, nom, prenom, date_naissance, sexe, telephone, date_inscription, id_classe) VALUES
(1, 'EL-2026-001', 'AMEGAN', 'Kofi', '2014-05-12', 'M', '90 12 34 56', '2026-09-15', 1),
(2, 'EL-2026-002', 'DOSSEH', 'Akouavi', '2014-08-03', 'F', '90 23 45 67', '2026-09-15', 1),
(3, 'EL-2026-003', 'KPODAR', 'Selom', '2015-01-20', 'M', '90 34 56 78', '2026-09-16', 1),
(4, 'EL-2026-004', 'TCHALLA', 'Ama', '2014-11-27', 'F', '90 45 67 89', '2026-09-14', 1),
(5, 'EL-2026-005', 'ADJAKLY', 'Komlan', '2014-06-15', 'M', '91 12 34 56', '2026-09-15', 2),
(6, 'EL-2026-006', 'BAKO', 'Yasmine', '2015-02-09', 'F', '91 23 45 67', '2026-09-15', 2),
(7, 'EL-2026-007', 'GNASSINGBE', 'Kodjo', '2014-09-30', 'M', '91 34 56 78', '2026-09-17', 2),
(8, 'EL-2026-008', 'ATTIOGBE', 'Afi', '2013-04-18', 'F', '91 45 67 89', '2026-09-14', 3),
(9, 'EL-2026-009', 'DZAKPATA', 'Yao', '2013-07-07', 'M', '92 12 34 56', '2026-09-15', 3),
(10, 'EL-2026-010', 'KAAKO', 'Mawuli', '2013-12-01', 'M', '92 23 45 67', '2026-09-16', 3),
(11, 'EL-2026-011', 'LAMBONI', 'Fati', '2012-03-25', 'F', '92 34 56 78', '2026-09-14', 4),
(12, 'EL-2026-012', 'MIGAN', 'Cédric', '2012-10-12', 'M', '92 45 67 89', '2026-09-15', 4),
(13, 'EL-2026-013', 'NAPO', 'Kossi', '2011-05-05', 'M', '93 12 34 56', '2026-09-15', 5),
(14, 'EL-2026-014', 'OGNODO', 'Akpene', '2011-08-19', 'F', '93 23 45 67', '2026-09-14', 5),
(15, 'EL-2026-015', 'SODJI', 'Edem', '2011-11-23', 'M', '93 34 56 78', '2026-09-16', 5),
(16, 'EL-2026-016', 'TAMAKLOE', 'Enyonam', '2009-09-14', 'F', '93 45 67 89', '2026-09-14', 6),
(17, 'EL-2026-017', 'WOLOU', 'Arnaud', '2008-12-02', 'M', '94 12 34 56', '2026-09-15', 6),
(18, 'EL-2026-018', 'KOUASSI', 'Brice', '2014-07-22', 'M', '94 23 45 67', '2026-12-01', 2);

-- 4.5 Matières
INSERT INTO matiere
(id_matiere, code, libelle, coefficient) VALUES
(1, 'MATH', 'Mathématiques', 4),
(2, 'FR', 'Français', 4),
(3, 'ANG', 'Anglais', 2),
(4, 'PCT', 'Physique-Chimie', 3),
(5, 'SVT', 'Sciences de la vie et de la Terre', 2),
(6, 'HG', 'Histoire-Géographie', 2),
(7, 'EPS', 'Éducation physique et sportive', 1);

-- 4.6 Association ENSEIGNER (enseignant <-> matière enseignée)
INSERT INTO enseigner (id_enseignant, id_matiere) VALUES
(1, 1), (2, 2), (2, 3), (3, 3), (3, 7), (4, 4), (5, 5), (6, 6);

-- 4.7 Notes (évaluations de la période octobre - décembre 2026)
INSERT INTO note
(id_note, type_evaluation, valeur, date_evaluation, id_eleve, id_matiere) VALUES
(1, 'devoir', 13.50, '2026-10-12', 8, 1),
(2, 'devoir', 12.00, '2026-10-12', 9, 1),
(3, 'devoir', 5.75, '2026-10-12', 10, 1),
(4, 'devoir', 12.75, '2026-10-13', 1, 1),
(5, 'devoir', 11.25, '2026-10-13', 2, 1),
(6, 'devoir', 9.75, '2026-10-13', 3, 1),
(7, 'devoir', 18.00, '2026-10-13', 4, 1),
(8, 'devoir', 16.75, '2026-10-13', 11, 1),
(9, 'devoir', 11.75, '2026-10-13', 12, 1),
(10, 'devoir', 14.50, '2026-10-13', 16, 1),
(11, 'devoir', 10.75, '2026-10-13', 17, 1),
(12, 'interrogation', 14.00, '2026-10-14', 5, 1),
(13, 'interrogation', 15.00, '2026-10-14', 6, 1),
(14, 'interrogation', 6.75, '2026-10-14', 7, 1),
(15, 'devoir', 14.00, '2026-10-14', 8, 2),
(16, 'devoir', 9.50, '2026-10-14', 9, 2),
(17, 'devoir', 5.50, '2026-10-14', 10, 2),
(18, 'devoir', 14.00, '2026-10-14', 13, 1),
(19, 'devoir', 13.25, '2026-10-14', 14, 1),
(20, 'devoir', 8.50, '2026-10-14', 15, 1),
(21, 'devoir', 12.50, '2026-10-15', 1, 2),
(22, 'devoir', 13.25, '2026-10-15', 2, 2),
(23, 'devoir', 8.50, '2026-10-15', 3, 2),
(24, 'devoir', 14.25, '2026-10-15', 4, 2),
(25, 'devoir', 14.75, '2026-10-15', 11, 2),
(26, 'devoir', 11.50, '2026-10-15', 12, 2),
(27, 'devoir', 13.50, '2026-10-15', 16, 2),
(28, 'devoir', 11.00, '2026-10-15', 17, 2),
(29, 'devoir', 13.00, '2026-10-16', 5, 2),
(30, 'devoir', 15.50, '2026-10-16', 6, 2),
(31, 'devoir', 10.00, '2026-10-16', 7, 2),
(32, 'devoir', 13.00, '2026-10-16', 13, 2),
(33, 'devoir', 14.75, '2026-10-16', 14, 2),
(34, 'devoir', 7.50, '2026-10-16', 15, 2),
(35, 'interrogation', 15.25, '2026-10-19', 8, 3),
(36, 'interrogation', 10.25, '2026-10-19', 9, 3),
(37, 'interrogation', 9.75, '2026-10-19', 10, 3),
(38, 'interrogation', 12.75, '2026-10-20', 1, 3),
(39, 'interrogation', 10.50, '2026-10-20', 2, 3),
(40, 'interrogation', 8.00, '2026-10-20', 3, 3),
(41, 'interrogation', 16.00, '2026-10-20', 4, 3),
(42, 'interrogation', 14.25, '2026-10-20', 11, 3),
(43, 'interrogation', 10.00, '2026-10-20', 12, 3),
(44, 'devoir', 14.25, '2026-10-20', 16, 3),
(45, 'devoir', 14.50, '2026-10-20', 17, 3),
(46, 'interrogation', 11.50, '2026-10-21', 13, 3),
(47, 'interrogation', 13.75, '2026-10-21', 14, 3),
(48, 'interrogation', 7.75, '2026-10-21', 15, 3),
(49, 'devoir', 13.75, '2026-10-22', 16, 4),
(50, 'devoir', 11.00, '2026-10-22', 17, 4),
(51, 'devoir', 13.50, '2026-11-02', 8, 4),
(52, 'devoir', 11.75, '2026-11-02', 9, 4),
(53, 'devoir', 6.50, '2026-11-02', 10, 4),
(54, 'devoir', 10.50, '2026-11-03', 5, 3),
(55, 'devoir', 14.00, '2026-11-03', 6, 3),
(56, 'devoir', 9.75, '2026-11-03', 7, 3),
(57, 'devoir', 17.50, '2026-11-03', 11, 4),
(58, 'devoir', 10.25, '2026-11-03', 12, 4),
(59, 'devoir', 13.50, '2026-11-03', 16, 5),
(60, 'devoir', 14.00, '2026-11-03', 17, 5),
(61, 'devoir', 14.50, '2026-11-04', 13, 4),
(62, 'devoir', 13.50, '2026-11-04', 14, 4),
(63, 'devoir', 9.25, '2026-11-04', 15, 4),
(64, 'devoir', 12.75, '2026-11-05', 1, 6),
(65, 'devoir', 9.25, '2026-11-05', 2, 6),
(66, 'devoir', 8.25, '2026-11-05', 3, 6),
(67, 'devoir', 16.50, '2026-11-05', 4, 6),
(68, 'devoir', 15.00, '2026-11-05', 16, 6),
(69, 'devoir', 10.00, '2026-11-05', 17, 6),
(70, 'devoir', 10.50, '2026-11-06', 13, 6),
(71, 'devoir', 12.25, '2026-11-06', 14, 6),
(72, 'devoir', 9.25, '2026-11-06', 15, 6),
(73, 'devoir', 14.25, '2026-11-09', 8, 5),
(74, 'devoir', 11.25, '2026-11-09', 9, 5),
(75, 'devoir', 5.75, '2026-11-09', 10, 5),
(76, 'devoir', 13.75, '2026-11-10', 11, 5),
(77, 'devoir', 9.50, '2026-11-10', 12, 5),
(78, 'interrogation', 13.50, '2026-11-10', 16, 7),
(79, 'interrogation', 10.75, '2026-11-10', 17, 7),
(80, 'devoir', 10.50, '2026-11-12', 5, 5),
(81, 'devoir', 13.75, '2026-11-12', 6, 5),
(82, 'devoir', 9.25, '2026-11-12', 7, 5),
(83, 'interrogation', 11.75, '2026-11-12', 13, 5),
(84, 'interrogation', 14.00, '2026-11-12', 14, 5),
(85, 'interrogation', 9.50, '2026-11-12', 15, 5),
(86, 'interrogation', 12.00, '2026-11-16', 8, 6),
(87, 'interrogation', 10.00, '2026-11-16', 9, 6),
(88, 'interrogation', 9.75, '2026-11-16', 10, 6),
(89, 'interrogation', 13.00, '2026-11-17', 1, 1),
(90, 'interrogation', 10.25, '2026-11-17', 2, 1),
(91, 'interrogation', 10.00, '2026-11-17', 3, 1),
(92, 'interrogation', 17.00, '2026-11-17', 4, 1),
(93, 'interrogation', 15.75, '2026-11-17', 11, 6),
(94, 'interrogation', 13.00, '2026-11-17', 12, 6),
(95, 'interrogation', 17.50, '2026-11-17', 16, 3),
(96, 'interrogation', 10.00, '2026-11-17', 17, 3),
(97, 'interrogation', 13.75, '2026-11-18', 13, 1),
(98, 'interrogation', 13.00, '2026-11-18', 14, 1),
(99, 'interrogation', 9.00, '2026-11-18', 15, 1),
(100, 'interrogation', 15.50, '2026-11-19', 1, 2),
(101, 'interrogation', 13.25, '2026-11-19', 2, 2),
(102, 'interrogation', 6.50, '2026-11-19', 3, 2),
(103, 'interrogation', 15.75, '2026-11-19', 4, 2),
(104, 'interrogation', 14.25, '2026-11-19', 16, 4),
(105, 'interrogation', 11.75, '2026-11-19', 17, 4),
(106, 'interrogation', 14.50, '2026-11-20', 13, 2),
(107, 'interrogation', 15.00, '2026-11-20', 14, 2),
(108, 'interrogation', 10.75, '2026-11-20', 15, 2),
(109, 'interrogation', 14.75, '2026-11-24', 11, 1),
(110, 'interrogation', 12.75, '2026-11-24', 12, 1),
(111, 'interrogation', 14.75, '2026-11-24', 16, 5),
(112, 'interrogation', 14.25, '2026-11-24', 17, 5),
(113, 'interrogation', 14.00, '2026-11-25', 13, 7),
(114, 'interrogation', 12.50, '2026-11-25', 14, 7),
(115, 'interrogation', 9.00, '2026-11-25', 15, 7),
(116, 'interrogation', 16.00, '2026-11-26', 16, 6),
(117, 'interrogation', 11.50, '2026-11-26', 17, 6),
(118, 'interrogation', 15.75, '2026-12-01', 16, 7),
(119, 'interrogation', 13.25, '2026-12-01', 17, 7),
(120, 'examen', 13.50, '2026-12-07', 16, 1),
(121, 'examen', 11.25, '2026-12-07', 17, 1),
(122, 'examen', 16.00, '2026-12-09', 16, 2),
(123, 'examen', 12.50, '2026-12-09', 17, 2);

-- 4.8 Paiements (inscriptions de septembre, scolarité, cantine, transport)
INSERT INTO paiement
(id_paiement, type_frais, montant, date_paiement, id_eleve) VALUES
(1, 'inscription', 25000.00, '2026-09-14', 1),
(2, 'inscription', 25000.00, '2026-09-14', 8),
(3, 'inscription', 25000.00, '2026-09-14', 15),
(4, 'inscription', 25000.00, '2026-09-15', 2),
(5, 'inscription', 25000.00, '2026-09-15', 9),
(6, 'inscription', 25000.00, '2026-09-15', 16),
(7, 'inscription', 25000.00, '2026-09-16', 3),
(8, 'inscription', 25000.00, '2026-09-16', 10),
(9, 'inscription', 25000.00, '2026-09-16', 17),
(10, 'inscription', 25000.00, '2026-09-17', 4),
(11, 'inscription', 25000.00, '2026-09-17', 11),
(12, 'inscription', 25000.00, '2026-09-17', 18),
(13, 'inscription', 25000.00, '2026-09-18', 5),
(14, 'inscription', 25000.00, '2026-09-18', 12),
(15, 'inscription', 25000.00, '2026-09-19', 6),
(16, 'inscription', 25000.00, '2026-09-19', 13),
(17, 'inscription', 25000.00, '2026-09-20', 7),
(18, 'inscription', 25000.00, '2026-09-20', 14),
(19, 'scolarite', 60000.00, '2026-10-05', 6),
(20, 'scolarite', 60000.00, '2026-10-05', 12),
(21, 'scolarite', 60000.00, '2026-10-05', 18),
(22, 'scolarite', 60000.00, '2026-10-06', 1),
(23, 'scolarite', 60000.00, '2026-10-06', 7),
(24, 'scolarite', 60000.00, '2026-10-06', 13),
(25, 'scolarite', 60000.00, '2026-10-07', 2),
(26, 'scolarite', 60000.00, '2026-10-07', 8),
(27, 'scolarite', 60000.00, '2026-10-07', 14),
(28, 'scolarite', 60000.00, '2026-10-08', 9),
(29, 'scolarite', 60000.00, '2026-10-09', 4),
(30, 'scolarite', 60000.00, '2026-10-09', 16),
(31, 'scolarite', 60000.00, '2026-10-10', 5),
(32, 'scolarite', 60000.00, '2026-10-10', 11),
(33, 'scolarite', 60000.00, '2026-10-10', 17),
(34, 'cantine', 15000.00, '2026-10-12', 1),
(35, 'cantine', 15000.00, '2026-10-12', 4),
(36, 'transport', 12000.00, '2026-10-20', 3),
(37, 'cantine', 15000.00, '2026-11-09', 5),
(38, 'cantine', 15000.00, '2026-11-09', 16),
(39, 'scolarite', 60000.00, '2026-11-10', 1),
(40, 'scolarite', 60000.00, '2026-11-10', 4),
(41, 'transport', 12000.00, '2026-11-16', 7),
(42, 'scolarite', 60000.00, '2026-11-18', 6),
(43, 'scolarite', 60000.00, '2026-11-18', 8),
(44, 'scolarite', 60000.00, '2026-12-02', 11),
(45, 'scolarite', 60000.00, '2026-12-02', 14),
(46, 'transport', 12000.00, '2026-12-07', 12),
(47, 'scolarite', 60000.00, '2026-12-09', 16),
(48, 'scolarite', 60000.00, '2026-12-09', 17);
