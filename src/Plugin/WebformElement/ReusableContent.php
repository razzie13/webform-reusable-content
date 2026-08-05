<?php

namespace Drupal\webform_reusable_content\Plugin\WebformElement;

use Drupal\Core\Form\FormStateInterface;
use Drupal\webform\Plugin\WebformElementBase;
use Drupal\webform\WebformSubmissionInterface;

/**
 * Provides a 'reusable_content' webform element.
 *
 * @WebformElement(
 *   id = "reusable_content",
 *   label = @Translation("Reusable content"),
 *   description = @Translation("Displays centrally managed reusable content."),
 *   category = @Translation("Reusable content"),
 *   deriver = "Drupal\webform_reusable_content\Plugin\Derivative\ReusableContentDeriver",
 * )
 */
class ReusableContent extends WebformElementBase {

  /**
   * {@inheritdoc}
   */
  protected function defineDefaultProperties() {
    $properties = parent::defineDefaultProperties();
    unset($properties['required']);
    unset($properties['required_error']);

    // Default the title to the configured item's title.
    $derivative_id = $this->getDerivativeId();
    if ($derivative_id) {
      $config = \Drupal::config('webform_reusable_content.settings');
      $items = $config->get('items') ?? [];
      if (!empty($items[$derivative_id]['title'])) {
        $properties['title'] = $items[$derivative_id]['title'];
      }
    }

    return $properties;
  }

  /**
   * {@inheritdoc}
   */
  public function isInput(array $element) {
    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function isContainer(array $element) {
    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function getRelatedTypes(array $element) {
    return [];
  }

  /**
   * {@inheritdoc}
   */
  public function getPluginLabel() {
    $route_name = \Drupal::routeMatch()->getRouteName() ?? '';
    // On the webform build page, show generic type label.
    if ($route_name === 'entity.webform.edit_form') {
      return $this->t('Reusable content');
    }
    // Everywhere else (element picker modal, etc.), show the item-specific title.
    return $this->pluginDefinition['label'];
  }

  public function getItemDefaultFormat() {
    return NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function prepare(array &$element, WebformSubmissionInterface $webform_submission = NULL) {
    $element['#type'] = 'reusable_content';
    $element['#reusable_content_id'] = $this->getDerivativeId();
    parent::prepare($element, $webform_submission);
  }

  /**
   * {@inheritdoc}
   */
  public function form(array $form, FormStateInterface $form_state) {
    $form = parent::form($form, $form_state);

    if (isset($form['validation']['required'])) {
      $form['validation']['required']['#access'] = FALSE;
    }

    $derivative_id = $this->getDerivativeId();
    $config = \Drupal::config('webform_reusable_content.settings');
    $items = $config->get('items') ?? [];
    $item = $items[$derivative_id] ?? NULL;
    $title = $item['title'] ?? $this->t('Reusable content');

    // Pre-populate the element title with the reusable content item's title.
    if ($item && !empty($item['title']) && isset($form['element']['title'])) {
      if (empty($form['element']['title']['#default_value'])) {
        $form['element']['title']['#default_value'] = $item['title'];
      }
    }

    $form['element']['reusable_content_source'] = [
      '#type' => 'item',
      '#title' => $this->t('Reusable content source'),
      '#markup' => '<strong>' . $title . '</strong>',
      '#description' => $this->t('This is the configured title from <a href=":url">Reusable content settings</a>. It can only be changed there.', [
        ':url' => '/admin/structure/webform/config',
      ]),
      '#weight' => -100,
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function preview() {
    $derivative_id = $this->getDerivativeId();
    $config = \Drupal::config('webform_reusable_content.settings');
    $items = $config->get('items') ?? [];
    $item = $items[$derivative_id] ?? NULL;
    $title = $item['title'] ?? $this->t('Reusable content');

    return ['#markup' => '<em>' . $this->t('@title content will render here.', ['@title' => $title]) . '</em>'];
  }

  /**
   * {@inheritdoc}
   */
  public function formatHtmlItem(array $element, WebformSubmissionInterface $webform_submission, array $options = []) {
    $derivative_id = $this->getDerivativeId();
    $config = \Drupal::config('webform_reusable_content.settings');
    $items = $config->get('items') ?? [];
    $item = $items[$derivative_id] ?? NULL;

    if ($item && !empty($item['content']['value'])) {
      return [
        '#type' => 'processed_text',
        '#text' => $item['content']['value'],
        '#format' => $item['content']['format'] ?? 'basic_html',
      ];
    }

    return ['#markup' => ''];
  }

  /**
   * {@inheritdoc}
   */
  public function formatTextItem(array $element, WebformSubmissionInterface $webform_submission, array $options = []) {
    return '';
  }

}
