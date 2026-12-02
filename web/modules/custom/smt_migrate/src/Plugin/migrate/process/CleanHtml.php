<?php

declare(strict_types=1);

namespace Drupal\smt_migrate\Plugin\migrate\process;

use Drupal\migrate\Attribute\MigrateProcess;
use Drupal\migrate\MigrateExecutableInterface;
use Drupal\migrate\ProcessPluginBase;
use Drupal\migrate\Row;

/**
 * Nettoie le HTML généré par Elementor et rapatrie les fichiers liés.
 *
 * - supprime scripts, styles, SVG, formulaires et balises techniques ;
 * - transforme les blocs de texte d'Elementor (div) en paragraphes ;
 * - ne garde que les balises de mise en forme utiles et les attributs sûrs ;
 * - télécharge les images et documents de wp-content/uploads et réécrit
 *   leurs liens vers les fichiers Drupal ;
 * - supprime les doublons consécutifs (versions mobile / bureau d'Elementor).
 *
 * @code
 * body/value:
 *   plugin: smt_clean_html
 *   source: content
 *   files_directory: 'public://wp'   # optionnel
 * @endcode
 */
#[MigrateProcess('smt_clean_html')]
class CleanHtml extends ProcessPluginBase {

  /**
   * Balises conservées telles quelles.
   */
  const KEEP = [
    'p', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'strong', 'b', 'em', 'i', 'u',
    'a', 'img', 'br', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'blockquote',
    'figure', 'figcaption', 'sup', 'sub',
  ];

  /**
   * Balises supprimées avec tout leur contenu.
   */
  const DROP = ['script', 'style', 'noscript', 'svg', 'form', 'input', 'button', 'select', 'textarea', 'iframe', 'video', 'audio', 'template', 'link', 'meta'];

  /**
   * Attributs autorisés par balise.
   */
  const ATTRIBUTES = [
    'a' => ['href', 'title'],
    'img' => ['src', 'alt', 'width', 'height'],
    'td' => ['colspan', 'rowspan'],
    'th' => ['colspan', 'rowspan'],
  ];

  /**
   * Conteneurs de type bloc susceptibles de porter du texte direct.
   */
  const BLOCKS = ['div', 'section', 'article', 'header', 'footer', 'aside', 'main', 'nav'];

