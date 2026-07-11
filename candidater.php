<?php
/**
 * Page de candidature à une offre
 * FreelanceEtudiant - Projet SIO1 S2
 */

session_start();
require_once 'config.php';

// =============================================
// SÉCURITÉ : Étudiant connecté uniquement
// =============================================
if (!isset($_SESSION['connecte'])) {
    header('Location: connexion.html?redirect=offres');
    exit;
}

if ($_SESSION['user_type'] !== 'etudiant') {
    header('Location: offres.php?erreur=acces_interdit');
    exit;
}

$userId   = $_SESSION['user_id'];
$idOffre  = (int) ($_GET['id'] ?? 0);
$erreurs  = [];
$succes   = false;

// =============================================
// VÉRIFIER QUE L'OFFRE EXISTE ET EST ACTIVE
// =============================================
if ($idOffre <= 0) {
    header('Location: offres.php');
    exit;
}

$stmtOffre = $pdo->prepare('
    SELECT o.*, e.nom_entreprise, u.prenom, u.nom AS nom_contact
    FROM offres o
    JOIN entreprises  e ON o.id_entreprise = e.id_utilisateur
    JOIN utilisateurs u ON o.id_entreprise = u.id
    WHERE o.id = :id AND o.statut = "active"
');
$stmtOffre->execute([':id' => $idOffre]);
$offre = $stmtOffre->fetch();

// Si l'offre n'existe pas ou est fermée
if (!$offre) {
    header('Location: offres.php?erreur=offre_introuvable');
    exit;
}

// =============================================
// VÉRIFIER SI L'ÉTUDIANT A DÉJÀ CANDIDATÉ
// =============================================
$stmtDejaCandidat = $pdo->prepare('
    SELECT id, statut, date_candidature
    FROM candidatures
    WHERE id_etudiant = :id_etud AND id_offre = :id_offre
');
$stmtDejaCandidat->execute([
    ':id_etud'  => $userId,
    ':id_offre' => $idOffre,
]);
$dejaCandidate = $stmtDejaCandidat->fetch();

// =============================================
// TRAITEMENT DU FORMULAIRE (POST)
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$dejaCandidate) {

    // Récupération et nettoyage du message
    $message = htmlspecialchars(
        trim($_POST['message'] ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );

    // Validation
    if (empty($message)) {
        $erreurs[] = 'Veuillez écrire un message de motivation.';
    } elseif (strlen($message) < 30) {
        $erreurs[] = 'Votre message est trop court (minimum 30 caractères).';
    } elseif (strlen($message) > 1000) {
        $erreurs[] = 'Votre message est trop long (maximum 1000 caractères).';
    }

    // Insertion en base si pas d'erreur
    if (empty($erreurs)) {
        try {
            $stmtInsert = $pdo->prepare('
                INSERT INTO candidatures
                    (id_etudiant, id_offre, message, statut, date_candidature)
                VALUES
                    (:id_etud, :id_offre, :msg, "en_attente", NOW())
            ');
            $stmtInsert->execute([
                ':id_etud'  => $userId,
                ':id_offre' => $idOffre,
                ':msg'      => $message,
            ]);

            $succes = true;

            // Recharger pour afficher le bon statut
            $stmtDejaCandidat->execute([
                ':id_etud'  => $userId,
                ':id_offre' => $idOffre,
            ]);
            $dejaCandidate = $stmtDejaCandidat->fetch();

        } catch (PDOException $e) {
            // Cas où l'étudiant a déjà candidaté (contrainte UNIQUE)
            if ($e->getCode() === '23000') {
                $erreurs[] = 'Vous avez déjà candidaté à cette offre.';
            } else {
                $erreurs[] = 'Une erreur est survenue. Veuillez réessayer.';
            }
        }
    }
}

// =============================================
// RÉCUPÉRER LE PROFIL DE L'ÉTUDIANT
// =============================================
$stmtProfil = $pdo->prepare('
    SELECT u.prenom, u.nom, u.email, u.telephone,
           e.ecole, e.niveau_etudes, e.competences, e.disponibilite
    FROM utilisateurs u
    JOIN etudiants e ON u.id = e.id_utilisateur
    WHERE u.id = :id
');
$stmtProfil->execute([':id' => $userId]);
$profil = $stmtProfil->fetch();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Candidater — <?= $offre['titre'] ?> — FreelanceEtudiant</title>
    <link rel="stylesheet" href="style.css">
    <style>

        /* ======================================
           STYLES SPÉCIFIQUES À LA PAGE CANDIDATURE
           ====================================== */

        /* Layout deux colonnes */
        .candidature-layout {
            display: flex;
            gap: 30px;
            align-items: flex-start;
            max-width: 1100px;
            margin: 40px auto;
            padding: 0 20px;
        }

        /* Colonne gauche : détail de l'offre */
        .offre-detail {
            flex: 1;
            position: sticky;
            top: 90px;
        }

        /* Colonne droite : formulaire */
        .candidature-form-col {
            flex: 1.3;
        }

        /* Carte de l'offre */
        .offre-card-detail {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(108, 99, 255, 0.12);
            border-top: 5px solid var(--primary);
        }

        .offre-card-detail .offre-tag {
            display: inline-block;
            background: rgba(108, 99, 255, 0.1);
            color: var(--primary);
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 15px;
        }

        .offre-card-detail h2 {
            font-size: 1.5rem;
            color: var(--dark);
            margin-bottom: 10px;
            line-height: 1.3;
        }

        .offre-entreprise {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--gray);
            font-size: 0.95rem;
            margin-bottom: 20px;
        }

        /* Infos de l'offre (budget, durée, etc.) */
        .offre-infos-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 20px;
        }

        .offre-info-item {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 12px;
            text-align: center;
        }

        .offre-info-item .info-label {
            font-size: 0.78rem;
            color: var(--gray);
            display: block;
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .offre-info-item .info-valeur {
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--dark);
        }

        .info-valeur.budget {
            color: var(--success);
        }

        /* Description de l'offre */
        .offre-description {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            font-size: 0.93rem;
            color: var(--gray);
            line-height: 1.7;
            margin-bottom: 15px;
        }

        /* Compétences requises */
        .competences-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 10px;
        }

        .competence-tag {
            background: rgba(108, 99, 255, 0.08);
            color: var(--primary);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.82rem;
            font-weight: 600;
        }

        /* Section profil de l'étudiant (récapitulatif) */
        .profil-recap {
            background: linear-gradient(135deg, #f5f3ff, #fff5f7);
            border-radius: 12px;
            padding: 18px;
            margin-top: 20px;
        }

        .profil-recap h4 {
            font-size: 0.9rem;
            color: var(--gray);
            margin-bottom: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .profil-recap-item {
            display: flex;
            gap: 10px;
            margin-bottom: 7px;
            font-size: 0.88rem;
        }

        .profil-recap-item .item-label {
            color: var(--gray);
            min-width: 90px;
        }

        .profil-recap-item .item-valeur {
            color: var(--dark);
            font-weight: 600;
        }

        /* ======================================
           FORMULAIRE DE CANDIDATURE
           ====================================== */
        .form-candidature {
            background: white;
            border-radius: 16px;
            padding: 35px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .form-candidature h2 {
            font-size: 1.5rem;
            color: var(--dark);
            margin-bottom: 8px;
        }

        .form-candidature .sous-titre {
            color: var(--gray);
            margin-bottom: 25px;
            font-size: 0.95rem;
        }

        /* Compteur de caractères */
        .char-counter {
            display: flex;
            justify-content: flex-end;
            font-size: 0.82rem;
            margin-top: 5px;
            transition: color 0.3s ease;
        }

        .char-counter.ok       { color: var(--success); }
        .char-counter.warning  { color: var(--warning); }
        .char-counter.danger   { color: var(--error);   }

        /* Textarea de motivation */
        #message {
            resize: vertical;
            min-height: 160px;
            line-height: 1.7;
        }

        /* Conseils de rédaction */
        .conseils-box {
            background: rgba(108, 99, 255, 0.06);
            border: 1px solid rgba(108, 99, 255, 0.2);
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }

        .conseils-box h4 {
            color: var(--primary);
            font-size: 0.9rem;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .conseils-box ul {
            padding-left: 18px;
        }

        .conseils-box ul li {
            font-size: 0.87rem;
            color: var(--gray);
            margin-bottom: 5px;
            line-height: 1.5;
        }

        /* ======================================
           ÉTAT : DÉJÀ CANDIDATÉ
           ====================================== */
        .deja-candidate {
            background: white;
            border-radius: 16px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .deja-candidate .big-icon {
            font-size: 4rem;
            margin-bottom: 15px;
            display: block;
        }

        .deja-candidate h2 {
            font-size: 1.6rem;
            margin-bottom: 10px;
            color: var(--dark);
        }

        .deja-candidate p {
            color: var(--gray);
            margin-bottom: 8px;
        }

        /* Statut de la candidature */
        .statut-candidature {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 25px;
            border-radius: 30px;
            font-weight: 700;
            font-size: 1rem;
            margin: 15px 0;
        }

        .statut-en_attente {
            background: rgba(255, 193, 7, 0.15);
            color: #856404;
            border: 2px solid rgba(255, 193, 7, 0.4);
        }

        .statut-acceptee {
            background: rgba(40, 167, 69, 0.12);
            color: #155724;
            border: 2px solid rgba(40, 167, 69, 0.3);
        }

        .statut-refusee {
            background: rgba(220, 53, 69, 0.1);
            color: #721c24;
            border: 2px solid rgba(220, 53, 69, 0.25);
        }

        /* ======================================
           ÉTAT : SUCCÈS APRÈS ENVOI
           ====================================== */
        .succes-envoi {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            border: 2px solid #28a745;
            border-radius: 16px;
            padding: 30px;
            text-align: center;
            margin-bottom: 20px;
            animation: bounceIn 0.5s ease;
        }

        .succes-envoi .big-icon {
            font-size: 3.5rem;
            display: block;
            margin-bottom: 12px;
        }

        .succes-envoi h3 {
            color: #155724;
            font-size: 1.4rem;
            margin-bottom: 8px;
        }

        .succes-envoi p {
            color: #1a6b2a;
            font-size: 0.95rem;
        }

        /* Étapes après la candidature */
        .etapes-suivantes {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-top: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.06);
        }

        .etapes-suivantes h4 {
            color: var(--dark);
            margin-bottom: 15px;
            font-size: 1rem;
        }

        .etape-item {
            display: flex;
            gap: 12px;
            align-items: flex-start;
            margin-bottom: 12px;
        }

        .etape-num {
            background: var(--primary);
            color: white;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            font-weight: 700;
            flex-shrink: 0;
        }

        .etape-texte {
            font-size: 0.9rem;
            color: var(--gray);
            padding-top: 4px;
            line-height: 1.5;
        }

        /* Animation */
        @keyframes bounceIn {
            0%   { transform: scale(0.8); opacity: 0; }
            60%  { transform: scale(1.05); }
            100% { transform: scale(1); opacity: 1; }
        }

        /* ======================================
           RESPONSIVE
           ====================================== */
        @media (max-width: 768px) {
            .candidature-layout {
                flex-direction: column;
                margin: 20px auto;
            }

            .offre-detail {
                position: static;
            }

            .offre-infos-grid {
                grid-template-columns: 1fr 1fr;
            }

            .form-candidature {
                padding: 22px;
            }
        }

        @media (max-width: 480px) {
            .offre-infos-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<!-- ==================== NAVIGATION ==================== -->
<nav class="navbar">
    <div class="nav-container">
        <div class="logo">
            <a href="index.html">🎓 <span>FreelanceEtudiant</span></a>
        </div>
        <ul class="nav-links">
            <li><a href="index.html">Accueil</a></li>
            <li><a href="offres.php" class="active">Offres</a></li>
            <li><a href="dashboard_etudiant.php">Mon espace</a></li>
            <li><a href="deconnexion.php" class="btn-nav">Déconnexion</a></li>
        </ul>
        <div class="hamburger" id="hamburger">
            <span></span><span></span><span></span>
        </div>
    </div>
</nav>

<!-- ==================== BREADCRUMB ==================== -->
<div style="background:#f8f9fa;padding:12px 0;border-bottom:1px solid #e0e0e0;">
    <div style="max-width:1100px;margin:0 auto;padding:0 20px;
                font-size:0.88rem;color:var(--gray);">
        <a href="index.html" style="color:var(--primary);">Accueil</a>
        <span style="margin:0 8px;">›</span>
        <a href="offres.php" style="color:var(--primary);">Offres</a>
        <span style="margin:0 8px;">›</span>
        <span><?= $offre['titre'] ?></span>
        <span style="margin:0 8px;">›</span>
        <strong style="color:var(--dark);">Candidater</strong>
    </div>
</div>

<!-- ==================== CONTENU PRINCIPAL ==================== -->
<main>
<div class="candidature-layout">

    <!-- ============================================
         COLONNE GAUCHE : Détail de l'offre
         ============================================ -->
    <div class="offre-detail">
        <div class="offre-card-detail">

            <!-- Tag catégorie -->
            <span class="offre-tag">
                <?php
                $icones = [
                    'web'       => '💻',
                    'design'    => '🎨',
                    'redaction' => '✏️',
                    'marketing' => '📣',
                    'autre'     => '📌',
                ];
                echo ($icones[$offre['categorie']] ?? '📌') . ' ';
                echo ucfirst($offre['categorie']);
                ?>
            </span>

            <!-- Titre -->
            <h2><?= $offre['titre'] ?></h2>

            <!-- Entreprise -->
            <div class="offre-entreprise">
                <span>🏢</span>
                <strong><?= $offre['nom_entreprise'] ?></strong>
            </div>

            <!-- Grille d'infos -->
            <div class="offre-infos-grid">
                <div class="offre-info-item">
                    <span class="info-label">💰 Budget</span>
                    <span class="info-valeur budget">
                        <?= number_format($offre['budget'], 0, ',', ' ') ?>€
                    </span>
                </div>
                <div class="offre-info-item">
                    <span class="info-label">⏱️ Durée</span>
                    <span class="info-valeur"><?= $offre['duree'] ?></span>
                </div>
                <div class="offre-info-item">
                    <span class="info-label">📅 Publiée le</span>
                    <span class="info-valeur">
                        <?= date('d/m/Y', strtotime($offre['date_publication'])) ?>
                    </span>
                </div>
                <div class="offre-info-item">
                    <span class="info-label">📌 Statut</span>
                    <span class="info-valeur" style="color:var(--success);">Active</span>
                </div>
            </div>

            <!-- Description complète -->
            <p style="font-size:0.9rem;font-weight:700;color:var(--dark);margin-bottom:8px;">
                📋 Description :
            </p>
            <div class="offre-description">
                <?= nl2br($offre['description']) ?>
            </div>

            <!-- Compétences requises -->
            <?php if (!empty($offre['competences_requises'])): ?>
            <p style="font-size:0.9rem;font-weight:700;color:var(--dark);margin-bottom:8px;">
                🛠️ Compétences requises :
            </p>
            <div class="competences-tags">
                <?php
                $comps = explode(',', $offre['competences_requises']);
                foreach ($comps as $comp):
                    $comp = trim($comp);
                    if ($comp):
                ?>
                    <span class="competence-tag"><?= $comp ?></span>
                <?php
                    endif;
                endforeach;
                ?>
            </div>
            <?php endif; ?>

            <!-- Récapitulatif profil étudiant -->
            <?php if ($profil): ?>
            <div class="profil-recap">
                <h4>👤 Votre profil</h4>
                <div class="profil-recap-item">
                    <span class="item-label">Nom :</span>
                    <span class="item-valeur">
                        <?= $profil['prenom'] . ' ' . $profil['nom'] ?>
                    </span>
                </div>
                <div class="profil-recap-item">
                    <span class="item-label">École :</span>
                    <span class="item-valeur">
                        <?= $profil['ecole'] ?: 'Non renseigné' ?>
                    </span>
                </div>
                <div class="profil-recap-item">
                    <span class="item-label">Niveau :</span>
                    <span class="item-valeur">
                        <?= strtoupper($profil['niveau_etudes']) ?: 'Non renseigné' ?>
                    </span>
                </div>
                <div class="profil-recap-item">
                    <span class="item-label">Dispo :</span>
                    <span class="item-valeur">
                        <?= ucfirst($profil['disponibilite']) ?: 'Non renseigné' ?>
                    </span>
                </div>
            </div>
            <?php endif; ?>

        </div><!-- fin .offre-card-detail -->
    </div><!-- fin .offre-detail -->


    <!-- ============================================
         COLONNE DROITE : Formulaire ou statut
         ============================================ -->
    <div class="candidature-form-col">

        <!-- ========== CAS 1 : SUCCÈS ENVOI ========== -->
        <?php if ($succes): ?>

        <div class="succes-envoi">
            <span class="big-icon">🎉</span>
            <h3>Candidature envoyée avec succès !</h3>
            <p>L'entreprise <strong><?= $offre['nom_entreprise'] ?></strong>
               recevra votre candidature et vous contactera si votre profil correspond.</p>
        </div>

        <!-- Étapes suivantes -->
        <div class="etapes-suivantes">
            <h4>📌 Que se passe-t-il maintenant ?</h4>
            <div class="etape-item">
                <div class="etape-num">1</div>
                <div class="etape-texte">
                    L'entreprise reçoit votre candidature et la examine.
                </div>
            </div>
            <div class="etape-item">
                <div class="etape-num">2</div>
                <div class="etape-texte">
                    Si votre profil correspond, l'entreprise vous contacte
                    par email à l'adresse <strong><?= $profil['email'] ?></strong>.
                </div>
            </div>
            <div class="etape-item">
                <div class="etape-num">3</div>
                <div class="etape-texte">
                    Vous pouvez suivre le statut de votre candidature
                    depuis votre tableau de bord.
                </div>
            </div>
        </div>

        <!-- Boutons -->
        <div style="display:flex;gap:15px;margin-top:20px;flex-wrap:wrap;">
            <a href="dashboard_etudiant.php" class="btn btn-primary">
                📊 Voir mes candidatures
            </a>
            <a href="offres.php" class="btn btn-secondary">
                🔍 Voir d'autres offres
            </a>
        </div>

        <!-- ========== CAS 2 : DÉJÀ CANDIDATÉ ========== -->
        <?php elseif ($dejaCandidate): ?>

        <div class="deja-candidate">
            <span class="big-icon">📨</span>
            <h2>Vous avez déjà candidaté</h2>
            <p>Vous avez postulé à cette offre le
               <strong>
                   <?= date('d/m/Y à H:i',
                       strtotime($dejaCandidate['date_candidature'])) ?>
               </strong>.
            </p>

            <!-- Statut actuel -->
            <p style="margin-top:15px;">Statut de votre candidature :</p>
            <?php
            $statutConfig = [
                'en_attente' => ['icone' => '⏳', 'texte' => 'En attente de réponse'],
                'acceptee'   => ['icone' => '✅', 'texte' => 'Candidature acceptée !'],
                'refusee'    => ['icone' => '❌', 'texte' => 'Candidature refusée'],
            ];
            $sc = $statutConfig[$dejaCandidate['statut']] ?? ['icone' => '❓', 'texte' => 'Inconnu'];
            ?>
            <div class="statut-candidature statut-<?= $dejaCandidate['statut'] ?>">
                <?= $sc['icone'] ?> <?= $sc['texte'] ?>
            </div>

            <?php if ($dejaCandidate['statut'] === 'acceptee'): ?>
            <div class="alert alert-success" style="margin-top:15px;text-align:left;">
                🎉 Félicitations ! L'entreprise a accepté votre candidature.
                Consultez votre email <strong><?= $profil['email'] ?></strong>
                pour les prochaines étapes.
            </div>
            <?php endif; ?>

            <!-- Boutons -->
            <div style="display:flex;gap:15px;justify-content:center;
                        margin-top:25px;flex-wrap:wrap;">
                <a href="dashboard_etudiant.php" class="btn btn-primary">
                    📊 Mon tableau de bord
                </a>
                <a href="offres.php" class="btn btn-secondary">
                    🔍 Voir d'autres offres
                </a>
            </div>
        </div>

        <!-- ========== CAS 3 : FORMULAIRE ========== -->
        <?php else: ?>

        <div class="form-candidature">
            <h2>✉️ Envoyer ma candidature</h2>
            <p class="sous-titre">
                Postulez pour : <strong><?= $offre['titre'] ?></strong>
                chez <strong><?= $offre['nom_entreprise'] ?></strong>
            </p>

            <!-- Messages d'erreur -->
            <?php if (!empty($erreurs)): ?>
            <div class="alert alert-error">
                <?php foreach ($erreurs as $err): ?>
                    <p>❌ <?= $err ?></p>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Conseils de rédaction -->
            <div class="conseils-box">
                <h4>💡 Conseils pour une bonne candidature</h4>
                <ul>
                    <li>Présentez-vous brièvement et expliquez votre intérêt</li>
                    <li>Mentionnez vos compétences en rapport avec l'offre</li>
                    <li>Indiquez votre disponibilité et vos délais</li>
                    <li>Soyez concis mais précis (entre 50 et 500 caractères idéalement)</li>
                </ul>
            </div>

            <!-- FORMULAIRE -->
            <form id="form-candidature"
                  method="POST"
                  action="candidater.php?id=<?= $idOffre ?>"
                  novalidate>

                <!-- Informations pré-remplies (lecture seule) -->
                <div class="form-group">
                    <label>Votre identité</label>
                    <input type="text"
                           value="<?= $profil['prenom'] . ' ' . $profil['nom'] ?>"
                           readonly
                           style="background:#f8f9fa;cursor:not-allowed;color:var(--gray);">
                </div>

                <div class="form-group">
                    <label>Votre email de contact</label>
                    <input type="email"
                           value="<?= $profil['email'] ?>"
                           readonly
                           style="background:#f8f9fa;cursor:not-allowed;color:var(--gray);">
                </div>

                <!-- Message de motivation -->
                <div class="form-group">
                    <label for="message">
                        Votre message de motivation *
                        <span style="font-weight:normal;color:var(--gray);font-size:0.85rem;">
                            (30 à 1000 caractères)
                        </span>
                    </label>
                    <textarea id="message"
                              name="message"
                              placeholder="Bonjour, je suis étudiant en [formation] et je suis très intéressé par cette mission...

Je possède les compétences suivantes : [vos compétences]

Je suis disponible [vos disponibilités] et je pourrais réaliser cette mission en [délai estimé].

Cordialement,
<?= $profil['prenom'] ?>"
                              required
                              maxlength="1000"><?= isset($message) ? htmlspecialchars($message) : '' ?></textarea>

                    <!-- Compteur de caractères -->
                    <div class="char-counter" id="char-counter">
                        <span id="char-count">0</span> / 1000 caractères
                    </div>
                    <span class="error-msg" id="error-message"></span>
                </div>

                <!-- Boutons -->
                <div style="display:flex;gap:15px;flex-wrap:wrap;">
                    <button type="submit"
                            class="btn btn-primary"
                            id="btn-envoyer"
                            style="flex:1;min-width:200px;border-radius:12px;padding:14px;">
                        📤 Envoyer ma candidature
                    </button>
                    <a href="offres.php"
                       class="btn btn-secondary"
                       style="border-radius:12px;padding:14px 20px;">
                        ← Retour
                    </a>
                </div>

            </form>
        </div>

        <?php endif; ?>

    </div><!-- fin .candidature-form-col -->
</div><!-- fin .candidature-layout -->
</main>

<!-- ==================== FOOTER ==================== -->
<footer class="footer-simple">
    <p>© 2025 FreelanceEtudiant — Projet SIO1 S2</p>
</footer>

<script src="script.js"></script>
<script>
/* =============================================
   JAVASCRIPT SPÉCIFIQUE À LA CANDIDATURE
   ============================================= */

document.addEventListener('DOMContentLoaded', function () {

    const textarea    = document.getElementById('message');
    const charCount   = document.getElementById('char-count');
    const charCounter = document.getElementById('char-counter');
    const btnEnvoyer  = document.getElementById('btn-envoyer');
    const formCandid  = document.getElementById('form-candidature');

    // -----------------------------------------
    // COMPTEUR DE CARACTÈRES EN TEMPS RÉEL
    // -----------------------------------------
    if (textarea && charCount) {

        // Initialiser le compteur
        mettreAJourCompteur();

        textarea.addEventListener('input', mettreAJourCompteur);

        function mettreAJourCompteur() {
            const longueur = textarea.value.length;
            charCount.textContent = longueur;

            // Changer la couleur selon la longueur
            charCounter.classList.remove('ok', 'warning', 'danger');

            if (longueur < 30) {
                charCounter.classList.add('danger');
            } else if (longueur > 900) {
                charCounter.classList.add('warning');
            } else {
                charCounter.classList.add('ok');
            }
        }
    }

    // -----------------------------------------
    // VALIDATION AVANT ENVOI
    // -----------------------------------------
    if (formCandid) {
        formCandid.addEventListener('submit', function (e) {
            e.preventDefault();

            const msg     = textarea ? textarea.value.trim() : '';
            const errSpan = document.getElementById('error-message');
            let   valide  = true;

            // Vider les erreurs précédentes
            if (errSpan) errSpan.textContent = '';
            if (textarea) {
                textarea.classList.remove('error', 'valid');
            }

            // Vérifications
            if (!msg) {
                if (errSpan) errSpan.textContent = 'Veuillez écrire un message de motivation.';
                if (textarea) textarea.classList.add('error');
                valide = false;
            } else if (msg.length < 30) {
                if (errSpan) {
                    errSpan.textContent = 'Message trop court ('
                        + msg.length + ' car.). Minimum 30 caractères.';
                }
                if (textarea) textarea.classList.add('error');
                valide = false;
            } else if (msg.length > 1000) {
                if (errSpan) {
                    errSpan.textContent = 'Message trop long ('
                        + msg.length + ' car.). Maximum 1000 caractères.';
                }
                if (textarea) textarea.classList.add('error');
                valide = false;
            } else {
                if (textarea) textarea.classList.add('valid');
            }

            if (!valide) {
                // Scroller vers l'erreur
                textarea.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }

            // Désactiver le bouton pour éviter les doubles envois
            if (btnEnvoyer) {
                btnEnvoyer.disabled    = true;
                btnEnvoyer.textContent = '⏳ Envoi en cours...';
                btnEnvoyer.style.opacity = '0.7';
            }

            // Soumettre le formulaire
            this.submit();
        });
    }

    // -----------------------------------------
    // MENU HAMBURGER (depuis script.js)
    // -----------------------------------------
    const hamburger = document.getElementById('hamburger');
    const navLinks  = document.querySelector('.nav-links');

    if (hamburger && navLinks) {
        hamburger.addEventListener('click', function () {
            navLinks.classList.toggle('open');
        });
    }

});
</script>

</body>
</html>