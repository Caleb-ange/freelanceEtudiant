<?php
/**
 * Page de candidature à une offre — AVEC UPLOAD CV
 * FreelanceEtudiant - Projet SIO1 S2
 */

session_start();
require_once 'config.php';

// =============================================
// SÉCURITÉ
// =============================================
if (!isset($_SESSION['connecte'])) {
    header('Location: connexion.html?redirect=offres');
    exit;
}

if ($_SESSION['user_type'] !== 'etudiant') {
    header('Location: offres.php?erreur=acces_interdit');
    exit;
}

$userId  = $_SESSION['user_id'];
$idOffre = (int) ($_GET['id'] ?? 0);
$erreurs = [];
$succes  = false;

// =============================================
// CONFIGURATION UPLOAD CV
// =============================================
define('UPLOAD_DIR',      'uploads/cv/');
define('TAILLE_MAX',      5 * 1024 * 1024); // 5 Mo maximum
define('TYPES_AUTORISES', [
    'application/pdf'  => 'pdf',
    'application/msword' => 'doc',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
]);
define('EXTENSIONS_AUTORISEES', ['pdf', 'doc', 'docx']);

// =============================================
// VÉRIFIER QUE L'OFFRE EXISTE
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

if (!$offre) {
    header('Location: offres.php?erreur=offre_introuvable');
    exit;
}

