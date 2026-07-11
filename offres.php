<?php
/**
 * Affichage de toutes les offres de missions
 * FreelanceEtudiant - Projet SIO1 S2
 */

session_start();
require_once 'config.php';

/* =============================================
   RÉCUPÉRATION DES OFFRES DEPUIS LA BASE
   ============================================= */

// Filtres de recherche
$recherche = htmlspecialchars(trim($_GET['q']          ?? ''), ENT_QUOTES, 'UTF-8');
$categorie = htmlspecialchars(trim($_GET['categorie']  ?? ''), ENT_QUOTES, 'UTF-8');
$budget    = htmlspecialchars(trim($_GET['budget']     ?? ''), ENT_QUOTES, 'UTF-8');

// Construction de la requête avec filtres
$sql    = '
    SELECT o.*, u.prenom, u.nom, e.nom_entreprise
    FROM offres o
    JOIN utilisateurs u ON o.id_entreprise = u.id
    JOIN entreprises  e ON o.id_entreprise = e.id_utilisateur
    WHERE o.statut = "active"
';
$params = [];

if (!empty($recherche)) {
    $sql     .= ' AND (o.titre LIKE :recherche OR o.description LIKE :recherche2)';
    $params[':recherche']  = '%' . $recherche . '%';
    $params[':recherche2'] = '%' . $recherche . '%';
}

if (!empty($categorie)) {
    $sql             .= ' AND o.categorie = :categorie';
    $params[':categorie'] = $categorie;
}

if ($budget === '0-100') {
    $sql .= ' AND o.budget BETWEEN 0 AND 100';
} elseif ($budget === '100-300') {
    $sql .= ' AND o.budget BETWEEN 101 AND 300';
} elseif ($budget === '300+') {
    $sql .= ' AND o.budget > 300';
}

$sql .= ' ORDER BY o.date_publication DESC';

$stmt  = $pdo->prepare($sql);
$stmt->execute($params);
$offres = $stmt->fetchAll();

// Nombre total d'offres
$totalStmt = $pdo->query('SELECT COUNT(*) FROM offres WHERE statut = "active"');
$totalOffres = $totalStmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Offres - FreelanceEtudiant</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <!-- NAVIGATION -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">
                <a href="index.html">🎓 <span>FreelanceEtudiant</span></a>
            </div>
            <ul class="nav-links">
                <li><a href="index.html">Accueil</a></li>
                <li><a href="offres.php" class="active">Offres</a></li>
                <?php if (isset($_SESSION['connecte'])): ?>
                    <li><a href="<?= $_SESSION['user_type'] === 'entreprise' ? 'dashboard_entreprise.php' : 'dashboard_etudiant.php' ?>">
                        👤 <?= $_SESSION['user_prenom'] ?>
                    </a></li>
                    <li><a href="deconnexion.php" class="btn-nav">Déconnexion</a></li>
                <?php else: ?>
                    <li><a href="connexion.html">Connexion</a></li>
                    <li><a href="inscription.html" class="btn-nav">S'inscrire</a></li>
                <?php endif; ?>
            </ul>
            <div class="hamburger" id="hamburger">
                <span></span><span></span><span></span>
            </div>
        </div>
    </nav>

    <main class="offres-page">
        <div class="container">
            <h1 class="page-title">
                📋 Toutes les offres 
                <span style="font-size:1rem;color:var(--gray);font-weight:normal;">
                    (<?= $totalOffres ?> disponibles)
                </span>
            </h1>

            <!-- FORMULAIRE DE FILTRES -->
            <form method="GET" action="offres.php" class="filters-bar">
                <input type="text" name="q" value="<?= $recherche ?>"
                       placeholder="🔍 Rechercher une offre..."
                       class="search-input" id="search-input">

                <select name="categorie" id="filter-categorie" class="filter-select">
                    <option value="">Toutes catégories</option>
                    <option value="web"        <?= $categorie === 'web'       ? 'selected' : '' ?>>Développement Web</option>
                    <option value="design"     <?= $categorie === 'design'    ? 'selected' : '' ?>>Design / Graphisme</option>
                    <option value="redaction"  <?= $categorie === 'redaction' ? 'selected' : '' ?>>Rédaction</option>
                    <option value="marketing"  <?= $categorie === 'marketing' ? 'selected' : '' ?>>Marketing</option>
                    <option value="autre"      <?= $categorie === 'autre'     ? 'selected' : '' ?>>Autre</option>
                </select>

                <select name="budget" id="filter-budget" class="filter-select">
                    <option value="">Tous budgets</option>
                    <option value="0-100"   <?= $budget === '0-100'   ? 'selected' : '' ?>>0 - 100€</option>
                    <option value="100-300" <?= $budget === '100-300' ? 'selected' : '' ?>>100 - 300€</option>
                    <option value="300+"    <?= $budget === '300+'    ? 'selected' : '' ?>>300€ et plus</option>
                </select>

                <button type="submit" class="btn btn-primary" style="border-radius:8px;padding:12px 20px;">
                    Filtrer
                </button>
            </form>

            <!-- BOUTON AJOUTER UNE OFFRE (entreprise seulement) -->
            <?php if (isset($_SESSION['connecte']) && $_SESSION['user_type'] === 'entreprise'): ?>
            <div style="margin-bottom:20px;">
                <a href="ajouter_offre.php" class="btn btn-primary">
                    + Publier une nouvelle offre
                </a>
            </div>
            <?php endif; ?>

            <!-- LISTE DES OFFRES -->
            <div class="offers-list" id="offers-list">
                <?php if (empty($offres)): ?>
                    <div class="no-offers">
                        <p>😕 Aucune offre ne correspond à votre recherche.</p>
                        <a href="offres.php" class="btn btn-secondary" style="margin-top:15px;">
                            Voir toutes les offres
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($offres as $offre): ?>
                    <div class="offer-item" 
                         data-titre="<?= strtolower($offre['titre']) ?>"
                         data-categorie="<?= strtolower($offre['categorie']) ?>">
                        
                        <div class="offer-tag"><?= ucfirst($offre['categorie']) ?></div>
                        
                        <h3><?= $offre['titre'] ?></h3>
                        
                        <p class="offer-company">
                            🏢 <?= $offre['nom_entreprise'] ?>
                        </p>
                        
                        <p class="offer-desc">
                            <?= substr($offre['description'], 0, 150) ?>
                            <?= strlen($offre['description']) > 150 ? '...' : '' ?>
                        </p>
                        
                        <div class="offer-footer">
                            <span class="offer-price">
                                💰 <?= number_format($offre['budget'], 0, ',', ' ') ?>€
                            </span>
                            <span class="offer-duration">
                                ⏱️ <?= $offre['duree'] ?>
                            </span>
                        </div>

                        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:12px;">
                            <small style="color:var(--gray);">
                                📅 <?= date('d/m/Y', strtotime($offre['date_publication'])) ?>
                            </small>
                            
                            <?php if (isset($_SESSION['connecte']) && $_SESSION['user_type'] === 'etudiant'): ?>
                                <a href="candidatercv.php?id=<?= $offre['id'] ?>" 
                                   class="btn btn-small">
                                    Candidater ✉️
                                </a>
                            <?php else: ?>
                                <a href="connexion.html" class="btn btn-small">
                                    Voir l'offre →
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <footer class="footer-simple">
        <p>© 2025 FreelanceEtudiant - Projet SIO1 S2</p>
    </footer>

    <script src="script.js"></script>
</body>
</html>