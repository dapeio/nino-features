<p class="crm-data__language-text">[[/feature/crm-portal/language/text]]</p>
[[state]]
<form class="crm-language__form" method="post" action="[[action]]">
	[[csrf]]
	<input type="hidden" name="next" value="[[next]]">
	<p class="crm-field crm-language__field">
		<label class="crm-field__label" for="crm-language-select">[[/feature/crm-portal/language/label]]</label>
		<select class="crm-language__select crm-field__input" id="crm-language-select" name="locale" autocomplete="language">[[options]]</select>
	</p>
	<p class="crm-data__actions"><button type="submit" class="crm-btn crm-btn--primary">[[icon:check]]<span>[[/feature/crm-portal/language/save]]</span></button></p>
</form>
