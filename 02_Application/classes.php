<?php
require_once __DIR__ . '/includes/init.php';
exiger_connexion();
exiger_configuration();

$pdo = db();
$erreurs = [];
$afficher_formulaire = false;
$mode_edition = false;

$etab = etablissement();
$niveaux = niveaux_du_type(type_etablissement());
$ids_niveaux = array_map(static fn(array $n): int => (int) $n['id_niveau'], $niveaux);
$mot_annee = est_universite() ? 'Année académique' : 'Année scolaire';

$enseignants = $pdo->query('SELECT * FROM enseignant ORDER BY nom, prenom')->fetchAll();

$formulaire = [
    'id_classe'      => 0,
    'code'           => '',
    'libelle'        => '',
    'id_niveau'      => $niveaux ? (string) $niveaux[0]['id_niveau'] : '',
    'annee_scolaire' => $etab['annee_scolaire'] ?? annee_scolaire_par_defaut(),
    'capacite'       => '30',
    'id_enseignant'  => '',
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

        $id = (int) ($_POST['id_classe'] ?? 0);
        $mode_edition = ($operation === 'modifier');

        $formulaire = [
            'id_classe'      => $id,
            'code'           => trim((string) ($_POST['code'] ?? '')),
            'libelle'        => trim((string) ($_POST['libelle'] ?? '')),
            'id_niveau'      => trim((string) ($_POST['id_niveau'] ?? '')),
            'annee_scolaire' => trim((string) ($_POST['annee_scolaire'] ?? '')),
            'capacite'       => trim((string) ($_POST['capacite'] ?? '')),
            'id_enseignant'  => trim((string) ($_POST['id_enseignant'] ?? '')),
        ];

        if ($formulaire['code'] === '') {
            $erreurs[] = 'Le code est obligatoire.';
        } elseif (longueur($formulaire['code']) > 10) {
            $erreurs[] = 'Le code ne doit pas dépasser 10 caractères.';
        }
        if ($formulaire['libelle'] === '') {
            $erreurs[] = 'Le libellé est obligatoire.';
        } elseif (longueur($formulaire['libelle']) > 60) {
            $erreurs[] = 'Le libellé ne doit pas dépasser 60 caractères.';
        }
        if (!in_array((int) $formulaire['id_niveau'], $ids_niveaux, true)) {
            $erreurs[] = "Le niveau sélectionné n'appartient pas au type d'établissement configuré.";
        }
        if (!preg_match('/^(\d{4})-(\d{4})$/', $formulaire['annee_scolaire'], $m)
            || (int) $m[2] !== (int) $m[1] + 1) {
            $erreurs[] = "L'année doit être au format AAAA-AAAA (ex. 2026-2027).";
        }
        if (!preg_match('/^\d{1,2}$/', $formulaire['capacite'])
            || (int) $formulaire['capacite'] < 1 || (int) $formulaire['capacite'] > 60) {
            $erreurs[] = 'La capacité doit être un nombre entier compris entre 1 et 60.';
        }

        if ($formulaire['id_enseignant'] !== '') {
            $req = $pdo->prepare('SELECT COUNT(*) FROM enseignant WHERE id_enseignant = ?');
            $req->execute([(int) $formulaire['id_enseignant']]);
            if ((int) $req->fetchColumn() === 0) {
                $erreurs[] = 'Le professeur titulaire sélectionné est introuvable.';
                $formulaire['id_enseignant'] = '';
            }
        }

        if ($mode_edition) {
            $req = $pdo->prepare('SELECT COUNT(*) FROM classe WHERE id_classe = ?');
            $req->execute([$id]);
            if ((int) $req->fetchColumn() === 0) {
                $erreurs[] = 'La ' . vocab('classe') . ' à modifier est introuvable.';
            }
        }

        if (!$erreurs) {
            $req = $pdo->prepare('SELECT COUNT(*) FROM classe WHERE code = ? AND id_classe <> ?');
            $req->execute([$formulaire['code'], $id]);
            if ((int) $req->fetchColumn() > 0) {
                $erreurs[] = 'Une ' . vocab('classe') . ' possède déjà le code « ' . $formulaire['code'] . ' ».';
            }
        }

        // La capacité ne peut pas descendre en dessous de l'effectif actuel
        if (!$erreurs && $mode_edition) {
            $req = $pdo->prepare('SELECT COUNT(*) FROM eleve WHERE id_classe = ?');
            $req->execute([$id]);
            $effectif = (int) $req->fetchColumn();
            if ((int) $formulaire['capacite'] < $effectif) {
                $erreurs[] = "La capacité ne peut pas être inférieure à l'effectif actuel (" . $effectif . ' '
                    . ($effectif > 1 ? vocab('eleves') : vocab('eleve')) . ').';
            }
        }

        if (!$erreurs) {
            $titulaire = $formulaire['id_enseignant'] === '' ? null : (int) $formulaire['id_enseignant'];

            if ($operation === 'creer') {
                $req = $pdo->prepare("
                    INSERT INTO classe (code, libelle, id_niveau, annee_scolaire, capacite, id_enseignant)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $req->execute([
                    $formulaire['code'],
                    $formulaire['libelle'],
                    (int) $formulaire['id_niveau'],
                    $formulaire['annee_scolaire'],
                    (int) $formulaire['capacite'],
                    $titulaire,
                ]);
                flash('succes', 'La ' . vocab('classe') . " « {$formulaire['libelle']} » a été créée.");
            } else {
                $req = $pdo->prepare("
                    UPDATE classe
                    SET code = ?, libelle = ?, id_niveau = ?, annee_scolaire = ?, capacite = ?, id_enseignant = ?
                    WHERE id_classe = ?
                ");
                $req->execute([
                    $formulaire['code'],
                    $formulaire['libelle'],
                    (int) $formulaire['id_niveau'],
                    $formulaire['annee_scolaire'],
                    (int) $formulaire['capacite'],
                    $titulaire,
                    $id,
                ]);
                flash('succes', 'La ' . vocab('classe') . " « {$formulaire['libelle']} » a été modifiée.");
            }

            rediriger('classes.php');
        }

        $afficher_formulaire = true;

    // ---------- Suppression (administrateur uniquement) ----------
    } elseif ($operation === 'supprimer') {
        exiger_admin();
        $id = (int) ($_POST['id_classe'] ?? 0);

        $req = $pdo->prepare('SELECT * FROM classe WHERE id_classe = ?');
        $req->execute([$id]);
        $classe = $req->fetch();

        if (!$classe) {
            flash('erreur', vocab('Classe') . ' introuvable.');
        } else {
            $req = $pdo->prepare('SELECT COUNT(*) FROM eleve WHERE id_classe = ?');
            $req->execute([$id]);
            $nb_eleves = (int) $req->fetchColumn();

            if ($nb_eleves > 0) {
                flash('erreur', 'Impossible de supprimer la ' . vocab('classe') . " « {$classe['libelle']} » : elle contient $nb_eleves "
                    . ($nb_eleves > 1 ? vocab('eleves') : vocab('eleve')) . '.');
            } else {
                $req = $pdo->prepare('DELETE FROM classe WHERE id_classe = ?');
                $req->execute([$id]);
                flash('succes', 'La ' . vocab('classe') . " « {$classe['libelle']} » a été supprimée.");
            }
        }
        rediriger('classes.php');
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
    $req = $pdo->prepare('SELECT * FROM classe WHERE id_classe = ?');
    $req->execute([$id]);
    $classe = $req->fetch();

    if (!$classe) {
        flash('erreur', vocab('Classe') . ' introuvable.');
        rediriger('classes.php');
    }

    $afficher_formulaire = true;
    $mode_edition = true;
    $formulaire = $classe;
}

// =====================================================================
//  Liste filtrée des classes
// =====================================================================
$q = trim((string) ($_GET['q'] ?? ''));
$niveau_filtre = (int) ($_GET['niveau'] ?? 0);
if (!in_array($niveau_filtre, $ids_niveaux, true)) {
    $niveau_filtre = 0;
}

$conditions = [];
$parametres = [];

if ($q !== '') {
    $conditions[] = '(c.code LIKE ? OR c.libelle LIKE ?)';
    $motif = '%' . $q . '%';
    array_push($parametres, $motif, $motif);
}
if ($niveau_filtre > 0) {
    $conditions[] = 'c.id_niveau = ?';
    $parametres[] = $niveau_filtre;
}

$sql = '
    SELECT c.*, niv.libelle AS niveau_libelle, COUNT(e.id_eleve) AS effectif,
           ens.nom AS ens_nom, ens.prenom AS ens_prenom
    FROM classe c
    JOIN niveau niv         ON niv.id_niveau = c.id_niveau
    LEFT JOIN eleve e       ON e.id_classe = c.id_classe
    LEFT JOIN enseignant ens ON ens.id_enseignant = c.id_enseignant'
    . ($conditions ? ' WHERE ' . implode(' AND ', $conditions) : '')
    . ' GROUP BY c.id_classe, c.code, c.libelle, c.id_niveau, c.annee_scolaire, c.capacite, c.id_enseignant, niv.libelle, ens.nom, ens.prenom'
    . ' ORDER BY c.code';
$req = $pdo->prepare($sql);
$req->execute($parametres);
$classes = $req->fetchAll();

$total_classes = (int) $pdo->query('SELECT COUNT(*) FROM classe')->fetchColumn();

$titre_page  = vocab('Classes');
$sous_titre  = count($classes) . ' ' . (count($classes) > 1 ? vocab('classes') : vocab('classe'))
    . ' affichée' . (count($classes) > 1 ? 's' : '') . ' sur ' . $total_classes;
$page_active = 'classes';
require __DIR__ . '/includes/header.php';
?>

<?php if ($afficher_formulaire): ?>
    <section class="panneau">
        <div class="panneau-entete">
            <h2><?= $mode_edition ? 'Modifier la ' . e(vocab('classe')) : 'Nouvelle ' . e(vocab('classe')) ?></h2>
            <a href="classes.php" class="bouton bouton-secondaire bouton-petit">Annuler</a>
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

            <form method="post" action="classes.php" class="formulaire" novalidate>
                <?= champ_csrf() ?>
                <input type="hidden" name="operation" value="<?= $mode_edition ? 'modifier' : 'creer' ?>">
                <?php if ($mode_edition): ?>
                    <input type="hidden" name="id_classe" value="<?= (int) $formulaire['id_classe'] ?>">
                <?php endif; ?>

                <div class="champ">
                    <label for="code">Code *</label>
                    <input type="text" id="code" name="code" maxlength="10" value="<?= e((string) $formulaire['code']) ?>" placeholder="Ex. 6A" required>
                </div>
                <div class="champ">
                    <label for="libelle">Libellé *</label>
                    <input type="text" id="libelle" name="libelle" maxlength="60" value="<?= e((string) $formulaire['libelle']) ?>" placeholder="Ex. 6ème A" required>
                </div>
                <div class="champ">
                    <label for="id_niveau">Niveau *</label>
                    <select id="id_niveau" name="id_niveau" required>
                        <?php foreach ($niveaux as $n): ?>
                            <option value="<?= (int) $n['id_niveau'] ?>"<?= (string) $formulaire['id_niveau'] === (string) $n['id_niveau'] ? ' selected' : '' ?>><?= e($n['libelle']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="champ">
                    <label for="annee_scolaire"><?= e($mot_annee) ?> *</label>
                    <input type="text" id="annee_scolaire" name="annee_scolaire" maxlength="9" value="<?= e((string) $formulaire['annee_scolaire']) ?>" placeholder="Ex. 2026-2027" required>
                </div>
                <div class="champ">
                    <label for="capacite">Capacité (nombre de places) *</label>
                    <input type="number" id="capacite" name="capacite" min="1" max="60" value="<?= e((string) $formulaire['capacite']) ?>" required>
                </div>
                <div class="champ">
                    <label for="id_enseignant">Professeur titulaire</label>
                    <select id="id_enseignant" name="id_enseignant">
                        <option value="">— Aucun —</option>
                        <?php foreach ($enseignants as $ens): ?>
                            <option value="<?= (int) $ens['id_enseignant'] ?>"<?= (string) $formulaire['id_enseignant'] === (string) $ens['id_enseignant'] ? ' selected' : '' ?>><?= e(nom_enseignant($ens)) ?> — <?= e($ens['specialite']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="formulaire-actions">
                    <button type="submit" class="bouton bouton-primaire"><?= icone('check', 16) ?><?= $mode_edition ? 'Enregistrer les modifications' : 'Créer la ' . e(vocab('classe')) ?></button>
                    <a href="classes.php" class="bouton bouton-secondaire">Annuler</a>
                </div>
            </form>
        </div>
    </section>
<?php endif; ?>

<section class="panneau">
    <div class="panneau-entete">
        <h2>Liste des <?= e(vocab('classes')) ?></h2>
        <?php if (est_admin()): ?>
            <a href="classes.php?action=nouveau" class="bouton bouton-primaire bouton-petit"><?= icone('plus', 15) ?> Nouvelle <?= e(vocab('classe')) ?></a>
        <?php endif; ?>
    </div>
    <div class="panneau-corps">
        <form method="get" action="classes.php" class="barre-filtres">
            <div class="champ">
                <label for="q">Rechercher</label>
                <input type="text" id="q" name="q" value="<?= e($q) ?>" placeholder="Code ou libellé…">
            </div>
            <div class="champ champ-filtre">
                <label for="filtre_niveau">Niveau</label>
                <select id="filtre_niveau" name="niveau">
                    <option value="">Tous les niveaux</option>
                    <?php foreach ($niveaux as $n): ?>
                        <option value="<?= (int) $n['id_niveau'] ?>"<?= $niveau_filtre === (int) $n['id_niveau'] ? ' selected' : '' ?>><?= e($n['libelle']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="bouton bouton-secondaire"><?= icone('recherche', 15) ?> Filtrer</button>
            <?php if ($q !== '' || $niveau_filtre > 0): ?>
                <a href="classes.php" class="bouton bouton-secondaire">Réinitialiser</a>
            <?php endif; ?>
        </form>

        <?php if ($classes): ?>
            <div class="tableau-enveloppe">
                <table class="tableau">
                    <thead>
                        <tr>
                            <th><?= e(vocab('Classe')) ?></th>
                            <th>Niveau</th>
                            <th><?= e($mot_annee) ?></th>
                            <th>Effectif</th>
                            <th>Titulaire</th>
                            <?php if (est_admin()): ?><th>Actions</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($classes as $c): ?>
                            <?php
                            $effectif = (int) $c['effectif'];
                            $capacite = (int) $c['capacite'];
                            $complet  = $effectif >= $capacite;
                            $pct      = $capacite > 0 ? min(100, (int) round($effectif * 100 / $capacite)) : 0;
                            ?>
                            <tr>
                                <td>
                                    <div class="cellule-principale"><?= e($c['libelle']) ?></div>
                                    <div class="detail-secondaire">Code : <?= e($c['code']) ?></div>
                                </td>
                                <td><?= e($c['niveau_libelle']) ?></td>
                                <td class="mono"><?= e($c['annee_scolaire']) ?></td>
                                <td>
                                    <div class="cellule-effectif">
                                        <div class="jauge<?= $complet ? ' jauge-pleine' : '' ?>"><span style="width: <?= $pct ?>%"></span></div>
                                        <div class="detail-secondaire"><?= $effectif ?> / <?= $capacite ?> <?= e(vocab('eleves')) ?><?php if ($complet): ?> · <span class="badge badge-rouge">Complet</span><?php endif; ?></div>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($c['ens_nom'] !== null): ?>
                                        <?= e($c['ens_prenom'] . ' ' . $c['ens_nom']) ?>
                                    <?php else: ?>
                                        <span class="detail-secondaire">Non désigné</span>
                                    <?php endif; ?>
                                </td>
                                <?php if (est_admin()): ?>
                                    <td>
                                        <div class="actions">
                                            <a href="eleves.php?classe=<?= (int) $c['id_classe'] ?>" class="bouton bouton-secondaire bouton-petit"><?= icone('eleve', 14) ?> <?= e(vocab('Eleves')) ?></a>
                                            <a href="classes.php?action=modifier&id=<?= (int) $c['id_classe'] ?>" class="bouton bouton-secondaire bouton-petit"><?= icone('modifier', 14) ?> Modifier</a>
                                            <form method="post" action="classes.php" onsubmit="return confirm('Supprimer définitivement cette <?= e(vocab('classe')) ?> ?');">
                                                <?= champ_csrf() ?>
                                                <input type="hidden" name="operation" value="supprimer">
                                                <input type="hidden" name="id_classe" value="<?= (int) $c['id_classe'] ?>">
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
            <div class="etat-vide"><?= icone('classe', 26) ?><span>Aucune <?= e(vocab('classe')) ?> ne correspond à votre recherche.</span></div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
