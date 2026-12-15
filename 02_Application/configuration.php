<?php
require_once __DIR__ . '/includes/init.php';
exiger_connexion();

$pdo = db();
exiger_admin();

$etab = etablissement(true);
$types = types_etablissement();
$erreurs = [];

// =====================================================================
//  Actions POST
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $operation = (string) ($_POST['operation'] ?? '');

    if ($operation === 'configurer' && $etab === null) {
        $resultat = configurer_etablissement($_POST);
        if (!$resultat['erreurs']) {
            flash('succes', "L'établissement est configuré : {$resultat['classes']} " . (vocab('classes')) . ' et '
                . $resultat['matieres'] . ' ' . (est_universite() ? 'UE' : 'matières') . ' créées.');
            rediriger('index.php');
        }
        $erreurs = $resultat['erreurs'];

    } elseif ($operation === 'reinitialiser' && $etab !== null) {
        if (($_POST['confirmation'] ?? '') !== 'oui') {
            flash('erreur', "Cochez la case de confirmation pour réinitialiser la configuration.");
        } else {
            reinitialiser_configuration();
            flash('succes', "La configuration a été réinitialisée. Choisissez le type du nouvel établissement.");
        }
        rediriger('configuration.php');
    }
}

// =====================================================================
//  Écran 1 : assistant de première configuration (application non configurée)
// =====================================================================
if ($etab === null) {
    $tous_niveaux = tous_les_niveaux();
    $libelles_cycle = libelles_cycle();

    if ($erreurs) {
        $type_soumis = (string) ($_POST['type_etablissement'] ?? '');
        $formulaire = [
            'nom'                => trim((string) ($_POST['nom'] ?? '')),
            'type_etablissement' => isset($types[$type_soumis]) ? $type_soumis : 'secondaire',
            'annee_scolaire'     => trim((string) ($_POST['annee_scolaire'] ?? annee_scolaire_par_defaut())),
            'bareme'             => (string) ($_POST['bareme'] ?? '20'),
            'niveaux'            => array_map('intval', (array) ($_POST['niveaux'] ?? [])),
            'matieres'           => array_values(array_unique(array_map('strval', (array) ($_POST['matieres'] ?? [])))),
        ];
    } else {
        $type_defaut = 'secondaire';
        $formulaire = [
            'nom'                => '',
            'type_etablissement' => $type_defaut,
            'annee_scolaire'     => annee_scolaire_par_defaut(),
            'bareme'             => (string) $types[$type_defaut]['bareme_defaut'],
            'niveaux'            => array_map('intval', array_column(niveaux_du_type($type_defaut), 'id_niveau')),
            'matieres'           => array_column(matieres_preset($type_defaut), 'code'),
        ];
    }

    $icones_types = ['primaire' => 'matiere', 'college' => 'classe', 'lycee' => 'ecole', 'secondaire' => 'enseignant', 'universite' => 'bulletin'];
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Configuration — <?= e(NOM_APPLICATION) ?></title>
    <link rel="stylesheet" href="assets/style.css">
    <?= amorce_theme() ?>
    <script src="assets/app.js" defer></script>
</head>
<body class="page-assistant">
<header class="assistant-entete">
    <div class="assistant-entete-interieur">
        <span class="marque">
            <span class="marque-icone"><?= icone('ecole', 22) ?></span>
            <span class="marque-texte"><strong><?= e(NOM_APPLICATION) ?></strong><small>Préconfiguration</small></span>
        </span>
        <div class="assistant-utilisateur">
            <span>Connecté : <?= e(utilisateur_connecte()['nom_complet']) ?></span>
            <a href="logout.php" class="bouton bouton-secondaire bouton-petit"><?= icone('deconnexion', 14) ?> Quitter</a>
        </div>
    </div>
</header>

<main class="assistant">
    <div class="assistant-intro">
        <span class="etiquette">Première utilisation</span>
        <h1>Configurons votre établissement</h1>
        <p>Choisissez le type d'établissement : Scolaris adapte les niveaux, les matières (ou UE), le barème des notes et le vocabulaire
            (élève ou étudiant, classe ou promotion, bulletin ou relevé de notes). Tout reste modifiable ensuite.</p>
    </div>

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

    <form method="post" action="configuration.php" class="assistant-formulaire" novalidate>
        <?= champ_csrf() ?>
        <input type="hidden" name="operation" value="configurer">

        <section class="assistant-etape">
            <div class="etape-numero">1</div>
            <div class="etape-corps">
                <h2>Type d'établissement</h2>
                <p class="aide">Le type détermine les niveaux proposés, les matières par défaut et le vocabulaire des écrans.</p>
                <div class="grille-types">
                    <?php foreach ($types as $cle => $t): ?>
                        <label class="carte-type<?= $formulaire['type_etablissement'] === $cle ? ' choisie' : '' ?>">
                            <input type="radio" name="type_etablissement" value="<?= e($cle) ?>"
                                   data-bareme="<?= (int) $t['bareme_defaut'] ?>" data-cycles="<?= e(implode(' ', $t['cycles'])) ?>"
                                   <?= $formulaire['type_etablissement'] === $cle ? 'checked' : '' ?>>
                            <span class="carte-type-icone"><?= icone($icones_types[$cle] ?? 'ecole', 20) ?></span>
                            <strong><?= e($t['libelle']) ?></strong>
                            <small><?= e($t['description']) ?></small>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <section class="assistant-etape">
            <div class="etape-numero">2</div>
            <div class="etape-corps">
                <h2>Identité de l'établissement</h2>
                <div class="formulaire">
                    <div class="champ champ-large">
                        <label for="nom">Nom de l'établissement *</label>
                        <input type="text" id="nom" name="nom" maxlength="100" value="<?= e($formulaire['nom']) ?>" placeholder="Ex. Complexe scolaire Les Palmiers" required>
                    </div>
                    <div class="champ">
                        <label for="annee_scolaire" id="etiquette-annee">Année <?= $formulaire['type_etablissement'] === 'universite' ? 'académique' : 'scolaire' ?> *</label>
                        <input type="text" id="annee_scolaire" name="annee_scolaire" maxlength="9" value="<?= e($formulaire['annee_scolaire']) ?>" placeholder="2026-2027" required>
                    </div>
                    <div class="champ">
                        <label for="bareme">Barème des notes *</label>
                        <select id="bareme" name="bareme">
                            <option value="20"<?= $formulaire['bareme'] === '20' ? ' selected' : '' ?>>Notes sur 20</option>
                            <option value="10"<?= $formulaire['bareme'] === '10' ? ' selected' : '' ?>>Notes sur 10 (primaire)</option>
                        </select>
                    </div>
                </div>
            </div>
        </section>

        <section class="assistant-etape">
            <div class="etape-numero">3</div>
            <div class="etape-corps">
                <h2>Niveaux à ouvrir</h2>
                <p class="aide">Une <?= e(vocab('classe')) ?> est créée automatiquement pour chaque niveau coché. Vous pourrez en ajouter d'autres ensuite.</p>
                <div class="grille-niveaux">
                    <?php foreach ($libelles_cycle as $cycle => $libelle_cycle): ?>
                        <div class="groupe-niveaux" data-cycle="<?= e($cycle) ?>">
                            <div class="groupe-titre"><?= e($libelle_cycle) ?></div>
                            <div class="cases-niveaux">
                                <?php foreach ($tous_niveaux as $n): ?>
                                    <?php if ($n['cycle'] !== $cycle) { continue; } ?>
                                    <label class="case-niveau">
                                        <input type="checkbox" name="niveaux[]" value="<?= (int) $n['id_niveau'] ?>"<?= in_array((int) $n['id_niveau'], $formulaire['niveaux'], true) ? ' checked' : '' ?>>
                                        <span><?= e($n['libelle']) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <section class="assistant-etape">
            <div class="etape-numero">4</div>
            <div class="etape-corps">
                <h2 id="titre-matieres"><?= $formulaire['type_etablissement'] === 'universite' ? 'UE à créer' : 'Matières à créer' ?></h2>
                <p class="aide">Décochez celles que vous ne voulez pas ; coefficients et libellés restent modifiables ensuite.</p>
                <div class="grille-matieres">
                    <?php foreach ($types as $cle => $t): ?>
                        <div class="groupe-matieres" data-type="<?= e($cle) ?>">
                            <?php foreach (matieres_preset($cle) as $m): ?>
                                <label class="case-matiere">
                                    <input type="checkbox" name="matieres[]" value="<?= e($m['code']) ?>"<?= in_array($m['code'], $formulaire['matieres'], true) ? ' checked' : '' ?>>
                                    <span class="case-matiere-code"><?= e($m['code']) ?></span>
                                    <span class="case-matiere-libelle"><?= e($m['libelle']) ?><small>Coef. <?= (int) $m['coefficient'] ?></small></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <div class="assistant-actions">
            <span class="aide">La configuration peut être réinitialisée à tout moment depuis l'écran Configuration (administrateur).</span>
            <button type="submit" class="bouton bouton-primaire bouton-grand"><?= icone('check', 17) ?> Enregistrer et ouvrir l'application</button>
        </div>
    </form>
</main>

<script>
(function () {
    var radios = document.querySelectorAll('input[name="type_etablissement"]');
    var groupesNiveaux = document.querySelectorAll('.groupe-niveaux');
    var groupesMatieres = document.querySelectorAll('.groupe-matieres');
    var bareme = document.getElementById('bareme');
    var etiquetteAnnee = document.getElementById('etiquette-annee');
    var titreMatieres = document.getElementById('titre-matieres');

    function appliquer(nouveau) {
        var choisi = document.querySelector('input[name="type_etablissement"]:checked');
        if (!choisi) { return; }
        var cycles = (choisi.getAttribute('data-cycles') || '').split(' ');
        var type = choisi.value;

        document.querySelectorAll('.carte-type').forEach(function (carte) {
            carte.classList.toggle('choisie', carte.querySelector('input').checked);
        });

        groupesNiveaux.forEach(function (groupe) {
            var actif = cycles.indexOf(groupe.getAttribute('data-cycle')) !== -1;
            groupe.hidden = !actif;
            groupe.querySelectorAll('input').forEach(function (champ) {
                champ.disabled = !actif;
                if (actif && nouveau) { champ.checked = true; }
            });
        });

        groupesMatieres.forEach(function (groupe) {
            var actif = groupe.getAttribute('data-type') === type;
            groupe.hidden = !actif;
            groupe.querySelectorAll('input').forEach(function (champ) {
                champ.disabled = !actif;
                if (actif && nouveau) { champ.checked = true; }
            });
        });

        if (nouveau && bareme) {
            bareme.value = choisi.getAttribute('data-bareme') || '20';
        }
        if (etiquetteAnnee) {
            etiquetteAnnee.textContent = (type === 'universite' ? 'Année académique' : 'Année scolaire') + ' *';
        }
        if (titreMatieres) {
            titreMatieres.textContent = type === 'universite' ? 'UE à créer' : 'Matières à créer';
        }
    }

    radios.forEach(function (radio) {
        radio.addEventListener('change', function () { appliquer(true); });
    });
    appliquer(false);
})();
</script>
</body>
</html>
    <?php
    exit;
}

