<?php
// =====================================================================
//  Données complètes d'un bulletin (page web et export PDF) :
//  identité de l'élève, moyenne générale, rang, notes par matière.
// =====================================================================

function donnees_bulletin(int $id_eleve): ?array
{
    $pdo = db();

    $req = $pdo->prepare('
        SELECT e.*, c.code AS classe_code, c.libelle AS classe_libelle, c.annee_scolaire, c.id_classe,
               niv.libelle AS niveau_libelle,
               ens.nom AS titulaire_nom, ens.prenom AS titulaire_prenom
        FROM eleve e
        JOIN classe c   ON c.id_classe = e.id_classe
        JOIN niveau niv ON niv.id_niveau = c.id_niveau
        LEFT JOIN enseignant ens ON ens.id_enseignant = c.id_enseignant
        WHERE e.id_eleve = ?
    ');
    $req->execute([$id_eleve]);
    $eleve = $req->fetch();
    if (!$eleve) {
        return null;
    }

    // Résultat officiel : moyenne générale pondérée par les coefficients (vue v_moyennes_eleves)
    $req = $pdo->prepare('SELECT nb_notes, moyenne_generale FROM v_moyennes_eleves WHERE id_eleve = ?');
    $req->execute([$id_eleve]);
    $resultat = $req->fetch();
    $nb_notes = (int) ($resultat['nb_notes'] ?? 0);
    $moyenne_generale = ($resultat && $resultat['moyenne_generale'] !== null) ? (float) $resultat['moyenne_generale'] : null;

    // Classement de l'élève dans sa classe, parmi les élèves évalués
    $req = $pdo->prepare('
        SELECT id_eleve
        FROM v_moyennes_eleves
        WHERE id_classe = ? AND nb_notes > 0
        ORDER BY moyenne_generale DESC, nom, prenom, id_eleve
    ');
    $req->execute([(int) $eleve['id_classe']]);
    $classement = array_map('intval', $req->fetchAll(PDO::FETCH_COLUMN));
    $total_evalues = count($classement);
    $position = array_search($id_eleve, $classement, true);
    $rang = $position === false ? null : $position + 1;

    // Moyenne de l'élève dans chaque matière (matières où il a au moins une note)
    $req = $pdo->prepare('
        SELECT m.id_matiere, m.code, m.libelle, m.coefficient,
               COUNT(n.id_note) AS nb_notes,
               ROUND(AVG(n.valeur), 2) AS moyenne_matiere
        FROM note n
        JOIN matiere m ON m.id_matiere = n.id_matiere
        WHERE n.id_eleve = ?
        GROUP BY m.id_matiere, m.code, m.libelle, m.coefficient
        ORDER BY m.libelle
    ');
    $req->execute([$id_eleve]);
    $matieres = $req->fetchAll();

    // Détail des notes, regroupées par matière pour l'affichage
    $req = $pdo->prepare('
        SELECT id_note, id_matiere, type_evaluation, valeur, date_evaluation
        FROM note
        WHERE id_eleve = ?
        ORDER BY date_evaluation, id_note
    ');
    $req->execute([$id_eleve]);
    $notes_par_matiere = [];
    foreach ($req->fetchAll() as $n) {
        $notes_par_matiere[(int) $n['id_matiere']][] = $n;
    }

    return [
        'eleve'             => $eleve,
        'nb_notes'          => $nb_notes,
        'moyenne_generale'  => $moyenne_generale,
        'rang'              => $rang,
        'total_evalues'     => $total_evalues,
        'matieres'          => $matieres,
        'notes_par_matiere' => $notes_par_matiere,
    ];
}
