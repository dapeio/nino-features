<?php
// The class is not declared here: features/CrmPdf/ can only serve \Nino\Modules\CrmPdf
return [
	'key'					=> 'crm-pdf',
	'name'				=> [ 'en_US' => 'CRM PDF templates', 'de_DE' => 'CRM-PDF-Vorlagen' ],
	'description'	=> [
		'en_US' => 'The screens of the PDF feature inside the CRM: templates, text blocks, layout and design, with a preview of what you type. The package has no data and no table of its own; everything is read and written through the public interface of the PDF feature, with both the CRM permission and the PDF panel permission. Another package that knows which templates it uses reports them through the callbacks of the PDF feature, so a template in use isn\'t deleted.',
		'de_DE' => 'Die Bildschirme des Features PDF im CRM: Vorlagen, Textbausteine, Layout und Design, mit einer Vorschau dessen, was Du eingibst. Das Paket hat keine eigenen Daten und keine Tabelle; alles wird über die öffentliche Schnittstelle des Features PDF gelesen und geschrieben, mit dem Recht des CRM und dem Recht des PDF-Panels. Ein anderes Paket, das weiß, welche Vorlagen es verwendet, meldet das über die Callbacks des Features PDF, damit eine verwendete Vorlage nicht gelöscht wird.',
	],
	// What the Description tab shows: all six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [],
		'routes' => [
			'/crm#pdf' => [
				'en_US' => 'The screens inside the CRM: #pdf for templates, #pdf-blocks for text blocks, #pdf-layout for the layout with its two images, #pdf-design for the design; for accounts with both permissions.',
				'de_DE' => 'Die Bildschirme im CRM: #pdf für Vorlagen, #pdf-blocks für Textbausteine, #pdf-layout für das Layout mit seinen zwei Bildern, #pdf-design für das Design; für Konten mit beiden Rechten.',
			],
			'/crm/api' => [
				'en_US' => 'Fifteen actions crm-pdf/<name> on the CRM endpoint, each requiring the PDF panel permission in addition to the CRM permission.',
				'de_DE' => 'Fünfzehn Aktionen crm-pdf/<name> am Endpunkt des CRM, jede mit dem Recht des PDF-Panels zusätzlich zu dem des CRM.',
			],
		],
		'panel' => [],
		'callbacks' => [
			'/pdf/editor' => [
				'en_US' => 'Tells a CRM screen where the editor of a template or text block is: a hash of the page, opened inside it, if the account has both permissions.',
				'de_DE' => 'Sagt einem Bildschirm des CRM, wo der Editor einer Vorlage oder eines Textbausteins liegt: ein Hash der Seite, geöffnet in ihr, wenn das Konto beide Rechte hat.',
			],
			'/nino/http/request' => [
				'en_US' => 'Rejects a request for an image of more than 4 MB by its stated length before the endpoint reads it; a request without a length is checked after reading.',
				'de_DE' => 'Lehnt eine Anfrage für ein Bild über 4 MB anhand der angegebenen Länge ab, bevor der Endpunkt sie liest; eine Anfrage ohne Längenangabe wird erst nach dem Lesen geprüft.',
			],
		],
		'install' => [],
	],
	'category'		=> 'business',
	'version'			=> '2.0.0',
	'nino'				=> '^2.0',
	'requires'		=> [ 'crm', 'pdf' ],
	'data'				=> [],
	'settings'		=> [],
];
