{** platformBilling: platform admin orders **}<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<title>{translate key="plugins.generic.platformBilling.ui.adminTitle"}</title>
	<style>
		body { font-family: -apple-system, "Segoe UI", "Microsoft YaHei", sans-serif; background: #f4f6f8; margin: 0; padding: 40px 20px; }
		.card { max-width: 860px; margin: 0 auto; background: #fff; border-radius: 10px; padding: 30px 34px; box-shadow: 0 2px 12px rgba(0,0,0,.08); }
		h1 { font-size: 20px; margin-top: 0; color: #14508c; }
		table { width: 100%; border-collapse: collapse; font-size: 13px; }
		th, td { text-align: left; padding: 8px; border-bottom: 1px solid #eef0f2; }
		.badge { padding: 1px 8px; border-radius: 10px; font-size: 11px; }
		.pending { background: #fff3cd; color: #8a6d3b; }
		.paid { background: #d8ead8; color: #2e7d32; }
		a { color: #14508c; }
	</style>
</head>
<body>
	<div class="card">
		<h1>{translate key="plugins.generic.platformBilling.ui.adminTitle"}</h1>
		<table>
			<tr><th>#</th><th>{translate key="plugins.generic.platformBilling.ui.journal"}</th><th>{translate key="plugins.generic.platformBilling.ui.articles"}</th><th>{translate key="plugins.generic.platformBilling.ui.amount"}</th><th>{translate key="plugins.generic.platformBilling.ui.status"}</th><th>{translate key="plugins.generic.platformBilling.ui.date"}</th><th></th></tr>
			{foreach from=$orders item=o}
				<tr>
					<td>{$o->id}</td>
					<td>{$paths[$o->context_id]|escape}</td>
					<td>{$o->articles}</td>
					<td>{$o->amount}</td>
					<td><span class="badge {if $o->status == 'paid'}paid{else}pending{/if}">{$o->status}</span></td>
					<td>{$o->created_at|escape}</td>
					<td>{if $o->status != 'paid'}<a href="{$adminUrl|escape}?paid={$o->id}">{translate key="plugins.generic.platformBilling.ui.markPaid"}</a>{/if}</td>
				</tr>
			{foreachelse}
				<tr><td colspan="7">{translate key="plugins.generic.platformBilling.ui.noOrders"}</td></tr>
			{/foreach}
		</table>
		<p style="margin-top:16px"><a href="{$backUrl|escape}">← {translate key="plugins.generic.platformBilling.ui.back"}</a></p>
	</div>
</body>
</html>
