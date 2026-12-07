<div id="crm-mr-approve-[[file]]" data-mr-approve>
	<p class="crm-mr-approve__actions"><a class="crm-mr-approve__open crm-btn crm-btn--primary" href="[[open]]" data-mr-open>[[icon:circle-check]]<span>[[/feature/crm-mediareview/approval/open]]</span></a></p>
	<dialog class="crm-mr-approve__dialog" id="crm-mr-dialog-[[file]]" aria-labelledby="crm-mr-warning-[[file]]"[[shown]]>
		<form class="crm-mr-approve__form" method="post" action="[[action]]">
			[[csrf]]
			<input type="hidden" name="project" value="[[project]]">
			<input type="hidden" name="file" value="[[file]]">
			<input type="hidden" name="shown" value="[[hash]]">
			<p class="crm-mr-approve__warning" id="crm-mr-warning-[[file]]">[[icon:circle-alert]]<span>[[/feature/crm-mediareview/approval/warning]]</span></p>
			<p class="crm-mr__field">
				<label class="crm-mr__label" for="crm-mr-note-[[file]]">[[/feature/crm-mediareview/approval/note]]</label>
				<textarea class="crm-mr__input" id="crm-mr-note-[[file]]" name="note" rows="4" maxlength="[[length]]"></textarea>
			</p>
			<p class="crm-mr-approve__buttons">
				<button type="submit" class="crm-btn crm-btn--primary">[[icon:check]]<span>[[/feature/crm-mediareview/approval/submit]]</span></button>
				<a class="crm-btn crm-btn--ghost" href="[[back]]" data-mr-close>[[/feature/crm-mediareview/approval/cancel]]</a>
			</p>
		</form>
	</dialog>
</div>