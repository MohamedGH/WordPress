# Développement local

## Prérequis

- Node.js (version LTS).
- Docker Desktop ou un moteur Docker compatible avec Docker Compose v2.
- Git.

## Démarrer WordPress

À la racine du dépôt :

```powershell
npm install --global @wordpress/env
wp-env start
```

L'environnement est disponible sur `http://localhost:8888`.

Identifiants locaux par défaut de wp-env :

- Utilisateur : `admin`
- Mot de passe : `password`

Le fichier `.wp-env.json` déclare le plugin LocalCommerce Manager et le thème LocalCommerce. Après le démarrage, vérifie leur activation :

```powershell
wp-env run cli wp plugin activate localcommerce-manager
wp-env run cli wp theme activate localcommerce-theme
```

## Créer un compte commerçant

```powershell
wp-env run cli wp user create gerant gerant@example.test --role=lc_merchant --user_pass="ChangeMe-Local-2026!"
```

Connecte-toi ensuite avec ce compte pour tester l'espace « Mon commerce ». L’assistant de démarrage se trouve dans ce menu et crée quatre pages brouillon. Après vérification et publication de la page Accueil, elle devient automatiquement la page d’accueil si aucune page d’accueil statique n’était déjà configurée.

## Pages publiques des offres

Le thème fournit une page d’archive `/offres/` qui utilise le bloc dynamique pour ne présenter que les offres publiées, dans leur période de validité et avec une quantité positive. Chaque offre possède aussi une fiche dédiée qui affiche sa nature, les prix, la quantité et les dates enregistrées. Une offre arrivée à échéance ou épuisée reste consultable par son lien direct, mais son état est indiqué comme indisponible.

## Démonstrations par métier

Dans **Mon commerce > Démonstrations**, installe les six vitrines d'exemple : boucherie, boulangerie, fleuriste, épicerie, mode et décoration. La bibliothèque crée six pages d'accueil publiées, 24 produits, six offres et leurs catégories métier. Les prix et unités (kg, pièce, etc.) ainsi que les attributs (origine, farine, variété, matière, taille…) sont adaptés à chaque activité. Chaque page n'affiche que les produits et les offres de sa démonstration.

L'import peut être relancé sans dupliquer les éléments déjà créés. Il ne modifie pas le profil **Mon établissement** et ne remplace aucun contenu manuel. Les pages, produits et offres d'exemple sont publics après import : réserve cette fonction à un site local, de test ou de démonstration. Les photos sont des visuels illustratifs chargés depuis Unsplash ; remplace-les par tes propres médias avant publication commerciale.

Le bouton **Supprimer les contenus de démonstration** retire uniquement les pages, produits, offres et catégories marqués comme créés par cette bibliothèque. Les pages et données ajoutées manuellement sont conservées.

### Présentation commerciale sans administration

Depuis **Mon commerce > Démonstrations**, utilise **Lancer la présentation commerciale** ou ouvre directement `/presentation-localcommerce/`. Le sélecteur plein écran permet d'ouvrir l'une des six vitrines. Les pages sont affichées dans un cadre intégré qui conserve leur catalogue et leur mise en page, mais masque l'en-tête, le pied de page et la barre d'administration WordPress. Les données réelles des pages ne sont pas modifiées.

La barre du présentateur permet de passer au métier précédent ou suivant, de choisir directement un métier, de revenir au sélecteur et d'activer le plein écran du navigateur. Raccourcis : **← / →** pour changer de démonstration, **1 à 6** pour sélectionner un métier et **Échap** pour quitter le plein écran ou revenir au sélecteur. La route de présentation et ses variantes intégrées sont signalées comme non indexables.

## Protection des formulaires publics

Les formulaires de contact et de réservation utilisent un nonce WordPress et un champ honeypot. Le serveur limite ensuite chaque type de formulaire à **5 soumissions par adresse source sur 15 minutes**. Le quota repose par défaut sur `REMOTE_ADDR` et sur une empreinte HMAC calculée avec le sel `auth` de WordPress ; l'adresse IP n'est pas enregistrée en clair. Pour un hébergement derrière un proxy/CDN, le filtre `localcommerce_public_submission_source_ip` permet de fournir une IP client validée après vérification de la chaîne de confiance. Ne lis jamais `X-Forwarded-For` directement sans avoir vérifié que la requête provient d'un proxy de confiance. Le compteur est stocké temporairement par les transients WordPress et le formulaire affiche un message de limitation lorsque le quota est atteint.

