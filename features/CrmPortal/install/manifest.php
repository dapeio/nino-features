<?php
declare(strict_types=1);

// The unit \Nino\Features::activate() applies, add-only (see docs/features.md, "The install unit"): the section of the privacy policy of the website for what the portal keeps, the pages of the portal (a route each, in both
// languages where the address has a word of its own), the frame and the parts they are drawn from - files of the project, which the feature never reads from its own folder -, the lightbox of the first visit (a template of the
// project in each language, which the owner writes and the setting welcome switches), the element type of the sentences of the greeting with the sentences themselves, the place of the picture of the icon of the app, and the
// words of the pages and of the parts. The routes of the forms, the manifest and the icons of the app are registered by CrmPortal::init(); the pages other packages draw (the documents, the files) are theirs. Each route names the feature crm-portal, so that a page of the portal is a 404 of the project while the portal is off or removed
return [
	'elementTypes' => [ 'crm-greetings.php' ],
	'elements' => [ 'privacy' => 'elements/privacy.php', 'crm-greetings' => 'elements/crm-greetings.php' ],
	// The picture of the icon of the app on the home screen of a phone, a square of 512 pixels the panel cuts the picture to; the app draws its own motif - the initials of the name - until the owner uploads one
	'imageSlots' => [
		'/icon/crm-portal' => [ 'label' => [ 'en_US' => 'App icon client portal', 'de_DE' => 'App-Icon Kundenportal' ], 'width' => 512, 'height' => 512 ],
	],
	'routes' => [
		'GET://portal' => [ 'uri' => '/portal', 'body' => '[template /templates/page-portal]', 'feature' => 'crm-portal' ],
		'GET://portal/projects' => [ 'uri' => '/portal/projects', 'locale' => 'en_US', 'body' => '[template /templates/page-portal-projects]', 'feature' => 'crm-portal' ],
		'GET://portal/projekte' => [ 'uri' => '/portal/projects', 'locale' => 'de_DE', 'body' => '[template /templates/page-portal-projects]', 'feature' => 'crm-portal' ],
		'GET://portal/my-data' => [ 'uri' => '/portal/my-data', 'locale' => 'en_US', 'body' => '[template /templates/page-portal-my-data]', 'feature' => 'crm-portal' ],
		'GET://portal/meine-daten' => [ 'uri' => '/portal/my-data', 'locale' => 'de_DE', 'body' => '[template /templates/page-portal-my-data]', 'feature' => 'crm-portal' ],
		'GET://portal/privacy' => [ 'uri' => '/portal/privacy', 'locale' => 'en_US', 'body' => '[template /templates/page-portal-privacy]', 'feature' => 'crm-portal' ],
		'GET://portal/datenschutz' => [ 'uri' => '/portal/privacy', 'locale' => 'de_DE', 'body' => '[template /templates/page-portal-privacy]', 'feature' => 'crm-portal' ],
	],
	'templates' => [
		'portal-header.tpl', 'portal-footer.tpl', 'page-portal.tpl', 'page-portal-projects.tpl', 'page-portal-my-data.tpl', 'page-portal-privacy.tpl', 'page-portal-signin.tpl', 'page-portal-confirm.tpl', 'page-portal-busy.tpl', 'portal-welcome.tpl', 'portal-welcome-en.tpl',
		'portal/actions.tpl', 'portal/fact-day.tpl', 'portal/legal-note.tpl', 'portal/app-touch.tpl', 'portal/app-head.tpl', 'portal/app-colour.tpl', 'portal/area.tpl', 'portal/bar.tpl', 'portal/call-actions.tpl', 'portal/call-app.tpl',
		'portal/call-bar.tpl', 'portal/call-data.tpl', 'portal/call-foot.tpl', 'portal/call-gate.tpl', 'portal/call-privacy.tpl',
		'portal/call-projects.tpl', 'portal/call-script.tpl', 'portal/call-start.tpl', 'portal/call-style.tpl', 'portal/call-tags.tpl', 'portal/tags-canonical.tpl', 'portal/tags-description.tpl', 'portal/tags-image.tpl', 'portal/card.tpl',
		'portal/consent-form.tpl', 'portal/consent-revoked.tpl', 'portal/consent-row.tpl', 'portal/consents.tpl', 'portal/csrf.tpl',
		'portal/data-also.tpl', 'portal/data-error.tpl', 'portal/data-field.tpl', 'portal/data-input.tpl', 'portal/data-legal.tpl',
		'portal/data-privacy.tpl', 'portal/data-select.tpl', 'portal/data-welcome.tpl', 'portal/data.tpl', 'portal/door-enter.tpl',
		'portal/door.tpl', 'portal/dot.tpl', 'portal/empty-contact.tpl', 'portal/empty-mail.tpl', 'portal/empty-phone.tpl',
		'portal/empty.tpl', 'portal/filter-pill.tpl', 'portal/foot-lang.tpl', 'portal/foot-legal.tpl', 'portal/foot-switch.tpl',
		'portal/foot.tpl', 'portal/greeting-facts.tpl', 'portal/greeting-hello.tpl', 'portal/greeting-sentence.tpl', 'portal/greeting.tpl',
		'portal/head-badge.tpl', 'portal/head-crumbs.tpl', 'portal/head-path.tpl', 'portal/head-since.tpl', 'portal/head.tpl',
		'portal/home.tpl', 'portal/language.tpl', 'portal/login-change.tpl', 'portal/login-code.tpl', 'portal/login.tpl',
		'portal/message.tpl', 'portal/messages.tpl', 'portal/nav-item.tpl', 'portal/nav-legal.tpl', 'portal/note.tpl',
		'portal/notes.tpl', 'portal/option.tpl', 'portal/overview-row.tpl', 'portal/pill.tpl', 'portal/privacy-box.tpl',
		'portal/privacy-form.tpl', 'portal/privacy-standing.tpl', 'portal/privacy.tpl', 'portal/problem-button.tpl', 'portal/problem.tpl',
		'portal/project-actions.tpl', 'portal/project-count.tpl', 'portal/project-description.tpl', 'portal/project-guest.tpl', 'portal/project-hold-link.tpl',
		'portal/project-hold.tpl', 'portal/project-message.tpl', 'portal/project-need.tpl', 'portal/project-needs.tpl', 'portal/project-no.tpl',
		'portal/project-overview.tpl', 'portal/project-phase.tpl', 'portal/project-row.tpl', 'portal/project-section.tpl', 'portal/project-started.tpl',
		'portal/project-tab-count.tpl', 'portal/project-tab-new.tpl', 'portal/project-tab.tpl', 'portal/project-tabs.tpl', 'portal/project.tpl',
		'portal/projects-done.tpl', 'portal/projects-empty.tpl', 'portal/projects-filter.tpl', 'portal/projects-open.tpl', 'portal/projects-total.tpl',
		'portal/projects-unknown.tpl', 'portal/projects.tpl', 'portal/star.tpl', 'portal/start-card.tpl', 'portal/start-extra.tpl',
		'portal/start-grid.tpl', 'portal/start-kpi.tpl', 'portal/start-kpis.tpl', 'portal/start-list.tpl', 'portal/start-more.tpl',
		'portal/start-nothing.tpl', 'portal/start-pill.tpl', 'portal/start-projects.tpl', 'portal/start-row.tpl', 'portal/start.tpl',
		'portal/strong.tpl', 'portal/welcome-done-back.tpl', 'portal/welcome-done-keep.tpl', 'portal/welcome-dot.tpl', 'portal/welcome-form.tpl',
		'portal/welcome-mail.tpl', 'portal/welcome-skip-back.tpl', 'portal/welcome-skip-keep.tpl', 'portal/welcome-slide.tpl', 'portal/welcome.tpl',
	],
	// The names of the pages are words; their addresses are the routes' and not texts
	'blacklist' => [ '/_nino/webpage/portal/uri', '/_nino/webpage/portal/projects/uri', '/_nino/webpage/portal/my-data/uri', '/_nino/webpage/portal/privacy/uri', '/_admin/elements/type/crm-greetings/title' ],
];
