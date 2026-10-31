<?php

/**
 * A minimal Craft plugin to provide Google OAuth login
 *
 * @author     Leo Leoncio
 * @see        https://github.com/leowebguy
 * @copyright  Copyright (c) 2026, leowebguy
 * @license    Craft
 */

namespace leowebguy\googleoauth\controllers;

use Craft;
use craft\helpers\StringHelper;
use craft\helpers\UrlHelper;
use craft\web\Controller;
use Google\Service\Exception as GoogleException;
use leowebguy\googleoauth\Plugin;
use yii\base\Exception;
use yii\base\ExitException;
use yii\base\InvalidRouteException;
use yii\web\Response;

class AuthController extends Controller
{
    /**
     * @var bool
     */
    public $enableCsrfValidation = false;

    /**
     * @var int|bool|array<int, string>
     */
    protected int|bool|array $allowAnonymous = [
        'google-url',
        'google-auth',
    ];

    /**
     * @throws Exception
     * @return Response
     */
    public function actionGoogleUrl(): Response
    {
        /** @var \craft\web\Request $request */
        $request = Craft::$app->getRequest();
        $rawUri = $request->getQueryParam('uri');
        $uri = is_string($rawUri) ? StringHelper::trimRight(StringHelper::trim($rawUri), '/') : '';

        $cache = Craft::$app->getCache();
        if ($cache !== null) {
            $cache->set('google-oauth-uri', $uri);
        }

        /** @var \craft\web\Response $response */
        $response = Craft::$app->getResponse();
        $response->getHeaders()->set('Access-Control-Allow-Methods', 'GET, OPTIONS');

        $plugin = Plugin::getInstance();
        if ($plugin === null) {
            throw new Exception('Google OAuth plugin instance not found.');
        }

        $url = $plugin->oauthService->url();

        return $this->asJson([
            'url' => $url,
        ]);
    }

    /**
     * @throws Exception
     * @throws ExitException
     * @throws GoogleException
     * @throws InvalidRouteException
     * @return Response
     */
    public function actionGoogleAuth(): Response
    {
        /** @var \craft\web\Request $request */
        $request = Craft::$app->getRequest();
        $code = $request->getQueryParam('code');

        if (empty($code) || !is_string($code)) {
            Craft::error('Missing OAuth Code', __METHOD__);
            return $this->redirect(UrlHelper::cpUrl('login?error=Missing OAuth Code'));
        }

        $cache = Craft::$app->getCache();
        $uri = $cache !== null ? $cache->get('google-oauth-uri') : null;
        $cache?->delete('google-oauth-uri');

        $plugin = Plugin::getInstance();
        if ($plugin === null) {
            throw new Exception('Google OAuth plugin instance not found.');
        }

        return $plugin->oauthService->auth($code, is_string($uri) && $uri !== '' ? $uri : null);
    }
}
