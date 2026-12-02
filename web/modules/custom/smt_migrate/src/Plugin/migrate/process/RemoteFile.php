<?php

declare(strict_types=1);

namespace Drupal\smt_migrate\Plugin\migrate\process;

use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\migrate\Attribute\MigrateProcess;
use Drupal\migrate\MigrateExecutableInterface;
use Drupal\migrate\ProcessPluginBase;
use Drupal\migrate\Row;

/**
 * Télécharge un fichier distant et renvoie l'ID de l'entité fichier.
 *
 * Réutilise le fichier s'il a déjà été importé (même URI), ce qui permet de
 * relancer la migration sans doublons.
 *
 * Exemple :
 * @code
 * field_logo/target_id:
 *   plugin: smt_remote_file
 *   source: logo
 *   destination: 'public://partenaires'
 * @endcode
 */
#[MigrateProcess('smt_remote_file')]
class RemoteFile extends ProcessPluginBase {

  /**
   * {@inheritdoc}
   */
  public function transform($value, MigrateExecutableInterface $migrate_executable, Row $row, $destination_property) {
    if (empty($value) || !is_string($value)) {
      return NULL;
    }
    $directory = $this->configuration['destination'] ?? 'public://wp';
    $fid = static::import($value, $directory);
    if ($fid === NULL) {
      $migrate_executable->saveMessage(sprintf('Fichier non récupéré : %s', $value));
    }
    return $fid;
  }

  /**
   * Importe une URL distante dans un dossier et renvoie l'ID du fichier.
   */
  public static function import(string $url, string $directory): ?int {
    $url = strtok($url, '?#');
    $filename = rawurldecode(basename((string) parse_url($url, PHP_URL_PATH)));
    if ($filename === '') {
      return NULL;
    }
    /** @var \Drupal\Core\File\FileSystemInterface $file_system */
    $file_system = \Drupal::service('file_system');
    $filename = $file_system->basename(preg_replace('/[^\w.\-]+/u', '-', $filename));
    $uri = rtrim($directory, '/') . '/' . $filename;

    $storage = \Drupal::entityTypeManager()->getStorage('file');
    $existing = $storage->loadByProperties(['uri' => $uri]);
    if ($existing) {
      return (int) reset($existing)->id();
    }

    // Copie locale produite par scripts/export-wordpress.sh, sinon téléchargement.
    $data = NULL;
    if (preg_match('~/wp-content/uploads/(.+)$~', $url, $m)) {
      $local = DRUPAL_ROOT . '/../private/wp-export/uploads/' . rawurldecode($m[1]);
      if (is_file($local)) {
        $data = file_get_contents($local);
      }
    }
    if ($data === NULL) {
      try {
        $response = \Drupal::httpClient()->get($url, ['timeout' => 60]);
        $data = (string) $response->getBody();
      }
      catch (\Throwable $e) {
        \Drupal::logger('smt_migrate')->warning('Fichier introuvable : @url (@msg)', ['@url' => $url, '@msg' => $e->getMessage()]);
        return NULL;
      }
    }

    $file_system->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);
    $file = \Drupal::service('file.repository')->writeData($data, $uri, FileExists::Replace);
    $file->setPermanent();
    $file->save();
    return (int) $file->id();
  }

}
