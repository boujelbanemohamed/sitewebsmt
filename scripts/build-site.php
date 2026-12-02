<?php

/**
 * @file
 * Construit l'habillage et les pages du site à partir du site actuel :
 * menus, blocs du thème, page d'accueil en composants, pages de premier
 * niveau, icônes des solutions. Relançable sans doublons.
 *
 * Usage : ddev drush php:script scripts/build-site.php
 *
 * Prérequis : recipes smt_content et smt_paragraphs appliquées, migration
 * smt_migrate importée, export local à jour (bash scripts/export-wordpress.sh).
 */

declare(strict_types=1);

use Drupal\block\Entity\Block;
use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\field\Entity\FieldConfig;
use Drupal\menu_link_content\Entity\MenuLinkContent;
use Drupal\node\Entity\Node;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\smt_migrate\Plugin\migrate\process\RemoteFile;
use Drupal\system\Entity\Menu;

$etm = \Drupal::entityTypeManager();
$say = static fn(string $m) => print("• $m\n");

// ---------------------------------------------------------------------------
// 0. Modules nécessaires.
// ---------------------------------------------------------------------------
\Drupal::service('module_installer')->install(['block', 'menu_link_content', 'menu_ui', 'breakpoint']);

const WP = 'https://monetiquetunisie.com/wp-content/uploads/';

/** Importe un fichier du site actuel (copie locale d'abord) et renvoie son ID. */
function smt_file(string $path, string $dir = 'public://accueil'): ?int {
  return RemoteFile::import(WP . $path, $dir);
}

/** Crée un paragraphe et renvoie la référence à insérer dans un champ. */
function smt_p(string $type, array $values): array {
  foreach (['field_texte'] as $text) {
    if (isset($values[$text]) && is_string($values[$text])) {
      $values[$text] = ['value' => $values[$text], 'format' => 'full_html'];
    }
  }
  $p = Paragraph::create(['type' => $type] + $values);
  $p->save();
  return ['target_id' => $p->id(), 'target_revision_id' => $p->getRevisionId()];
}

/** Lien(s) pour un champ field_liens. */
function smt_links(array $links): array {
  $out = [];
  foreach ($links as $title => $path) {
    $uri = preg_match('~^https?://~', $path) ? $path : 'internal:' . $path;
    $out[] = ['uri' => $uri, 'title' => $title];
  }
  return $out;
}

/** Image pour un champ image. */
function smt_img(?int $fid, string $alt = ''): array {
  return $fid ? [['target_id' => $fid, 'alt' => $alt]] : [];
}

/** Retrouve (ou crée) une page par son alias et la met à jour. */
function smt_page(string $alias, string $title, array $sections = [], ?string $body = NULL): Node {
  $path = \Drupal::service('path_alias.manager')->getPathByAlias($alias);
  $node = NULL;
  if (preg_match('~^/node/(\d+)$~', $path, $m)) {
    $node = Node::load($m[1]);
  }
  if (!$node || $node->bundle() !== 'page') {
    $node = Node::create(['type' => 'page', 'uid' => 1, 'status' => 1]);
  }
  $node->setTitle($title);
  $node->set('field_sections', $sections);
  if ($body !== NULL) {
    $node->set('body', ['value' => $body, 'format' => 'full_html']);
  }
  $node->set('path', ['alias' => $alias, 'pathauto' => 0]);
  $node->save();
  return $node;
}

/** Retrouve un nœud par alias. */
function smt_node_by_alias(string $alias): ?Node {
  $path = \Drupal::service('path_alias.manager')->getPathByAlias($alias);
  return preg_match('~^/node/(\d+)$~', $path, $m) ? Node::load($m[1]) : NULL;
}

// ---------------------------------------------------------------------------
// 1. Vidéo de fond pour la bannière.
// ---------------------------------------------------------------------------
if (!FieldConfig::load('paragraph.hero.field_video')) {
  FieldConfig::create([
    'field_name' => 'field_video',
    'entity_type' => 'paragraph',
    'bundle' => 'hero',
    'label' => 'Vidéo de fond (YouTube ou Vimeo)',
    'settings' => ['title' => 0, 'link_type' => 17],
  ])->save();
  EntityFormDisplay::load('paragraph.hero.default')
    ?->setComponent('field_video', ['type' => 'link_default', 'weight' => 7])
    ->save();
  $say('Champ « Vidéo de fond » ajouté à la bannière');
}