  /**
   * {@inheritdoc}
   */
  public function transform($value, MigrateExecutableInterface $migrate_executable, Row $row, $destination_property) {
    if (!is_string($value) || trim($value) === '') {
      return '';
    }
    $directory = $this->configuration['files_directory'] ?? 'public://wp';

    $doc = new \DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(TRUE);
    $doc->loadHTML('<?xml encoding="UTF-8"><div id="smt-root">' . $value . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $root = $doc->getElementById('smt-root') ?? $doc->documentElement;

    // 1. Supprimer les éléments techniques.
    foreach (self::DROP as $tag) {
      foreach (iterator_to_array($doc->getElementsByTagName($tag)) as $node) {
        $node->parentNode?->removeChild($node);
      }
    }

    // 2. Titres de niveau 1 → niveau 2 (le titre de page est déjà un h1).
    foreach (iterator_to_array($doc->getElementsByTagName('h1')) as $h1) {
      $this->rename($h1, 'h2');
    }

    // 3. Conteneurs portant du texte direct → paragraphes.
    $xpath = new \DOMXPath($doc);
    $blocks = $xpath->query('//' . implode(' | //', self::BLOCKS));
    $list = iterator_to_array($blocks);
    foreach (array_reverse($list) as $el) {
      if ($el === $root) {
        continue;
      }
      if ($this->hasDirectText($el) && !$this->hasBlockChild($el)) {
        $this->rename($el, 'p');
      }
    }

    // 4. Déballer toutes les balises non conservées, nettoyer les attributs.
    $this->clean($root, $directory);

    // 5. Regrouper le texte et les éléments en ligne isolés dans des
    // paragraphes, supprimer les paragraphes vides et les doublons
    // (Elementor répète souvent un bloc pour mobile et bureau).
    $inline = ['a', 'img', 'strong', 'b', 'em', 'i', 'u', 'br', 'sup', 'sub'];
    $chunks = [];
    $buffer = '';
    foreach (iterator_to_array($root->childNodes) as $child) {
      $is_inline = $child instanceof \DOMText || ($child instanceof \DOMElement && in_array(strtolower($child->tagName), $inline, TRUE));
      if ($is_inline) {
        $buffer .= $doc->saveHTML($child);
        continue;
      }
      if (trim(strip_tags($buffer, '<img>')) !== '') {
        $chunks[] = '<p>' . trim($buffer) . '</p>';
      }
      $buffer = '';
      $chunks[] = trim($doc->saveHTML($child));
    }
    if (trim(strip_tags($buffer, '<img>')) !== '') {
      $chunks[] = '<p>' . trim($buffer) . '</p>';
    }

    $html = '';
    $seen = [];
    foreach ($chunks as $chunk) {
      if ($chunk === '' || preg_match('~^<p>(\s|&nbsp;|\xC2\xA0|<br\s*/?>)*</p>$~u', $chunk)) {
        continue;
      }
      $key = md5($chunk);
      if (isset($seen[$key]) && mb_strlen(strip_tags($chunk)) > 40) {
        continue;
      }
      $seen[$key] = TRUE;
      $html .= $chunk . "\n";
    }
    return trim($html);
  }

  /**
   * Nettoie récursivement un nœud.
   */
  protected function clean(\DOMNode $node, string $directory): void {
    foreach (iterator_to_array($node->childNodes) as $child) {
      if ($child instanceof \DOMComment) {
        $node->removeChild($child);
        continue;
      }
      if (!$child instanceof \DOMElement) {
        continue;
      }
      $this->clean($child, $directory);
      $tag = strtolower($child->tagName);
      if (!in_array($tag, self::KEEP, TRUE)) {
        // Déballer : remplacer l'élément par ses enfants.
        while ($child->firstChild) {
          $node->insertBefore($child->firstChild, $child);
        }
        $node->removeChild($child);
        continue;
      }
      // Attributs.
      $allowed = self::ATTRIBUTES[$tag] ?? [];
      foreach (iterator_to_array($child->attributes) as $attr) {
        if (!in_array($attr->name, $allowed, TRUE)) {
          $child->removeAttribute($attr->name);
        }
      }
      // Images : version d'origine (sans suffixe -300x200) et rapatriement.
      if ($tag === 'img') {
        $src = $child->getAttribute('data-src') ?: $child->getAttribute('src');
        if ($src === '' || str_starts_with($src, 'data:')) {
          $node->removeChild($child);
          continue;
        }
        $child->setAttribute('src', $this->localUrl($src, $directory));
        $child->removeAttribute('width');
        $child->removeAttribute('height');
      }
      if ($tag === 'a' && $child->hasAttribute('href')) {
        $child->setAttribute('href', $this->localUrl($child->getAttribute('href'), $directory));
      }
    }
  }

  /**
   * Remplace une URL wp-content/uploads par l'URL du fichier Drupal importé.
   */
  protected function localUrl(string $url, string $directory): string {
    if (!preg_match('~^(?:https?://(?:www\.)?monetiquetunisie\.com)?/wp-content/uploads/(\d{4})/(\d{2})/~i', $url, $m)) {
      // Liens internes absolus → relatifs.
      return preg_replace('~^https?://(?:www\.)?monetiquetunisie\.com(?=/|$)~i', '', $url) ?: '/';
    }
    $absolute = str_starts_with($url, 'http') ? $url : 'https://monetiquetunisie.com' . $url;
    $fid = RemoteFile::import($absolute, $directory . '/' . $m[1] . '-' . $m[2]);
    if ($fid === NULL) {
      return $url;
    }
    $file = \Drupal::entityTypeManager()->getStorage('file')->load($fid);
    return \Drupal::service('file_url_generator')->generateString($file->getFileUri());
  }

  /**
   * Renomme un élément en conservant ses enfants.
   */
  protected function rename(\DOMElement $el, string $tag): \DOMElement {
    $new = $el->ownerDocument->createElement($tag);
    while ($el->firstChild) {
      $new->appendChild($el->firstChild);
    }
    $el->parentNode->replaceChild($new, $el);
    return $new;
  }

  /**
   * L'élément contient-il du texte directement (hors balises enfants) ?
   */
  protected function hasDirectText(\DOMElement $el): bool {
    foreach ($el->childNodes as $child) {
      if ($child instanceof \DOMText && trim($child->textContent) !== '') {
        return TRUE;
      }
    }
    return FALSE;
  }

  /**
   * L'élément contient-il un enfant de type bloc ?
   */
  protected function hasBlockChild(\DOMElement $el): bool {
    $blocks = array_merge(self::BLOCKS, ['p', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'table', 'blockquote', 'figure']);
    foreach ($el->getElementsByTagName('*') as $child) {
      if (in_array(strtolower($child->tagName), $blocks, TRUE)) {
        return TRUE;
      }
    }
    return FALSE;
  }

}
