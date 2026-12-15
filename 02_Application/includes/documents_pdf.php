<?php
// =====================================================================
//  Documents PDF : bulletin (relevé de notes) et reçu de paiement.
//  Construits avec la classe DocumentPdf (includes/pdf.php).
// =====================================================================

require_once __DIR__ . '/pdf.php';
require_once __DIR__ . '/bulletin.php';

function pdf_rgb(string $hex): array
{
    $hex = ltrim($hex, '#');
    return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
}

function pdf_nom_fichier(string $base): string
{
    $base = strtr($base, [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c', 'œ' => 'oe', 'Œ' => 'OE', 'À' => 'A', 'Â' => 'A', 'É' => 'E', 'È' => 'E',
        'Ê' => 'E', 'Î' => 'I', 'Ô' => 'O', 'Û' => 'U', 'Ç' => 'C',
    ]);
    $base = preg_replace('/[^A-Za-z0-9]+/', '-', $base);
    return trim((string) $base, '-') . '.pdf';
}

// Bandeau coloré commun aux deux documents (nom de l'établissement, titre, mention à droite)
function pdf_bandeau(DocumentPdf $doc, string $titre, string $sousTitreDroite): void
{
    $etab = etablissement() ?? [];
    $doc->rectangle(14, 14, 182, 24, '#312e81', null, 0.2, 3);

    $doc->police(14.5, 'B', [255, 255, 255]);
    $doc->texte(21, 24.8, $etab['nom'] ?? NOM_APPLICATION);

    $doc->police(8.2, '', [199, 210, 254]);
    $doc->texte(21, 31.8, libelle_type_etablissement($etab['type_etablissement'] ?? 'secondaire')
        . '  ·  Année ' . (est_universite() ? 'académique ' : 'scolaire ') . ($etab['annee_scolaire'] ?? ''));

    $doc->police(12, 'B', [255, 255, 255]);
    $doc->texte(189, 24.8, $titre, 'R');
    $doc->police(8.2, '', [199, 210, 254]);
    $doc->texte(189, 31.8, $sousTitreDroite, 'R');
}

// =====================================================================
//  BULLETIN SCOLAIRE (ou RELEVÉ DE NOTES à l'université)
// =====================================================================

