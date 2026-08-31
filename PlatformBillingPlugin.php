<?php
/**
 * @file plugins/generic/platformBilling/PlatformBillingPlugin.php
 *
 * Copyright (c) 2026 Bugles (shaoyinzi654-source)
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class PlatformBillingPlugin
 *
 * @brief Per-article overage orders (¥2/article) with a platform-admin payment confirmation and a gateway-ready webhook.
 */

namespace APP\plugins\generic\platformBilling;

use APP\core\Application;
use APP\template\TemplateManager;
use PKP\core\JSONMessage;
use PKP\linkAction\LinkAction;
use PKP\linkAction\request\AjaxModal;
use PKP\plugins\GenericPlugin;
use PKP\plugins\Hook;

class PlatformBillingPlugin extends GenericPlugin
{
    public function register($category, $path, $mainContextId = null): bool
    {
        $success = parent::register($category, $path, $mainContextId);
        if ($success && !Application::isUnderMaintenance() && $this->getEnabled($mainContextId)) {
            Hook::add('LoadHandler', [$this, 'loadHandler']);
        }
        return $success;
    }

    public function getDisplayName(): string
    {
        return __('plugins.generic.platformBilling.displayName');
    }

    public function getDescription(): string
    {
        return __('plugins.generic.platformBilling.description');
    }

    public function getActions($request, $verb)
    {
        $router = $request->getRouter();
        return array_merge(
            $this->getEnabled() ? [
                new LinkAction(
                    'settings',
                    new AjaxModal(
                        $router->url($request, null, null, 'manage', null, ['verb' => 'settings', 'plugin' => $this->getName(), 'category' => 'generic']),
                        $this->getDisplayName()
                    ),
                    __('manager.plugins.settings'),
                    null
                ),
            ] : [],
            parent::getActions($request, $verb)
        );
    }

    public function manage($args, $request)
    {
        switch ($request->getUserVar('verb')) {
            case 'settings':
                $context = $request->getContext();
                $templateMgr = TemplateManager::getManager($request);
                $templateMgr->registerPlugin('function', 'plugin_url', $this->smartyPluginUrl(...));

                $form = new PlatformBillingSettingsForm($this, $context->getId());

                if ($request->getUserVar('save')) {
                    $form->readInputData();
                    if ($form->validate()) {
                        $form->execute();
                        return new JSONMessage(true);
                    }
                } else {
                    $form->initData();
                }
                return new JSONMessage(true, $form->fetch($request));
        }
        return parent::manage($args, $request);
    }

    /**
     * Build the URL for a file shipped with this plugin.
     */
    public function assetUrl($request, string $relative): string
    {
        return $request->getBaseUrl() . '/' . $this->getPluginPath() . '/' . $relative;
    }

    /**
     * Fetch one of this plugin's context settings, falling back to the
     * declared default before a manager has saved the settings form.
     */
    public function setting($request, string $key)
    {
        $context = $request->getContext();
        $value = $this->getSetting($context ? $context->getId() : \PKP\core\PKPApplication::CONTEXT_ID_NONE, $key);
        if ($value === null || $value === '') {
            $defaults = $this->getDefaultSettings();
            if (array_key_exists($key, $defaults)) {
                return $defaults[$key];
            }
        }
        return $value;
    }

    /**
     * Default values for all settings, used until the settings form is saved.
     */
    public function getDefaultSettings(): array
    {
        return [
            'price_per_article' => 2,
            'currency' => 'CNY',
            'payment_secret' => 'change-me-secret',
            'payment_info' => '',
        ];
    }

    /**
     * Fetch a template shipped with this plugin, with variables assigned.
     */
    protected function fetchTemplate($templateMgr, string $name, array $vars = []): string
    {
        foreach ($vars as $k => $v) {
            $templateMgr->assign($k, $v);
        }
        return $templateMgr->fetch($this->getTemplateResource($name));
    }

    /**
     * True when the current request is a public frontend page.
     */
    protected function isFrontendPage($request): bool
    {
        $router = $request->getRouter();
        if (!$router instanceof \PKP\core\PKPPageRouter) {
            return false;
        }
        $page = $router->getRequestedPage($request);
        $backendPages = ['admin', 'manager', 'user', 'login', 'signout', 'profile', 'dashboard', 'submissions', 'payment', 'library', 'api', 'pages'];
        return !in_array($page, $backendPages, true);
    }

    /**
     * Mark an order paid and extend the journal quota.
     */
    public function markPaid($request, int $orderId, string $note): bool
    {
        $order = \Illuminate\Support\Facades\DB::table('platform_orders')->where('id', $orderId)->first();
        if (!$order || $order->status === 'paid') {
            return false;
        }
        \Illuminate\Support\Facades\DB::table('platform_orders')->where('id', $orderId)->update([
            'status' => 'paid',
            'paid_at' => date('Y-m-d H:i:s'),
            'note' => $note,
        ]);
        $this->addQuota($request, (int) $order->context_id, (int) $order->articles);
        return true;
    }

    /**
     * Platform tables (created lazily).
     */
    public function ensureQuotaTable(): void
    {
        \Illuminate\Support\Facades\DB::statement('CREATE TABLE IF NOT EXISTS platform_quota (context_id BIGINT PRIMARY KEY, articles_quota INT NOT NULL DEFAULT 200)');
    }

