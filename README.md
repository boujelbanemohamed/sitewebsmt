# Site web Monétique Tunisie — Drupal 11

Reconstruction sous Drupal du site [monetiquetunisie.com](https://monetiquetunisie.com/) (actuellement WordPress + Elementor), visuellement identique au site actuel.

- `docs/inventaire.md` — inventaire du site WordPress actuel
- `docs/modele-contenu.md` — modèle de contenu Drupal cible
- `web/themes/custom/smt` — thème du site
- `recipes/smt_content` — recipe du modèle de contenu (types, taxonomies, champs, URLs)
- `recipes/smt_paragraphs` — recipe des composants de page (12 sections + 5 éléments)
- `config/sync` — configuration Drupal exportée

## Prérequis (poste de développement)

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) ou [OrbStack](https://orbstack.dev/)
- [DDEV](https://ddev.readthedocs.io/) : `brew install ddev/ddev/ddev`

## Installation locale

```bash
git clone https://github.com/boujelbanemohamed/sitewebsmt.git
cd sitewebsmt
ddev start
ddev composer install
ddev drush site:install standard --account-name=admin --site-name="Monétique Tunisie" --locale=fr -y
ddev drush theme:enable smt
ddev drush config:set system.theme default smt -y
ddev drush en admin_toolbar paragraphs pathauto redirect metatag webform -y
ddev drush recipe /var/www/html/recipes/smt_content
ddev drush recipe /var/www/html/recipes/smt_paragraphs
ddev drush cache:rebuild
ddev launch
```

Puis ajouter dans `web/sites/default/settings.php` (avant l'inclusion de `settings.ddev.php`) :

```php
$settings['config_sync_directory'] = '../config/sync';
```

La configuration exportée va ainsi dans `config/sync`, hors de la racine web et versionnée dans Git (même réglage à faire sur le serveur de production).

Le mot de passe admin est affiché à la fin de `site:install`.
Pour obtenir un lien de connexion : `ddev drush user:login`.

## Travail quotidien

```bash
ddev drush config:export -y   # après une modification de configuration dans l'admin
git add . && git commit -m "…"
```

## Mise en production (résumé)

Sur le serveur (Plesk / cPanel avec SSH) :

```bash
git pull
composer install --no-dev --optimize-autoloader
vendor/bin/drush deploy
```

La racine web du domaine doit pointer vers le dossier `web/`.

## Hébergement cible

- PHP 8.3 minimum
- MySQL 8.0+ ou MariaDB 10.6+
- Accès SSH avec Composer

## Migration du contenu WordPress

Le module `smt_migrate` reprend le contenu du site actuel, exporté depuis son API REST publique
(solutions, partenaires, actualités / appels d'offres, catégories, images et documents).
Les URLs du site actuel sont conservées (`/solutions/…`, articles à la racine).

```bash
bash scripts/export-wordpress.sh          # sur le Mac : exporte données + fichiers dans private/wp-export
ddev drush en smt_migrate -y
ddev drush migrate:status --tag=smt       # état des migrations
ddev drush migrate:import --tag=smt       # importer (relançable sans doublons)
ddev drush migrate:messages smt_articles  # voir les éventuels avertissements
ddev drush migrate:rollback --tag=smt     # tout annuler si besoin
```

Les pages construites avec Elementor (Accueil, Monétique Tunisie, Expertise…) ne sont pas
récupérables automatiquement : elles sont reconstruites avec les composants de page.
