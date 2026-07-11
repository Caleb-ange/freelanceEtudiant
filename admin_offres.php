<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['connecte']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: connexion.html');
    exit;
}

$offres = $pdo->query('
    SELECT o.id, o.titre, o.categorie, o.budget, o.statut, o.date_publication, e.nom_entreprise
    FROM offres o
    LEFT JOIN entreprises e ON o.id_entreprise = e.id_utilisateur
    ORDER BY o.date_publication DESC
')->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion offres - Admin</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar">
    <div class="nav-container">
        <div class="logo"><a href="admin.php">🎓 <span>Admin</span></a></div>
        <ul class="nav-links">
            <li><a href="admin.php">Tableau de bord</a></li>
            <li><a href="admin_utilisateurs.php">Utilisateurs</a></li>
            <li><a href="admin_offres.php" class="active">Offres</a></li>
            <li><a href="deconnexion.php" class="btn-nav">Déconnexion</a></li>
        </ul>
    </div>
</nav>
<main class="dashboard-page">
    <div class="container">
        <h1 class="page-title">Gestion des offres</h1>
        <?php if (isset($_GET['supprime'])): ?><div class="alert alert-success">Offre supprimée.</div><?php endif; ?>
        <div style="background:white;padding:25px;border-radius:16px;box-shadow:var(--shadow);overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;">
                <tr style="background:#f8f9fa;">
                    <th style="padding:12px;text-align:left;">Titre</th>
                    <th style="padding:12px;text-align:left;">Entreprise</th>
                    <th style="padding:12px;text-align:left;">Catégorie</th>
                    <th style="padding:12px;text-align:left;">Budget</th>
                    <th style="padding:12px;text-align:left;">Statut</th>
                    <th style="padding:12px;text-align:left;">Action</th>
                </tr>
                <?php foreach ($offres as $o): ?>
                <tr>
                    <td style="padding:12px;border-top:1px solid #eee;"><?= htmlspecialchars($o['titre']) ?></td>
                    <td style="padding:12px;border-top:1px solid #eee;"><?= htmlspecialchars($o['nom_entreprise'] ?? 'Non renseigné') ?></td>
                    <td style="padding:12px;border-top:1px solid #eee;"><?= htmlspecialchars($o['categorie']) ?></td>
                    <td style="padding:12px;border-top:1px solid #eee;"><?= number_format((float)$o['budget'], 2, ',', ' ') ?> €</td>
                    <td style="padding:12px;border-top:1px solid #eee;"><?= htmlspecialchars($o['statut']) ?></td>
                    <td style="padding:12px;border-top:1px solid #eee;">
                        <form method="POST" action="admin_actions.php" onsubmit="return confirm('Supprimer cette offre ?');">
                            <input type="hidden" name="action" value="supprimer_offre">
                            <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
                            <button type="submit" class="btn-danger">Supprimer</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>
</main>
<script src="script.js"></script>
</body>
</html>
