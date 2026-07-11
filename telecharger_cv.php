<?php
/**
 * Téléchargement sécurisé du CV d'un candidat
 * Accessible uniquement par l'entreprise concernée
 * FreelanceEtudiant - Projet SIO1 S2
 */

session_start();
require_once 'config.php';

// =============================================
// SÉCURITÉ : Entreprise connectée uniquement
// =============================================
if (!isset($_SESSION['connecte']) || $_SESSION['user_type'] !== 'entreprise') {
    header('Location: connexion.html');
    exit;
}

$userId        = $_SESSION['user_id'];
$idCandidature = (int) ($_GET['id'] ?? 0);

if ($idCandidature <= 0) {
    header('Location: mes_candidatures_entreprise.php');
    exit;
}

// =============================================
// VÉRIFIER QUE LE CV APPARTIENT À UNE
// CANDIDATURE DE CETTE ENTREPRISE
// =============================================
$stmt = $pdo->prepare('
    SELECT c.cv_fichier, c.cv_nom_original, c.cv_type, c.cv_taille
    FROM candidatures c
    JOIN offres o ON c.id_offre = o.id
    WHERE c.id            = :id_candid
      AND o.id_entreprise = :id_ent
      AND c.cv_fichier IS NOT NULL
');
$stmt->execute([
    ':id_candid' => $idCandidature,
    ':id_ent'    => $userId,
]);
$candidature = $stmt->fetch();

if (!$candidature) {
    http_response_code(404);
    die('CV introuvable ou accès non autorisé.');
}

// =============================================
// VÉRIFIER QUE LE FICHIER EXISTE SUR LE SERVEUR
// =============================================
$cheminFichier = 'uploads/cv/' . $candidature['cv_fichier'];

if (!file_exists($cheminFichier)) {
    http_response_code(404);
    die('Fichier CV introuvable sur le serveur.');
}

// =============================================
// DÉTERMINER LE TYPE MIME POUR LE TÉLÉCHARGEMENT
// =============================================
$extension = strtolower(
    pathinfo($candidature['cv_fichier'], PATHINFO_EXTENSION)
);

$typesMime = [
    'pdf'  => 'application/pdf',
    'doc'  => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument'
               . '.wordprocessingml.document',
];

$typeMime = $typesMime[$extension]
            ?? ($candidature['cv_type'] ?? 'application/octet-stream');

// Nom propre pour le téléchargement
$nomTelechargement = $candidature['cv_nom_original']
                     ?? ('cv_candidat.' . $extension);

// =============================================
// ENVOYER LE FICHIER AU NAVIGATEUR
// =============================================
header('Content-Type: '        . $typeMime);
header('Content-Disposition: attachment; filename="'
       . addslashes($nomTelechargement) . '"');
header('Content-Length: '      . filesize($cheminFichier));
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Vider le buffer et envoyer le fichier
ob_clean();
flush();
readfile($cheminFichier);
exit;
?>