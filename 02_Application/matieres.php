<?php
require_once __DIR__ . '/includes/init.php';
exiger_connexion();
exiger_configuration();

$pdo = db();
$bareme = bareme();
$erreurs = [];
$afficher_formulaire = false;
$mode_edition = false;

$formulaire = [
    'id_matiere'  => 0,
    'code'        => '',
    'libelle'     => '',
    'coefficient' => '1',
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

        $id = (int) ($_POST['id_matiere'] ?? 0);
        $mode_edition = ($operation === 'modifier');

        $formulaire = [
            'id_matiere'  => $id,
            'code'        => strtoupper(trim((string) ($_POST['code'] ?? ''))),
            'libelle'     => trim((string) ($_POST['libelle'] ?? '')),
            'coefficient' => trim((string) ($_POST['coefficient'] ?? '')),
        ];

        if ($formulaire['code'] === '') {
            $erreurs[] = 'Le code est obligatoire.';
        } elseif (!preg_match('/^[A-Z0-9]{2,10}$/', $formulaire['code'])) {
            $erreurs[] = 'Le code doit contenir 2 à 10 lettres majuscules ou chiffres (sans espace ni accent).';
        }
        if ($formulaire['libelle'] === '') {
            $erreurs[] = 'Le libellé est obligatoire.';
        } elseif (longueur($formulaire['libelle']) > 60) {
            $erreurs[] = 'Le libellé ne doit pas dépasser 60 caractères.';
        }
        if (!preg_match('/^\d{1,2}$/', $formulaire['coefficient'])
            || (int) $formulaire['coefficient'] < 1
            || (int) $formulaire['coefficient'] > 10) {
            $erreurs[] = 'Le coefficient doit être un nombre entier compris entre 1 et 10.';
        }

        if ($mode_edition) {
            $verif = $pdo->prepare('SELECT COUNT(*) FROM matiere WHERE id_matiere = ?');
            $verif->execute([$id]);
            if ((int) $verif->fetchColumn() === 0) {
                $erreurs[] = vocab('La_matiere') . ' à modifier est introuvable.';
            }
        }

        if (!$erreurs) {
            $verif = $pdo->prepare('SELECT COUNT(*) FROM matiere WHERE code = ? AND id_matiere <> ?');
            $verif->execute([$formulaire['code'], $id]);
            if ((int) $verif->fetchColumn() > 0) {
                $erreurs[] = 'Une ' . vocab('matiere') . ' possède déjà le code « ' . $formulaire['code'] . ' ».';
            }
        }

        if (!$erreurs) {
            if ($operation === 'creer') {
                $req = $pdo->prepare('INSERT INTO matiere (code, libelle, coefficient) VALUES (?, ?, ?)');
                $req->execute([$formulaire['code'], $formulaire['libelle'], (int) $formulaire['coefficient']]);
                flash('succes', vocab('La_matiere') . " {$formulaire['libelle']} a été ajoutée.");
            } else {
                $req = $pdo->prepare('UPDATE matiere SET code = ?, libelle = ?, coefficient = ? WHERE id_matiere = ?');
                $req->execute([$formulaire['code'], $formulaire['libelle'], (int) $formulaire['coefficient'], $id]);
                flash('succes', vocab('La_matiere') . " {$formulaire['libelle']} a été modifiée.");
            }

            rediriger('matieres.php');
        }

        $afficher_formulaire = true;

    // ---------- Suppression (administrateur uniquement) ----------
    } elseif ($operation === 'supprimer') {
        exiger_admin();
        $id = (int) ($_POST['id_matiere'] ?? 0);

        $req = $pdo->prepare('SELECT * FROM matiere WHERE id_matiere = ?');
        $req->execute([$id]);
        $matiere = $req->fetch();

        if (!$matiere) {
            flash('erreur', vocab('Matiere') . ' introuvable.');
        } else {
            $req = $pdo->prepare('SELECT COUNT(*) FROM note WHERE id_matiere = ?');
            $req->execute([$id]);
            $nb_notes = (int) $req->fetchColumn();

            if ($nb_notes > 0) {
                flash('erreur', 'Impossible de supprimer ' . vocab('la_matiere') . " {$matiere['libelle']} : $nb_notes note(s) lui sont associées.");
            } else {
                $req = $pdo->prepare('DELETE FROM matiere WHERE id_matiere = ?');
                $req->execute([$id]);
                flash('succes', vocab('La_matiere') . " {$matiere['libelle']} a été supprimée.");
            }
        }
        rediriger('matieres.php');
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
    $req = $pdo->prepare('SELECT * FROM matiere WHERE id_matiere = ?');
    $req->execute([$id]);
    $matiere = $req->fetch();

    if (!$matiere) {
        flash('erreur', vocab('Matiere') . ' introuvable.');
        rediriger('matieres.php');
    }

    $afficher_formulaire = true;
    $mode_edition = true;
    $formulaire = $matiere;
}

