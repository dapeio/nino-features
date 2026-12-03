<dialog class="crm-welcome" id="crm-welcome"[[lang]] aria-labelledby="crm-welcome-title" data-crm-welcome="[[mode]]" data-welcome-count="[[count]]" open>
	<div class="crm-welcome__head">
		<h2 class="crm-welcome__title" id="crm-welcome-title" tabindex="-1">[[title]]</h2>
		[[skip]]
	</div>
	<div class="crm-welcome__body" data-welcome-body>
		[[slides]]
	</div>
	<div class="crm-welcome__foot">
		<p class="crm-welcome__dots" data-welcome-dots hidden>[[dots]]</p>
		<p class="crm-welcome__buttons">
			<button type="button" class="crm-btn crm-btn--secondary crm-welcome__prev" data-welcome-prev hidden>[[icon:chevron-left]]<span>[[/feature/crm-portal/welcome/prev]]</span></button>
			<button type="button" class="crm-btn crm-btn--primary crm-welcome__next" data-welcome-next hidden><span>[[/feature/crm-portal/welcome/next]]</span>[[icon:chevron-right]]</button>
			[[done]]
		</p>
	</div>
	[[form]]
</dialog>