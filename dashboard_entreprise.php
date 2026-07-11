<?php
/**
 * Tableau de bord entreprise — avec onglets Offres / Candidatures
 * FreelanceEtudiant - Projet SIO1 S2
 */

session_start();
require_once 'config.php';

// Sécurité : entreprises uniquement
if (!isset($_SESSION['connecte']) || $_SESSION['user_type'] !== 'entreprise') {
    header('Location: connexion.html');
    exit;
}

$userId = $_SESSION['user_id'];

// ──────────────────────────────────────────────
// OFFRES de l'entreprise + nb candidatures
// ──────────────────────────────────────────────
$stmtOffres = $pdo->prepare('
    SELECT o.*,
           (SELECT COUNT(*) FROM candidatures c WHERE c.id_offre = o.id) AS nb_candidatures
    FROM offres o
    WHERE o.id_entreprise = :id
    ORDER BY o.date_publication DESC
');
$stmtOffres->execute([':id' => $userId]);
$mesOffres = $stmtOffres->fetchAll();

$nbOffresActives = 0;
$nbCandidaturesTotal = 0;
foreach ($mesOffres as $offre) {
    if ($offre['statut'] === 'active') $nbOffresActives++;
    $nbCandidaturesTotal += $offre['nb_candidatures'];
}

// ──────────────────────────────────────────────
// PROFIL entreprise
// ──────────────────────────────────────────────
$stmtProfil = $pdo->prepare('
    SELECT u.*, e.*
    FROM utilisateurs u
    JOIN entreprises e ON u.id = e.id_utilisateur
    WHERE u.id = :id
');
$stmtProfil->execute([':id' => $userId]);
$profil = $stmtProfil->fetch();

// ──────────────────────────────────────────────
// CANDIDATURES — filtres
// ──────────────────────────────────────────────
$filtreStatut = htmlspecialchars(trim($_GET['statut'] ?? ''), ENT_QUOTES, 'UTF-8');
$filtreOffre  = (int) ($_GET['offre'] ?? 0);
$statutsValides = ['en_attente', 'acceptee', 'refusee'];

$sqlCand = '
    SELECT
        c.id                AS id_candidature,
        c.message           AS message_motivation,
        c.statut            AS statut_candidature,
        c.date_candidature,
        c.cv_fichier,
        c.cv_nom_original,
        c.cv_taille,
        c.cv_type,
        o.id                AS id_offre,
        o.titre             AS titre_offre,
        o.budget,
        o.duree,
        o.categorie,
        u.id                AS id_etudiant,
        u.prenom,
        u.nom,
        u.email,
        u.telephone,
        e.ecole,
        e.niveau_etudes,
        e.competences,
        e.disponibilite
    FROM candidatures c
    JOIN offres       o ON c.id_offre    = o.id
    JOIN utilisateurs u ON c.id_etudiant = u.id
    JOIN etudiants    e ON u.id          = e.id_utilisateur
    WHERE o.id_entreprise = :id_ent
';
$params = [':id_ent' => $userId];

if (!empty($filtreStatut) && in_array($filtreStatut, $statutsValides)) {
    $sqlCand .= ' AND c.statut = :statut';
    $params[':statut'] = $filtreStatut;
}
if ($filtreOffre > 0) {
    $sqlCand .= ' AND o.id = :id_offre';
    $params[':id_offre'] = $filtreOffre;
}
$sqlCand .= ' ORDER BY c.date_candidature DESC';

$stmtCand = $pdo->prepare($sqlCand);
$stmtCand->execute($params);
$candidatures = $stmtCand->fetchAll();

// Compteurs par statut
$stmtStats = $pdo->prepare('
    SELECT c.statut, COUNT(*) AS total
    FROM candidatures c
    JOIN offres o ON c.id_offre = o.id
    WHERE o.id_entreprise = :id
    GROUP BY c.statut
');
$stmtStats->execute([':id' => $userId]);
$statsRaw = $stmtStats->fetchAll();
$stats = ['en_attente' => 0, 'acceptee' => 0, 'refusee' => 0];
foreach ($statsRaw as $s) $stats[$s['statut']] = $s['total'];
$totalCandidatures = array_sum($stats);

// ──────────────────────────────────────────────
// MISE À JOUR DU PROFIL (POST)
// ──────────────────────────────────────────────
$profilSucces = '';
$profilErreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_profil'])) {
    $nomEntreprise   = trim($_POST['nom_entreprise']   ?? '');
    $secteur         = trim($_POST['secteur']          ?? '');
    $adresse         = trim($_POST['adresse']          ?? '');
    $siteWeb         = trim($_POST['site_web']         ?? '');
    $description     = trim($_POST['description']      ?? '');
    $telephone       = trim($_POST['telephone']        ?? '');
    $prenomContact   = trim($_POST['prenom']           ?? '');
    $nomContact      = trim($_POST['nom']              ?? '');
    $email           = trim($_POST['email']            ?? '');

    // Champs mot de passe
    $mdpActuel    = $_POST['mdp_actuel']    ?? '';
    $mdpNouveau   = $_POST['mdp_nouveau']   ?? '';
    $mdpConfirm   = $_POST['mdp_confirm']   ?? '';
    $changerMdp   = !empty($mdpActuel) || !empty($mdpNouveau) || !empty($mdpConfirm);

    if (empty($nomEntreprise) || empty($email)) {
        $profilErreur = 'Le nom de l\'entreprise et l\'e-mail sont obligatoires.';
    } elseif ($changerMdp && empty($mdpActuel)) {
        $profilErreur = 'Veuillez saisir votre mot de passe actuel pour en définir un nouveau.';
    } elseif ($changerMdp && strlen($mdpNouveau) < 6) {
        $profilErreur = 'Le nouveau mot de passe doit contenir au moins 6 caractères.';
    } elseif ($changerMdp && $mdpNouveau !== $mdpConfirm) {
        $profilErreur = 'La confirmation du mot de passe ne correspond pas.';
    } else {
        // Vérification mot de passe actuel si demandé
        $mdpOk = true;
        if ($changerMdp) {
            $stmtMdp = $pdo->prepare('SELECT mot_de_passe FROM utilisateurs WHERE id = :id');
            $stmtMdp->execute([':id' => $userId]);
            $hashActuel = $stmtMdp->fetchColumn();
            if (!password_verify($mdpActuel, $hashActuel)) {
                $mdpOk = false;
                $profilErreur = 'Le mot de passe actuel est incorrect.';
            }
        }

        if ($mdpOk) {
            try {
                // Mise à jour utilisateurs
                if ($changerMdp) {
                    $pdo->prepare('
                        UPDATE utilisateurs
                        SET prenom = :prenom, nom = :nom, email = :email, telephone = :tel,
                            mot_de_passe = :mdp
                        WHERE id = :id
                    ')->execute([
                        ':prenom' => $prenomContact, ':nom' => $nomContact,
                        ':email'  => $email,         ':tel' => $telephone,
                        ':mdp'    => password_hash($mdpNouveau, PASSWORD_DEFAULT),
                        ':id'     => $userId
                    ]);
                } else {
                    $pdo->prepare('
                        UPDATE utilisateurs
                        SET prenom = :prenom, nom = :nom, email = :email, telephone = :tel
                        WHERE id = :id
                    ')->execute([
                        ':prenom' => $prenomContact, ':nom' => $nomContact,
                        ':email'  => $email,         ':tel' => $telephone,
                        ':id'     => $userId
                    ]);
                }

                // Mise à jour entreprises
                $pdo->prepare('
                    UPDATE entreprises
                    SET nom_entreprise = :nom, secteur = :secteur, adresse = :adresse,
                        site_web = :site, description = :desc
                    WHERE id_utilisateur = :id
                ')->execute([
                    ':nom'     => $nomEntreprise, ':secteur' => $secteur,
                    ':adresse' => $adresse,       ':site'    => $siteWeb,
                    ':desc'    => $description,   ':id'      => $userId
                ]);

                // Rafraîchir les données profil (nouvelle requête, pas de réutilisation du stmt)
                $stmtReload = $pdo->prepare('
                    SELECT u.*, e.*
                    FROM utilisateurs u
                    JOIN entreprises e ON u.id = e.id_utilisateur
                    WHERE u.id = :id
                ');
                $stmtReload->execute([':id' => $userId]);
                $profil = $stmtReload->fetch();

                $profilSucces = 'Profil mis à jour avec succès !'
                              . ($changerMdp ? ' Mot de passe changé.' : '');
            } catch (PDOException $e) {
                // Afficher le vrai message d'erreur (utile en dev)
                $profilErreur = 'Erreur base de données : ' . $e->getMessage();
            }
        }
    }
}