// =====================================================================
//  Liste filtrée des matières
// =====================================================================
$q = trim((string) ($_GET['q'] ?? ''));

$conditions = [];
$parametres = [];

if ($q !== '') {
    $conditions[] = '(m.code LIKE ? OR m.libelle LIKE ?)';
    $motif = '%' . $q . '%';
    array_push($parametres, $motif, $motif);
}

$sql = '
    SELECT m.*,
           (SELECT COUNT(*) FROM enseigner en WHERE en.id_matiere = m.id_matiere) AS nb_enseignants,
           (SELECT COUNT(*) FROM note n WHERE n.id_matiere = m.id_matiere) AS nb_notes,
           (SELECT ROUND(AVG(n.valeur), 2) FROM note n WHERE n.id_matiere = m.id_matiere) AS moyenne
    FROM matiere m'
    . ($conditions ? ' WHERE ' . implode(' AND ', $conditions) : '')
    . ' ORDER BY m.libelle';
$req = $pdo->prepare($sql);
$req->execute($parametres);
$matieres = $req->fetchAll();

$total_matieres = (int) $pdo->query('SELECT COUNT(*) FROM matiere')->fetchColumn();

$titre_page  = vocab('Matieres');
$sous_titre  = count($matieres) . ' ' . (count($matieres) > 1 ? vocab('matieres') : vocab('matiere')) . ' ' . (count($matieres) > 1 ? 'affichées' : 'affichée') . ' sur ' . $total_matieres;
$page_active = 'matieres';
require __DIR__ . '/includes/header.php';
?>

<?php if ($afficher_formulaire): ?>
    <section class="panneau">
        <div class="panneau-entete">
            <h2><?= $mode_edition ? 'Modifier ' . e(vocab('la_matiere')) : (est_universite() ? 'Nouvelle UE' : 'Nouvelle matière') ?></h2>
            <a href="matieres.php" class="bouton bouton-secondaire bouton-petit">Annuler</a>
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

            <form method="post" action="matieres.php" class="formulaire" novalidate>
                <?= champ_csrf() ?>
                <input type="hidden" name="operation" value="<?= $mode_edition ? 'modifier' : 'creer' ?>">
                <?php if ($mode_edition): ?>
                    <input type="hidden" name="id_matiere" value="<?= (int) $formulaire['id_matiere'] ?>">
                <?php endif; ?>

                <div class="champ">
                    <label for="code">Code *</label>
                    <input type="text" id="code" name="code" maxlength="10" value="<?= e((string) $formulaire['code']) ?>" placeholder="Ex. PHILO" required>
                </div>
                <div class="champ">
                    <label for="coefficient">Coefficient *</label>
                    <input type="number" id="coefficient" name="coefficient" min="1" max="10" value="<?= e((string) $formulaire['coefficient']) ?>" required>
                </div>
                <div class="champ champ-large">
                    <label for="libelle">Libellé *</label>
                    <input type="text" id="libelle" name="libelle" maxlength="60" value="<?= e((string) $formulaire['libelle']) ?>" placeholder="Ex. Philosophie" required>
                </div>
                <div class="champ champ-large">
                    <span class="aide">Le coefficient (1 à 10) sert à pondérer la moyenne générale de l'<?= e(vocab('eleve')) ?> dans <?= e(vocab('cette_matiere')) ?>.</span>
                </div>

                <div class="formulaire-actions">
                    <button type="submit" class="bouton bouton-primaire"><?= icone('check', 16) ?><?= $mode_edition ? 'Enregistrer les modifications' : (est_universite() ? "Ajouter l'UE" : 'Ajouter la matière') ?></button>
                    <a href="matieres.php" class="bouton bouton-secondaire">Annuler</a>
                </div>
            </form>
        </div>
    </section>
