<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['connecte']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: connexion.html');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin.php');
    exit;
}

$action = $_POST['action'] ?? '';
$id = (int)($_POST['id'] ?? 0);

if ($id <= 0) {
    header('Location: admin.php?erreur=1');
    exit;
}

if ($action === 'supprimer_utilisateur') {
    if ($id === (int)$_SESSION['user_id']) {
        header('Location: admin_utilisateurs.php?erreur=1');
        exit;
    }
    $stmt = $pdo->prepare('DELETE FROM utilisateurs WHERE id = :id');
    $stmt->execute([':id' => $id]);
    header('Location: admin_utilisateurs.php?supprime=1');
    exit;
}

if ($action === 'supprimer_offre') {
    $stmt = $pdo->prepare('DELETE FROM offres WHERE id = :id');
    $stmt->execute([':id' => $id]);
    header('Location: admin_offres.php?supprime=1');
    exit;
}

header('Location: admin.php?erreur=1');
exit;
