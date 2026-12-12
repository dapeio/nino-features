<?php
declare(strict_types=1);

// This feature's section of the privacy policy, in German and English, written for it, added to the type 'privacy' of Nino's Legal module by \Nino\Features::activate() through the unit's 'elements' key, which only ever adds
// (see \Nino\Elements::seed()). 'order' is a position among the module's sections, further features stand in 800-899; 880 is the CRM's, 890 the portal's and 895 the one of the exercises. The text is in the form the sanitizer gives a field with 'blocks'
// and carries no '&', no entity and no '['. It names what the code does: that the owner assigns exercises to a client as a plan, and that for each account of the client the package stores which exercise was marked as done on which day, and when.
return [
	'*' => [
		'crm-exercises' => [
			'order' => 895,
		],
	],
	'de_DE' => [
		'crm-exercises' => [
			'title' => 'Übungen im Kundenportal',
			'text' 	=> '<p>Für unsere Kunden stellen wir Übungen im Kundenportal bereit. Wir speichern, welche Übungen wir einem Kunden in welcher Reihenfolge zugewiesen haben, mit unserem Text dazu und dem Rhythmus, in dem sie anstehen. Die Konten des Kunden sehen diesen Plan, wenn sie im Portal angemeldet sind.</p><p>Markiert ein Konto eine Übung als erledigt, speichern wir für dieses Konto, welche Übung an welchem Tag als erledigt markiert wurde und zu welchem Zeitpunkt. Nimmt das Konto die Markierung zurück, löschen wir diese Angabe. Löschen wir das Konto oder den Kunden, löschen wir auch diese Angaben.</p><p>Rechtsgrundlage ist unser Vertrag mit Dir (Art. 6 Abs. 1 lit. b DSGVO). Fragen dazu beantworten wir gern: #/project/company/contact/email#</p>',
		],
	],
	'en_US' => [
		'crm-exercises' => [
			'title' => 'Exercises in the client portal',
			'text' 	=> '<p>For our clients we make exercises available in the client portal. We store which exercises we assigned to a client in which order, with our text on them and the rhythm in which they are due. The accounts of the client see this plan when they are signed in to the portal.</p><p>If an account marks an exercise as done, we store for that account which exercise was marked as done on which day and at what time. If the account takes the mark back, we delete that entry. If we delete the account or the client, we delete these entries as well.</p><p>The legal basis is our contract with you (Art. 6(1)(b) GDPR). We gladly answer questions about this: #/project/company/contact/email#</p>',
		],
	],
];
