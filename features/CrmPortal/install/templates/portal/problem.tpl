<dialog class="crm-problem" id="crm-problem" aria-labelledby="crm-problem-title" aria-describedby="crm-problem-sentence" data-crm-problem-dialog>
	<form class="crm-problem__form" method="post" action="[[action]]">
		<div class="crm-problem__head">
			<h2 class="crm-problem__title" id="crm-problem-title">[[/feature/crm-portal/problem/title]]</h2>
		</div>
		<div class="crm-problem__body">
			<p class="crm-problem__sentence" id="crm-problem-sentence">[[/feature/crm-portal/problem/sentence]]</p>
			[[csrf]]
			<input type="hidden" name="page" value="[[page]]">
			<p class="crm-field crm-problem__field"><label class="crm-field__label" for="crm-problem-text">[[/feature/crm-portal/problem/label]]</label><textarea class="crm-problem__input crm-field__input" id="crm-problem-text" name="text" rows="5" required minlength="[[min]]" maxlength="[[max]]" placeholder="[[/feature/crm-portal/problem/placeholder]]" data-problem-text></textarea></p>
		</div>
		<p class="crm-problem__foot">
			<button type="submit" formmethod="dialog" formnovalidate class="crm-btn crm-btn--secondary crm-problem__cancel" data-problem-cancel>[[icon:x]]<span>[[/feature/crm-portal/problem/cancel]]</span></button>
			<button type="submit" class="crm-btn crm-btn--primary crm-problem__send">[[icon:mail]]<span>[[/feature/crm-portal/problem/send]]</span></button>
		</p>
	</form>
</dialog>
