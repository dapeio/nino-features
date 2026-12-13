<form class="crm-ex__form" method="post" action="[[action]]" data-ex-form>
	[[csrf]]
	<input type="hidden" name="item" value="[[item]]">
	<input type="hidden" name="day" value="[[day]]">
	<input type="hidden" name="on" value="[[on]]">
	[[back]]
	<button type="submit" class="crm-btn [[tone]]" data-ex-button data-ex-word-open="[[/feature/crm-exercises/portal/mark-done]]" data-ex-word-done="[[/feature/crm-exercises/portal/take-back]]"><span class="crm-ex__mark"[[hide-open]] data-ex-icon="open">[[icon:circle-check]]</span><span class="crm-ex__mark"[[hide-done]] data-ex-icon="done">[[icon:undo-2]]</span><span data-ex-label>[[label]]</span></button>
	<p class="crm-ex__problem crm-note crm-note--warning" role="alert" hidden data-ex-problem>[[icon:triangle-alert]]<span data-ex-problem-text></span></p>
</form>
