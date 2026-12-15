<?php
// =====================================================================
//  Préconfiguration de l'établissement : type (primaire, collège,
//  lycée, collège & lycée, université), niveaux, matières (UE),
//  barème des notes et vocabulaire adapté.
// =====================================================================

// Ligne unique de la table etablissement (null tant que l'assistant n'a pas été validé)
function etablissement(bool $rafraichir = false): ?array
{
    static $cache = false;
    if ($rafraichir) {
        $cache = false;
    }
    if ($cache === false) {
        $ligne = db()->query('SELECT * FROM etablissement WHERE id_etablissement = 1')->fetch();
        $cache = $ligne ?: null;
    }
    return $cache;
}

function type_etablissement(): string
{
    return etablissement()['type_etablissement'] ?? 'secondaire';
}

function est_universite(): bool
{
    return type_etablissement() === 'universite';
}

// Barème des notes de l'établissement : 20 par défaut, 10 possible (primaire)
function bareme(): int
{
    return (int) (etablissement()['bareme'] ?? 20);
}

// ---------- Vocabulaire adapté au type d'établissement ----------

function vocab(string $cle): string
{
    $u = est_universite();
    $mots = [
        'eleve'          => $u ? 'étudiant' : 'élève',
        'eleves'         => $u ? 'étudiants' : 'élèves',
        'Eleve'          => $u ? 'Étudiant' : 'Élève',
        'Eleves'         => $u ? 'Étudiants' : 'Élèves',
        'classe'         => $u ? 'promotion' : 'classe',
        'classes'        => $u ? 'promotions' : 'classes',
        'Classe'         => $u ? 'Promotion' : 'Classe',
        'Classes'        => $u ? 'Promotions' : 'Classes',
        'matiere'        => $u ? 'UE' : 'matière',
        'matieres'       => $u ? 'UE' : 'matières',
        'Matiere'        => $u ? 'UE' : 'Matière',
        'Matieres'       => $u ? 'UE' : 'Matières',
        'la_matiere'     => $u ? "l'UE" : 'la matière',
        'La_matiere'     => $u ? "L'UE" : 'La matière',
        'une_matiere'    => $u ? 'une UE' : 'une matière',
        'cette_matiere'  => $u ? 'cette UE' : 'cette matière',
        'de_la_matiere'  => $u ? "de l'UE" : 'de la matière',
        'bulletin'       => $u ? 'relevé de notes' : 'bulletin',
        'bulletins'      => $u ? 'relevés de notes' : 'bulletins',
        'Bulletin'       => $u ? 'Relevé de notes' : 'Bulletin',
        'Bulletins'      => $u ? 'Relevés de notes' : 'Bulletins',
        'etablissement'  => $u ? 'université' : 'école',
        'Etablissement'  => $u ? 'Université' : 'École',
        'gestion'        => $u ? 'Gestion universitaire' : 'Gestion scolaire',
    ];
    return $mots[$cle] ?? $cle;
}

// ---------- Types d'établissement et presets ----------

function types_etablissement(): array
{
    return [
        'primaire' => [
            'libelle'      => 'École primaire',
            'court'        => 'Primaire',
            'description'  => 'Du CP1 au CM2 (6 niveaux). Notes sur 10 conseillées.',
            'cycles'       => ['primaire'],
            'bareme_defaut' => 10,
        ],
        'college' => [
            'libelle'      => 'Collège',
            'court'        => 'Collège',
            'description'  => 'De la 6ème à la 3ème (4 niveaux).',
            'cycles'       => ['college'],
            'bareme_defaut' => 20,
        ],
        'lycee' => [
            'libelle'      => 'Lycée',
            'court'        => 'Lycée',
            'description'  => 'De la 2nde à la Terminale (3 niveaux).',
            'cycles'       => ['lycee'],
            'bareme_defaut' => 20,
        ],
        'secondaire' => [
            'libelle'      => 'Collège & lycée',
            'court'        => 'Collège & lycée',
            'description'  => 'De la 6ème à la Terminale (7 niveaux).',
            'cycles'       => ['college', 'lycee'],
            'bareme_defaut' => 20,
        ],
        'universite' => [
            'libelle'      => 'Université',
            'court'        => 'Université',
            'description'  => 'De la Licence 1 au Master 2 (5 niveaux) : étudiants, UE, relevés de notes.',
            'cycles'       => ['universite'],
            'bareme_defaut' => 20,
        ],
    ];
}

