# Journal des modifications

## [1.0.0] - 2026-12-10

Première version stable de LocalCommerce, construite sur WordPress et Gutenberg.

### Fonctionnalités

- Tableau de bord commerçant et rôle dédié avec capacités limitées.
- Catalogue natif de produits, fiches produits, attributs métier et blocs Gutenberg dynamiques.
- Offres commerciales et anti-gaspillage avec dates et quantités de disponibilité.
- Profil établissement, informations publiques et référencement local de base.
- Demandes de contact et réservations, mini-CRM, notes internes et relances.
- Gestion interne des stocks, journal des ventes et déclarations de pertes avec exports CSV.
- Six démonstrations métier, import idempotent, mode de présentation et comparateur de vitrines.
- Intégration WooCommerce facultative ; le catalogue et les fonctions de gestion de base n'en dépendent pas.

### Fiabilité et sécurité

- Sérialisation des transitions de stock des réservations, ventes et pertes ; annulations protégées contre les doubles restaurations.
- Contrôle des mouvements inverses avant compensation du stock et idempotence des demandes répétées.
- Formulaires publics protégés par nonce, honeypot et quota temporaire par formulaire et adresse source.
- Exports CSV neutralisant les cellules susceptibles d'être interprétées comme des formules.
- Analyses CodeQL pour JavaScript/TypeScript et GitHub Actions, Semgrep pour PHP, ainsi que tests automatisés d'intégration WordPress.
- Packaging automatisé du plugin, du thème et du kit complet ; tag `v1.0.0` destiné à publier la release et ses archives.

### Limites connues

- Le journal des ventes est une déclaration manuelle : aucun paiement, remboursement, ticket de caisse ou calcul comptable n'est traité.
- Les commandes WooCommerce et les ventes externes ne sont pas synchronisées avec le stock interne.
- Les quantités des offres sont indépendantes du stock des produits.
- Une recette manuelle complète des parcours commerçant dans un navigateur réel reste nécessaire avant un déploiement commercial.
