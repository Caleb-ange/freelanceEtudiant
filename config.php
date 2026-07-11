<?php
/**
 * Configuration de la connexion à la base de données
 * FreelanceEtudiant - Projet SIO1 S2
 */

// Paramètres de connexion
define('DB_HOST',     'localhost');
define('DB_NAME',     'freelance_etudiant');
define('DB_USER',     'root');      // À modifier selon votre config XAMPP
define('DB_PASSWORD', 'root');          // Vide par défaut sur XAMPP
define('DB_CHARSET',  'utf8');

/**
 * Connexion à la base de données via PDO
 * PDO est plus sécurisé que mysqli (anti-injection SQL)
 */
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
        DB_USER,
        DB_PASSWORD,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    // En production, ne pas afficher le message d'erreur
    die('<div style="padding:20px;background:#ffebee;color:#c62828;border-radius:8px;font-family:sans-serif;">
        <h3>⚠️ Erreur de connexion à la base de données</h3>
        <p>Vérifiez que XAMPP est démarré et que la base <strong>freelance_etudiant</strong> existe.</p>
        <small>' . $e->getMessage() . '</small>
    </div>');
}
?>