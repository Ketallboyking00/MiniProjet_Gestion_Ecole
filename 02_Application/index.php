<?php
require_once __DIR__ . '/includes/init.php';
exiger_connexion();
exiger_configuration();

$pdo = db();
$bareme = bareme();

// --- Statistiques générales de l'établissement ---
$stats_eleves = $pdo->query("
    SELECT COUNT(*) AS total,
           COALESCE(SUM(sexe = 'F'), 0) AS filles,
           COALESCE(SUM(sexe = 'M'), 0) AS garcons
    FROM eleve
")->fetch();

$stats_classes = $pdo->query('
    SELECT COUNT(*) AS total, COALESCE(SUM(capacite), 0) AS capacite_totale
    FROM classe
')->fetch();

$places_restantes = max(0, (int) $stats_classes['capacite_totale'] - (int) $stats_eleves['total']);

$nb_enseignants = (int) $pdo->query('SELECT COUNT(*) FROM enseignant')->fetchColumn();
$nb_matieres    = (int) $pdo->query('SELECT COUNT(*) FROM matiere')->fetchColumn();
$nb_notes       = (int) $pdo->query('SELECT COUNT(*) FROM note')->fetchColumn();

$stats_paiements = $pdo->query("
    SELECT COALESCE(SUM(montant), 0) AS total,
           COALESCE(SUM(CASE WHEN DATE_FORMAT(date_paiement, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')
                             THEN montant ELSE 0 END), 0) AS ce_mois
    FROM paiement
")->fetch();

// --- Graphique : paiements par type de frais ---
$paiements_par_type = $pdo->query('
    SELECT type_frais, SUM(montant) AS total
    FROM paiement
    GROUP BY type_frais
    ORDER BY total DESC
')->fetchAll();
$total_par_type = 0.0;
foreach ($paiements_par_type as $pt) {
    $total_par_type += (float) $pt['total'];
}
$couleurs_frais = [
    'inscription' => '#6366f1',
    'scolarite'   => '#0ea5e9',
    'cantine'     => '#f59e0b',
    'transport'   => '#10b981',
    'autre'       => '#a855f7',
];

// --- Graphique : moyenne générale par classe ---
$moyennes_classes = $pdo->query('
    SELECT c.libelle, c.code, ROUND(AVG(v.moyenne_generale), 2) AS moyenne, COUNT(*) AS effectif
    FROM v_moyennes_eleves v
    JOIN classe c ON c.id_classe = v.id_classe
    WHERE v.nb_notes > 0
    GROUP BY c.id_classe, c.libelle, c.code
    ORDER BY c.code
')->fetchAll();

// --- Effectif et taux de remplissage de chaque classe ---
$effectifs = $pdo->query('
    SELECT c.id_classe, c.code, c.libelle, niv.libelle AS niveau_libelle, c.annee_scolaire, c.capacite,
           COUNT(e.id_eleve) AS effectif,
           ens.nom AS ens_nom, ens.prenom AS ens_prenom
    FROM classe c
    JOIN niveau niv         ON niv.id_niveau = c.id_niveau
    LEFT JOIN eleve e       ON e.id_classe = c.id_classe
    LEFT JOIN enseignant ens ON ens.id_enseignant = c.id_enseignant
    GROUP BY c.id_classe, c.code, c.libelle, niv.libelle, c.annee_scolaire, c.capacite, ens.nom, ens.prenom
    ORDER BY c.code
')->fetchAll();

// --- Alertes : élèves sans note et élèves sans paiement de scolarité ---
$eleves_sans_note = $pdo->query("
    SELECT e.id_eleve, e.matricule, e.nom, e.prenom, c.libelle AS classe_libelle
    FROM eleve e
    JOIN classe c ON c.id_classe = e.id_classe
    WHERE NOT EXISTS (SELECT 1 FROM note n WHERE n.id_eleve = e.id_eleve)
    ORDER BY c.code, e.nom, e.prenom
")->fetchAll();

$eleves_sans_scolarite = $pdo->query("
    SELECT e.id_eleve, e.matricule, e.nom, e.prenom, c.libelle AS classe_libelle
    FROM eleve e
    JOIN classe c ON c.id_classe = e.id_classe
    WHERE NOT EXISTS (
        SELECT 1 FROM paiement p
        WHERE p.id_eleve = e.id_eleve AND p.type_frais = 'scolarite'
    )
    ORDER BY c.code, e.nom, e.prenom
")->fetchAll();

$nb_alertes = count($eleves_sans_note) + count($eleves_sans_scolarite);

// --- Derniers paiements ---
$derniers_paiements = $pdo->query('
    SELECT p.id_paiement, p.type_frais, p.montant, p.date_paiement,
           e.nom, e.prenom, c.libelle AS classe_libelle
    FROM paiement p
    JOIN eleve e  ON e.id_eleve = p.id_eleve
    JOIN classe c ON c.id_classe = e.id_classe
    ORDER BY p.date_paiement DESC, p.id_paiement DESC
    LIMIT 5
')->fetchAll();

// --- Dernières notes ---
$dernieres_notes = $pdo->query('
    SELECT n.id_note, n.type_evaluation, n.valeur, n.date_evaluation,
           e.nom, e.prenom, m.libelle AS matiere_libelle
    FROM note n
    JOIN eleve e   ON e.id_eleve = n.id_eleve
    JOIN matiere m ON m.id_matiere = n.id_matiere
    ORDER BY n.date_evaluation DESC, n.id_note DESC
    LIMIT 5
')->fetchAll();

// --- Meilleurs élèves (vue v_moyennes_eleves) ---
$meilleurs = $pdo->query('
    SELECT id_eleve, matricule, nom, prenom, classe, nb_notes, moyenne_generale
    FROM v_moyennes_eleves
    WHERE nb_notes > 0
    ORDER BY moyenne_generale DESC, nom, prenom
    LIMIT 5
')->fetchAll();

$total_eleves = (int) $stats_eleves['total'];

$titre_page  = 'Tableau de bord';
$sous_titre  = 'Situation de ' . (est_universite() ? "l'université" : "l'école") . ' au ' . date('d/m/Y');
$page_active = 'index';
require __DIR__ . '/includes/header.php';
?>

<div class="actions-rapides">
    <a href="eleves.php?action=nouveau" class="action-rapide">
        <span class="action-rapide-icone"><?= icone('plus', 18) ?></span>
        <span><strong>Inscrire un <?= e(vocab('eleve')) ?></strong><small>Ajouter à une <?= e(vocab('classe')) ?></small></span>
    </a>
    <a href="notes.php?action=nouveau" class="action-rapide">
        <span class="action-rapide-icone"><?= icone('note', 18) ?></span>
        <span><strong>Saisir une note</strong><small>Sur <?= $bareme ?> · interrogation, devoir, examen</small></span>
    </a>
    <a href="paiements.php?action=nouveau" class="action-rapide">
        <span class="action-rapide-icone"><?= icone('paiement', 18) ?></span>
        <span><strong>Enregistrer un paiement</strong><small>Inscription, scolarité, cantine…</small></span>
    </a>
    <a href="bulletins.php" class="action-rapide">
        <span class="action-rapide-icone"><?= icone('telecharger', 18) ?></span>
        <span><strong><?= e(vocab('Bulletins')) ?> &amp; PDF</strong><small>Consulter, imprimer, exporter</small></span>
    </a>
</div>

<div class="cartes-stats">
    <div class="carte-stat bleu">
        <div>
            <div class="libelle-stat"><?= e(vocab('Eleves')) ?> inscrits</div>
            <div class="valeur-stat"><?= $total_eleves ?></div>
            <div class="detail-stat"><?= (int) $stats_eleves['filles'] ?> fille<?= (int) $stats_eleves['filles'] > 1 ? 's' : '' ?> · <?= (int) $stats_eleves['garcons'] ?> garçon<?= (int) $stats_eleves['garcons'] > 1 ? 's' : '' ?></div>
        </div>
        <div class="icone-stat bleu"><?= icone('eleve', 21) ?></div>
    </div>

    <div class="carte-stat orange">
        <div>
            <div class="libelle-stat"><?= e(vocab('Classes')) ?></div>
            <div class="valeur-stat"><?= (int) $stats_classes['total'] ?></div>
            <div class="detail-stat"><?= $places_restantes ?> place<?= $places_restantes > 1 ? 's' : '' ?> disponible<?= $places_restantes > 1 ? 's' : '' ?> sur <?= (int) $stats_classes['capacite_totale'] ?></div>
        </div>
        <div class="icone-stat orange"><?= icone('classe', 21) ?></div>
    </div>

    <div class="carte-stat vert">
        <div>
            <div class="libelle-stat">Enseignants</div>
            <div class="valeur-stat"><?= $nb_enseignants ?></div>
            <div class="detail-stat"><?= $nb_matieres ?> <?= e(vocab('matieres')) ?> · <?= $nb_notes ?> note<?= $nb_notes > 1 ? 's' : '' ?> saisie<?= $nb_notes > 1 ? 's' : '' ?></div>
        </div>
        <div class="icone-stat vert"><?= icone('enseignant', 21) ?></div>
    </div>

    <div class="carte-stat violet">
        <div>
            <div class="libelle-stat">Paiements encaissés</div>
            <div class="valeur-stat montant"><?= e(format_montant($stats_paiements['total'])) ?></div>
            <div class="detail-stat">ce mois-ci : <?= e(format_montant($stats_paiements['ce_mois'])) ?></div>
        </div>
        <div class="icone-stat violet"><?= icone('paiement', 21) ?></div>
    </div>
</div>

<div class="grille-2 grille-graphiques">
    <section class="panneau">
        <div class="panneau-entete">
            <h2>Paiements par type de frais</h2>
            <a href="paiements.php" class="bouton bouton-secondaire bouton-petit">Voir les paiements</a>
        </div>
        <div class="panneau-corps">
            <?php if ($total_par_type > 0): ?>
                <div class="graphique-donut">
                    <div class="donut-enveloppe" role="img" aria-label="Répartition des paiements par type de frais">
                        <svg class="donut" viewBox="0 0 42 42" aria-hidden="true">
                            <circle class="donut-fond" cx="21" cy="21" r="15.9155"></circle>
                            <?php $cumul = 0; ?>
                            <?php foreach ($paiements_par_type as $pt): ?>
                                <?php
                                $total_pt = (float) $pt['total'];
                                $part = $total_pt / $total_par_type * 100;
                                $longueur = max($part - 1.2, 0.6);
                                ?>
                                <circle class="donut-seg" cx="21" cy="21" r="15.9155" pathLength="100"
                                        stroke="<?= e($couleurs_frais[$pt['type_frais']] ?? '#64748b') ?>"
                                        stroke-dasharray="<?= number_format($longueur, 2, '.', '') ?> <?= number_format(100 - $longueur, 2, '.', '') ?>"
                                        stroke-dashoffset="<?= number_format(-$cumul, 2, '.', '') ?>"></circle>
                                <?php $cumul += $part; ?>
                            <?php endforeach; ?>
                        </svg>
                        <div class="donut-centre">
                            <strong><?= e(number_format($total_par_type, 0, ',', ' ')) ?></strong>
                            <small>FCFA encaissés</small>
                        </div>
                    </div>
                    <ul class="legende-donut">
                        <?php foreach ($paiements_par_type as $pt): ?>
                            <?php
                            $total_pt = (float) $pt['total'];
                            $part = $total_pt / $total_par_type * 100;
                            ?>
                            <li>
                                <span class="pastille" style="background: <?= e($couleurs_frais[$pt['type_frais']] ?? '#64748b') ?>"></span>
                                <span class="legende-nom"><?= e(libelle_type_frais($pt['type_frais'])) ?></span>
                                <span class="legende-valeur"><?= e(format_montant($total_pt)) ?></span>
                                <span class="legende-part"><?= e(number_format($part, 1, ',', ' ')) ?> %</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php else: ?>
                <div class="etat-vide"><?= icone('paiement', 26) ?><span>Aucun paiement enregistré.</span></div>
            <?php endif; ?>
        </div>
    </section>

    <section class="panneau">
        <div class="panneau-entete">
            <h2>Moyenne par <?= e(vocab('classe')) ?></h2>
            <a href="bulletins.php" class="bouton bouton-secondaire bouton-petit">Voir les <?= e(vocab('bulletins')) ?></a>
        </div>
        <div class="panneau-corps">
            <?php if ($moyennes_classes): ?>
                <div class="barres-moyennes" role="img" aria-label="Moyenne générale par <?= e(vocab('classe')) ?> sur <?= $bareme ?>">
                    <?php foreach ($moyennes_classes as $mc): ?>
                        <?php
                        $moy = (float) $mc['moyenne'];
                        $hauteur = min(100, max(4, $moy / $bareme * 100));
                        ?>
                        <div class="colonne-moyenne" title="<?= e($mc['libelle']) ?> : <?= e(format_note($moy)) ?> / <?= $bareme ?> (<?= (int) $mc['effectif'] ?> <?= e(vocab('eleves')) ?>)">
                            <span class="colonne-valeur"><?= e(format_note($moy)) ?></span>
                            <div class="barre-moyenne-piste">
                                <div class="barre-moyenne-remplissage <?= e(str_replace('badge-', 'barre-', classe_note($moy))) ?>" style="height: <?= number_format($hauteur, 1, '.', '') ?>%"></div>
                            </div>
                            <span class="colonne-etiquette"><?= e($mc['libelle']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="etat-vide"><?= icone('bulletin', 26) ?><span>Aucune moyenne disponible : aucune note n'a encore été saisie.</span></div>
            <?php endif; ?>
        </div>
    </section>
</div>

<div class="grille-2">
    <section class="panneau">
        <div class="panneau-entete">
            <h2>Effectifs par <?= e(vocab('classe')) ?></h2>
            <a href="classes.php" class="bouton bouton-secondaire bouton-petit">Voir les <?= e(vocab('classes')) ?></a>
        </div>
        <?php if ($effectifs): ?>
            <div class="tableau-enveloppe">
                <table class="tableau">
                    <thead>
                        <tr>
                            <th><?= e(vocab('Classe')) ?></th>
                            <th>Niveau</th>
                            <th>Effectif</th>
                            <th>Titulaire</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($effectifs as $cl): ?>
                            <?php
                            $effectif  = (int) $cl['effectif'];
                            $capacite  = (int) $cl['capacite'];
                            $pourcentage = $capacite > 0 ? min(100, (int) round($effectif * 100 / $capacite)) : 0;
                            $complet = $effectif >= $capacite;
                            ?>
                            <tr>
                                <td>
                                    <div class="cellule-principale"><?= e($cl['libelle']) ?></div>
                                    <div class="detail-secondaire">Code : <?= e($cl['code']) ?> · <?= e($cl['annee_scolaire']) ?></div>
                                </td>
                                <td><?= e($cl['niveau_libelle']) ?></td>
                                <td>
                                    <div class="cellule-effectif">
                                        <div class="jauge<?= $complet ? ' jauge-pleine' : '' ?>"><span style="width: <?= $pourcentage ?>%"></span></div>
                                        <div class="detail-secondaire mono"><?= $effectif ?> / <?= $capacite ?> <?= e($capacite > 1 ? vocab('eleves') : vocab('eleve')) ?><?php if ($complet): ?> <span class="badge badge-rouge">Complet</span><?php endif; ?></div>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($cl['ens_nom'] !== null): ?>
                                        <?= e(trim($cl['ens_prenom'] . ' ' . $cl['ens_nom'])) ?>
                                    <?php else: ?>
                                        <span class="detail-secondaire">Non désigné</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="etat-vide"><?= icone('classe', 26) ?><span>Aucune <?= e(vocab('classe')) ?> enregistrée.</span></div>
        <?php endif; ?>
    </section>

    <section class="panneau">
        <div class="panneau-entete">
            <h2>Alertes scolaires</h2>
            <span class="badge <?= $nb_alertes > 0 ? 'badge-orange' : 'badge-vert' ?>"><?= $nb_alertes ?></span>
        </div>
        <div class="panneau-corps">
            <?php if ($nb_alertes === 0): ?>
                <div class="etat-vide"><?= icone('check', 26) ?><span>Aucune alerte : tous les <?= e(vocab('eleves')) ?> ont des notes et un paiement de scolarité.</span></div>
            <?php else: ?>
                <div class="liste-alertes">
                    <?php foreach ($eleves_sans_note as $el): ?>
                        <div class="element-alerte">
                            <?= icone('alerte', 18) ?>
                            <div>
                                <strong><?= e($el['nom'] . ' ' . $el['prenom']) ?> — aucune note</strong>
                                <small><?= e($el['classe_libelle']) ?> · <?= e($el['matricule']) ?> : aucune évaluation enregistrée.</small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php foreach ($eleves_sans_scolarite as $el): ?>
                        <div class="element-alerte">
                            <?= icone('alerte', 18) ?>
                            <div>
                                <strong><?= e($el['nom'] . ' ' . $el['prenom']) ?> — aucun paiement de scolarité</strong>
                                <small><?= e($el['classe_libelle']) ?> · <?= e($el['matricule']) ?> : frais de scolarité non enregistrés.</small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<div class="grille-2">
    <section class="panneau">
        <div class="panneau-entete">
            <h2>Derniers paiements</h2>
            <a href="paiements.php" class="bouton bouton-secondaire bouton-petit">Voir les paiements</a>
        </div>
        <?php if ($derniers_paiements): ?>
            <div class="tableau-enveloppe">
                <table class="tableau">
                    <thead>
                        <tr>
                            <th><?= e(vocab('Eleve')) ?></th>
                            <th>Date</th>
                            <th class="droite">Montant</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($derniers_paiements as $p): ?>
                            <tr>
                                <td>
                                    <div class="cellule-principale"><?= e($p['nom'] . ' ' . $p['prenom']) ?></div>
                                    <div class="detail-secondaire"><?= e(libelle_type_frais($p['type_frais'])) ?> · <?= e($p['classe_libelle']) ?></div>
                                </td>
                                <td class="mono"><?= e(format_date($p['date_paiement'])) ?></td>
                                <td class="droite mono"><strong><?= e(format_montant($p['montant'])) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="etat-vide"><?= icone('paiement', 26) ?><span>Aucun paiement enregistré.</span></div>
        <?php endif; ?>
    </section>

    <section class="panneau">
        <div class="panneau-entete">
            <h2>Dernières notes</h2>
            <a href="notes.php" class="bouton bouton-secondaire bouton-petit">Voir les notes</a>
        </div>
        <?php if ($dernieres_notes): ?>
            <div class="tableau-enveloppe">
                <table class="tableau">
                    <thead>
                        <tr>
                            <th><?= e(vocab('Eleve')) ?></th>
                            <th>Évaluation</th>
                            <th class="droite">Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dernieres_notes as $n): ?>
                            <tr>
                                <td class="cellule-principale"><?= e($n['nom'] . ' ' . $n['prenom']) ?></td>
                                <td>
                                    <div><?= e($n['matiere_libelle']) ?></div>
                                    <div class="detail-secondaire"><?= e(libelle_type_evaluation($n['type_evaluation'])) ?> · <?= e(format_date($n['date_evaluation'])) ?></div>
                                </td>
                                <td class="droite"><span class="badge <?= e(classe_note($n['valeur'])) ?>"><?= e(format_note($n['valeur'])) ?> / <?= $bareme ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="etat-vide"><?= icone('note', 26) ?><span>Aucune note enregistrée.</span></div>
        <?php endif; ?>
    </section>
</div>

<section class="panneau">
    <div class="panneau-entete">
        <h2>Meilleurs <?= e(vocab('eleves')) ?></h2>
        <a href="bulletins.php" class="bouton bouton-secondaire bouton-petit">Tous les <?= e(vocab('bulletins')) ?></a>
    </div>
    <?php if ($meilleurs): ?>
        <div class="tableau-enveloppe">
            <table class="tableau">
                <thead>
                    <tr>
                        <th class="centre">Rang</th>
                        <th><?= e(vocab('Eleve')) ?></th>
                        <th><?= e(vocab('Classe')) ?></th>
                        <th class="centre">Notes</th>
                        <th class="droite">Moyenne</th>
                        <th>Mention</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($meilleurs as $i => $m): ?>
                        <?php
                        $moyenne = (float) $m['moyenne_generale'];
                        [$libelle_mention, $classe_mention] = mention($moyenne);
                        ?>
                        <tr>
                            <td class="centre mono"><strong><?= $i + 1 ?></strong></td>
                            <td>
                                <div class="cellule-principale"><?= e($m['nom'] . ' ' . $m['prenom']) ?></div>
                                <div class="detail-secondaire"><?= e($m['matricule']) ?></div>
                            </td>
                            <td><span class="puce"><?= e($m['classe']) ?></span></td>
                            <td class="centre mono"><?= (int) $m['nb_notes'] ?></td>
                            <td class="droite"><span class="badge <?= e(classe_note($moyenne)) ?>"><?= e(format_note($moyenne)) ?> / <?= $bareme ?></span></td>
                            <td><span class="badge <?= e($classe_mention) ?>"><?= e($libelle_mention) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="etat-vide"><?= icone('bulletin', 26) ?><span>Aucune moyenne disponible : aucune note n'a encore été saisie.</span></div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
