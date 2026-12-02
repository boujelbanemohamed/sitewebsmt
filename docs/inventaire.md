# Inventaire du site WordPress actuel — monetiquetunisie.com

Relevé le 02/12/2026 depuis l'administration WordPress (lecture seule).

## Socle technique

- **Thème** : Hub Child 1.0 (enfant de Hub 7.0.1, Liquid Themes)
- **Constructeur** : Elementor 4.4.2 + PRO Elements 4.4.2 + Hub Elementor Addons 7.0.1 + Hub Core 7.0.1
- **Langue** : français uniquement (aucune extension multilingue)
- **Page d'accueil** : page statique « Accueil » (ID 2)

### Extensions

| Extension | Version | État | Équivalent Drupal |
|---|---|---|---|
| Advanced Custom Fields PRO | 6.8.12 | actif | Champs natifs (Field API) |
| Contact Form 7 | 6.2.6 | actif | Webform |
| Current Year, Symbols and IP Shortcode | 2.7 | actif | Twig (`'now'|date('Y')`) |
| Disable Comments | 2.9.2 | actif | Module Comment désactivé |
| Disable Gutenberg | 3.4 | actif | — |
| Elementor | 4.4.2 | actif | Paragraphs + thème `smt` |
| Hub Core / Hub Elementor Addons | 7.0.1 | actif | Thème `smt` |
| Intuitive Custom Post Order | 3.2.0 | actif | Champ « poids » / Draggableviews |
| Limit Login Attempts Reloaded | 3.4.10 | actif | Flood control (cœur) |
| LiteSpeed Cache | 7.9.4 | actif | Cache cœur (Page Cache, Dynamic Page Cache) |
| PRO Elements | 4.4.2 | actif | — (**fork non officiel d'Elementor Pro**) |
| Redirection | 5.10.1 | actif | Redirect (reprise des règles) |
| Search & Filter (+ extension Elementor) | 2.5.17 / 1.3.4 | inactif | Views + filtres exposés |
| Site Kit de Google | 1.193.0 | actif | Google Tag |
| Slider Revolution | 6.8.2 | actif | Composant « Slider » (Paragraphs) |
| Type Attribute Warnings Removal | 1.0 | actif | — |
| Under Construction | 5.83 | **actif** | Mode maintenance (cœur) |
| Wordfence Security | 9.1.1 | actif | Durcissement serveur + filtrage IP admin |
| WPS Hide Login | 1.9.20 | actif | Filtrage IP de `/user` |
| Yoast SEO | 28.9 | actif | Metatag + Simple XML Sitemap + Pathauto |

## Contenus

| Type | Nombre | Taxonomies / champs |
|---|---|---|
| Pages | 14 (13 publiées, 1 brouillon) | — |
| Articles | 15 | Catégories : Actualités (8), Appel d'offre (7), Annonce (0), Évènements (0) ; étiquettes « article-tag » |
| Solutions (CPT `solutions`) | 8 | Catégorie solution ; groupe ACF « Solution » (4 champs) |
| Partenaires (CPT `partenaire`) | 55 | Catégorie : Banques tunisiennes (24), Partenaires (15), Banques étrangères (12), Clients privatifs (3) ; Pays : Algérie (8), Libye (2), Cap-Vert (1), Congo-Brazzaville (1) |
| Médias | 269 | — |
| Modèles Elementor | 31 | En-tête, pied de page, modèles single/archive, sections réutilisables |

### Pages

| ID | Titre | Slug |
|---|---|---|
| 2 | Accueil | `/` |
| 8 | Monétique Tunisie | `/monetique-tunisie` |
| 10 | Expertise | `/expertise` |
| 1215 | Statistiques | `/statistiques` |
| 12 | Actualités | `/actualites` |
| 188 | Actualités & événements | `/actualites-evenements` |
| 186 | Partenaires | `/partenaires` |
| 183 | FAQ | `/faq` |
| 14 | Contact | `/contact` |
| 212 | Gouvernance | `/gouvernance` (**vide**) |
| 208 | Mentions légales | `/mentions-legales` |
| 210 | Protection des données | `/protection-des-donnees` |
| 214 | Cookies | `/cookies` |
| 3 | Privacy Policy | brouillon — à ne pas migrer |

### Solutions

| Titre | Slug |
|---|---|
| Carte bancaire | `/solutions/carte-bancaire` |
| Switch monétique | `/solutions/switch-monetique` |
| Switch mobile | `/solutions/switch-mobile` |
| Agrégateur de facturier | `/solutions/agregateur-de-facturier` |
| Certification | `/solutions/certification` |
| Sécurité, fraude et monitoring | `/solutions/securite-fraude-et-monitoring` |
| Hébergement des serveurs et des solutions technologiques | `/solutions/hebergement-securise` |
| Assistance et conseil | `/solutions/assitance-technique` (coquille dans le slug, à conserver pour les redirections) |

## Menus

- **Navigation menu** (principal) : Monétique Tunisie · Expertise · Solutions (sous-menu des 8 solutions) · Statistiques · Actualités · Contact
- **Mobile Menu** : identique au principal, avec les 8 solutions en sous-menu
- **Pied de page — Monétique Tunisie** : À propos · Partenaires · Statistiques
- **Pied de page — Expertise** : Monétique · E-commerce · Mobile payment · Sécurité · Formation & conseil (pointent tous vers `/expertise`)
- **Pied de page — Ressources** : liens à relever (liste tronquée lors de l'inventaire)
- **Pied de page — Contact** : Formulaire de contact · Coordonnées & plan d'accès
- **Pied de page — Bas** : Mentions légales · Sécurité (`/protection-des-donnees`) · Cookies

## Charte visuelle (kit global Elementor)

| Jeton | Valeur |
|---|---|
| Primaire | `#04437D` |
| Secondaire (jaune) | `#F3BC51` |
| Texte | `#063867` |
| Accent (cyan) | `#1BB2E8` |
| Bleu nuit | `#0A244E` |
| Vert | `#15A05E` |
| Rouge | `#F24747` |
| Police titres / texte | Inter Tight (600 / 400) |
| Police secondaire / accent | Inter (400 / 500) |

## Page d'accueil — sections

| # | Section | Widgets Elementor |
|---|---|---|
| 0 | Bannière « Solutions de paiement digital innovantes / fiables / sécurisées » | titre animé, texte, icônes, boutons |
| 1 | Chiffres clés | titres, bouton |
| 2 | Taux de disponibilité du switch national | titre, image |
| 3 | Nos solutions | carrousel des solutions (modèle #803) |
| 5 | Simplifier vos paiements avec le Wallet | titre, vidéo, image, bouton |
| 7 | Découvrez nos innovations | ancre, titre |
| 8 | PIN Sender | image, texte animé |
| 9 | Expertise à l'international | titre animé, bouton, Slider Revolution |
| 10 | Actualités | onglets + grille d'articles (modèle #1623) |
| 11 | Votre assistance à portée de main | CTA (modèle #1573) |
| 12 | Partenaires et clients | carrousel de logos (modèle #226) |

## Points d'attention

1. **PRO Elements** est une copie communautaire d'Elementor Pro, pas la version officielle : piste probable des alertes de sécurité remontées par la DSI.
2. **Under Construction** est actif : vérifier ce que voient les visiteurs non connectés.
3. La page **Gouvernance** est vide.
4. Les 4 champs du groupe ACF « Solution » restent à relever (groupe verrouillé au moment de l'inventaire).
5. Les règles du module **Redirection** sont à exporter pour être reprises dans Drupal (module Redirect).
