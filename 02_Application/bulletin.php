<?php
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/bulletin.php';
exiger_connexion();
exiger_configuration();

$id = (int) ($_GET['id'] ?? 0);
$donnees = donnees_bulletin($id);

if ($donnees === null) {
    flash('erreur', vocab('Eleve') . ' introuvable.');
    rediriger('bulletins.php');
}

$eleve = $donnees['eleve'];
$nb_notes = $donnees['nb_notes'];
$moyenne_generale = $donnees['moyenne_generale'];
$rang = $donnees['rang'];
$total_evalues = $donnees['total_evalues'];
$matieres_eleve = $donnees['matieres'];
$notes_par_matiere = $donnees['notes_par_matiere'];
$bareme = bareme();

[$libelle_mention, $classe_mention] = mention($moyenne_generale);

$titre_page  = vocab('Bulletin') . ' de ' . nom_eleve($eleve);
$sous_titre  = $eleve['classe_libelle'] . ' · ' . (est_universite() ? 'année académique ' : 'année scolaire ') . $eleve['annee_scolaire'];
$page_active = 'bulletins';
require __DIR__ . '/includes/header.php';
?>

<section class="panneau">
    <div class="panneau-entete">
        <h2><?= e(vocab('Bulletin')) ?></h2>
        <div class="actions">
            <a href="pdf_bulletin.php?id=<?= (int) $eleve['id_eleve'] ?>" class="bouton bouton-primaire bouton-petit"><?= icone('telecharger', 14) ?> Télécharger le PDF</a>
            <button type="button" class="bouton bouton-secondaire bouton-petit" onclick="window.print()"><?= icone('imprimer', 14) ?> Imprimer</button>
            <a href="bulletins.php" class="bouton bouton-secondaire bouton-petit">Retour aux <?= e(vocab('bulletins')) ?></a>
        </div>
    </div>
    <div class="panneau-corps">
        <div class="bulletin-en-tete">
            <div>
                <div class="nom"><?= e(nom_eleve($eleve)) ?></div>
                <div class="detail-secondaire">Matricule : <?= e($eleve['matricule']) ?> · né<?= $eleve['sexe'] === 'F' ? 'e' : '' ?> le <?= e(format_date($eleve['date_naissance'])) ?> · inscrit<?= $eleve['sexe'] === 'F' ? 'e' : '' ?> le <?= e(format_date($eleve['date_inscription'])) ?></div>
                <div class="detail-secondaire">
                    <?= e(vocab('Classe')) ?> : <strong><?= e($eleve['classe_libelle']) ?></strong> (<?= e($eleve['niveau_libelle']) ?>) · <?= est_universite() ? 'année académique' : 'année scolaire' ?> <?= e($eleve['annee_scolaire']) ?>
                    <?php if ($eleve['titulaire_nom'] !== null): ?> · <?= est_universite() ? 'responsable' : 'titulaire' ?> : <?= e(trim($eleve['titulaire_prenom'] . ' ' . $eleve['titulaire_nom'])) ?><?php endif; ?>
                </div>
            </div>
            <div class="bulletin-moyenne">
                <div class="detail-secondaire">Moyenne générale</div>
                <?php if ($moyenne_generale !== null): ?>
                    <div class="valeur"><?= e(format_note($moyenne_generale)) ?> <span class="detail-secondaire">/ <?= $bareme ?></span></div>
                    <span class="badge <?= e($classe_mention) ?>"><?= e($libelle_mention) ?></span>
                    <?php if ($rang !== null): ?>
                        <div class="detail-secondaire">Rang : <?= $rang === 1 ? '1er' : $rang . 'e' ?> sur <?= $total_evalues ?> <?= e($total_evalues > 1 ? vocab('eleves') : vocab('eleve')) ?> évalué<?= $total_evalues > 1 ? 's' : '' ?></div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="valeur">—</div>
                    <span class="badge badge-gris">Non évalué</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<section class="panneau">
    <div class="panneau-entete">
        <h2>Notes par <?= e(vocab('matiere')) ?></h2>
    </div>
    <?php if ($matieres_eleve): ?>
        <div class="tableau-enveloppe">
            <table class="tableau">
                <thead>
                    <tr>
                        <th><?= e(vocab('Matiere')) ?></th>
                        <th class="centre">Coef.</th>
                        <th>Notes de l'<?= e(vocab('eleve')) ?></th>
                        <th class="droite">Moyenne / <?= $bareme ?></th>
                        <th>Appréciation</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($matieres_eleve as $m): ?>
                        <tr>
                            <td>
                                <div class="cellule-principale"><?= e($m['libelle']) ?></div>
                                <div class="detail-secondaire"><?= e($m['code']) ?></div>
                            </td>
                            <td class="centre mono"><?= (int) $m['coefficient'] ?></td>
                            <td>
                                <div class="liste-notes">
                                    <?php foreach ($notes_par_matiere[(int) $m['id_matiere']] ?? [] as $n): ?>
                                        <span class="puce"><?= e(libelle_type_evaluation($n['type_evaluation'])) ?> <?= e(format_note($n['valeur'])) ?> <small>(<?= e(date('d/m/Y', strtotime($n['date_evaluation']))) ?>)</small></span>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                            <td class="droite">
                                <span class="badge <?= e(classe_note($m['moyenne_matiere'])) ?>"><?= e(format_note($m['moyenne_matiere'])) ?> / <?= $bareme ?></span>
                            </td>
                            <td><?= e(appreciation_matiere((float) $m['moyenne_matiere'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2">Moyenne générale</td>
                        <td><?= $nb_notes ?> note<?= $nb_notes > 1 ? 's' : '' ?> · <?= count($matieres_eleve) ?> <?= e(count($matieres_eleve) > 1 ? vocab('matieres') : vocab('matiere')) ?></td>
                        <td class="droite"><span class="badge <?= e(classe_note($moyenne_generale)) ?>"><?= e(format_note($moyenne_generale)) ?> / <?= $bareme ?></span></td>
                        <td>Mention : <span class="badge <?= e($classe_mention) ?>"><?= e($libelle_mention) ?></span></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="panneau-corps">
            <p class="aide">Moyenne <?= e(vocab('de_la_matiere')) ?> = moyenne de ses notes sur <?= $bareme ?>. Moyenne générale = moyenne des notes pondérée par le coefficient de chaque <?= e(vocab('matiere')) ?> (arrondie à 2 décimales) — règle RG5. Le rang est calculé parmi les <?= e(vocab('eleves')) ?> évalués de la même <?= e(vocab('classe')) ?>.</p>
        </div>
    <?php else: ?>
        <div class="etat-vide"><?= icone('note', 26) ?><span>Aucune note enregistrée pour cet <?= e(vocab('eleve')) ?> : le <?= e(vocab('bulletin')) ?> sera disponible dès la première évaluation.</span></div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
