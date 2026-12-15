<?php
// =====================================================================
//  Export PDF du reçu de paiement d'un élève
// =====================================================================

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/documents_pdf.php';
exiger_connexion();
exiger_configuration();

$id = (int) ($_GET['id'] ?? 0);
$req = db()->prepare('
    SELECT p.*, e.matricule, e.nom, e.prenom, c.libelle AS classe_libelle, niv.libelle AS niveau_libelle
    FROM paiement p
    JOIN eleve e     ON e.id_eleve = p.id_eleve
    JOIN classe c    ON c.id_classe = e.id_classe
    JOIN niveau niv  ON niv.id_niveau = c.id_niveau
    WHERE p.id_paiement = ?
');
$req->execute([$id]);
$paiement = $req->fetch();

if (!$paiement) {
    flash('erreur', 'Paiement introuvable.');
    rediriger('paiements.php');
}

$pdf = pdf_recu($paiement);
$nom_fichier = pdf_nom_fichier('recu-' . $paiement['matricule'] . '-' . sprintf('%04d', (int) $paiement['id_paiement']));

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $nom_fichier . '"');
header('Content-Length: ' . strlen($pdf));
header('Cache-Control: private, no-store');
echo $pdf;
exit;
