<?php
require_once __DIR__ . '/includes/init.php';

if (utilisateur_connecte() !== null) {
    rediriger('index.php');
}

$erreur = '';
$login_saisi = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();

    $login_saisi = trim((string) ($_POST['login'] ?? ''));
    $mot_de_passe = (string) ($_POST['mot_de_passe'] ?? '');

    if ($login_saisi === '' || $mot_de_passe === '') {
        $erreur = 'Veuillez saisir votre identifiant et votre mot de passe.';
    } else {
        $requete = db()->prepare('SELECT * FROM utilisateur WHERE login = ?');
        $requete->execute([$login_saisi]);
        $compte = $requete->fetch();

        if ($compte && password_verify($mot_de_passe, $compte['mot_de_passe'])) {
            session_regenerate_id(true);
            $_SESSION['utilisateur'] = [
                'id_utilisateur' => (int) $compte['id_utilisateur'],
                'nom_complet'    => $compte['nom_complet'],
                'login'          => $compte['login'],
                'role'           => $compte['role'],
            ];
            rediriger('index.php');
        }

        $erreur = 'Identifiant ou mot de passe incorrect.';
    }
}
?><!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion — <?= e(NOM_APPLICATION) ?></title>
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
                <li><?= icone('eleve', 17) ?><span>Élèves, classes, enseignants, matières ou UE</span></li>
                <li><?= icone('note', 17) ?><span>Notes, moyennes pondérées et bulletins</span></li>
                <li><?= icone('paiement', 17) ?><span>Paiements des frais et reçus PDF</span></li>
                <li><?= icone('telecharger', 17) ?><span>Export PDF des bulletins et des reçus</span></li>
                <li><?= icone('parametres', 17) ?><span>Préconfiguration : primaire, collège, lycée, université</span></li>
            </ul>
        </section>

        <section class="connexion-formulaire">
            <h2>Connexion</h2>
            <p class="connexion-intro">Accédez à votre espace de gestion.</p>

            <?php if ($erreur !== ''): ?>
                <div class="alerte alerte-erreur">
                    <?= icone('alerte', 18) ?><span><?= e($erreur) ?></span>
                </div>
            <?php endif; ?>

            <form method="post" action="login.php" novalidate>
                <?= champ_csrf() ?>
                <div class="champ">
                    <label for="login">Identifiant</label>
                    <input type="text" id="login" name="login" value="<?= e($login_saisi) ?>" autocomplete="username" autofocus required>
                </div>
                <div class="champ">
                    <label for="mot_de_passe">Mot de passe</label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="current-password" required>
                </div>
                <button type="submit" class="bouton bouton-primaire"><?= icone('cadenas', 17) ?> Se connecter</button>
            </form>

            <?php if (nombre_utilisateurs() === 0): ?>
                <div class="connexion-premiere">
                    <p><strong>Première utilisation ?</strong> Aucun compte n'existe encore sur cette installation.</p>
                    <a href="inscription.php" class="bouton bouton-secondaire"><?= icone('plus', 15) ?> Créer le compte administrateur</a>
                </div>
            <?php else: ?>
                <div class="connexion-separation" aria-hidden="true"><span>ou</span></div>
                <a href="inscription.php" class="bouton bouton-secondaire"><?= icone('plus', 16) ?> Créer un compte</a>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
