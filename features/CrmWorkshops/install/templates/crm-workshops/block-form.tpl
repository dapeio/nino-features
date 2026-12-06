<section data-ws="form" id="signup" aria-labelledby="workshops-form-title">
	<h3 data-ws="form__title" id="workshops-form-title">[[/feature/crm-workshops/form/heading]]</h3>
	<p data-ws="form__lead">[[/feature/crm-workshops/form/lead]]</p>
	[[note]]
	<form data-ws="form__form" method="post" action="[[action]]">
		[[csrf]]
		<div data-ws="field">
			<label data-ws="field__label" for="workshops-email">[[/feature/crm-workshops/form/email]]</label>
			<input data-ws="field__input" type="email" id="workshops-email" name="email" autocomplete="email" inputmode="email" maxlength="160" required>
		</div>
		<div data-ws="trap" aria-hidden="true">
			<label for="workshops-homepage">[[/feature/crm-workshops/form/trap]]</label>
			<input type="text" id="workshops-homepage" name="homepage" tabindex="-1" autocomplete="off">
		</div>
		<button data-ws="form__submit" type="submit">[[/feature/crm-workshops/form/submit]]</button>
	</form>
</section>
