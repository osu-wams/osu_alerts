<?php

namespace Drupal\osu_alerts;

use Drupal;
use Drupal\Core\Cache\Cache;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

/**
 * Class FeedParser.
 *
 * @package Drupal\osu_alerts\FeedParser
 */
class FeedParser {

  /**
   * Renders a template displaying active Rave alerts.
   *
   * @param string $feedUrl
   *   The RSS feed URL to retrieve.
   *
   * @return array
   *   A render array for active Rave alerts
   */
  public function getAlerts($feedUrl) {
    $xml = $this->parseFeed($feedUrl);
    $xml = simplexml_load_string($xml);

    $alertStatus = Drupal::state()->get('alert_status');
    if (!isset($alertStatus)) {
      Drupal::state()->set('alert_status', 'inactive');
      $alertStatus = Drupal::state()->get('alert_status');
    }

    $alerts = [];
    if ($xml !== FALSE) {
      foreach ($xml->channel->item as $alert) {
        $alertActive = strpos($alert->title, 'All Clear') === FALSE;
        if ($alertActive) {
          $alerts[] = $alert;
        }
      }
    }

    if (!empty($alerts)) {
      if ($alertStatus !== 'active') {
        Drupal::state()->set('alert_status', 'active');
        Cache::invalidateTags(['OSU_ALERTS']);
      }
    }
    else {
      if ($alertStatus !== 'inactive') {
        Drupal::state()->set('alert_status', 'inactive');
        Cache::invalidateTags(['OSU_ALERTS']);
      }
    }

    return [
      '#cache' => [
        'tags' => ['OSU_ALERTS'],
      ],
      '#theme' => 'osu_alerts_feed',
      '#attached' => [
        'library' => [
          'osu_alerts/osu_alerts',
        ],
      ],
      '#alerts' => $alerts,
    ];
  }

  /**
   * Fetches an RSS Feed.
   *
   * @param string $feedUrl
   *   The RSS feed URL to retrieve.
   *
   * @return bool|string
   *   Returns an XML string of feed data
   */
  private function parseFeed($feedUrl) {
    try {
      // Try to request the feed.
      $client = new Client();
      $request = $client->get($feedUrl, ['headers' => ['Accept' => 'application/xml']]);
      return $request->getBody()->getContents();
    }
    catch (RequestException $e) {
      // Log the failed request to watchdog.
      watchdog_exception('osu_alerts', $e);
    }

    return FALSE;
  }

}