<?php endif; ?>

<section class="panneau">
    <div class="panneau-entete">
        <h2>Liste des <?= e(vocab('matieres')) ?></h2>
        <?php if (est_admin()): ?>
            <a href="matieres.php?action=nouveau" class="bouton bouton-primaire bouton-petit"><?= icone('plus', 15) ?> <?= est_universite() ? 'Nouvelle UE' : 'Nouvelle matière' ?></a>
        <?php endif; ?>
    </div>
    <div class="panneau-corps">
        <form method="get" action="matieres.php" class="barre-filtres">
            <div class="champ">
                <label for="q">Rechercher</label>
                <input type="text" id="q" name="q" value="<?= e($q) ?>" placeholder="Code, libellé…">
            </div>
            <button type="submit" class="bouton bouton-secondaire"><?= icone('recherche', 15) ?> Filtrer</button>
            <?php if ($q !== ''): ?>
                <a href="matieres.php" class="bouton bouton-secondaire">Réinitialiser</a>
            <?php endif; ?>
        </form>

        <?php if ($matieres): ?>
            <div class="tableau-enveloppe">
                <table class="tableau">
                    <thead>
                        <tr>
                            <th><?= e(vocab('Matiere')) ?></th>
                            <th class="centre">Coefficient</th>
                            <th class="centre">Enseignants</th>
                            <th class="centre">Notes saisies</th>
                            <th class="droite">Moyenne</th>
                            <?php if (est_admin()): ?><th>Actions</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($matieres as $m): ?>
                            <tr>
                                <td>
                                    <div class="cellule-principale"><?= e($m['libelle']) ?></div>
                                    <div class="detail-secondaire">Code : <?= e($m['code']) ?></div>
                                </td>
                                <td class="centre mono"><?= (int) $m['coefficient'] ?></td>
                                <td class="centre mono"><?= (int) $m['nb_enseignants'] ?></td>
                                <td class="centre mono"><?= (int) $m['nb_notes'] ?></td>
                                <td class="droite">
                                    <?php if ($m['moyenne'] !== null): ?>
                                        <span class="badge <?= e(classe_note($m['moyenne'])) ?>"><?= e(format_note($m['moyenne'])) ?> / <?= $bareme ?></span>
                                    <?php else: ?>
                                        <span class="detail-secondaire">—</span>
                                    <?php endif; ?>
                                </td>
                                <?php if (est_admin()): ?>
                                    <td>
                                        <div class="actions">
                                            <a href="matieres.php?action=modifier&id=<?= (int) $m['id_matiere'] ?>" class="bouton bouton-secondaire bouton-petit"><?= icone('modifier', 14) ?> Modifier</a>
                                            <form method="post" action="matieres.php" onsubmit="return confirm('Supprimer définitivement <?= e(vocab('cette_matiere')) ?> ?');">
                                                <?= champ_csrf() ?>
                                                <input type="hidden" name="operation" value="supprimer">
                                                <input type="hidden" name="id_matiere" value="<?= (int) $m['id_matiere'] ?>">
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
            <div class="etat-vide"><?= icone('matiere', 26) ?><span>Aucune <?= e(vocab('matiere')) ?> ne correspond à votre recherche.</span></div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
