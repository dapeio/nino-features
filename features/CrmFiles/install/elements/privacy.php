<?php
declare(strict_types=1);

// This feature's section of the privacy policy, in German and English, written for it, added to the type 'privacy' of Nino's Legal module by \Nino\Features::activate() through the unit's 'elements' key, which only ever adds
// (see \Nino\Elements::seed()). 'order' is a position among the module's sections, further features stand in 800-899; 880 is the CRM's and 840 the one of Files. The text is in the form the sanitizer gives a field with 'blocks'
// and carries no '&', no entity and no '['. It names what the code does: that the files of a client are in a folder of the group of the client and nobody else sees them, what the two tables hold (which project has which folder, since
// when a client may download the files of a project, and by which account the owner did it), that the owner downloads a choice of files as a ZIP that lives for the length of one request, and that deleting a client deletes
// its folders with the files.
return [
	'*' => [
		'crm-files' => [
			'order' => 892,
		],
	],
	'de_DE' => [
		'crm-files' => [
			'title' => 'Dateien von Kunden',
			'text' 	=> '<p>Für unsere Kunden halten wir Dateien in Ordnern, die zur Gruppe des Kunden gehören: Ordner zu seinen Projekten, einen Ordner, in den er hochladen kann, und weitere. Wir speichern, welcher Ordner zu welchem Projekt gehört, wann und mit welchem Konto wir ihn angelegt haben, seit wann der Kunde die Dateien eines Projekts herunterladen darf und mit welchem Konto wir das eingestellt haben. Sehen kann die Dateien eines Kunden, wer als Mitglied seiner Gruppe angemeldet ist, soweit die Datei sichtbar geschaltet ist, und wir; solange der Download eines Projekts nicht freigegeben ist, können Musik, Videos, Bilder und PDF-Dateien nur abgespielt oder angezeigt und Dateien des Projekts nicht gespeichert werden; Dateien, die das Mitglied selbst hochgeladen hat, und der Upload-Ordner sind davon ausgenommen. Ordner einer Kundengruppe, die zu keinem Projekt des Kunden gehören, sind für Mitglieder gesperrt, ausgenommen der Upload-Ordner; solange die Löschung eines Kunden nicht fertig ist, sind alle seine Ordner für seine Mitglieder gesperrt. Ein Mitglied erfährt weder den Namen noch den Inhalt eines Ordners, der für es gesperrt ist, und keine Mail nennt eine Datei darin.</p><p>Wählen wir mehrere Dateien aus, um sie gemeinsam herunterzuladen, packen wir sie für die Dauer dieser einen Anfrage in eine ZIP-Datei auf dem Server; sie wird gelöscht, sobald die Anfrage zu Ende ist; bricht der Server die Anfrage ab, räumt die nächste ZIP-Anfrage sie nach spätestens einer Stunde weg. Löschen wir einen Kunden, löschen wir seine Ordner mit allen Dateien darin und die Uploads, die in ihnen begonnen und nicht fertig wurden; entfernen wir ein Projekt, löschen wir seinen Ordner mit, wenn keine Datei darin liegt. Andere angefangene Uploads, die nicht fertig wurden, nimmt die Dateiverwaltung selbst weg, sobald sie einen Tag alt sind und der nächste Upload beginnt. Ist dieses Feature ausgeschaltet, gilt für die Dateien nur noch die Regel der Dateiverwaltung.</p><p>Rechtsgrundlage ist unser Vertrag mit Dir (Art. 6 Abs. 1 lit. b DSGVO). Möchtest Du eine Datei löschen lassen, schreib uns: #/project/company/contact/email#</p>',
		],
	],
	'en_US' => [
		'crm-files' => [
			'title' => 'Files of clients',
			'text' 	=> '<p>For our clients we keep files in folders that belong to the group of the client: folders for its projects, a folder it can upload into, and others. We store which folder belongs to which project, when and by which account we made it, since when the client may download the files of a project and by which account we set that. The files of a client can be seen by whoever is signed in as a member of its group, as far as the file is visible, and by us; as long as the download of a project is not released, music, videos, pictures and PDF files can only be played or shown and the files of the project cannot be saved; files the member uploaded itself and the upload folder are left out of that. Folders of the group of a client that belong to no project of the client are shut to members, except the upload folder; as long as the deletion of a client is not through, all its folders are shut to its members. A member is told neither the name nor the content of a folder that is shut to it, and no mail names a file of it.</p><p>If we choose several files to download them together, we pack them into a ZIP file on the server for the length of that one request; it is deleted as soon as the request is over; if the server ends the request, the next ZIP request takes it away after an hour at the latest. If we delete a client, we delete its folders with all the files in them and the uploads that were begun in them and not finished; if we remove a project, we delete its folder with it where no file is in it. Other uploads that were begun and not finished are taken away by the file management itself once they are a day old and the next upload begins. If this feature is switched off, only the rule of the file management applies to the files.</p><p>The legal basis is our contract with you (Art. 6(1)(b) GDPR). If you want a file deleted, write to us: #/project/company/contact/email#</p>',
		],
	],
];
