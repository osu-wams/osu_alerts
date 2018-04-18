<?php

namespace Drupal\osu_alerts\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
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
  public function build() {
    \Drupal::service('page_cache_kill_switch')->trigger();

    return [
      '#lazy_builder' => [
        'osu_alerts.feed_parser:getAlerts',
        ['http://www.getrave.com/rss/oregonstate/channel2'],
      ],
      '#cache' => [
        'max-age' => 0,
      ],
    ];
  }

}
