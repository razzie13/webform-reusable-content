<?php

namespace Drupal\webform_reusable_content\Element;

use Drupal\Core\Render\Element\RenderElementBase;

/**
 * Provides a form element for reusable content.
 *
 * @FormElement("reusable_content")
 */
class ReusableContent extends RenderElementBase {

  /**
   * {@inheritdoc}
   */
  public function getInfo() {
    return [
      '#reusable_content_id' => NULL,
      '#pre_render' => [
        [static::class, 'preRenderContent'],
      ],
    ];
  }

  /**
   * Pre-render callback: renders the reusable content from config.
   */
  public static function preRenderContent($element) {
    $content_id = $element['#reusable_content_id'] ?? NULL;
    if (!$content_id) {
      return $element;
    }

    $config = \Drupal::config('webform_reusable_content.settings');
    $items = $config->get('items') ?? [];
    $item = $items[$content_id] ?? NULL;

    if ($item && !empty($item['content']['value'])) {
      $element['content'] = [
        '#type' => 'processed_text',
        '#text' => $item['content']['value'],
        '#format' => $item['content']['format'] ?? 'basic_html',
      ];
    }

    if (!isset($element['#name']) && isset($element['#webform_key'])) {
      $element['#name'] = $element['#webform_key'];
    }

    return $element;
  }

}
