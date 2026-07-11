<?php
/**
 * =============================================
 * INSTALLATION DE LA BASE DE DONNÉES
 * FreelanceEtudiant - Projet SIO1 S2
 * Année universitaire 2025-2026
 * 
 * 👉 Comment utiliser ce fichier :
 *    1. Démarrez XAMPP (Apache + MySQL)
 *    2. Copiez ce fichier dans htdocs/freelance-etudiant/
 *    3. Ouvrez : http://localhost/freelance-etudiant/setup_database.php
 *    4. La base de données sera créée automatiquement !
 * =============================================
 */

// =============================================
// CONFIGURATION DE CONNEXION
// =============================================
$host     = 'localhost';
$user     = 'root';        // Utilisateur MySQL par défaut sur XAMPP
$password = 'root';            // Mot de passe vide par défaut sur XAMPP
$dbName   = 'freelance_etudiant';

// =============================================
// STYLES CSS POUR L'AFFICHAGE
// =============================================
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation - FreelanceEtudiant</title>
    <style>
        /* Reset et base */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f3ff, #fff5f7);
            min-height: 100vh;
            padding: 40px 20px;
            color: #2d2d2d;
        }

        .container {
            max-width: 750px;
            margin: 0 auto;
        }

        /* En-tête */
        .header {
            background: linear-gradient(135deg, #6c63ff, #ff6584);
            color: white;
            padding: 35px;
            border-radius: 16px;
            text-align: center;
            margin-bottom: 30px;
            box-shadow: 0 8px 30px rgba(108, 99, 255, 0.3);
        }

        .header h1 {
            font-size: 2rem;
            margin-bottom: 8px;
        }

        .header p {
            opacity: 0.9;
            font-size: 1.05rem;
        }

        /* Carte principale */
        .card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .card h2 {
            font-size: 1.3rem;
            margin-bottom: 20px;
            color: #6c63ff;
            padding-bottom: 12px;
            border-bottom: 2px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Lignes de log */
        .log-line {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 10px 14px;
            border-radius: 8px;
            margin-bottom: 8px;
            font-size: 0.95rem;
            line-height: 1.5;
            transition: all 0.2s ease;
        }

        .log-line:hover {
            transform: translateX(4px);
        }

        /* Types de messages */
        .log-succes {
            background: rgba(40, 167, 69, 0.08);
            border-left: 4px solid #28a745;
            color: #1a6b2a;
        }

        .log-erreur {
            background: rgba(220, 53, 69, 0.08);
            border-left: 4px solid #dc3545;
            color: #8b1a1a;
        }

        .log-info {
            background: rgba(108, 99, 255, 0.08);
            border-left: 4px solid #6c63ff;
            color: #3d3799;
        }

        .log-titre {
            background: rgba(255, 193, 7, 0.1);
            border-left: 4px solid #ffc107;
            color: #856404;
            font-weight: 700;
            font-size: 1rem;
        }

        .log-donnees {
            background: rgba(23, 162, 184, 0.08);
            border-left: 4px solid #17a2b8;
            color: #0c5460;
        }

        /* Icône dans les logs */
        .log-icone {
            font-size: 1.1rem;
            flex-shrink: 0;
            margin-top: 1px;
        }

        /* Résumé final */
        .resume {
            background: linear-gradient(135deg, #6c63ff, #5a52d5);
            color: white;
            border-radius: 16px;
            padding: 30px;
            margin-top: 20px;
            text-align: center;
            box-shadow: 0 8px 25px rgba(108, 99, 255, 0.4);
        }

        .resume h2 {
            font-size: 1.8rem;
            margin-bottom: 15px;
        }

        .resume p {
            opacity: 0.9;
            margin-bottom: 8px;
            font-size: 1rem;
        }

        /* Compteurs dans le résumé */
        .stats-resume {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin: 20px 0;
            flex-wrap: wrap;
        }

        .stat-resume-item {
            background: rgba(255, 255, 255, 0.15);
            padding: 15px 25px;
            border-radius: 12px;
            text-align: center;
        }

        .stat-resume-item .chiffre {
            font-size: 2rem;
            font-weight: 800;
            display: block;
        }

        .stat-resume-item .label {
            font-size: 0.85rem;
            opacity: 0.85;
        }

        /* Boutons */
        .boutons {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 25px;
        }

        .btn {
            display: inline-block;
            padding: 14px 30px;
            border-radius: 30px;
            font-weight: 700;
            font-size: 1rem;
            text-decoration: none;
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
        }

        .btn-blanc {
            background: white;
            color: #6c63ff;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }

        .btn-blanc:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }

        .btn-transparent {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            border: 2px solid rgba(255, 255, 255, 0.4);
        }

        .btn-transparent:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-3px);
        }

        /* Tableau des comptes de démo */
        .table-demo {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .table-demo th {
            background: #f8f9fa;
            padding: 10px 15px;
            text-align: left;
            font-weight: 700;
            border-bottom: 2px solid #e0e0e0;
            color: #6c63ff;
            font-size: 0.9rem;
        }

        .table-demo td {
            padding: 10px 15px;
            border-bottom: 1px solid #f0f0f0;
            font-size: 0.9rem;
        }

        .table-demo tr:hover td {
            background: rgba(108, 99, 255, 0.04);
        }

        /* Badge type de compte */
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .badge-etudiant {
            background: rgba(108, 99, 255, 0.15);
            color: #6c63ff;
        }

        .badge-entreprise {
            background: rgba(255, 101, 132, 0.15);
            color: #ff6584;
        }

        /* Barre de progression */
        .progress-bar-container {
            background: #f0f0f0;
            border-radius: 10px;
            height: 8px;
            margin: 15px 0;
            overflow: hidden;
        }

        .progress-bar {
            height: 100%;
            border-radius: 10px;
            background: linear-gradient(90deg, #6c63ff, #ff6584);
            transition: width 0.5s ease;
        }

        /* Erreur fatale */
        .erreur-fatale {
            background: rgba(220, 53, 69, 0.1);
            border: 2px solid #dc3545;
            border-radius: 12px;
            padding: 25px;
            color: #721c24;
            text-align: center;
        }

        .erreur-fatale h3 {
            font-size: 1.3rem;
            margin-bottom: 10px;
        }

        /* Code inline */
        code {
            background: #f8f9fa;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            color: #6c63ff;
        }

        /* Animation de fondu */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .log-line {
            animation: fadeIn 0.3s ease forwards;
        }
    </style>
</head>
<body>
<div class="container">

    <!-- EN-TÊTE -->
    <div class="header">
        <h1>🎓 FreelanceEtudiant</h1>
        <p>Installation automatique de la base de données</p>
        <p style="font-size:0.85rem;margin-top:8px;opacity:0.75;">
            Projet SIO1 S2 — Année universitaire 2025-2026
        </p>
    </div>

    <!-- JOURNAL D'INSTALLATION -->
    <div class="card">
        <h2>📋 Journal d'installation</h2>

<?php
// =============================================
// COMPTEURS POUR LE RÉSUMÉ FINAL
// =============================================
$compteurSucces  = 0;
$compteurErreurs = 0;
$compteurInserts = 0;
$erreurFatale    = false;

// =============================================
// FONCTION : Afficher une ligne de log
// =============================================
/**
 * Affiche une ligne dans le journal d'installation
 * 
 * @param string $type    - 'succes' | 'erreur' | 'info' | 'titre' | 'donnees'
 * @param string $message - Le message à afficher
 * @param string $icone   - Emoji à afficher
 */
function afficherLog($type, $message, $icone = 'ℹ️') {
    echo '<div class="log-line log-' . $type . '">';
    echo '  <span class="log-icone">' . $icone . '</span>';
    echo '  <span>' . $message . '</span>';
    echo '</div>';
    // Forcer l'affichage immédiat (flush)
    if (ob_get_level() > 0) ob_flush();
    flush();
}

// =============================================
// ÉTAPE 1 : CONNEXION À MYSQL (sans BDD)
// =============================================
afficherLog('titre', '═══ ÉTAPE 1 : Connexion au serveur MySQL ═══', '🔌');

try {
    // Connexion sans spécifier de base de données
    $pdoServeur = new PDO(
        'mysql:host=' . $host . ';charset=utf8',
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    afficherLog('succes', 'Connexion au serveur MySQL réussie !', '✅');
    $compteurSucces++;

    // Afficher la version MySQL
    $version = $pdoServeur->query('SELECT VERSION() as v')->fetch();
    afficherLog('info', 'Version MySQL : <strong>' . $version['v'] . '</strong>', 'ℹ️');

} catch (PDOException $e) {
    afficherLog('erreur', 'Impossible de se connecter à MySQL : ' . $e->getMessage(), '❌');
    afficherLog('erreur', 'Vérifiez que XAMPP est démarré et que MySQL fonctionne.', '⚠️');
    $erreurFatale    = true;
    $compteurErreurs++;
}

// =============================================
// ÉTAPE 2 : CRÉATION DE LA BASE DE DONNÉES
// =============================================
if (!$erreurFatale) {

    afficherLog('titre', '═══ ÉTAPE 2 : Création de la base de données ═══', '🗄️');

    try {
        $pdoServeur->exec(
            "CREATE DATABASE IF NOT EXISTS `$dbName`
             CHARACTER SET utf8
             COLLATE utf8_general_ci"
        );
        afficherLog('succes', 'Base de données <strong>' . $dbName . '</strong> créée ou déjà existante.', '✅');
        $compteurSucces++;

    } catch (PDOException $e) {
        afficherLog('erreur', 'Erreur création BDD : ' . $e->getMessage(), '❌');
        $compteurErreurs++;
        $erreurFatale = true;
    }
}

// =============================================
// ÉTAPE 3 : CONNEXION À LA BASE DE DONNÉES
// =============================================
if (!$erreurFatale) {

    afficherLog('titre', '═══ ÉTAPE 3 : Connexion à la base de données ═══', '🔗');

    try {
        $pdo = new PDO(
            'mysql:host=' . $host . ';dbname=' . $dbName . ';charset=utf8',
            $user,
            $password,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );

        afficherLog('succes', 'Connexion à <strong>' . $dbName . '</strong> réussie !', '✅');
        $compteurSucces++;

    } catch (PDOException $e) {
        afficherLog('erreur', 'Erreur connexion BDD : ' . $e->getMessage(), '❌');
        $compteurErreurs++;
        $erreurFatale = true;
    }
}

// =============================================
// ÉTAPE 4 : SUPPRESSION DES TABLES EXISTANTES
// (pour repartir de zéro à chaque installation)
// =============================================
if (!$erreurFatale) {

    afficherLog('titre', '═══ ÉTAPE 4 : Suppression des anciennes tables ═══', '🗑️');

    // Désactiver les vérifications de clés étrangères temporairement
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    afficherLog('info', 'Vérifications de clés étrangères désactivées temporairement.', 'ℹ️');

    // Tables à supprimer (dans l'ordre inverse des dépendances)
    $tablesASupprimer = [
        'candidatures',
        'offres',
        'etudiants',
        'entreprises',
        'utilisateurs',
    ];

    foreach ($tablesASupprimer as $table) {
        try {
            $pdo->exec("DROP TABLE IF EXISTS `$table`");
            afficherLog('info', 'Table <strong>' . $table . '</strong> supprimée.', '🗑️');
        } catch (PDOException $e) {
            afficherLog('erreur', 'Erreur suppression table ' . $table . ' : ' . $e->getMessage(), '❌');
            $compteurErreurs++;
        }
    }

    // Réactiver les vérifications de clés étrangères
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    afficherLog('info', 'Vérifications de clés étrangères réactivées.', 'ℹ️');
}

// =============================================
// ÉTAPE 5 : CRÉATION DES TABLES
// =============================================
if (!$erreurFatale) {

    afficherLog('titre', '═══ ÉTAPE 5 : Création des tables ═══', '🏗️');

    // -----------------------------------------
    // TABLE 1 : utilisateurs
    // -----------------------------------------
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS utilisateurs (
                id               INT          AUTO_INCREMENT PRIMARY KEY,
                prenom           VARCHAR(50)  NOT NULL,
                nom              VARCHAR(50)  NOT NULL,
                email            VARCHAR(100) NOT NULL UNIQUE,
                mot_de_passe     VARCHAR(255) NOT NULL,
                telephone        VARCHAR(20)  DEFAULT NULL,
                type_compte      ENUM('etudiant', 'entreprise', 'admin') NOT NULL DEFAULT 'etudiant',
                date_inscription DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8
        ");
        afficherLog('succes', 'Table <strong>utilisateurs</strong> créée avec succès.', '✅');
        $compteurSucces++;

    } catch (PDOException $e) {
        afficherLog('erreur', 'Erreur table utilisateurs : ' . $e->getMessage(), '❌');
        $compteurErreurs++;
    }

    // -----------------------------------------
    // TABLE 2 : etudiants
    // -----------------------------------------
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS etudiants (
                id              INT          AUTO_INCREMENT PRIMARY KEY,
                id_utilisateur  INT          NOT NULL UNIQUE,
                ecole           VARCHAR(100) DEFAULT NULL,
                niveau_etudes   VARCHAR(20)  DEFAULT NULL,
                competences     TEXT         DEFAULT NULL,
                disponibilite   VARCHAR(50)  DEFAULT NULL,
                FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id)
                    ON DELETE CASCADE
                    ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8
        ");
        afficherLog('succes', 'Table <strong>etudiants</strong> créée avec succès.', '✅');
        $compteurSucces++;

    } catch (PDOException $e) {
        afficherLog('erreur', 'Erreur table etudiants : ' . $e->getMessage(), '❌');
        $compteurErreurs++;
    }

    // -----------------------------------------
    // TABLE 3 : entreprises
    // -----------------------------------------
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS entreprises (
                id              INT           AUTO_INCREMENT PRIMARY KEY,
                id_utilisateur  INT           NOT NULL UNIQUE,
                nom_entreprise  VARCHAR(100)  NOT NULL,
                secteur         VARCHAR(50)   DEFAULT NULL,
                adresse         VARCHAR(255)  DEFAULT NULL,
                site_web        VARCHAR(200)  DEFAULT NULL,
                description     TEXT          DEFAULT NULL,
                FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id)
                    ON DELETE CASCADE
                    ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8
        ");
        afficherLog('succes', 'Table <strong>entreprises</strong> créée avec succès.', '✅');
        $compteurSucces++;

    } catch (PDOException $e) {
        afficherLog('erreur', 'Erreur table entreprises : ' . $e->getMessage(), '❌');
        $compteurErreurs++;
    }

    // -----------------------------------------
    // TABLE 4 : offres
    // -----------------------------------------
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS offres (
                id                   INT          AUTO_INCREMENT PRIMARY KEY,
                id_entreprise        INT          NOT NULL,
                titre                VARCHAR(150) NOT NULL,
                description          TEXT         NOT NULL,
                categorie            VARCHAR(50)  NOT NULL,
                budget               DECIMAL(8,2) NOT NULL DEFAULT 0.00,
                duree                VARCHAR(50)  DEFAULT NULL,
                competences_requises TEXT         DEFAULT NULL,
                statut               ENUM('active', 'fermee') NOT NULL DEFAULT 'active',
                date_publication     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (id_entreprise) REFERENCES utilisateurs(id)
                    ON DELETE CASCADE
                    ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8
        ");
        afficherLog('succes', 'Table <strong>offres</strong> créée avec succès.', '✅');
        $compteurSucces++;

    } catch (PDOException $e) {
        afficherLog('erreur', 'Erreur table offres : ' . $e->getMessage(), '❌');
        $compteurErreurs++;
    }

    // -----------------------------------------
    // TABLE 5 : candidatures
    // -----------------------------------------
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS candidatures (
                id               INT  AUTO_INCREMENT PRIMARY KEY,
                id_etudiant      INT  NOT NULL,
                id_offre         INT  NOT NULL,
                message          TEXT DEFAULT NULL,
                statut           ENUM('en_attente', 'acceptee', 'refusee')
                                 NOT NULL DEFAULT 'en_attente',
                cv_fichier       VARCHAR(255) DEFAULT NULL,
                cv_nom_original  VARCHAR(255) DEFAULT NULL,
                cv_taille        INT DEFAULT NULL,
                cv_type          VARCHAR(100) DEFAULT NULL,
                date_candidature DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY unique_candidature (id_etudiant, id_offre),
                FOREIGN KEY (id_etudiant) REFERENCES utilisateurs(id)
                    ON DELETE CASCADE
                    ON UPDATE CASCADE,
                FOREIGN KEY (id_offre) REFERENCES offres(id)
                    ON DELETE CASCADE
                    ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8
        ");
        afficherLog('succes', 'Table <strong>candidatures</strong> créée avec succès.', '✅');
        $compteurSucces++;

        // Mise à jour si la table existait déjà sans les colonnes CV
        $colonnesCV = [
            'cv_fichier'      => 'ALTER TABLE candidatures ADD cv_fichier VARCHAR(255) DEFAULT NULL',
            'cv_nom_original' => 'ALTER TABLE candidatures ADD cv_nom_original VARCHAR(255) DEFAULT NULL',
            'cv_taille'       => 'ALTER TABLE candidatures ADD cv_taille INT DEFAULT NULL',
            'cv_type'         => 'ALTER TABLE candidatures ADD cv_type VARCHAR(100) DEFAULT NULL',
        ];
        foreach ($colonnesCV as $colonne => $requeteAlter) {
            $existe = $pdo->query("SHOW COLUMNS FROM candidatures LIKE '" . $colonne . "'")->fetch();
            if (!$existe) {
                $pdo->exec($requeteAlter);
                afficherLog('succes', 'Colonne <strong>' . $colonne . '</strong> ajoutée à candidatures.', '✅');
            }
        }

        // Mise à jour si la table utilisateurs existait déjà sans le rôle admin
        $pdo->exec("ALTER TABLE utilisateurs MODIFY type_compte ENUM('etudiant', 'entreprise', 'admin') NOT NULL DEFAULT 'etudiant'");

    } catch (PDOException $e) {
        afficherLog('erreur', 'Erreur table candidatures : ' . $e->getMessage(), '❌');
        $compteurErreurs++;
    }

    // Vérifier les tables créées
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    afficherLog('info', count($tables) . ' table(s) présente(s) dans la base : <strong>'
                . implode(', ', $tables) . '</strong>', '📊');
}

// =============================================
// ÉTAPE 6 : INSERTION DES DONNÉES DE TEST
// =============================================
if (!$erreurFatale) {

    afficherLog('titre', '═══ ÉTAPE 6 : Insertion des données de test ═══', '📦');

    // -----------------------------------------
    // Données : Utilisateurs
    // Mot de passe : "test123"
    // -----------------------------------------
    afficherLog('info', 'Insertion des utilisateurs...', '👤');

    // Le hash correspond au mot de passe "test123"
    $hashTest = password_hash('test123', PASSWORD_DEFAULT);

    $utilisateurs = [
        [
            'prenom'      => 'Alice',
            'nom'         => 'Martin',
            'email'       => 'etudiant@test.fr',
            'telephone'   => '0612345678',
            'type_compte' => 'etudiant',
        ],
        [
            'prenom'      => 'Bob',
            'nom'         => 'Dupont',
            'email'       => 'etudiant2@test.fr',
            'telephone'   => '0623456789',
            'type_compte' => 'etudiant',
        ],
        [
            'prenom'      => 'Sophie',
            'nom'         => 'Leclerc',
            'email'       => 'etudiant3@test.fr',
            'telephone'   => '0634567890',
            'type_compte' => 'etudiant',
        ],
        [
            'prenom'      => 'Marc',
            'nom'         => 'Dubois',
            'email'       => 'entreprise@test.fr',
            'telephone'   => '0145678901',
            'type_compte' => 'entreprise',
        ],
        [
            'prenom'      => 'Julie',
            'nom'         => 'Bernard',
            'email'       => 'entreprise2@test.fr',
            'telephone'   => '0156789012',
            'type_compte' => 'entreprise',
        ],
        [
            'prenom'      => 'Admin',
            'nom'         => 'Principal',
            'email'       => 'admin@test.fr',
            'telephone'   => '0100000000',
            'type_compte' => 'admin',
        ],
    ];

    $stmtUser = $pdo->prepare("
        INSERT INTO utilisateurs 
            (prenom, nom, email, mot_de_passe, telephone, type_compte)
        VALUES 
            (:prenom, :nom, :email, :mdp, :tel, :type)
    ");

    foreach ($utilisateurs as $u) {
        try {
            $stmtUser->execute([
                ':prenom' => $u['prenom'],
                ':nom'    => $u['nom'],
                ':email'  => $u['email'],
                ':mdp'    => $hashTest,
                ':tel'    => $u['telephone'],
                ':type'   => $u['type_compte'],
            ]);
            afficherLog(
                'donnees',
                'Utilisateur ajouté : <strong>' . $u['prenom'] . ' ' . $u['nom'] . '</strong>
                 (' . $u['email'] . ') — ' . ucfirst($u['type_compte']),
                '➕'
            );
            $compteurInserts++;

        } catch (PDOException $e) {
            afficherLog('erreur', 'Erreur utilisateur ' . $u['email'] . ' : ' . $e->getMessage(), '❌');
            $compteurErreurs++;
        }
    }

    // -----------------------------------------
    // Données : Profils étudiants
    // -----------------------------------------
    afficherLog('info', 'Insertion des profils étudiants...', '🎓');

    $etudiants = [
        [
            'id_utilisateur' => 1,
            'ecole'          => 'IUT Nancy',
            'niveau_etudes'  => 'bac+2',
            'competences'    => 'HTML, CSS, JavaScript, PHP',
            'disponibilite'  => 'week-end',
        ],
        [
            'id_utilisateur' => 2,
            'ecole'          => 'Université Paris',
            'niveau_etudes'  => 'bac+3',
            'competences'    => 'Python, Design, Photoshop',
            'disponibilite'  => 'soir',
        ],
        [
            'id_utilisateur' => 3,
            'ecole'          => 'Lycée Technique Lyon',
            'niveau_etudes'  => 'bac',
            'competences'    => 'Rédaction, WordPress, SEO',
            'disponibilite'  => 'vacances',
        ],
    ];

    $stmtEtud = $pdo->prepare("
        INSERT INTO etudiants 
            (id_utilisateur, ecole, niveau_etudes, competences, disponibilite)
        VALUES 
            (:id, :ecole, :niveau, :comp, :dispo)
    ");

    foreach ($etudiants as $e) {
        try {
            $stmtEtud->execute([
                ':id'     => $e['id_utilisateur'],
                ':ecole'  => $e['ecole'],
                ':niveau' => $e['niveau_etudes'],
                ':comp'   => $e['competences'],
                ':dispo'  => $e['disponibilite'],
            ]);
            afficherLog(
                'donnees',
                'Profil étudiant ajouté : <strong>' . $e['ecole'] . '</strong>
                 — Niveau : ' . strtoupper($e['niveau_etudes']),
                '➕'
            );
            $compteurInserts++;

        } catch (PDOException $e2) {
            afficherLog('erreur', 'Erreur profil étudiant : ' . $e2->getMessage(), '❌');
            $compteurErreurs++;
        }
    }

    // -----------------------------------------
    // Données : Profils entreprises
    // -----------------------------------------
    afficherLog('info', 'Insertion des profils entreprises...', '🏢');

    $entreprises = [
        [
            'id_utilisateur' => 4,
            'nom_entreprise' => 'Boulangerie Martin',
            'secteur'        => 'artisanat',
            'description'    => 'Boulangerie artisanale depuis 1985',
            'site_web'       => 'https://boulangerie-martin.fr',
        ],
        [
            'id_utilisateur' => 5,
            'nom_entreprise' => 'StartupTech',
            'secteur'        => 'informatique',
            'description'    => 'Startup spécialisée en solutions numériques',
            'site_web'       => 'https://startuptech.fr',
        ],
    ];

    $stmtEnt = $pdo->prepare("
        INSERT INTO entreprises 
            (id_utilisateur, nom_entreprise, secteur, description, site_web)
        VALUES 
            (:id, :nom, :secteur, :desc, :site)
    ");

    foreach ($entreprises as $ent) {
        try {
            $stmtEnt->execute([
                ':id'      => $ent['id_utilisateur'],
                ':nom'     => $ent['nom_entreprise'],
                ':secteur' => $ent['secteur'],
                ':desc'    => $ent['description'],
                ':site'    => $ent['site_web'],
            ]);
            afficherLog(
                'donnees',
                'Profil entreprise ajouté : <strong>' . $ent['nom_entreprise'] . '</strong>
                 — Secteur : ' . ucfirst($ent['secteur']),
                '➕'
            );
            $compteurInserts++;

        } catch (PDOException $e) {
            afficherLog('erreur', 'Erreur profil entreprise : ' . $e->getMessage(), '❌');
            $compteurErreurs++;
        }
    }

    // -----------------------------------------
    // Données : Offres de missions
    // -----------------------------------------
    afficherLog('info', 'Insertion des offres de missions...', '💼');

    $offres = [
        [
            'id_entreprise'        => 4,
            'titre'                => 'Création d\'un site vitrine',
            'description'          => 'Nous souhaitons créer un site vitrine simple pour présenter
                                       notre boulangerie artisanale. Le site doit être moderne,
                                       responsive et présenter nos produits et horaires.',
            'categorie'            => 'web',
            'budget'               => 150.00,
            'duree'                => '2 semaines',
            'competences_requises' => 'HTML, CSS, JavaScript',
            'statut'               => 'active',
        ],
        [
            'id_entreprise'        => 4,
            'titre'                => 'Gestion des réseaux sociaux',
            'description'          => 'Animation de notre page Facebook et Instagram avec création
                                       de contenu visuel et rédaction de publications hebdomadaires.',
            'categorie'            => 'marketing',
            'budget'               => 80.00,
            'duree'                => '1 mois',
            'competences_requises' => 'Réseaux sociaux, Canva, Rédaction',
            'statut'               => 'active',
        ],
        [
            'id_entreprise'        => 5,
            'titre'                => 'Logo et identité visuelle',
            'description'          => 'Création d\'un logo professionnel et d\'une charte graphique
                                       complète pour notre startup. Esprit moderne et tech.',
            'categorie'            => 'design',
            'budget'               => 250.00,
            'duree'                => '1 semaine',
            'competences_requises' => 'Illustrator, Photoshop, Design UI',
            'statut'               => 'active',
        ],
        [
            'id_entreprise'        => 5,
            'titre'                => 'Développement application web',
            'description'          => 'Développement d\'une application web de gestion de clients
                                       en PHP/MySQL. CRUD complet avec authentification.',
            'categorie'            => 'web',
            'budget'               => 400.00,
            'duree'                => '2-3 mois',
            'competences_requises' => 'PHP, MySQL, HTML, CSS, JavaScript',
            'statut'               => 'active',
        ],
        [
            'id_entreprise'        => 5,
            'titre'                => 'Rédaction articles de blog',
            'description'          => 'Rédaction de 10 articles de blog optimisés SEO dans le
                                       domaine de la technologie et de l\'innovation.',
            'categorie'            => 'redaction',
            'budget'               => 100.00,
            'duree'                => '1 mois',
            'competences_requises' => 'Rédaction, SEO, WordPress',
            'statut'               => 'active',
        ],
    ];

    $stmtOffre = $pdo->prepare("
        INSERT INTO offres 
            (id_entreprise, titre, description, categorie,
             budget, duree, competences_requises, statut)
        VALUES 
            (:id_ent, :titre, :desc, :cat, :budget, :duree, :comp, :statut)
    ");

    foreach ($offres as $offre) {
        try {
            $stmtOffre->execute([
                ':id_ent' => $offre['id_entreprise'],
                ':titre'  => $offre['titre'],
                ':desc'   => $offre['description'],
                ':cat'    => $offre['categorie'],
                ':budget' => $offre['budget'],
                ':duree'  => $offre['duree'],
                ':comp'   => $offre['competences_requises'],
                ':statut' => $offre['statut'],
            ]);
            afficherLog(
                'donnees',
                'Offre ajoutée : <strong>' . $offre['titre'] . '</strong>
                 — Budget : ' . $offre['budget'] . '€
                 — Durée : ' . $offre['duree'],
                '➕'
            );
            $compteurInserts++;

        } catch (PDOException $e) {
            afficherLog('erreur', 'Erreur offre : ' . $e->getMessage(), '❌');
            $compteurErreurs++;
        }
    }

    // -----------------------------------------
    // Données : Candidatures
    // -----------------------------------------
    afficherLog('info', 'Insertion des candidatures...', '📨');

    $candidatures = [
        [
            'id_etudiant' => 1,
            'id_offre'    => 1,
            'message'     => 'Bonjour, je suis très intéressé par cette mission.
                              J\'ai déjà réalisé plusieurs sites vitrine en HTML/CSS.',
            'statut'      => 'en_attente',
        ],
        [
            'id_etudiant' => 1,
            'id_offre'    => 4,
            'message'     => 'Je maîtrise PHP et MySQL. Ce projet correspond
                              parfaitement à mes compétences.',
            'statut'      => 'acceptee',
        ],
        [
            'id_etudiant' => 2,
            'id_offre'    => 3,
            'message'     => 'Étudiant en design, je peux créer un logo moderne
                              et professionnel.',
            'statut'      => 'en_attente',
        ],
        [
            'id_etudiant' => 3,
            'id_offre'    => 5,
            'message'     => 'Rédactrice passionnée, j\'ai de l\'expérience
                              en SEO et WordPress.',
            'statut'      => 'acceptee',
        ],
    ];

    $stmtCandid = $pdo->prepare("
        INSERT INTO candidatures 
            (id_etudiant, id_offre, message, statut)
        VALUES 
            (:id_etud, :id_offre, :msg, :statut)
    ");

    foreach ($candidatures as $candid) {
        try {
            $stmtCandid->execute([
                ':id_etud'  => $candid['id_etudiant'],
                ':id_offre' => $candid['id_offre'],
                ':msg'      => $candid['message'],
                ':statut'   => $candid['statut'],
            ]);
            afficherLog(
                'donnees',
                'Candidature ajoutée : Étudiant #' . $candid['id_etudiant'] .
                ' → Offre #' . $candid['id_offre'] .
                ' — Statut : <strong>' . $candid['statut'] . '</strong>',
                '➕'
            );
            $compteurInserts++;

        } catch (PDOException $e) {
            afficherLog('erreur', 'Erreur candidature : ' . $e->getMessage(), '❌');
            $compteurErreurs++;
        }
    }
}

// =============================================
// ÉTAPE 7 : VÉRIFICATION FINALE
// =============================================
if (!$erreurFatale) {

    afficherLog('titre', '═══ ÉTAPE 7 : Vérification finale ═══', '🔍');

    // Compter les enregistrements dans chaque table
    $tablesVerif = [
        'utilisateurs' => '👤',
        'etudiants'    => '🎓',
        'entreprises'  => '🏢',
        'offres'       => '💼',
        'candidatures' => '📨',
    ];

    foreach ($tablesVerif as $table => $icone) {
        try {
            $count = $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
            afficherLog(
                'succes',
                'Table <strong>' . $table . '</strong> : ' . $count . ' enregistrement(s)',
                $icone
            );
        } catch (PDOException $e) {
            afficherLog('erreur', 'Erreur vérification ' . $table . ' : ' . $e->getMessage(), '❌');
        }
    }
}

?>
    </div><!-- fin .card -->

<?php
// =============================================
// RÉSUMÉ FINAL
// =============================================
if ($erreurFatale): ?>

    <!-- CAS D'ERREUR FATALE -->
    <div class="card">
        <div class="erreur-fatale">
            <h3>❌ Installation échouée</h3>
            <p>Une erreur critique s'est produite. Vérifiez que :</p>
            <ul style="margin:15px 0;padding-left:25px;text-align:left;">
                <li>XAMPP est bien démarré (Apache + MySQL)</li>
                <li>Le service MySQL est actif</li>
                <li>Les paramètres de connexion sont corrects</li>
            </ul>
            <p>Identifiants par défaut XAMPP :
                Utilisateur : <code>root</code> | Mot de passe : <code>(vide)</code>
            </p>
        </div>
    </div>

<?php else: ?>

    <!-- CAS DE SUCCÈS -->
    <div class="resume">
        <h2>🎉 Installation terminée !</h2>
        <p>La base de données a été créée et remplie avec succès.</p>

        <!-- Statistiques de l'installation -->
        <div class="stats-resume">
            <div class="stat-resume-item">
                <span class="chiffre"><?= $compteurSucces ?></span>
                <span class="label">Succès</span>
            </div>
            <div class="stat-resume-item">
                <span class="chiffre"><?= $compteurInserts ?></span>
                <span class="label">Données insérées</span>
            </div>
            <div class="stat-resume-item">
                <span class="chiffre"><?= $compteurErreurs ?></span>
                <span class="label">Erreurs</span>
            </div>
        </div>

        <!-- Boutons de navigation -->
        <div class="boutons">
            <a href="index.html" class="btn btn-blanc">
                🏠 Aller à l'accueil
            </a>
            <a href="offres.php" class="btn btn-transparent">
                💼 Voir les offres
            </a>
            <a href="connexion.html" class="btn btn-transparent">
                🔑 Se connecter
            </a>
        </div>
    </div>

    <!-- TABLEAU DES COMPTES DE DÉMO -->
    <div class="card">
        <h2>🔑 Comptes de démonstration</h2>
        <p style="color:#6c757d;margin-bottom:15px;font-size:0.95rem;">
            Tous les comptes ont le même mot de passe : <code>test123</code>
        </p>
        <table class="table-demo">
            <thead>
                <tr>
                    <th>Prénom Nom</th>
                    <th>Email</th>
                    <th>Mot de passe</th>
                    <th>Type</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Alice Martin</td>
                    <td><code>etudiant@test.fr</code></td>
                    <td><code>test123</code></td>
                    <td><span class="badge badge-etudiant">🎓 Étudiant</span></td>
                </tr>
                <tr>
                    <td>Bob Dupont</td>
                    <td><code>etudiant2@test.fr</code></td>
                    <td><code>test123</code></td>
                    <td><span class="badge badge-etudiant">🎓 Étudiant</span></td>
                </tr>
                <tr>
                    <td>Sophie Leclerc</td>
                    <td><code>etudiant3@test.fr</code></td>
                    <td><code>test123</code></td>
                    <td><span class="badge badge-etudiant">🎓 Étudiant</span></td>
                </tr>
                <tr>
                    <td>Marc Dubois</td>
                    <td><code>entreprise@test.fr</code></td>
                    <td><code>test123</code></td>
                    <td><span class="badge badge-entreprise">🏢 Entreprise</span></td>
                </tr>
                <tr>
                    <td>Julie Bernard</td>
                    <td><code>entreprise2@test.fr</code></td>
                    <td><code>test123</code></td>
                    <td><span class="badge badge-entreprise">🏢 Entreprise</span></td>
                </tr>
            </tbody>
        </table>

        <!-- Avertissement sécurité -->
        <div style="margin-top:20px;padding:15px;background:rgba(255,193,7,0.1);
                    border-left:4px solid #ffc107;border-radius:8px;">
            <strong>⚠️ Important :</strong>
            Supprimez ce fichier <code>setup_database.php</code> avant
            de mettre votre site en ligne pour éviter toute réinitialisation accidentelle.
        </div>
    </div>

<?php endif; ?>

</div><!-- fin .container -->
</body>
</html>