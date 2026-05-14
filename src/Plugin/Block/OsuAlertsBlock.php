<?php

declare(strict_types=1);

namespace Drupal\osu_alerts\Plugin\Block;

use Drupal\core\block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides an 'OSU Alerts Feed' block.
 */
#[Block(
  id: 'osu_alerts_block',
  admin_label: new TranslatableMarkup('OSU Alerts'),
  category: new TranslatableMarkup('OSU Alerts'),
)]
class OsuAlertsBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * Constructs a new OsuAlertsBlock object.
   *
   * @param array $configuration
   * @param $plugin_id
   * @param $plugin_definition
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition
    );
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return [
      'osu_alerts_feed_url' => '',
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $form['osu_alerts_feed_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Rave Alerts Feed'),
      '#description' => $this->t('The RSS feed url from Rave Alerts.'),
      '#default_value' => $this->configuration['osu_alerts_feed_url'],
      '#maxlength' => 256,
      '#size' => 64,
      '#weight' => '1',
      '#required' => TRUE,
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $this->configuration['osu_alerts_feed_url'] = $form_state->getValue('osu_alerts_feed_url');
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $feedUrl = $this->configuration['osu_alerts_feed_url'];
//    \Drupal::service('page_cache_kill_switch')->trigger();

    return [
      '#lazy_builder' => [
        'osu_alerts.feed_parser:getAlerts',
        [$feedUrl],
      ],
      '#create_placeholder' => TRUE,
      '#cache' => [
        'max-age' => 0,
      ],
    ];
  }

}