// Onglet actif : "candidatures" si paramètre présent, sinon "offres"
$ongletActif = (isset($_GET['onglet']) && $_GET['onglet'] === 'candidatures') ? 'candidatures' : 'offres';
if (isset($_GET['onglet']) && $_GET['onglet'] === 'profil') $ongletActif = 'profil';
if (!empty($profilSucces) || !empty($profilErreur)) $ongletActif = 'profil';
// Si un filtre candidature est appliqué, forcer l'onglet candidatures
if (!empty($filtreStatut) || $filtreOffre > 0) $ongletActif = 'candidatures';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace Entreprise - FreelanceEtudiant</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* ── Onglets ─────────────────────────────── */
        .tabs-nav {
            display: flex;
            gap: 0;
            border-bottom: 2px solid #e0e0e0;
            margin-bottom: 28px;
        }

        .tab-btn {
            padding: 13px 28px;
            background: none;
            border: none;
            border-bottom: 3px solid transparent;
            margin-bottom: -2px;
            font-size: 0.97rem;
            font-weight: 600;
            color: #6c757d;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: color 0.2s, border-color 0.2s;
        }

        .tab-btn:hover { color: #6c63ff; }

        .tab-btn.active {
            color: #6c63ff;
            border-bottom-color: #6c63ff;
        }

        .tab-badge {
            background: #ffc107;
            color: #000;
            border-radius: 50%;
            padding: 2px 7px;
            font-size: 0.75rem;
            font-weight: 700;
        }

        .tab-panel { display: none; }
        .tab-panel.active { display: block; }

        /* ── Cartes stats candidatures ───────────── */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 28px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 3px 15px rgba(0,0,0,0.07);
            cursor: pointer;
            transition: all 0.3s ease;
            border-bottom: 4px solid transparent;
            text-decoration: none;
            display: block;
        }

        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.12); }
        .stat-card.total      { border-color: #6c63ff; }
        .stat-card.en-attente { border-color: #ffc107; }
        .stat-card.acceptee   { border-color: #28a745; }
        .stat-card.refusee    { border-color: #dc3545; }

        .stat-card .stat-chiffre {
            font-size: 2.2rem;
            font-weight: 800;
            display: block;
            margin-bottom: 5px;
        }

        .stat-card.total      .stat-chiffre { color: #6c63ff; }
        .stat-card.en-attente .stat-chiffre { color: #856404; }
        .stat-card.acceptee   .stat-chiffre { color: #28a745; }
        .stat-card.refusee    .stat-chiffre { color: #dc3545; }

        .stat-card .stat-label { font-size: 0.85rem; color: #6c757d; font-weight: 500; }

        /* ── Barre de filtres ────────────────────── */
        .filtres-barre {
            background: white;
            border-radius: 12px;
            padding: 18px 22px;
            margin-bottom: 22px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.06);
            display: flex;
            gap: 13px;
            align-items: center;
            flex-wrap: wrap;
        }

        .filtres-barre label { font-weight: 600; font-size: 0.9rem; color: #2d2d2d; }

        .filtres-barre select,
        .recherche-input {
            padding: 9px 14px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 0.9rem;
            outline: none;
            transition: border-color 0.3s;
            background: white;
        }

        .recherche-input { flex: 1; min-width: 200px; }

        .filtres-barre select:focus,
        .recherche-input:focus { border-color: #6c63ff; }

        .btn-filtre {
            padding: 9px 20px;
            background: #6c63ff;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            font-size: 0.9rem;
            transition: background 0.3s;
        }

        .btn-filtre:hover { background: #5a52d5; }

        .btn-reset {
            padding: 9px 16px;
            background: transparent;
            color: #6c757d;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
        }

        .btn-reset:hover { border-color: #6c63ff; color: #6c63ff; }

        /* ── Cartes candidature ──────────────────── */
        .candidature-card {
            background: white;
            border-radius: 14px;
            margin-bottom: 18px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.07);
            overflow: hidden;
            transition: all 0.3s ease;
            border-left: 5px solid transparent;
        }

        .candidature-card:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(0,0,0,0.12); }
        .candidature-card.statut-en_attente { border-left-color: #ffc107; }
        .candidature-card.statut-acceptee   { border-left-color: #28a745; }
        .candidature-card.statut-refusee    { border-left-color: #dc3545; }

        .candidature-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 18px 22px;
            background: #fafafa;
            border-bottom: 1px solid #f0f0f0;
            flex-wrap: wrap;
            gap: 10px;
            cursor: pointer;
            user-select: none;
        }

        .candidature-header:hover { background: #f5f3ff; }

        .candidat-identite { display: flex; align-items: center; gap: 13px; }

        .avatar {
            width: 50px; height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #6c63ff, #ff6584);
            color: white;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.25rem; font-weight: 700;
            flex-shrink: 0; text-transform: uppercase;
        }

        .candidat-nom { font-size: 1.05rem; font-weight: 700; color: #2d2d2d; }

        .candidat-meta { font-size: 0.83rem; color: #6c757d; margin-top: 3px; }

        .badge-statut {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 6px 14px; border-radius: 20px;
            font-size: 0.82rem; font-weight: 700;
        }

        .badge-en_attente { background: rgba(255,193,7,0.15); color: #856404; }
        .badge-acceptee   { background: rgba(40,167,69,0.12); color: #155724; }
        .badge-refusee    { background: rgba(220,53,69,0.10); color: #721c24; }

        .toggle-arrow { font-size: 1.2rem; transition: transform 0.3s ease; color: #6c757d; }
        .toggle-arrow.ouvert { transform: rotate(180deg); }

        .candidature-body { display: none; padding: 22px; }
        .candidature-body.ouvert { display: block; animation: slideDown 0.3s ease; }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .infos-etudiant-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
            margin-bottom: 22px;
        }

        .info-section { background: #f8f9fa; border-radius: 10px; padding: 16px; }

        .info-section h4 {
            font-size: 0.83rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6c63ff;
            margin-bottom: 10px;
            padding-bottom: 7px;
            border-bottom: 1px solid #e0e0e0;
        }

        .info-ligne { display: flex; gap: 10px; margin-bottom: 7px; font-size: 0.9rem; align-items: flex-start; }
        .info-ligne .i-label { color: #6c757d; min-width: 100px; flex-shrink: 0; font-size: 0.85rem; }
        .info-ligne .i-valeur { color: #2d2d2d; font-weight: 600; word-break: break-word; }

        .competences-tags { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 4px; }

        .competence-tag {
            background: rgba(108,99,255,0.1);
            color: #6c63ff;
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 0.78rem;
            font-weight: 600;
        }

        .message-motivation {
            background: linear-gradient(135deg, #f5f3ff, #fff5f7);
            border-left: 4px solid #6c63ff;
            border-radius: 10px;
            padding: 16px 18px;
            margin-bottom: 20px;
        }

        .message-motivation h4 { font-size: 0.88rem; color: #6c63ff; margin-bottom: 8px; }
        .message-motivation p  { font-size: 0.92rem; color: #2d2d2d; line-height: 1.8; white-space: pre-wrap; }

        .zone-action {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 16px 18px;
            display: flex; align-items: center;
            justify-content: space-between;
            flex-wrap: wrap; gap: 12px;
        }

        .zone-action .action-info { font-size: 0.9rem; color: #6c757d; }
        .zone-action .action-info strong { color: #2d2d2d; }

        .action-buttons { display: flex; gap: 10px; flex-wrap: wrap; }

        .btn-accepter {
            background: #28a745; color: white;
            padding: 10px 20px; border-radius: 8px; border: none;
            font-weight: 700; font-size: 0.9rem; cursor: pointer;
            transition: all 0.3s; display: flex; align-items: center; gap: 6px;
        }

        .btn-accepter:hover { background: #218838; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(40,167,69,0.4); }

        .btn-refuser {
            background: transparent; color: #dc3545;
            padding: 10px 20px; border-radius: 8px;
            border: 2px solid #dc3545; font-weight: 700;
            font-size: 0.9rem; cursor: pointer;
            transition: all 0.3s; display: flex; align-items: center; gap: 6px;
        }

        .btn-refuser:hover { background: #dc3545; color: white; transform: translateY(-2px); }

        .btn-email {
            background: transparent; color: #6c63ff;
            padding: 10px 20px; border-radius: 8px;
            border: 2px solid #6c63ff; font-weight: 700;
            font-size: 0.9rem; cursor: pointer; transition: all 0.3s;
            text-decoration: none; display: inline-flex; align-items: center; gap: 6px;
        }

        .btn-email:hover { background: #6c63ff; color: white; transform: translateY(-2px); }

        .statut-traite {
            display: flex; align-items: center; gap: 8px;
            font-size: 0.9rem; font-weight: 600;
            padding: 10px 16px; border-radius: 8px;
        }

        .statut-traite.acceptee { background: rgba(40,167,69,0.1); color: #155724; }
        .statut-traite.refusee  { background: rgba(220,53,69,0.1);  color: #721c24; }

        .empty-state {
            text-align: center; padding: 55px 20px; color: #6c757d;
            background: white; border-radius: 16px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.06);
        }

        .empty-state .empty-icon { font-size: 3.5rem; display: block; margin-bottom: 14px; }
        .empty-state h3 { font-size: 1.35rem; color: #2d2d2d; margin-bottom: 8px; }

        .resultats-info { color: #6c757d; font-size: 0.88rem; margin-bottom: 14px; }

        .flash-msg {
            padding: 13px 18px; border-radius: 10px; margin-bottom: 18px;
            font-weight: 500; display: flex; align-items: center; gap: 10px;
            animation: fadeIn 0.4s ease;
        }

        .flash-succes { background: rgba(40,167,69,0.1);  color: #155724; border: 1px solid rgba(40,167,69,0.3); }
        .flash-erreur { background: rgba(220,53,69,0.1);  color: #721c24; border: 1px solid rgba(220,53,69,0.3); }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-8px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ── Onglet Profil ───────────────────────── */
        .profil-wrapper {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 24px;
            align-items: start;
        }

        .profil-card-identity {
            background: white;
            border-radius: 16px;
            padding: 30px 22px;
            text-align: center;
            box-shadow: 0 3px 15px rgba(0,0,0,0.07);
            position: sticky;
            top: 20px;
        }

        .profil-avatar-large {
            width: 90px; height: 90px;
            border-radius: 50%;
            background: linear-gradient(135deg, #6c63ff, #ff6584);
            color: white;
            display: flex; align-items: center; justify-content: center;
            font-size: 2.2rem; font-weight: 800;
            margin: 0 auto 16px;
            text-transform: uppercase;
            box-shadow: 0 6px 20px rgba(108,99,255,0.35);
        }

        .profil-nom-ent {
            font-size: 1.15rem;
            font-weight: 800;
            color: #2d2d2d;
            margin-bottom: 5px;
        }

        .profil-secteur-badge {
            display: inline-block;
            background: rgba(108,99,255,0.1);
            color: #6c63ff;
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 18px;
        }

        .profil-id-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 14px;
            text-align: left;
        }

        .profil-id-ligne {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.85rem;
            color: #555;
            padding: 5px 0;
            border-bottom: 1px solid #eee;
        }

        .profil-id-ligne:last-child { border-bottom: none; }
        .profil-id-ligne span:first-child { font-size: 1rem; }

        .profil-form-card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.07);
        }

        .profil-form-card h3 {
            font-size: 1.05rem;
            color: #6c63ff;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 700;
            margin-bottom: 18px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0eeff;
            display: flex; align-items: center; gap: 8px;
        }

        .form-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 16px;
        }

        .form-group { margin-bottom: 16px; }

        .form-group label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: #555;
            margin-bottom: 6px;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px 14px;
            border: 2px solid #e0e0e0;
            border-radius: 9px;
            font-size: 0.93rem;
            color: #2d2d2d;
            background: #fafafa;
            transition: border-color 0.25s, background 0.25s;
            box-sizing: border-box;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            border-color: #6c63ff;
            background: white;
            outline: none;
            box-shadow: 0 0 0 3px rgba(108,99,255,0.12);
        }

        .form-group textarea { resize: vertical; min-height: 90px; }

        .form-section-sep {
            margin: 24px 0 20px;
            border: none;
            border-top: 2px solid #f0eeff;
        }

        .btn-save-profil {
            background: linear-gradient(135deg, #6c63ff, #8b5cf6);
            color: white;
            padding: 12px 32px;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 12px rgba(108,99,255,0.3);
        }

        .btn-save-profil:hover {
            transform: translateY(-2px);
            box-shadow: 0 7px 18px rgba(108,99,255,0.4);
        }

        .flash-profil-succes {
            background: rgba(40,167,69,0.1);
            color: #155724;
            border: 1px solid rgba(40,167,69,0.3);
            padding: 13px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 600;
            display: flex; align-items: center; gap: 10px;
            animation: fadeIn 0.4s ease;
        }

        .flash-profil-erreur {
            background: rgba(220,53,69,0.1);
            color: #721c24;
            border: 1px solid rgba(220,53,69,0.3);
            padding: 13px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 600;
            display: flex; align-items: center; gap: 10px;
            animation: fadeIn 0.4s ease;
        }

        @media (max-width: 900px) {
            .profil-wrapper { grid-template-columns: 1fr; }
            .profil-card-identity { position: static; }
            .form-grid-2 { grid-template-columns: 1fr; }
        }

        @media (max-width: 768px) {
            .infos-etudiant-grid { grid-template-columns: 1fr; }
            .filtres-barre { flex-direction: column; align-items: stretch; }
            .candidature-header { padding: 14px; }
            .candidature-body   { padding: 14px; }
            .zone-action        { flex-direction: column; align-items: flex-start; }
            .tab-btn            { padding: 11px 16px; font-size: 0.9rem; }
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
                <li><a href="offres.php">Toutes les offres</a></li>
                <li><a href="dashboard_entreprise.php" class="active">Mon espace</a></li>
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
                <h1>🏢 <?= htmlspecialchars($profil['nom_entreprise']) ?></h1>
                <p>Bienvenue, <?= htmlspecialchars($_SESSION['user_prenom']) ?> — Espace entreprise</p>
            </div>

            <!-- Statistiques globales -->
            <div class="dashboard-grid">
                <div class="dashboard-card">
                    <div class="stat-num"><?= count($mesOffres) ?></div>
                    <p>Total des offres</p>
                </div>
                <div class="dashboard-card">
                    <div class="stat-num"><?= $nbOffresActives ?></div>
                    <p>Offres actives</p>
                </div>
                <div class="dashboard-card">
                    <div class="stat-num"><?= $nbCandidaturesTotal ?></div>
                    <p>Candidatures reçues</p>
                </div>
            </div>

            <!-- ══════════════════════════════════
                 ONGLETS
                 ══════════════════════════════════ -->
            <div class="tabs-nav">
                <button class="tab-btn <?= $ongletActif === 'offres' ? 'active' : '' ?>"
                        onclick="ouvrirOnglet('offres', this)">
                    📋 Mes offres publiées
                </button>
                <button class="tab-btn <?= $ongletActif === 'candidatures' ? 'active' : '' ?>"
                        onclick="ouvrirOnglet('candidatures', this)">
                    📨 Candidatures reçues
                    <?php if ($stats['en_attente'] > 0): ?>
                        <span class="tab-badge"><?= $stats['en_attente'] ?></span>
                    <?php endif; ?>
                </button>
                <button class="tab-btn <?= $ongletActif === 'profil' ? 'active' : '' ?>"
                        onclick="ouvrirOnglet('profil', this)">
                    🏢 Mon profil
                </button>
            </div>

            <!-- ──────────────────────────────────
                 PANNEAU : MES OFFRES
                 ────────────────────────────────── -->
            <div id="panel-offres"
                 class="tab-panel <?= $ongletActif === 'offres' ? 'active' : '' ?>">

                <div class="table-container">
                    <div style="display:flex;justify-content:space-between;align-items:center;
                                margin-bottom:20px;flex-wrap:wrap;gap:10px;">
                        <h2 style="margin:0;">📋 Mes offres publiées</h2>
                        <a href="ajouter_offre.php" class="btn btn-primary">+ Nouvelle offre</a>
                    </div>

                    <?php if (empty($mesOffres)): ?>
                        <div class="alert alert-info">
                            Vous n'avez pas encore publié d'offre.
                            <a href="ajouter_offre.php" class="link">Publier votre première offre →</a>
                        </div>
                    <?php else: ?>
                        <div style="overflow-x:auto;">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Titre</th>
                                        <th>Catégorie</th>
                                        <th>Budget</th>
                                        <th>Candidatures</th>
                                        <th>Statut</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($mesOffres as $offre): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($offre['titre']) ?></td>
                                        <td><?= ucfirst(htmlspecialchars($offre['categorie'])) ?></td>
                                        <td><?= $offre['budget'] ?>€</td>
                                        <td>
                                            <strong><?= $offre['nb_candidatures'] ?></strong> candidature(s)
                                            <?php if ($offre['nb_candidatures'] > 0): ?>
                                                <a href="?onglet=candidatures&offre=<?= $offre['id'] ?>"
                                                   style="font-size:0.8rem;color:#6c63ff;
                                                          text-decoration:none;margin-left:6px;">
                                                    Voir →
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($offre['statut'] === 'active'): ?>
                                                <span class="badge badge-active">Active ✅</span>
                                            <?php else: ?>
                                                <span class="badge badge-closed">Fermée</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= date('d/m/Y', strtotime($offre['date_publication'])) ?></td>
                                        <td>
                                            <?php if ($offre['statut'] === 'active'): ?>
                                            <form method="POST" action="gerer_offre.php"
                                                  onsubmit="return confirmerSuppression('Voulez-vous clôturer cette offre ?')">
                                                <input type="hidden" name="action" value="cloturer">
                                                <input type="hidden" name="id_offre" value="<?= $offre['id'] ?>">
                                                <button type="submit" class="btn-danger">Clôturer</button>
                                            </form>
                                            <?php else: ?>
                                                <span style="color:var(--gray);font-size:0.85rem;">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div><!-- fin #panel-offres -->

            <!-- ──────────────────────────────────
                 PANNEAU : CANDIDATURES
                 ────────────────────────────────── -->
            <div id="panel-candidatures"
                 class="tab-panel <?= $ongletActif === 'candidatures' ? 'active' : '' ?>">

                <!-- Message flash après action -->
                <?php if (isset($_GET['action_ok'])): ?>
                    <div class="flash-msg flash-succes" id="flash-cand">
                        ✅
                        <?php
                        $msgs = [
                            'acceptee' => 'Candidature <strong>acceptée</strong> avec succès !',
                            'refusee'  => 'Candidature <strong>refusée</strong>.',
                        ];
                        echo $msgs[$_GET['action_ok']] ?? 'Action effectuée avec succès.';
                        ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['erreur'])): ?>
                    <div class="flash-msg flash-erreur" id="flash-cand">
                        ❌ Une erreur est survenue. Veuillez réessayer.
                    </div>
                <?php endif; ?>

                <!-- Statistiques candidatures -->
                <div class="stats-row">
                    <a href="?onglet=candidatures" class="stat-card total">
                        <span class="stat-chiffre"><?= $totalCandidatures ?></span>
                        <span class="stat-label">Total candidatures</span>
                    </a>
                    <a href="?onglet=candidatures&statut=en_attente" class="stat-card en-attente">
                        <span class="stat-chiffre"><?= $stats['en_attente'] ?></span>
                        <span class="stat-label">⏳ En attente</span>
                    </a>
                    <a href="?onglet=candidatures&statut=acceptee" class="stat-card acceptee">
                        <span class="stat-chiffre"><?= $stats['acceptee'] ?></span>
                        <span class="stat-label">✅ Acceptées</span>
                    </a>
                    <a href="?onglet=candidatures&statut=refusee" class="stat-card refusee">
                        <span class="stat-chiffre"><?= $stats['refusee'] ?></span>
                        <span class="stat-label">❌ Refusées</span>
                    </a>
                </div>

                <!-- Barre de filtres -->
                <form method="GET" action="dashboard_entreprise.php" class="filtres-barre">
                    <input type="hidden" name="onglet" value="candidatures">

                    <input type="text"
                           id="recherche-live"
                           class="recherche-input"
                           placeholder="🔍 Rechercher un étudiant, une offre..."
                           oninput="rechercherCandidatures()">

                    <label for="statut">Statut :</label>
                    <select name="statut" id="statut">
                        <option value="">Tous</option>
                        <option value="en_attente" <?= $filtreStatut === 'en_attente' ? 'selected' : '' ?>>⏳ En attente</option>
                        <option value="acceptee"   <?= $filtreStatut === 'acceptee'   ? 'selected' : '' ?>>✅ Acceptées</option>
                        <option value="refusee"    <?= $filtreStatut === 'refusee'    ? 'selected' : '' ?>>❌ Refusées</option>
                    </select>

                    <label for="offre">Offre :</label>
                    <select name="offre" id="offre">
                        <option value="">Toutes les offres</option>
                        <?php foreach ($mesOffres as $o): ?>
                            <option value="<?= $o['id'] ?>" <?= $filtreOffre === $o['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars(substr($o['titre'], 0, 35)) ?><?= strlen($o['titre']) > 35 ? '...' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit" class="btn-filtre">Filtrer</button>
                    <a href="?onglet=candidatures" class="btn-reset">🔄 Réinitialiser</a>
                </form>

                <!-- Compteur résultats -->
                <p class="resultats-info" id="compteur-resultats">
                    <?= count($candidatures) ?> candidature(s) affichée(s)
                </p>

                <!-- Liste des candidatures -->
                <?php if (empty($candidatures)): ?>
                    <div class="empty-state">
                        <span class="empty-icon">📭</span>
                        <h3>Aucune candidature trouvée</h3>
                        <p>
                            <?php if (!empty($filtreStatut) || $filtreOffre > 0): ?>
                                Aucun résultat pour ces filtres.
                                <a href="?onglet=candidatures" style="color:#6c63ff;font-weight:600;">
                                    Voir toutes les candidatures
                                </a>
                            <?php else: ?>
                                Vous n'avez pas encore reçu de candidature.<br>
                                Publiez des offres pour attirer des étudiants !
                            <?php endif; ?>
                        </p>
                        <a href="ajouter_offre.php" class="btn btn-primary" style="margin-top:18px;display:inline-block;">
                            + Publier une offre
                        </a>
                    </div>

                <?php else: ?>

                    <div id="liste-candidatures">
                    <?php foreach ($candidatures as $c):
                        $badgeConfig = [
                            'en_attente' => ['icone' => '⏳', 'label' => 'En attente'],
                            'acceptee'   => ['icone' => '✅', 'label' => 'Acceptée'],
                            'refusee'    => ['icone' => '❌', 'label' => 'Refusée'],
                        ];
                        $bc = $badgeConfig[$c['statut_candidature']] ?? ['icone' => '❓', 'label' => 'Inconnu'];
                    ?>

                        <div class="candidature-card statut-<?= $c['statut_candidature'] ?>"
                             id="card-<?= $c['id_candidature'] ?>"
                             data-nom="<?= strtolower(htmlspecialchars($c['prenom'] . ' ' . $c['nom'])) ?>"
                             data-offre="<?= strtolower(htmlspecialchars($c['titre_offre'])) ?>"
                             data-statut="<?= $c['statut_candidature'] ?>">

                            <!-- En-tête cliquable (accordéon) -->
                            <div class="candidature-header"
                                 onclick="toggleCandidature(<?= $c['id_candidature'] ?>)">

                                <div class="candidat-identite">
                                    <div class="avatar">
                                        <?= strtoupper(substr($c['prenom'], 0, 1)) . strtoupper(substr($c['nom'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div class="candidat-nom"><?= htmlspecialchars($c['prenom'] . ' ' . $c['nom']) ?></div>
                                        <div class="candidat-meta">
                                            📋 <?= htmlspecialchars($c['titre_offre']) ?>
                                            &nbsp;·&nbsp;
                                            📅 <?= date('d/m/Y à H:i', strtotime($c['date_candidature'])) ?>
                                            &nbsp;·&nbsp;
                                            💰 <?= $c['budget'] ?>€
                                        </div>
                                    </div>
                                </div>

                                <div style="display:flex;align-items:center;gap:14px;">
                                    <span class="badge-statut badge-<?= $c['statut_candidature'] ?>">
                                        <?= $bc['icone'] ?> <?= $bc['label'] ?>
                                    </span>
                                    <span class="toggle-arrow" id="arrow-<?= $c['id_candidature'] ?>">▼</span>
                                </div>
                            </div>

                            <!-- Corps détaillé -->
                            <div class="candidature-body" id="body-<?= $c['id_candidature'] ?>">

                                <div class="infos-etudiant-grid">

                                    <!-- Infos personnelles -->
                                    <div class="info-section">
                                        <h4>👤 Informations personnelles</h4>
                                        <div class="info-ligne">
                                            <span class="i-label">Prénom :</span>
                                            <span class="i-valeur"><?= htmlspecialchars($c['prenom']) ?></span>
                                        </div>
                                        <div class="info-ligne">
                                            <span class="i-label">Nom :</span>
                                            <span class="i-valeur"><?= htmlspecialchars($c['nom']) ?></span>
                                        </div>
                                        <div class="info-ligne">
                                            <span class="i-label">Email :</span>
                                            <span class="i-valeur">
                                                <a href="mailto:<?= htmlspecialchars($c['email']) ?>"
                                                   style="color:#6c63ff;text-decoration:none;font-weight:600;">
                                                    <?= htmlspecialchars($c['email']) ?>
                                                </a>
                                            </span>
                                        </div>
                                        <div class="info-ligne">
                                            <span class="i-label">Téléphone :</span>
                                            <span class="i-valeur">
                                                <?php if (!empty($c['telephone'])): ?>
                                                    <a href="tel:<?= htmlspecialchars($c['telephone']) ?>"
                                                       style="color:#6c63ff;text-decoration:none;font-weight:600;">
                                                        <?= htmlspecialchars($c['telephone']) ?>
                                                    </a>
                                                <?php else: ?>
                                                    <span style="color:#aaa;">Non renseigné</span>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Profil académique -->
                                    <div class="info-section">
                                        <h4>🎓 Profil académique</h4>
                                        <div class="info-ligne">
                                            <span class="i-label">École :</span>
                                            <span class="i-valeur">
                                                <?= !empty($c['ecole']) ? htmlspecialchars($c['ecole']) : '<span style="color:#aaa;">Non renseigné</span>' ?>
                                            </span>
                                        </div>
                                        <div class="info-ligne">
                                            <span class="i-label">Niveau :</span>
                                            <span class="i-valeur">
                                                <?= !empty($c['niveau_etudes']) ? strtoupper(htmlspecialchars($c['niveau_etudes'])) : '<span style="color:#aaa;">Non renseigné</span>' ?>
                                            </span>
                                        </div>
                                        <div class="info-ligne">
                                            <span class="i-label">Disponibilité :</span>
                                            <span class="i-valeur">
                                                <?php
                                                $dispos = [
                                                    'week-end'      => '📅 Week-end',
                                                    'soir'          => '🌙 Soirs',
                                                    'vacances'      => '☀️ Vacances',
                                                    'temps_partiel' => '⏰ Temps partiel',
                                                    'flexible'      => '🔄 Flexible',
                                                ];
                                                echo $dispos[$c['disponibilite']] ?? ($c['disponibilite'] ?: '<span style="color:#aaa;">Non renseigné</span>');
                                                ?>
                                            </span>
                                        </div>
                                        <div class="info-ligne" style="align-items:flex-start;">
                                            <span class="i-label">Compétences :</span>
                                            <div>
                                                <?php if (!empty($c['competences'])): ?>
                                                    <div class="competences-tags">
                                                        <?php
                                                        foreach (explode(',', $c['competences']) as $comp):
                                                            $comp = trim($comp);
                                                            if ($comp):
                                                        ?>
                                                            <span class="competence-tag"><?= htmlspecialchars($comp) ?></span>
                                                        <?php
                                                            endif;
                                                        endforeach;
                                                        ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span style="color:#aaa;">Non renseigné</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- CV / Documents -->
                                    <div class="info-section" style="grid-column: 1 / -1;">
                                        <h4>📎 Documents joints</h4>
                                        <?php if (!empty($c['cv_fichier'])):
                                            $ext = strtolower(pathinfo($c['cv_fichier'], PATHINFO_EXTENSION));
                                            $tailleLisible = '';
                                            if ($c['cv_taille']) {
                                                $tailleLisible = $c['cv_taille'] < 1048576
                                                    ? round($c['cv_taille'] / 1024, 1) . ' Ko'
                                                    : round($c['cv_taille'] / 1048576, 2) . ' Mo';
                                            }
                                        ?>
                                            <div style="display:flex;align-items:center;gap:14px;
                                                        background:white;border:2px solid #e0e0e0;
                                                        border-radius:10px;padding:13px 16px;">
                                                <div style="width:44px;height:44px;border-radius:10px;
                                                            display:flex;align-items:center;justify-content:center;
                                                            font-size:1.6rem;flex-shrink:0;
                                                            background:<?= $ext === 'pdf' ? 'rgba(220,53,69,0.1)' : 'rgba(13,110,253,0.1)' ?>;">
                                                    <?= $ext === 'pdf' ? '📄' : '📝' ?>
                                                </div>
                                                <div style="flex:1;min-width:0;">
                                                    <div style="font-weight:700;color:#2d2d2d;font-size:0.93rem;
                                                                white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                                        <?= htmlspecialchars($c['cv_nom_original']) ?>
                                                    </div>
                                                    <div style="font-size:0.8rem;color:#6c757d;margin-top:3px;">
                                                        Format : <strong><?= strtoupper($ext) ?></strong>
                                                        <?= $tailleLisible ? '— ' . $tailleLisible : '' ?>
                                                    </div>
                                                </div>
                                                <a href="telecharger_cv.php?id=<?= $c['id_candidature'] ?>"
                                                   style="background:<?= $ext === 'pdf' ? '#dc3545' : '#0d6efd' ?>;
                                                          color:white;padding:9px 16px;border-radius:8px;
                                                          font-weight:700;font-size:0.88rem;text-decoration:none;
                                                          display:flex;align-items:center;gap:6px;
                                                          transition:all 0.3s;flex-shrink:0;"
                                                   onmouseover="this.style.opacity='0.85';this.style.transform='translateY(-2px)'"
                                                   onmouseout="this.style.opacity='1';this.style.transform='translateY(0)'">
                                                    ⬇️ Télécharger
                                                </a>
                                            </div>
                                        <?php else: ?>
                                            <div style="padding:14px;background:#f8f9fa;border-radius:10px;
                                                        color:#6c757d;font-size:0.9rem;text-align:center;">
                                                📎 Aucun CV joint à cette candidature.
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                </div><!-- fin .infos-etudiant-grid -->

                                <!-- Message de motivation -->
                                <div class="message-motivation">
                                    <h4>✉️ Message de motivation</h4>
                                    <p><?= nl2br(htmlspecialchars($c['message_motivation'])) ?></p>
                                </div>

                                <!-- Zone d'action -->
                                <div class="zone-action">
                                    <div class="action-info">
                                        Offre : <strong><?= htmlspecialchars($c['titre_offre']) ?></strong>
                                        &nbsp;|&nbsp;
                                        Budget : <strong style="color:#28a745;"><?= $c['budget'] ?>€</strong>
                                        &nbsp;|&nbsp;
                                        Durée : <strong><?= htmlspecialchars($c['duree']) ?></strong>
                                    </div>

                                    <div class="action-buttons">

                                        <!-- Contact email -->
                                        <a href="mailto:<?= htmlspecialchars($c['email']) ?>?subject=Votre candidature : <?= urlencode($c['titre_offre']) ?>&body=Bonjour <?= urlencode($c['prenom']) ?>,%0A%0ANous avons bien reçu votre candidature pour le poste : <?= urlencode($c['titre_offre']) ?>.%0A%0A"
                                           class="btn-email">
                                            📧 Contacter
                                        </a>

                                        <?php if ($c['statut_candidature'] === 'en_attente'): ?>

                                            <!-- Accepter -->
                                            <form method="POST" action="traiter_candidature.php"
                                                  onsubmit="return confirmerAction('Accepter la candidature de <?= htmlspecialchars($c['prenom']) ?> ?')">
                                                <input type="hidden" name="id_candidature" value="<?= $c['id_candidature'] ?>">
                                                <input type="hidden" name="action" value="acceptee">
                                                <button type="submit" class="btn-accepter">✅ Accepter</button>
                                            </form>

                                            <!-- Refuser -->
                                            <form method="POST" action="traiter_candidature.php"
                                                  onsubmit="return confirmerAction('Refuser la candidature de <?= htmlspecialchars($c['prenom']) ?> ?')">
                                                <input type="hidden" name="id_candidature" value="<?= $c['id_candidature'] ?>">
                                                <input type="hidden" name="action" value="refusee">
                                                <button type="submit" class="btn-refuser">❌ Refuser</button>
                                            </form>

                                        <?php else: ?>
                                            <div class="statut-traite <?= $c['statut_candidature'] ?>">
                                                <?= $bc['icone'] ?> Candidature <?= $bc['label'] ?>
                                            </div>
                                        <?php endif; ?>

                                    </div>
                                </div>

                            </div><!-- fin .candidature-body -->
                        </div><!-- fin .candidature-card -->

                    <?php endforeach; ?>
                    </div><!-- fin #liste-candidatures -->

                <?php endif; ?>

            </div><!-- fin #panel-candidatures -->

            <!-- ──────────────────────────────────
                 PANNEAU : MON PROFIL
                 ────────────────────────────────── -->
            <div id="panel-profil"
                 class="tab-panel <?= $ongletActif === 'profil' ? 'active' : '' ?>">

                <?php if (!empty($profilSucces)): ?>
                    <div class="flash-profil-succes">✅ <?= htmlspecialchars($profilSucces) ?></div>
                <?php endif; ?>
                <?php if (!empty($profilErreur)): ?>
                    <div class="flash-profil-erreur">❌ <?= htmlspecialchars($profilErreur) ?></div>
                <?php endif; ?>

                <div class="profil-wrapper">

                    <!-- Carte identité (lecture seule) -->
                    <div class="profil-card-identity">
                        <div class="profil-avatar-large">
                            <?= mb_substr($profil['nom_entreprise'] ?? '?', 0, 1) ?>
                        </div>
                        <div class="profil-nom-ent">
                            <?= htmlspecialchars($profil['nom_entreprise']) ?>
                        </div>
                        <?php if (!empty($profil['secteur'])): ?>
                            <div class="profil-secteur-badge">
                                <?= htmlspecialchars($profil['secteur']) ?>
                            </div>
                        <?php endif; ?>

                        <div class="profil-id-info">
                            <div class="profil-id-ligne">
                                <span>👤</span>
                                <span><?= htmlspecialchars($profil['prenom'] . ' ' . $profil['nom']) ?></span>
                            </div>
                            <div class="profil-id-ligne">
                                <span>✉️</span>
                                <span><?= htmlspecialchars($profil['email']) ?></span>
                            </div>
                            <?php if (!empty($profil['telephone'])): ?>
                            <div class="profil-id-ligne">
                                <span>📞</span>
                                <span><?= htmlspecialchars($profil['telephone']) ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($profil['adresse'])): ?>
                            <div class="profil-id-ligne">
                                <span>📍</span>
                                <span><?= htmlspecialchars($profil['adresse']) ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($profil['site_web'])): ?>
                            <div class="profil-id-ligne">
                                <span>🌐</span>
                                <a href="<?= htmlspecialchars($profil['site_web']) ?>"
                                   target="_blank" rel="noopener"
                                   style="color:#6c63ff;text-decoration:none;word-break:break-all;">
                                    <?= htmlspecialchars($profil['site_web']) ?>
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div style="margin-top:18px;">
                            <div style="display:flex;justify-content:space-between;font-size:0.82rem;color:#aaa;margin-bottom:6px;">
                                <span>Offres publiées</span>
                                <strong style="color:#6c63ff;"><?= count($mesOffres) ?></strong>
                            </div>
                            <div style="display:flex;justify-content:space-between;font-size:0.82rem;color:#aaa;">
                                <span>Candidatures reçues</span>
                                <strong style="color:#6c63ff;"><?= $nbCandidaturesTotal ?></strong>
                            </div>
                        </div>
                    </div>

                    <!-- Formulaire de modification -->
                    <div class="profil-form-card">
                        <form method="POST" action="?onglet=profil">
                            <input type="hidden" name="action_profil" value="1">

                            <!-- Section : Entreprise -->
                            <h3>🏢 Informations de l'entreprise</h3>

                            <div class="form-grid-2">
                                <div class="form-group">
                                    <label for="nom_entreprise">Nom de l'entreprise *</label>
                                    <input type="text" id="nom_entreprise" name="nom_entreprise"
                                           value="<?= htmlspecialchars($profil['nom_entreprise'] ?? '') ?>"
                                           required placeholder="Ex: Acme Corp">
                                </div>
                                <div class="form-group">
                                    <label for="secteur">Secteur d'activité</label>
                                    <input type="text" id="secteur" name="secteur"
                                           value="<?= htmlspecialchars($profil['secteur'] ?? '') ?>"
                                           placeholder="Ex: Informatique, Marketing…">
                                </div>
                            </div>

                            <div class="form-grid-2">
                                <div class="form-group">
                                    <label for="adresse">Adresse</label>
                                    <input type="text" id="adresse" name="adresse"
                                           value="<?= htmlspecialchars($profil['adresse'] ?? '') ?>"
                                           placeholder="Ex: 12 rue de la Paix, Paris">
                                </div>
                                <div class="form-group">
                                    <label for="site_web">Site web</label>
                                    <input type="url" id="site_web" name="site_web"
                                           value="<?= htmlspecialchars($profil['site_web'] ?? '') ?>"
                                           placeholder="https://…">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="description">Description de l'entreprise</label>
                                <textarea id="description" name="description"
                                          placeholder="Décrivez votre entreprise, vos activités, votre culture…"><?= htmlspecialchars($profil['description'] ?? '') ?></textarea>
                            </div>

                            <hr class="form-section-sep">

                            <!-- Section : Contact -->
                            <h3>👤 Contact principal</h3>

                            <div class="form-grid-2">
                                <div class="form-group">
                                    <label for="prenom">Prénom</label>
                                    <input type="text" id="prenom" name="prenom"
                                           value="<?= htmlspecialchars($profil['prenom'] ?? '') ?>"
                                           placeholder="Votre prénom">
                                </div>
                                <div class="form-group">
                                    <label for="nom">Nom</label>
                                    <input type="text" id="nom" name="nom"
                                           value="<?= htmlspecialchars($profil['nom'] ?? '') ?>"
                                           placeholder="Votre nom">
                                </div>
                            </div>

                            <div class="form-grid-2">
                                <div class="form-group">
                                    <label for="email">E-mail *</label>
                                    <input type="email" id="email" name="email"
                                           value="<?= htmlspecialchars($profil['email'] ?? '') ?>"
                                           required placeholder="contact@entreprise.fr">
                                </div>
                                <div class="form-group">
                                    <label for="telephone">Téléphone</label>
                                    <input type="tel" id="telephone" name="telephone"
                                           value="<?= htmlspecialchars($profil['telephone'] ?? '') ?>"
                                           placeholder="06 00 00 00 00">
                                </div>
                            </div>

                            <div style="margin-top:8px;">
                                <button type="submit" class="btn-save-profil">
                                    💾 Enregistrer les modifications
                                </button>
                            </div>

                        </form>

                        <!-- ── Changer le mot de passe ── -->
                        <hr class="form-section-sep" style="margin-top:30px;">

                        <form method="POST" action="?onglet=profil" id="form-mdp">
                            <input type="hidden" name="action_profil" value="1">
                            <!-- Repasser les champs obligatoires en hidden pour ne pas bloquer la validation -->
                            <input type="hidden" name="nom_entreprise" value="<?= htmlspecialchars($profil['nom_entreprise'] ?? '') ?>">
                            <input type="hidden" name="secteur"        value="<?= htmlspecialchars($profil['secteur']        ?? '') ?>">
                            <input type="hidden" name="adresse"        value="<?= htmlspecialchars($profil['adresse']        ?? '') ?>">
                            <input type="hidden" name="site_web"       value="<?= htmlspecialchars($profil['site_web']       ?? '') ?>">
                            <input type="hidden" name="description"    value="<?= htmlspecialchars($profil['description']    ?? '') ?>">
                            <input type="hidden" name="prenom"         value="<?= htmlspecialchars($profil['prenom']         ?? '') ?>">
                            <input type="hidden" name="nom"            value="<?= htmlspecialchars($profil['nom']            ?? '') ?>">
                            <input type="hidden" name="email"          value="<?= htmlspecialchars($profil['email']          ?? '') ?>">
                            <input type="hidden" name="telephone"      value="<?= htmlspecialchars($profil['telephone']      ?? '') ?>">

                            <h3 style="margin-top:0;">🔒 Changer le mot de passe</h3>

                            <div class="form-group">
                                <label for="mdp_actuel">Mot de passe actuel</label>
                                <div style="position:relative;">
                                    <input type="password" id="mdp_actuel" name="mdp_actuel"
                                           placeholder="Votre mot de passe actuel"
                                           autocomplete="current-password"
                                           style="padding-right:44px;">
                                    <button type="button" onclick="toggleMdp('mdp_actuel', this)"
                                            style="position:absolute;right:10px;top:50%;transform:translateY(-50%);
                                                   background:none;border:none;cursor:pointer;font-size:1.1rem;color:#999;">👁️</button>
                                </div>
                            </div>

                            <div class="form-grid-2">
                                <div class="form-group">
                                    <label for="mdp_nouveau">Nouveau mot de passe</label>
                                    <div style="position:relative;">
                                        <input type="password" id="mdp_nouveau" name="mdp_nouveau"
                                               placeholder="Min. 6 caractères"
                                               autocomplete="new-password"
                                               oninput="evaluerForce(this.value)"
                                               style="padding-right:44px;">
                                        <button type="button" onclick="toggleMdp('mdp_nouveau', this)"
                                                style="position:absolute;right:10px;top:50%;transform:translateY(-50%);
                                                       background:none;border:none;cursor:pointer;font-size:1.1rem;color:#999;">👁️</button>
                                    </div>
                                    <!-- Indicateur de force -->
                                    <div id="force-mdp" style="margin-top:6px;display:none;">
                                        <div style="height:5px;border-radius:3px;background:#eee;overflow:hidden;">
                                            <div id="force-barre" style="height:100%;width:0;border-radius:3px;transition:all 0.3s;"></div>
                                        </div>
                                        <span id="force-label" style="font-size:0.78rem;color:#888;margin-top:3px;display:block;"></span>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="mdp_confirm">Confirmer le nouveau mot de passe</label>
                                    <div style="position:relative;">
                                        <input type="password" id="mdp_confirm" name="mdp_confirm"
                                               placeholder="Répétez le nouveau mot de passe"
                                               autocomplete="new-password"
                                               oninput="verifierConfirm()"
                                               style="padding-right:44px;">
                                        <button type="button" onclick="toggleMdp('mdp_confirm', this)"
                                                style="position:absolute;right:10px;top:50%;transform:translateY(-50%);
                                                       background:none;border:none;cursor:pointer;font-size:1.1rem;color:#999;">👁️</button>
                                    </div>
                                    <span id="confirm-msg" style="font-size:0.78rem;margin-top:3px;display:block;"></span>
                                </div>
                            </div>

                            <button type="submit" class="btn-save-profil"
                                    style="background:linear-gradient(135deg,#ff6584,#e74c8b);">
                                🔒 Changer le mot de passe
                            </button>
                        </form>

                </div><!-- fin .profil-wrapper -->

            </div><!-- fin #panel-profil -->

        </div>
    </main>

    <footer class="footer-simple">
        <p>© 2025 FreelanceEtudiant - Projet SIO1 S2</p>
    </footer>

    <script src="script.js"></script>
    <script>
    /* ── Gestion des onglets ─────────────────────────────── */
    function ouvrirOnglet(nom, bouton) {
        // Cacher tous les panneaux
        document.querySelectorAll('.tab-panel').forEach(function (p) {
            p.classList.remove('active');
        });
        // Désactiver tous les boutons
        document.querySelectorAll('.tab-btn').forEach(function (b) {
            b.classList.remove('active');
        });
        // Afficher le bon panneau
        document.getElementById('panel-' + nom).classList.add('active');
        bouton.classList.add('active');
    }

    /* ── Accordéon candidatures ──────────────────────────── */
    function toggleCandidature(id) {
        var body  = document.getElementById('body-'  + id);
        var arrow = document.getElementById('arrow-' + id);
        if (!body || !arrow) return;

        var estOuvert = body.classList.contains('ouvert');

        document.querySelectorAll('.candidature-body').forEach(function (b) { b.classList.remove('ouvert'); });
        document.querySelectorAll('.toggle-arrow').forEach(function (a)     { a.classList.remove('ouvert'); });

        if (!estOuvert) {
            body.classList.add('ouvert');
            arrow.classList.add('ouvert');
            body.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    /* ── Confirmation actions ────────────────────────────── */
    function confirmerAction(message)      { return confirm(message); }
    function confirmerSuppression(message) { return confirm(message); }

    /* ── Recherche live dans les candidatures ────────────── */
    function rechercherCandidatures() {
        var terme  = document.getElementById('recherche-live').value.toLowerCase().trim();
        var cartes = document.querySelectorAll('.candidature-card');
        var visible = 0;

        cartes.forEach(function (carte) {
            var nom   = carte.getAttribute('data-nom')   || '';
            var offre = carte.getAttribute('data-offre') || '';
            if (nom.includes(terme) || offre.includes(terme)) {
                carte.style.display = 'block';
                visible++;
            } else {
                carte.style.display = 'none';
            }
        });

        var compteur = document.getElementById('compteur-resultats');
        if (compteur) compteur.textContent = visible + ' candidature(s) affichée(s)';
    }

    /* ── Profil : afficher/masquer mot de passe ─────────── */
    function toggleMdp(fieldId, btn) {
        var input = document.getElementById(fieldId);
        if (!input) return;
        if (input.type === 'password') {
            input.type = 'text';
            btn.textContent = '🙈';
        } else {
            input.type = 'password';
            btn.textContent = '👁️';
        }
    }

    /* ── Jauge de force du mot de passe ─────────────────── */
    function evaluerForce(val) {
        var barre = document.getElementById('force-barre');
        var label = document.getElementById('force-label');
        var cont  = document.getElementById('force-mdp');
        if (!barre || !label) return;
        cont.style.display = val.length > 0 ? 'block' : 'none';
        var score = 0;
        if (val.length >= 6)              score++;
        if (val.length >= 10)             score++;
        if (/[A-Z]/.test(val))            score++;
        if (/[0-9]/.test(val))            score++;
        if (/[^A-Za-z0-9]/.test(val))     score++;
        var niveaux = [
            { pct: '20%',  color: '#dc3545', txt: 'Très faible' },
            { pct: '40%',  color: '#fd7e14', txt: 'Faible'      },
            { pct: '60%',  color: '#ffc107', txt: 'Moyen'       },
            { pct: '80%',  color: '#20c997', txt: 'Fort'        },
            { pct: '100%', color: '#28a745', txt: 'Très fort'   }
        ];
        var n = niveaux[Math.min(score, 4)];
        barre.style.width      = n.pct;
        barre.style.background = n.color;
        label.textContent      = n.txt;
        label.style.color      = n.color;
        verifierConfirm();
    }

    /* ── Vérification correspondance mots de passe ───────── */
    function verifierConfirm() {
        var n = document.getElementById('mdp_nouveau');
        var c = document.getElementById('mdp_confirm');
        var m = document.getElementById('confirm-msg');
        if (!n || !c || !m || c.value === '') { if (m) m.textContent = ''; return; }
        if (n.value === c.value) {
            m.textContent = '✅ Les mots de passe correspondent';
            m.style.color = '#28a745';
        } else {
            m.textContent = '❌ Les mots de passe ne correspondent pas';
            m.style.color = '#dc3545';
        }
    }

    /* ── Initialisation ──────────────────────────────────── */
    document.addEventListener('DOMContentLoaded', function () {
        // Ouvrir automatiquement la 1ère candidature si l'onglet est actif
        <?php if ($ongletActif === 'candidatures'): ?>
        var premierBody  = document.querySelector('.candidature-body');
        var premiereArrow = document.querySelector('.toggle-arrow');
        if (premierBody && premiereArrow) {
            premierBody.classList.add('ouvert');
            premiereArrow.classList.add('ouvert');
        }
        <?php endif; ?>

        // Fermeture auto du message flash
        var flash = document.getElementById('flash-cand');
        if (flash) {
            setTimeout(function () {
                flash.style.transition = 'opacity 0.5s ease';
                flash.style.opacity    = '0';
                setTimeout(function () { flash.style.display = 'none'; }, 500);
            }, 4000);
        }
    });
    </script>
</body>
</html>
