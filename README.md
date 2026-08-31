# Platform Billing (Pay Per Article) / 平台订单计费

> OJS **3.5** plugin (`generic` category). Custom plugin, not part of the official plugin gallery.

**EN:** Journal managers create overage orders at /billing (amount = articles × price, default ¥2/article). Platform admins confirm payment at /billing/admin (or via the /billing/notify webhook with an md5 signature); paid orders instantly extend the journal quota.

**中文：** 期刊管理员在 /billing 下单购买文章额度（金额 = 篇数 × 单价，默认 2 元/篇）；平台管理员在 /billing/admin 确认收款，或通过 /billing/notify 签名回调（便于对接支付宝/微信）自动确认；支付完成立即增加该刊配额。

## Install 安装

1. Download / clone this repository and copy its **contents** into `plugins/generic/platformBilling/` inside your OJS installation (so that `version.xml` sits at `plugins/generic/platformBilling/version.xml`).
2. In the OJS dashboard go to *Settings → Website → Plugins* and enable the plugin.
3. Click the plugin's *Settings* button to configure it.

## Settings 配置项


