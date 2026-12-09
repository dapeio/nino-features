<?php
declare(strict_types=1);

// The unit \Nino\Features::activate() applies, add-only (see docs/features.md, "The install unit"): the section of the privacy policy, and for the portal the page where a customer sends files - its route, the page template, the parts it is drawn from (files of the project,
// which the feature never reads from its own folder) and the words of the page and of the parts. The route names the features crm-files and crm-portal and answers only while both are on; the words are of use where the portal is on. The places of the package in the portal are entered by CrmFiles::init()
return [
	'elements' => [ 'privacy' => 'elements/privacy.php' ],
	// The icon of the app of the files, a square of 512 pixels the panel cuts the picture to; the app draws its own motif until the owner uploads one
	'imageSlots' => [
		'/icon/crm-files' => [ 'label' => [ 'en_US' => 'App icon files', 'de_DE' => 'App-Icon Dateien' ], 'width' => 512, 'height' => 512 ],
	],
	'routes' => [
		'GET://portal/upload' => [ 'uri' => '/portal/upload', 'body' => '[template /templates/page-portal-upload]', 'feature' => [ 'crm-files', 'crm-portal' ] ],
	],
	'templates' => [
		'page-portal-upload.tpl',
		'crm-files-portal/call-upload.tpl', 'crm-files-portal/upload.tpl', 'crm-files-portal/upload-download.tpl', 'crm-files-portal/upload-empty.tpl', 'crm-files-portal/upload-list.tpl', 'crm-files-portal/upload-message.tpl',
		'crm-files-portal/upload-new.tpl', 'crm-files-portal/upload-row-gone.tpl', 'crm-files-portal/upload-row.tpl', 'crm-files-portal/upload-view.tpl',
		'crm-files-portal/project-all.tpl', 'crm-files-portal/project-audio.tpl', 'crm-files-portal/project-download.tpl', 'crm-files-portal/project-files.tpl', 'crm-files-portal/project-final.tpl', 'crm-files-portal/project-final-off.tpl', 'crm-files-portal/project-pane-note.tpl', 'crm-files-portal/project-pane.tpl', 'crm-files-portal/project-preview.tpl',
		'crm-files-portal/project-since.tpl', 'crm-files-portal/project-title.tpl', 'crm-files-portal/project-version-gone.tpl', 'crm-files-portal/project-version.tpl', 'crm-files-portal/project-video.tpl',
	],
	// The name of the page is a word; its address is the route's and no text
	'blacklist' => [ '/_nino/webpage/portal/upload/uri' ],
];
