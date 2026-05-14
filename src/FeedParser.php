<?php

declare(strict_types=1);

namespace Drupal\osu_alerts;

use Drupal\Core\Cache\Cache;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\Core\Logger\LoggerChannelTrait;
use Drupal\Core\Security\TrustedCallbackInterface;
use Drupal\Core\State\StateInterface;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Request, parse, and return a feed of alerts.
 *
 * @package Drupal\osu_alerts
 */
class FeedParser implements TrustedCallbackInterface {

  use LoggerChannelTrait;
  use AutowireTrait;

  /**
   * The Constructor.
   *
   * @param \GuzzleHttp\ClientInterface $httpClient
   *   The HTTP CLient.
   */
  public function __construct(
    private readonly ClientInterface $httpClient,
    private readonly StateInterface $state,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function trustedCallbacks(): array {
    return ['getAlerts'];
  }

  /**
   * Renders a template displaying active Rave alerts.
   *
   * @param string $feedUrl
   *   The RSS feed URL to retrieve.
   *
   * @return array
   *   A render array for active Rave alerts
   */
  public function getAlerts(string $feedUrl): array {
    $xml = $this->parseFeed($feedUrl);
    $xml = simplexml_load_string($xml);

    $alertStatus = $this->state->get('alert_status');
    if (!isset($alertStatus)) {
      $this->state->set('alert_status', 'inactive');
      $alertStatus = $this->state->get('alert_status');
    }

    $alerts = [];
    if ($xml !== FALSE) {
      foreach ($xml->channel->item as $alert) {
        $alertActive = !str_contains($alert->title->__toString(), 'All Clear');
        if ($alertActive) {
          $alerts[] = $alert;
        }
      }
    }

    if (!empty($alerts)) {
      if ($alertStatus !== 'active') {
        $this->state->set('alert_status', 'active');
        Cache::invalidateTags(['OSU_ALERTS']);
      }
    }
    else {
      if ($alertStatus !== 'inactive') {
        $this->state->set('alert_status', 'inactive');
        Cache::invalidateTags(['OSU_ALERTS']);
      }
    }
    return $alerts;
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
  private function parseFeed(string $feedUrl): bool | string {
    try {
      // Try to request the feed.
      $request = $this->httpClient->request('GET', $feedUrl, ['headers' => ['Accept' => 'application/xml']]);
      return $request->getBody()->getContents();
    }
    catch (GuzzleException $e) {
      // Log the failed request to watchdog.
      $this->getLogger('osu_alerts')
        ->error('Error retrieving data from Rss feed: ' . $e->getMessage());
    }

    return FALSE;
  }

}
