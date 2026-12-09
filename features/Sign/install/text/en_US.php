<?php
declare(strict_types=1);

// The words the site says - merged into the project's own text/en_US.php on every activation, add-only: a key
// the project already has stays. From then on an editor keeps them current in the Text panel and never opens a
// feature directory, the sentence the member agrees to included. The panel's own words are a different set, in
// features/Sign/text/
return [

	// The signing page, page-sign.tpl
	'[[/template/page-sign/intro/title]]'		=> 'Your signature',
	'[[/_nino/webpage/.sign/name]]'		=> 'Signature',
	'[[/_nino/webpage/.sign/title]]'		=> 'Your signature',
	'[[/_nino/webpage/.sign/description]]'	=> 'Read a document, agree and sign it.',

	// The form, [sign-form]
	'[[/feature/sign/form/document]]'			=> 'The document to sign',
	'[[/feature/sign/form/open]]'				=> 'Open document in a new window',
	'[[/feature/sign/form/intro]]'			=> 'Read the document below. If you agree, tick the box, sign with your finger, a pen or the mouse – or type your name – and click Sign.',
	'[[/feature/sign/form/consent]]'			=> 'I have read the document and I agree to sign it electronically. I know that the time, my address and my browser are recorded with my signature.',
	'[[/feature/sign/form/pad]]'				=> 'Sign in the box',
	'[[/feature/sign/form/pad-fallback]]'		=> 'This browser can\'t draw here. Type your name below instead.',
	'[[/feature/sign/form/clear]]'				=> 'Clear',
	'[[/feature/sign/form/name]]'				=> 'Or type your full name',
	'[[/feature/sign/form/sign]]'				=> 'Sign',
	'[[/feature/sign/form/decline]]'			=> 'Decline',
	'[[/feature/sign/form/signed-link]]'		=> 'Open signed document',

	// What the page says above its buttons or instead of its form: the states of a request and of a post
	'[[/feature/sign/state/signed]]'			=> 'This document is signed. Thank you. You\'ll find it in your area of the website, and we\'ve emailed you a link to it.',
	'[[/feature/sign/state/declined]]'			=> 'You declined to sign this document. This request is closed.',
	'[[/feature/sign/state/cancelled]]'			=> 'This request was cancelled. There is nothing to sign.',
	'[[/feature/sign/state/expired]]'			=> 'This link has expired. Request a new one.',
	'[[/feature/sign/state/invalid]]'			=> 'This link doesn\'t lead to a document – it\'s wrong, or the document isn\'t yours. If it is yours, sign in as a member and open it from your list.',
	'[[/feature/sign/state/consent]]'			=> 'Tick the box before you sign.',
	'[[/feature/sign/state/empty]]'				=> 'Sign first: draw your signature or type your name.',
	'[[/feature/sign/state/long]]'				=> 'Your name is too long. Type at most 60 characters, or draw your signature.',
	'[[/feature/sign/state/limit]]'				=> 'Too many attempts. Try again in an hour.',
	'[[/feature/sign/state/changed]]'			=> 'The document was changed after it was sent to you. Nothing was signed, and this request is closed. The website owner has been notified and may ask you again.',
	'[[/feature/sign/state/again]]'			=> 'Your session expired while the page was open. Reload the page and sign again.',
	'[[/feature/sign/state/write]]'				=> 'Your signature couldn\'t be saved. Try again later.',

	// What [sign-form sample] and [sign-list sample] show where nothing is asked: a look at the form and the list
	'[[/feature/sign/sample/form]]'	=> 'A document to sign',
	'[[/feature/sign/sample/first]]'	=> 'Membership agreement',
	'[[/feature/sign/sample/second]]'	=> 'Privacy consent',

	// The list, [sign-list]: how a request stands, and the links of a row
	'[[/feature/sign/status/requested]]'		=> 'Waiting for your signature',
	'[[/feature/sign/status/viewed]]'			=> 'Opened, not signed yet',
	'[[/feature/sign/status/signed]]'			=> 'Signed',
	'[[/feature/sign/status/declined]]'			=> 'Declined',
	'[[/feature/sign/status/cancelled]]'		=> 'Cancelled',
	'[[/feature/sign/status/expired]]'			=> 'Expired',
	'[[/feature/sign/status/changed]]'		=> 'Document changed, the website owner may ask again',
	'[[/feature/sign/list/none]]'				=> 'No documents for you to sign.',
	'[[/feature/sign/list/page]]'				=> 'Open',
	'[[/feature/sign/list/signed]]'				=> 'Signed document',

	// The record, the page that is added to the signed PDF
	'[[/feature/sign/record/title]]'			=> 'Record of the signing',
	'[[/feature/sign/record/intro]]'			=> 'This page was added when the document was signed. It records who signed, when, from which address and browser, how, and the statement agreed to. The hash belongs to the document as it was shown, before the signature and this page were added.',
	'[[/feature/sign/record/label-document]]'	=> 'Document',
	'[[/feature/sign/record/label-request]]'	=> 'Request',
	'[[/feature/sign/record/label-signer]]'		=> 'Signed by',
	'[[/feature/sign/record/label-time]]'		=> 'Time (UTC)',
	'[[/feature/sign/record/label-address]]'	=> 'Address',
	'[[/feature/sign/record/label-agent]]'		=> 'Browser',
	'[[/feature/sign/record/label-method]]'		=> 'Signature',
	'[[/feature/sign/record/label-hash]]'		=> 'SHA-256 of the document shown',
	'[[/feature/sign/record/label-consent]]'	=> 'Consent',
	'[[/feature/sign/record/note]]'				=> 'A simple electronic signature. Time, address and browser are what the website received when the signature was submitted.',
	'[[/feature/sign/method/drawn]]'			=> 'Drawn on the page',
	'[[/feature/sign/method/typed]]'			=> 'Typed name',
	'[[/feature/sign/outcome/signed]]'			=> 'has signed',
	'[[/feature/sign/outcome/declined]]'		=> 'has declined to sign',
	'[[/feature/sign/outcome/changed]]'		=> 'tried to sign, but the document was no longer the one shown – nothing was signed',

	// The three mails: the request, the signed document, and what the owner is told
	'[[/feature/sign/mail/request-subject]]'	=> 'A document is waiting for your signature',
	'[[/feature/sign/mail/request-title]]'		=> 'Please sign a document',
	'[[/feature/sign/mail/greeting]]'			=> 'Hello',
	'[[/feature/sign/mail/request-intro]]'		=> 'You\'re asked to sign this document. The button opens a page that shows it and asks for your signature – you don\'t need a password.',
	'[[/feature/sign/mail/request-button]]'		=> 'Read and sign',
	'[[/feature/sign/mail/request-valid]]'		=> 'The link is valid for',
	'[[/feature/sign/mail/request-days]]'		=> 'days.',
	'[[/feature/sign/mail/request-notice]]'		=> 'If you weren\'t expecting this email, ignore it. Without the link, nobody can sign for you.',
	'[[/feature/sign/mail/signed-subject]]'		=> 'Your signed document',
	'[[/feature/sign/mail/signed-title]]'		=> 'Thank you for signing',
	'[[/feature/sign/mail/signed-intro]]'		=> 'You have signed this document. The signed copy, with a record of the signing, is ready for you on the website. Sign in as a member to open it.',
	'[[/feature/sign/mail/signed-button]]'		=> 'Open signed document',
	'[[/feature/sign/mail/signed-notice]]'		=> 'If you didn\'t sign it, write to the website owner right away.',
	'[[/feature/sign/mail/owner-signed-subject]]'	=> 'A member signed a document',
	'[[/feature/sign/mail/owner-declined-subject]]'	=> 'A member declined to sign a document',
	'[[/feature/sign/mail/owner-changed-subject]]'	=> 'A document changed before a member could sign it',
	'[[/feature/sign/title/signed]]'		=> 'A member signed',
	'[[/feature/sign/title/declined]]'		=> 'A member declined',
	'[[/feature/sign/title/changed]]'		=> 'A document changed',
	'[[/feature/sign/mail/owner-document]]'		=> 'The document:',
	'[[/feature/sign/mail/owner-button]]'		=> 'Open Signatures panel',
	'[[/feature/sign/mail/closing]]'			=> 'Kind regards',
];
