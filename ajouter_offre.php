<?php
/**
 * Ajout d'une offre de mission (entreprises uniquement)
 * FreelanceEtudiant - Projet SIO1 S2
 */

session_start();
require_once 'config.php';

// Vérifier que l'utilisateur est connecté et est une entreprise
if (!isset($_SESSION['connecte']) || $_SESSION['user_type'] !== 'entreprise') {
    header('Location: connexion.html');
    exit;
}

$erreurs = [];
$succes  = false;

/* =============================================
   TRAITEMENT DU FORMULAIRE (POST)
   ============================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Nettoyage des données
    $titre       = htmlspecialchars(trim($_POST['titre']       ?? ''), ENT_QUOTES, 'UTF-8');
    $description = htmlspecialchars(trim($_POST['description'] ?? ''), ENT_QUOTES, 'UTF-8');
    $categorie   = htmlspecialchars(trim($_POST['categorie']   ?? ''), ENT_QUOTES, 'UTF-8');
    $budget      = (float) ($_POST['budget'] ?? 0);
    $duree       = htmlspecialchars(trim($_POST['duree']       ?? ''), ENT_QUOTES, 'UTF-8');
    $competences = htmlspecialchars(trim($_POST['competences'] ?? ''), ENT_QUOTES, 'UTF-8');

    // Validations
    if (empty($titre))       $erreurs[] = 'Le titre est obligatoire.';
    if (strlen($titre) < 5)  $erreurs[] = 'Le titre doit avoir au moins 5 caractères.';
    if (empty($description)) $erreurs[] = 'La description est obligatoire.';
    if (empty($categorie))   $erreurs[] = 'La catégorie est obligatoire.';
    if ($budget <= 0)        $erreurs[] = 'Le budget doit être supérieur à 0.';
    if (empty($duree))       $erreurs[] = 'La durée est obligatoire.';

    if (empty($erreurs)) {
        // Insertion en base de données
        $stmt = $pdo->prepare('
            INSERT INTO offres 
                (id_entreprise, titre, description, categorie, budget, duree, competences_requises, 
                 statut, date_publication)
            VALUES 
                (:id_ent, :titre, :desc, :cat, :budget, :duree, :comp, "active", NOW())
        ');
        $stmt->execute([
            ':id_ent' => $_SESSION['user_id'],
            ':titre'  => $titre,
            ':desc'   => $description,
            ':cat'    => $categorie,
            ':budget' => $budget,
            ':duree'  => $duree,
            ':comp'   => $competences,
        ]);

        $succes = true;
        header('Location: offres.php?ajout=ok');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter une offre - FreelanceEtudiant</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">
                <a href="index.html">🎓 <span>FreelanceEtudiant</span></a>
            </div>
            <ul class="nav-links">
                <li><a href="index.html">Accueil</a></li>
                <li><a href="offres.php">Offres</a></li>
                <li><a href="dashboard_entreprise.php">Mon espace</a></li>
                <li><a href="deconnexion.php" class="btn-nav">Déconnexion</a></li>
            </ul>
            <div class="hamburger" id="hamburger">
                <span></span><span></span><span></span>
            </div>
        </div>
    </nav>

    <main class="form-page">
        <div class="form-container">
            <h1 class="form-title">📋 Publier une offre</h1>
            <p class="form-subtitle">Décrivez votre besoin pour trouver l'étudiant idéal</p>

            <!-- Messages d'erreur -->
            <?php if (!empty($erreurs)): ?>
            <div class="alert alert-error">
                <ul style="margin:0;padding-left:20px;">
                    <?php foreach ($erreurs as $err): ?>
                        <li><?= $err ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <form method="POST" action="ajouter_offre.php" id="form-offre">

                <div class="form-group">
                    <label for="titre">Titre de la mission *</label>
                    <input type="text" id="titre" name="titre" 
                           value="<?= isset($titre) ? $titre : '' ?>"
                           placeholder="Ex: Création d'un site vitrine" required>
                </div>

                <div class="form-group">
                    <label for="categorie">Catégorie *</label>
                    <select id="categorie" name="categorie" required>
                        <option value="">-- Choisir une catégorie --</option>
                        <option value="web"       <?= (isset($categorie) && $categorie === 'web')       ? 'selected' : '' ?>>Développement Web</option>
                        <option value="design"    <?= (isset($categorie) && $categorie === 'design')    ? 'selected' : '' ?>>Design / Graphisme</option>
                        <option value="redaction" <?= (isset($categorie) && $categorie === 'redaction') ? 'selected' : '' ?>>Rédaction</option>
                        <option value="marketing" <?= (isset($categorie) && $categorie === 'marketing') ? 'selected' : '' ?>>Marketing</option>
                        <option value="autre"     <?= (isset($categorie) && $categorie === 'autre')     ? 'selected' : '' ?>>Autre</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="description">Description de la mission *</label>
                    <textarea id="description" name="description" rows="5"
                              placeholder="Décrivez précisément la mission, les livrables attendus..."
                              required><?= isset($description) ? $description : '' ?></textarea>
                </div>

                <div class="form-group">
                    <label for="competences">Compétences requises</label>
                    <input type="text" id="competences" name="competences"
                           value="<?= isset($competences) ? $competences : '' ?>"
                           placeholder="Ex: HTML, CSS, Photoshop, WordPress...">
                </div>

                <div class="form-group">
                    <label for="budget">Budget (€) *</label>
                    <input type="number" id="budget" name="budget" min="1" step="1"
                           value="<?= isset($budget) ? $budget : '' ?>"
                           placeholder="Ex: 150" required>
                </div>

                <div class="form-group">
                    <label for="duree">Durée estimée *</label>
                    <select id="duree" name="duree" required>
                        <option value="">-- Choisir la durée --</option>
                        <option value="Moins d'une semaine">Moins d'une semaine</option>
                        <option value="1 semaine">1 semaine</option>
                        <option value="2 semaines">2 semaines</option>
                        <option value="1 mois">1 mois</option>
                        <option value="2-3 mois">2-3 mois</option>
                        <option value="Plus de 3 mois">Plus de 3 mois</option>
                    </select>
                </div>

                <div style="display:flex;gap:15px;">
                    <button type="submit" class="btn btn-primary btn-full">
                        📤 Publier l'offre
                    </button>
                    <a href="dashboard_entreprise.php" 
                       class="btn btn-secondary btn-full" style="display:flex;align-items:center;justify-content:center;">
                        Annuler
                    </a>
                </div>
            </form>
        </div>
    </main>

    <footer class="footer-simple">
        <p>© 2025 FreelanceEtudiant - Projet SIO1 S2</p>
    </footer>

    <script src="script.js"></script>
</body>
</html>