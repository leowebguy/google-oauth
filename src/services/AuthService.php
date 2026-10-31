<?php

/**
 * A minimal Craft plugin to provide Google OAuth login
 *
 * @author     Leo Leoncio
 * @see        https://github.com/leowebguy
 * @copyright  Copyright (c) 2026, leowebguy
 * @license    Craft
 */

namespace leowebguy\googleoauth\services;

use Craft;
use craft\base\Component;
use craft\helpers\App;
use craft\helpers\StringHelper;
use craft\helpers\UrlHelper;
use Google\Client;
use Google\Service\Exception as GoogleException;
use Google\Service\Oauth2;
use leowebguy\googleoauth\models\AuthModel;
use leowebguy\googleoauth\Plugin;
use yii\base\Exception;
use yii\base\ExitException;
use yii\base\InvalidRouteException;
use yii\web\Response;

class AuthService extends Component
{
    /**
     * @throws Exception
     * @throws ExitException
     * @return string
     */
    public function url(): string
    {
        $client = $this->googleClient();
        return $client->createAuthUrl();
    }

    /**
     * @param string $code
     * @param string|null $uri
     * @throws Exception
     * @throws ExitException
     * @throws GoogleException
     * @throws InvalidRouteException
     * @return Response
     */
    public function auth(string $code, ?string $uri = null): Response
    {
        $client = $this->googleClient();

        /** @var array<string, mixed> $token */
        $token = $client->fetchAccessTokenWithAuthCode($code);
        $client->setAccessToken($token);

        // Get user profile info
        $oauth = new Oauth2($client);
        $userInfo = $oauth->userinfo->get();

        // Access user details
        $email = $userInfo->email;

        if (empty($email)) {
            Craft::error('Google OAuth userinfo returned empty email', __METHOD__);
            /** @var \craft\web\Response $response */
            $response = Craft::$app->getResponse();
            return $response->redirect(UrlHelper::cpUrl('login?error=Unable to retrieve email from Google'));
        }

        // Now log the user into your application session
        $user = Craft::$app->getUsers()->getUserByUsernameOrEmail($email);

        if (!$user) {
            /** @var \craft\web\Response $response */
            $response = Craft::$app->getResponse();
            return $response->redirect(UrlHelper::cpUrl('login?error=User does not have an account in this application'));
        }

        if (!$user->can('accessCp')) {
            /** @var \craft\web\Response $response */
            $response = Craft::$app->getResponse();
            return $response->redirect(UrlHelper::cpUrl('login?error=User does not have privilege to access the Control Panel'));
        }

        if ($user->id === null) {
            throw new Exception('User ID is null.');
        }

        /** @var \craft\web\User $userSession */
        $userSession = Craft::$app->getUser();
        $userSession->loginByUserId($user->id);

        $targetUrl = !empty($uri) ? $uri : 'dashboard';
        /** @var \craft\web\Response $response */
        $response = Craft::$app->getResponse();
        return $response->redirect(UrlHelper::cpUrl($targetUrl));
    }

    /**
     * @throws Exception
     * @throws ExitException
     * @return Client
     */
    private function googleClient(): Client
    {
        $plugin = Plugin::getInstance();
        if ($plugin === null) {
            throw new Exception('Google OAuth plugin instance not found.');
        }

        /** @var AuthModel $settings */
        $settings = $plugin->getSettings();

        $clientId = App::parseEnv($settings->clientID);
        $clientSecret = App::parseEnv($settings->clientSecret);

        if (!is_string($clientId) || $clientId === '' || !is_string($clientSecret) || $clientSecret === '') {
            Craft::error('Missing Client ID or Secret', __METHOD__);
            /** @var \craft\web\Response $response */
            $response = Craft::$app->getResponse();
            $response->redirect(UrlHelper::cpUrl('login?error=Missing Client ID or Secret'));
            Craft::$app->end();
        }

        $client = new Client();
        $client->setClientId($clientId);
        $client->setClientSecret($clientSecret);
        $client->setRedirectUri(StringHelper::trimRight(UrlHelper::baseCpUrl(), '/') . '/oauth/g/auth');
        $client->addScope('email');

        return $client;
    }
}
