<?php
declare(strict_types=1);

// The unit \Nino\Features::activate() applies, add-only (see docs/features.md, "The install unit"): for the portal the page where a customer reads its dates - its route, the page template, the parts it is drawn from (files of the project, which the feature never reads from its own folder)
// and the words of the page and of the parts. The route names the features crm-dates and crm-portal and answers only while both are on; the words are of use where the portal is on. The places of the package in the portal are entered by CrmDates::init()
return [
	'routes'			=> [
		'GET://portal/dates' => [ 'uri' => '/portal/dates', 'body' => '[template /templates/page-portal-dates]', 'feature' => [ 'crm-dates', 'crm-portal' ] ],
	],
	'templates'		=> [
		'page-portal-dates.tpl',
		'crm-dates-portal/call-dates.tpl', 'crm-dates-portal/date.tpl', 'crm-dates-portal/date-ics.tpl', 'crm-dates-portal/date-place.tpl', 'crm-dates-portal/dates.tpl', 'crm-dates-portal/dates-empty.tpl', 'crm-dates-portal/head-calendar.tpl',
	],
	// The name of the page is a word; its address is the route's and no text
	'blacklist'		=> [ '/_nino/webpage/portal/dates/uri' ],
];