Cette limite réduit les abus simples, mais ne remplace pas un WAF, une protection anti-bot au niveau du CDN ni les limites de débit du serveur. En production, configure correctement les IP de proxy de confiance avant toute extension de la logique d'identification réseau, protège l'administration par HTTPS et maintiens WordPress, les extensions et le thème à jour.

### Comparer plusieurs vitrines

Depuis le sélecteur, clique sur **Comparer plusieurs métiers**, puis choisis deux ou trois cartes et lance la comparaison. Chaque colonne affiche une vraie page métier dans son propre cadre intégré ; la liste déroulante de chaque colonne permet de changer de métier sans quitter la comparaison. Les colonnes restent côte à côte sur ordinateur et deviennent défilables horizontalement sur les petits écrans. L'URL conserve la sélection avec le paramètre `lc_compare`, ce qui permet de partager ou de rouvrir une comparaison précise. Les vitrines ne sont ni copiées ni modifiées.


## WooCommerce

Le catalogue produits LocalCommerce, ses catégories, le bloc produits, les fiches publiques et les attributs métier fonctionnent sans WooCommerce.

WooCommerce est facultatif. Installe-le depuis Extensions > Ajouter uniquement si tu souhaites tester un panier, des commandes et le paiement en ligne. Les attributs métier peuvent alors également être réutilisés pour ses fiches produits.

## Exporter le catalogue et les offres

Depuis **Mon commerce > Produits**, utilise **Exporter le catalogue CSV**. Depuis **Mon commerce > Offres**, utilise **Exporter les offres CSV**. Les deux exports incluent les éléments que le compte courant a le droit de modifier, y compris les brouillons et contenus privés accessibles. Les fichiers sont au format CSV UTF-8 avec séparateur `;`, compatible avec les tableurs configurés pour le français. Les champs descriptifs et attributs métier sont inclus ; les valeurs qui pourraient être interprétées comme des formules sont neutralisées.

## Présence en ligne et référencement local

Dans **Mon commerce > Mon établissement**, renseigne une description courte et les liens Facebook, Instagram, TikTok et Google Business Profile. Le bloc **Informations du commerce** affiche automatiquement les liens renseignés. Le thème génère une méta-description, les balises Open Graph/Twitter et un schéma Schema.org `LocalBusiness` à partir de ces informations. Vérifie l’adresse du commerce avant publication : elle est utilisée dans les données structurées. Si Yoast SEO, Rank Math ou AIOSEO est actif, les balises et le schéma LocalBusiness intégrés au thème sont désactivés pour éviter les doublons.

## Formulaire de contact

Le bloc **Formulaire de contact** enregistre les messages dans le menu **Mon commerce > Demandes clients** et tente d'envoyer une notification à l'adresse e-mail définie dans le profil du commerce (ou à l'adresse administrateur en l'absence de celle-ci). Un champ piège simple filtre les robots basiques. Ce mécanisme ne remplace pas un service anti-spam avancé. Les demandes contiennent des données personnelles : configure une politique de confidentialité et supprime les messages qui ne sont plus nécessaires.

## Gestion du stock interne

Dans **Mon commerce > Stock**, active le suivi produit par produit en saisissant un stock initial. Tu peux ensuite enregistrer une réception, une sortie, un inventaire correctif ou une modification de seuil. Chaque action crée un mouvement privé avec l’auteur, la date, le stock avant/après et un commentaire. Les sorties supérieures au stock disponible sont refusées. **Exporter les mouvements CSV** télécharge l’historique complet. Les anciens produits restent non suivis tant que leur stock initial n’a pas été renseigné.

