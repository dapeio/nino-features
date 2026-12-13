<?php
declare(strict_types=1);

// The unit \Nino\Features::activate() applies, add-only (see docs/features.md, "The install unit"): the element type the exercises are kept in, the section of the privacy policy and the words of the type, and for the portal the page where a client sees the exercises of its plan -
// its route, the page template, the parts it is drawn from (files of the project, which the feature never reads from its own folder) and the words of the page and of the parts. The route names the features crm-exercises and crm-portal and answers only while both are on; the words are of
// use where the portal is on. The title of the type is a word of the workbench and not the site's: the blacklist keeps it out of the Text panel, and the address of the page is the route's and no text. The places of the package in the portal are entered by CrmExercises::init()
return [
	'elements'		=> [ 'privacy' => 'elements/privacy.php' ],
	'elementTypes'	=> [ 'crm-exercises.php' ],
	'routes'			=> [
		'GET://portal/exercises' => [ 'uri' => '/portal/exercises', 'body' => '[template /templates/page-portal-exercises]', 'feature' => [ 'crm-exercises', 'crm-portal' ] ],
	],
	'templates'		=> [
		'page-portal-exercises.tpl',
		'crm-exercises-portal/audio.tpl', 'crm-exercises-portal/call-exercises.tpl', 'crm-exercises-portal/card-text.tpl', 'crm-exercises-portal/card.tpl', 'crm-exercises-portal/description.tpl', 'crm-exercises-portal/done.tpl', 'crm-exercises-portal/download.tpl',
		'crm-exercises-portal/exercises-empty.tpl', 'crm-exercises-portal/exercises.tpl', 'crm-exercises-portal/files.tpl', 'crm-exercises-portal/form.tpl', 'crm-exercises-portal/gone.tpl', 'crm-exercises-portal/image.tpl', 'crm-exercises-portal/images.tpl',
		'crm-exercises-portal/lead.tpl', 'crm-exercises-portal/link-text.tpl', 'crm-exercises-portal/link.tpl', 'crm-exercises-portal/media.tpl', 'crm-exercises-portal/pdf.tpl', 'crm-exercises-portal/row.tpl', 'crm-exercises-portal/video.tpl',
		'crm-exercises-portal/calendar.tpl', 'crm-exercises-portal/calendar-bar.tpl', 'crm-exercises-portal/calendar-button.tpl', 'crm-exercises-portal/calendar-cell.tpl', 'crm-exercises-portal/calendar-days.tpl', 'crm-exercises-portal/calendar-head.tpl', 'crm-exercises-portal/calendar-hint.tpl', 'crm-exercises-portal/calendar-item.tpl', 'crm-exercises-portal/calendar-month.tpl', 'crm-exercises-portal/calendar-row.tpl', 'crm-exercises-portal/calendar-switch.tpl', 'crm-exercises-portal/calendar-week.tpl', 'crm-exercises-portal/day.tpl', 'crm-exercises-portal/day-done.tpl', 'crm-exercises-portal/day-none.tpl', 'crm-exercises-portal/day-today.tpl', 'crm-exercises-portal/form-back.tpl', 'crm-exercises-portal/today.tpl',
		'crm-exercises-portal/live.tpl', 'crm-exercises-portal/start-row.tpl', 'crm-exercises-portal/start-text.tpl', 'crm-exercises-portal/todo.tpl',
	],
	'blacklist'		=> [ '/_admin/elements/type/crm-exercises/title', '/_nino/webpage/portal/exercises/uri' ],
];
