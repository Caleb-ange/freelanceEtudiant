<?php
/**
 * Tableau de bord administrateur — onglets + modification profil
 * FreelanceEtudiant - Projet SIO1 S2
 */
session_start();
require_once 'config.php';

if (!isset($_SESSION['connecte']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: connexion.html');
    exit;
}

$adminId = $_SESSION['user_id'];

// ──────────────────────────────────────────────
// TRAITEMENT : modification du profil admin
// ──────────────────────────────────────────────
$flashType    = '';
$flashMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'modifier_profil_admin') {

    $prenom    = htmlspecialchars(trim($_POST['prenom']    ?? ''), ENT_QUOTES, 'UTF-8');
    $nom       = htmlspecialchars(trim($_POST['nom']       ?? ''), ENT_QUOTES, 'UTF-8');
    $telephone = htmlspecialchars(trim($_POST['telephone'] ?? ''), ENT_QUOTES, 'UTF-8');

    $nouveauMdp = $_POST['nouveau_mdp']   ?? '';
    $confirmMdp = $_POST['confirmer_mdp'] ?? '';
    $mdpActuel  = $_POST['mdp_actuel']    ?? '';

    try {
        $stmtU = $pdo->prepare('
            UPDATE utilisateurs
            SET prenom = :prenom, nom = :nom, telephone = :telephone
            WHERE id = :id
        ');
        $stmtU->execute([
            ':prenom'    => $prenom,
            ':nom'       => $nom,
            ':telephone' => $telephone,
            ':id'        => $adminId,
        ]);

        if (!empty($nouveauMdp)) {
            if ($nouveauMdp !== $confirmMdp) {
                $flashType    = 'erreur';
                $flashMessage = 'Les mots de passe ne correspondent pas.';
            } else {
                $stmtHash = $pdo->prepare('SELECT mot_de_passe FROM utilisateurs WHERE id = :id');
                $stmtHash->execute([':id' => $adminId]);
                $hashActuel = $stmtHash->fetchColumn();

                if (!password_verify($mdpActuel, $hashActuel)) {
                    $flashType    = 'erreur';
                    $flashMessage = 'Mot de passe actuel incorrect.';
                } elseif (strlen($nouveauMdp) < 6) {
                    $flashType    = 'erreur';
                    $flashMessage = 'Le nouveau mot de passe doit faire au moins 6 caractères.';
                } else {
                    $stmtMdp = $pdo->prepare('UPDATE utilisateurs SET mot_de_passe = :mdp WHERE id = :id');
                    $stmtMdp->execute([':mdp' => password_hash($nouveauMdp, PASSWORD_DEFAULT), ':id' => $adminId]);
                }
            }
        }

        if ($flashType !== 'erreur') {
            $_SESSION['user_prenom'] = $prenom;
            $flashType    = 'succes';
            $flashMessage = 'Profil mis à jour avec succès !';
        }

    } catch (Exception $e) {
        $flashType    = 'erreur';
        $flashMessage = 'Une erreur est survenue lors de la mise à jour.';
    }
}

// ──────────────────────────────────────────────
// DONNÉES
// ──────────────────────────────────────────────
$stats = [
    'etudiants'    => $pdo->query('SELECT COUNT(*) FROM etudiants')->fetchColumn(),
    'entreprises'  => $pdo->query('SELECT COUNT(*) FROM entreprises')->fetchColumn(),
    'offres'       => $pdo->query('SELECT COUNT(*) FROM offres')->fetchColumn(),
    'candidatures' => $pdo->query('SELECT COUNT(*) FROM candidatures')->fetchColumn(),
];

$dernieresOffres = $pdo->query('
    SELECT o.id, o.titre, o.categorie, o.budget, o.statut, e.nom_entreprise
    FROM offres o
    LEFT JOIN entreprises e ON o.id_entreprise = e.id_utilisateur
    ORDER BY o.date_publication DESC
    LIMIT 5
')->fetchAll();

// Profil admin
$stmtProfil = $pdo->prepare('SELECT * FROM utilisateurs WHERE id = :id');
$stmtProfil->execute([':id' => $adminId]);
$profil = $stmtProfil->fetch();

// Onglet actif
$ongletActif = $_GET['onglet'] ?? 'dashboard';
if ($flashType !== '') $ongletActif = 'profil';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - FreelanceEtudiant</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* ── Onglets ─────────────────────────────── */
        .tabs-nav {
            display: flex;
            border-bottom: 2px solid #e0e0e0;
            margin-bottom: 28px;
        }

        .tab-btn {
            padding: 13px 26px;
            background: none;
            border: none;
            border-bottom: 3px solid transparent;
            margin-bottom: -2px;
            font-size: 0.97rem;
            font-weight: 600;
            color: #6c757d;
            cursor: pointer;
            transition: color 0.2s, border-color 0.2s;
        }

        .tab-btn:hover  { color: #6c63ff; }
        .tab-btn.active { color: #6c63ff; border-bottom-color: #6c63ff; }

        .tab-panel        { display: none; }
        .tab-panel.active { display: block; }

        /* ── Formulaire profil ───────────────────── */
        .profil-form {
            background: white;
            border-radius: 16px;
            padding: 32px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.07);
        }

        .form-section-title {
            font-size: 1rem;
            font-weight: 700;
            color: #6c63ff;
            margin: 28px 0 16px;
            padding-bottom: 8px;
            border-bottom: 2px solid #f0eeff;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-section-title:first-child { margin-top: 0; }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .form-group.full { grid-column: 1 / -1; }

        .form-group label {
            font-size: 0.88rem;
            font-weight: 600;
            color: #2d2d2d;
        }

        .form-group input {
            padding: 11px 14px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 0.92rem;
            outline: none;
            transition: border-color 0.25s, box-shadow 0.25s;
            background: #fafafa;
            font-family: inherit;
        }

        .form-group input:focus {
            border-color: #6c63ff;
            box-shadow: 0 0 0 3px rgba(108,99,255,0.12);
            background: white;
        }

        .form-group input[disabled] {
            background: #f0f0f0;
            color: #999;
            cursor: not-allowed;
        }

        .form-hint {
            font-size: 0.78rem;
            color: #6c757d;
            margin-top: 2px;
        }

        /* Badge rôle admin */
        .badge-admin {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(108,99,255,0.12);
            color: #6c63ff;
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 0.82rem;
            font-weight: 700;
            margin-bottom: 20px;
        }

        /* Section mot de passe */
        .mdp-section {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 22px;
            margin-top: 28px;
            border: 2px dashed #e0e0e0;
        }

        .mdp-section summary {
            font-weight: 700;
            font-size: 0.95rem;
            color: #2d2d2d;
            cursor: pointer;
            user-select: none;
        }

        .mdp-section summary:hover { color: #6c63ff; }

        .mdp-fields { margin-top: 18px; }

        /* Bouton sauvegarder */
        .btn-sauvegarder {
            background: linear-gradient(135deg, #6c63ff, #8b5cf6);
            color: white;
            padding: 13px 32px;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 24px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-sauvegarder:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(108,99,255,0.4);
        }

        /* Avatar */
        .profil-avatar {
            width: 72px; height: 72px;
            border-radius: 50%;
            background: linear-gradient(135deg, #6c63ff, #ff6584);
            color: white;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.7rem; font-weight: 800;
            margin-bottom: 14px;
            text-transform: uppercase;
        }

        /* Flash */
        .flash-msg {
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 22px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: fadeIn 0.4s ease;
        }

        .flash-succes { background: rgba(40,167,69,0.1);  color: #155724; border: 1px solid rgba(40,167,69,0.3); }
        .flash-erreur { background: rgba(220,53,69,0.1);  color: #721c24; border: 1px solid rgba(220,53,69,0.3); }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-8px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 768px) {
            .form-grid { grid-template-columns: 1fr; }
            .profil-form { padding: 20px; }
            .tab-btn { padding: 11px 14px; font-size: 0.88rem; }
        }
    </style>
</head>
<body>
<nav class="navbar">
    <div class="nav-container">
        <div class="logo"><a href="admin.php">🎓 <span>Admin</span></a></div>
        <ul class="nav-links">
            <li><a href="admin.php" class="active">Tableau de bord</a></li>
            <li><a href="admin_utilisateurs.php">Utilisateurs</a></li>
            <li><a href="admin_offres.php">Offres</a></li>
            <li><a href="deconnexion.php" class="btn-nav">Déconnexion</a></li>
        </ul>
    </div>
</nav>

<main class="dashboard-page">
    <div class="container">

        <h1 class="page-title">Tableau de bord administrateur</h1>
        <p class="form-subtitle">
            Bienvenue <?= htmlspecialchars($_SESSION['user_prenom']) ?>,
            vous pouvez contrôler les utilisateurs et les offres.
        </p>

        <!-- ══════════════════════════════════
             ONGLETS
             ══════════════════════════════════ -->
        <div class="tabs-nav">
            <button class="tab-btn <?= $ongletActif === 'dashboard' ? 'active' : '' ?>"
                    onclick="ouvrirOnglet('dashboard', this)">
                📊 Tableau de bord
            </button>
            <button class="tab-btn <?= $ongletActif === 'profil' ? 'active' : '' ?>"
                    onclick="ouvrirOnglet('profil', this)">
                👤 Mon profil
            </button>
        </div>

        <!-- ──────────────────────────────────
             PANNEAU : TABLEAU DE BORD
             ────────────────────────────────── -->
        <div id="panel-dashboard"
             class="tab-panel <?= $ongletActif === 'dashboard' ? 'active' : '' ?>">

            <!-- Statistiques -->
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:20px;margin-bottom:30px;">
                <div class="stat-card"><span class="stat-number"><?= $stats['etudiants'] ?></span><p>Étudiants</p></div>
                <div class="stat-card"><span class="stat-number"><?= $stats['entreprises'] ?></span><p>Entreprises</p></div>
                <div class="stat-card"><span class="stat-number"><?= $stats['offres'] ?></span><p>Offres</p></div>
                <div class="stat-card"><span class="stat-number"><?= $stats['candidatures'] ?></span><p>Candidatures</p></div>
            </div>

            <!-- Actions rapides -->
            <div style="display:flex;gap:15px;flex-wrap:wrap;margin-bottom:30px;">
                <a href="admin_utilisateurs.php" class="btn btn-primary">👥 Gérer les utilisateurs</a>
                <a href="admin_offres.php" class="btn btn-secondary">📋 Gérer les offres</a>
            </div>

            <!-- Dernières offres -->
            <div style="background:white;padding:25px;border-radius:16px;box-shadow:var(--shadow);">
                <h2>Dernières offres publiées</h2>
                <div style="overflow-x:auto;">
                    <table style="width:100%;border-collapse:collapse;margin-top:15px;">
                        <tr style="background:#f8f9fa;">
                            <th style="padding:12px;text-align:left;">Titre</th>
                            <th style="padding:12px;text-align:left;">Entreprise</th>
                            <th style="padding:12px;text-align:left;">Catégorie</th>
                            <th style="padding:12px;text-align:left;">Budget</th>
                            <th style="padding:12px;text-align:left;">Statut</th>
                        </tr>
                        <?php foreach ($dernieresOffres as $offre): ?>
                        <tr>
                            <td style="padding:12px;border-top:1px solid #eee;"><?= htmlspecialchars($offre['titre']) ?></td>
                            <td style="padding:12px;border-top:1px solid #eee;"><?= htmlspecialchars($offre['nom_entreprise'] ?? 'Non renseigné') ?></td>
                            <td style="padding:12px;border-top:1px solid #eee;"><?= htmlspecialchars($offre['categorie']) ?></td>
                            <td style="padding:12px;border-top:1px solid #eee;"><?= number_format((float)$offre['budget'], 2, ',', ' ') ?> €</td>
                            <td style="padding:12px;border-top:1px solid #eee;"><?= htmlspecialchars($offre['statut']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            </div>

        </div><!-- fin #panel-dashboard -->

        <!-- ──────────────────────────────────
             PANNEAU : MON PROFIL
             ────────────────────────────────── -->
        <div id="panel-profil"
             class="tab-panel <?= $ongletActif === 'profil' ? 'active' : '' ?>">

            <!-- Flash -->
            <?php if (!empty($flashMessage)): ?>
                <div class="flash-msg flash-<?= $flashType ?>" id="flash-profil">
                    <?= $flashType === 'succes' ? '✅' : '❌' ?>
                    <?= htmlspecialchars($flashMessage) ?>
                </div>
            <?php endif; ?>

            <div class="profil-form">

                <!-- Avatar + infos -->
                <div class="profil-avatar">
                    <?= strtoupper(substr($profil['prenom'], 0, 1) . substr($profil['nom'], 0, 1)) ?>
                </div>
                <div class="badge-admin">🛡️ Administrateur</div>
                <p style="color:#6c757d;font-size:0.9rem;margin-bottom:24px;">
                    Compte créé le <?= date('d/m/Y', strtotime($profil['date_inscription'])) ?>
                    &nbsp;·&nbsp; <?= htmlspecialchars($profil['email']) ?>
                </p>

                <form method="POST" action="admin.php?onglet=profil">
                    <input type="hidden" name="action" value="modifier_profil_admin">

                    <!-- Informations personnelles -->
                    <div class="form-section-title">👤 Informations personnelles</div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="prenom">Prénom</label>
                            <input type="text" id="prenom" name="prenom"
                                   value="<?= htmlspecialchars($profil['prenom']) ?>"
                                   required maxlength="60">
                        </div>
                        <div class="form-group">
                            <label for="nom">Nom</label>
                            <input type="text" id="nom" name="nom"
                                   value="<?= htmlspecialchars($profil['nom']) ?>"
                                   required maxlength="60">
                        </div>
                        <div class="form-group">
                            <label for="telephone">Téléphone</label>
                            <input type="tel" id="telephone" name="telephone"
                                   value="<?= htmlspecialchars($profil['telephone'] ?? '') ?>"
                                   placeholder="06 00 00 00 00" maxlength="20">
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email"
                                   value="<?= htmlspecialchars($profil['email']) ?>"
                                   disabled>
                            <span class="form-hint">L'email ne peut pas être modifié.</span>
                        </div>
                        <div class="form-group">
                            <label>Rôle</label>
                            <input type="text" value="Administrateur" disabled>
                        </div>
                    </div>

                    <!-- Changer le mot de passe -->
                    <details class="mdp-section">
                        <summary>🔒 Modifier mon mot de passe</summary>
                        <div class="mdp-fields">
                            <div class="form-grid">
                                <div class="form-group full">
                                    <label for="mdp_actuel">Mot de passe actuel</label>
                                    <input type="password" id="mdp_actuel" name="mdp_actuel"
                                           placeholder="Entrez votre mot de passe actuel"
                                           autocomplete="current-password">
                                </div>
                                <div class="form-group">
                                    <label for="nouveau_mdp">Nouveau mot de passe</label>
                                    <input type="password" id="nouveau_mdp" name="nouveau_mdp"
                                           placeholder="Minimum 6 caractères"
                                           autocomplete="new-password" minlength="6">
                                </div>
                                <div class="form-group">
                                    <label for="confirmer_mdp">Confirmer le nouveau mot de passe</label>
                                    <input type="password" id="confirmer_mdp" name="confirmer_mdp"
                                           placeholder="Répétez le nouveau mot de passe"
                                           autocomplete="new-password">
                                </div>
                            </div>
                            <span class="form-hint" style="display:block;margin-top:6px;">
                                Laissez vide si vous ne souhaitez pas changer votre mot de passe.
                            </span>
                        </div>
                    </details>

                    <button type="submit" class="btn-sauvegarder">
                        💾 Sauvegarder les modifications
                    </button>

                </form>
            </div>

        </div><!-- fin #panel-profil -->

    </div>
</main>

<script src="script.js"></script>
<script>
function ouvrirOnglet(nom, bouton) {
    document.querySelectorAll('.tab-panel').forEach(function (p) { p.classList.remove('active'); });
    document.querySelectorAll('.tab-btn').forEach(function (b)   { b.classList.remove('active'); });
    document.getElementById('panel-' + nom).classList.add('active');
    bouton.classList.add('active');
}

document.addEventListener('DOMContentLoaded', function () {
    // Fermeture auto du flash
    var flash = document.getElementById('flash-profil');
    if (flash) {
        setTimeout(function () {
            flash.style.transition = 'opacity 0.5s ease';
            flash.style.opacity    = '0';
            setTimeout(function () { flash.style.display = 'none'; }, 500);
        }, 4000);
    }

    // Validation côté client : les deux nouveaux mdp doivent correspondre
    var form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function (e) {
            var n = document.getElementById('nouveau_mdp').value;
            var c = document.getElementById('confirmer_mdp').value;
            if (n && n !== c) {
                e.preventDefault();
                alert('Les mots de passe ne correspondent pas.');
            }
        });
    }
});
</script>
</body>
</html>
