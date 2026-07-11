<?php
/**
 * Traitement des candidatures (accepter / refuser)
 * FreelanceEtudiant - Projet SIO1 S2
 */

session_start();
require_once 'config.php';

// ── Sécurité : entreprises uniquement ──────────────────────
if (!isset($_SESSION['connecte']) || $_SESSION['user_type'] !== 'entreprise') {
    header('Location: connexion.html');
    exit;
}

// ── Vérification méthode POST ───────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard_entreprise.php');
    exit;
}

$userId        = $_SESSION['user_id'];
$idCandidature = (int) ($_POST['id_candidature'] ?? 0);
$action        = $_POST['action'] ?? '';

// ── Validation des entrées ──────────────────────────────────
$actionsValides = ['acceptee', 'refusee'];

if ($idCandidature <= 0 || !in_array($action, $actionsValides)) {
    header('Location: dashboard_entreprise.php?onglet=candidatures&erreur=1');
    exit;
}

try {
    // Vérifier que la candidature appartient bien à une offre de cette entreprise
    // (sécurité : une entreprise ne peut pas modifier les candidatures d'une autre)
    $stmtVerif = $pdo->prepare('
        SELECT c.id, c.statut
        FROM candidatures c
        JOIN offres o ON c.id_offre = o.id
        WHERE c.id = :id_cand
          AND o.id_entreprise = :id_ent
    ');
    $stmtVerif->execute([
        ':id_cand' => $idCandidature,
        ':id_ent'  => $userId,
    ]);
    $candidature = $stmtVerif->fetch();

    // Candidature introuvable ou n'appartient pas à cette entreprise
    if (!$candidature) {
        header('Location: dashboard_entreprise.php?onglet=candidatures&erreur=1');
        exit;
    }

    // Candidature déjà traitée
    if ($candidature['statut'] !== 'en_attente') {
        header('Location: dashboard_entreprise.php?onglet=candidatures&erreur=deja_traitee');
        exit;
    }

    // ── Mise à jour du statut ───────────────────────────────
    $stmtUpdate = $pdo->prepare('
        UPDATE candidatures
        SET statut = :statut
        WHERE id = :id
    ');
    $stmtUpdate->execute([
        ':statut' => $action,
        ':id'     => $idCandidature,
    ]);

    // ── Redirection avec message de succès ──────────────────
    header('Location: dashboard_entreprise.php?onglet=candidatures&action_ok=' . $action);
    exit;

} catch (PDOException $e) {
    // En cas d'erreur BDD, rediriger avec message d'erreur
    header('Location: dashboard_entreprise.php?onglet=candidatures&erreur=1');
    exit;
}
