<?php
declare(strict_types=1);

// The words of the expenses on the surface at /crm (see Surface\Texts): flat keys, German, addressed with "Du". A %s is a place for a value. The sentences of the refusals of the actions of the package are error.<code>.
return [
	// division-hold
	'expenses.division-hold-names' => 'Ausgaben',
	'expenses.division-hold-why' => 'Ausgaben und Einnahmen tragen diese Sparte.',
	'error.crm_expenses_active' => 'Dieser Eintrag ist nicht storniert.',
	'error.crm_expenses_amount' => 'Betrag ist ungültig: erwartet wird eine Zahl ungleich 0 wie 12,50, höchstens 10.000.000,00.',
	'error.crm_expenses_category' => 'Kategorie ist ungültig: Wähle eine Kategorie, die zur Art des Eintrags passt.',
	'error.crm_expenses_changed' => 'Dieser Eintrag wurde inzwischen geändert. Der aktuelle Stand ist geladen.',
	'error.crm_expenses_division' => 'Sparte ist ungültig: Wähle eine Sparte aus der Liste.',
	'error.crm_expenses_files' => 'Dieser Eintrag hat Anhänge und lässt sich deshalb nicht löschen.',
	'error.crm_expenses_filter' => 'Der Filter ist ungültig.',
	'error.crm_expenses_foreign_service' => 'Leistung aus dem Ausland ist ungültig: erwartet wird Ja oder Nein.',
	'error.crm_expenses_format' => 'Die Angaben haben nicht das Format, das das CRM erwartet.',
	'error.crm_expenses_id' => 'Der Eintrag ist ungültig.',
	'error.crm_expenses_kind' => 'Art ist ungültig: erwartet wird Ausgabe oder Einnahme.',
	'error.crm_expenses_missing' => 'Diese Angabe fehlt.',
	'error.crm_expenses_paid_on' => 'Bezahlt am ist ungültig: erwartet wird ein Tag ab 2000, höchstens morgen.',
	'error.crm_expenses_receipt_date' => 'Rechnungsdatum ist ungültig: erwartet wird ein Tag ab 2000, höchstens morgen.',
	'error.crm_expenses_text' => 'Der Text ist ungültig: erwartet werden höchstens %s Zeichen ohne Steuerzeichen.',
	'error.crm_expenses_unknown' => 'Diesen Eintrag gibt es nicht.',
	'error.crm_expenses_void' => 'Dieser Eintrag ist storniert. Hebe die Stornierung auf, um ihn zu ändern.',
	'error.crm_expenses_year' => 'Steuerjahr ist ungültig: erwartet wird das Jahr der Zahlung oder das Jahr davor oder danach.',
];
