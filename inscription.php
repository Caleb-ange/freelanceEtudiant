<?php
/**
 * Traitement du formulaire d'inscription
 * FreelanceEtudiant - Projet SIO1 S2
 */

session_start();
require_once 'config.php';

// Vérifier que la requête est bien en POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: inscription.html');
    exit;
}

/* =============================================
   1. RÉCUPÉRATION ET NETTOYAGE DES DONNÉES
   ============================================= */
/**
 * Nettoie une valeur reçue du formulaire
 * Empêche les injections XSS
 */
function nettoyer($valeur) {
    return htmlspecialchars(trim($valeur), ENT_QUOTES, 'UTF-8');
}

$type_compte = nettoyer($_POST['type_compte'] ?? 'etudiant');
$prenom      = nettoyer($_POST['prenom']      ?? '');
$nom         = nettoyer($_POST['nom']         ?? '');
$email       = nettoyer($_POST['email']       ?? '');
$mot_de_passe   = $_POST['mot_de_passe']  ?? '';
$confirmation   = $_POST['confirmation']  ?? '';
$telephone      = nettoyer($_POST['telephone'] ?? '');

// Champs étudiant
$ecole         = nettoyer($_POST['ecole']          ?? '');
$niveau_etudes = nettoyer($_POST['niveau_etudes']  ?? '');
$competences   = nettoyer($_POST['competences']    ?? '');
$disponibilite = nettoyer($_POST['disponibilite']  ?? '');

// Champs entreprise
$nom_entreprise      = nettoyer($_POST['nom_entreprise']      ?? '');
$secteur             = nettoyer($_POST['secteur']             ?? '');
$description_ent     = nettoyer($_POST['description_entreprise'] ?? '');
$site_web            = nettoyer($_POST['site_web']            ?? '');

$erreurs = [];

/* =============================================
   2. VALIDATION CÔTÉ SERVEUR
   ============================================= */

// Prénom
if (empty($prenom)) {
    $erreurs[] = 'Le prénom est obligatoire.';
} elseif (strlen($prenom) < 2) {
    $erreurs[] = 'Le prénom doit avoir au moins 2 caractères.';
}

// Nom
if (empty($nom)) {
    $erreurs[] = 'Le nom est obligatoire.';
} elseif (strlen($nom) < 2) {
    $erreurs[] = 'Le nom doit avoir au moins 2 caractères.';
}

// Email
if (empty($email)) {
    $erreurs[] = 'L\'email est obligatoire.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $erreurs[] = 'L\'email n\'est pas valide.';
} else {
    // Vérifier si l'email existe déjà en base
    $stmt = $pdo->prepare('SELECT id FROM utilisateurs WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $erreurs[] = 'Cet email est déjà utilisé.';
    }
}

// Mot de passe
if (empty($mot_de_passe)) {
    $erreurs[] = 'Le mot de passe est obligatoire.';
} elseif (strlen($mot_de_passe) < 6) {
    $erreurs[] = 'Le mot de passe doit avoir au moins 6 caractères.';
}

// Confirmation
if ($mot_de_passe !== $confirmation) {
    $erreurs[] = 'Les mots de passe ne correspondent pas.';
}

// Téléphone (optionnel mais validé si renseigné)
if (!empty($telephone)) {
    $tel_nettoye = preg_replace('/\s/', '', $telephone);
    if (!preg_match('/^[0-9\+\-]{10,15}$/', $tel_nettoye)) {
        $erreurs[] = 'Le numéro de téléphone n\'est pas valide.';
    }
}

// Champs spécifiques étudiant
if ($type_compte === 'etudiant') {
    if (empty($ecole)) {
        $erreurs[] = 'Le nom de l\'école est obligatoire.';
    }
    if (empty($niveau_etudes)) {
        $erreurs[] = 'Le niveau d\'études est obligatoire.';
    }
}

// Champs spécifiques entreprise
if ($type_compte === 'entreprise') {
    if (empty($nom_entreprise)) {
        $erreurs[] = 'Le nom de l\'entreprise est obligatoire.';
    }
}

// CGU
if (!isset($_POST['cgu'])) {
    $erreurs[] = 'Vous devez accepter les conditions d\'utilisation.';
}

/* =============================================
   3. TRAITEMENT : INSERTION EN BASE DE DONNÉES
   ============================================= */
if (empty($erreurs)) {

    // Hachage sécurisé du mot de passe (jamais en clair en BDD !)
    $hash_mdp = password_hash($mot_de_passe, PASSWORD_DEFAULT);

    try {
        // Début de la transaction (pour garantir la cohérence)
        $pdo->beginTransaction();

        // Insertion dans la table utilisateurs
        $stmt = $pdo->prepare('
            INSERT INTO utilisateurs 
                (prenom, nom, email, mot_de_passe, telephone, type_compte, date_inscription)
            VALUES 
                (:prenom, :nom, :email, :mdp, :tel, :type, NOW())
        ');
        $stmt->execute([
            ':prenom' => $prenom,
            ':nom'    => $nom,
            ':email'  => $email,
            ':mdp'    => $hash_mdp,
            ':tel'    => $telephone,
            ':type'   => $type_compte,
        ]);

        $id_utilisateur = $pdo->lastInsertId();

        // Insertion dans la table correspondante selon le type
        if ($type_compte === 'etudiant') {
            $stmt2 = $pdo->prepare('
                INSERT INTO etudiants 
                    (id_utilisateur, ecole, niveau_etudes, competences, disponibilite)
                VALUES 
                    (:id, :ecole, :niveau, :comp, :dispo)
            ');
            $stmt2->execute([
                ':id'     => $id_utilisateur,
                ':ecole'  => $ecole,
                ':niveau' => $niveau_etudes,
                ':comp'   => $competences,
                ':dispo'  => $disponibilite,
            ]);
        }

        if ($type_compte === 'entreprise') {
            $stmt3 = $pdo->prepare('
                INSERT INTO entreprises 
                    (id_utilisateur, nom_entreprise, secteur, description, site_web)
                VALUES 
                    (:id, :nom, :secteur, :desc, :site)
            ');
            $stmt3->execute([
                ':id'      => $id_utilisateur,
                ':nom'     => $nom_entreprise,
                ':secteur' => $secteur,
                ':desc'    => $description_ent,
                ':site'    => $site_web,
            ]);
        }

        // Valider la transaction
        $pdo->commit();

        // Redirection vers la page de connexion avec message de succès
        header('Location: connexion.html?inscription=ok');
        exit;

    } catch (PDOException $e) {
        // Annuler la transaction en cas d'erreur
        $pdo->rollBack();
        $erreurs[] = 'Erreur lors de l\'inscription. Veuillez réessayer.';
        // En développement, décommenter la ligne suivante pour voir l'erreur :
        // $erreurs[] = $e->getMessage();
    }
}

/* =============================================
   4. AFFICHAGE DES ERREURS
   ============================================= */
// Si des erreurs existent, les afficher
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Erreur inscription - FreelanceEtudiant</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">
                <a href="index.html">🎓 <span>FreelanceEtudiant</span></a>
            </div>
        </div>
    </nav>

    <main class="form-page">
        <div class="form-container form-small">
            <h1 class="form-title">⚠️ Erreur d'inscription</h1>
            <div class="alert alert-error">
                <ul style="margin:0;padding-left:20px;">
                    <?php foreach ($erreurs as $err): ?>
                        <li><?= $err ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <a href="javascript:history.back()" class="btn btn-primary btn-full">
                ← Retour au formulaire
            </a>
        </div>
    </main>
</body>
</html>