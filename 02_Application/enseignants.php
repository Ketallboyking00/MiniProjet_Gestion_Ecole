<?php
require_once __DIR__ . '/includes/init.php';
exiger_connexion();
exiger_configuration();

$pdo = db();
$erreurs = [];
$afficher_formulaire = false;
$mode_edition = false;

$matieres = $pdo->query('SELECT * FROM matiere ORDER BY libelle')->fetchAll();
$ids_matieres = array_map(static fn(array $m): int => (int) $m['id_matiere'], $matieres);

$prochain_numero = (int) $pdo->query('SELECT COALESCE(MAX(id_enseignant), 0) + 1 FROM enseignant')->fetchColumn();

$formulaire = [
    'id_enseignant' => 0,
    'matricule'     => sprintf('ENS-%03d', $prochain_numero),
    'nom'           => '',
    'prenom'        => '',
    'telephone'     => '',
    'specialite'    => '',
    'date_embauche' => date('Y-m-d'),
    'matieres'      => [],
];

// =====================================================================
//  Traitement des actions POST
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $operation = (string) ($_POST['operation'] ?? '');

    // ---------- Ajout / modification (administrateur uniquement) ----------
    if ($operation === 'creer' || $operation === 'modifier') {
        exiger_admin();

        $id = (int) ($_POST['id_enseignant'] ?? 0);
        $mode_edition = ($operation === 'modifier');

        $choisies = array_map('intval', (array) ($_POST['matieres'] ?? []));
        $choisies = array_values(array_unique(array_intersect($choisies, $ids_matieres)));

        $formulaire = [
            'id_enseignant' => $id,
            'matricule'     => trim((string) ($_POST['matricule'] ?? '')),
            'nom'           => trim((string) ($_POST['nom'] ?? '')),
            'prenom'        => trim((string) ($_POST['prenom'] ?? '')),
            'telephone'     => trim((string) ($_POST['telephone'] ?? '')),
            'specialite'    => trim((string) ($_POST['specialite'] ?? '')),
            'date_embauche' => trim((string) ($_POST['date_embauche'] ?? '')),
            'matieres'      => $choisies,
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
        if ($formulaire['telephone'] === '') {
            $erreurs[] = 'Le téléphone est obligatoire.';
        } elseif (longueur($formulaire['telephone']) > 20) {
            $erreurs[] = 'Le téléphone ne doit pas dépasser 20 caractères.';
        }
        if ($formulaire['specialite'] === '') {
            $erreurs[] = 'La spécialité est obligatoire.';
        } elseif (longueur($formulaire['specialite']) > 60) {
            $erreurs[] = 'La spécialité ne doit pas dépasser 60 caractères.';
        }
        if (!date_valide($formulaire['date_embauche'])) {
            $erreurs[] = "La date d'embauche est invalide.";
        } elseif ($formulaire['date_embauche'] > date('Y-m-d')) {
            $erreurs[] = "La date d'embauche ne peut pas être dans le futur.";
        }

        if ($mode_edition) {
            $verif = $pdo->prepare('SELECT COUNT(*) FROM enseignant WHERE id_enseignant = ?');
            $verif->execute([$id]);
            if ((int) $verif->fetchColumn() === 0) {
                $erreurs[] = "L'enseignant à modifier est introuvable.";
            }
        }

        if (!$erreurs) {
            $verif = $pdo->prepare('SELECT COUNT(*) FROM enseignant WHERE matricule = ? AND id_enseignant <> ?');
            $verif->execute([$formulaire['matricule'], $id]);
            if ((int) $verif->fetchColumn() > 0) {
                $erreurs[] = "Un enseignant possède déjà le matricule « " . $formulaire['matricule'] . " ».";
            }
        }

        if (!$erreurs) {
            $nom = nom_enseignant($formulaire);

            $pdo->beginTransaction();
            try {
                if ($operation === 'creer') {
                    $req = $pdo->prepare("
                        INSERT INTO enseignant (matricule, nom, prenom, telephone, specialite, date_embauche)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $req->execute([
                        $formulaire['matricule'],
                        $formulaire['nom'],
                        $formulaire['prenom'],
                        $formulaire['telephone'],
                        $formulaire['specialite'],
                        $formulaire['date_embauche'],
                    ]);
                    $id = (int) $pdo->lastInsertId();
                } else {
                    $req = $pdo->prepare("
                        UPDATE enseignant
                        SET matricule = ?, nom = ?, prenom = ?, telephone = ?, specialite = ?, date_embauche = ?
                        WHERE id_enseignant = ?
                    ");
                    $req->execute([
                        $formulaire['matricule'],
                        $formulaire['nom'],
                        $formulaire['prenom'],
                        $formulaire['telephone'],
                        $formulaire['specialite'],
                        $formulaire['date_embauche'],
                        $id,
                    ]);
                }

                $req = $pdo->prepare('DELETE FROM enseigner WHERE id_enseignant = ?');
                $req->execute([$id]);

                if ($choisies) {
                    $req = $pdo->prepare('INSERT INTO enseigner (id_enseignant, id_matiere) VALUES (?, ?)');
                    foreach ($choisies as $id_matiere) {
                        $req->execute([$id, $id_matiere]);
                    }
                }

                $pdo->commit();
            } catch (Throwable $exception) {
                $pdo->rollBack();
                throw $exception;
            }

            if ($operation === 'creer') {
                flash('succes', "L'enseignant $nom a été ajouté.");
            } else {
                flash('succes', "L'enseignant $nom a été modifié.");
            }

            rediriger('enseignants.php');
        }

        $afficher_formulaire = true;

    // ---------- Suppression (administrateur uniquement) ----------
    } elseif ($operation === 'supprimer') {
        exiger_admin();
        $id = (int) ($_POST['id_enseignant'] ?? 0);

        $req = $pdo->prepare('SELECT * FROM enseignant WHERE id_enseignant = ?');
        $req->execute([$id]);
        $enseignant = $req->fetch();

        if (!$enseignant) {
            flash('erreur', 'Enseignant introuvable.');
        } else {
            $req = $pdo->prepare('SELECT libelle FROM classe WHERE id_enseignant = ? ORDER BY code');
            $req->execute([$id]);
            $classes_titulaire = $req->fetchAll(PDO::FETCH_COLUMN);

            if ($classes_titulaire) {
                flash('erreur', "Impossible de supprimer l'enseignant " . nom_enseignant($enseignant)
                    . " : il est titulaire de la classe " . implode(', ', $classes_titulaire) . ".");
            } else {
                $req = $pdo->prepare('DELETE FROM enseignant WHERE id_enseignant = ?');
                $req->execute([$id]);
                flash('succes', "L'enseignant " . nom_enseignant($enseignant) . " a été supprimé.");
            }
        }
        rediriger('enseignants.php');
    }
}

// =====================================================================
//  Affichage du formulaire (GET ?action=nouveau / ?action=modifier)
// =====================================================================
$action = (string) ($_GET['action'] ?? '');

if ($action === 'nouveau') {
    exiger_admin();
    $afficher_formulaire = true;
    $mode_edition = false;
} elseif ($action === 'modifier') {
    exiger_admin();
    $id = (int) ($_GET['id'] ?? 0);
    $req = $pdo->prepare('SELECT * FROM enseignant WHERE id_enseignant = ?');
    $req->execute([$id]);
    $enseignant = $req->fetch();

    if (!$enseignant) {
        flash('erreur', 'Enseignant introuvable.');
        rediriger('enseignants.php');
    }

    $req = $pdo->prepare('SELECT id_matiere FROM enseigner WHERE id_enseignant = ?');
    $req->execute([$id]);
    $enseignant['matieres'] = array_map('intval', $req->fetchAll(PDO::FETCH_COLUMN));

    $afficher_formulaire = true;
    $mode_edition = true;
    $formulaire = $enseignant;
}

// =====================================================================
//  Liste filtrée des enseignants
// =====================================================================
$q = trim((string) ($_GET['q'] ?? ''));

$conditions = [];
$parametres = [];

if ($q !== '') {
    $conditions[] = '(ens.matricule LIKE ? OR ens.nom LIKE ? OR ens.prenom LIKE ? OR ens.specialite LIKE ?)';
    $motif = '%' . $q . '%';
    array_push($parametres, $motif, $motif, $motif, $motif);
}

$sql = '
    SELECT ens.*,
           (SELECT GROUP_CONCAT(m.libelle ORDER BY m.libelle SEPARATOR ", ")
              FROM enseigner en
              JOIN matiere m ON m.id_matiere = en.id_matiere
             WHERE en.id_enseignant = ens.id_enseignant) AS matieres_enseignees,
           (SELECT GROUP_CONCAT(c.libelle ORDER BY c.code SEPARATOR ", ")
              FROM classe c
             WHERE c.id_enseignant = ens.id_enseignant) AS classes_titulaire
    FROM enseignant ens'
    . ($conditions ? ' WHERE ' . implode(' AND ', $conditions) : '')
    . ' ORDER BY ens.nom, ens.prenom';
$req = $pdo->prepare($sql);
$req->execute($parametres);
$enseignants = $req->fetchAll();

$total_enseignants = (int) $pdo->query('SELECT COUNT(*) FROM enseignant')->fetchColumn();

$titre_page  = 'Enseignants';
$sous_titre  = count($enseignants) . ' enseignant' . (count($enseignants) > 1 ? 's' : '') . ' affiché' . (count($enseignants) > 1 ? 's' : '') . ' sur ' . $total_enseignants;
$page_active = 'enseignants';
require __DIR__ . '/includes/header.php';
?>

<?php if ($afficher_formulaire): ?>
    <section class="panneau">
        <div class="panneau-entete">
            <h2><?= $mode_edition ? "Modifier l'enseignant" : 'Nouvel enseignant' ?></h2>
            <a href="enseignants.php" class="bouton bouton-secondaire bouton-petit">Annuler</a>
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

            <form method="post" action="enseignants.php" class="formulaire" novalidate>
                <?= champ_csrf() ?>
                <input type="hidden" name="operation" value="<?= $mode_edition ? 'modifier' : 'creer' ?>">
                <?php if ($mode_edition): ?>
                    <input type="hidden" name="id_enseignant" value="<?= (int) $formulaire['id_enseignant'] ?>">
                <?php endif; ?>

                <div class="champ">
                    <label for="matricule">Matricule *</label>
                    <input type="text" id="matricule" name="matricule" maxlength="20" value="<?= e((string) $formulaire['matricule']) ?>" placeholder="Ex. ENS-007" required>
                </div>
                <div class="champ">
                    <label for="date_embauche">Date d'embauche *</label>
                    <input type="date" id="date_embauche" name="date_embauche" value="<?= e((string) $formulaire['date_embauche']) ?>" required>
                </div>
                <div class="champ">
                    <label for="nom">Nom *</label>
                    <input type="text" id="nom" name="nom" maxlength="50" value="<?= e((string) $formulaire['nom']) ?>" placeholder="Ex. KOFFI" required>
                </div>
                <div class="champ">
                    <label for="prenom">Prénom *</label>
                    <input type="text" id="prenom" name="prenom" maxlength="50" value="<?= e((string) $formulaire['prenom']) ?>" placeholder="Ex. Mensah" required>
                </div>
                <div class="champ">
                    <label for="telephone">Téléphone *</label>
                    <input type="text" id="telephone" name="telephone" maxlength="20" value="<?= e((string) $formulaire['telephone']) ?>" placeholder="Ex. 90 12 34 56" required>
                </div>
                <div class="champ">
                    <label for="specialite">Spécialité *</label>
                    <input type="text" id="specialite" name="specialite" maxlength="60" value="<?= e((string) $formulaire['specialite']) ?>" placeholder="Ex. Mathématiques" required>
                </div>

                <div class="champ champ-large">
                    <label><?= e(vocab('Matieres')) ?> enseignées</label>
                    <?php if ($matieres): ?>
                        <div class="grille-cases">
                            <?php foreach ($matieres as $m): ?>
                                <label class="case-matiere">
                                    <input type="checkbox" name="matieres[]" value="<?= (int) $m['id_matiere'] ?>"<?= in_array((int) $m['id_matiere'], $formulaire['matieres'], true) ? ' checked' : '' ?>>
                                    <span><?= e($m['libelle']) ?> <small>(coef. <?= (int) $m['coefficient'] ?>)</small></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <span class="aide">Aucune <?= e(vocab('matiere')) ?> enregistrée : créez d'abord les <?= e(vocab('matieres')) ?>.</span>
                    <?php endif; ?>
                </div>

                <div class="formulaire-actions">
                    <button type="submit" class="bouton bouton-primaire"><?= icone('check', 16) ?><?= $mode_edition ? 'Enregistrer les modifications' : "Ajouter l'enseignant" ?></button>
                    <a href="enseignants.php" class="bouton bouton-secondaire">Annuler</a>
                </div>
            </form>
        </div>
    </section>
<?php endif; ?>

<section class="panneau">
    <div class="panneau-entete">
        <h2>Liste des enseignants</h2>
        <?php if (est_admin()): ?>
            <a href="enseignants.php?action=nouveau" class="bouton bouton-primaire bouton-petit"><?= icone('plus', 15) ?> Nouvel enseignant</a>
        <?php endif; ?>
    </div>
    <div class="panneau-corps">
        <form method="get" action="enseignants.php" class="barre-filtres">
            <div class="champ">
                <label for="q">Rechercher</label>
                <input type="text" id="q" name="q" value="<?= e($q) ?>" placeholder="Matricule, nom, spécialité…">
            </div>
            <button type="submit" class="bouton bouton-secondaire"><?= icone('recherche', 15) ?> Filtrer</button>
            <?php if ($q !== ''): ?>
                <a href="enseignants.php" class="bouton bouton-secondaire">Réinitialiser</a>
            <?php endif; ?>
        </form>

        <?php if ($enseignants): ?>
            <div class="tableau-enveloppe">
                <table class="tableau">
                    <thead>
                        <tr>
                            <th>Enseignant</th>
                            <th>Spécialité</th>
                            <th>Téléphone</th>
                            <th><?= e(vocab('Matieres')) ?> enseignées</th>
                            <th>Titulaire de</th>
                            <?php if (est_admin()): ?><th>Actions</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($enseignants as $ens): ?>
                            <tr>
                                <td>
                                    <div class="cellule-principale"><?= e(nom_enseignant($ens)) ?></div>
                                    <div class="detail-secondaire"><?= e($ens['matricule']) ?> · embauché le <?= e(format_date($ens['date_embauche'])) ?></div>
                                </td>
                                <td><?= e($ens['specialite']) ?></td>
                                <td class="mono"><?= e($ens['telephone']) ?></td>
                                <td>
                                    <?php if ($ens['matieres_enseignees']): ?>
                                        <div class="puces">
                                            <?php foreach (explode(', ', $ens['matieres_enseignees']) as $libelle_matiere): ?>
                                                <span class="puce"><?= e($libelle_matiere) ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="detail-secondaire">Aucune <?= e(vocab('matiere')) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($ens['classes_titulaire']): ?>
                                        <div class="puces">
                                            <?php foreach (explode(', ', $ens['classes_titulaire']) as $libelle_classe): ?>
                                                <span class="puce"><?= e($libelle_classe) ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="detail-secondaire">—</span>
                                    <?php endif; ?>
                                </td>
                                <?php if (est_admin()): ?>
                                    <td>
                                        <div class="actions">
                                            <a href="enseignants.php?action=modifier&id=<?= (int) $ens['id_enseignant'] ?>" class="bouton bouton-secondaire bouton-petit"><?= icone('modifier', 14) ?> Modifier</a>
                                            <form method="post" action="enseignants.php" onsubmit="return confirm('Supprimer définitivement cet enseignant ?');">
                                                <?= champ_csrf() ?>
                                                <input type="hidden" name="operation" value="supprimer">
                                                <input type="hidden" name="id_enseignant" value="<?= (int) $ens['id_enseignant'] ?>">
                                                <button type="submit" class="bouton bouton-danger bouton-petit"><?= icone('supprimer', 14) ?> Supprimer</button>
                                            </form>
                                        </div>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="etat-vide"><?= icone('enseignant', 26) ?><span>Aucun enseignant ne correspond à votre recherche.</span></div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