// ---------------------------------------------------------------------------
// 2. Icônes des solutions (méga-menu du site actuel).
// ---------------------------------------------------------------------------
$icons = [
  'carte-bancaire' => '2024/04/credit-card-icon.svg',
  'switch-monetique' => '2024/04/switch-icon.svg',
  'switch-mobile' => '2024/04/switch-mobile-icon.svg',
  'agregateur-de-facturier' => '2024/04/paysmart-icon.svg',
  'certification' => '2024/04/certification-icon.svg',
  'securite-fraude-et-monitoring' => '2024/04/securite-fraude-et-monitoring-icon.svg',
  'hebergement-securise' => '2024/04/hebergement-securise-icon.svg',
  'assitance-technique' => '2024/04/assitance-technique-icons.svg',
];
$solutions = [];
foreach ($icons as $slug => $icon) {
  $node = smt_node_by_alias('/solutions/' . $slug);
  if (!$node) {
    continue;
  }
  $solutions[$slug] = $node;
  if ($fid = smt_file($icon, 'public://solutions/icones')) {
    $node->set('field_icone', [['target_id' => $fid, 'alt' => '']]);
    $node->save();
  }
}
$say(count($solutions) . ' solutions : icônes mises à jour');

// ---------------------------------------------------------------------------
// 3. Pages de premier niveau.
// ---------------------------------------------------------------------------
$todo = '<p><em>Contenu en cours de reprise depuis le site actuel.</em></p>';

// Catégories pour les listes.
$terms = static function (string $vid) use ($etm): array {
  $out = [];
  foreach ($etm->getStorage('taxonomy_term')->loadByProperties(['vid' => $vid]) as $t) {
    $out[$t->label()] = (int) $t->id();
  }
  return $out;
};
$cat_articles = $terms('categorie_article');
$cat_partenaires = $terms('categorie_partenaire');
$tabs = array_values(array_filter($cat_articles, static fn($id, $name) => preg_match('/actualit|appel/i', $name), ARRAY_FILTER_USE_BOTH));

smt_page('/solutions', 'Solutions', [
  smt_p('solutions_carousel', [
    'field_surtitre' => 'Solutions bancaires',
    'field_titre' => 'Nos solutions',
    'field_texte' => '<p>Monétique Tunisie accompagne les banques, les institutions financières et les fintechs avec des solutions de paiement digital fiables et sécurisées.</p>',
  ]),
]);
smt_page('/actualites', 'Actualités', [
  smt_p('news_tabs', [
    'field_titre' => 'Actualités et appels d’offres',
    'field_categories_article' => array_map(static fn($id) => ['target_id' => $id], $tabs),
    'field_nombre' => 12,
  ]),
]);
$partner_sections = [];
foreach (['Banques tunisiennes', 'Banques étrangères', 'Partenaires', 'Clients privatifs'] as $name) {
  if (isset($cat_partenaires[$name])) {
    $partner_sections[] = smt_p('partners_carousel', [
      'field_titre' => $name,
      'field_categories_partenaire' => [['target_id' => $cat_partenaires[$name]]],
    ]);
  }
}
smt_page('/partenaires', 'Partenaires', $partner_sections);
foreach ([
  '/monetique-tunisie' => 'Monétique Tunisie',
  '/expertise' => 'Expertise',
  '/statistiques' => 'Statistiques',
  '/faq' => 'FAQ',
  '/contact' => 'Contact',
  '/gouvernance' => 'Gouvernance',
  '/mentions-legales' => 'Mentions légales',
  '/protection-des-donnees' => 'Protection des données',
  '/cookies' => 'Cookies',
] as $alias => $title) {
  // Ne pas écraser une page déjà complétée.
  $existing = smt_node_by_alias($alias);
  if (!$existing) {
    smt_page($alias, $title, [], $todo);
  }
}
$say('Pages de premier niveau prêtes');

