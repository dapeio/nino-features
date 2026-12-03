<div class="crm-message" role="note">
	[[icon:message-square]]
	<div class="crm-message__body">
		<p class="crm-message__from">[[/feature/crm-portal/message/from]] [[owner]]</p>
		<p class="crm-message__text">[[text]]</p>
	</div>
	<form class="crm-message__dismiss" method="post" action="[[action]]">
		[[csrf]]
		<input type="hidden" name="sha256" value="[[sha256]]">
		<input type="hidden" name="next" value="[[next]]">
		<button type="submit" class="crm-message__close" aria-label="[[/feature/crm-portal/message/dismiss]]" title="[[/feature/crm-portal/message/dismiss]]">[[icon:x]]</button>
	</form>
</div>
