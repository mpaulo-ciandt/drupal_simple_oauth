<?php

namespace Drupal\simple_oauth\Plugin\openapi\OpenApiGenerator;

use Drupal\openapi\Plugin\openapi\OpenApiGeneratorBase;

/**
 * Defines an OpenApi Schema Generator for the OTP auth module.
 *
 * @OpenApiGenerator(
 *   id = "simple_oauth",
 *   label = @Translation("Simple OAuth"),
 * )
 */
class OauthApiGenerator extends OpenApiGeneratorBase {

  /**
   * {@inheritdoc}
   */
  protected function getApiDescription() {
    return $this->t('OAuth API');
  }

  /**
   * {@inheritdoc}
   */
  public function getApiName() {
    return $this->t('OAuth API');
  }

  /**
   * {@inheritdoc}
   */
  public function getTags() {
    return [];
  }

  /**
   * {@inheritdoc}
   */
  public function getDefinitions() {
    return [];
  }

  /**
   * {@inheritdoc}
   */
  public function getPaths() {
    return [
      '/oauth/token' => [
        'post' => [
          'summary' => $this->t('Create Access/Refresh Tokens'),
          'description' => $this->t('Create a pair of tokens, `access_token` & `refresh_token`, with your credentials by making a `POST` request to `/oauth/token`.'),
          'tags' => [],
          'parameters' => [
            [
              'name' => 'Content-Type',
              'in' => 'header',
              'required' => TRUE,
              'type' => 'string',
              'description' => $this-t('This needs to be set to `application/x-www-form-urlencoded`'),
              'schema' => [
                'example' => 'application/x-www-form-urlencoded',
              ]
            ],
            [
              'name' => 'grant_type',
              'in' => 'formData',
              'required' => TRUE,
              'type' => 'string',
              'description' => $this->t('`password` when creating a new pair of tokens **OR** `refresh_token` when using a refresh token to get a new access token'),
              'schema' => [
                'example' => 'password',
              ],
            ],
            [
              'name' => 'username',
              'in' => 'formData',
              'type' => 'string',
              'description' => $this-t('A Drupal user to authenticate, **required** when `grant_type` = `password`'),
            ],
            [
              'name' => 'password',
              'in' => 'formData',
              'type' => 'string',
              'description' => $this-t('A Drupal user\'s password, **required** when `grant_type` = `password`'),
            ],
            [
              'name' => 'refresh_token',
              'in' => 'formData',
              'type' => 'string',
              'description' => $this-t('A `refresh_token` previously obtained via user password, **required** when `grant_type` = `refresh_token`'),
            ],
            [
              'name' => 'client_id',
              'in' => 'formData',
              'required' => TRUE,
              'type' => 'string',
              'description' => $this-t('UUID of Consumer from [`/admin/config/services/consumer`](/admin/config/services/consumer)'),
            ],
            [
              'name' => 'client_secret',
              'in' => 'formData',
              'required' => TRUE,
              'type' => 'string',
              'description' => $this-t('Secret key associated with consumer'),
            ],
          ],

          'responses' => [
            '200' => [
              'description' => $this->t('Success message'),
              'content' => [
                'application/json' => [
                  'schema' => [
                    'type' => 'array',
                    'items' => [
                      'type' => 'string',
                    ],
                  ],
                ],
              ],
            ],
            'default' => [
              'description' => $this->t('500: Internal Server Error'),
              'content' => [
                'application/json' => [
                  'schema' => [
                    'type' => 'string',
                    'example' => $this->t('500: Internal server error.'),
                  ],
                ],
              ],
            ],
          ],
        ],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  protected function getJsonSchema($described_format, $entity_type_id, $bundle_name = NULL) {
    return [];
  }
}
