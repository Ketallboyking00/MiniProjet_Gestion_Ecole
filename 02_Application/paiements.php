<?php
require_once __DIR__ . '/includes/init.php';
exiger_connexion();
exiger_configuration();

$pdo = db();
$erreurs = [];
$afficher_formulaire = false;
$mode_edition = false;

$eleves  = $pdo->query('
    SELECT e.id_eleve, e.matricule, e.nom, e.prenom, c.libelle AS classe_libelle
    FROM eleve e
    JOIN classe c ON c.id_classe = e.id_classe
    ORDER BY c.code, e.nom, e.prenom
')->fetchAll();
$classes = $pdo->query('SELECT * FROM classe ORDER BY code')->fetchAll();

$formulaire = [
    'id_paiement'   => 0,
    'id_eleve'      => '',
    'type_frais'    => 'scolarite',
    'montant'       => '',
    'date_paiement' => date('Y-m-d'),
];

// =====================================================================
//  Traitement des actions POST
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $operation = (string) ($_POST['operation'] ?? '');

    // ---------- Ajout / modification (administrateur et agent de scolarité) ----------
    if ($operation === 'creer' || $operation === 'modifier') {
        $id = (int) ($_POST['id_paiement'] ?? 0);
        $mode_edition = ($operation === 'modifier');

        $formulaire = [
            'id_paiement'   => $id,
            'id_eleve'      => trim((string) ($_POST['id_eleve'] ?? '')),
            'type_frais'    => (string) ($_POST['type_frais'] ?? ''),
            'montant'       => trim((string) ($_POST['montant'] ?? '')),
            'date_paiement' => trim((string) ($_POST['date_paiement'] ?? '')),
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

        if (!array_key_exists($formulaire['type_frais'], libelles_type_frais())) {
            $erreurs[] = 'Le type de frais est invalide.';
        }

        // RG6 : le montant doit être strictement positif (2 décimales au maximum)
        $montant = parse_montant($formulaire['montant']);
        if ($montant === null) {
            $erreurs[] = 'Le montant doit être un nombre strictement positif (ex. 50 000 ou 25000,50).';
        }

        // RG10 : pas de date de paiement dans le futur
        if (!date_valide($formulaire['date_paiement'])) {
            $erreurs[] = 'La date de paiement est invalide.';
        } elseif ($formulaire['date_paiement'] > date('Y-m-d')) {
            $erreurs[] = 'La date de paiement ne peut pas être dans le futur.';
        }

        if ($mode_edition) {
            $verif = $pdo->prepare('SELECT COUNT(*) FROM paiement WHERE id_paiement = ?');
            $verif->execute([$id]);
            if ((int) $verif->fetchColumn() === 0) {
                $erreurs[] = 'Le paiement à modifier est introuvable.';
            }
        }

        if (!$erreurs) {
            if ($operation === 'creer') {
                $req = $pdo->prepare('
                    INSERT INTO paiement (type_frais, montant, date_paiement, id_eleve)
                    VALUES (?, ?, ?, ?)
                ');
                $req->execute([
                    $formulaire['type_frais'],
                    number_format($montant, 2, '.', ''),
                    $formulaire['date_paiement'],
                    (int) $formulaire['id_eleve'],
                ]);
                flash('succes', 'Paiement de ' . format_montant($montant) . ' (' . libelle_type_frais($formulaire['type_frais'])
                    . ') enregistré pour ' . nom_eleve($eleve_choisi) . '.');
            } else {
                $req = $pdo->prepare('
                    UPDATE paiement
                    SET type_frais = ?, montant = ?, date_paiement = ?, id_eleve = ?
                    WHERE id_paiement = ?
                ');
                $req->execute([
                    $formulaire['type_frais'],
                    number_format($montant, 2, '.', ''),
                    $formulaire['date_paiement'],
                    (int) $formulaire['id_eleve'],
                    $id,
                ]);
                flash('succes', 'Le paiement a été modifié.');
            }

            rediriger('paiements.php');
        }

        $afficher_formulaire = true;

    // ---------- Suppression (administrateur uniquement) ----------
    } elseif ($operation === 'supprimer') {
        exiger_admin();
        $id = (int) ($_POST['id_paiement'] ?? 0);

        $req = $pdo->prepare('SELECT COUNT(*) FROM paiement WHERE id_paiement = ?');
        $req->execute([$id]);

        if ((int) $req->fetchColumn() === 0) {
            flash('erreur', 'Paiement introuvable.');
        } else {
            $req = $pdo->prepare('DELETE FROM paiement WHERE id_paiement = ?');
            $req->execute([$id]);
            flash('succes', 'Le paiement a été supprimé.');
        }
        rediriger('paiements.php');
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
    $req = $pdo->prepare('SELECT * FROM paiement WHERE id_paiement = ?');
    $req->execute([$id]);
    $paiement = $req->fetch();

    if (!$paiement) {
        flash('erreur', 'Paiement introuvable.');
        rediriger('paiements.php');
    }

    $paiement['montant'] = format_note($paiement['montant']);

    $afficher_formulaire = true;
    $mode_edition = true;
    $formulaire = $paiement;
}

// =====================================================================
//  Liste filtrée des paiements
// =====================================================================
$q = trim((string) ($_GET['q'] ?? ''));
$classe_filtre = (int) ($_GET['classe'] ?? 0);
$type_filtre   = (string) ($_GET['type'] ?? '');
if (!array_key_exists($type_filtre, libelles_type_frais())) {
    $type_filtre = '';
}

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
if ($type_filtre !== '') {
    $conditions[] = 'p.type_frais = ?';
    $parametres[] = $type_filtre;
}

$sql = '
    SELECT p.*, e.matricule AS eleve_matricule, e.nom AS eleve_nom, e.prenom AS eleve_prenom,
           c.libelle AS classe_libelle
    FROM paiement p
    JOIN eleve e  ON e.id_eleve = p.id_eleve
    JOIN classe c ON c.id_classe = e.id_classe'
    . ($conditions ? ' WHERE ' . implode(' AND ', $conditions) : '')
    . ' ORDER BY p.date_paiement DESC, p.id_paiement DESC';
$req = $pdo->prepare($sql);
$req->execute($parametres);
$paiements = $req->fetchAll();

$total_paiements = (int) $pdo->query('SELECT COUNT(*) FROM paiement')->fetchColumn();
$total_affiche = array_sum(array_map(static fn(array $p): float => (float) $p['montant'], $paiements));

$titre_page  = 'Paiements';
$sous_titre  = count($paiements) . ' paiement' . (count($paiements) > 1 ? 's' : '') . ' affiché' . (count($paiements) > 1 ? 's' : '') . ' sur ' . $total_paiements
    . ' · total : ' . format_montant($total_affiche);
$page_active = 'paiements';
require __DIR__ . '/includes/header.php';
?>

<?php if ($afficher_formulaire): ?>
    <section class="panneau">
        <div class="panneau-entete">
            <h2><?= $mode_edition ? 'Modifier le paiement' : 'Nouveau paiement' ?></h2>
            <a href="paiements.php" class="bouton bouton-secondaire bouton-petit">Annuler</a>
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

            <form method="post" action="paiements.php" class="formulaire" novalidate>
                <?= champ_csrf() ?>
                <input type="hidden" name="operation" value="<?= $mode_edition ? 'modifier' : 'creer' ?>">
                <?php if ($mode_edition): ?>
                    <input type="hidden" name="id_paiement" value="<?= (int) $formulaire['id_paiement'] ?>">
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
                    <label for="type_frais">Type de frais *</label>
                    <select id="type_frais" name="type_frais" required>
                        <?php foreach (libelles_type_frais() as $valeur => $libelle): ?>
                            <option value="<?= e($valeur) ?>"<?= $formulaire['type_frais'] === $valeur ? ' selected' : '' ?>><?= e($libelle) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="champ">
                    <label for="montant">Montant (FCFA) *</label>
                    <input type="text" id="montant" name="montant" inputmode="decimal" maxlength="15" value="<?= e((string) $formulaire['montant']) ?>" placeholder="Ex. 50 000" required>
                </div>
                <div class="champ">
                    <label for="date_paiement">Date du paiement *</label>
                    <input type="date" id="date_paiement" name="date_paiement" value="<?= e((string) $formulaire['date_paiement']) ?>" required>
                </div>

                <div class="formulaire-actions">
                    <button type="submit" class="bouton bouton-primaire"><?= icone('check', 16) ?><?= $mode_edition ? 'Enregistrer les modifications' : 'Enregistrer le paiement' ?></button>
                    <a href="paiements.php" class="bouton bouton-secondaire">Annuler</a>
                </div>
            </form>
        </div>
    </section>
<?php endif; ?>

<section class="panneau">
    <div class="panneau-entete">
        <h2>Liste des paiements</h2>
        <a href="paiements.php?action=nouveau" class="bouton bouton-primaire bouton-petit"><?= icone('plus', 15) ?> Nouveau paiement</a>
    </div>
    <div class="panneau-corps">
        <form method="get" action="paiements.php" class="barre-filtres">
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
                <label for="type">Type de frais</label>
                <select id="type" name="type">
                    <option value="">Tous les types</option>
                    <?php foreach (libelles_type_frais() as $valeur => $libelle): ?>
                        <option value="<?= e($valeur) ?>"<?= $type_filtre === $valeur ? ' selected' : '' ?>><?= e($libelle) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="bouton bouton-secondaire"><?= icone('recherche', 15) ?> Filtrer</button>
            <?php if ($q !== '' || $classe_filtre > 0 || $type_filtre !== ''): ?>
                <a href="paiements.php" class="bouton bouton-secondaire">Réinitialiser</a>
            <?php endif; ?>
        </form>

        <?php if ($paiements): ?>
            <div class="tableau-enveloppe">
                <table class="tableau">
                    <thead>
                        <tr>
                            <th><?= e(vocab('Eleve')) ?></th>
                            <th>Type de frais</th>
                            <th>Date</th>
                            <th class="droite">Montant</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($paiements as $p): ?>
                            <tr>
                                <td>
                                    <div class="cellule-principale"><?= e($p['eleve_nom'] . ' ' . $p['eleve_prenom']) ?></div>
                                    <div class="detail-secondaire"><?= e($p['eleve_matricule']) ?> · <?= e($p['classe_libelle']) ?></div>
                                </td>
                                <td><span class="puce"><?= e(libelle_type_frais($p['type_frais'])) ?></span></td>
                                <td class="mono"><?= e(format_date($p['date_paiement'])) ?></td>
                                <td class="droite mono"><strong><?= e(format_montant($p['montant'])) ?></strong></td>
                                <td>
                                    <div class="actions">
                                        <a href="pdf_recu.php?id=<?= (int) $p['id_paiement'] ?>" class="bouton bouton-accent bouton-petit" title="Télécharger le reçu en PDF"><?= icone('recu', 14) ?> Reçu PDF</a>
                                        <a href="paiements.php?action=modifier&id=<?= (int) $p['id_paiement'] ?>" class="bouton bouton-secondaire bouton-petit"><?= icone('modifier', 14) ?> Modifier</a>
                                        <?php if (est_admin()): ?>
                                            <form method="post" action="paiements.php" onsubmit="return confirm('Supprimer définitivement ce paiement ?');">
                                                <?= champ_csrf() ?>
                                                <input type="hidden" name="operation" value="supprimer">
                                                <input type="hidden" name="id_paiement" value="<?= (int) $p['id_paiement'] ?>">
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
            <div class="etat-vide"><?= icone('paiement', 26) ?><span>Aucun paiement ne correspond à votre recherche.</span></div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
