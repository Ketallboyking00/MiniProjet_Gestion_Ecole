-- =====================================================================
--  Scolaris — Repartir de zéro (nouvelle école, nouveau collège, etc.)
--
--  Efface toutes les données de démonstration et les comptes de
--  connexion, puis remet les compteurs à zéro. La table niveau
--  (référentiel des niveaux) est conservée.
--
--  Utilisation : exécuter ce script UNE SEULE FOIS après avoir importé
--  gestion_ecole.sql, puis ouvrir l'application. La page de connexion
--  propose alors « Créer le compte administrateur » (première
--  utilisation) ; l'assistant de préconfiguration s'ouvre ensuite.
--
--  En ligne de commande :
--    mysql.exe -h 127.0.0.1 -P 3306 -u root -p < 01_Base_de_donnees/repartir_de_zero.sql
-- =====================================================================

USE gestion_ecole;

SET FOREIGN_KEY_CHECKS = 0;

DELETE FROM note;
DELETE FROM paiement;
DELETE FROM enseigner;
DELETE FROM eleve;
DELETE FROM classe;
DELETE FROM matiere;
DELETE FROM enseignant;
DELETE FROM etablissement;
DELETE FROM utilisateur;

ALTER TABLE note        AUTO_INCREMENT = 1;
ALTER TABLE paiement    AUTO_INCREMENT = 1;
ALTER TABLE eleve       AUTO_INCREMENT = 1;
ALTER TABLE classe      AUTO_INCREMENT = 1;
ALTER TABLE matiere     AUTO_INCREMENT = 1;
ALTER TABLE enseignant  AUTO_INCREMENT = 1;
ALTER TABLE utilisateur AUTO_INCREMENT = 1;

SET FOREIGN_KEY_CHECKS = 1;
