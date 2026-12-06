<section data-ws="form form--join" id="join" aria-labelledby="workshops-join-title">
	<h3 data-ws="form__title" id="workshops-join-title">[[/feature/crm-workshops/join/heading]]</h3>
	<p data-ws="form__lead">[[lead]]</p>
	[[seat]]
	[[notes]]
	<form data-ws="form__form" method="post" action="[[action]]">
		[[csrf]]
		<input type="hidden" name="do" value="complete">
		[[errors]]
		<div data-ws="form__fields">[[fields]]</div>
		[[boxes]]
		<button data-ws="form__submit" type="submit">[[submit]]</button>
	</form>
</section>
