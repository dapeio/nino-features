<?php
declare(strict_types=1);

// This feature's section of the privacy policy, in German and English, written for it, added to the type 'privacy' of Nino's Legal module by \Nino\Features::activate() through the unit's 'elements' key, which only ever adds
// (see \Nino\Elements::seed()). 'order' is a position among the module's sections, further features stand in 800-899; 890 is the portal's, 891 the one of the documents and 892 the one of Files. The text is in the form the sanitizer gives a
// field with 'blocks' and carries no '&', no entity and no '['. It names what the code does where the portal is on: that the owner releases a document to the accounts of a client, what the three acts of a customer keep (the order of an offer
// with its optional consents, the decline with its reason, the report of a payment) and the mails about them.
return [
	'*' => [
		'crm-documents' => [
			'order' => 891,
		],
	],
	'de_DE' => [
		'crm-documents' => [
			'title' => 'Belege im Kundenportal',
			'text' 	=> '<p>Für unsere Kunden stellen wir Belege wie Angebote, Rechnungen, Gutschriften und Verträge im Kundenportal bereit, sobald wir sie freigeben. Wir speichern, wann wir einen Beleg freigegeben oder die Freigabe zurückgenommen haben, welchen Satz wir dazu geschrieben haben und wann wir an eine Rechnung erinnert haben. Die Konten des Kunden bekommen dazu eine E-Mail, an die wir den Beleg nicht anhängen. Sehen kann einen freigegebenen Beleg, wer als Mitglied der Gruppe des Kunden angemeldet ist; die PDF-Datei und, wo es sie gibt, die E-Rechnung kann nur dieser Kunde herunterladen.</p><p>Bestellt ein Kunde ein Angebot, lehnt er es ab oder meldet er eine Zahlung, halten wir fest: das Konto mit Name und E-Mail-Adresse, den Zeitpunkt, die IP-Adresse und den Browser der Anfrage, den Beleg so, wie die Seite ihn zeigte, den Satz, dem der Kunde zugestimmt hat, bei einer Ablehnung den Grund, den er nennt, und welche freiwilligen Einwilligungen er bei der Bestellung angekreuzt hat. Eine Einwilligung gilt, bis der Kunde sie widerruft; der Widerruf gilt für die Zukunft. Über Bestellung, Ablehnung und Zahlungsmeldung schicken wir eine E-Mail an uns und, bei einer Bestellung, eine Bestätigung an das Konto.</p><p>Rechtsgrundlage ist unser Vertrag mit Dir (Art. 6 Abs. 1 lit. b DSGVO), für die Aufbewahrung von Rechnungen unsere gesetzliche Pflicht (Art. 6 Abs. 1 lit. c DSGVO) und für die freiwilligen Einwilligungen Deine Einwilligung (Art. 6 Abs. 1 lit. a DSGVO). Fragen dazu beantworten wir gern: #/project/company/contact/email#</p>',
		],
	],
	'en_US' => [
		'crm-documents' => [
			'title' => 'Documents in the client portal',
			'text' 	=> '<p>For our clients we make documents such as offers, invoices, credit notes and contracts available in the client portal as soon as we release them. We store when we released a document or took the release back, which sentence we wrote with it and when we reminded about an invoice. The accounts of the client get a mail about it, to which we do not attach the document. A released document can be seen by whoever is signed in as a member of the group of the client; the PDF file and, where there is one, the electronic invoice can be downloaded by this client only.</p><p>When a client orders an offer, declines it or reports a payment we keep: the account with name and e-mail address, the time, the IP address and the browser of the request, the document as the page showed it, the sentence the client agreed to, with a decline the reason it gives, and which optional consents it ticked with the order. A consent holds until the client revokes it; a revocation holds for the future. About an order, a decline and a report of a payment we send a mail to ourselves and, for an order, a confirmation to the account.</p><p>The legal basis is our contract with you (Art. 6 para. 1 lit. b GDPR), for keeping invoices our legal duty (Art. 6 para. 1 lit. c GDPR) and for the optional consents your consent (Art. 6 para. 1 lit. a GDPR). We gladly answer questions about this: #/project/company/contact/email#</p>',
		],
	],
];
