/* =============================================
   FREELANCE ETUDIANT - JAVASCRIPT
   Auteur: Groupe SIO1 S2
   ============================================= */

/* =============================================
   1. MENU HAMBURGER (navigation mobile)
   ============================================= */
document.addEventListener('DOMContentLoaded', function () {

    const hamburger = document.getElementById('hamburger');
    const navLinks  = document.querySelector('.nav-links');

    if (hamburger && navLinks) {
        hamburger.addEventListener('click', function () {
            navLinks.classList.toggle('open');
            // Animation des barres du hamburger
            this.classList.toggle('active');
        });

        // Fermer le menu si on clique ailleurs
        document.addEventListener('click', function (e) {
            if (!hamburger.contains(e.target) && !navLinks.contains(e.target)) {
                navLinks.classList.remove('open');
                hamburger.classList.remove('active');
            }
        });
    }

    /* =============================================
       2. SÉLECTION DU TYPE DE COMPTE (inscription)
       ============================================= */
    // Lire le paramètre URL ?type=etudiant ou ?type=entreprise
    const urlParams   = new URLSearchParams(window.location.search);
    const typeFromUrl = urlParams.get('type');

    if (typeFromUrl === 'entreprise') {
        selectType('entreprise');
    }

    /* =============================================
       3. VALIDATION DU FORMULAIRE D'INSCRIPTION
       ============================================= */
    const formInscription = document.getElementById('form-inscription');
    if (formInscription) {
        formInscription.addEventListener('submit', function (e) {
            e.preventDefault();  // On empêche l'envoi par défaut
            if (validerFormulaireInscription()) {
                this.submit(); // Si tout est OK, on envoie
            }
        });

        // Validation en temps réel
        document.getElementById('prenom')?.addEventListener('blur', validerPrenom);
        document.getElementById('nom')?.addEventListener('blur', validerNom);
        document.getElementById('email')?.addEventListener('blur', validerEmail);
        document.getElementById('mot_de_passe')?.addEventListener('input', validerMotDePasse);
        document.getElementById('confirmation')?.addEventListener('blur', validerConfirmation);
        document.getElementById('telephone')?.addEventListener('blur', validerTelephone);
    }

    /* =============================================
       4. VALIDATION DU FORMULAIRE DE CONNEXION
       ============================================= */
    const formConnexion = document.getElementById('form-connexion');
    if (formConnexion) {
        formConnexion.addEventListener('submit', function (e) {
            e.preventDefault();
            if (validerFormulaireConnexion()) {
                this.submit();
            }
        });
    }

    /* =============================================
       5. FILTRE DES OFFRES (recherche en direct)
       ============================================= */
    const searchInput = document.getElementById('search-input');
    if (searchInput) {
        searchInput.addEventListener('keyup', filtrerOffres);
    }

    /* =============================================
       6. FERMETURE AUTOMATIQUE DES ALERTES
       ============================================= */
    const alertes = document.querySelectorAll('.alert');
    alertes.forEach(function (alerte) {
        setTimeout(function () {
            alerte.style.opacity = '0';
            alerte.style.transition = 'opacity 0.5s ease';
            setTimeout(function () {
                alerte.style.display = 'none';
            }, 500);
        }, 4000); // Disparaît après 4 secondes
    });

    /* =============================================
       7. ANIMATION AU DÉFILEMENT
       ============================================= */
    animerAuScroll();

});

/* =============================================
   FONCTION : Changer le type de compte
   ============================================= */
function selectType(type) {
    // Mise à jour de l'input caché
    const inputType = document.getElementById('type_compte');
    if (inputType) inputType.value = type;

    // Mise à jour des boutons
    const btnEtudiant   = document.getElementById('btn-etudiant');
    const btnEntreprise = document.getElementById('btn-entreprise');

    if (btnEtudiant && btnEntreprise) {
        if (type === 'etudiant') {
            btnEtudiant.classList.add('active');
            btnEntreprise.classList.remove('active');
        } else {
            btnEntreprise.classList.add('active');
            btnEtudiant.classList.remove('active');
        }
    }

    // Afficher/masquer les champs spécifiques
    const champsEtudiant   = document.getElementById('champs-etudiant');
    const champsEntreprise = document.getElementById('champs-entreprise');

    if (champsEtudiant && champsEntreprise) {
        if (type === 'etudiant') {
            champsEtudiant.style.display   = 'block';
            champsEntreprise.style.display = 'none';
        } else {
            champsEtudiant.style.display   = 'none';
            champsEntreprise.style.display = 'block';
        }
    }
}

