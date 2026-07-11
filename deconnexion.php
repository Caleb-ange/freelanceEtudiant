<?php
/**
 * Déconnexion de l'utilisateur
 * FreelanceEtudiant - Projet SIO1 S2
 */

session_start();

// Détruire toutes les données de session
$_SESSION = [];

// Détruire le cookie de session
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), 
        '', 
        time() - 42000,
        $params['path'], 
        $params['domain'],
        $params['secure'], 
        $params['httponly']
    );
}

// Détruire la session
session_destroy();

// Rediriger vers l'accueil
header('Location: index.html?deconnexion=ok');
exit;
?>