// ---------------------------------------------------------------------------
// 4. Page d'accueil (reprise du site actuel, section par section).
// ---------------------------------------------------------------------------
$home = smt_page('/accueil', 'Accueil', [
  smt_p('hero', [
    'field_titre' => 'Solutions de paiement digital',
    'field_mots_animes' => [['value' => 'innovantes'], ['value' => 'fiables'], ['value' => 'sécurisées']],
    'field_texte' => '<p>Nous accompagnons nos partenaires et clients dans leur croissance en leur fournissant des solutions de paiement de qualité supérieure, tout en contribuant au développement continu du paysage des paiements digitaux en Tunisie et en Afrique.</p>',
    'field_liens' => smt_links(['Nos solutions' => '/solutions', 'Expertise Monétique' => '/expertise', 'Innovations' => '/#innovations']),
    'field_elements' => [smt_p('point_fort', [
      'field_titre' => 'Leader des systèmes de paiement digital en Tunisie — Monétique Tunisie est le switch national monétique, mobile et agrégateur de facturier (Paysmart).',
    ])],
    'field_video' => [['uri' => 'https://www.youtube.com/watch?v=ux6knWTFiN4']],
  ]),
  smt_p('key_figures', [
    'field_titre' => 'Chiffres clés',
    'field_texte' => '<p>Septembre 2026</p>',
    'field_elements' => [
      smt_p('chiffre', ['field_valeur' => '135,6 M', 'field_titre' => 'Nombre d’opérations — ↑ 10,52 %']),
      smt_p('chiffre', ['field_valeur' => '6,4 M', 'field_titre' => 'Nombre de cartes bancaires — ↑ 10,99 %']),
      smt_p('chiffre', ['field_valeur' => '45 912', 'field_titre' => 'Nombre de TPE — ↑ 6,48 %']),
      smt_p('chiffre', ['field_valeur' => '719 000', 'field_titre' => 'Nombre de wallets']),
    ],
    'field_liens' => smt_links(['Statistiques' => '/statistiques']),
    'field_fond' => 'sombre',
  ]),
  smt_p('availability', [
    'field_titre' => 'Taux de disponibilité du switch national Monétique',
    'field_valeur' => '99,98 %',
    'field_texte' => '<p>Avril 2025</p>',
    'field_image' => smt_img(smt_file('2025/06/taux-de-disponibilite-du-switch-national-monetique.png'), 'Taux de disponibilité du switch national'),
  ]),
  smt_p('solutions_carousel', [
    'field_titre' => 'Nos solutions',
    'field_liens' => smt_links(['Toutes nos solutions' => '/solutions']),
  ]),
  smt_p('media_text', [
    'field_surtitre' => 'Innovations',
    'field_titre' => 'Simplifier vos paiements avec le Wallet',
    'field_liens' => smt_links(['Plus d’informations' => '/%D8%B3%D9%87%D9%91%D9%84-%D8%AE%D9%84%D8%A7%D8%B5%D8%A7%D8%AA%D9%83-%D9%85%D8%B9-%D8%A7%D9%84%D9%80-wallet']),
    'field_video' => [['uri' => 'https://player.vimeo.com/video/1057572276']],
    'field_position_media' => 'droite',
    'field_fond' => 'clair',
  ]),
  smt_p('media_text', [
    'field_surtitre' => 'Découvrez nos innovations',
    'field_titre' => 'PIN Sender : une solution rapide, sécurisée et écoresponsable',
    'field_texte' => '<p>Avec PIN Sender, Monétique Tunisie offre une alternative moderne et sécurisée à l’envoi traditionnel des codes PIN. Cette solution 100 % digitale permet la transmission instantanée du code confidentiel (PIN) par SMS dès la réception de la carte. En éliminant l’usage du papier et les contraintes logistiques, elle facilite l’accès au service tout en réduisant son impact sur l’environnement. Une solution innovante qui allie performance, modernité et engagement responsable.</p>',
    'field_image' => smt_img(smt_file('2025/06/Pin-sender-1.jpg'), 'PIN Sender'),
    'field_position_media' => 'droite',
    'field_fond' => 'blanc',
  ]),
  smt_p('media_text', [
    'field_titre' => 'SoftPOS',
    'field_texte' => '<p>Le SoftPos, également connu sous le nom de Tap to Pay ou Tap to Phone, est une solution basée sur un logiciel qui s’exécute sur des appareils permettant de transformer les smartphones et tablettes Android compatibles NFC en terminaux d’acceptation de paiement. Il représente une avancée significative dans le domaine des transactions électroniques, contrairement aux TPE classiques.</p>',
    'field_image' => smt_img(smt_file('2024/12/SoftPOS-2.png'), 'SoftPOS'),
    'field_position_media' => 'gauche',
    'field_fond' => 'blanc',
  ]),
  smt_p('media_text', [
    'field_titre' => 'Payfac',
    'field_texte' => '<p>Un facilitateur de paiement, également appelé PayFac, est un prestataire de services qui permet aux commerçants de traiter les paiements par carte bancaire de manière rapide, efficace et sécurisée. Il agit comme un intermédiaire entre ses clients et les institutions financières. Il propose une solution de paiement facilement intégrable aux plateformes et aux systèmes de gestion existants.</p>',
    'field_image' => smt_img(smt_file('2024/11/Payfac-2.jpg'), 'Payfac'),
    'field_position_media' => 'droite',
    'field_fond' => 'blanc',
  ]),
  smt_p('international', [
    'field_surtitre' => 'Monétique Tunisie',
    'field_titre' => 'Expertise à l’international',
    'field_texte' => '<p>Monétique Tunisie dispose d’une expertise « monétique » particulièrement développée qu’elle a su mettre à profit de projets à forte valeur ajoutée, en Tunisie mais également au Maghreb (Algérie, Libye, Mauritanie) et en Afrique (Rwanda, Congo, Cap-Vert).</p><p>Monétique Tunisie est idéalement placée pour offrir des solutions parfaitement intégrées permettant de garantir un haut niveau de performance et de sécurité totale. Ainsi, Monétique Tunisie est partenaire de 14 banques africaines.</p>',
    'field_liens' => smt_links(['Découvrez nos expertises' => '/expertise']),
  ]),
  smt_p('news_tabs', [
    'field_titre' => 'Actualités',
    'field_categories_article' => array_map(static fn($id) => ['target_id' => $id], $tabs),
    'field_nombre' => 3,
    'field_liens' => smt_links(['Toutes les actualités' => '/actualites']),
  ]),
  smt_p('cta', [
    'field_surtitre' => 'Support client',
    'field_titre' => 'Votre assistance à portée de main',
    'field_texte' => '<p>Notre centre d’appel est à votre disposition pour répondre à toutes vos questions, vos demandes d’informations et vos besoins d’assistance technique. Nous sommes disponibles toute la semaine, 7j/7 et 24h/24.</p><p><strong>Adresse</strong> : Centre urbain Nord, Sana Center, bloc C – 1082 Tunis<br><strong>E-mail</strong> : <a href="mailto:direction.commerciale@monetiquetunisie.com">direction.commerciale@monetiquetunisie.com</a><br><strong>Numéro vert</strong> : <a href="tel:+21680100115">+216 80 100 115</a></p>',
    'field_liens' => smt_links(['Nous contacter' => '/contact']),
    'field_image' => smt_img(smt_file('2024/05/support-client.png.webp'), 'Support client'),
    'field_fond' => 'clair',
  ]),
  smt_p('partners_carousel', [
    'field_titre' => 'Partenaires et clients',
    'field_liens' => smt_links(['Tous nos partenaires' => '/partenaires']),
  ]),
]);
\Drupal::configFactory()->getEditable('system.site')
  ->set('page.front', '/node/' . $home->id())
  ->set('name', 'Monétique Tunisie')
  ->set('slogan', 'Solutions de paiement digital innovantes, fiables, sécurisées')
  ->save();
