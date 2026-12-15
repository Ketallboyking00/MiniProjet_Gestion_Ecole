<?php
require_once __DIR__ . '/includes/init.php';
exiger_connexion();
exiger_configuration();

$pdo = db();
$bareme = bareme();
$erreurs = [];
$afficher_formulaire = false;
$mode_edition = false;

$eleves   = $pdo->query('
    SELECT e.id_eleve, e.matricule, e.nom, e.prenom, c.libelle AS classe_libelle
    FROM eleve e
    JOIN classe c ON c.id_classe = e.id_classe
    ORDER BY c.code, e.nom, e.prenom
')->fetchAll();
$matieres = $pdo->query('SELECT * FROM matiere ORDER BY libelle')->fetchAll();
$classes  = $pdo->query('SELECT * FROM classe ORDER BY code')->fetchAll();

$formulaire = [
    'id_note'         => 0,
    'id_eleve'        => '',
    'id_matiere'      => '',
    'type_evaluation' => 'devoir',
    'valeur'          => '',
    'date_evaluation' => date('Y-m-d'),
];

// =====================================================================
//  Traitement des actions POST
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $operation = (string) ($_POST['operation'] ?? '');

    // ---------- Ajout / modification (administrateur et agent de scolarité) ----------
    if ($operation === 'creer' || $operation === 'modifier') {
        $id = (int) ($_POST['id_note'] ?? 0);
        $mode_edition = ($operation === 'modifier');

        $formulaire = [
            'id_note'         => $id,
            'id_eleve'        => trim((string) ($_POST['id_eleve'] ?? '')),
            'id_matiere'      => trim((string) ($_POST['id_matiere'] ?? '')),
            'type_evaluation' => (string) ($_POST['type_evaluation'] ?? ''),
            'valeur'          => trim((string) ($_POST['valeur'] ?? '')),
            'date_evaluation' => trim((string) ($_POST['date_evaluation'] ?? '')),
        ];

        $eleve_choisi = null;
        if ($formulaire['id_eleve'] === '') {
            $erreurs[] = 'L\'' . vocab('eleve') . ' est obligatoire.';
        } else {
            $req = $pdo->prepare('
                SELECT e.*, c.libelle AS classe_libelle
                FROM eleve e JOIN classe c ON c.id_classe = e.id_classe
                WHERE e.id_eleve = ?
            ');
            $req->execute([(int) $formulaire['id_eleve']]);
            $eleve_choisi = $req->fetch();
            if (!$eleve_choisi) {
                $erreurs[] = 'L\'' . vocab('eleve') . ' sélectionné est introuvable.';
            }
        }

        $matiere_choisie = null;
        if ($formulaire['id_matiere'] === '') {
            $erreurs[] = vocab('La_matiere') . ' est obligatoire.';
        } else {
            $req = $pdo->prepare('SELECT * FROM matiere WHERE id_matiere = ?');
            $req->execute([(int) $formulaire['id_matiere']]);
            $matiere_choisie = $req->fetch();
            if (!$matiere_choisie) {
                $erreurs[] = vocab('La_matiere') . ' sélectionnée est introuvable.';
            }
        }

        if (!array_key_exists($formulaire['type_evaluation'], libelles_type_evaluation())) {
            $erreurs[] = "Le type d'évaluation est invalide.";
        }

        // RG4 : une note est comprise entre 0 et le barème (2 décimales au maximum)
        $valeur = parse_note($formulaire['valeur']);
        if ($valeur === null) {
            $erreurs[] = "La note doit être un nombre compris entre 0 et $bareme (deux décimales au maximum, virgule acceptée).";
        }

        // RG10 : pas de date d'évaluation dans le futur
        if (!date_valide($formulaire['date_evaluation'])) {
            $erreurs[] = "La date d'évaluation est invalide.";
        } elseif ($formulaire['date_evaluation'] > date('Y-m-d')) {
            $erreurs[] = "La date d'évaluation ne peut pas être dans le futur.";
        }

        if ($mode_edition) {
            $verif = $pdo->prepare('SELECT COUNT(*) FROM note WHERE id_note = ?');
            $verif->execute([$id]);
            if ((int) $verif->fetchColumn() === 0) {
                $erreurs[] = 'La note à modifier est introuvable.';
            }
        }

        if (!$erreurs) {
            if ($operation === 'creer') {
                $req = $pdo->prepare('
                    INSERT INTO note (type_evaluation, valeur, date_evaluation, id_eleve, id_matiere)
                    VALUES (?, ?, ?, ?, ?)
                ');
                $req->execute([
                    $formulaire['type_evaluation'],
                    number_format($valeur, 2, '.', ''),
                    $formulaire['date_evaluation'],
                    (int) $formulaire['id_eleve'],
                    (int) $formulaire['id_matiere'],
                ]);
                flash('succes', 'La note de ' . format_note($valeur) . '/' . $bareme . ' (' . libelle_type_evaluation($formulaire['type_evaluation'])
                    . ', ' . vocab('matiere') . ' ' . $matiere_choisie['libelle'] . ') a été enregistrée pour ' . nom_eleve($eleve_choisi) . '.');
            } else {
                $req = $pdo->prepare('
                    UPDATE note
                    SET type_evaluation = ?, valeur = ?, date_evaluation = ?, id_eleve = ?, id_matiere = ?
                    WHERE id_note = ?
                ');
                $req->execute([
                    $formulaire['type_evaluation'],
                    number_format($valeur, 2, '.', ''),
                    $formulaire['date_evaluation'],
                    (int) $formulaire['id_eleve'],
                    (int) $formulaire['id_matiere'],
                    $id,
                ]);
                flash('succes', 'La note a été modifiée.');
            }

            rediriger('notes.php');
        }

        $afficher_formulaire = true;

    // ---------- Suppression (administrateur uniquement) ----------
    } elseif ($operation === 'supprimer') {
        exiger_admin();
        $id = (int) ($_POST['id_note'] ?? 0);

        $req = $pdo->prepare('SELECT COUNT(*) FROM note WHERE id_note = ?');
        $req->execute([$id]);

        if ((int) $req->fetchColumn() === 0) {
            flash('erreur', 'Note introuvable.');
        } else {
            $req = $pdo->prepare('DELETE FROM note WHERE id_note = ?');
            $req->execute([$id]);
            flash('succes', 'La note a été supprimée.');
        }
        rediriger('notes.php');
    }
}

// =====================================================================
//  Affichage du formulaire (GET ?action=nouveau / ?action=modifier)
// =====================================================================
$action = (string) ($_GET['action'] ?? '');

if ($action === 'nouveau') {
    $afficher_formulaire = true;
    $mode_edition = false;
} elseif ($action === 'modifier') {
    $id = (int) ($_GET['id'] ?? 0);
    $req = $pdo->prepare('SELECT * FROM note WHERE id_note = ?');
    $req->execute([$id]);
    $note = $req->fetch();

    if (!$note) {
        flash('erreur', 'Note introuvable.');
        rediriger('notes.php');
    }

    $note['valeur'] = format_note($note['valeur']);

    $afficher_formulaire = true;
    $mode_edition = true;
    $formulaire = $note;
}

// =====================================================================
//  Liste filtrée des notes
// =====================================================================
$q = trim((string) ($_GET['q'] ?? ''));
$classe_filtre  = (int) ($_GET['classe'] ?? 0);
$matiere_filtre = (int) ($_GET['matiere'] ?? 0);

$conditions = [];
$parametres = [];

if ($q !== '') {
    $conditions[] = '(e.matricule LIKE ? OR e.nom LIKE ? OR e.prenom LIKE ?)';
    $motif = '%' . $q . '%';
    array_push($parametres, $motif, $motif, $motif);
}
if ($classe_filtre > 0) {
    $conditions[] = 'e.id_classe = ?';
    $parametres[] = $classe_filtre;
}
if ($matiere_filtre > 0) {
    $conditions[] = 'n.id_matiere = ?';
    $parametres[] = $matiere_filtre;
}

$sql = '
    SELECT n.*, e.matricule AS eleve_matricule, e.nom AS eleve_nom, e.prenom AS eleve_prenom,
           c.libelle AS classe_libelle,
           m.code AS matiere_code, m.libelle AS matiere_libelle, m.coefficient
    FROM note n
    JOIN eleve e    ON e.id_eleve = n.id_eleve
    JOIN classe c   ON c.id_classe = e.id_classe
    JOIN matiere m  ON m.id_matiere = n.id_matiere'
    . ($conditions ? ' WHERE ' . implode(' AND ', $conditions) : '')
    . ' ORDER BY n.date_evaluation DESC, n.id_note DESC';
$req = $pdo->prepare($sql);
$req->execute($parametres);
$notes = $req->fetchAll();

$total_notes = (int) $pdo->query('SELECT COUNT(*) FROM note')->fetchColumn();
$moyenne_affichee = null;
if ($notes) {
    $moyenne_affichee = round(array_sum(array_map(static fn(array $n): float => (float) $n['valeur'], $notes)) / count($notes), 2);
}

$titre_page  = 'Notes';
$sous_titre  = count($notes) . ' note' . (count($notes) > 1 ? 's' : '') . ' affichée' . (count($notes) > 1 ? 's' : '') . ' sur ' . $total_notes
    . ($moyenne_affichee !== null ? ' · moyenne : ' . format_note($moyenne_affichee) . ' / ' . $bareme : '');
$page_active = 'notes';
require __DIR__ . '/includes/header.php';
?>

<?php if ($afficher_formulaire): ?>
    <section class="panneau">
        <div class="panneau-entete">
            <h2><?= $mode_edition ? 'Modifier la note' : 'Nouvelle note' ?></h2>
            <a href="notes.php" class="bouton bouton-secondaire bouton-petit">Annuler</a>
        </div>
        <div class="panneau-corps">
            <?php if ($erreurs): ?>
                <div class="alerte alerte-erreur">
                    <?= icone('alerte', 18) ?>
                    <div>
                        <?php foreach ($erreurs as $erreur): ?>
                            <div><?= e($erreur) ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <form method="post" action="notes.php" class="formulaire" novalidate>
                <?= champ_csrf() ?>
                <input type="hidden" name="operation" value="<?= $mode_edition ? 'modifier' : 'creer' ?>">
                <?php if ($mode_edition): ?>
                    <input type="hidden" name="id_note" value="<?= (int) $formulaire['id_note'] ?>">
                <?php endif; ?>

                <div class="champ">
                    <label for="id_eleve"><?= e(vocab('Eleve')) ?> *</label>
                    <select id="id_eleve" name="id_eleve" required>
                        <option value="">— Choisir un <?= e(vocab('eleve')) ?> —</option>
                        <?php foreach ($eleves as $el): ?>
                            <option value="<?= (int) $el['id_eleve'] ?>"<?= (string) $formulaire['id_eleve'] === (string) $el['id_eleve'] ? ' selected' : '' ?>><?= e($el['nom'] . ' ' . $el['prenom']) ?> (<?= e($el['classe_libelle']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="champ">
                    <label for="id_matiere"><?= e(vocab('Matiere')) ?> *</label>
                    <select id="id_matiere" name="id_matiere" required>
                        <option value="">— Choisir <?= e(vocab('une_matiere')) ?> —</option>
                        <?php foreach ($matieres as $m): ?>
                            <option value="<?= (int) $m['id_matiere'] ?>"<?= (string) $formulaire['id_matiere'] === (string) $m['id_matiere'] ? ' selected' : '' ?>><?= e($m['libelle']) ?> (coef. <?= (int) $m['coefficient'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="champ">
                    <label for="type_evaluation">Type d'évaluation *</label>
                    <select id="type_evaluation" name="type_evaluation" required>
                        <?php foreach (libelles_type_evaluation() as $valeur => $libelle): ?>
                            <option value="<?= e($valeur) ?>"<?= $formulaire['type_evaluation'] === $valeur ? ' selected' : '' ?>><?= e($libelle) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="champ">
                    <label for="valeur">Note sur <?= $bareme ?> *</label>
                    <input type="text" id="valeur" name="valeur" inputmode="decimal" maxlength="5" value="<?= e((string) $formulaire['valeur']) ?>" placeholder="Ex. 14,5" required>
                </div>
                <div class="champ">
                    <label for="date_evaluation">Date d'évaluation *</label>
                    <input type="date" id="date_evaluation" name="date_evaluation" value="<?= e((string) $formulaire['date_evaluation']) ?>" required>
                </div>

                <div class="formulaire-actions">
                    <button type="submit" class="bouton bouton-primaire"><?= icone('check', 16) ?><?= $mode_edition ? 'Enregistrer les modifications' : 'Enregistrer la note' ?></button>
                    <a href="notes.php" class="bouton bouton-secondaire">Annuler</a>
                </div>
            </form>
        </div>
    </section>
<?php endif; ?>

<section class="panneau">
    <div class="panneau-entete">
        <h2>Liste des notes</h2>
        <a href="notes.php?action=nouveau" class="bouton bouton-primaire bouton-petit"><?= icone('plus', 15) ?> Nouvelle note</a>
    </div>
    <div class="panneau-corps">
        <form method="get" action="notes.php" class="barre-filtres">
            <div class="champ">
                <label for="q">Rechercher</label>
                <input type="text" id="q" name="q" value="<?= e($q) ?>" placeholder="Matricule, nom, prénom…">
            </div>
            <div class="champ champ-filtre">
                <label for="classe"><?= e(vocab('Classe')) ?></label>
                <select id="classe" name="classe">
                    <option value="">Toutes les <?= e(vocab('classes')) ?></option>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?= (int) $c['id_classe'] ?>"<?= $classe_filtre === (int) $c['id_classe'] ? ' selected' : '' ?>><?= e($c['libelle']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="champ champ-filtre">
                <label for="matiere"><?= e(vocab('Matiere')) ?></label>
                <select id="matiere" name="matiere">
                    <option value="">Toutes les <?= e(vocab('matieres')) ?></option>
                    <?php foreach ($matieres as $m): ?>
                        <option value="<?= (int) $m['id_matiere'] ?>"<?= $matiere_filtre === (int) $m['id_matiere'] ? ' selected' : '' ?>><?= e($m['libelle']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="bouton bouton-secondaire"><?= icone('recherche', 15) ?> Filtrer</button>
            <?php if ($q !== '' || $classe_filtre > 0 || $matiere_filtre > 0): ?>
                <a href="notes.php" class="bouton bouton-secondaire">Réinitialiser</a>
            <?php endif; ?>
        </form>

        <?php if ($notes): ?>
            <div class="tableau-enveloppe">
                <table class="tableau">
                    <thead>
                        <tr>
                            <th><?= e(vocab('Eleve')) ?></th>
                            <th><?= e(vocab('Matiere')) ?></th>
                            <th>Type</th>
                            <th>Note</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($notes as $n): ?>
                            <tr>
                                <td>
                                    <div class="cellule-principale"><?= e($n['eleve_nom'] . ' ' . $n['eleve_prenom']) ?></div>
                                    <div class="detail-secondaire"><?= e($n['eleve_matricule']) ?> · <?= e($n['classe_libelle']) ?></div>
                                </td>
                                <td>
                                    <div class="cellule-principale"><?= e($n['matiere_libelle']) ?></div>
                                    <div class="detail-secondaire">Coef. <?= (int) $n['coefficient'] ?></div>
                                </td>
                                <td><?= e(libelle_type_evaluation($n['type_evaluation'])) ?></td>
                                <td><span class="badge <?= e(classe_note($n['valeur'])) ?>"><?= e(format_note($n['valeur'])) ?> / <?= $bareme ?></span></td>
                                <td class="mono"><?= e(format_date($n['date_evaluation'])) ?></td>
                                <td>
                                    <div class="actions">
                                        <a href="notes.php?action=modifier&id=<?= (int) $n['id_note'] ?>" class="bouton bouton-secondaire bouton-petit"><?= icone('modifier', 14) ?> Modifier</a>
                                        <?php if (est_admin()): ?>
                                            <form method="post" action="notes.php" onsubmit="return confirm('Supprimer définitivement cette note ?');">
                                                <?= champ_csrf() ?>
                                                <input type="hidden" name="operation" value="supprimer">
                                                <input type="hidden" name="id_note" value="<?= (int) $n['id_note'] ?>">
                                                <button type="submit" class="bouton bouton-danger bouton-petit"><?= icone('supprimer', 14) ?> Supprimer</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="etat-vide"><?= icone('note', 26) ?><span>Aucune note ne correspond à votre recherche.</span></div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
