<?php

namespace Drupal\webform_reusable_content\Plugin\Derivative;

use Drupal\Component\Plugin\Derivative\DeriverBase;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Plugin\Discovery\ContainerDeriverInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Derives webform element plugins from configured reusable content items.
 */
class ReusableContentDeriver extends DeriverBase implements ContainerDeriverInterface {

  use StringTranslationTrait;

  /**
   * The config factory.
   */
  protected ConfigFactoryInterface $configFactory;

  /**
   * Constructs a ReusableContentDeriver.
   */
  public function __construct(ConfigFactoryInterface $config_factory) {
    $this->configFactory = $config_factory;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, $base_plugin_id) {
    return new static($container->get('config.factory'));
  }

  /**
   * {@inheritdoc}
   */
  public function getDerivativeDefinitions($base_plugin_definition) {
    $config = $this->configFactory->get('webform_reusable_content.settings');
    $items = $config->get('items') ?? [];

    foreach ($items as $id => $item) {
      if (!empty($item['title'])) {
        $this->derivatives[$id] = $base_plugin_definition;
        $this->derivatives[$id]['label'] = $item['title'];
        $this->derivatives[$id]['description'] = $this->t('Displays the centrally managed "@title" content. Edit at /admin/structure/webform/config.', ['@title' => $item['title']]);
      }
    }

    return $this->derivatives;
  }

}
