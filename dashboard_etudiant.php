<?php
/**
 * Tableau de bord étudiant — onglets + modification profil
 * FreelanceEtudiant - Projet SIO1 S2
 */

session_start();
require_once 'config.php';

if (!isset($_SESSION['connecte']) || $_SESSION['user_type'] !== 'etudiant') {
    header('Location: connexion.html');
    exit;
}

$userId = $_SESSION['user_id'];

// ──────────────────────────────────────────────
// TRAITEMENT : modification du profil
// ──────────────────────────────────────────────
$flashType    = '';
$flashMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'modifier_profil') {

    $prenom        = htmlspecialchars(trim($_POST['prenom']        ?? ''), ENT_QUOTES, 'UTF-8');
    $nom           = htmlspecialchars(trim($_POST['nom']           ?? ''), ENT_QUOTES, 'UTF-8');
    $telephone     = htmlspecialchars(trim($_POST['telephone']     ?? ''), ENT_QUOTES, 'UTF-8');
    $ecole         = htmlspecialchars(trim($_POST['ecole']         ?? ''), ENT_QUOTES, 'UTF-8');
    $niveau_etudes = htmlspecialchars(trim($_POST['niveau_etudes'] ?? ''), ENT_QUOTES, 'UTF-8');
    $competences   = htmlspecialchars(trim($_POST['competences']   ?? ''), ENT_QUOTES, 'UTF-8');
    $disponibilite = htmlspecialchars(trim($_POST['disponibilite'] ?? ''), ENT_QUOTES, 'UTF-8');

    // Nouveau mot de passe (optionnel)
    $nouveauMdp  = $_POST['nouveau_mdp']    ?? '';
    $confirmMdp  = $_POST['confirmer_mdp']  ?? '';
    $mdpActuel   = $_POST['mdp_actuel']     ?? '';

    try {
        // Mise à jour table utilisateurs
        $stmtU = $pdo->prepare('
            UPDATE utilisateurs
            SET prenom = :prenom, nom = :nom, telephone = :telephone
            WHERE id = :id
        ');
        $stmtU->execute([
            ':prenom'    => $prenom,
            ':nom'       => $nom,
            ':telephone' => $telephone,
            ':id'        => $userId,
        ]);

        // Mise à jour table etudiants
        $stmtE = $pdo->prepare('
            UPDATE etudiants
            SET ecole = :ecole, niveau_etudes = :niveau, competences = :comp, disponibilite = :dispo
            WHERE id_utilisateur = :id
        ');
        $stmtE->execute([
            ':ecole'  => $ecole,
            ':niveau' => $niveau_etudes,
            ':comp'   => $competences,
            ':dispo'  => $disponibilite,
            ':id'     => $userId,
        ]);

        // Changement de mot de passe si rempli
        if (!empty($nouveauMdp)) {
            if ($nouveauMdp !== $confirmMdp) {
                $flashType    = 'erreur';
                $flashMessage = 'Les mots de passe ne correspondent pas.';
            } else {
                // Vérifier l'ancien mot de passe
                $stmtMdp = $pdo->prepare('SELECT mot_de_passe FROM utilisateurs WHERE id = :id');
                $stmtMdp->execute([':id' => $userId]);
                $hashActuel = $stmtMdp->fetchColumn();

                if (!password_verify($mdpActuel, $hashActuel)) {
                    $flashType    = 'erreur';
                    $flashMessage = 'Mot de passe actuel incorrect.';
                } elseif (strlen($nouveauMdp) < 6) {
                    $flashType    = 'erreur';
                    $flashMessage = 'Le nouveau mot de passe doit faire au moins 6 caractères.';
                } else {
                    $stmtNewMdp = $pdo->prepare('UPDATE utilisateurs SET mot_de_passe = :mdp WHERE id = :id');
                    $stmtNewMdp->execute([':mdp' => password_hash($nouveauMdp, PASSWORD_DEFAULT), ':id' => $userId]);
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
$stmt = $pdo->prepare('
    SELECT u.*, e.*
    FROM utilisateurs u
    JOIN etudiants e ON u.id = e.id_utilisateur
    WHERE u.id = :id
');
$stmt->execute([':id' => $userId]);
$profil = $stmt->fetch();

$stmtCandid = $pdo->prepare('SELECT COUNT(*) FROM candidatures WHERE id_etudiant = :id');
$stmtCandid->execute([':id' => $userId]);
$nbCandidatures = $stmtCandid->fetchColumn();

$stmtMesCandid = $pdo->prepare('
    SELECT c.*, o.titre, o.budget, e2.nom_entreprise
    FROM candidatures c
    JOIN offres o ON c.id_offre = o.id
    JOIN entreprises e2 ON o.id_entreprise = e2.id_utilisateur
    WHERE c.id_etudiant = :id
    ORDER BY c.date_candidature DESC
    LIMIT 5
');
$stmtMesCandid->execute([':id' => $userId]);
$mesCandidatures = $stmtMesCandid->fetchAll();

$stmtOffres = $pdo->query('SELECT COUNT(*) FROM offres WHERE statut = "active"');
$nbOffres   = $stmtOffres->fetchColumn();

$sAcc = $pdo->prepare('SELECT COUNT(*) FROM candidatures WHERE id_etudiant = :id AND statut = "acceptee"');
$sAcc->execute([':id' => $userId]);
$nbAcceptees = $sAcc->fetchColumn();

// Onglet actif
$ongletActif = $_GET['onglet'] ?? 'candidatures';
if ($flashType !== '') $ongletActif = 'profil'; // rester sur profil après soumission
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon espace - FreelanceEtudiant</title>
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

        .tab-panel         { display: none; }
        .tab-panel.active  { display: block; }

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

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 11px 14px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 0.92rem;
            outline: none;
            transition: border-color 0.25s, box-shadow 0.25s;
            background: #fafafa;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #6c63ff;
            box-shadow: 0 0 0 3px rgba(108,99,255,0.12);
            background: white;
        }

        .form-group textarea { resize: vertical; min-height: 90px; }

        .form-hint {
            font-size: 0.78rem;
            color: #6c757d;
            margin-top: 2px;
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
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .mdp-section summary:hover { color: #6c63ff; }

        .mdp-fields {
            margin-top: 18px;
        }

        /* Bouton de sauvegarde */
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

        /* Avatar initiales */
        .profil-avatar {
            width: 72px; height: 72px;
            border-radius: 50%;
            background: linear-gradient(135deg, #6c63ff, #ff6584);
            color: white;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.7rem; font-weight: 800;
            margin-bottom: 18px;
            text-transform: uppercase;
        }

        /* Flash messages */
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
            <div class="logo">
                <a href="index.html">🎓 <span>FreelanceEtudiant</span></a>
            </div>
            <ul class="nav-links">
                <li><a href="index.html">Accueil</a></li>
                <li><a href="offres.php">Offres</a></li>
                <li><a href="dashboard_etudiant.php" class="active">Mon espace</a></li>
                <li><a href="deconnexion.php" class="btn-nav">Déconnexion</a></li>
            </ul>
            <div class="hamburger" id="hamburger">
                <span></span><span></span><span></span>
            </div>
        </div>
    </nav>

    <main class="dashboard">
        <div class="container">

            <!-- En-tête -->
            <div class="dashboard-header">
                <h1>👋 Bonjour, <?= htmlspecialchars($_SESSION['user_prenom']) ?> !</h1>
                <p>Bienvenue sur votre espace étudiant</p>
            </div>

            <!-- Statistiques rapides -->
            <div class="dashboard-grid">
                <div class="dashboard-card">
                    <div class="stat-num"><?= $nbCandidatures ?></div>
                    <p>Mes candidatures</p>
                </div>
                <div class="dashboard-card">
                    <div class="stat-num"><?= $nbOffres ?></div>
                    <p>Offres disponibles</p>
                </div>
                <div class="dashboard-card">
                    <div class="stat-num"><?= $nbAcceptees ?></div>
                    <p>Missions acceptées</p>
                </div>
            </div>

            <!-- ══════════════════════════════════
                 ONGLETS
                 ══════════════════════════════════ -->
            <div class="tabs-nav">
                <button class="tab-btn <?= $ongletActif === 'candidatures' ? 'active' : '' ?>"
                        onclick="ouvrirOnglet('candidatures', this)">
                    📨 Mes candidatures
                </button>
                <button class="tab-btn <?= $ongletActif === 'profil' ? 'active' : '' ?>"
                        onclick="ouvrirOnglet('profil', this)">
                    👤 Mon profil
                </button>
            </div>

            <!-- ──────────────────────────────────
                 PANNEAU : MES CANDIDATURES
                 ────────────────────────────────── -->
            <div id="panel-candidatures"
                 class="tab-panel <?= $ongletActif === 'candidatures' ? 'active' : '' ?>">

                <div class="table-container">
                    <h2>📨 Mes candidatures</h2>
                    <?php if (empty($mesCandidatures)): ?>
                        <div class="alert alert-info">
                            Vous n'avez pas encore candidaté.
                            <a href="offres.php" class="link">Voir les offres disponibles →</a>
                        </div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Mission</th>
                                    <th>Entreprise</th>
                                    <th>Budget</th>
                                    <th>Date</th>
                                    <th>Statut</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($mesCandidatures as $cand): ?>
                                <tr>
                                    <td><?= htmlspecialchars($cand['titre']) ?></td>
                                    <td><?= htmlspecialchars($cand['nom_entreprise']) ?></td>
                                    <td><?= $cand['budget'] ?>€</td>
                                    <td><?= date('d/m/Y', strtotime($cand['date_candidature'])) ?></td>
                                    <td>
                                        <?php
                                        $badges = [
                                            'en_attente' => '<span class="badge badge-etudiant">⏳ En attente</span>',
                                            'acceptee'   => '<span class="badge badge-active">✅ Acceptée</span>',
                                            'refusee'    => '<span class="badge badge-closed">❌ Refusée</span>',
                                        ];
                                        echo $badges[$cand['statut']] ?? htmlspecialchars($cand['statut']);
                                        ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>

                    <div style="margin-top:20px;">
                        <a href="offres.php" class="btn btn-primary">🔍 Explorer les offres</a>
                    </div>
                </div>
            </div>

            <!-- ──────────────────────────────────
                 PANNEAU : MON PROFIL
                 ────────────────────────────────── -->
            <div id="panel-profil"
                 class="tab-panel <?= $ongletActif === 'profil' ? 'active' : '' ?>">

                <!-- Message flash -->
                <?php if (!empty($flashMessage)): ?>
                    <div class="flash-msg flash-<?= $flashType ?>" id="flash-profil">
                        <?= $flashType === 'succes' ? '✅' : '❌' ?>
                        <?= $flashMessage ?>
                    </div>
                <?php endif; ?>

                <div class="profil-form">

                    <!-- Avatar + nom actuel -->
                    <div class="profil-avatar">
                        <?= strtoupper(substr($profil['prenom'], 0, 1) . substr($profil['nom'], 0, 1)) ?>
                    </div>
                    <p style="color:#6c757d;font-size:0.9rem;margin-bottom:24px;">
                        Compte créé le <?= date('d/m/Y', strtotime($profil['date_inscription'] ?? 'now')) ?>
                        &nbsp;·&nbsp; <?= htmlspecialchars($profil['email']) ?>
                    </p>

                    <form method="POST" action="dashboard_etudiant.php?onglet=profil">
                        <input type="hidden" name="action" value="modifier_profil">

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
                            <div class="form-group full">
                                <label for="telephone">Téléphone</label>
                                <input type="tel" id="telephone" name="telephone"
                                       value="<?= htmlspecialchars($profil['telephone'] ?? '') ?>"
                                       placeholder="06 00 00 00 00" maxlength="20">
                            </div>
                        </div>

                        <!-- Informations académiques -->
                        <div class="form-section-title">🎓 Parcours académique</div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="ecole">École / Établissement</label>
                                <input type="text" id="ecole" name="ecole"
                                       value="<?= htmlspecialchars($profil['ecole'] ?? '') ?>"
                                       placeholder="Ex : IUT de Paris" maxlength="120">
                            </div>
                            <div class="form-group">
                                <label for="niveau_etudes">Niveau d'études</label>
                                <select id="niveau_etudes" name="niveau_etudes">
                                    <?php
                                    $niveaux = ['bac', 'bac+1', 'bac+2', 'bac+3', 'bac+4', 'bac+5'];
                                    foreach ($niveaux as $n):
                                    ?>
                                        <option value="<?= $n ?>"
                                            <?= ($profil['niveau_etudes'] ?? '') === $n ? 'selected' : '' ?>>
                                            <?= strtoupper($n) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="disponibilite">Disponibilité</label>
                                <select id="disponibilite" name="disponibilite">
                                    <?php
                                    $dispos = [
                                        'week-end'      => 'Week-end',
                                        'soir'          => 'Soirs',
                                        'vacances'      => 'Vacances scolaires',
                                        'temps_partiel' => 'Temps partiel',
                                        'flexible'      => 'Flexible',
                                    ];
                                    foreach ($dispos as $val => $label):
                                    ?>
                                        <option value="<?= $val ?>"
                                            <?= ($profil['disponibilite'] ?? '') === $val ? 'selected' : '' ?>>
                                            <?= $label ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group full">
                                <label for="competences">Compétences</label>
                                <textarea id="competences" name="competences"
                                          placeholder="Ex : PHP, HTML, CSS, JavaScript, Python..."
                                          maxlength="500"><?= htmlspecialchars($profil['competences'] ?? '') ?></textarea>
                                <span class="form-hint">Séparez les compétences par des virgules.</span>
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

    <footer class="footer-simple">
        <p>© 2025 FreelanceEtudiant - Projet SIO1 S2</p>
    </footer>

    <script src="script.js"></script>
    <script>
    function ouvrirOnglet(nom, bouton) {
        document.querySelectorAll('.tab-panel').forEach(function (p) { p.classList.remove('active'); });
        document.querySelectorAll('.tab-btn').forEach(function (b)   { b.classList.remove('active'); });
        document.getElementById('panel-' + nom).classList.add('active');
        bouton.classList.add('active');
    }

    document.addEventListener('DOMContentLoaded', function () {
        var flash = document.getElementById('flash-profil');
        if (flash) {
            setTimeout(function () {
                flash.style.transition = 'opacity 0.5s ease';
                flash.style.opacity    = '0';
                setTimeout(function () { flash.style.display = 'none'; }, 500);
            }, 4000);
        }

        // Validation : les deux nouveaux mdp doivent correspondre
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
