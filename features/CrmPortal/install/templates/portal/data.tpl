<div class="crm-data">
	[[gate]]
	<form class="crm-data__form" method="post" action="[[action]]">
		[[state]]
		[[csrf]]
		<input type="hidden" name="next" value="[[next]]">
		<div class="crm-data__card crm-card">
			<p class="crm-data__required">[[/feature/crm-portal/data/required]]</p>
			<div class="crm-fields">
				[[fields]]
			</div>
			[[also]]
			<p class="crm-data__actions"><button type="submit" class="crm-btn crm-btn--primary">[[icon:check]]<span>[[/feature/crm-portal/data/save]]</span></button></p>
		</div>
	</form>
	[[blocks]]
</div>
