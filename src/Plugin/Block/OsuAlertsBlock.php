<?php

namespace Drupal\osu_alerts\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides an 'OSU Alerts Feed' block.
 *
 * @Block(
 *   id = "osu_alerts_block",
 *   admin_label = @Translation("OSU Alerts"),
 *   category = @Translation("OSU Alerts")
 * )
 */
class OsuAlertsBlock extends BlockBase implements ContainerFactoryPluginInterface {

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
  public function defaultConfiguration() {
    return [
        'osu_alerts_feed_url' => $this->t(''),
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
  public function blockSubmit($form, FormStateInterface $form_state) {
    $this->configuration['osu_alerts_feed_url'] = $form_state->getValue('osu_alerts_feed_url');
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $feedUrl = $this->configuration['osu_alerts_feed_url'];
    \Drupal::service('page_cache_kill_switch')->trigger();

    return [
      '#lazy_builder' => [
        'osu_alerts.feed_parser:getAlerts',
        [$feedUrl]
      ],
      '#create_placeholder' => TRUE,
      '#cache' => [
        'max-age' => 0,
      ],
    ];
  }

}
