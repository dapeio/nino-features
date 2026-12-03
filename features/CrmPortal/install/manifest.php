<?php
declare(strict_types=1);

// The unit \Nino\Features::activate() applies, add-only (see docs/features.md, "The install unit"): the section of the privacy policy of the website for what the portal keeps, the pages of the portal (a route each, in both
// languages where the address has a word of its own), the frame and the parts they are drawn from - files of the project, which the feature never reads from its own folder - and the words of the pages and of the parts.
// The routes of the forms are registered by CrmPortal::init(), and the pages the portal does not draw yet (the projects, the documents) are other parts of the package
return [
	'elements' => [ 'privacy' => 'elements/privacy.php' ],
	'routes' => [
		'GET://portal' => [ 'uri' => '/portal', 'body' => '[template /templates/page-portal]' ],
		'GET://portal/my-data' => [ 'uri' => '/portal/my-data', 'locale' => 'en_US', 'body' => '[template /templates/page-portal-my-data]' ],
		'GET://portal/meine-daten' => [ 'uri' => '/portal/my-data', 'locale' => 'de_DE', 'body' => '[template /templates/page-portal-my-data]' ],
		'GET://portal/privacy' => [ 'uri' => '/portal/privacy', 'locale' => 'en_US', 'body' => '[template /templates/page-portal-privacy]' ],
		'GET://portal/datenschutz' => [ 'uri' => '/portal/privacy', 'locale' => 'de_DE', 'body' => '[template /templates/page-portal-privacy]' ],
	],
	'templates' => [
		'portal-header.tpl', 'portal-footer.tpl', 'page-portal.tpl', 'page-portal-my-data.tpl', 'page-portal-privacy.tpl', 'page-portal-signin.tpl', 'page-portal-confirm.tpl', 'page-portal-busy.tpl',
		'portal/actions.tpl', 'portal/area.tpl', 'portal/bar.tpl', 'portal/call-actions.tpl', 'portal/call-bar.tpl', 'portal/call-data.tpl', 'portal/call-gate.tpl', 'portal/call-privacy.tpl', 'portal/call-script.tpl', 'portal/call-style.tpl', 'portal/card.tpl', 'portal/consent-form.tpl', 'portal/consent-revoked.tpl', 'portal/consent-row.tpl', 'portal/consents.tpl', 'portal/csrf.tpl', 'portal/data-also.tpl', 'portal/data-error.tpl',
		'portal/data-field.tpl', 'portal/data-input.tpl', 'portal/data-privacy.tpl', 'portal/data-select.tpl', 'portal/data.tpl', 'portal/door-enter.tpl', 'portal/door.tpl', 'portal/dot.tpl',
		'portal/language.tpl', 'portal/login-change.tpl', 'portal/login-code.tpl', 'portal/login.tpl', 'portal/message.tpl', 'portal/messages.tpl', 'portal/nav-item.tpl', 'portal/note.tpl', 'portal/notes.tpl',
		'portal/option.tpl', 'portal/pill.tpl', 'portal/privacy-box.tpl', 'portal/privacy-form.tpl', 'portal/privacy-standing.tpl', 'portal/privacy.tpl', 'portal/problem-button.tpl', 'portal/problem.tpl', 'portal/star.tpl', 'portal/strong.tpl',
	],
	// The names of the pages are words; their addresses are the routes' and not texts
	'blacklist' => [ '/_nino/webpage/portal/uri', '/_nino/webpage/portal/my-data/uri', '/_nino/webpage/portal/privacy/uri' ],
];
