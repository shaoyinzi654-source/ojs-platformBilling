<?php
/**
 * @file plugins/generic/platformBilling/PlatformBillingSettingsForm.php
 *
 * Copyright (c) 2026 Bugles (shaoyinzi654-source)
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class PlatformBillingSettingsForm
 *
 * @brief Settings form for the platformBilling plugin.
 */

namespace APP\plugins\generic\platformBilling;

use APP\template\TemplateManager;
use PKP\form\Form;

class PlatformBillingSettingsForm extends Form
{
    /** @var int */
    public $_contextId;

    /** @var object */
    public $_plugin;

    public function __construct($plugin, $contextId)
    {
        $this->_contextId = $contextId;
        $this->_plugin = $plugin;

        parent::__construct($plugin->getTemplateResource('settingsForm.tpl'));

		$this->addCheck(new \PKP\form\validation\FormValidatorCustom($this, 'price_per_article', 'optional', function ($v) { return is_numeric($v); }));
		$this->addCheck(new \PKP\form\validation\FormValidator($this, 'payment_secret', 'required', 'plugins.generic.platformBilling.manager.settings.payment_secret'));
        $this->addCheck(new \PKP\form\validation\FormValidatorPost($this));
        $this->addCheck(new \PKP\form\validation\FormValidatorCSRF($this));
    }

    public function initData()
    {
        $this->_data = [
			'price_per_article' => (int) ($this->_plugin->getSetting($this->_contextId, 'price_per_article') ?: 2),
			'currency' => (string) $this->_plugin->getSetting($this->_contextId, 'currency'),
			'payment_secret' => (string) $this->_plugin->getSetting($this->_contextId, 'payment_secret'),
			'payment_info' => (string) $this->_plugin->getSetting($this->_contextId, 'payment_info'),
        ];
        parent::initData();
    }

    public function readInputData()
    {
        $this->readUserVars([
			'price_per_article',
			'currency',
			'payment_secret',
			'payment_info',
        ]);
    }

    public function fetch($request, $template = null, $display = false)
    {
        $templateMgr = TemplateManager::getManager($request);
        $templateMgr->assign('pluginName', $this->_plugin->getName());
        return parent::fetch($request, $template, $display);
    }

    public function execute(...$functionArgs)
    {
			$this->_plugin->updateSetting($this->_contextId, 'price_per_article', max(1, (int) $this->getData('price_per_article')), 'int');
			$this->_plugin->updateSetting($this->_contextId, 'currency', trim((string) $this->getData('currency')), 'string');
			$this->_plugin->updateSetting($this->_contextId, 'payment_secret', trim((string) $this->getData('payment_secret')), 'string');
			$this->_plugin->updateSetting($this->_contextId, 'payment_info', trim((string) $this->getData('payment_info')), 'string');
        parent::execute(...$functionArgs);
    }
}

if (!PKP_STRICT_MODE) {
    class_alias('\APP\plugins\generic\platformBilling\PlatformBillingSettingsForm', '\PlatformBillingSettingsForm');
}