// =============================================
// VÉRIFIER SI DÉJÀ CANDIDATÉ
// =============================================
$stmtDejaCandidat = $pdo->prepare('
    SELECT id, statut, date_candidature, cv_fichier, cv_nom_original
    FROM candidatures
    WHERE id_etudiant = :id_etud AND id_offre = :id_offre
');
$stmtDejaCandidat->execute([
    ':id_etud'  => $userId,
    ':id_offre' => $idOffre,
]);
$dejaCandidate = $stmtDejaCandidat->fetch();

// =============================================
// RÉCUPÉRER LE PROFIL ÉTUDIANT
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

// =============================================
// TRAITEMENT DU FORMULAIRE (POST)
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$dejaCandidate) {

    // --- Récupération des données texte ---
    $message = htmlspecialchars(
        trim($_POST['message'] ?? ''),
        ENT_QUOTES, 'UTF-8'
    );

    // --- Variables CV ---
    $cvFichierNom     = null; // Nom stocké en BDD
    $cvNomOriginal    = null; // Nom original du fichier
    $cvTaille         = null;
    $cvType           = null;
    $cvUploadOk       = false;
    $cvObligatoire    = isset($_POST['cv_obligatoire']); // false ici, CV optionnel

    // =============================================
    // VALIDATION DU MESSAGE
    // =============================================
    if (empty($message)) {
        $erreurs[] = 'Veuillez écrire un message de motivation.';
    } elseif (strlen($message) < 30) {
        $erreurs[] = 'Message trop court (minimum 30 caractères).';
    } elseif (strlen($message) > 1000) {
        $erreurs[] = 'Message trop long (maximum 1000 caractères).';
    }

    // =============================================
    // VALIDATION ET TRAITEMENT DU CV (si fourni)
    // =============================================
    $cvFourni = isset($_FILES['cv_fichier'])
                && $_FILES['cv_fichier']['error'] !== UPLOAD_ERR_NO_FILE
                && $_FILES['cv_fichier']['size'] > 0;

    if ($cvFourni) {

        $fichier = $_FILES['cv_fichier'];

        // --- Vérification 1 : Erreur d'upload ---
        if ($fichier['error'] !== UPLOAD_ERR_OK) {
            $erreursUpload = [
                UPLOAD_ERR_INI_SIZE   => 'Le fichier dépasse la limite du serveur.',
                UPLOAD_ERR_FORM_SIZE  => 'Le fichier dépasse la limite du formulaire.',
                UPLOAD_ERR_PARTIAL    => 'Le fichier n\'a été que partiellement uploadé.',
                UPLOAD_ERR_NO_TMP_DIR => 'Dossier temporaire manquant.',
                UPLOAD_ERR_CANT_WRITE => 'Impossible d\'écrire le fichier.',
                UPLOAD_ERR_EXTENSION  => 'Extension PHP bloquée.',
            ];
            $erreurs[] = $erreursUpload[$fichier['error']]
                         ?? 'Erreur inconnue lors de l\'upload.';

        } else {

            $nomOriginal = $fichier['name'];
            $taille      = $fichier['size'];
            $tmpPath     = $fichier['tmp_name'];

            // --- Vérification 2 : Taille du fichier ---
            if ($taille > TAILLE_MAX) {
                $erreurs[] = 'Le CV est trop volumineux. Taille maximum : 5 Mo. '
                           . 'Votre fichier : ' . round($taille / 1024 / 1024, 2) . ' Mo.';
            }

            // --- Vérification 3 : Extension du fichier ---
            $extensionFichier = strtolower(
                pathinfo($nomOriginal, PATHINFO_EXTENSION)
            );
            if (!in_array($extensionFichier, EXTENSIONS_AUTORISEES)) {
                $erreurs[] = 'Format non autorisé. Formats acceptés : PDF, DOC, DOCX.';
            }

            // --- Vérification 4 : Type MIME réel (sécurité) ---
            $finfo   = finfo_open(FILEINFO_MIME_TYPE);
            $typeMime = finfo_file($finfo, $tmpPath);
            finfo_close($finfo);

            // Pour les fichiers .doc/.docx, le type MIME peut varier
            $typesMimeAcceptes = [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument'
                    . '.wordprocessingml.document',
                // Certains serveurs retournent ces types pour les .doc/.docx
                'application/zip',
                'application/octet-stream',
            ];

            if (!in_array($typeMime, $typesMimeAcceptes)
                && !in_array($extensionFichier, ['pdf', 'doc', 'docx'])) {
                $erreurs[] = 'Le fichier ne semble pas être un document valide.';
            }

            // --- Si toutes les vérifications passent ---
            if (empty($erreurs)) {

                // Créer le dossier uploads/cv/ s'il n'existe pas
                if (!is_dir(UPLOAD_DIR)) {
                    mkdir(UPLOAD_DIR, 0755, true);
                }

                // Générer un nom de fichier unique et sécurisé
                $nomUnique = 'cv_'
                           . $userId . '_'
                           . $idOffre . '_'
                           . time() . '_'
                           . bin2hex(random_bytes(4))
                           . '.' . $extensionFichier;

                $cheminDestination = UPLOAD_DIR . $nomUnique;

                // Déplacer le fichier uploadé
                if (move_uploaded_file($tmpPath, $cheminDestination)) {
                    $cvFichierNom  = $nomUnique;
                    $cvNomOriginal = htmlspecialchars($nomOriginal, ENT_QUOTES, 'UTF-8');
                    $cvTaille      = $taille;
                    $cvType        = $typeMime;
                    $cvUploadOk    = true;
                } else {
                    $erreurs[] = 'Impossible de sauvegarder le CV. '
                               . 'Vérifiez les permissions du dossier uploads/cv/.';
                }
            }
        }
    }

    // =============================================
    // INSERTION EN BASE SI AUCUNE ERREUR
    // =============================================
    if (empty($erreurs)) {
        try {
            $stmtInsert = $pdo->prepare('
                INSERT INTO candidatures
                    (id_etudiant, id_offre, message, statut,
                     cv_fichier, cv_nom_original, cv_taille, cv_type,
                     date_candidature)
                VALUES
                    (:id_etud, :id_offre, :msg, "en_attente",
                     :cv_fichier, :cv_nom_original, :cv_taille, :cv_type,
                     NOW())
            ');
            $stmtInsert->execute([
                ':id_etud'        => $userId,
                ':id_offre'       => $idOffre,
                ':msg'            => $message,
                ':cv_fichier'     => $cvFichierNom,
                ':cv_nom_original'=> $cvNomOriginal,
                ':cv_taille'      => $cvTaille,
                ':cv_type'        => $cvType,
            ]);

            $succes = true;

            // Recharger pour afficher le bon statut
            $stmtDejaCandidat->execute([
                ':id_etud'  => $userId,
                ':id_offre' => $idOffre,
            ]);
            $dejaCandidate = $stmtDejaCandidat->fetch();

        } catch (PDOException $e) {
            // Supprimer le fichier si l'insertion échoue
            if ($cvUploadOk && $cvFichierNom
                && file_exists(UPLOAD_DIR . $cvFichierNom)) {
                unlink(UPLOAD_DIR . $cvFichierNom);
            }

            if ($e->getCode() === '23000') {
                $erreurs[] = 'Vous avez déjà candidaté à cette offre.';
            } else {
                $erreurs[] = 'Erreur lors de l\'envoi. Veuillez réessayer.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Candidater — <?= $offre['titre'] ?> — FreelanceEtudiant</title>
    <link rel="stylesheet" href="style.css">
    <style>

        /* ============================================
           LAYOUT
           ============================================ */
        .candidature-layout {
            display: flex;
            gap: 30px;
            align-items: flex-start;
            max-width: 1100px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .offre-detail {
            flex: 1;
            position: sticky;
            top: 90px;
        }

        .candidature-form-col {
            flex: 1.3;
        }

        /* ============================================
           CARTE OFFRE
           ============================================ */
        .offre-card-detail {
            background: white;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 4px 20px rgba(108,99,255,0.12);
            border-top: 5px solid var(--primary);
        }

        .offre-card-detail .offre-tag {
            display: inline-block;
            background: rgba(108,99,255,0.1);
            color: var(--primary);
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 0.83rem;
            font-weight: 600;
            margin-bottom: 14px;
        }

        .offre-card-detail h2 {
            font-size: 1.4rem;
            color: var(--dark);
            margin-bottom: 10px;
            line-height: 1.3;
        }

        .offre-entreprise {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--gray);
            font-size: 0.93rem;
            margin-bottom: 18px;
        }

        .offre-infos-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 18px;
        }

        .offre-info-item {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 11px;
            text-align: center;
        }

        .info-label {
            font-size: 0.76rem;
            color: var(--gray);
            display: block;
            margin-bottom: 3px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .info-valeur {
            font-size: 1rem;
            font-weight: 700;
            color: var(--dark);
        }

        .info-valeur.budget { color: var(--success); }

        .offre-description {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 14px;
            font-size: 0.9rem;
            color: var(--gray);
            line-height: 1.7;
            margin-bottom: 14px;
        }

        .competences-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
            margin-top: 8px;
        }

        .competence-tag {
            background: rgba(108,99,255,0.08);
            color: var(--primary);
            padding: 3px 11px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .profil-recap {
            background: linear-gradient(135deg, #f5f3ff, #fff5f7);
            border-radius: 12px;
            padding: 16px;
            margin-top: 18px;
        }

        .profil-recap h4 {
            font-size: 0.85rem;
            color: var(--gray);
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .profil-recap-item {
            display: flex;
            gap: 10px;
            margin-bottom: 6px;
            font-size: 0.86rem;
        }

        .profil-recap-item .item-label {
            color: var(--gray);
            min-width: 90px;
        }

        .profil-recap-item .item-valeur {
            color: var(--dark);
            font-weight: 600;
        }

        /* ============================================
           FORMULAIRE DE CANDIDATURE
           ============================================ */
        .form-candidature {
            background: white;
            border-radius: 16px;
            padding: 35px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }

        .form-candidature h2 {
            font-size: 1.5rem;
            color: var(--dark);
            margin-bottom: 6px;
        }

        .sous-titre {
            color: var(--gray);
            margin-bottom: 25px;
            font-size: 0.93rem;
        }

        /* ============================================
           ZONE UPLOAD CV — DRAG & DROP
           ============================================ */
        .upload-zone {
            border: 2px dashed #c5beff;
            border-radius: 14px;
            padding: 35px 20px;
            text-align: center;
            background: linear-gradient(135deg, #f9f8ff, #fff5f7);
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            margin-bottom: 6px;
        }

        .upload-zone:hover,
        .upload-zone.drag-over {
            border-color: var(--primary);
            background: rgba(108,99,255,0.06);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(108,99,255,0.15);
        }

        /* Icône animée */
        .upload-icone {
            font-size: 3rem;
            display: block;
            margin-bottom: 12px;
            transition: transform 0.3s ease;
        }

        .upload-zone:hover .upload-icone,
        .upload-zone.drag-over .upload-icone {
            transform: translateY(-5px) scale(1.1);
        }

        .upload-titre {
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 6px;
        }

        .upload-sous-titre {
            font-size: 0.88rem;
            color: var(--gray);
            margin-bottom: 15px;
        }

        /* Bouton "Parcourir" dans la zone */
        .btn-parcourir {
            display: inline-block;
            background: var(--primary);
            color: white;
            padding: 10px 24px;
            border-radius: 25px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
        }

        .btn-parcourir:hover {
            background: var(--primary-dark);
            transform: scale(1.05);
        }

        /* Input fichier caché */
        #cv_fichier {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
            z-index: 2;
        }

        /* Formats et taille acceptés */
        .upload-formats {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 15px;
            flex-wrap: wrap;
        }

        .format-badge {
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.3px;
        }

        .format-pdf  {
            background: rgba(220,53,69,0.1);
            color: #dc3545;
        }

        .format-doc  {
            background: rgba(13,110,253,0.1);
            color: #0d6efd;
        }

        .format-docx {
            background: rgba(13,110,253,0.08);
            color: #0d6efd;
        }

        /* ============================================
           APERÇU DU FICHIER SÉLECTIONNÉ
           ============================================ */
        .apercu-fichier {
            display: none;
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            padding: 15px 18px;
            margin-top: 12px;
            align-items: center;
            gap: 15px;
            animation: slideDown 0.3s ease;
        }

        .apercu-fichier.visible {
            display: flex;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-8px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* Icône du type de fichier */
        .fichier-icone {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            flex-shrink: 0;
        }

        .fichier-icone.pdf  { background: rgba(220,53,69,0.1); }
        .fichier-icone.doc,
        .fichier-icone.docx { background: rgba(13,110,253,0.1); }

        /* Infos du fichier */
        .fichier-infos {
            flex: 1;
            min-width: 0;
        }

        .fichier-nom {
            font-weight: 700;
            color: var(--dark);
            font-size: 0.95rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .fichier-meta {
            font-size: 0.82rem;
            color: var(--gray);
            margin-top: 3px;
        }

        /* Barre de progression de taille */
        .taille-barre-container {
            height: 5px;
            background: #f0f0f0;
            border-radius: 5px;
            margin-top: 6px;
            overflow: hidden;
        }

        .taille-barre {
            height: 100%;
            border-radius: 5px;
            background: var(--success);
            transition: width 0.5s ease;
        }

        .taille-barre.warning { background: var(--warning); }
        .taille-barre.danger  { background: var(--error);   }

        /* Bouton supprimer le fichier */
        .btn-supprimer-fichier {
            background: rgba(220,53,69,0.1);
            color: #dc3545;
            border: none;
            border-radius: 8px;
            padding: 8px 12px;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.3s;
            flex-shrink: 0;
        }

        .btn-supprimer-fichier:hover {
            background: #dc3545;
            color: white;
            transform: scale(1.05);
        }

        /* ============================================
           CONSEILS
           ============================================ */
        .conseils-box {
            background: rgba(108,99,255,0.06);
            border: 1px solid rgba(108,99,255,0.2);
            border-radius: 10px;
            padding: 14px;
            margin-bottom: 20px;
        }

        .conseils-box h4 {
            color: var(--primary);
            font-size: 0.88rem;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .conseils-box ul {
            padding-left: 16px;
        }

        .conseils-box ul li {
            font-size: 0.85rem;
            color: var(--gray);
            margin-bottom: 4px;
            line-height: 1.5;
        }

        /* ============================================
           COMPTEUR DE CARACTÈRES
           ============================================ */
        .char-counter {
            display: flex;
            justify-content: flex-end;
            font-size: 0.8rem;
            margin-top: 4px;
            transition: color 0.3s;
        }

        .char-counter.ok      { color: var(--success); }
        .char-counter.warning { color: var(--warning); }
        .char-counter.danger  { color: var(--error);   }

        /* ============================================
           ÉTAT : DÉJÀ CANDIDATÉ
           ============================================ */
        .deja-candidate {
            background: white;
            border-radius: 16px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }

        .deja-candidate .big-icon {
            font-size: 4rem;
            display: block;
            margin-bottom: 15px;
        }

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
            background: rgba(255,193,7,0.15);
            color: #856404;
            border: 2px solid rgba(255,193,7,0.4);
        }

        .statut-acceptee {
            background: rgba(40,167,69,0.12);
            color: #155724;
            border: 2px solid rgba(40,167,69,0.3);
        }

        .statut-refusee {
            background: rgba(220,53,69,0.1);
            color: #721c24;
            border: 2px solid rgba(220,53,69,0.25);
        }

        /* Affichage du CV déjà déposé */
        .cv-depose {
            display: flex;
            align-items: center;
            gap: 12px;
            background: #f8f9fa;
            border-radius: 10px;
            padding: 14px 18px;
            margin: 15px 0;
            border: 1px solid #e0e0e0;
            text-align: left;
        }

        .cv-depose .cv-icone {
            font-size: 2rem;
        }

        .cv-depose .cv-infos strong {
            display: block;
            font-size: 0.95rem;
            color: var(--dark);
        }

        .cv-depose .cv-infos span {
            font-size: 0.82rem;
            color: var(--gray);
        }

        /* ============================================
           ÉTAT : SUCCÈS APRÈS ENVOI
           ============================================ */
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

        @keyframes bounceIn {
            0%   { transform: scale(0.8); opacity: 0; }
            60%  { transform: scale(1.05); }
            100% { transform: scale(1); opacity: 1; }
        }

        /* ============================================
           RESPONSIVE
           ============================================ */
        @media (max-width: 768px) {
            .candidature-layout {
                flex-direction: column;
                margin: 20px auto;
            }

            .offre-detail {
                position: static;
            }

            .form-candidature {
                padding: 22px;
            }

            .upload-zone {
                padding: 25px 15px;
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

<!-- ==================== CONTENU ==================== -->
<main>
<div class="candidature-layout">

    <!-- ============================================
         COLONNE GAUCHE : Détail offre
         ============================================ -->
    <div class="offre-detail">
        <div class="offre-card-detail">

            <span class="offre-tag">
                <?php
                $icones = [
                    'web'       => '💻',
                    'design'    => '🎨',
                    'redaction' => '✏️',
                    'marketing' => '📣',
                    'autre'     => '📌',
                ];
                echo ($icones[$offre['categorie']] ?? '📌')
                     . ' ' . ucfirst($offre['categorie']);
                ?>
            </span>

            <h2><?= $offre['titre'] ?></h2>

            <div class="offre-entreprise">
                <span>🏢</span>
                <strong><?= $offre['nom_entreprise'] ?></strong>
            </div>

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
                    <span class="info-label">📅 Publiée</span>
                    <span class="info-valeur">
                        <?= date('d/m/Y', strtotime($offre['date_publication'])) ?>
                    </span>
                </div>
                <div class="offre-info-item">
                    <span class="info-label">📌 Statut</span>
                    <span class="info-valeur" style="color:var(--success);">
                        Active ✅
                    </span>
                </div>
            </div>

            <p style="font-size:0.88rem;font-weight:700;
                      color:var(--dark);margin-bottom:7px;">
                📋 Description :
            </p>
            <div class="offre-description">
                <?= nl2br($offre['description']) ?>
            </div>

            <?php if (!empty($offre['competences_requises'])): ?>
            <p style="font-size:0.88rem;font-weight:700;
                      color:var(--dark);margin-bottom:7px;">
                🛠️ Compétences :
            </p>
            <div class="competences-tags">
                <?php
                foreach (explode(',', $offre['competences_requises']) as $comp):
                    $comp = trim($comp);
                    if ($comp): ?>
                        <span class="competence-tag"><?= $comp ?></span>
                <?php
                    endif;
                endforeach; ?>
            </div>
            <?php endif; ?>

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
            </div>
            <?php endif; ?>

        </div>
    </div>

    <!-- ============================================
         COLONNE DROITE : Formulaire / Statut
         ============================================ -->
    <div class="candidature-form-col">

        <!-- ===== CAS 1 : SUCCÈS ===== -->
        <?php if ($succes): ?>

        <div class="succes-envoi">
            <span class="big-icon">🎉</span>
            <h3>Candidature envoyée !</h3>
            <p>
                <strong><?= $offre['nom_entreprise'] ?></strong>
                recevra votre candidature
                <?php if ($cvNomOriginal): ?>
                    avec votre CV (<strong><?= $cvNomOriginal ?></strong>)
                <?php endif; ?>
                et vous contactera si votre profil correspond.
            </p>
        </div>

        <div class="etapes-suivantes">
            <h4>📌 Que se passe-t-il maintenant ?</h4>
            <div class="etape-item">
                <div class="etape-num">1</div>
                <div class="etape-texte">
                    L'entreprise examine votre candidature et votre CV.
                </div>
            </div>
            <div class="etape-item">
                <div class="etape-num">2</div>
                <div class="etape-texte">
                    Si votre profil correspond, l'entreprise vous contacte
                    à <strong><?= $profil['email'] ?></strong>.
                </div>
            </div>
            <div class="etape-item">
                <div class="etape-num">3</div>
                <div class="etape-texte">
                    Suivez l'avancement depuis votre tableau de bord.
                </div>
            </div>
        </div>

        <div style="display:flex;gap:15px;margin-top:20px;flex-wrap:wrap;">
            <a href="dashboard_etudiant.php" class="btn btn-primary">
                📊 Voir mes candidatures
            </a>
            <a href="offres.php" class="btn btn-secondary">
                🔍 Voir d'autres offres
            </a>
        </div>

        <!-- ===== CAS 2 : DÉJÀ CANDIDATÉ ===== -->
        <?php elseif ($dejaCandidate): ?>

        <div class="deja-candidate">
            <span class="big-icon">📨</span>
            <h2>Vous avez déjà candidaté</h2>
            <p>
                Candidature envoyée le
                <strong>
                    <?= date('d/m/Y à H:i',
                        strtotime($dejaCandidate['date_candidature'])) ?>
                </strong>
            </p>

            <!-- CV déjà déposé -->
            <?php if (!empty($dejaCandidate['cv_fichier'])): ?>
            <div class="cv-depose" style="margin:15px auto;max-width:350px;">
                <span class="cv-icone">
                    <?php
                    $ext = pathinfo($dejaCandidate['cv_fichier'], PATHINFO_EXTENSION);
                    echo $ext === 'pdf' ? '📄' : '📝';
                    ?>
                </span>
                <div class="cv-infos">
                    <strong>
                        <?= $dejaCandidate['cv_nom_original'] ?>
                    </strong>
                    <span>CV joint à votre candidature</span>
                </div>
            </div>
            <?php else: ?>
            <p style="color:var(--gray);font-size:0.88rem;margin-top:8px;">
                ℹ️ Aucun CV joint à cette candidature.
            </p>
            <?php endif; ?>

            <!-- Statut -->
            <?php
            $statutConfig = [
                'en_attente' => ['icone' => '⏳', 'texte' => 'En attente de réponse'],
                'acceptee'   => ['icone' => '✅', 'texte' => 'Candidature acceptée !'],
                'refusee'    => ['icone' => '❌', 'texte' => 'Candidature refusée'],
            ];
            $sc = $statutConfig[$dejaCandidate['statut']]
                  ?? ['icone' => '❓', 'texte' => 'Inconnu'];
            ?>
            <div class="statut-candidature statut-<?= $dejaCandidate['statut'] ?>">
                <?= $sc['icone'] ?> <?= $sc['texte'] ?>
            </div>

            <div style="display:flex;gap:15px;justify-content:center;
                        margin-top:25px;flex-wrap:wrap;">
                <a href="dashboard_etudiant.php" class="btn btn-primary">
                    📊 Mon tableau de bord
                </a>
                <a href="offres.php" class="btn btn-secondary">
                    🔍 Autres offres
                </a>
            </div>
        </div>

        <!-- ===== CAS 3 : FORMULAIRE ===== -->
        <?php else: ?>

        <div class="form-candidature">
            <h2>✉️ Envoyer ma candidature</h2>
            <p class="sous-titre">
                Pour : <strong><?= $offre['titre'] ?></strong>
                chez <strong><?= $offre['nom_entreprise'] ?></strong>
            </p>

            <!-- Erreurs -->
            <?php if (!empty($erreurs)): ?>
            <div class="alert alert-error">
                <?php foreach ($erreurs as $err): ?>
                    <p>❌ <?= $err ?></p>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Conseils -->
            <div class="conseils-box">
                <h4>💡 Conseils pour une bonne candidature</h4>
                <ul>
                    <li>Présentez-vous et expliquez votre motivation</li>
                    <li>Mentionnez vos compétences liées à l'offre</li>
                    <li>Joignez votre CV en PDF ou Word (recommandé)</li>
                    <li>Soyez concis et professionnel</li>
                </ul>
            </div>

            <!-- FORMULAIRE -->
            <!-- enctype="multipart/form-data" obligatoire pour l'upload -->
            <form id="form-candidature"
                  method="POST"
                  action="candidatercv.php?id=<?= $idOffre ?>"
                  enctype="multipart/form-data"
                  novalidate>

                <!-- Identité (lecture seule) -->
                <div class="form-group">
                    <label>Votre identité</label>
                    <input type="text"
                           value="<?= $profil['prenom'] . ' ' . $profil['nom'] ?>"
                           readonly
                           style="background:#f8f9fa;cursor:not-allowed;
                                  color:var(--gray);">
                </div>

                <div class="form-group">
                    <label>Email de contact</label>
                    <input type="email"
                           value="<?= $profil['email'] ?>"
                           readonly
                           style="background:#f8f9fa;cursor:not-allowed;
                                  color:var(--gray);">
                </div>

                <!-- Message de motivation -->
                <div class="form-group">
                    <label for="message">
                        Message de motivation *
                        <span style="font-weight:normal;color:var(--gray);
                                     font-size:0.83rem;">
                            (30 à 1000 caractères)
                        </span>
                    </label>
                    <textarea id="message"
                              name="message"
                              rows="6"
                              placeholder="Bonjour, je suis étudiant en [formation]...

Je suis motivé par cette mission car [raisons]...

Mes compétences : [listez vos compétences]...

Disponible : [vos disponibilités]

Cordialement, <?= $profil['prenom'] ?>"
                              required
                              maxlength="1000"
                              style="resize:vertical;min-height:150px;"><?= isset($message) ? htmlspecialchars($message) : '' ?></textarea>
                    <div class="char-counter" id="char-counter">
                        <span id="char-count">0</span> / 1000 caractères
                    </div>
                    <span class="error-msg" id="error-message"></span>
                </div>

                <!-- ======================================
                     ZONE UPLOAD CV
                     ====================================== -->
                <div class="form-group">
                    <label>
                        📎 Joindre votre CV
                        <span style="font-weight:normal;color:var(--gray);
                                     font-size:0.83rem;">
                            (optionnel — PDF, DOC, DOCX — max 5 Mo)
                        </span>
                    </label>

                    <!-- Zone drag & drop -->
                    <div class="upload-zone"
                         id="upload-zone"
                         ondragover="gererDragOver(event)"
                         ondragleave="gererDragLeave(event)"
                         ondrop="gererDrop(event)">

                        <!-- Input file caché -->
                        <input type="file"
                               id="cv_fichier"
                               name="cv_fichier"
                               accept=".pdf,.doc,.docx,
                                       application/pdf,
                                       application/msword,
                                       application/vnd.openxmlformats-officedocument.wordprocessingml.document">

                        <!-- Contenu visible de la zone -->
                        <span class="upload-icone" id="upload-icone">📎</span>
                        <p class="upload-titre">
                            Glissez-déposez votre CV ici
                        </p>
                        <p class="upload-sous-titre">
                            ou cliquez pour parcourir vos fichiers
                        </p>
                        <span class="btn-parcourir">
                            📁 Choisir un fichier
                        </span>

                        <!-- Badges formats acceptés -->
                        <div class="upload-formats">
                            <span class="format-badge format-pdf">
                                📄 PDF
                            </span>
                            <span class="format-badge format-doc">
                                📝 DOC
                            </span>
                            <span class="format-badge format-docx">
                                📝 DOCX
                            </span>
                            <span style="font-size:0.78rem;color:var(--gray);
                                         padding:5px 8px;">
                                Max 5 Mo
                            </span>
                        </div>
                    </div>

                    <!-- Aperçu du fichier sélectionné -->
                    <div class="apercu-fichier" id="apercu-fichier">
                        <div class="fichier-icone" id="fichier-icone">📄</div>
                        <div class="fichier-infos">
                            <div class="fichier-nom" id="fichier-nom">
                                nom_du_fichier.pdf
                            </div>
                            <div class="fichier-meta" id="fichier-meta">
                                0 Ko
                            </div>
                            <div class="taille-barre-container">
                                <div class="taille-barre"
                                     id="taille-barre"
                                     style="width:0%;">
                                </div>
                            </div>
                        </div>
                        <button type="button"
                                class="btn-supprimer-fichier"
                                id="btn-supprimer-cv"
                                onclick="supprimerFichier()"
                                title="Supprimer le fichier">
                            🗑️
                        </button>
                    </div>

                    <span class="error-msg" id="error-cv"></span>
                </div>

                <!-- Boutons d'envoi -->
                <div style="display:flex;gap:15px;flex-wrap:wrap;margin-top:10px;">
                    <button type="submit"
                            class="btn btn-primary"
                            id="btn-envoyer"
                            style="flex:1;min-width:200px;border-radius:12px;
                                   padding:14px;">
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
    </div>

</div>
</main>

<!-- ==================== FOOTER ==================== -->
<footer class="footer-simple">
    <p>© 2025 FreelanceEtudiant — Projet SIO1 S2</p>
</footer>

<script src="script.js"></script>
<script>
/* =============================================
   JAVASCRIPT — UPLOAD CV + VALIDATION
   ============================================= */

// Taille max : 5 Mo
const TAILLE_MAX_JS = 5 * 1024 * 1024;

// Extensions autorisées
const EXTENSIONS_OK = ['pdf', 'doc', 'docx'];

/* ---- Éléments DOM ---- */
const inputFichier   = document.getElementById('cv_fichier');
const uploadZone     = document.getElementById('upload-zone');
const apercuFichier  = document.getElementById('apercu-fichier');
const fichierNom     = document.getElementById('fichier-nom');
const fichierMeta    = document.getElementById('fichier-meta');
const fichierIcone   = document.getElementById('fichier-icone');
const tailleBarre    = document.getElementById('taille-barre');
const uploadIcone    = document.getElementById('upload-icone');
const errorCv        = document.getElementById('error-cv');

/* =============================================
   ÉCOUTER LA SÉLECTION DE FICHIER
   ============================================= */
if (inputFichier) {
    inputFichier.addEventListener('change', function () {
        if (this.files && this.files[0]) {
            traiterFichier(this.files[0]);
        }
    });
}

/* =============================================
   DRAG & DROP
   ============================================= */
function gererDragOver(e) {
    e.preventDefault();
    e.stopPropagation();
    if (uploadZone) uploadZone.classList.add('drag-over');
}

function gererDragLeave(e) {
    e.preventDefault();
    e.stopPropagation();
    if (uploadZone) uploadZone.classList.remove('drag-over');
}

function gererDrop(e) {
    e.preventDefault();
    e.stopPropagation();
    if (uploadZone) uploadZone.classList.remove('drag-over');

    const fichiers = e.dataTransfer.files;
    if (fichiers && fichiers[0]) {
        // Injecter le fichier dans l'input
        const dataTransfer = new DataTransfer();
        dataTransfer.items.add(fichiers[0]);
        if (inputFichier) inputFichier.files = dataTransfer.files;
        traiterFichier(fichiers[0]);
    }
}

/* =============================================
   TRAITER ET AFFICHER L'APERÇU DU FICHIER
   ============================================= */
function traiterFichier(fichier) {
    // Effacer les erreurs précédentes
    afficherErreurCv('');

    const nomFichier  = fichier.name;
    const tailleFich  = fichier.size;
    const extension   = nomFichier.split('.').pop().toLowerCase();

    // --- Vérification extension ---
    if (!EXTENSIONS_OK.includes(extension)) {
        afficherErreurCv(
            '❌ Format non autorisé. Utilisez : PDF, DOC ou DOCX.'
        );
        supprimerFichier();
        return;
    }

    // --- Vérification taille ---
    if (tailleFich > TAILLE_MAX_JS) {
        afficherErreurCv(
            '❌ Fichier trop volumineux ('
            + formaterTaille(tailleFich) + '). Maximum : 5 Mo.'
        );
        supprimerFichier();
        return;
    }

    // --- Afficher l'aperçu ---
    afficherApercu(nomFichier, tailleFich, extension);
}

/* =============================================
   AFFICHER L'APERÇU DU FICHIER
   ============================================= */
function afficherApercu(nom, taille, extension) {

    if (!apercuFichier) return;

    // Nom du fichier
    if (fichierNom) fichierNom.textContent = nom;

    // Taille formatée
    if (fichierMeta) {
        fichierMeta.textContent = '📎 ' + formaterTaille(taille)
            + ' — ' + extension.toUpperCase();
    }

    // Icône selon le type
    if (fichierIcone) {
        if (extension === 'pdf') {
            fichierIcone.textContent = '📄';
            fichierIcone.className   = 'fichier-icone pdf';
        } else {
            fichierIcone.textContent = '📝';
            fichierIcone.className   = 'fichier-icone docx';
        }
    }

    // Barre de progression de taille (% par rapport à 5Mo)
    if (tailleBarre) {
        const pct = Math.min((taille / TAILLE_MAX_JS) * 100, 100);
        tailleBarre.style.width = pct + '%';

        tailleBarre.classList.remove('warning', 'danger');
        if (pct > 80) tailleBarre.classList.add('danger');
        else if (pct > 60) tailleBarre.classList.add('warning');
    }

    // Changer l'icône de la zone upload
    if (uploadIcone) uploadIcone.textContent = '✅';

    // Afficher la carte d'aperçu
    apercuFichier.classList.add('visible');
}

/* =============================================
   SUPPRIMER LE FICHIER SÉLECTIONNÉ
   ============================================= */
function supprimerFichier() {
    if (inputFichier) inputFichier.value = '';
    if (apercuFichier) apercuFichier.classList.remove('visible');
    if (uploadIcone) uploadIcone.textContent = '📎';
    afficherErreurCv('');
}

/* =============================================
   AFFICHER UNE ERREUR CV
   ============================================= */
function afficherErreurCv(msg) {
    if (errorCv) errorCv.textContent = msg;
}

/* =============================================
   FORMATER LA TAILLE EN Ko / Mo
   ============================================= */
function formaterTaille(octets) {
    if (octets < 1024) {
        return octets + ' o';
    } else if (octets < 1024 * 1024) {
        return (octets / 1024).toFixed(1) + ' Ko';
    } else {
        return (octets / 1024 / 1024).toFixed(2) + ' Mo';
    }
}

/* =============================================
   COMPTEUR DE CARACTÈRES DU MESSAGE
   ============================================= */
const textarea    = document.getElementById('message');
const charCount   = document.getElementById('char-count');
const charCounter = document.getElementById('char-counter');

if (textarea && charCount) {
    mettreAJourCompteur();
    textarea.addEventListener('input', mettreAJourCompteur);

    function mettreAJourCompteur() {
        const longueur = textarea.value.length;
        charCount.textContent = longueur;
        charCounter.classList.remove('ok', 'warning', 'danger');
        if (longueur < 30)       charCounter.classList.add('danger');
        else if (longueur > 900) charCounter.classList.add('warning');
        else                     charCounter.classList.add('ok');
    }
}

/* =============================================
   VALIDATION AVANT SOUMISSION
   ============================================= */
const formCandid = document.getElementById('form-candidature');
const btnEnvoyer = document.getElementById('btn-envoyer');

if (formCandid) {
    formCandid.addEventListener('submit', function (e) {
        e.preventDefault();

        const msg    = textarea ? textarea.value.trim() : '';
        const errSpan = document.getElementById('error-message');
        let   valide  = true;

        // Effacer erreurs précédentes
        if (errSpan) errSpan.textContent = '';
        if (textarea) textarea.classList.remove('error', 'valid');
        afficherErreurCv('');

        // --- Validation message ---
        if (!msg) {
            if (errSpan) errSpan.textContent =
                'Veuillez écrire un message de motivation.';
            if (textarea) textarea.classList.add('error');
            valide = false;
        } else if (msg.length < 30) {
            if (errSpan) errSpan.textContent =
                'Message trop court (' + msg.length + ' car.). Minimum 30.';
            if (textarea) textarea.classList.add('error');
            valide = false;
        } else if (msg.length > 1000) {
            if (errSpan) errSpan.textContent =
                'Message trop long (' + msg.length + ' car.). Maximum 1000.';
            if (textarea) textarea.classList.add('error');
            valide = false;
        } else {
            if (textarea) textarea.classList.add('valid');
        }

        // --- Validation CV (si fichier sélectionné) ---
        if (inputFichier && inputFichier.files[0]) {
            const fichier   = inputFichier.files[0];
            const extension = fichier.name.split('.').pop().toLowerCase();

            if (!EXTENSIONS_OK.includes(extension)) {
                afficherErreurCv(
                    '❌ Format non autorisé. Utilisez PDF, DOC ou DOCX.'
                );
                valide = false;
            } else if (fichier.size > TAILLE_MAX_JS) {
                afficherErreurCv(
                    '❌ Fichier trop volumineux. Maximum 5 Mo.'
                );
                valide = false;
            }
        }

        if (!valide) {
            // Scroll vers la première erreur
            const erreur = document.querySelector('.error, .error-msg:not(:empty)');
            if (erreur) {
                erreur.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            return;
        }

        // Désactiver le bouton pour éviter les doubles envois
        if (btnEnvoyer) {
            btnEnvoyer.disabled      = true;
            btnEnvoyer.textContent   = '⏳ Envoi en cours...';
            btnEnvoyer.style.opacity = '0.7';
        }

        // Soumettre le formulaire
        this.submit();
    });
}

/* =============================================
   MENU HAMBURGER
   ============================================= */
document.addEventListener('DOMContentLoaded', function () {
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