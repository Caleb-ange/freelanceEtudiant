<?php
/**
 * Traitement du formulaire de connexion
 * FreelanceEtudiant - Projet SIO1 S2
 */

session_start();
require_once 'config.php';

// Sécurité : uniquement en POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: connexion.html');
    exit;
}

/* =============================================
   1. RÉCUPÉRATION DES DONNÉES
   ============================================= */
$email       = trim($_POST['email']        ?? '');
$mot_de_passe = $_POST['mot_de_passe']    ?? '';

$erreurs = [];

/* =============================================
   2. VALIDATION
   ============================================= */
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $erreurs[] = 'Email invalide.';
}

if (empty($mot_de_passe)) {
    $erreurs[] = 'Mot de passe obligatoire.';
}

/* =============================================
   3. VÉRIFICATION EN BASE DE DONNÉES
   ============================================= */
if (empty($erreurs)) {

    // Recherche de l'utilisateur par email (requête préparée = anti-injection SQL)
    $stmt = $pdo->prepare('
        SELECT id, prenom, nom, email, mot_de_passe, type_compte 
        FROM utilisateurs 
        WHERE email = :email
        LIMIT 1
    ');
    $stmt->execute([':email' => $email]);
    $utilisateur = $stmt->fetch();

    // Vérifier si l'utilisateur existe et si le mot de passe est correct
    if ($utilisateur && password_verify($mot_de_passe, $utilisateur['mot_de_passe'])) {

        // ✅ CONNEXION RÉUSSIE
        // Régénérer l'ID de session pour éviter les attaques de fixation de session
        session_regenerate_id(true);

        // Stocker les infos en session
        $_SESSION['user_id']      = $utilisateur['id'];
        $_SESSION['user_prenom']  = $utilisateur['prenom'];
        $_SESSION['user_nom']     = $utilisateur['nom'];
        $_SESSION['user_email']   = $utilisateur['email'];
        $_SESSION['user_type']    = $utilisateur['type_compte'];
        $_SESSION['connecte']     = true;

        // Redirection selon le type de compte
        if ($utilisateur['type_compte'] === 'admin') {
            header('Location: admin.php');
        } elseif ($utilisateur['type_compte'] === 'entreprise') {
            header('Location: dashboard_entreprise.php');
        } else {
            header('Location: dashboard_etudiant.php');
        }
        exit;

    } else {
        // ❌ Email ou mot de passe incorrect
        header('Location: connexion.html?erreur=1');
        exit;
    }
}

// Si des erreurs de validation
header('Location: connexion.html?erreur=1');
exit;
?>