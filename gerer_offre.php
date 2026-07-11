<?php
/**
 * Gestion des offres (clôturer)
 * FreelanceEtudiant - Projet SIO1 S2
 */

session_start();
require_once 'config.php';

// Sécurité
if (!isset($_SESSION['connecte']) || $_SESSION['user_type'] !== 'entreprise') {
    header('Location: connexion.html');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = $_POST['action']   ?? '';
    $id_offre = (int) ($_POST['id_offre'] ?? 0);

    if ($action === 'cloturer' && $id_offre > 0) {
        // Vérifier que l'offre appartient à l'entreprise connectée
        $stmt = $pdo->prepare('
            SELECT id FROM offres 
            WHERE id = :id AND id_entreprise = :id_ent
        ');
        $stmt->execute([
            ':id'     => $id_offre,
            ':id_ent' => $_SESSION['user_id'],
        ]);

        if ($stmt->fetch()) {
            $update = $pdo->prepare('
                UPDATE offres SET statut = "fermee" WHERE id = :id
            ');
            $update->execute([':id' => $id_offre]);
        }
    }
}

header('Location: dashboard_entreprise.php');
exit;
?>