<form class="crm-order crm-order--form crm-card crm-card--nested" method="post" action="[[action]]" data-document="[[id]]">
				[[csrf]]
				<input type="hidden" name="document" value="[[id]]">
				<input type="hidden" name="shown" value="[[hash]]">
				<p class="crm-order__field"><label class="crm-order__check crm-check" for="crm-documents-order-[[id]]"><input type="checkbox" id="crm-documents-order-[[id]]" name="agree" value="1" required><span class="crm-order__sentence">[[sentence]]</span></label></p>
				[[consents]]
				<p class="crm-order__actions"><button type="submit" class="crm-btn crm-btn--primary">[[icon:check]]<span>[[/feature/crm-documents/portal-order/button]]</span></button></p>
			</form>