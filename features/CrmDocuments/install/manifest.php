<?php
declare(strict_types=1);

// The unit \Nino\Features::activate() applies, add-only (see docs/features.md, "The install unit"): the ten fragments of the PDF of a document and the nine markups of the mails of the portal part - the markup is the project's, so that it can look like the project -, and the
// element type the items are kept in. The words of the PDF come with the text files. The templates, the text blocks and the layout of the six kinds of document are no part of the unit: Pdf keeps them in files of
// its own, and the line of the status that says they are missing mends them (the fix reads pdf-<locale>.php). For the portal the page where a customer reads the released documents - its route, the page template, the parts it is drawn from and the words of its name, title and description. The route names the features crm-documents and crm-portal and answers only while both are on; the words are of use where
// the portal is on. The places of the package in the portal are entered by CrmDocuments::init()
return [
	'elements'		=> [ 'privacy' => 'elements/privacy.php' ],
	'routes'			=> [
		'GET://portal/documents' => [ 'uri' => '/portal/documents', 'body' => '[template /templates/page-portal-documents]', 'feature' => [ 'crm-documents', 'crm-portal' ] ],
	],
	'templates'		=> [
		'pdf/crm-documents-address.tpl', 'pdf/crm-documents-address-line.tpl', 'pdf/crm-documents-line.tpl', 'pdf/crm-documents-line-description.tpl', 'pdf/crm-documents-line-break.tpl', 'pdf/crm-documents-line-rate.tpl',
		'pdf/crm-documents-lines.tpl', 'pdf/crm-documents-lines-rate-head.tpl', 'pdf/crm-documents-totals.tpl', 'pdf/crm-documents-totals-rate.tpl',
		'mail/crm-documents-release.tpl', 'mail/crm-documents-release-detail.tpl', 'mail/crm-documents-release-note.tpl', 'mail/crm-documents-release-files.tpl', 'mail/crm-documents-order-confirm.tpl', 'mail/crm-documents-order-consent.tpl',
		'mail/crm-documents-order-owner.tpl', 'mail/crm-documents-decline-owner.tpl', 'mail/crm-documents-payment-owner.tpl',
		'page-portal-documents.tpl', 'page-portal-signing.tpl',
		'crm-documents-portal/call-documents.tpl', 'crm-documents-portal/column-project.tpl', 'crm-documents-portal/document.tpl', 'crm-documents-portal/document-download.tpl', 'crm-documents-portal/document-due.tpl', 'crm-documents-portal/document-due-none.tpl', 'crm-documents-portal/document-fold.tpl', 'crm-documents-portal/document-kind.tpl', 'crm-documents-portal/document-line.tpl', 'crm-documents-portal/document-sign.tpl', 'crm-documents-portal/document-signed.tpl', 'crm-documents-portal/sign-note.tpl', 'crm-documents-portal/document-new.tpl', 'crm-documents-portal/document-number.tpl', 'crm-documents-portal/document-plain.tpl', 'crm-documents-portal/document-project.tpl', 'crm-documents-portal/document-project-none.tpl', 'crm-documents-portal/document-toggle.tpl', 'crm-documents-portal/document-xml.tpl', 'crm-documents-portal/documents.tpl', 'crm-documents-portal/documents-empty.tpl', 'crm-documents-portal/filter.tpl', 'crm-documents-portal/filter-option.tpl', 'crm-documents-portal/filter-pill.tpl', 'crm-documents-portal/filter-project.tpl', 'crm-documents-portal/note.tpl', 'crm-documents-portal/offer.tpl', 'crm-documents-portal/offer-description.tpl', 'crm-documents-portal/offer-line.tpl', 'crm-documents-portal/offer-note.tpl', 'crm-documents-portal/offer-rate.tpl', 'crm-documents-portal/offer-sum.tpl', 'crm-documents-portal/offer-valid.tpl', 'crm-documents-portal/offer-valid-none.tpl', 'crm-documents-portal/order-consent.tpl', 'crm-documents-portal/order-consent-done.tpl', 'crm-documents-portal/order-consents.tpl', 'crm-documents-portal/order-decline.tpl', 'crm-documents-portal/order-declined.tpl', 'crm-documents-portal/order-done.tpl', 'crm-documents-portal/order-form.tpl', 'crm-documents-portal/order-question.tpl', 'crm-documents-portal/order-ways.tpl', 'crm-documents-portal/pay.tpl', 'crm-documents-portal/pay-iban.tpl', 'crm-documents-portal/pay-notice.tpl', 'crm-documents-portal/pay-noticed.tpl', 'crm-documents-portal/pay-paypal.tpl', 'crm-documents-portal/pay-purpose.tpl', 'crm-documents-portal/pay-row.tpl', 'crm-documents-portal/start-button.tpl', 'crm-documents-portal/start-list.tpl', 'crm-documents-portal/start-row.tpl', 'crm-documents-portal/tab.tpl',
	],
	'elementTypes'	=> [ 'crm-items.php' ],
	// The name of the page is a word; its address is the route's and no text
	'blacklist'		=> [ '/_nino/webpage/portal/documents/uri' ],
];
