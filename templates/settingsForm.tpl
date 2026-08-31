{**
 * templates/settingsForm.tpl
 *
 * Copyright (c) 2026 Bugles (shaoyinzi654-source)
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * Settings form for the platformBilling plugin.
 *}
<script>
	$(function() {ldelim}
		$('#platformBillingSettingsForm').pkpHandler('$.pkp.controllers.form.AjaxFormHandler');
	{rdelim});
</script>

<form class="pkp_form" id="platformBillingSettingsForm" method="post" action="{url router=PKP\core\PKPApplication::ROUTE_COMPONENT op="manage" category="generic" plugin=$pluginName verb="settings" save=true}">
	{csrf}
	{include file="controllers/notification/inPlaceNotification.tpl" notificationId="platformBillingSettingsFormNotification"}

	<div id="description">{translate key="plugins.generic.platformBilling.manager.settings.description"}</div>

	{fbvFormArea id="platformBillingSettingsFormArea"}
		{fbvElement type="text" id="price_per_article" value=$price_per_article label="plugins.generic.platformBilling.manager.settings.price_per_article" size=$fbvStyles.size.MEDIUM}
		{fbvElement type="text" id="currency" value=$currency label="plugins.generic.platformBilling.manager.settings.currency" size=$fbvStyles.size.MEDIUM}
		{fbvElement type="text" id="payment_secret" value=$payment_secret label="plugins.generic.platformBilling.manager.settings.payment_secret" size=$fbvStyles.size.MEDIUM}
		{fbvElement type="textarea" id="payment_info" value=$payment_info label="plugins.generic.platformBilling.manager.settings.payment_info" rows="4"}
	{/fbvFormArea}

	{fbvFormButtons}

	<p><span class="formRequired">{translate key="common.requiredField"}</span></p>
</form>