    public function ensureOrdersTable(): void
    {
        \Illuminate\Support\Facades\DB::statement('CREATE TABLE IF NOT EXISTS platform_orders (id BIGINT AUTO_INCREMENT PRIMARY KEY, context_id BIGINT, articles INT, amount DECIMAL(10,2), status VARCHAR(20) DEFAULT \'pending\', created_at DATETIME, paid_at DATETIME NULL, note VARCHAR(255), INDEX (context_id), INDEX (status))');
    }

    /**
     * Published-article count for one journal.
     */
    public function publishedCount($request, int $contextId): int
    {
        try {
            return (int) \Illuminate\Support\Facades\DB::table('submissions')
                ->where('context_id', $contextId)
                ->where('status', \APP\submission\Submission::STATUS_PUBLISHED)
                ->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Effective article quota for one journal (row created on first use).
     */
    public function getQuota($request, int $contextId): int
    {
        $this->ensureQuotaTable();
        try {
            $row = \Illuminate\Support\Facades\DB::table('platform_quota')->where('context_id', $contextId)->first();
        } catch (\Throwable $e) {
            $row = null;
        }
        if ($row) {
            return (int) $row->articles_quota;
        }
        $quota = max(1, (int) ($this->setting($request, 'default_quota') ?: 200));
        try {
            \Illuminate\Support\Facades\DB::table('platform_quota')->insert(['context_id' => $contextId, 'articles_quota' => $quota]);
        } catch (\Throwable $e) {
        }
        return $quota;
    }

    public function addQuota($request, int $contextId, int $articles): void
    {
        $this->ensureQuotaTable();
        $this->getQuota($request, $contextId);
        \Illuminate\Support\Facades\DB::table('platform_quota')->where('context_id', $contextId)->update(['articles_quota' => \Illuminate\Support\Facades\DB::raw('articles_quota + ' . max(0, $articles))]);
    }

    public function setQuota($request, int $contextId, int $quota): void
    {
        $this->ensureQuotaTable();
        $this->getQuota($request, $contextId);
        \Illuminate\Support\Facades\DB::table('platform_quota')->where('context_id', $contextId)->update(['articles_quota' => max(0, $quota)]);
    }

    /**
     * Role helpers.
     */
    public function isPlatformAdmin($request): bool
    {
        $user = $request->getUser();
        return $user ? \PKP\security\Validation::isSiteAdmin() : false;
    }

    public function isManager($request, int $contextId): bool
    {
        $user = $request->getUser();
        if (!$user) {
            return false;
        }
        return $user->hasRole([\PKP\security\Role::ROLE_ID_MANAGER, \PKP\security\Role::ROLE_ID_SUB_EDITOR], $contextId);
    }

    /**
     * Minimal platform mail sender (PHP mail()).
     */
    public function sendPlatformMail(string $to, string $subject, string $body): bool
    {
        $from = trim((string) $this->setting(Application::get()->getRequest(), 'from_email'));
        if ($from === '') {
            $from = 'platform@localhost';
        }
        $headers = 'From: ' . $from . "\r\n" . 'Content-Type: text/plain; charset=UTF-8' . "\r\n";
        try {
            return (bool) @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Enable the platform + experience plugin suite for a new journal.
     */
    public function enablePluginsForContext(int $contextId): void
    {
        $plugins = ['platformSignup','platformQuota','platformBilling','platformConsole',
                    'readingTime','darkModeToggle','citationCopy','shareButtons','qrCode','scrollProgress',
                    'backToTop','relatedArticles','articleViewsBadge','seoEnhancer','fontSizer',
                    'bibtexExport','imageLightbox','searchHighlight','cookieConsent','announcementBar',
                    'readingList','readAloud','printFriendly','reviewerCertificate','acceptanceLetter',
                    'aiAbstractPolisher','aiTranslator','submissionChatbot','citedByBadge','wordCloud',
                    'readerFeedback','articleUsageChart','reviewerLeaderboard'];
        try {
            $pdo = \Illuminate\Support\Facades\DB::getPdo();
            $stmt = $pdo->prepare('REPLACE INTO plugin_settings (context_id, plugin_name, setting_name, setting_value, setting_type) VALUES (?, ?, ?, ?, ?)');
            foreach ($plugins as $name) {
                $stmt->execute([$contextId, $name, 'enabled', '1', 'bool']);
            }
        } catch (\Throwable $e) {
        }
    }
    /**
     * Register this plugin's custom page handler (/index.php/billing/...).
     */
    public function loadHandler(string $hookName, &$page, &$op, &$sourceFile, &$handler): bool
    {
        if ($page !== 'billing') {
            return Hook::CONTINUE;
        }
        require_once implode(DIRECTORY_SEPARATOR, [dirname(__FILE__), 'PlatformBillingPageHandler.php']);
        $handler = new PlatformBillingPageHandler($this);
        return Hook::ABORT;
    }

}

if (!PKP_STRICT_MODE) {
    class_alias('\APP\plugins\generic\platformBilling\PlatformBillingPlugin', '\PlatformBillingPlugin');
}
