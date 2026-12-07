<form class="crm-mr__form" id="crm-mr-form-[[file]]" method="post" action="[[action]]" data-mr-form data-mr-answering="[[/feature/crm-mediareview/form/answering]]">
	[[csrf]]
	<input type="hidden" name="file" value="[[file]]">
	<input type="hidden" name="parent" value="">
	<p class="crm-mr__field">
		<label class="crm-mr__label" for="crm-mr-text-[[file]]">[[/feature/crm-mediareview/form/text]]</label>
		<textarea class="crm-mr__input crm-mr__textarea" id="crm-mr-text-[[file]]" name="text" rows="4" maxlength="[[length]]" required></textarea>
	</p>
	<p class="crm-mr__answering" data-mr-answering-line data-mr-script hidden><span data-mr-answering-label></span> <button type="button" class="crm-btn crm-btn--ghost crm-btn--small" data-mr-cancel>[[/feature/crm-mediareview/form/cancel]]</button></p>
	<div class="crm-mr__bar">
		<p class="crm-mr__timefield">
			<label class="crm-mr__sr" for="crm-mr-at-[[file]]">[[/feature/crm-mediareview/form/at]]</label>
			<input type="text" class="crm-mr__input crm-mr__at" id="crm-mr-at-[[file]]" name="at" value="" size="8" maxlength="12" autocomplete="off" placeholder="0:00">
		</p>
		<label class="crm-mr__follow" title="[[/feature/crm-mediareview/form/follow]]" data-mr-script><input type="checkbox" class="crm-mr__follow-input" data-mr-follow checked>[[icon:clock]]<span class="crm-mr__sr">[[/feature/crm-mediareview/form/follow]]</span></label>
		<button type="submit" class="crm-btn crm-btn--primary">[[/feature/crm-mediareview/form/button]]</button>
	</div>
</form>