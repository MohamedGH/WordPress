# Politique de sécurité LocalCommerce

## Versions prises en charge

La version publiée la plus récente de LocalCommerce Manager est la seule version couverte par les correctifs de sécurité. Mets à jour le plugin et le thème depuis les archives publiées par le dépôt avant de signaler un problème.

## Signaler une vulnérabilité

Ne publie pas de preuve de concept exploitable, de données personnelles, de jetons ou de secrets dans une issue publique.

Utilise la fonction **Report a vulnerability** de l'onglet **Security** du dépôt GitHub lorsqu'elle est activée. Si elle n'est pas disponible, contacte les mainteneurs de manière privée sur GitHub pour convenir d'un canal de transmission. Fournis la version concernée, les prérequis, l'impact observé et des étapes de reproduction minimales. N'inclus pas de données réelles de clients.

## Mesures de protection intégrées

- Les actions d'administration LocalCommerce contrôlent les capacités WordPress et valident les nonces avant les modifications.
- Les demandes publiques utilisent un nonce WordPress, un champ honeypot et un quota temporaire de cinq soumissions par formulaire et adresse source sur quinze minutes. Le compteur est sérialisé par un verrou atomique et récupère les verrous abandonnés. L'adresse source est transformée en HMAC avec le sel WordPress ; elle n'est pas stockée en clair. Le filtre `localcommerce_public_submission_source_ip` permet d'intégrer une résolution d'IP client derrière un proxy uniquement si la chaîne de confiance est vérifiée.
- Les demandes clients, les ventes, les pertes et les mouvements de stock sont enregistrés dans des contenus privés.
- Les exports CSV neutralisent les valeurs qui pourraient être interprétées comme des formules par les tableurs.
- Les tests GitHub Actions contrôlent la syntaxe PHP, JavaScript, JSON, YAML, le JavaScript embarqué du présentateur, les scénarios d'intégration WordPress et l'absence de capacités d'administration sensibles sur le rôle Commerçant.
- CodeQL analyse JavaScript/TypeScript et les workflows GitHub Actions avec les requêtes de sécurité étendues. Semgrep analyse le PHP avec les règles communautaires PHP et security-audit ; les résultats SARIF sont publiés dans GitHub code scanning. Ces analyses se lancent à chaque push/PR sur `main` et chaque semaine.

### Résultats Semgrep examinés pour la v1.0

Le scan de préparation de la v1.0 a signalé quatre occurrences de la règle `php.lang.security.injection.echoed-request.echoed-request`. Elles ont été examinées individuellement : la pagination est filtrée par `wp_kses_post()`, les URL d'export et d'annulation sont échappées par `esc_url()`, et le JavaScript d'attribut est échappé par `esc_js()`. Ces quatre occurrences sont des faux positifs de cette règle générique, pas des sorties brutes de paramètres HTTP. La règle reste activée ; toute nouvelle occurrence doit être réexaminée dans son contexte et ne doit pas être ignorée en bloc.

Ces mesures ne remplacent pas la sécurité de l'hébergement ni les protections réseau.

## Recommandations de déploiement

- Utilise HTTPS sur le site et l'administration.
- Maintiens WordPress, PHP, les extensions, le thème et les actions GitHub à jour. Au 10 décembre 2026, PHP 8.1 est en fin de vie depuis le 31 décembre 2025 et PHP 8.2 ne reçoit des correctifs de sécurité que jusqu'au 31 décembre 2026. PHP 8.3 et 8.4 ne reçoivent plus que des correctifs de sécurité ; PHP 8.5 et 8.6 bénéficient encore du support actif. Privilégie PHP 8.5 ou 8.6 et applique chaque correctif de sécurité. Le minimum PHP déclaré par le plugin décrit sa compatibilité technique, pas une version serveur recommandée.
- Attribue le rôle Commerçant uniquement aux personnes autorisées et réserve les comptes Administrateur à la maintenance.
- Protège les comptes privilégiés avec l'authentification multifacteur.
- Protège la branche `main` par une règle ou un ruleset : exiger une PR, les contrôles `WordPress checks` et `CodeQL / Semgrep`, empêcher les force-push et suppressions, et exiger une revue lorsque plusieurs mainteneurs interviennent.
- Configure les proxys de confiance au niveau de l'hébergement ; ne fais pas confiance à un en-tête X-Forwarded-For fourni directement par un visiteur.
- Effectue des sauvegardes testées de la base et des fichiers avant chaque mise à jour.
- Ne stocke aucun mot de passe, clé API ou secret d'hébergement dans le dépôt Git.
- Publie une politique de confidentialité et définis une durée de conservation des demandes clients.
- Sur les sites à trafic élevé, ajoute une limitation de débit au niveau du CDN/WAF et surveille les volumes de soumissions et d'e-mails.