/* =============================================
   FONCTIONS DE VALIDATION - INSCRIPTION
   ============================================= */

/**
 * Affiche ou cache un message d'erreur
 * @param {string} id - ID de l'élément d'erreur
 * @param {string} msg - Message d'erreur (vide = pas d'erreur)
 * @param {string} champId - ID du champ input associé
 */
function afficherErreur(id, msg, champId) {
    const erreurSpan = document.getElementById(id);
    const champ      = champId ? document.getElementById(champId) : null;

    if (erreurSpan) erreurSpan.textContent = msg;

    if (champ) {
        if (msg) {
            champ.classList.add('error');
            champ.classList.remove('valid');
        } else {
            champ.classList.remove('error');
            champ.classList.add('valid');
        }
    }
}

function validerPrenom() {
    const val = document.getElementById('prenom')?.value.trim();
    if (!val) {
        afficherErreur('error-prenom', 'Le prénom est obligatoire.', 'prenom');
        return false;
    }
    if (val.length < 2) {
        afficherErreur('error-prenom', 'Le prénom doit avoir au moins 2 caractères.', 'prenom');
        return false;
    }
    afficherErreur('error-prenom', '', 'prenom');
    return true;
}

function validerNom() {
    const val = document.getElementById('nom')?.value.trim();
    if (!val) {
        afficherErreur('error-nom', 'Le nom est obligatoire.', 'nom');
        return false;
    }
    if (val.length < 2) {
        afficherErreur('error-nom', 'Le nom doit avoir au moins 2 caractères.', 'nom');
        return false;
    }
    afficherErreur('error-nom', '', 'nom');
    return true;
}

function validerEmail() {
    const val   = document.getElementById('email')?.value.trim();
    const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    if (!val) {
        afficherErreur('error-email', 'L\'email est obligatoire.', 'email');
        return false;
    }
    if (!regex.test(val)) {
        afficherErreur('error-email', 'Format d\'email invalide.', 'email');
        return false;
    }
    afficherErreur('error-email', '', 'email');
    return true;
}

function validerMotDePasse() {
    const val  = document.getElementById('mot_de_passe')?.value;
    const fill = document.getElementById('strength-fill');
    const text = document.getElementById('strength-text');

    if (!val) {
        afficherErreur('error-mdp', 'Le mot de passe est obligatoire.', 'mot_de_passe');
        if (fill) { fill.style.width = '0%'; }
        if (text) { text.textContent = ''; }
        return false;
    }
    if (val.length < 6) {
        afficherErreur('error-mdp', 'Le mot de passe doit avoir au moins 6 caractères.', 'mot_de_passe');
        if (fill) { fill.style.width = '20%'; fill.style.background = '#dc3545'; }
        if (text) { text.textContent = 'Trop court'; text.style.color = '#dc3545'; }
        return false;
    }

    // Calcul de la force du mot de passe
    let force = 0;
    if (val.length >= 8)                  force++;
    if (/[A-Z]/.test(val))                force++;
    if (/[0-9]/.test(val))                force++;
    if (/[^A-Za-z0-9]/.test(val))         force++;

    const niveaux = [
        { pct: '25%',  couleur: '#dc3545', label: 'Faible' },
        { pct: '50%',  couleur: '#ffc107', label: 'Moyen' },
        { pct: '75%',  couleur: '#20c997', label: 'Bien' },
        { pct: '100%', couleur: '#28a745', label: 'Excellent' },
    ];

    const niveau = niveaux[Math.min(force, 3)];
    if (fill) { fill.style.width = niveau.pct; fill.style.background = niveau.couleur; }
    if (text) { text.textContent = niveau.label; text.style.color = niveau.couleur; }

    afficherErreur('error-mdp', '', 'mot_de_passe');
    return true;
}

function validerConfirmation() {
    const mdp     = document.getElementById('mot_de_passe')?.value;
    const confirm = document.getElementById('confirmation')?.value;

    if (!confirm) {
        afficherErreur('error-confirm', 'Veuillez confirmer le mot de passe.', 'confirmation');
        return false;
    }
    if (mdp !== confirm) {
        afficherErreur('error-confirm', 'Les mots de passe ne correspondent pas.', 'confirmation');
        return false;
    }
    afficherErreur('error-confirm', '', 'confirmation');
    return true;
}

