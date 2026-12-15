<?php
require_once __DIR__ . '/includes/init.php';
exiger_connexion();
exiger_configuration();

$pdo = db();
$erreurs = [];
$afficher_formulaire = false;
$mode_edition = false;

$classes = $pdo->query('SELECT * FROM classe ORDER BY code')->fetchAll();

$prochain_numero = (int) $pdo->query('SELECT COALESCE(MAX(id_eleve), 0) + 1 FROM eleve')->fetchColumn();
$prefixe_matricule = est_universite() ? 'ETU' : 'EL';

$formulaire = [
    'id_eleve'         => 0,
    'matricule'        => sprintf('%s-%d-%03d', $prefixe_matricule, (int) date('Y'), $prochain_numero),
    'nom'              => '',
    'prenom'           => '',
    'date_naissance'   => '',
    'sexe'             => 'M',
    'telephone'        => '',
    'date_inscription' => date('Y-m-d'),
    'id_classe'        => '',
];

// =====================================================================
//  Traitement des actions POST
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $operation = (string) ($_POST['operation'] ?? '');

    // ---------- Ajout / modification (administrateur et agent de scolarité) ----------
    if ($operation === 'creer' || $operation === 'modifier') {
        $id = (int) ($_POST['id_eleve'] ?? 0);
        $mode_edition = ($operation === 'modifier');

        $formulaire = [
            'id_eleve'         => $id,
            'matricule'        => trim((string) ($_POST['matricule'] ?? '')),
            'nom'              => trim((string) ($_POST['nom'] ?? '')),
            'prenom'           => trim((string) ($_POST['prenom'] ?? '')),
            'date_naissance'   => trim((string) ($_POST['date_naissance'] ?? '')),
            'sexe'             => (string) ($_POST['sexe'] ?? 'M'),
            'telephone'        => trim((string) ($_POST['telephone'] ?? '')),
            'date_inscription' => trim((string) ($_POST['date_inscription'] ?? '')),
            'id_classe'        => trim((string) ($_POST['id_classe'] ?? '')),
        ];

        if ($formulaire['matricule'] === '') {
            $erreurs[] = 'Le matricule est obligatoire.';
        } elseif (longueur($formulaire['matricule']) > 20) {
            $erreurs[] = 'Le matricule ne doit pas dépasser 20 caractères.';
        }
        if ($formulaire['nom'] === '') {
            $erreurs[] = 'Le nom est obligatoire.';
        } elseif (longueur($formulaire['nom']) > 50) {
            $erreurs[] = 'Le nom ne doit pas dépasser 50 caractères.';
        }
        if ($formulaire['prenom'] === '') {
            $erreurs[] = 'Le prénom est obligatoire.';
        } elseif (longueur($formulaire['prenom']) > 50) {
            $erreurs[] = 'Le prénom ne doit pas dépasser 50 caractères.';
        }
        if (!date_valide($formulaire['date_naissance'])) {
            $erreurs[] = 'La date de naissance est invalide.';
        }
        if (!date_valide($formulaire['date_inscription'])) {
            $erreurs[] = "La date d'inscription est invalide.";
        } elseif ($formulaire['date_inscription'] > date('Y-m-d')) {
            $erreurs[] = "La date d'inscription ne peut pas être dans le futur.";
        }
        if (date_valide($formulaire['date_naissance']) && date_valide($formulaire['date_inscription'])
            && $formulaire['date_naissance'] >= $formulaire['date_inscription']) {
            $erreurs[] = "La date de naissance doit être antérieure à la date d'inscription.";
        }
        if (!array_key_exists($formulaire['sexe'], libelles_sexe())) {
            $erreurs[] = 'Le sexe est invalide.';
        }
        if ($formulaire['telephone'] === '') {
            $erreurs[] = 'Le téléphone est obligatoire.';
        } elseif (longueur($formulaire['telephone']) > 20) {
            $erreurs[] = 'Le téléphone ne doit pas dépasser 20 caractères.';
        }

        $classe_choisie = null;
        if ($formulaire['id_classe'] === '') {
            $erreurs[] = 'La ' . vocab('classe') . ' est obligatoire.';
        } else {
            $req = $pdo->prepare('SELECT * FROM classe WHERE id_classe = ?');
            $req->execute([(int) $formulaire['id_classe']]);
            $classe_choisie = $req->fetch();
            if (!$classe_choisie) {
                $erreurs[] = 'La ' . vocab('classe') . ' sélectionnée est introuvable.';
            }
        }

        if ($mode_edition) {
            $verif = $pdo->prepare('SELECT COUNT(*) FROM eleve WHERE id_eleve = ?');
            $verif->execute([$id]);
            if ((int) $verif->fetchColumn() === 0) {
                $erreurs[] = "L'" . vocab('eleve') . " à modifier est introuvable.";
            }
        }

        if (!$erreurs) {
            $verif = $pdo->prepare('SELECT COUNT(*) FROM eleve WHERE matricule = ? AND id_eleve <> ?');
            $verif->execute([$formulaire['matricule'], $id]);
            if ((int) $verif->fetchColumn() > 0) {
                $erreurs[] = 'Un ' . vocab('eleve') . ' possède déjà le matricule « ' . $formulaire['matricule'] . ' ».';
            }
        }

        // RG3 : une classe ne peut pas accueillir plus d'élèves que sa capacité
        if (!$erreurs && $classe_choisie !== null) {
            $verif = $pdo->prepare('SELECT COUNT(*) FROM eleve WHERE id_classe = ? AND id_eleve <> ?');
            $verif->execute([(int) $classe_choisie['id_classe'], $id]);
            $effectif = (int) $verif->fetchColumn();
            if ($effectif >= (int) $classe_choisie['capacite']) {
                $erreurs[] = 'La ' . vocab('classe') . " {$classe_choisie['libelle']} est complète ("
                    . (int) $classe_choisie['capacite'] . ' places). Choisissez une autre ' . vocab('classe') . ' ou augmentez sa capacité.';
            }
        }

        if (!$erreurs) {
            $nom = nom_eleve($formulaire);

            if ($operation === 'creer') {
                $req = $pdo->prepare("
                    INSERT INTO eleve (matricule, nom, prenom, date_naissance, sexe, telephone, date_inscription, id_classe)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $req->execute([
                    $formulaire['matricule'],
                    $formulaire['nom'],
                    $formulaire['prenom'],
                    $formulaire['date_naissance'],
                    $formulaire['sexe'],
                    $formulaire['telephone'],
                    $formulaire['date_inscription'],
                    (int) $formulaire['id_classe'],
                ]);
                flash('succes', "L'" . vocab('eleve') . " $nom a été inscrit dans la " . vocab('classe') . " {$classe_choisie['libelle']}.");
            } else {
                $req = $pdo->prepare("
                    UPDATE eleve
                    SET matricule = ?, nom = ?, prenom = ?, date_naissance = ?, sexe = ?, telephone = ?, date_inscription = ?, id_classe = ?
                    WHERE id_eleve = ?
                ");
                $req->execute([
                    $formulaire['matricule'],
                    $formulaire['nom'],
                    $formulaire['prenom'],
                    $formulaire['date_naissance'],
                    $formulaire['sexe'],
                    $formulaire['telephone'],
                    $formulaire['date_inscription'],
                    (int) $formulaire['id_classe'],
                    $id,
                ]);
                flash('succes', "L'" . vocab('eleve') . " $nom a été modifié.");
            }

            rediriger('eleves.php');
        }

        $afficher_formulaire = true;

    // ---------- Suppression (administrateur uniquement) ----------
    } elseif ($operation === 'supprimer') {
        exiger_admin();
        $id = (int) ($_POST['id_eleve'] ?? 0);

        $req = $pdo->prepare('SELECT * FROM eleve WHERE id_eleve = ?');
        $req->execute([$id]);
        $eleve = $req->fetch();

        if (!$eleve) {
            flash('erreur', vocab('Eleve') . ' introuvable.');
        } else {
            $req = $pdo->prepare('SELECT (SELECT COUNT(*) FROM note WHERE id_eleve = ?) + (SELECT COUNT(*) FROM paiement WHERE id_eleve = ?)');
            $req->execute([$id, $id]);
            $nb_lie = (int) $req->fetchColumn();

            if ($nb_lie > 0) {
                flash('erreur', "Impossible de supprimer l'" . vocab('eleve') . ' ' . nom_eleve($eleve) . ' : des notes ou des paiements lui sont associés.');
            } else {
                $req = $pdo->prepare('DELETE FROM eleve WHERE id_eleve = ?');
                $req->execute([$id]);
                flash('succes', "L'" . vocab('eleve') . ' ' . nom_eleve($eleve) . ' a été supprimé.');
            }
        }
        rediriger('eleves.php');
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
    $req = $pdo->prepare('SELECT * FROM eleve WHERE id_eleve = ?');
    $req->execute([$id]);
    $eleve = $req->fetch();

    if (!$eleve) {
        flash('erreur', vocab('Eleve') . ' introuvable.');
        rediriger('eleves.php');
    }

    $afficher_formulaire = true;
    $mode_edition = true;
    $formulaire = $eleve;
}

// =====================================================================
//  Liste filtrée des élèves
// =====================================================================
$q = trim((string) ($_GET['q'] ?? ''));
$classe_filtre = (int) ($_GET['classe'] ?? 0);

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

$sql = '
    SELECT e.*, c.libelle AS classe_libelle, c.code AS classe_code
    FROM eleve e
    JOIN classe c ON c.id_classe = e.id_classe'
    . ($conditions ? ' WHERE ' . implode(' AND ', $conditions) : '')
    . ' ORDER BY c.code, e.nom, e.prenom';
$req = $pdo->prepare($sql);
$req->execute($parametres);
$eleves = $req->fetchAll();

$total_eleves = (int) $pdo->query('SELECT COUNT(*) FROM eleve')->fetchColumn();

$titre_page  = vocab('Eleves');
$sous_titre  = count($eleves) . ' ' . (count($eleves) > 1 ? vocab('eleves') : vocab('eleve'))
    . ' affiché' . (count($eleves) > 1 ? 's' : '') . ' sur ' . $total_eleves;
$page_active = 'eleves';
require __DIR__ . '/includes/header.php';
?>

<?php if ($afficher_formulaire): ?>
    <section class="panneau">
        <div class="panneau-entete">
            <h2><?= $mode_edition ? "Modifier l'" . e(vocab('eleve')) : (est_universite() ? 'Nouvel étudiant' : 'Nouvel élève') ?></h2>
            <a href="eleves.php" class="bouton bouton-secondaire bouton-petit">Annuler</a>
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

            <form method="post" action="eleves.php" class="formulaire" novalidate>
                <?= champ_csrf() ?>
                <input type="hidden" name="operation" value="<?= $mode_edition ? 'modifier' : 'creer' ?>">
                <?php if ($mode_edition): ?>
                    <input type="hidden" name="id_eleve" value="<?= (int) $formulaire['id_eleve'] ?>">
                <?php endif; ?>

                <div class="champ">
                    <label for="matricule">Matricule *</label>
                    <input type="text" id="matricule" name="matricule" maxlength="20" value="<?= e((string) $formulaire['matricule']) ?>" placeholder="Ex. <?= e($prefixe_matricule) ?>-2026-019" required>
                </div>
                <div class="champ">
                    <label for="id_classe"><?= e(vocab('Classe')) ?> *</label>
                    <select id="id_classe" name="id_classe" required>
                        <option value="">— Choisir une <?= e(vocab('classe')) ?> —</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= (int) $c['id_classe'] ?>"<?= (string) $formulaire['id_classe'] === (string) $c['id_classe'] ? ' selected' : '' ?>><?= e($c['libelle']) ?> (<?= e($c['annee_scolaire']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="champ">
                    <label for="nom">Nom *</label>
                    <input type="text" id="nom" name="nom" maxlength="50" value="<?= e((string) $formulaire['nom']) ?>" placeholder="Ex. AMEGAN" required>
                </div>
                <div class="champ">
                    <label for="prenom">Prénom *</label>
                    <input type="text" id="prenom" name="prenom" maxlength="50" value="<?= e((string) $formulaire['prenom']) ?>" placeholder="Ex. Kofi" required>
                </div>
                <div class="champ">
                    <label for="date_naissance">Date de naissance *</label>
                    <input type="date" id="date_naissance" name="date_naissance" value="<?= e((string) $formulaire['date_naissance']) ?>" required>
                </div>
                <div class="champ">
                    <label for="sexe">Sexe *</label>
                    <select id="sexe" name="sexe" required>
                        <?php foreach (libelles_sexe() as $valeur => $libelle): ?>
                            <option value="<?= e($valeur) ?>"<?= $formulaire['sexe'] === $valeur ? ' selected' : '' ?>><?= e($libelle) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="champ">
                    <label for="telephone">Téléphone du tuteur *</label>
                    <input type="text" id="telephone" name="telephone" maxlength="20" value="<?= e((string) $formulaire['telephone']) ?>" placeholder="Ex. 90 12 34 56" required>
                </div>
                <div class="champ">
                    <label for="date_inscription">Date d'inscription *</label>
                    <input type="date" id="date_inscription" name="date_inscription" value="<?= e((string) $formulaire['date_inscription']) ?>" required>
                </div>

                <div class="formulaire-actions">
                    <button type="submit" class="bouton bouton-primaire"><?= icone('check', 16) ?><?= $mode_edition ? 'Enregistrer les modifications' : "Inscrire l'" . e(vocab('eleve')) ?></button>
                    <a href="eleves.php" class="bouton bouton-secondaire">Annuler</a>
                </div>
            </form>
        </div>
    </section>
<?php endif; ?>

<section class="panneau">
    <div class="panneau-entete">
        <h2>Liste des <?= e(vocab('eleves')) ?></h2>
        <a href="eleves.php?action=nouveau" class="bouton bouton-primaire bouton-petit"><?= icone('plus', 15) ?> <?= est_universite() ? 'Nouvel étudiant' : 'Nouvel élève' ?></a>
    </div>
    <div class="panneau-corps">
        <form method="get" action="eleves.php" class="barre-filtres">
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
            <button type="submit" class="bouton bouton-secondaire"><?= icone('recherche', 15) ?> Filtrer</button>
            <?php if ($q !== '' || $classe_filtre > 0): ?>
                <a href="eleves.php" class="bouton bouton-secondaire">Réinitialiser</a>
            <?php endif; ?>
        </form>

        <?php if ($eleves): ?>
            <div class="tableau-enveloppe">
                <table class="tableau">
                    <thead>
                        <tr>
                            <th><?= e(vocab('Eleve')) ?></th>
                            <th><?= e(vocab('Classe')) ?></th>
                            <th>Naissance</th>
                            <th>Téléphone</th>
                            <th>Inscrit le</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($eleves as $el): ?>
                            <tr>
                                <td>
                                    <div class="cellule-principale"><?= e(nom_eleve($el)) ?></div>
                                    <div class="detail-secondaire"><?= e($el['matricule']) ?> · <?= e(libelle_sexe($el['sexe'])) ?></div>
                                </td>
                                <td><span class="puce"><?= e($el['classe_libelle']) ?></span></td>
                                <td class="mono"><?= e(format_date($el['date_naissance'])) ?></td>
                                <td class="mono"><?= e($el['telephone']) ?></td>
                                <td class="mono"><?= e(format_date($el['date_inscription'])) ?></td>
                                <td>
                                    <div class="actions">
                                        <a href="bulletin.php?id=<?= (int) $el['id_eleve'] ?>" class="bouton bouton-secondaire bouton-petit"><?= icone('bulletin', 14) ?> <?= e(vocab('Bulletin')) ?></a>
                                        <a href="eleves.php?action=modifier&id=<?= (int) $el['id_eleve'] ?>" class="bouton bouton-secondaire bouton-petit"><?= icone('modifier', 14) ?> Modifier</a>
                                        <?php if (est_admin()): ?>
                                            <form method="post" action="eleves.php" onsubmit="return confirm('Supprimer définitivement cet <?= e(vocab('eleve')) ?> ?');">
                                                <?= champ_csrf() ?>
                                                <input type="hidden" name="operation" value="supprimer">
                                                <input type="hidden" name="id_eleve" value="<?= (int) $el['id_eleve'] ?>">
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
            <div class="etat-vide"><?= icone('eleve', 26) ?><span>Aucun <?= e(vocab('eleve')) ?> ne correspond à votre recherche.</span></div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