function libelle_type_etablissement(string $type): string
{
    return types_etablissement()[$type]['libelle'] ?? $type;
}

function cycles_du_type(string $type): array
{
    return types_etablissement()[$type]['cycles'] ?? [];
}

function libelles_cycle(): array
{
    return [
        'primaire'   => 'École primaire',
        'college'    => 'Collège',
        'lycee'      => 'Lycée',
        'universite' => 'Université',
    ];
}

function tous_les_niveaux(): array
{
    return db()->query('SELECT * FROM niveau ORDER BY ordre')->fetchAll();
}

function niveaux_du_type(string $type): array
{
    $cycles = cycles_du_type($type);
    if (!$cycles) {
        return [];
    }
    $marques = implode(',', array_fill(0, count($cycles), '?'));
    $req = db()->prepare("SELECT * FROM niveau WHERE cycle IN ($marques) ORDER BY ordre");
    $req->execute($cycles);
    return $req->fetchAll();
}

// Matières (ou UE) proposées par défaut pour chaque type d'établissement
function matieres_preset(string $type): array
{
    $base_college = [
        ['code' => 'FR',    'libelle' => 'Français',                              'coefficient' => 4],
        ['code' => 'MATH',  'libelle' => 'Mathématiques',                         'coefficient' => 4],
        ['code' => 'PCT',   'libelle' => 'Physique-Chimie',                       'coefficient' => 3],
        ['code' => 'SVT',   'libelle' => 'Sciences de la vie et de la Terre',     'coefficient' => 2],
        ['code' => 'ANG',   'libelle' => 'Anglais',                               'coefficient' => 2],
        ['code' => 'HG',    'libelle' => 'Histoire-Géographie',                   'coefficient' => 2],
        ['code' => 'EPS',   'libelle' => 'Éducation physique et sportive',        'coefficient' => 1],
    ];
    $philo = ['code' => 'PHILO', 'libelle' => 'Philosophie', 'coefficient' => 2];

    $presets = [
        'primaire' => [
            ['code' => 'FR',    'libelle' => 'Français',                           'coefficient' => 3],
            ['code' => 'MATH',  'libelle' => 'Mathématiques',                      'coefficient' => 3],
            ['code' => 'EVEIL', 'libelle' => 'Éveil scientifique et technologique', 'coefficient' => 2],
            ['code' => 'HG',    'libelle' => 'Histoire-Géographie',                'coefficient' => 2],
            ['code' => 'ANG',   'libelle' => 'Anglais',                            'coefficient' => 1],
            ['code' => 'ART',   'libelle' => 'Éducation artistique',               'coefficient' => 1],
            ['code' => 'EPS',   'libelle' => 'Éducation physique et sportive',     'coefficient' => 1],
        ],
        'college' => $base_college,
        'lycee' => array_merge(
            [$base_college[0], $base_college[1], $base_college[2], $philo],
            array_slice($base_college, 3)
        ),
        'secondaire' => array_merge(
            [$base_college[0], $base_college[1], $base_college[2], $philo],
            array_slice($base_college, 3)
        ),
        'universite' => [
            ['code' => 'ANALYSE',  'libelle' => 'Analyse',                               'coefficient' => 4],
            ['code' => 'ALGEBRE',  'libelle' => 'Algèbre',                               'coefficient' => 4],
            ['code' => 'PHYSIQUE', 'libelle' => 'Physique',                              'coefficient' => 3],
            ['code' => 'INFO',     'libelle' => 'Informatique',                          'coefficient' => 3],
            ['code' => 'ANG',      'libelle' => 'Anglais',                               'coefficient' => 2],
            ['code' => 'METHOD',   'libelle' => 'Méthodologie du travail universitaire', 'coefficient' => 1],
        ],
    ];
    return $presets[$type] ?? [];
}