Ce stock est volontairement indépendant du catalogue public : il n’est pas affiché aux visiteurs. Lorsqu’une perte est déclarée, tu peux la lier à un produit du catalogue : si le suivi de ce produit est activé et que la quantité suffit, le mouvement de perte diminue automatiquement le stock. Si le stock est non suivi ou insuffisant, la perte reste enregistrée et l’écran indique que le stock n’a pas été modifié. Annuler une déclaration liée réintègre la quantité par un mouvement inverse ; la déclaration initiale reste dans l’historique avec son statut annulé. Les ventes manuelles et les réservations confirmées sont synchronisées avec le stock. Les commandes WooCommerce restent indépendantes.

## Enregistrer les ventes

Dans **Mon commerce > Ventes**, sélectionne un produit, la quantité, le prix unitaire réellement encaissé, la date et le mode de règlement déclaré. Le journal calcule le chiffre d’affaires déclaré par période et propose un export CSV. Si le stock du produit est suivi, la vente crée un mouvement de sortie. Si le stock est insuffisant, la vente est conservée mais aucun mouvement n’est appliqué et un avertissement est affiché. Annuler une vente réintègre le stock si la sortie avait été appliquée ; la vente annulée reste dans l’historique mais est exclue des indicateurs et exports.

Ce journal est une saisie manuelle : il ne traite pas le paiement, n’émet pas de ticket, ne gère pas les remboursements et ne remplace pas un logiciel de caisse ou une comptabilité.

## Réservations et stock

Une demande publique n’engage aucune quantité tant que le commerçant ne l’a pas confirmée. Au passage au statut **Confirmée**, LocalCommerce retire une seule fois la quantité du produit lié si son stock est suivi. Si la quantité est insuffisante, la confirmation est bloquée. Refuser ensuite une réservation confirmée réintègre le stock par un mouvement inverse. Les demandes sans produit lié ou dont le stock n’est pas suivi peuvent toujours être confirmées, mais aucun mouvement n’est appliqué. Le statut **Terminée** conserve la sortie de stock.

## Suivi et export des pertes

Le journal des pertes calcule les indicateurs sur l’ensemble des déclarations de la période sélectionnée, sans limite arbitraire de 500 lignes. Le bouton **Exporter les pertes CSV** reprend le filtre de période actif (toute la période, mois courant, mois précédent ou année en cours). Le fichier inclut le motif, la quantité, le coût unitaire et total, les recettes récupérées et un lien interne vers la déclaration. L’accès à l’export nécessite la capacité `manage_localcommerce`.

## Confirmer ou refuser une réservation

Dans **Mon commerce > Demandes clients**, les demandes de réservation disposent des statuts **Nouvelle**, **En cours**, **Confirmée**, **Refusée** et **Terminée**. La sélection de **Confirmée** ou **Refusée** déclenche un e-mail récapitulatif au client si son adresse est valide. Le système mémorise le résultat d’envoi et ne renvoie pas une notification déjà envoyée pour le même statut. Si l’adresse manque ou si `wp_mail` échoue, l’état reste enregistré et une notice avertit le commerçant. La confirmation reste une décision manuelle : vérifie la disponibilité réelle avant de la sélectionner.

## Suivi client et confidentialité

Chaque demande peut recevoir des notes internes horodatées et une date de prochaine relance dans **Mon commerce > Demandes clients**. Les relances en retard et celles prévues le jour même sont signalées ; aucun e-mail ou SMS automatique n’est envoyé.

LocalCommerce branche les demandes sur **Outils > Exporter les données personnelles** et **Outils > Effacer les données personnelles**. L’export inclut les messages, coordonnées, statut, prochaine relance et notes internes. L’effacement supprime définitivement les demandes correspondant à l’adresse e-mail traitée. Publie une politique de confidentialité, définis la durée de conservation et vérifie l’identité du demandeur avant toute opération.

## Arrêter ou réinitialiser

Arrêter les conteneurs en conservant la base :

```powershell
wp-env stop
```

Réinitialiser la base et les données de l'environnement local :

```powershell
wp-env clean all
```

Supprimer complètement l'environnement :

```powershell
wp-env destroy
```

## Contrôles automatisés

GitHub Actions exécute :
- `php -l` sur tous les fichiers PHP du code source ;
- `node --check` sur les scripts JavaScript ;
- la validation de tous les fichiers JSON ;
- un test WordPress réel vérifiant les types de contenu, les blocs Gutenberg, les modèles métier et le rôle Commerçant.