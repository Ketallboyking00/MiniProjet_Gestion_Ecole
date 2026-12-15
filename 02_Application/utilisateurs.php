<?php
require_once __DIR__ . '/includes/init.php';
exiger_connexion();
exiger_admin();
exiger_configuration();

$pdo = db();
$erreurs = [];
$formulaire = ['nom_complet' => '', 'login' => '', 'role' => 'agent'];

// =====================================================================
//  Ajout d'un compte (administrateur uniquement)
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $operation = (string) ($_POST['operation'] ?? '');

    if ($operation === 'ajouter') {
        $formulaire = [
            'nom_complet' => trim((string) ($_POST['nom_complet'] ?? '')),
            'login'       => trim((string) ($_POST['login'] ?? '')),
            'role'        => (string) ($_POST['role'] ?? 'agent'),
        ];
        $mot_de_passe = (string) ($_POST['mot_de_passe'] ?? '');
        $confirmation = (string) ($_POST['confirmation'] ?? '');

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
        if (!in_array($formulaire['role'], ['agent', 'admin'], true)) {
            $erreurs[] = 'Le rôle choisi est invalide.';
        }
        if (longueur($mot_de_passe) < 6) {
            $erreurs[] = 'Le mot de passe doit contenir au moins 6 caractères.';
        }
        if ($mot_de_passe !== $confirmation) {
            $erreurs[] = 'Les deux mots de passe ne sont pas identiques.';
        }

        if (!$erreurs) {
            $verif = $pdo->prepare('SELECT COUNT(*) FROM utilisateur WHERE login = ?');
            $verif->execute([$formulaire['login']]);
            if ((int) $verif->fetchColumn() > 0) {
                $erreurs[] = "L'identifiant « {$formulaire['login']} » est déjà utilisé.";
            }
        }

        if (!$erreurs) {
            $req = $pdo->prepare('INSERT INTO utilisateur (nom_complet, login, mot_de_passe, role) VALUES (?, ?, ?, ?)');
            $req->execute([
                $formulaire['nom_complet'],
                $formulaire['login'],
                password_hash($mot_de_passe, PASSWORD_DEFAULT),
                $formulaire['role'],
            ]);
            $libelle_role = $formulaire['role'] === 'admin' ? 'administrateur' : 'agent de scolarité';
            flash('succes', "Le compte {$libelle_role} de {$formulaire['nom_complet']} ({$formulaire['login']}) a été créé.");
            rediriger('utilisateurs.php');
        }
    }
}

// =====================================================================
//  Liste des comptes de connexion
// =====================================================================
$utilisateurs = $pdo->query('SELECT * FROM utilisateur ORDER BY id_utilisateur')->fetchAll();
$mon_id = (int) (utilisateur_connecte()['id_utilisateur'] ?? 0);

$titre_page  = 'Utilisateurs';
$sous_titre  = count($utilisateurs) . ' compte' . (count($utilisateurs) > 1 ? 's' : '') . ' de connexion';
$page_active = 'utilisateurs';
require __DIR__ . '/includes/header.php';
?>

<section class="panneau">
    <div class="panneau-entete">
        <h2>Comptes de connexion</h2>
        <span class="badge badge-gris"><?= count($utilisateurs) ?> compte<?= count($utilisateurs) > 1 ? 's' : '' ?></span>
    </div>
    <div class="tableau-enveloppe">
        <table class="tableau">
            <thead>
                <tr>
                    <th>Nom complet</th>
                    <th>Identifiant</th>
                    <th>Rôle</th>
                    <th>Créé le</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($utilisateurs as $compte): ?>
                    <tr>
                        <td>
                            <div class="cellule-utilisateur">
                                <span class="avatar-utilisateur"><?= e(mb_strtoupper(mb_substr($compte['nom_complet'], 0, 1))) ?></span>
                                <div>
                                    <div class="cellule-principale"><?= e($compte['nom_complet']) ?></div>
                                    <?php if ((int) $compte['id_utilisateur'] === $mon_id): ?>
                                        <div class="detail-secondaire">Votre compte</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td class="mono"><?= e($compte['login']) ?></td>
                        <td>
                            <?php if ($compte['role'] === 'admin'): ?>
                                <span class="badge badge-bleu">Administrateur</span>
                            <?php else: ?>
                                <span class="badge badge-gris">Agent de scolarité</span>
                            <?php endif; ?>
                        </td>
                        <td class="mono"><?= e(format_date($compte['date_creation'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panneau" id="ajouter">
    <div class="panneau-entete">
        <h2>Ajouter un compte</h2>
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

        <form method="post" action="utilisateurs.php#ajouter" class="formulaire" novalidate>
            <?= champ_csrf() ?>
            <input type="hidden" name="operation" value="ajouter">

            <div class="champ champ-large">
                <label for="nom_complet">Nom complet *</label>
                <input type="text" id="nom_complet" name="nom_complet" maxlength="100" value="<?= e($formulaire['nom_complet']) ?>" placeholder="Ex. Akouvi DZIGBODI" required>
            </div>
            <div class="champ">
                <label for="login">Identifiant *</label>
                <input type="text" id="login" name="login" maxlength="50" value="<?= e($formulaire['login']) ?>" placeholder="Ex. a.dzigbodi" required>
                <span class="aide">3 à 50 caractères : lettres, chiffres, point, tiret ou souligné.</span>
            </div>
            <div class="champ">
                <label for="role">Rôle *</label>
                <select id="role" name="role" required>
                    <option value="agent"<?= $formulaire['role'] === 'agent' ? ' selected' : '' ?>>Agent de scolarité</option>
                    <option value="admin"<?= $formulaire['role'] === 'admin' ? ' selected' : '' ?>>Administrateur</option>
                </select>
                <span class="aide">L'agent gère élèves, notes, paiements et bulletins ; l'administrateur gère aussi la configuration et les utilisateurs.</span>
            </div>
            <div class="champ">
                <label for="mot_de_passe">Mot de passe *</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" minlength="6" autocomplete="new-password" required>
                <span class="aide">6 caractères au minimum.</span>
            </div>
            <div class="champ">
                <label for="confirmation">Confirmer le mot de passe *</label>
                <input type="password" id="confirmation" name="confirmation" minlength="6" autocomplete="new-password" required>
            </div>

            <div class="formulaire-actions">
                <button type="submit" class="bouton bouton-primaire"><?= icone('plus', 16) ?> Ajouter le compte</button>
            </div>
        </form>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
