<?php
// =====================================================================
//  Fonctions utilitaires : sécurité, sessions, affichage, libellés
// =====================================================================

// ---------- Sécurité / affichage ----------

function e(?string $texte): string
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

// Longueur en caractères (et non en octets) pour les textes accentués
function longueur(?string $texte): int
{
    return mb_strlen((string) $texte, 'UTF-8');
}

function rediriger(string $url): void
{
    header('Location: ' . $url);
    exit;
}

// ---------- Messages flash (affichés une seule fois après redirection) ----------

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function recuperer_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// ---------- Protection CSRF ----------

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function champ_csrf(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verifier_csrf(): void
{
    $attendu = $_SESSION['csrf_token'] ?? '';
    $recu    = $_POST['csrf_token'] ?? '';

    if ($attendu === '' || !is_string($recu) || !hash_equals($attendu, $recu)) {
        http_response_code(400);
        exit('Requête invalide (jeton de sécurité incorrect).');
    }
}

// ---------- Authentification ----------

function utilisateur_connecte(): ?array
{
    return $_SESSION['utilisateur'] ?? null;
}

function exiger_connexion(): void
{
    if (utilisateur_connecte() === null) {
        rediriger('login.php');
    }
}

function est_admin(): bool
{
    $u = utilisateur_connecte();
    return $u !== null && ($u['role'] ?? '') === 'admin';
}

function exiger_admin(): void
{
    exiger_connexion();
    if (!est_admin()) {
        flash('erreur', "Cette action est réservée à l'administrateur.");
        rediriger('index.php');
    }
}

// Nombre de comptes de connexion : 0 tant que le premier compte n'a pas été créé
function nombre_utilisateurs(): int
{
    return (int) db()->query('SELECT COUNT(*) FROM utilisateur')->fetchColumn();
}

// ---------- Validation ----------

function date_valide(string $date, string $format = 'Y-m-d'): bool
{
    $d = DateTime::createFromFormat($format, $date);
    return $d !== false && $d->format($format) === $date;
}

// Note entre 0 et le barème (20 ou 10) avec au plus 2 décimales (virgule ou point acceptés)
function parse_note(string $valeur, ?int $maximum = null): ?float
{
    $maximum = $maximum ?? bareme();
    $valeur = str_replace(',', '.', trim($valeur));
    if (!preg_match('/^\d{1,2}(\.\d{1,2})?$/', $valeur)) {
        return null;
    }
    $note = (float) $valeur;
    return ($note >= 0 && $note <= $maximum) ? $note : null;
}

// Montant strictement positif avec au plus 2 décimales (espaces et virgule acceptés)
function parse_montant(string $valeur): ?float
{
    $valeur = preg_replace('/[\s\x{00A0}]+/u', '', trim($valeur));
    $valeur = str_replace(',', '.', $valeur);
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $valeur)) {
        return null;
    }
    $montant = (float) $valeur;
    return $montant > 0 ? $montant : null;
}

function annee_scolaire_par_defaut(): string
{
    $mois  = (int) date('n');
    $annee = (int) date('Y');
    return $mois >= 9 ? $annee . '-' . ($annee + 1) : ($annee - 1) . '-' . $annee;
}

// ---------- Formatage ----------

function format_date(?string $date): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);
    return $ts ? date('d/m/Y', $ts) : '—';
}

function format_montant($montant): string
{
    return number_format((float) $montant, 0, ',', ' ') . ' FCFA';
}

// Note sans zéros inutiles : 14,50 -> 14,5 ; 12,00 -> 12
function format_note($note): string
{
    if ($note === null || $note === '') {
        return '—';
    }
    $s = number_format((float) $note, 2, ',', ' ');
    $s = rtrim(rtrim($s, '0'), ',');
    return $s;
}

function nom_eleve(array $e): string
{
    return trim(($e['nom'] ?? '') . ' ' . ($e['prenom'] ?? ''));
}

function nom_enseignant(array $ens): string
{
    return trim(($ens['prenom'] ?? '') . ' ' . ($ens['nom'] ?? ''));
}

// ---------- Montants en lettres (pour les reçus de paiement) ----------

function centaines_en_lettres(int $nombre, bool $sansPluriel = false): string
{
    $unites = ['', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf', 'dix',
               'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize', 'dix-sept', 'dix-huit', 'dix-neuf'];
    $dizaines = [2 => 'vingt', 3 => 'trente', 4 => 'quarante', 5 => 'cinquante', 6 => 'soixante'];
    $mots = [];

    $c = intdiv($nombre, 100);
    $r = $nombre % 100;
    if ($c === 1) {
        $mots[] = 'cent';
    } elseif ($c > 1) {
        $mots[] = $unites[$c] . ' cent' . ($r === 0 && !$sansPluriel ? 's' : '');
    }

    if ($r > 0) {
        if ($r < 20) {
            $mots[] = $unites[$r];
        } elseif ($r < 70) {
            $d = intdiv($r, 10);
            $u = $r % 10;
            if ($u === 0) {
                $mots[] = $dizaines[$d];
            } elseif ($u === 1) {
                $mots[] = $dizaines[$d] . ' et un';
            } else {
                $mots[] = $dizaines[$d] . '-' . $unites[$u];
            }
        } elseif ($r < 80) {
            $mots[] = $r === 71 ? 'soixante et onze' : 'soixante-' . $unites[$r - 60];
        } elseif ($r === 80) {
            $mots[] = $sansPluriel ? 'quatre-vingt' : 'quatre-vingts';
        } else {
            $mots[] = 'quatre-vingt-' . $unites[$r - 80];
        }
    }

    return implode(' ', $mots);
}