function validerTelephone() {
    const val = document.getElementById('telephone')?.value.trim();
    if (val) {
        // Format français : 10 chiffres, peut commencer par 0
        const regex = /^[0-9\s\-\+]{10,15}$/;
        if (!regex.test(val.replace(/\s/g, ''))) {
            afficherErreur('error-tel', 'Numéro de téléphone invalide.', 'telephone');
            return false;
        }
    }
    afficherErreur('error-tel', '', 'telephone');
    return true;
}

/**
 * Valide tout le formulaire d'inscription
 * @returns {boolean}
 */
function validerFormulaireInscription() {
    let valide = true;
    const typeCompte = document.getElementById('type_compte')?.value;

    // Validation des champs communs
    if (!validerPrenom())        valide = false;
    if (!validerNom())           valide = false;
    if (!validerEmail())         valide = false;
    if (!validerMotDePasse())    valide = false;
    if (!validerConfirmation())  valide = false;
    validerTelephone();

    // Validation des champs spécifiques
    if (typeCompte === 'etudiant') {
        const ecole  = document.getElementById('ecole')?.value.trim();
        const niveau = document.getElementById('niveau_etudes')?.value;

        if (!ecole) {
            afficherErreur('error-ecole', 'Le nom de l\'école est obligatoire.', 'ecole');
            valide = false;
        } else {
            afficherErreur('error-ecole', '', 'ecole');
        }

        if (!niveau) {
            afficherErreur('error-niveau', 'Veuillez choisir votre niveau d\'études.', 'niveau_etudes');
            valide = false;
        } else {
            afficherErreur('error-niveau', '', 'niveau_etudes');
        }
    }

    if (typeCompte === 'entreprise') {
        const nomEnt = document.getElementById('nom_entreprise')?.value.trim();
        if (!nomEnt) {
            afficherErreur('error-entreprise', 'Le nom de l\'entreprise est obligatoire.', 'nom_entreprise');
            valide = false;
        } else {
            afficherErreur('error-entreprise', '', 'nom_entreprise');
        }
    }

    // Vérification CGU
    const cgu = document.getElementById('cgu');
    if (cgu && !cgu.checked) {
        afficherErreur('error-cgu', 'Vous devez accepter les conditions d\'utilisation.');
        valide = false;
    } else if (cgu) {
        afficherErreur('error-cgu', '');
    }

    // Si erreur, scroll vers le premier champ en erreur
    if (!valide) {
        const premierErreur = document.querySelector('.error');
        if (premierErreur) {
            premierErreur.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }

    return valide;
}

/* =============================================
   VALIDATION DU FORMULAIRE DE CONNEXION
   ============================================= */
function validerFormulaireConnexion() {
    let valide = true;

    const email = document.getElementById('email')?.value.trim();
    const mdp   = document.getElementById('mot_de_passe')?.value;

    const regexEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    if (!email) {
        afficherErreur('error-email', 'L\'email est obligatoire.', 'email');
        valide = false;
    } else if (!regexEmail.test(email)) {
        afficherErreur('error-email', 'Format d\'email invalide.', 'email');
        valide = false;
    } else {
        afficherErreur('error-email', '', 'email');
    }

    if (!mdp) {
        afficherErreur('error-mdp', 'Le mot de passe est obligatoire.', 'mot_de_passe');
        valide = false;
    } else {
        afficherErreur('error-mdp', '', 'mot_de_passe');
    }

    return valide;
}

/* =============================================
   AFFICHER / MASQUER LE MOT DE PASSE
   ============================================= */
function togglePassword(champId) {
    const champ  = document.getElementById(champId);
    const bouton = champ?.nextElementSibling;

    if (!champ) return;

    if (champ.type === 'password') {
        champ.type      = 'text';
        if (bouton) bouton.textContent = '🙈';
    } else {
        champ.type      = 'password';
        if (bouton) bouton.textContent = '👁️';
    }
}

/* =============================================
   FILTRE DES OFFRES EN TEMPS RÉEL
   ============================================= */
function filtrerOffres() {
    const recherche  = document.getElementById('search-input')?.value.toLowerCase() || '';
    const categorie  = document.getElementById('filter-categorie')?.value.toLowerCase() || '';
    const budgetFilt = document.getElementById('filter-budget')?.value || '';

    // Cibler les cartes d'offres (pour la version HTML statique)
    const cartes = document.querySelectorAll('.offer-item, .offer-card');

    let nombreVisible = 0;

    cartes.forEach(function (carte) {
        const titre       = carte.querySelector('h3')?.textContent.toLowerCase() || '';
        const desc        = carte.querySelector('.offer-desc, p')?.textContent.toLowerCase() || '';
        const tag         = carte.querySelector('.offer-tag')?.textContent.toLowerCase() || '';
        const prixTexte   = carte.querySelector('.offer-price')?.textContent || '';
        const prix        = parseInt(prixTexte.replace(/[^0-9]/g, '')) || 0;

        // Filtre par texte
        const matchRecherche = titre.includes(recherche) ||
                               desc.includes(recherche)  ||
                               tag.includes(recherche);

        // Filtre par catégorie
        const matchCategorie = !categorie || tag.includes(categorie);

        // Filtre par budget
        let matchBudget = true;
        if (budgetFilt === '0-100')  matchBudget = prix >= 0   && prix <= 100;
        if (budgetFilt === '100-300') matchBudget = prix > 100  && prix <= 300;
        if (budgetFilt === '300+')    matchBudget = prix > 300;

        if (matchRecherche && matchCategorie && matchBudget) {
            carte.style.display = 'block';
            nombreVisible++;
        } else {
            carte.style.display = 'none';
        }
    });

    // Message si aucun résultat
    let messageVide = document.getElementById('no-results');
    if (nombreVisible === 0) {
        if (!messageVide) {
            messageVide = document.createElement('div');
            messageVide.id = 'no-results';
            messageVide.className = 'no-offers';
            messageVide.innerHTML = '<p>😕 Aucune offre ne correspond à votre recherche.</p>';
            const liste = document.getElementById('offers-list');
            if (liste) liste.appendChild(messageVide);
        }
    } else {
        if (messageVide) messageVide.remove();
    }
}

/* =============================================
   ANIMATION AU DÉFILEMENT (Scroll)
   ============================================= */
function animerAuScroll() {
    const elements = document.querySelectorAll(
        '.offer-card, .step, .hero-card, .stat-item, .dashboard-card'
    );

    const observateur = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.style.opacity    = '1';
                entry.target.style.transform  = 'translateY(0)';
                entry.target.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                observateur.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });

    elements.forEach(function (el) {
        el.style.opacity   = '0';
        el.style.transform = 'translateY(20px)';
        observateur.observe(el);
    });
}

