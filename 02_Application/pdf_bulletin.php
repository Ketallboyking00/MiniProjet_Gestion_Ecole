<?php
// =====================================================================
//  Export PDF du bulletin (relevé de notes) d'un élève
// =====================================================================

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/documents_pdf.php';
exiger_connexion();
exiger_configuration();

$id = (int) ($_GET['id'] ?? 0);
$donnees = donnees_bulletin($id);

if ($donnees === null) {
    flash('erreur', vocab('Eleve') . ' introuvable.');
    rediriger('bulletins.php');
}

$pdf = pdf_bulletin($donnees);
$nom_fichier = pdf_nom_fichier(vocab('bulletin') . '-' . nom_eleve($donnees['eleve']) . '-' . $donnees['eleve']['classe_libelle']);

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $nom_fichier . '"');
header('Content-Length: ' . strlen($pdf));
header('Cache-Control: private, no-store');
echo $pdf;
exit;
