<?php

namespace Drupal\osu_alerts;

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

    $alertStatus = \Drupal::state()->get('alert_status');
    if (!isset($alertStatus)) {
      \Drupal::state()->set('alert_status', 'inactive');
      $alertStatus = \Drupal::state()->get('alert_status');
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
        \Drupal::state()->set('alert_status', 'active');
        \Drupal\Core\Cache\Cache::invalidateTags(array('OSU_ALERTS'));
      }
    } else {
      if ($alertStatus !== 'inactive') {
        \Drupal::state()->set('alert_status', 'inactive');
        \Drupal\Core\Cache\Cache::invalidateTags(array('OSU_ALERTS'));
      }
    }

    $build = [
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

    return $build;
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
      $response = $request->getBody()->getContents();

      return $response;
    }
    catch (RequestException $e) {
      // Log the failed request to watchdog.
      watchdog_exception('osu_alerts', $e);
    }

    return FALSE;
  }

}
