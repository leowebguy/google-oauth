<?php

/**
 * A minimal Craft plugin to provide Google OAuth login
 *
 * @author     Leo Leoncio
 * @see        https://github.com/leowebguy
 * @copyright  Copyright (c) 2026, leowebguy
 * @license    Craft
 */

namespace leowebguy\googleoauth\assets;

use craft\web\AssetBundle;
use craft\web\assets\cp\CpAsset;
use leowebguy\googleoauth\models\AuthModel;
use leowebguy\googleoauth\Plugin;

class Google extends AssetBundle
{
    public function init(): void
    {
        $plugin = Plugin::getInstance();
        if ($plugin === null) {
            parent::init();
            return;
        }

        /** @var AuthModel $settings */
        $settings = $plugin->getSettings();
        if (empty($settings->active)) {
            return;
        }

        $this->sourcePath = '@leowebguy/googleoauth/assets';
        $this->depends = [CpAsset::class];

        $this->css = ['google.css'];
        $this->js = ['google.js'];

        parent::init();
    }
}