function nombre_en_lettres(int $nombre, bool $sansPluriel = false): string
{
    if ($nombre < 0) {
        return 'moins ' . nombre_en_lettres(-$nombre, $sansPluriel);
    }
    if ($nombre < 1000) {
        return centaines_en_lettres($nombre, $sansPluriel);
    }

    $morceaux = [];
    foreach ([[1000000000, 'milliard'], [1000000, 'million']] as [$poids, $mot]) {
        if ($nombre >= $poids) {
            $q = intdiv($nombre, $poids);
            $nombre %= $poids;
            $morceaux[] = $q === 1 ? 'un ' . $mot : nombre_en_lettres($q) . ' ' . $mot . 's';
        }
    }
    if ($nombre >= 1000) {
        $q = intdiv($nombre, 1000);
        $nombre %= 1000;
        $morceaux[] = $q === 1 ? 'mille' : nombre_en_lettres($q, true) . ' mille';
    }
    if ($nombre > 0) {
        $morceaux[] = centaines_en_lettres($nombre);
    }
    return implode(' ', $morceaux);
}

// 60000 -> « soixante mille francs CFA » ; 1250,50 -> « mille deux cent cinquante francs CFA et cinquante centimes »
function montant_en_lettres(float $montant): string
{
    $centimes = (int) round(abs($montant) * 100);
    $entier = intdiv($centimes, 100);
    $reste = $centimes % 100;

    $texte = nombre_en_lettres($entier) . ($entier > 1 ? ' francs CFA' : ' franc CFA');
    if ($reste > 0) {
        $texte .= ' et ' . nombre_en_lettres($reste) . ($reste > 1 ? ' centimes' : ' centime');
    }
    return $texte;
}

// ---------- Libellés ----------

function libelles_sexe(): array
{
    return ['M' => 'Masculin', 'F' => 'Féminin'];
}

function libelle_sexe(string $sexe): string
{
    return libelles_sexe()[$sexe] ?? $sexe;
}

function libelles_type_evaluation(): array
{
    return [
        'interrogation' => 'Interrogation',
        'devoir'        => 'Devoir',
        'examen'        => 'Examen',
    ];
}

function libelle_type_evaluation(string $type): string
{
    return libelles_type_evaluation()[$type] ?? $type;
}

function libelles_type_frais(): array
{
    return [
        'inscription' => 'Inscription',
        'scolarite'   => 'Scolarité',
        'cantine'     => 'Cantine',
        'transport'   => 'Transport',
        'autre'       => 'Autre',
    ];
}

function libelle_type_frais(string $type): string
{
    return libelles_type_frais()[$type] ?? $type;
}

// ---------- Notes, moyenne et mention (seuils proportionnels au barème) ----------

// Couleur du badge d'une note : vert (excellent), bleu (bien), orange (moyen), rouge (faible)
function classe_note($valeur, ?int $maximum = null): string
{
    $maximum = $maximum ?: bareme();
    $v = (float) $valeur;
    if ($v >= 0.8 * $maximum) {
        return 'badge-vert';
    }
    if ($v >= 0.6 * $maximum) {
        return 'badge-bleu';
    }
    if ($v >= 0.5 * $maximum) {
        return 'badge-orange';
    }
    return 'badge-rouge';
}

// Mention associée à une moyenne générale : [libellé, classe CSS]
function mention(?float $moyenne, ?int $maximum = null): array
{
    $maximum = $maximum ?: bareme();
    if ($moyenne === null) {
        return ['Non évalué', 'badge-gris'];
    }
    if ($moyenne >= 0.8 * $maximum) {
        return ['Excellent', 'badge-vert'];
    }
    if ($moyenne >= 0.7 * $maximum) {
        return ['Très bien', 'badge-vert'];
    }
    if ($moyenne >= 0.6 * $maximum) {
        return ['Bien', 'badge-bleu'];
    }
    if ($moyenne >= 0.5 * $maximum) {
        return ['Assez bien', 'badge-orange'];
    }
    return ['Insuffisant', 'badge-rouge'];
}

function appreciation_matiere(float $moyenne, ?int $maximum = null): string
{
    $maximum = $maximum ?: bareme();
    if ($moyenne >= 0.8 * $maximum) {
        return 'Excellent travail';
    }
    if ($moyenne >= 0.7 * $maximum) {
        return 'Très bien';
    }
    if ($moyenne >= 0.6 * $maximum) {
        return 'Bien';
    }
    if ($moyenne >= 0.5 * $maximum) {
        return 'Passable';
    }
    if ($moyenne >= 0.4 * $maximum) {
        return 'Insuffisant';
    }
    return 'Très insuffisant';
}

// ---------- Apparence (thème clair / sombre, menu replié) ----------

// Petit script placé dans <head> : applique le thème et la largeur du menu
// avant l'affichage pour éviter tout clignotement.
function amorce_theme(): string
{
    return '<script>(function(){try{var h=document.documentElement;'
        . 'var t=localStorage.getItem("scolaris-theme");'
        . 'if(t==="sombre"||(t===null&&window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches)){h.setAttribute("data-theme","sombre");}'
        . 'if(localStorage.getItem("scolaris-barre")==="reduite"){h.setAttribute("data-barre","reduite");}'
        . '}catch(e){}})();</script>';
}
