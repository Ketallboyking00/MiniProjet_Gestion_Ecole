<?php
require_once __DIR__ . '/includes/init.php';

if (utilisateur_connecte() !== null) {
    rediriger('index.php');
}

// La création de compte n'est ouverte que sur une installation sans aucun compte
if (nombre_utilisateurs() > 0) {
    http_response_code(403);
    ?><!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Création de compte fermée — <?= e(NOM_APPLICATION) ?></title>
    <link rel="stylesheet" href="assets/style.css">
    <?= amorce_theme() ?>
    <script src="assets/app.js" defer></script>
</head>
<body class="page-centree">
    <main class="carte-message">
        <span class="marque-icone"><?= icone('ecole', 26) ?></span>
        <h1>Création de compte fermée</h1>
        <p>Un compte administrateur existe déjà sur cette installation. Vous souhaitez un compte (agent de scolarité ou administrateur)&nbsp;? Demandez à l'administrateur de votre établissement de le créer depuis l'écran « Utilisateurs ».</p>
        <a href="login.php" class="bouton bouton-primaire"><?= icone('cadenas', 16) ?> Aller à la connexion</a>
    </main>
</body>
</html>
<?php
    exit;
}

$erreurs = [];
$formulaire = ['nom_complet' => '', 'login' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();

    $formulaire['nom_complet'] = trim((string) ($_POST['nom_complet'] ?? ''));
    $formulaire['login']       = trim((string) ($_POST['login'] ?? ''));
    $mot_de_passe  = (string) ($_POST['mot_de_passe'] ?? '');
    $confirmation  = (string) ($_POST['confirmation'] ?? '');

    if ($formulaire['nom_complet'] === '') {
        $erreurs[] = 'Le nom complet est obligatoire.';
    } elseif (longueur($formulaire['nom_complet']) > 100) {
        $erreurs[] = 'Le nom complet ne doit pas dépasser 100 caractères.';
    }
    if ($formulaire['login'] === '') {
        $erreurs[] = "L'identifiant est obligatoire.";
    } elseif (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $formulaire['login'])) {
        $erreurs[] = "L'identifiant doit contenir 3 à 50 caractères : lettres, chiffres, point, tiret ou souligné (sans espace).";
    }
    if (longueur($mot_de_passe) < 6) {
        $erreurs[] = 'Le mot de passe doit contenir au moins 6 caractères.';
    }
    if ($mot_de_passe !== $confirmation) {
        $erreurs[] = 'Les deux mots de passe ne sont pas identiques.';
    }

    if (!$erreurs) {
        $pdo = db();
        $req = $pdo->prepare("INSERT INTO utilisateur (nom_complet, login, mot_de_passe, role) VALUES (?, ?, ?, 'admin')");
        $req->execute([$formulaire['nom_complet'], $formulaire['login'], password_hash($mot_de_passe, PASSWORD_DEFAULT)]);

        session_regenerate_id(true);
        $_SESSION['utilisateur'] = [
            'id_utilisateur' => (int) $pdo->lastInsertId(),
            'nom_complet'    => $formulaire['nom_complet'],
            'login'          => $formulaire['login'],
            'role'           => 'admin',
        ];
        flash('succes', 'Votre compte administrateur a été créé. Configurons maintenant votre établissement.');
        rediriger('index.php');
    }
}
?><!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Créer le compte administrateur — <?= e(NOM_APPLICATION) ?></title>
    <link rel="stylesheet" href="assets/style.css">
    <?= amorce_theme() ?>
    <script src="assets/app.js" defer></script>
</head>
<body class="page-connexion">
    <main class="carte-connexion">
        <section class="connexion-marque">
            <span class="marque-icone"><?= icone('ecole', 26) ?></span>
            <div>
                <h1><?= e(NOM_APPLICATION) ?></h1>
                <p>Gestion scolaire et universitaire</p>
            </div>
            <ul class="connexion-atouts">
                <li><?= icone('utilisateurs', 17) ?><span>Un compte administrateur, puis autant d'agents que nécessaire</span></li>
                <li><?= icone('parametres', 17) ?><span>Préconfiguration : primaire, collège, lycée, université</span></li>
                <li><?= icone('eleve', 17) ?><span>Élèves, classes, enseignants, matières ou UE</span></li>
                <li><?= icone('note', 17) ?><span>Notes, moyennes pondérées et bulletins</span></li>
                <li><?= icone('telecharger', 17) ?><span>Export PDF des bulletins et des reçus</span></li>
            </ul>
        </section>

        <section class="connexion-formulaire">
            <h2>Créer le compte administrateur</h2>
            <p class="connexion-intro">Première utilisation : créez le compte administrateur de votre établissement. Les agents de scolarité pourront être ajoutés ensuite depuis l'écran Utilisateurs.</p>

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

            <form method="post" action="inscription.php" novalidate>
                <?= champ_csrf() ?>
                <div class="champ">
                    <label for="nom_complet">Nom complet</label>
                    <input type="text" id="nom_complet" name="nom_complet" maxlength="100" value="<?= e($formulaire['nom_complet']) ?>" placeholder="Ex. Kossi MENSAH" autocomplete="name" autofocus required>
                </div>
                <div class="champ">
                    <label for="login">Identifiant</label>
                    <input type="text" id="login" name="login" maxlength="50" value="<?= e($formulaire['login']) ?>" placeholder="Ex. k.mensah" autocomplete="username" required>
                </div>
                <div class="champ">
                    <label for="mot_de_passe">Mot de passe</label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" minlength="6" autocomplete="new-password" required>
                </div>
                <div class="champ">
                    <label for="confirmation">Confirmer le mot de passe</label>
                    <input type="password" id="confirmation" name="confirmation" minlength="6" autocomplete="new-password" required>
                </div>
                <button type="submit" class="bouton bouton-primaire"><?= icone('check', 17) ?> Créer mon compte</button>
            </form>

            <p class="connexion-lien">Vous avez déjà un compte ? <a href="login.php">Se connecter</a></p>
        </section>
    </main>
</body>
</html>
