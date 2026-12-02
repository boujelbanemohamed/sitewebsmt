# Modèle de contenu Drupal

Correspondance entre le site WordPress actuel et la structure Drupal cible.

## Types de contenu

| Type Drupal | Origine WordPress | Champs |
|---|---|---|
| `page` — Page | Pages Elementor | Titre, Sections (Paragraphs), Image d'en-tête, Métadonnées |
| `article` — Actualité | Articles | Titre, Chapô, Corps, Image, Catégorie, Étiquettes, Pièces jointes (appels d'offres), Date |
| `solution` — Solution | CPT `solutions` + ACF « Solution » | Titre, Accroche, Icône, Image, Corps, Sections (Paragraphs), Catégorie solution, Poids |
| `partenaire` — Partenaire | CPT `partenaire` | Nom, Logo, Lien, Catégorie partenaire, Pays, Poids |

## Taxonomies

| Vocabulaire | Origine | Termes |
|---|---|---|
| `categorie_article` | `category` | Actualités, Appel d'offres, Annonce, Évènements |
| `etiquette` | `article-tag` / `post_tag` | libres |
| `categorie_solution` | `categorie-solution` | 8 termes |
| `categorie_partenaire` | `categorie-partenaire` | Banques tunisiennes, Banques étrangères, Partenaires, Clients privatifs |
| `pays` | `pays-partenaire` | Algérie, Libye, Cap-Vert, Congo-Brazzaville, … |

## Composants de page (Paragraphs)

Un type de paragraphe par type de section Elementor, réutilisable sur toutes les pages.

| Paragraphe | Utilisé pour | Champs principaux |
|---|---|---|
| `hero` | Bannière d'accueil | Titre, mots animés (multiple), texte, boutons (liens), points forts (icône + libellé), image |
| `page_header` | En-tête des pages internes | Titre, fil d'Ariane (auto), image de fond |
| `key_figures` | Chiffres clés | Titre, chiffres (valeur + libellé, multiple), bouton |
| `availability` | Taux de disponibilité du switch | Titre, valeur, texte, image |
| `solutions_carousel` | Nos solutions | Titre, bouton (liste via Views) |
| `media_text` | Wallet, PIN Sender, Gouvernance… | Titre, texte, image ou vidéo, position (gauche/droite), bouton |
| `international` | Expertise à l'international | Titre, texte, pays (référence), slides |
| `news_tabs` | Actualités en onglets | Titre, catégories affichées (Views) |
| `cta` | Assistance / support | Titre, texte, bouton, image |
| `partners_carousel` | Partenaires et clients | Titre, catégories affichées (Views) |
| `faq` | Blocs FAQ | Titre, questions (question + réponse, multiple) |
| `text` | Pages légales, textes libres | Texte riche |
| `cards` | Grilles de cartes (Expertise) | Titre, cartes (icône, titre, texte, lien) |

## Listes (Views)

- Actualités (liste paginée + filtre par catégorie) — `/actualites`
- Appels d'offres
- Solutions — `/solutions`
- Partenaires par catégorie — `/partenaires`
- Blocs : carrousel solutions, dernières actualités, carrousel partenaires

## URLs

Les URLs actuelles sont conservées à l'identique (Pathauto) :

- Pages : `/[slug]`
- Solutions : `/solutions/[slug]`
- Articles : à aligner sur la structure WordPress actuelle, avec redirections 301 si elle change

## Multilingue (étape ultérieure)

Le site actuel n'existe qu'en français. Le multilingue FR (racine) / EN (`/en`) / AR (`/ar`, sens RTL) se fera avec les modules du cœur (Language, Content Translation, Interface Translation), après la mise en ligne du clone.