/* =============================================
   CONFIRMATION DE SUPPRESSION
   ============================================= */
function confirmerSuppression(message) {
    return confirm(message || 'Êtes-vous sûr de vouloir supprimer cet élément ?');
}

/* =============================================
   COMPTEUR ANIMÉ (pour la section stats)
   ============================================= */
function animerCompteurs() {
    const compteurs = document.querySelectorAll('.stat-item h2, .dashboard-card .stat-num');

    compteurs.forEach(function (compteur) {
        const cible   = parseInt(compteur.textContent);
        const suffixe = compteur.textContent.replace(/[0-9]/g, '');
        let courant   = 0;
        const pas     = Math.ceil(cible / 50);

        const intervalle = setInterval(function () {
            courant += pas;
            if (courant >= cible) {
                courant = cible;
                clearInterval(intervalle);
            }
            compteur.textContent = courant + suffixe;
        }, 30);
    });
}

// Lancer les compteurs quand la section stats est visible
const sectionStats = document.querySelector('.stats');
if (sectionStats) {
    const obsStats = new IntersectionObserver(function (entries) {
        if (entries[0].isIntersecting) {
            animerCompteurs();
            obsStats.disconnect();
        }
    }, { threshold: 0.5 });
    obsStats.observe(sectionStats);
}

/* =============================================
   AFFICHER UN MESSAGE TEMPORAIRE
   ============================================= */
function afficherMessage(texte, type) {
    const zone = document.getElementById('message-zone');
    if (!zone) return;

    zone.innerHTML = '<div class="alert alert-' + type + '">' + texte + '</div>';

    setTimeout(function () {
        zone.innerHTML = '';
    }, 4000);
}