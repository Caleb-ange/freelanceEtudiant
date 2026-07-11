MODIFICATIONS EFFECTUÉES

1) Gestion CV corrigée
- Le bouton "Candidater" dans offres.php envoie maintenant vers candidatercv.php.
- Le formulaire de candidatercv.php envoie maintenant vers candidatercv.php et contient enctype="multipart/form-data".
- Les colonnes CV sont ajoutées dans setup_database.php : cv_fichier, cv_nom_original, cv_taille, cv_type.
- mes_candidatures_entreprise.php récupère maintenant les colonnes CV pour afficher le lien de téléchargement.
- Le dossier uploads/cv est déjà créé dans le projet.

2) Partie administrateur ajoutée
- admin.php : tableau de bord avec statistiques.
- admin_utilisateurs.php : liste et suppression des utilisateurs.
- admin_offres.php : liste et suppression des offres.
- admin_actions.php : actions de suppression sécurisées.
- connexion.php redirige maintenant les admins vers admin.php.
- setup_database.php accepte le rôle admin et crée un compte admin de test.

COMPTES DE TEST
- admin@test.fr / test123
- etudiant@test.fr / test123
- entreprise@test.fr / test123

INSTALLATION
1. Copier le dossier dans htdocs.
2. Démarrer Apache + MySQL.
3. Ouvrir http://localhost/freelance_etudiant_modifie/setup_database.php
4. Se connecter avec admin@test.fr / test123

Si la base existe déjà, importer aussi mise_a_jour_admin_cv.sql dans phpMyAdmin.