function pdf_bulletin(array $b): string
{
    $etab = etablissement() ?? [];
    $bareme = bareme();
    $eleve = $b['eleve'];
    $feminin = ($eleve['sexe'] ?? '') === 'F';
    $doc = new DocumentPdf();

    pdf_bandeau($doc, mb_strtoupper(vocab('bulletin')), 'Édité le ' . date('d/m/Y'));

    // ----- Carte d'identité de l'élève
    $doc->rectangle(14, 44, 182, 32, '#f8fafc', '#e2e8f0', 0.25, 2.5);
    $doc->police(13.5, 'B', [15, 23, 42]);
    $doc->texte(20, 55, nom_eleve($eleve));
    $doc->police(8.8, '', [100, 116, 139]);
    $doc->texte(190, 55, 'Matricule : ' . $eleve['matricule'], 'R');

    $doc->police(9, '', [30, 41, 59]);
    $doc->texte(20, 63, vocab('Classe') . ' : ' . $eleve['classe_libelle'] . ' (' . $eleve['niveau_libelle'] . ')'
        . '  ·  Année ' . (est_universite() ? 'académique ' : 'scolaire ') . $eleve['annee_scolaire']);
    $doc->police(8.6, '', [100, 116, 139]);
    $doc->texte(190, 63, ($feminin ? 'Née' : 'Né') . ' le ' . format_date($eleve['date_naissance']), 'R');

    $doc->police(8.8, '', [100, 116, 139]);
    $libelle_titulaire = est_universite() ? 'Responsable' : 'Titulaire';
    $titulaire = $eleve['titulaire_nom'] !== null
        ? $libelle_titulaire . ' : ' . nom_enseignant(['prenom' => $eleve['titulaire_prenom'], 'nom' => $eleve['titulaire_nom']])
        : $libelle_titulaire . ' : non désigné';
    $doc->texte(20, 70.5, $titulaire);
    $doc->texte(190, 70.5, ($feminin ? 'Inscrite' : 'Inscrit') . ' le ' . format_date($eleve['date_inscription']), 'R');

    // ----- Trois indicateurs : moyenne générale, mention, rang
    $moyenne = $b['moyenne_generale'];
    [$libelle_mention, $classe_mention] = mention($moyenne);
    $couleurs_mention = [
        'badge-vert'   => [21, 128, 61],
        'badge-bleu'   => [29, 78, 216],
        'badge-orange' => [194, 65, 12],
        'badge-rouge'  => [190, 18, 60],
        'badge-gris'   => [71, 85, 105],
    ];
    $rang_texte = '—';
    if ($b['rang'] !== null) {
        $rang_texte = ($b['rang'] === 1 ? '1er' : $b['rang'] . 'e') . ' / ' . $b['total_evalues']
            . ' évalué' . ($b['total_evalues'] > 1 ? 's' : '');
    }
    $tuiles = [
        ['MOYENNE GÉNÉRALE', $moyenne !== null ? format_note($moyenne) . ' / ' . $bareme : '—', [49, 46, 129], 12.5],
        ['MENTION', $libelle_mention, $couleurs_mention[$classe_mention] ?? [15, 23, 42], 11.5],
        ['RANG', $rang_texte, [49, 46, 129], 11.5],
    ];
    $x = 14.0;
    foreach ($tuiles as [$label, $valeur, $couleur, $taille]) {
        $doc->rectangle($x, 81, 58, 21, '#eef2ff', '#d6defc', 0.25, 2.5);
        $doc->police(7, 'B', [100, 116, 139]);
        $doc->texte($x + 4, 88, $label);
        $doc->police($taille, 'B', $couleur);
        $doc->texte($x + 4, 97, $valeur);
        $x += 62;
    }

    // ----- Tableau des matières
    $y = 110.0;
    $dessiner_entete = static function (DocumentPdf $doc, float $y): void {
        $doc->rectangle(14, $y, 182, 8.5, '#312e81', null, 0.2, 1.5);
        $doc->police(7.4, 'B', [255, 255, 255]);
        $doc->texte(17.5, $y + 5.6, mb_strtoupper(vocab('matiere')));
        $doc->texte(68, $y + 5.6, 'COEF.', 'C', 12);
        $doc->texte(81.5, $y + 5.6, 'NOTES');
        $doc->texte(146, $y + 5.6, 'MOYENNE', 'C', 22);
        $doc->texte(170.5, $y + 5.6, 'APPRÉCIATION');
    };
    $dessiner_entete($doc, $y);
    $y += 8.5;

    $abreviations = ['interrogation' => 'Interro.', 'devoir' => 'Devoir', 'examen' => 'Examen'];
    $couleurs_badge = [
        'badge-vert'   => ['#dcfce7', [22, 101, 52]],
        'badge-bleu'   => ['#dbeafe', [29, 78, 216]],
        'badge-orange' => ['#ffedd5', [194, 65, 12]],
        'badge-rouge'  => ['#fee2e2', [185, 28, 28]],
    ];

    if ($b['matieres']) {
        foreach ($b['matieres'] as $i => $m) {
            // Préparation des textes de la ligne
            $doc->police(8.6, 'B', [15, 23, 42]);
            $lignes_matiere = $doc->decouperTexte($m['libelle'], 48);

            $morceaux = [];
            foreach ($b['notes_par_matiere'][(int) $m['id_matiere']] ?? [] as $n) {
                $morceaux[] = ($abreviations[$n['type_evaluation']] ?? $n['type_evaluation']) . ' ' . format_note($n['valeur'])
                    . ' (' . date('d/m', strtotime($n['date_evaluation'])) . ')';
            }
            $doc->police(7.6, '', [71, 85, 105]);
            $lignes_notes = $morceaux ? $doc->decouperTexte(implode('  ·  ', $morceaux), 61) : [];

            $doc->police(7.9, '', [51, 65, 85]);
            $lignes_app = $doc->decouperTexte(appreciation_matiere((float) $m['moyenne_matiere']), 24);

            $nb_lignes = max(count($lignes_matiere), count($lignes_notes), count($lignes_app), 1);
            $hauteur = $nb_lignes * 3.6 + 5.6;

            if ($y + $hauteur > 258) {
                $doc->ajouterPage();
                $doc->police(10, 'B', [15, 23, 42]);
                $doc->texte(14, 22, mb_strtoupper(vocab('bulletin')) . ' (suite) — ' . nom_eleve($eleve));
                $y = 28;
                $dessiner_entete($doc, $y);
                $y += 8.5;
            }

            $doc->rectangle(14, $y, 182, $hauteur, $i % 2 === 0 ? '#ffffff' : '#f8fafc', null);
            $doc->ligne(14, $y + $hauteur, 196, $y + $hauteur, '#e2e8f0', 0.18);

            $doc->police(8.6, 'B', [15, 23, 42]);
            foreach ($lignes_matiere as $k => $ligne) {
                $doc->texte(17.5, $y + 5.4 + $k * 3.6, $ligne);
            }

            $doc->police(8.8, 'B', [51, 65, 85]);
            $doc->texte(68, $y + 5.4, (string) (int) $m['coefficient'], 'C', 12);

            if ($lignes_notes) {
                $doc->police(7.6, '', [71, 85, 105]);
                foreach ($lignes_notes as $k => $ligne) {
                    $doc->texte(81.5, $y + 5.4 + $k * 3.6, $ligne);
                }
            } else {
                $doc->police(7.6, '', [148, 163, 184]);
                $doc->texte(81.5, $y + 5.4, '—');
            }

            [$fond, $encre] = $couleurs_badge[classe_note($m['moyenne_matiere'])] ?? ['#f1f5f9', [51, 65, 85]];
            $py = $y + ($hauteur - 6.6) / 2;
            $doc->rectangle(149.5, $py, 15, 6.6, $fond, null, 0.2, 3.3);
            $doc->police(8.2, 'B', $encre);
            $doc->texte(149.5, $py + 4.6, format_note($m['moyenne_matiere']), 'C', 15);

            $doc->police(7.9, '', [51, 65, 85]);
            foreach ($lignes_app as $k => $ligne) {
                $doc->texte(170.5, $y + 5.4 + $k * 3.6, $ligne);
            }

            $y += $hauteur;
        }
    } else {
        $doc->rectangle(14, $y, 182, 24, '#f8fafc', '#e2e8f0', 0.25, 2.5);
        $doc->police(9.5, '', [71, 85, 105]);
        $lignes_vide = $doc->decouperTexte(
            'Aucune note enregistrée : le ' . vocab('bulletin') . ' sera disponible dès la première évaluation.',
            168
        );
        foreach ($lignes_vide as $k => $ligne) {
            $doc->texte(20, $y + 9.5 + $k * 4.6, $ligne);
        }
    }

    // ----- Légende, signature, pied de page
    $doc->police(7.2, '', [100, 116, 139]);
    $legende = 'Moyenne ' . vocab('de_la_matiere') . ' = moyenne de ses notes. Moyenne générale = moyenne des notes pondérée par le coefficient de chaque '
        . vocab('matiere') . ' (règle RG5). Rang calculé parmi les ' . vocab('eleves') . ' évalués de la même ' . vocab('classe') . '.';
    $lignes_legende = $doc->decouperTexte($legende, 118);
    foreach ($lignes_legende as $k => $ligne) {
        $doc->texte(14, 265 + $k * 3.4, $ligne);
    }

    $doc->police(7.8, 'B', [51, 65, 85]);
    $doc->texte(134, 280, 'Signature et cachet', 'C', 60);
    $doc->ligne(138, 290, 190, 290, '#94a3b8', 0.3);

    $doc->ligne(14, 291, 196, 291, '#e2e8f0', 0.2);
    $doc->police(7, '', [148, 163, 184]);
    $doc->texte(14, 294.2, NOM_APPLICATION . ' — ' . ($etab['nom'] ?? ''));
    $doc->texte(196, 294.2, 'Page ' . $doc->nombreDePages() . ' / ' . $doc->nombreDePages(), 'R');

    return $doc->sortir();
}

