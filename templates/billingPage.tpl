{** platformBilling: manager billing page **}<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<title>{$journalName|escape}</title>
	<style>
		body { font-family: -apple-system, "Segoe UI", "Microsoft YaHei", sans-serif; background: #f4f6f8; margin: 0; padding: 40px 20px; }
		.card { max-width: 680px; margin: 0 auto; background: #fff; border-radius: 10px; padding: 30px 34px; box-shadow: 0 2px 12px rgba(0,0,0,.08); }
		h1 { font-size: 20px; margin-top: 0; color: #14508c; }
		.sum { font-size: 14px; color: #444; margin: 10px 0; }
		.buy { background: #f7f9fa; border: 1px solid #e0e3e7; border-radius: 8px; padding: 16px; margin: 14px 0; }
		.buy input { width: 90px; padding: 8px; border: 1px solid #d3d7db; border-radius: 6px; }
		.buy button { padding: 9px 22px; background: #2e7d32; color: #fff; border: 0; border-radius: 6px; cursor: pointer; margin-left: 10px; }
		.error { color: #b04040; font-size: 13px; }
		table { width: 100%; border-collapse: collapse; font-size: 13px; }
		th, td { text-align: left; padding: 7px 8px; border-bottom: 1px solid #eef0f2; }
		.badge { padding: 1px 8px; border-radius: 10px; font-size: 11px; }
		.pending { background: #fff3cd; color: #8a6d3b; }
		.paid { background: #d8ead8; color: #2e7d32; }
		.info { background: #fffbe8; border: 1px solid #f0e2ac; border-radius: 6px; padding: 10px 14px; font-size: 13px; line-height: 1.7; }
	</style>
</head>
<body>
	<div class="card">
		<h1>{$journalName|escape} · {translate key="plugins.generic.platformBilling.ui.title"}</h1>
		<div class="sum">{translate key="plugins.generic.platformBilling.ui.usage" used=$used quota=$quota}</div>
		<div class="buy">
			<form method="post">
				<input type="hidden" name="csrfToken" value="{$csrfToken|escape}">
				<b>{translate key="plugins.generic.platformBilling.ui.buyTitle"}</b>
				{translate key="plugins.generic.platformBilling.ui.buyLabel"} <input type="number" name="articles" value="100" min="1" max="100000">
				<button type="submit" name="buy" value="1">{translate key="plugins.generic.platformBilling.ui.createOrder"}</button>
				<span style="color:#888;font-size:13px">{translate key="plugins.generic.platformBilling.ui.price" price=$price currency=$currency}</span>
			</form>
		</div>
		{if $paymentInfo}<div class="info">{$paymentInfo|escape}</div>{/if}
		{if $error}<div class="error">{$error|escape}</div>{/if}
		<h2 style="font-size:15px">{translate key="plugins.generic.platformBilling.ui.orders"}</h2>
		<table>
			<tr><th>#</th><th>{translate key="plugins.generic.platformBilling.ui.articles"}</th><th>{translate key="plugins.generic.platformBilling.ui.amount"}</th><th>{translate key="plugins.generic.platformBilling.ui.status"}</th><th>{translate key="plugins.generic.platformBilling.ui.date"}</th></tr>
			{foreach from=$orders item=o}
				<tr>
					<td>{$o->id}</td><td>{$o->articles}</td><td>{$o->amount}</td>
					<td><span class="badge {if $o->status == 'paid'}paid{else}pending{/if}">{$o->status}</span></td>
					<td>{$o->created_at|escape}</td>
				</tr>
			{foreachelse}
				<tr><td colspan="5">{translate key="plugins.generic.platformBilling.ui.noOrders"}</td></tr>
			{/foreach}
		</table>
		<p style="margin-top:16px"><a href="{$quotaUrl|escape}">{translate key="plugins.generic.platformBilling.ui.quotaLink"}</a> · <a href="{$backUrl|escape}">← {translate key="plugins.generic.platformBilling.ui.back"}</a></p>
	</div>
</body>
</html>