$say('Page d\'accueil construite (12 sections) et définie comme page d\'accueil du site');

// ---------------------------------------------------------------------------
// 5. Menus.
// ---------------------------------------------------------------------------
$solution_links = [];
foreach ($solutions as $slug => $node) {
  $solution_links[$node->label()] = '/solutions/' . $slug;
}

$menus = [
  'main' => ['Navigation principale', [
    'Monétique Tunisie' => '/monetique-tunisie',
    'Expertise' => '/expertise',
    'Solutions' => ['/solutions', $solution_links],
    'Statistiques' => '/statistiques',
    'Actualités' => '/actualites',
    'Contact' => '/contact',
  ]],
  'footer-mt' => ['Monétique Tunisie', [
    'À propos' => '/monetique-tunisie',
    'Partenaires' => '/partenaires',
    'Statistiques' => '/statistiques',
    'Gouvernance' => '/gouvernance',
  ]],
  'footer-expertise' => ['Expertise', [
    'Monétique' => '/expertise',
    'E-commerce' => '/expertise#e-commerce',
    'Mobile payment' => '/expertise#mobile-payment',
    'Sécurité' => '/expertise#securite',
    'Formation & conseil' => '/expertise#formation-conseil',
  ]],
  'footer-solutions' => ['Solutions bancaires', $solution_links],
  'footer-ressources' => ['Actualités', [
    'Publications et évènements' => '/actualites',
    'Appels d’offres' => '/actualites',
    'FAQ' => '/faq',
  ]],
  'footer-contact' => ['Contact', [
    'Formulaire de contact' => '/contact',
    'Coordonnées & plan d’accès' => '/contact#coordonnees',
  ]],
  'footer' => ['Pied de page', [
    'Mentions légales' => '/mentions-legales',
    'Sécurité' => '/protection-des-donnees',
    'Cookies' => '/cookies',
  ]],
];

