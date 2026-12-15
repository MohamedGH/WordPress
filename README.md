# LocalCommerce

Solution de digitalisation pour commerces indépendants, construite sur WordPress avec l'éditeur natif Gutenberg. Le projet fournit un socle commun pour créer et administrer des sites adaptés à différents métiers : alimentation, mode, beauté, décoration, artisanat et services de proximité.

**Version : 1.0.0** — plugin et thème versionnés ensemble. Compatibilité déclarée : WordPress 6.6 ou supérieur et PHP 8.1 ou supérieur. La validation continue cible la dernière version stable de WordPress et PHP 8.5.

## Principes

- **Gutenberg natif** : aucun constructeur de pages propriétaire requis.
- **Séparation stricte** : les fonctionnalités métier résident dans le plugin ; la présentation réside dans le thème.
- **Données indépendantes du design** : changer de thème ne doit pas supprimer les contenus, produits ou offres.
- **Blocs et modèles réutilisables** : blocs Gutenberg personnalisés et Block Patterns par métier.
- **Administration simplifiée** : tableau de bord « Mon commerce » avec accès aux pages, produits, offres, médias et informations de l'établissement.

## Structure

```
wp-content/
  plugins/
    localcommerce-manager/
      assets/css/
      blocks/
      includes/
      localcommerce-manager.php
  themes/
    localcommerce-theme/
      patterns/
      parts/
      templates/
      functions.php
      style.css
      theme.json
.github/
  workflows/
```

## Prérequis

- WordPress 6.6 ou supérieur.
- PHP 8.1 ou supérieur.
- WooCommerce facultatif uniquement pour les fonctions de boutique en ligne (panier, commandes, paiement). Le catalogue de présentation LocalCommerce est natif et ne nécessite pas WooCommerce.

## Installation et distribution

Le workflow **Packages d’installation** construit trois archives à chaque push sur `main` : le plugin installable, le thème installable et un paquet complet contenant les deux sous `wp-content/`. Les archives sont publiées comme artefacts GitHub Actions. Un tag Git `v*` déclenche en plus une Release GitHub avec ces trois archives.

Pour installer les archives séparément depuis l’administration WordPress : **Extensions > Ajouter une extension > Téléverser une extension** pour le ZIP du plugin, puis **Apparence > Thèmes > Ajouter un thème > Téléverser un thème** pour le ZIP du thème. Le paquet complet est destiné à une installation par copie des répertoires `wp-content/`.

## Installation locale

Le dépôt contient un fichier `.wp-env.json` pour démarrer un WordPress prêt à tester avec le plugin et le thème montés automatiquement. Voir [DEVELOPMENT.md](DEVELOPMENT.md) pour les commandes.

Pour une installation manuelle :
1. Installer WordPress dans un environnement local.
2. Copier `wp-content/plugins/localcommerce-manager` dans `wp-content/plugins/`.
3. Copier `wp-content/themes/localcommerce-theme` dans `wp-content/themes/`.
4. Activer **LocalCommerce Manager** et **LocalCommerce**.
5. Installer et activer WooCommerce uniquement si le commerce veut aussi un panier, des commandes et du paiement en ligne.
6. Créer un utilisateur avec le rôle **Commerçant** pour tester l'interface simplifiée.

## Fonctions présentes

