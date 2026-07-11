<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['connecte']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: connexion.html');
    exit;
}

$utilisateurs = $pdo->query('
    SELECT id, prenom, nom, email, telephone, type_compte, date_inscription
    FROM utilisateurs
    ORDER BY date_inscription DESC
')->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion utilisateurs - Admin</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar">
    <div class="nav-container">
        <div class="logo"><a href="admin.php">🎓 <span>Admin</span></a></div>
        <ul class="nav-links">
            <li><a href="admin.php">Tableau de bord</a></li>
            <li><a href="admin_utilisateurs.php" class="active">Utilisateurs</a></li>
            <li><a href="admin_offres.php">Offres</a></li>
            <li><a href="deconnexion.php" class="btn-nav">Déconnexion</a></li>
        </ul>
    </div>
</nav>
<main class="dashboard-page">
    <div class="container">
        <h1 class="page-title">Gestion des utilisateurs</h1>
        <?php if (isset($_GET['supprime'])): ?><div class="alert alert-success">Utilisateur supprimé.</div><?php endif; ?>
        <?php if (isset($_GET['erreur'])): ?><div class="alert alert-error">Action impossible.</div><?php endif; ?>
        <div style="background:white;padding:25px;border-radius:16px;box-shadow:var(--shadow);overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;">
                <tr style="background:#f8f9fa;">
                    <th style="padding:12px;text-align:left;">Nom</th>
                    <th style="padding:12px;text-align:left;">Email</th>
                    <th style="padding:12px;text-align:left;">Téléphone</th>
                    <th style="padding:12px;text-align:left;">Rôle</th>
                    <th style="padding:12px;text-align:left;">Action</th>
                </tr>
                <?php foreach ($utilisateurs as $u): ?>
                <tr>
                    <td style="padding:12px;border-top:1px solid #eee;"><?= htmlspecialchars($u['prenom'].' '.$u['nom']) ?></td>
                    <td style="padding:12px;border-top:1px solid #eee;"><?= htmlspecialchars($u['email']) ?></td>
                    <td style="padding:12px;border-top:1px solid #eee;"><?= htmlspecialchars($u['telephone'] ?? '') ?></td>
                    <td style="padding:12px;border-top:1px solid #eee;"><?= htmlspecialchars($u['type_compte']) ?></td>
                    <td style="padding:12px;border-top:1px solid #eee;">
                        <?php if ($u['id'] != $_SESSION['user_id']): ?>
                        <form method="POST" action="admin_actions.php" onsubmit="return confirm('Supprimer cet utilisateur ?');">
                            <input type="hidden" name="action" value="supprimer_utilisateur">
                            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                            <button type="submit" class="btn-danger">Supprimer</button>
                        </form>
                        <?php else: ?>
                            <em>Compte connecté</em>
                        <?php endif; ?>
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
