<?php
// Le gabarit attend : $titre_page, $page_active et éventuellement $sous_titre.
$u = utilisateur_connecte();
$titre_page  = $titre_page ?? 'Tableau de bord';
$sous_titre  = $sous_titre ?? '';
$page_active = $page_active ?? '';
$etab = etablissement();

$groupes_nav = [
    'Pilotage' => [
        ['cle' => 'index', 'libelle' => 'Tableau de bord', 'fichier' => 'index.php', 'icone' => 'grille'],
    ],
    'Gestion' => [
        ['cle' => 'eleves',      'libelle' => vocab('Eleves'),      'fichier' => 'eleves.php',      'icone' => 'eleve'],
        ['cle' => 'classes',     'libelle' => vocab('Classes'),     'fichier' => 'classes.php',     'icone' => 'classe'],
        ['cle' => 'enseignants', 'libelle' => 'Enseignants',        'fichier' => 'enseignants.php', 'icone' => 'enseignant'],
        ['cle' => 'matieres',    'libelle' => vocab('Matieres'),    'fichier' => 'matieres.php',    'icone' => 'matiere'],
        ['cle' => 'notes',       'libelle' => 'Notes',              'fichier' => 'notes.php',       'icone' => 'note'],
        ['cle' => 'paiements',   'libelle' => 'Paiements',          'fichier' => 'paiements.php',   'icone' => 'paiement'],
        ['cle' => 'bulletins',   'libelle' => vocab('Bulletins'),   'fichier' => 'bulletins.php',   'icone' => 'bulletin'],
    ],
];
if (est_admin()) {
    $groupes_nav['Système'] = [
        ['cle' => 'configuration', 'libelle' => 'Configuration', 'fichier' => 'configuration.php', 'icone' => 'parametres'],
        ['cle' => 'utilisateurs',  'libelle' => 'Utilisateurs',  'fichier' => 'utilisateurs.php',  'icone' => 'utilisateurs'],
    ];
}
?><!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre_page) ?> — <?= e(NOM_APPLICATION) ?></title>
    <link rel="stylesheet" href="assets/style.css">
    <?= amorce_theme() ?>
    <script src="assets/app.js" defer></script>
</head>
<body>
<div class="application">
    <aside class="barre-laterale">
        <div class="barre-haut">
            <a href="index.php" class="marque" title="<?= e(NOM_APPLICATION) ?>">
                <span class="marque-icone"><?= icone('ecole', 22) ?></span>
                <span class="marque-texte">
                    <strong><?= e(NOM_APPLICATION) ?></strong>
                    <small><?= e(vocab('gestion')) ?></small>
                </span>
            </a>
            <button type="button" class="bascule-barre" aria-label="Réduire ou agrandir le menu" title="Réduire ou agrandir le menu">
                <?= icone('chevron', 15) ?>
            </button>
        </div>

        <nav class="navigation" aria-label="Navigation principale">
            <?php foreach ($groupes_nav as $titre_groupe => $elements): ?>
                <div class="nav-groupe">
                    <span class="nav-titre"><?= e($titre_groupe) ?></span>
                    <?php foreach ($elements as $element): ?>
                        <a href="<?= e($element['fichier']) ?>" class="lien-nav<?= $page_active === $element['cle'] ? ' actif' : '' ?>" title="<?= e($element['libelle']) ?>">
                            <?= icone($element['icone'], 18) ?><span><?= e($element['libelle']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </nav>

        <div class="pied-barre">
            <div class="utilisateur">
                <span class="avatar"><?= e(strtoupper(substr((string) ($u['nom_complet'] ?? 'U'), 0, 1))) ?></span>
                <span class="utilisateur-texte">
                    <strong><?= e($u['nom_complet'] ?? '') ?></strong>
                    <small><?= ($u['role'] ?? '') === 'admin' ? 'Administrateur' : 'Agent de scolarité' ?></small>
                </span>
            </div>
            <a href="logout.php" class="lien-nav lien-deconnexion" title="Déconnexion"><?= icone('deconnexion', 18) ?><span>Déconnexion</span></a>
        </div>
    </aside>

    <main class="contenu">
        <header class="entete-page">
            <div>
                <h1><?= e($titre_page) ?></h1>
                <?php if ($sous_titre !== ''): ?><p class="sous-titre"><?= e($sous_titre) ?></p><?php endif; ?>
            </div>
            <div class="entete-outils">
                <button type="button" class="bascule-theme" aria-label="Changer de thème (clair ou sombre)" title="Thème clair / sombre">
                    <span class="bascule-icone bascule-lune"><?= icone('lune', 17) ?></span>
                    <span class="bascule-icone bascule-soleil"><?= icone('soleil', 17) ?></span>
                </button>
                <?php if ($etab !== null): ?>
                    <?php if (est_admin()): ?>
                        <a href="configuration.php" class="etab-chip" title="Voir la configuration de l'établissement">
                    <?php else: ?>
                        <div class="etab-chip">
                    <?php endif; ?>
                        <span class="etab-chip-icone"><?= icone('ecole', 17) ?></span>
                        <span class="etab-chip-texte">
                            <strong><?= e($etab['nom']) ?></strong>
                            <small><?= e(libelle_type_etablissement($etab['type_etablissement'])) ?> · <?= e($etab['annee_scolaire']) ?></small>
                        </span>
                    <?php if (est_admin()): ?>
                        </a>
                    <?php else: ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </header>

        <?php $messages_flash = recuperer_flash(); ?>
        <?php if ($messages_flash): ?>
            <div class="toasts" aria-live="polite">
                <?php foreach ($messages_flash as $message): ?>
                    <div class="alerte alerte-<?= e($message['type']) ?> alerte-flash">
                        <?= icone($message['type'] === 'succes' ? 'check' : 'alerte', 18) ?>
                        <span><?= e($message['message']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
