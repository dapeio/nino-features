<header class="crm-bar">
	<div class="crm-bar__inner">
		<a class="crm-bar__brand" href="[[home]]"><span class="crm-bar__name">[[site]]</span></a>
		<div class="crm-bar__tools">
			[[problem]]
			<span class="crm-bar__lang">[[call:localepicker]]</span>
			[[switch]]
			<a class="crm-account" href="[[account-href]]" aria-label="[[/feature/crm-portal/bar/account]]"[[account-current]]><span class="crm-account__avatar" aria-hidden="true">[[initials]]</span><span class="crm-account__name">[[name]]</span></a>
			<form class="crm-account__out" method="post" action="[[logout]]">
				[[csrf]]
				<button type="submit" class="crm-account__logout">[[icon:log-out]]<span class="nino-sr-only">[[/feature/crm-portal/bar/logout]]</span></button>
			</form>
		</div>
	</div>
</header>
<nav class="crm-nav" aria-label="[[/feature/crm-portal/nav/label]]">
	<ul class="crm-nav__list">
		[[items]]
	</ul>
	[[legal]]
</nav>