// =====================================================================
//  Écran 2 : configuration en place (résumé + réinitialisation)
// =====================================================================
$stats = [
    'eleves'      => (int) $pdo->query('SELECT COUNT(*) FROM eleve')->fetchColumn(),
    'classes'     => (int) $pdo->query('SELECT COUNT(*) FROM classe')->fetchColumn(),
    'enseignants' => (int) $pdo->query('SELECT COUNT(*) FROM enseignant')->fetchColumn(),
    'matieres'    => (int) $pdo->query('SELECT COUNT(*) FROM matiere')->fetchColumn(),
    'notes'       => (int) $pdo->query('SELECT COUNT(*) FROM note')->fetchColumn(),
    'paiements'   => (int) $pdo->query('SELECT COUNT(*) FROM paiement')->fetchColumn(),
];
$type_libelle = libelle_type_etablissement($etab['type_etablissement']);

$titre_page  = 'Configuration';
$sous_titre  = "Préconfiguration et paramètres de l'établissement";
$page_active = 'configuration';
require __DIR__ . '/includes/header.php';
?>

<section class="panneau">
    <div class="panneau-entete">
        <h2>Établissement configuré</h2>
        <span class="badge badge-vert"><?= icone('check', 13) ?> Opérationnel</span>
    </div>
    <div class="panneau-corps">
        <div class="grille-config">
            <div class="bloc-config">
                <span class="etiquette-config">Nom de l'établissement</span>
                <strong><?= e($etab['nom']) ?></strong>
            </div>
            <div class="bloc-config">
                <span class="etiquette-config">Type d'établissement</span>
                <strong><?= e($type_libelle) ?></strong>
            </div>
            <div class="bloc-config">
                <span class="etiquette-config">Année <?= est_universite() ? 'académique' : 'scolaire' ?></span>
                <strong><?= e($etab['annee_scolaire']) ?></strong>
            </div>
            <div class="bloc-config">
                <span class="etiquette-config">Barème des notes</span>
                <strong>Notes sur <?= (int) $etab['bareme'] ?></strong>
            </div>
            <div class="bloc-config">
                <span class="etiquette-config">Vocabulaire adapté</span>
                <strong><?= e(vocab('Eleve')) ?> · <?= e(vocab('Classe')) ?> · <?= e(vocab('matiere')) ?> · <?= e(vocab('Bulletin')) ?></strong>
            </div>
            <div class="bloc-config">
                <span class="etiquette-config">Configuré le</span>
                <strong><?= e(date('d/m/Y à H:i', strtotime($etab['date_configuration']))) ?></strong>
            </div>
        </div>
    </div>
