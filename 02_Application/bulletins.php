<?php
require_once __DIR__ . '/includes/init.php';
exiger_connexion();
exiger_configuration();

$pdo = db();
$bareme = bareme();

$classes = $pdo->query('SELECT * FROM classe ORDER BY code')->fetchAll();

// =====================================================================
//  Liste filtrée des bulletins (à partir de la vue v_moyennes_eleves)
// =====================================================================
$q = trim((string) ($_GET['q'] ?? ''));
$classe_filtre = (int) ($_GET['classe'] ?? 0);

$conditions = [];
$parametres = [];

if ($q !== '') {
    $conditions[] = '(v.matricule LIKE ? OR v.nom LIKE ? OR v.prenom LIKE ?)';
    $motif = '%' . $q . '%';
    array_push($parametres, $motif, $motif, $motif);
}
if ($classe_filtre > 0) {
    $conditions[] = 'v.id_classe = ?';
    $parametres[] = $classe_filtre;
}

$sql = '
    SELECT v.*, c.code AS classe_code, niv.libelle AS niveau_libelle
    FROM v_moyennes_eleves v
    JOIN classe c   ON c.id_classe = v.id_classe
    JOIN niveau niv ON niv.id_niveau = c.id_niveau'
    . ($conditions ? ' WHERE ' . implode(' AND ', $conditions) : '')
    . ' ORDER BY c.code, (v.moyenne_generale IS NULL), v.moyenne_generale DESC, v.nom, v.prenom';
$req = $pdo->prepare($sql);
$req->execute($parametres);
$bulletins = $req->fetchAll();

$total_eleves = (int) $pdo->query('SELECT COUNT(*) FROM eleve')->fetchColumn();
$nb_evalues = count(array_filter($bulletins, static fn(array $b): bool => (int) $b['nb_notes'] > 0));

$titre_page  = vocab('Bulletins');
$sous_titre  = count($bulletins) . ' ' . (count($bulletins) > 1 ? vocab('eleves') : vocab('eleve')) . ' sur ' . $total_eleves
    . ' · ' . $nb_evalues . ' évalué' . ($nb_evalues > 1 ? 's' : '');
$page_active = 'bulletins';
require __DIR__ . '/includes/header.php';
?>

<section class="panneau">
    <div class="panneau-entete">
        <h2><?= e(vocab('Bulletins')) ?> des <?= e(vocab('eleves')) ?></h2>
    </div>
    <div class="panneau-corps">
        <form method="get" action="bulletins.php" class="barre-filtres">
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
                <a href="bulletins.php" class="bouton bouton-secondaire">Réinitialiser</a>
            <?php endif; ?>
        </form>

        <?php if ($bulletins): ?>
            <div class="tableau-enveloppe">
                <table class="tableau">
                    <thead>
                        <tr>
                            <th><?= e(vocab('Eleve')) ?></th>
                            <th><?= e(vocab('Classe')) ?></th>
                            <th class="centre">Notes</th>
                            <th class="droite">Moyenne générale</th>
                            <th>Mention</th>
                            <th><?= e(vocab('Bulletin')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bulletins as $b): ?>
                            <?php
                            $moyenne = $b['moyenne_generale'] !== null ? (float) $b['moyenne_generale'] : null;
                            [$libelle_mention, $classe_mention] = mention($moyenne);
                            ?>
                            <tr>
                                <td>
                                    <div class="cellule-principale"><?= e($b['nom'] . ' ' . $b['prenom']) ?></div>
                                    <div class="detail-secondaire"><?= e($b['matricule']) ?></div>
                                </td>
                                <td>
                                    <span class="puce"><?= e($b['classe']) ?></span>
                                    <div class="detail-secondaire"><?= e($b['niveau_libelle']) ?></div>
                                </td>
                                <td class="centre mono"><?= (int) $b['nb_notes'] ?></td>
                                <td class="droite">
                                    <?php if ($moyenne !== null): ?>
                                        <span class="badge <?= e(classe_note($moyenne)) ?>"><?= e(format_note($moyenne)) ?> / <?= $bareme ?></span>
                                    <?php else: ?>
                                        <span class="detail-secondaire">—</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge <?= e($classe_mention) ?>"><?= e($libelle_mention) ?></span></td>
                                <td>
                                    <div class="actions">
                                        <a href="bulletin.php?id=<?= (int) $b['id_eleve'] ?>" class="bouton bouton-secondaire bouton-petit"><?= icone('bulletin', 14) ?> Voir le <?= e(vocab('bulletin')) ?></a>
                                        <a href="pdf_bulletin.php?id=<?= (int) $b['id_eleve'] ?>" class="bouton bouton-accent bouton-petit" title="Télécharger en PDF"><?= icone('telecharger', 14) ?> PDF</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="etat-vide"><?= icone('bulletin', 26) ?><span>Aucun <?= e(vocab('eleve')) ?> ne correspond à votre recherche.</span></div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
