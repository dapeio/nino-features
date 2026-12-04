<?php
declare(strict_types=1);

// Die Worte der Kommentare auf der Oberfläche unter /crm (siehe Surface\Texts): flache Schlüssel. Ein %s ist ein Platz für einen Wert
return [
	'error.crm_mediareview_empty' => 'Der Kommentar ist leer.',
	'error.crm_mediareview_long' => 'Ein Kommentar darf bis zu %s Zeichen haben.',
	'error.crm_mediareview_format' => 'Die Anfrage hat nicht die Form, die die Aktion nimmt.',
	'error.crm_mediareview_unknown' => 'Unter den Dateien der Kunden gibt es keine solche Audio- oder Videodatei und keinen solchen Kommentar.',
	'error.crm_mediareview_hidden' => 'Ein Gast eines Projekts schreibt keine Kommentare.',
	'error.crm_mediareview_closed' => 'Zu dieser Datei sind keine Kommentare möglich.',
	'mediareview.hold-label' => 'Kommentare',
	'mediareview.hold-accounts' => 'Die Konten der Mitglieder sind nicht lesbar, daher ist nicht bekannt, welche Kommentare die Mitglieder des Kunden geschrieben haben. Solange das so ist, blieben Kommentare des Kunden zurück.',
	'mediareview.task-comment' => '%s hat "%s" kommentiert',
	'mediareview.task-reply' => '%s hat auf "%s" geantwortet',
	'mediareview.task-someone' => 'Ein Kunde',
	'mediareview.line-mediareview-comments' => 'Kommentare zu Audio- und Videodateien',
	'mediareview.detail-mediareview-comments-ok' => 'Jeder Kommentar gehört zu einer Datei, die die Dateiverwaltung kennt.',
	'mediareview.detail-mediareview-comments-loose' => 'Kommentare zu %s Dateien, die die Dateiverwaltung nicht kennt. Lösche sie.',
	'mediareview.detail-mediareview-comments-index' => 'Der Index der Dateien ist nicht lesbar, die Kommentare werden nicht geprüft.',
	'mediareview.detail-mediareview-comments-off' => 'Die Dateiverwaltung ist nicht an, die Kommentare werden nicht geprüft.',
	'mailnotes.sw-mediareview_owner' => 'Mail an mich, wenn ein Kunde eine Audio- oder Videodatei kommentiert',
	'mailnotes.hint-mediareview_owner' => 'Die Mail geht an die Kontaktadresse der Firma und nennt die Datei und den Kommentar.',
	'mailnotes.sw-mediareview_members' => 'Mail an den Kunden, wenn ich auf seinen Kommentar antworte',
	'mailnotes.hint-mediareview_members' => 'Beim Antworten ist der Schalter vorbelegt; die Mail führt zur Seite, auf der der Kunde den Kommentar geschrieben hat.',
];