// =====================================================================
//  REÇU DE PAIEMENT
// =====================================================================

function pdf_recu(array $p): string
{
    $etab = etablissement() ?? [];
    $doc = new DocumentPdf();
    $numero = 'REC-' . date('Y', strtotime($p['date_paiement'])) . '-' . sprintf('%04d', (int) $p['id_paiement']);

    pdf_bandeau($doc, 'REÇU DE PAIEMENT', $numero . '  ·  ' . format_date($p['date_paiement']));

    // ----- Titre
    $doc->police(20, 'B', [15, 23, 42]);
    $doc->texte(14, 58, 'Reçu de paiement');
    $doc->police(8.8, '', [100, 116, 139]);
    $doc->texte(196, 58, 'Édité le ' . date('d/m/Y'), 'R');

    // ----- Carte « Reçu de »
    $doc->rectangle(14, 64, 182, 34, '#f8fafc', '#e2e8f0', 0.25, 2.5);
    $doc->police(7.2, 'B', [100, 116, 139]);
    $doc->texte(20, 72, 'REÇU DE');
    $doc->police(14, 'B', [15, 23, 42]);
    $doc->texte(20, 81.5, nom_eleve($p));
    $doc->police(8.8, '', [71, 85, 105]);
    $doc->texte(20, 89.5, 'Matricule ' . $p['matricule'] . '  ·  ' . vocab('Classe') . ' ' . $p['classe_libelle'] . ' (' . $p['niveau_libelle'] . ')');

    $doc->police(7.2, 'B', [100, 116, 139]);
    $doc->texte(190, 72, 'DATE DU PAIEMENT', 'R');
    $doc->police(10.5, 'B', [15, 23, 42]);
    $doc->texte(190, 81.5, format_date($p['date_paiement']), 'R');

    // ----- Montant en grand
    $doc->rectangle(14, 104, 182, 40, '#eef2ff', '#c7d2fe', 0.3, 3);
    $doc->police(7.2, 'B', [79, 70, 229]);
    $doc->texte(22, 113, 'MONTANT PAYÉ');
    $doc->police(24, 'B', [49, 46, 129]);
    $doc->texte(22, 125.5, format_montant($p['montant']));
    $doc->police(9, '', [67, 56, 202]);
    $lignes_lettres = $doc->decouperTexte('Soit : ' . montant_en_lettres((float) $p['montant']), 106);
    foreach (array_slice($lignes_lettres, 0, 2) as $k => $ligne) {
        $doc->texte(22, 135 + $k * 4.2, $ligne);
    }

    $doc->police(7.2, 'B', [100, 116, 139]);
    $doc->texte(136, 116, 'TYPE DE FRAIS', 'C', 54);
    $doc->rectangle(136, 119, 54, 12, '#ffffff', '#c7d2fe', 0.3, 6);
    $doc->police(9.5, 'B', [49, 46, 129]);
    $doc->texte(136, 126.6, libelle_type_frais($p['type_frais']), 'C', 54);

    // ----- Détails du paiement
    $details = [
        ['Type de frais', libelle_type_frais($p['type_frais'])],
        ['Date du paiement', format_date($p['date_paiement'])],
        [vocab('Eleve'), nom_eleve($p) . ' — ' . $p['matricule']],
        [vocab('Classe'), $p['classe_libelle'] . ' (' . $p['niveau_libelle'] . ')'],
        ['Montant', format_montant($p['montant'])],
    ];
    $y = 152.0;
    foreach ($details as $i => [$label, $valeur]) {
        if ($i % 2 === 0) {
            $doc->rectangle(14, $y, 182, 8.2, '#f8fafc', null);
        }
        $doc->police(8.8, '', [100, 116, 139]);
        $doc->texte(20, $y + 5.5, $label);
        $doc->police(9.4, 'B', [15, 23, 42]);
        $doc->texte(190, $y + 5.5, $valeur, 'R');
        $doc->ligne(14, $y + 8.2, 196, $y + 8.2, '#e2e8f0', 0.18);
        $y += 8.2;
    }

    // ----- Attestation et signature
    $doc->rectangle(14, 204, 182, 20, '#ffffff', '#e2e8f0', 0.25, 2.5);
    $doc->police(9, '', [51, 65, 85]);
    $doc->texte(20, 213, 'Ce reçu atteste le règlement des frais mentionnés ci-dessus.');
    $doc->police(7.6, '', [100, 116, 139]);
    $doc->texte(20, 220, 'Document généré automatiquement par ' . NOM_APPLICATION . ' — ' . ($etab['nom'] ?? ''));

    $doc->police(8.8, 'B', [30, 41, 59]);
    $doc->texte(126, 247, "Le caissier / L'administrateur", 'C', 70);
    $doc->ligne(136, 272, 186, 272, '#94a3b8', 0.3);
    $doc->police(7.4, '', [100, 116, 139]);
    $doc->texte(126, 277, 'Signature et cachet', 'C', 70);

    // ----- Pied de page
    $doc->ligne(14, 286, 196, 286, '#e2e8f0', 0.2);
    $doc->police(7.2, '', [148, 163, 184]);
    $doc->texte(14, 291.5, NOM_APPLICATION . ' — ' . ($etab['nom'] ?? ''));
    $doc->texte(196, 291.5, $numero . '  ·  Page 1 / 1', 'R');

    return $doc->sortir();
}