- Tableau de bord commerçant avec accès rapide aux fonctions courantes et compteur de déclarations de pertes.
- Assistant de démarrage : enregistrement du profil et création des pages Accueil, Nos produits, Offres et bons plans et Contact en brouillon, sans écraser les pages existantes. La première page Accueil LocalCommerce publiée devient la page d’accueil statique si le site n’en possède pas déjà.
- Bibliothèque de six modèles métier permettant de créer de vraies pages brouillon directement depuis l'espace commerçant.
- Bibliothèque de démonstrations **Mon commerce > Démonstrations** : six vitrines métier publiées (boucherie, boulangerie, fleuriste, épicerie, mode et décoration), 24 produits d’exemple, six offres, catégories dédiées, prix et unités adaptés, attributs métier, visuels illustratifs et filtres isolant les produits/offres de chaque démonstration. L’import est idempotent et le nettoyage supprime uniquement les contenus marqués comme générés par la bibliothèque ; le profil réel de l’établissement n’est pas modifié.
- Mode de présentation commerciale **/presentation-localcommerce/** : sélecteur visuel des six métiers, vitrines intégrées sans barre d’administration, navigation précédent/suivant et directe, raccourcis clavier, compteur et plein écran du navigateur. Le lien de lancement est disponible depuis l’écran Démonstrations.
- Comparateur de vitrines dans le présentateur : sélection de deux ou trois métiers, affichage côte à côte dans des colonnes indépendantes, changement de métier par colonne et partage d'une URL de comparaison. Le comparateur réutilise les pages de démonstration existantes sans les dupliquer.
- Protection des formulaires publics : nonce WordPress, champ anti-robot et limitation à cinq soumissions par formulaire et adresse source sur 15 minutes. L'adresse IP est hachée avec le sel WordPress et n'est pas conservée en clair. Voir [SECURITY.md](SECURITY.md) pour les recommandations de déploiement.
- Bloc Gutenberg dynamique « Informations du commerce » qui réutilise les coordonnées, la description et les liens sociaux renseignés dans le profil.
- Formulaire de contact Gutenberg : validation des champs, champ anti-spam, stockage privé, notification par e-mail et suivi des statuts (nouvelle, en cours, traitée).
- Traitement des demandes de réservation : statuts en attente, en cours, confirmée ou refusée ; e-mail de réponse au client lors de la confirmation ou du refus, avec anti-duplication. La confirmation débite une seule fois le stock du produit lié ; un stock insuffisant bloque la confirmation. Le refus d’une réservation confirmée réintègre la quantité par un mouvement inverse.
- Mini-CRM des demandes : notes internes horodatées, auteur de chaque note et date de prochaine relance, avec signalement des relances en retard ou prévues aujourd’hui.
- Intégration aux outils de confidentialité WordPress : export des demandes et de leur historique, puis effacement définitif des demandes associées à une adresse e-mail lorsqu’une demande d’effacement est validée.
- Gestion des pages via l'éditeur natif Gutenberg : création, modification, publication et mise à la corbeille selon les droits WordPress.
- Catalogue produits natif : création, modification, catégories, photos, descriptions et prix facultatif, sans WooCommerce ni paiement.
- Fiches produits LocalCommerce : galerie de 12 photos maximum depuis la médiathèque (image mise en avant en tête, agrandissement accessible), prix avec unité (pièce, kg, 100 g, litre, mètre, heure ou forfait), caractéristiques métier structurées, produits similaires issus des mêmes catégories et panneau de contact contextualisé.
- Le contact depuis une fiche préremplit l’objet de la demande, conserve le produit lié dans le suivi commerçant et les e-mails, et inclut ce contexte dans l’export des données personnelles. Les actions téléphone, e-mail et WhatsApp s’affichent lorsque les coordonnées correspondantes sont renseignées.
- Bloc Gutenberg **Produits du commerce** : choix de 1 à 48 produits par page et de 2 à 4 colonnes (adaptées automatiquement sur tablette et mobile), recherche textuelle, filtre par catégorie, tri par date ou nom et pagination. Les contrôles sont réglables dans l'inspecteur du bloc ; les filtres fonctionnent côté serveur et restent utilisables sans JavaScript.
- Stock interne optionnel par produit : stock initial, entrées, sorties, ajustements, seuils d’alerte, états non suivi/stock bas/rupture, journal des mouvements et export CSV. Toutes les opérations sur un même produit sont verrouillées et sérialisées pour éviter les doubles sorties lorsque ventes, réservations ou ajustements arrivent simultanément. Les ventes manuelles et les réservations confirmées débitent le stock suivi ; les annulations compensent le mouvement sans effacer l’historique.
- Journal des ventes manuelles : produit, quantité, prix unitaire, total, date, mode de règlement déclaré, rapport par période et export CSV. Une vente répétée depuis le même formulaire ne crée pas de doublon. Une annulation restaure le stock si une sortie a été appliquée.
- **Commandes fournisseurs** : création de bons de commande avec coordonnées fournisseur, date de livraison, plusieurs produits, quantités et prix d'achat ; suivi des statuts brouillon, envoyée, partiellement reçue, reçue et annulée ; réception fractionnée par produit, historique horodaté et intégration au journal de stock. Une réception ne peut pas dépasser le reliquat et une même soumission ne peut pas être appliquée deux fois.
- **Inventaires physiques** : lancement global ou par catégorie avec instantané du stock théorique, comptage progressif produit par produit, calcul des écarts et rapprochement dans le journal de stock. Les mouvements concurrents sont détectés avant ajustement ; une ligne modifiée impose une actualisation de la référence et un nouveau comptage. Les inventaires clôturés ou annulés restent consultables. Chaque session peut être exportée en CSV UTF-8 (séparateur point-virgule), avec stock initial, quantité comptée, écart signé, état de chaque ligne, date de comptage, date de rapprochement, date de clôture et identifiant produit. Un export global consolide tout l’historique dans un fichier chronologique, avec filtres inclusifs par période et statut ; il n’est pas limité aux 30 sessions affichées à l’écran. Le comparateur visuel regroupe ensuite les sessions par identifiant produit, affiche l’évolution des stocks théoriques et comptés, les écarts par session et leur cumul, avec graphiques et tableau détaillé. Il propose des raccourcis de période (7, 30 ou 90 jours, 6 ou 12 mois, tout l’historique), un intervalle personnalisé et un filtre par statut (en cours, clôturés ou annulés) combinable avec la période ; les sessions, graphiques et indicateurs sont recalculés immédiatement. La sélection courante peut être exportée en CSV (produit, référence, statut, date, stocks théoriques/comptés, écarts et cumul), en respectant les filtres et en neutralisant les cellules texte susceptibles de déclencher une formule dans un tableur. Les alertes d’écart sont configurables (activation et seuil global en unités, 5 par défaut) ; elles détectent les manques comme les surplus, disposent d’un historique des déclenchements, mises à jour, résolutions et clôtures, et alimentent un indicateur sur le tableau de bord commerçant. Les cellules textuelles à risque de formule sont neutralisées.
- Exports CSV indépendants du catalogue et des offres, avec les attributs métier, prix, quantités, dates, catégories et liens publics. Les fichiers sont encodés en UTF-8 avec séparateur point-virgule et les cellules à risque de formule sont neutralisées.
- Fiches et archives publiques dédiées aux produits, avec prix et attributs métier affichés automatiquement.
- Fiches et archive publiques dédiées aux offres : prix initial et prix proposé, nature de l’offre, disponibilité, quantité et période de validité affichées depuis les métadonnées.
- WooCommerce reste une intégration facultative pour les commerces qui souhaitent ensuite vendre en ligne.
- Profil établissement avec description courte, coordonnées, horaires, WhatsApp, Facebook, Instagram, TikTok et fiche Google Business Profile.
- Référencement local de base : méta-description, Open Graph/Twitter et données structurées Schema.org `LocalBusiness`, générés depuis le profil. Les plugins SEO spécialisés prennent la main pour éviter les doublons.
- Rôle **Commerçant** avec des capacités limitées : pas d'accès à la gestion des extensions, thèmes, utilisateurs ou réglages WordPress.
- Type de contenu **Offres** avec champs Gutenberg structurés : nature de l'offre, prix initial, prix proposé, quantité et période de disponibilité.
- Bloc Gutenberg dynamique **Offres du commerce**, filtrable par promotions commerciales ou offres anti-gaspillage et limité aux offres publiées, disponibles et dans leur période.
- Blocs dynamiques **Produits du commerce**, **Offres du commerce** et **Informations du commerce**.
- Attributs produits adaptés à l’activité (provenance, morceau, farine, allergènes, variété, matière, taille, etc.), éditables dans Gutenberg et affichés sur les fiches publiques du catalogue natif ; ils restent aussi disponibles pour WooCommerce lorsqu’il est installé.
- Thème bloc compatible avec l'éditeur de site et modèles Gutenberg.

## Licence

Le plugin et le thème sont distribués sous **GNU GPL version 2 ou ultérieure**. Voir [LICENSE](LICENSE). Les visuels externes utilisés dans les démonstrations sont illustratifs : remplace-les par des médias pour lesquels le commerce dispose des droits avant toute mise en production.

## Permissions

Le rôle commerçant peut gérer toutes les pages, les produits du catalogue LocalCommerce, leurs catégories, les offres et les médias du site auquel son compte appartient, ainsi que les informations de l'établissement. Il ne reçoit pas les capacités d'administration globale. Les permissions natives WordPress restent appliquées lors de l'ouverture de l'éditeur et des actions de suppression.

Un administrateur conserve l'accès complet. La configuration des coordonnées du commerce est accessible au rôle commerçant et à l'administrateur.

## Limites actuelles

- Le stock LocalCommerce est un suivi interne : aucune quantité n'est publiée aux visiteurs. Les pertes liées à des produits suivis, les ventes manuelles et les réservations confirmées créent des mouvements. Les annulations de pertes, ventes et réservations confirmées créent des mouvements inverses. Les réservations sans produit lié et les produits non suivis restent sans mouvement. Les commandes WooCommerce et les ventes externes ne sont pas synchronisées automatiquement.
- Le journal des ventes est une déclaration manuelle : il ne traite aucun paiement, ne génère pas de ticket, n'effectue pas de remboursement et ne remplace ni une caisse ni une comptabilité. WooCommerce reste nécessaire pour un panier et un paiement en ligne.
- Les commandes fournisseurs sont un suivi interne des achats et des réceptions ; elles ne transmettent pas automatiquement de bon de commande par e-mail, ne gèrent pas de factures fournisseurs et ne déclenchent aucun paiement.
- Les inventaires physiques ne bloquent pas les ventes pendant le comptage : tout mouvement intervenu depuis l'instantané est détecté et impose un nouveau comptage de la ligne concernée. Un inventaire peut contenir jusqu'à 500 produits ; les catégories permettent de fractionner les catalogues plus volumineux. L'export CSV individuel et l'export global sont disponibles pour les comptages en cours ou annulés ; l'export global accepte un filtre de dates et de statut et couvre tout l'historique, indépendamment de la pagination de l'écran. Les quantités non comptées restent vides et les lignes en conflit sont signalées sans être rapprochées.
- Les quantités des offres sont indépendantes du stock interne des produits : elles servent à afficher la disponibilité de l’offre, mais ne synchronisent pas le stock du catalogue.
- Journal privé des pertes : produit, date, quantité, coût unitaire, motif et recettes récupérées déclarées ; calcul de la valeur au coût d’achat et historique consultable. Une perte peut être liée à un produit du catalogue : si son stock est suivi et suffisant, la quantité est retirée automatiquement et le mouvement est historisé. Une déclaration annulée est conservée pour l’audit ; le mouvement de stock est compensé.
- Export CSV des déclarations de pertes avec date, produit, motif, quantités, coût unitaire, coût total et recettes récupérées. Les filtres de période de l’écran sont également appliqués à l’export.
- Filtrage des pertes par mois en cours, mois précédent ou année, avec ventilation par motif et par produit ; les déclarations annulées restent dans l’historique mais sont exclues des indicateurs et des exports.
- Les modèles par métier sont des compositions de blocs insérées dans une nouvelle page brouillon, pas des sites complets préconfigurés.
- Les statistiques affichées sont des compteurs simples, pas un outil de comptabilité ni de gestion commerciale.
- Le smoke test automatisé valide l’activation du plugin et du thème, les types de contenu, les blocs dynamiques, les modèles métier, les capacités et le rendu avec des données de test. Une recette manuelle du parcours commerçant en navigateur reste à effectuer.
- Les demandes, notes internes et dates de relance contiennent des données personnelles. Le site doit publier une politique de confidentialité et définir une durée de conservation adaptée. L’exportateur et l’effaceur LocalCommerce sont raccordés aux outils WordPress ; l’effacement retire définitivement les demandes correspondantes et leurs notes.
- Les dates de relance sont des rappels visuels dans le tableau de bord. Aucun e-mail ou SMS de relance automatique n’est envoyé.

## Tests

Le workflow GitHub Actions `WordPress checks` vérifie la syntaxe PHP, JavaScript et JSON, puis lance un WordPress réel avec `wp-env` pour tester l’activation, les types de contenu, les blocs dynamiques, les modèles et les rôles.
