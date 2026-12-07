# LocalCommerce

Solution de digitalisation pour commerces indépendants, construite sur WordPress avec l'éditeur natif Gutenberg. Le projet vise à fournir un socle commun pour créer et administrer des sites adaptés à différents métiers : alimentation, mode, beauté, décoration, artisanat et services de proximité.

## Principes

- **Gutenberg natif** : aucun constructeur de pages propriétaire requis.
- **Séparation stricte** : les fonctionnalités métier résident dans le plugin ; la présentation réside dans le thème.
- **Données indépendantes du design** : changer de thème ne doit pas supprimer les contenus, produits ou offres.
- **Blocs et modèles réutilisables** : blocs Gutenberg personnalisés et Block Patterns par métier.
- **Évolution progressive** : commencer par un socle simple, puis ajouter catalogue, promotions, anti-gaspillage et suivi des pertes.

## Structure

```
wp-content/
  plugins/
    localcommerce-manager/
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
- WooCommerce facultatif pour le bloc de catalogue mis en avant.

## Installation locale

1. Installer WordPress dans un environnement local (par exemple Local, wp-env ou Docker).
2. Copier `wp-content/plugins/localcommerce-manager` dans le répertoire des extensions.
3. Copier `wp-content/themes/localcommerce-theme` dans le répertoire des thèmes.
4. Activer **LocalCommerce Manager** dans l'administration WordPress.
5. Activer **LocalCommerce** dans Apparence > Thèmes.
6. Installer et activer WooCommerce si le catalogue de produits doit être affiché.

## État du projet

Le dépôt démarre avec un premier socle technique : thème bloc compatible avec l'éditeur de site, plugin métier, type de contenu « Offre » et premier bloc dynamique de catalogue WooCommerce. Les fonctions de gestion commerciale, l'éditeur simplifié et les tableaux de bord restent à construire.

## Développement

Les modifications doivent préserver la compatibilité avec Gutenberg et les API WordPress. Toute nouvelle fonctionnalité doit être ajoutée au plugin lorsqu'elle concerne les données ou la logique métier, et au thème lorsqu'elle concerne uniquement la présentation.
