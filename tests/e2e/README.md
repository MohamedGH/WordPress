# Recette navigateur LocalCommerce

Cette suite Playwright s'exécute dans le workflow WordPress checks, sur une instance WordPress éphémère fournie par wp-env.

## Couverture

Les parcours sont joués sur Chromium avec quatre tailles d'écran : bureau (1440 px), tablette (820 px), mobile courant (390 px) et petit mobile (320 px). Les sept parcours représentent 28 exécutions par commit. Chaque parcours vérifie aussi l'absence de débordement horizontal de la page et du conteneur LocalCommerce ; les vues mobiles contrôlent le rendu en cartes des tableaux.

- Tableau de bord : navigation, hiérarchie et accès rapides.
- Catalogue : accès à la liste puis ouverture d'une fiche produit.
- Demandes : envoi du formulaire public, changement de statut, note interne et date de relance.
- Stock : réception de quantités et vérification du nouveau solde.
- Ventes : calcul du total en direct, enregistrement et vérification de l'historique.
- Approvisionnement : création d'une commande fournisseur, passage au statut envoyée, réception partielle, réception finale et contrôle du stock.
- Inventaires : création d'un instantané, saisie du comptage, clôture, vérification de l'ajustement dans l'historique et téléchargement du CSV individuel et de l’export global avec filtres de période/statut, contrôle des stocks initiaux, quantités comptées, écarts signés, identifiants produits et dates ; comparateur multi-sessions par produit, calcul d’écarts cumulés, graphiques et tableau comparatif ; raccourcis de période, intervalle personnalisé, filtre inclusif, filtres combinés par statut (en cours, clôturés, annulés), réinitialisation sur tout l’historique et export CSV de la sélection courante avec vérification de l’en-tête, des données et du nombre de lignes ; alertes d’écart avec seuil configurable, détection positive et négative, transition vers résolue/clôturée, historique des événements et indicateur du tableau de bord.

Les parcours mobiles contrôlent également la taille des principales cibles tactiles (actions de cartes, suivi client, stock, filtres et validation des ventes). Les captures d'écran sont conservées dans l'artefact GitHub Actions localcommerce-browser-evidence. Les traces Playwright sont conservées en cas d'échec. Les données utilisées sont créées dans la base WordPress temporaire de la CI et ne touchent pas un site marchand réel.

## Exécution locale

Après avoir démarré wp-env et exécuté seed.php avec WP-CLI, définir LC_E2E_CONTACT_PAGE_ID avec l'identifiant de la page lc-e2e-contact, puis lancer :

npx playwright test --config=tests/e2e/playwright.config.js
