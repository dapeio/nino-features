<form class="crm-login__form crm-login__form--code" method="post" action="[[action]]">
	[[csrf]]
	<input type="hidden" name="next" value="[[next]]">
	<p class="crm-login__sent">[[/feature/crm-portal/data/login-sent]] <strong class="crm-login__address">[[address]]</strong></p>
	<p class="crm-field[[invalid]]">
		<label class="crm-field__label" for="crm-login-code">[[/feature/crm-portal/data/login-code]]</label>
		<input class="crm-data__input crm-login__code crm-field__input" type="text" id="crm-login-code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]*" maxlength="7" required aria-describedby="crm-login-code-hint">
		<span class="crm-field__hint" id="crm-login-code-hint">[[/feature/crm-portal/data/login-code-hint]]</span>
	</p>
	<p class="crm-data__actions"><button type="submit" class="crm-btn crm-btn--primary">[[icon:check]]<span>[[/feature/crm-portal/data/login-confirm]]</span></button><a class="crm-btn crm-btn--ghost" href="[[cancel]]">[[/feature/crm-portal/data/login-cancel]]</a></p>
</form>
