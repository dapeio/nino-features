<form class="crm-pay-notice crm-card crm-card--nested" method="post" action="[[action]]" data-document="[[id]]">
				[[csrf]]
				<input type="hidden" name="document" value="[[id]]">
				<p class="crm-pay-notice__hint">[[/feature/crm-documents/portal-pay/notice-hint]]</p>
				<p class="crm-order__actions"><button type="submit" class="crm-btn crm-btn--secondary">[[icon:banknote]]<span>[[/feature/crm-documents/portal-pay/notice-button]]</span></button></p>
			</form>