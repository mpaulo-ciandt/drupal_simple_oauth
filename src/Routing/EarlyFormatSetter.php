<?php

namespace Drupal\simple_oauth\Routing;

use Drupal\Core\Routing\RequestFormatRouteFilter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\RouteCollection;

/**
 * Sets the 'json' format for requests to OAuth2 resources.
 *
 * We would like for any exceptions on OAuth2 routes to be thrown in JSON.
 *
 * @internal
 */
final class EarlyFormatSetter extends RequestFormatRouteFilter {

  /**
   * {@inheritdoc}
   */
  public function filter(RouteCollection $collection, Request $request) {
    if (is_null($request->getRequestFormat(NULL))) {
      $possible_formats = static::getAvailableFormats($collection);
      if ($possible_formats === ['json']) {
        $request->setRequestFormat('json');
      }
    }
    return $collection;
  }

}
