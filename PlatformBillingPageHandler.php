<?php
/**
 * @file plugins/generic/platformBilling/PlatformBillingPageHandler.php
 *
 * Copyright (c) 2026 Bugles (shaoyinzi654-source)
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class PlatformBillingPageHandler
 *
 * @brief Page handler for the platformBilling plugin (/index.php/journal/billing/...).
 */

namespace APP\plugins\generic\platformBilling;

use APP\template\TemplateManager;
use PKP\handler\PKPHandler;
class PlatformBillingPageHandler extends \PKP\handler\PKPHandler
{
    /** @var PlatformBillingPlugin */
    protected $_plugin;

    public function __construct($plugin)
    {
        $this->_plugin = $plugin;
    }

    /**
     * Journal manager: usage + buy quota.
     */
    public function index($args, $request)
    {
        $context = $request->getContext();
        if (!$context) {
            return $this->_forbidden();
        }
        if (!$this->_plugin->isManager($request, $context->getId()) && !$this->_plugin->isPlatformAdmin($request)) {
            return $this->_forbidden();
        }
        $this->_plugin->ensureOrdersTable();
        $error = '';
        if ($request->getRequestMethod() === 'POST' && $request->getUserVar('buy')) {
            if ($request->getUserVar('csrfToken') !== $request->getSession()->token()) {
                $error = __('plugins.generic.platformBilling.ui.errorCsrf');
            } else {
                $articles = max(1, min(100000, (int) $request->getUserVar('articles')));
                $price = max(0, (int) ($this->_plugin->setting($request, 'price_per_article') ?: 2));
                \Illuminate\Support\Facades\DB::table('platform_orders')->insert([
                    'context_id' => $context->getId(),
                    'articles' => $articles,
                    'amount' => $articles * $price,
                    'status' => 'pending',
                    'created_at' => date('Y-m-d H:i:s'),
                    'note' => '',
                ]);
            }
        }
        $used = $this->_plugin->publishedCount($request, $context->getId());
        $quota = $this->_plugin->getQuota($request, $context->getId());
        $orders = \Illuminate\Support\Facades\DB::table('platform_orders')
            ->where('context_id', $context->getId())
            ->orderByDesc('id')
            ->limit(50)
            ->get();
        $templateMgr = TemplateManager::getManager($request);
        $templateMgr->assign([
            'journalName' => $context->getLocalizedName(),
            'used' => $used,
            'quota' => $quota,
            'price' => max(0, (int) ($this->_plugin->setting($request, 'price_per_article') ?: 2)),
            'currency' => (string) ($this->_plugin->setting($request, 'currency') ?: 'CNY'),
            'paymentInfo' => (string) $this->_plugin->setting($request, 'payment_info'),
            'orders' => $orders,
            'error' => $error,
            'quotaUrl' => $request->getBaseUrl() . '/quota',
            'backUrl' => $request->getBaseUrl(),
        ]);
        echo $templateMgr->fetch($this->_plugin->getTemplateResource('billingPage.tpl'));
    }

    /**
     * Platform admin: all orders, mark paid.
     */
    public function admin($args, $request)
    {
        if (!$this->_plugin->isPlatformAdmin($request)) {
            return $this->_forbidden();
        }
        $this->_plugin->ensureOrdersTable();
        $orderId = (int) $request->getUserVar('paid');
        if ($orderId && $request->getRequestMethod() === 'GET') {
            $this->_plugin->markPaid($request, $orderId, 'admin');
        }
        $orders = \Illuminate\Support\Facades\DB::table('platform_orders')->orderByDesc('id')->limit(200)->get();
        $paths = [];
        foreach ($orders as $o) {
            $paths[$o->context_id] = '';
        }
        if ($paths) {
            $rows = \Illuminate\Support\Facades\DB::table('journals')->whereIn('journal_id', array_keys($paths))->get();
            foreach ($rows as $r) {
                $paths[$r->journal_id] = $r->path;
            }
        }
        $templateMgr = TemplateManager::getManager($request);
        $templateMgr->assign([
            'orders' => $orders,
            'paths' => $paths,
            'adminUrl' => $request->getBaseUrl() . '/billing/admin',
            'backUrl' => $request->getBaseUrl(),
        ]);
        echo $templateMgr->fetch($this->_plugin->getTemplateResource('ordersAdmin.tpl'));
    }

    /**
     * Payment gateway webhook: POST order_id + sign=md5(order_id|secret).
     */
    public function notify($args, $request)
    {
        header('Content-Type: text/plain; charset=utf-8');
        $secret = (string) $this->_plugin->setting($request, 'payment_secret');
        if ($secret === '' || $request->getRequestMethod() !== 'POST') {
            echo 'FAIL';
            return;
        }
        $orderId = (int) $request->getUserVar('order_id');
        $sign = (string) $request->getUserVar('sign');
        if (!$orderId || !hash_equals(md5($orderId . '|' . $secret), $sign)) {
            echo 'FAIL';
            return;
        }
        $ok = $this->_plugin->markPaid($request, $orderId, 'gateway');
        echo $ok ? 'SUCCESS' : 'FAIL';
    }

    public function _forbidden()
    {
        http_response_code(403);
        echo '403 Forbidden';
    }
}