$link_storage = $etm->getStorage('menu_link_content');
foreach ($menus as $menu_id => [$label, $items]) {
  if (!Menu::load($menu_id)) {
    Menu::create(['id' => $menu_id, 'label' => $label, 'description' => 'Menu du site Monétique Tunisie'])->save();
  }
  // Repartir d'un menu vide (relançable).
  $link_storage->delete($link_storage->loadByProperties(['menu_name' => $menu_id]));
  $weight = 0;
  foreach ($items as $title => $target) {
    $children = [];
    if (is_array($target)) {
      [$target, $children] = $target;
    }
    $parent = MenuLinkContent::create([
      'title' => $title,
      'link' => ['uri' => 'internal:' . $target],
      'menu_name' => $menu_id,
      'weight' => $weight++,
      'expanded' => (bool) $children,
    ]);
    $parent->save();
    $cw = 0;
    foreach ($children as $ctitle => $ctarget) {
      MenuLinkContent::create([
        'title' => $ctitle,
        'link' => ['uri' => 'internal:' . $ctarget],
        'menu_name' => $menu_id,
        'parent' => 'menu_link_content:' . $parent->uuid(),
        'weight' => $cw++,
      ])->save();
    }
  }
}
$say(count($menus) . ' menus construits');

// ---------------------------------------------------------------------------
// 6. Blocs du thème SMT.
// ---------------------------------------------------------------------------
$place = [
  'smt_main_menu' => ['primary_menu', 0],
  'smt_breadcrumbs' => ['breadcrumb', 0],
  'smt_messages' => ['highlighted', 0],
  'smt_page_title' => ['content', -20],
  'smt_primary_local_tasks' => ['content', -19],
  'smt_secondary_local_tasks' => ['content', -18],
  'smt_primary_admin_actions' => ['content', -17],
  'smt_help' => ['content', -16],
  'smt_content' => ['content', 0],
];
$disable = ['smt_site_branding', 'smt_account_menu', 'smt_powered'];
foreach ($etm->getStorage('block')->loadByProperties(['theme' => 'smt']) as $id => $block) {
  if (isset($place[$id])) {
    $block->setRegion($place[$id][0])->setWeight($place[$id][1])->enable();
    if ($id === 'smt_main_menu') {
      $block->set('settings', ['level' => 1, 'depth' => 2, 'expand_all_items' => TRUE] + $block->get('settings'));
    }
    $block->save();
  }
  elseif (in_array($id, $disable, TRUE)) {
    $block->disable()->save();
  }
}
// Le titre est déjà porté par la bannière sur l'accueil.
if ($title_block = Block::load('smt_page_title')) {
  $title_block->setVisibilityConfig('request_path', ['id' => 'request_path', 'pages' => '<front>', 'negate' => TRUE]);
  $title_block->save();
}
// Menus du pied de page.
$footer_blocks = [
  'footer-mt' => ['footer_first', 'Monétique Tunisie', 'visible'],
  'footer-expertise' => ['footer_second', 'Expertise', 'visible'],
  'footer-solutions' => ['footer_third', 'Solutions bancaires', 'visible'],
  'footer-ressources' => ['footer_fourth', 'Actualités', 'visible'],
  'footer-contact' => ['footer_fifth', 'Contact', 'visible'],
  'footer' => ['footer_bottom', 'Liens légaux', '0'],
];
foreach ($footer_blocks as $menu_id => [$region, $label, $display]) {
  $id = 'smt_menu_' . str_replace('-', '_', $menu_id);
  $block = Block::load($id) ?? Block::create([
    'id' => $id,
    'theme' => 'smt',
    'plugin' => 'system_menu_block:' . $menu_id,
  ]);
  $block->setRegion($region);
  $block->set('settings', [
    'id' => 'system_menu_block:' . $menu_id,
    'label' => $label,
    'label_display' => $display,
    'provider' => 'system',
    'level' => 1,
    'depth' => 1,
    'expand_all_items' => FALSE,
  ]);
  $block->enable()->save();
}
$say('Blocs du thème placés (menu principal, pied de page, fil d\'Ariane)');

// ---------------------------------------------------------------------------
// 7. Badges du pied de page (copiés dans le thème, à versionner).
// ---------------------------------------------------------------------------
$theme_images = DRUPAL_ROOT . '/themes/custom/smt/images';
@mkdir($theme_images, 0775, TRUE);
foreach (['2024/04/pci-dss.svg', '2024/04/ServiceProviderBadge-1.png'] as $badge) {
  $src = DRUPAL_ROOT . '/../private/wp-export/uploads/' . $badge;
  if (is_file($src)) {
    copy($src, $theme_images . '/' . basename($badge));
  }
}
$say('Badges PCI DSS / Visa copiés dans le thème (web/themes/custom/smt/images)');

drupal_flush_all_caches();
$say('Terminé. Page d\'accueil : /');