// Classe créée par défaut pour un niveau donné : [code, libellé]
function classe_preset(array $niveau): array
{
    $speciaux = [
        '6E'   => ['6A', '6ème A'],
        '5E'   => ['5A', '5ème A'],
        '4E'   => ['4A', '4ème A'],
        '3E'   => ['3A', '3ème A'],
        '2ND'  => ['2NDE', '2nde'],
        '1ERE' => ['1ERE', '1ère'],
        'TLE'  => ['TLE', 'Terminale'],
    ];
    if (isset($speciaux[$niveau['code']])) {
        return $speciaux[$niveau['code']];
    }
    return [$niveau['code'], $niveau['libelle']];
}

// ---------- Assistant de première configuration ----------

// Valide et enregistre la configuration : établissement, classes et matières.
// Retourne ['erreurs' => [...], 'classes' => n, 'matieres' => n]
function configurer_etablissement(array $donnees): array
{
    $pdo = db();
    $erreurs = [];

    if (etablissement(true) !== null) {
        return ['erreurs' => ["L'application est déjà configurée."], 'classes' => 0, 'matieres' => 0];
    }

    $nom   = trim((string) ($donnees['nom'] ?? ''));
    $type  = (string) ($donnees['type_etablissement'] ?? '');
    $annee = trim((string) ($donnees['annee_scolaire'] ?? ''));
    $bar   = (int) ($donnees['bareme'] ?? 0);
    $types = types_etablissement();

    if ($nom === '') {
        $erreurs[] = "Le nom de l'établissement est obligatoire.";
    } elseif (longueur($nom) > 100) {
        $erreurs[] = "Le nom de l'établissement ne doit pas dépasser 100 caractères.";
    }

    if (!isset($types[$type])) {
        $erreurs[] = "Le type d'établissement est invalide.";
    }

    if (!preg_match('/^(\d{4})-(\d{4})$/', $annee, $m) || (int) $m[2] !== (int) $m[1] + 1) {
        $erreurs[] = "L'année scolaire est invalide (format attendu : 2026-2027).";
    }

    if (!in_array($bar, [10, 20], true)) {
        $erreurs[] = 'Le barème doit être 10 ou 20.';
    }

    // Niveaux choisis : uniquement ceux du (des) cycle(s) du type sélectionné
    $niveaux_valides = [];
    if (isset($types[$type])) {
        foreach (niveaux_du_type($type) as $n) {
            $niveaux_valides[(int) $n['id_niveau']] = $n;
        }
    }
    $niveaux_choisis = [];
    foreach ((array) ($donnees['niveaux'] ?? []) as $id_niveau) {
        $id_niveau = (int) $id_niveau;
        if (!isset($niveaux_valides[$id_niveau])) {
            $erreurs[] = "Un des niveaux choisis n'appartient pas au type d'établissement sélectionné.";
            $niveaux_choisis = [];
            break;
        }
        $niveaux_choisis[$id_niveau] = $niveaux_valides[$id_niveau];
    }
    if (!$niveaux_choisis && !$erreurs) {
        $erreurs[] = 'Choisissez au moins un niveau à ouvrir.';
    }
    if (isset($types[$type]) && count($niveaux_choisis) !== count(array_unique(array_map('intval', (array) ($donnees['niveaux'] ?? []))))) {
        $niveaux_choisis = [];
    }
    uasort($niveaux_choisis, static fn(array $a, array $b): int => (int) $a['ordre'] <=> (int) $b['ordre']);

    // Matières choisies : uniquement celles du preset du type sélectionné
    $preset = [];
    if (isset($types[$type])) {
        foreach (matieres_preset($type) as $m) {
            $preset[$m['code']] = $m;
        }
    }
    $matieres_choisies = [];
    foreach (array_unique(array_map('strval', (array) ($donnees['matieres'] ?? []))) as $code) {
        if (!isset($preset[$code])) {
            $erreurs[] = "Une des matières choisies n'appartient pas au type d'établissement sélectionné.";
            $matieres_choisies = [];
            break;
        }
        $matieres_choisies[$code] = $preset[$code];
    }
    if (!$matieres_choisies && !$erreurs) {
        $erreurs[] = 'Choisissez au moins une matière.';
    }

    if ($erreurs) {
        return ['erreurs' => array_values(array_unique($erreurs)), 'classes' => 0, 'matieres' => 0];
    }

    try {
        $pdo->beginTransaction();

        $req = $pdo->prepare('
            INSERT INTO etablissement (id_etablissement, nom, type_etablissement, annee_scolaire, bareme)
            VALUES (1, ?, ?, ?, ?)
        ');
        $req->execute([$nom, $type, $annee, $bar]);

        $req = $pdo->prepare('
            INSERT INTO classe (code, libelle, id_niveau, annee_scolaire, capacite)
            VALUES (?, ?, ?, ?, 30)
        ');
        foreach ($niveaux_choisis as $niveau) {
            [$code, $libelle] = classe_preset($niveau);
            $req->execute([$code, $libelle, (int) $niveau['id_niveau'], $annee]);
        }

        $req = $pdo->prepare('INSERT INTO matiere (code, libelle, coefficient) VALUES (?, ?, ?)');
        foreach ($matieres_choisies as $m) {
            $req->execute([$m['code'], $m['libelle'], (int) $m['coefficient']]);
        }

        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['erreurs' => ["La configuration n'a pas pu être enregistrée. Réessayez."], 'classes' => 0, 'matieres' => 0];
    }

    etablissement(true);
    return ['erreurs' => [], 'classes' => count($niveaux_choisis), 'matieres' => count($matieres_choisies)];
}

// Efface toutes les données et la configuration ; l'assistant redevient accessible
function reinitialiser_configuration(): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        foreach (['note', 'paiement', 'enseigner', 'eleve', 'classe', 'matiere', 'enseignant', 'etablissement'] as $table) {
            $pdo->exec('DELETE FROM ' . $table);
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }
    foreach (['enseignant', 'classe', 'eleve', 'matiere', 'note', 'paiement'] as $table) {
        $pdo->exec('ALTER TABLE ' . $table . ' AUTO_INCREMENT = 1');
    }
    etablissement(true);
}

// ---------- Garde-fou : application non encore configurée ----------

function exiger_configuration(): void
{
    if (etablissement() !== null) {
        return;
    }
    if (est_admin()) {
        rediriger('configuration.php');
    }
    page_configuration_requise();
}

function page_configuration_requise(): void
{
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Configuration requise — ' . e(NOM_APPLICATION) . '</title>'
        . '<link rel="stylesheet" href="assets/style.css">' . amorce_theme() . '<script src="assets/app.js" defer></script></head>'
        . '<body class="page-centree"><main class="carte-message">'
        . '<div class="marque-icone">' . icone('ecole', 26) . '</div>'
        . '<h1>Application en cours de configuration</h1>'
        . "<p>L'administrateur doit d'abord choisir le type d'établissement (primaire, collège, lycée ou université) dans l'assistant de préconfiguration.</p>"
        . '<p class="aide">Reconnectez-vous avec le compte administrateur pour lancer l\'assistant.</p>'
        . '<a class="bouton bouton-secondaire" href="logout.php">Se déconnecter</a>'
        . '</main></body></html>';
    exit;
}