</section>

<section class="panneau">
    <div class="panneau-entete">
        <h2>Contenu actuel de la base</h2>
    </div>
    <div class="panneau-corps">
        <div class="grille-config grille-config-chiffres">
            <div class="bloc-config"><span class="etiquette-config"><?= e(vocab('Eleves')) ?></span><strong><?= $stats['eleves'] ?></strong></div>
            <div class="bloc-config"><span class="etiquette-config"><?= e(vocab('Classes')) ?></span><strong><?= $stats['classes'] ?></strong></div>
            <div class="bloc-config"><span class="etiquette-config">Enseignants</span><strong><?= $stats['enseignants'] ?></strong></div>
            <div class="bloc-config"><span class="etiquette-config"><?= e(vocab('Matieres')) ?></span><strong><?= $stats['matieres'] ?></strong></div>
            <div class="bloc-config"><span class="etiquette-config">Notes</span><strong><?= (int) $stats['notes'] ?></strong></div>
            <div class="bloc-config"><span class="etiquette-config">Paiements</span><strong><?= (int) $stats['paiements'] ?></strong></div>
        </div>
        <p class="aide">Niveaux, <?= e(vocab('classes')) ?>, <?= e(vocab('matieres')) ?>, enseignants, <?= e(vocab('eleves')) ?>, notes et paiements se gèrent dans les écrans dédiés du menu.</p>
    </div>
</section>

<section class="panneau panneau-danger">
    <div class="panneau-entete">
        <h2>Réinitialiser la configuration</h2>
    </div>
    <div class="panneau-corps">
        <p>Pour changer de type d'établissement (par exemple passer d'une école à une université) ou repartir de zéro,
            la réinitialisation <strong>efface définitivement</strong> toutes les données : <?= e(vocab('eleves')) ?>, <?= e(vocab('classes')) ?>,
            enseignants, <?= e(vocab('matieres')) ?>, notes et paiements. L'assistant de configuration réapparaît aussitôt.</p>
        <form method="post" action="configuration.php" class="formulaire-reset" onsubmit="return confirm('Effacer définitivement toutes les données et relancer la configuration ?');">
            <?= champ_csrf() ?>
            <input type="hidden" name="operation" value="reinitialiser">
            <label class="case-confirmation">
                <input type="checkbox" name="confirmation" value="oui" required>
                <span>Je comprends que toutes les données seront définitivement effacées.</span>
            </label>
            <button type="submit" class="bouton bouton-danger"><?= icone('supprimer', 15) ?> Réinitialiser et reconfigurer</button>
        </form>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
