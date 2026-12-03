<p class="crm-login__text">[[/feature/crm-portal/data/login-now]] <strong class="crm-login__address">[[address]]</strong></p>
[[state]]
[[step]]
<form class="crm-login__devices" method="post" action="[[devices]]">
	[[csrf]]
	<input type="hidden" name="next" value="[[next]]">
	<p class="crm-login__text crm-login__hint">[[/feature/crm-portal/data/devices-text]]</p>
	<p class="crm-data__actions"><button type="submit" class="crm-btn crm-btn--secondary crm-btn--small">[[icon:log-out]]<span>[[/feature/crm-portal/data/devices-button]]</span></button></p>
</form>
