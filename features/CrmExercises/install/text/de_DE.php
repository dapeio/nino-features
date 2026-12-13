<?php
declare(strict_types=1);

// The words the site says - merged into the project's own text/de_DE.php on every activation, add-only: a key the project already has stays. From then on an
// editor keeps them current in the Text panel and never opens a feature directory. The panel's own words are a different set, in features/CrmExercises/Surface/text/.
return [

	// What the Elements panel, the Dashboard and the roles call the type (the workbench's word: the unit's blacklist keeps it out of the Text panel)
	'[[/_admin/elements/type/crm-exercises/title]]'	=> 'Übungen',

	// The page of the exercises in the portal and its parts
	'[[/_nino/webpage/portal/exercises/name]]' => 'Übungen',
	'[[/_nino/webpage/portal/exercises/title]]' => 'Übungen',
	'[[/_nino/webpage/portal/exercises/description]]' => 'Hier siehst Du Deine Übungen von {owner} und kannst sie als erledigt markieren.',
	'[[/feature/crm-exercises/portal/list]]' => 'Deine Übungen',
	'[[/feature/crm-exercises/portal/empty]]' => 'Im Moment hat {owner} Dir keine Übungen zugewiesen. Sobald das geschieht, siehst Du sie hier.',
	'[[/feature/crm-exercises/portal/unavailable]]' => 'Die Übungen lassen sich gerade nicht laden. Versuch es später noch einmal.',
	'[[/feature/crm-exercises/portal/done]]' => 'Erledigt',
	'[[/feature/crm-exercises/portal/mark-done]]' => 'Als erledigt markieren',
	'[[/feature/crm-exercises/portal/take-back]]' => 'Markierung zurücknehmen',
	'[[/feature/crm-exercises/portal/media]]' => 'Dateien und Links',
	'[[/feature/crm-exercises/portal/download]]' => 'Herunterladen',
	'[[/feature/crm-exercises/portal/new-tab]]' => '(öffnet in einem neuen Tab)',
	'[[/feature/crm-exercises/portal/gone]]' => 'Die Datei ist nicht mehr da.',
	'[[/feature/crm-exercises/portal/files-unreadable]]' => 'Die Dateien lassen sich gerade nicht laden. Versuch es später noch einmal.',
	'[[/feature/crm-exercises/portal/state-done]]' => 'Als erledigt markiert.',
	'[[/feature/crm-exercises/portal/state-undone]]' => 'Markierung zurückgenommen.',
	'[[/feature/crm-exercises/portal/state-expired]]' => 'Die Seite war zu lange geöffnet, deshalb wurde nichts gespeichert. Lade die Seite neu und versuch es noch einmal.',
	'[[/feature/crm-exercises/portal/state-limit]]' => 'Das waren zu viele Versuche in kurzer Zeit. Warte etwas und versuch es dann noch einmal.',
	'[[/feature/crm-exercises/portal/state-invalid]]' => 'Diese Übung lässt sich so nicht abhaken. Lade die Seite neu.',
];
