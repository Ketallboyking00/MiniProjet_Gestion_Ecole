-- =====================================================================
--  REQUÊTES D'EXEMPLE - Base gestion_ecole
--  Mini-projet Sujet 2 : Application de gestion d'une école
--  (à exécuter après le script gestion_ecole.sql)
-- =====================================================================

USE gestion_ecole;

-- Q1 : Liste des élèves avec leur classe et leur niveau (jointures)
SELECT e.matricule, e.nom, e.prenom, e.sexe, e.date_naissance,
       c.libelle AS classe, niv.libelle AS niveau, niv.cycle, c.annee_scolaire
FROM eleve e
JOIN classe c  ON c.id_classe = e.id_classe
JOIN niveau niv ON niv.id_niveau = c.id_niveau
ORDER BY c.code, e.nom, e.prenom;

-- Q2 : Effectif et places restantes par classe (LEFT JOIN + COUNT + GROUP BY)
SELECT c.code, c.libelle, niv.libelle AS niveau, c.capacite,
       COUNT(e.id_eleve) AS effectif,
       c.capacite - COUNT(e.id_eleve) AS places_restantes
FROM classe c
JOIN niveau niv ON niv.id_niveau = c.id_niveau
LEFT JOIN eleve e ON e.id_classe = c.id_classe
GROUP BY c.id_classe, c.code, c.libelle, niv.libelle, c.capacite
ORDER BY c.code;

-- Q3 : Enseignants et matières enseignées (jointures + GROUP_CONCAT)
SELECT ens.matricule, ens.nom, ens.prenom, ens.specialite,
       COUNT(en.id_matiere) AS nb_matieres,
       GROUP_CONCAT(m.libelle ORDER BY m.libelle SEPARATOR ', ') AS matieres
FROM enseignant ens
LEFT JOIN enseigner en ON en.id_enseignant = ens.id_enseignant
LEFT JOIN matiere m    ON m.id_matiere = en.id_matiere
GROUP BY ens.id_enseignant, ens.matricule, ens.nom, ens.prenom, ens.specialite
ORDER BY ens.matricule;

-- Q4 : Moyenne générale par élève (donnée calculée, pondérée par les coefficients)
SELECT e.matricule, e.nom, e.prenom, c.code AS classe,
       COUNT(n.id_note) AS nb_notes,
       ROUND(SUM(n.valeur * m.coefficient) / SUM(m.coefficient), 2) AS moyenne_generale
FROM eleve e
JOIN classe c  ON c.id_classe = e.id_classe
JOIN note n    ON n.id_eleve = e.id_eleve
JOIN matiere m ON m.id_matiere = n.id_matiere
GROUP BY e.id_eleve, e.matricule, e.nom, e.prenom, c.code
ORDER BY moyenne_generale DESC;

-- Q5 : Classement des élèves de Terminale D (filtre + tri)
SELECT e.nom, e.prenom, COUNT(n.id_note) AS nb_notes,
       ROUND(SUM(n.valeur * m.coefficient) / SUM(m.coefficient), 2) AS moyenne
FROM eleve e
JOIN classe c  ON c.id_classe = e.id_classe
JOIN note n    ON n.id_eleve = e.id_eleve
JOIN matiere m ON m.id_matiere = n.id_matiere
WHERE c.code = 'TD'
GROUP BY e.id_eleve, e.nom, e.prenom
ORDER BY moyenne DESC;

-- Q6 : Moyenne et nombre de notes par matière (LEFT JOIN + AVG + GROUP BY)
SELECT m.code, m.libelle, m.coefficient,
       COUNT(n.id_note) AS nb_notes,
       ROUND(AVG(n.valeur), 2) AS moyenne
FROM matiere m
LEFT JOIN note n ON n.id_matiere = m.id_matiere
GROUP BY m.id_matiere, m.code, m.libelle, m.coefficient
ORDER BY moyenne DESC;

-- Q7 : Élèves qui n'ont encore aucune note (sous-requête NOT EXISTS)
SELECT e.id_eleve, e.matricule, e.nom, e.prenom, c.code AS classe, e.date_inscription
FROM eleve e
JOIN classe c ON c.id_classe = e.id_classe
WHERE NOT EXISTS (
    SELECT 1 FROM note n WHERE n.id_eleve = e.id_eleve
)
ORDER BY e.nom;

-- Q8 : Élèves qui n'ont encore rien payé pour la scolarité (NOT EXISTS)
SELECT e.id_eleve, e.matricule, e.nom, e.prenom, c.code AS classe
FROM eleve e
JOIN classe c ON c.id_classe = e.id_classe
WHERE NOT EXISTS (
    SELECT 1 FROM paiement p
    WHERE p.id_eleve = e.id_eleve AND p.type_frais = 'scolarite'
)
ORDER BY c.code, e.nom;

-- Q9 : Total des paiements par élève (LEFT JOIN + SUM + COALESCE)
SELECT e.matricule, e.nom, e.prenom, c.code AS classe,
       COUNT(p.id_paiement) AS nb_paiements,
       COALESCE(SUM(p.montant), 0) AS total_paye
FROM eleve e
JOIN classe c ON c.id_classe = e.id_classe
LEFT JOIN paiement p ON p.id_eleve = e.id_eleve
GROUP BY e.id_eleve, e.matricule, e.nom, e.prenom, c.code
ORDER BY total_paye DESC, e.nom;

-- Q10 : Encaissements par mois et par type de frais
SELECT DATE_FORMAT(date_paiement, '%Y-%m') AS mois, type_frais,
       COUNT(*) AS nb_paiements, SUM(montant) AS total
FROM paiement
GROUP BY DATE_FORMAT(date_paiement, '%Y-%m'), type_frais
ORDER BY mois, type_frais;

-- Q11 : Utilisation de la vue v_moyennes_eleves (palmarès général)
SELECT matricule, nom, prenom, classe, nb_notes, moyenne_generale
FROM v_moyennes_eleves
WHERE nb_notes > 0
ORDER BY moyenne_generale DESC, nom
LIMIT 5;

-- Q12 : Paramètres de l'établissement (préconfiguration : type, année, barème)
SELECT nom, type_etablissement, annee_scolaire, bareme, date_configuration
FROM etablissement;

-- Q13 : Niveaux disponibles par cycle (primaire, collège, lycée, université)
SELECT cycle, code, libelle, ordre
FROM niveau
ORDER BY ordre;

-- Q14 : Effectifs et nombre de classes par niveau (tous les niveaux, même vides)
SELECT niv.cycle, niv.libelle AS niveau,
       COUNT(DISTINCT c.id_classe) AS nb_classes,
       COUNT(e.id_eleve) AS effectif
FROM niveau niv
LEFT JOIN classe c ON c.id_niveau = niv.id_niveau
LEFT JOIN eleve e  ON e.id_classe = c.id_classe
GROUP BY niv.id_niveau, niv.cycle, niv.libelle, niv.ordre
ORDER BY niv.ordre;

-- Q15 : Classes rattachées à chaque niveau de l'établissement courant
SELECT niv.libelle AS niveau, COUNT(c.id_classe) AS nb_classes
FROM niveau niv
JOIN classe c ON c.id_niveau = niv.id_niveau
GROUP BY niv.id_niveau, niv.libelle, niv.ordre
ORDER BY niv.ordre;
