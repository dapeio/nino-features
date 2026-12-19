<?php
// The class is not declared: features/ThemeLab/ can only serve \Nino\Modules\ThemeLab
return [
	'key'					=> 'theme-lab',
	'name'				=> [ 'en_US' => 'Theme lab', 'de_DE' => 'Theme-Lab' ],
	'description'	=> [
		'en_US' => 'The theme lab is the workshop for the working theme of the project: a work surface with the website beside it, showing the changes that aren\'t saved yet. Only accounts with the lab permission can use it. Its three areas - looks, blocks and details - set the tokens, looks, parts, blocks, CSS and details of the theme: the looks are a table with the page and one row for each group of components, a row opens the list of the looks of its group - the base look, the built-in looks and the looks of the theme, to add, make the default, duplicate and delete; the page has such a list for its own looks, which can also be hidden from the choice of a page -, and a look opens in an editor of its tokens, CSS and details, with the preview beside it, the blocks are a table whose variants open as a view of their own, a button in the bar opens the block pool as a window that shows the blocks of every source as live tiles, a group for each block under the heading of its kind with a tile for each of its forms - a hidden form too -, imports the forms that are ticked with one button and offers the looks the block brings, takes a block of the working theme into the pool of the project, duplicates and deletes the blocks of that pool, imports the looks of the look pool into the working theme the same way - the feature delivers looks to start from -, takes a look of the working theme into it and downloads both pools as one file, and only the editor of a look keeps the preview beside it, and it saves the result as one of your themes or downloads it as a file.',
		'de_DE' => 'Das Theme-Lab ist die Werkstatt für das Arbeits-Theme des Projekts: eine Arbeitsfläche mit der Website daneben, die die noch nicht gespeicherten Änderungen zeigt. Nur Konten mit der Berechtigung für das Lab können es nutzen. Seine drei Bereiche - Stile, Blocks und Angaben - setzen Tokens, Stile, Teile, Blocks, CSS und Angaben des Themes: Die Stile sind eine Tabelle mit der Seite und einer Zeile je Gruppe von Komponenten, eine Zeile öffnet die Liste der Stile ihrer Gruppe - den Grundstil, die eingebauten Stile und die Stile des Themes, zum Hinzufügen, als Standard festlegen, Duplizieren und Löschen; die Seite hat eine solche Liste für ihre eigenen Stile, die sich außerdem bei der Wahl einer Seite ausblenden lassen -, und ein Stil öffnet sich in einem Editor für seine Tokens, sein CSS und seine Angaben, mit der Vorschau daneben, die Blocks sind eine Tabelle, deren Varianten sich in einer eigenen Ansicht öffnen, eine Schaltfläche in der Leiste öffnet den Blockpool als Fenster, das die Blocks aller Quellen als Live-Kacheln zeigt, eine Gruppe je Block unter der Überschrift seiner Art mit einer Kachel je Form - auch einer ausgeblendeten -, die angekreuzten Formen mit einer Schaltfläche importiert und die Stile anbietet, die der Block mitbringt, nimmt einen Block des Arbeits-Themes in den Blockpool des Projekts auf, dupliziert und löscht die Blocks dieses Pools, importiert die Stile des Stilpools auf dieselbe Weise ins Arbeits-Theme - das Feature liefert Stile als Muster mit -, nimmt einen Stil des Arbeits-Themes in ihn auf und lädt beide Pools als eine Datei herunter, und nur der Editor eines Stils behält die Vorschau daneben, und das Ergebnis lässt sich als eigenes Theme speichern oder als Datei herunterladen.',
	],
	// All six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [],
		'routes' => [
			'?nino-preview=<token>' => [
				'en_US' => 'Any page of the website, opened with the token of the lab by the session that has it, shows the working theme with the changes of the lab applied, as long as the token is valid.',
				'de_DE' => 'Jede Seite der Website, mit dem Token des Labs von der Sitzung aufgerufen, die es hat, zeigt das Arbeits-Theme mit den Änderungen des Labs, solange das Token gilt.',
			],
			'?nino-preview=<token> for a block' => [
				'en_US' => 'A block of the working theme that is being edited, shown alone on a page of its own, for the session that has the token of its draft and the lab permission.',
				'de_DE' => 'Ein Block des Arbeits-Themes, der bearbeitet wird, allein auf einer eigenen Seite angezeigt, für die Sitzung mit dem Token seines Entwurfs und der Berechtigung für das Lab.',
			],
			'?nino-preview=<token> for the tile of a block' => [
				'en_US' => 'A block or a look, alone on a page of its own as the picture of its tile, without the website\'s scripts, for the session with the token of its draft and the lab permission.',
				'de_DE' => 'Ein Block oder ein Stil, allein auf einer eigenen Seite als Bild seiner Kachel, ohne die Skripte der Website, für die Sitzung mit dem Token seines Entwurfs und der Berechtigung für das Lab.',
			],
			'/?nino-demo=<group>&nino-preview=<token>' => [
				'en_US' => 'The demo of a group of components on a page of its own, for the account with the lab permission and the token of its draft; for everyone else the start page responds as usual.',
				'de_DE' => 'Die Demo einer Gruppe von Komponenten auf einer eigenen Seite, für das Konto mit der Berechtigung für das Lab und dem Token seines Entwurfs; für alle anderen antwortet die Startseite wie gewohnt.',
			],
		],
		'panel' => [
			'Theme lab' => [
				'en_US' => 'The work surface for the working theme, with the block pool and a look pool of delivered and own looks, kept in data/theme-lab/; needs /_admin/theme-lab/manage, which no role has by default.',
				'de_DE' => 'Die Arbeitsfläche für das Arbeits-Theme, mit Blockpool und einem Stilpool aus gelieferten und eigenen Stilen, in data/theme-lab/; braucht /_admin/theme-lab/manage, das keine Rolle von sich aus hat.',
			],
			'Blocks of features' => [
				'en_US' => 'The window Import blocks lists the blocks of every installed feature, on or off, and names the feature on each tile; a form that needs a feature that is off is grey.',
				'de_DE' => 'Das Fenster „Blocks importieren“ listet die Blocks jedes installierten Features, auch ausgeschaltet, und nennt das Feature auf der Kachel; eine Form, die ein ausgeschaltetes Feature braucht, ist grau.',
			],
			'Additions' => [
				'en_US' => 'Under the looks of a component, the section Additions lists its additions, each a word on an axis with its values; Add addition makes one, Edit sets the values and Delete removes it.',
				'de_DE' => 'Der Abschnitt „Zusätze“ unter den Stilen einer Komponente listet ihre Zusätze; „Zusatz hinzufügen“ legt einen an (Achse und Wort), „Bearbeiten“ setzt die Werte, „Löschen“ löscht ihn.',
			],
			'Additions and looks' => [
				'en_US' => 'A look is a form with CSS and a tile, and a call names one; an addition holds only values, a call may name several, and a word is either a look or an addition of a component.',
				'de_DE' => 'Ein Stil ist eine Form mit CSS und Kachel, ein Aufruf verwendet einen; ein Zusatz hat nur Werte, ein Aufruf kann mehrere verwenden, und ein Wort ist bei einer Komponente entweder Stil oder Zusatz.',
			],
			'Additions: axes' => [
				'en_US' => 'Add addition leaves out a word when an attribute of the component says the same, such as its size; an addition of that word that exists stays in the list, marked with the attribute.',
				'de_DE' => 'Bei „Zusatz hinzufügen“ fehlt ein Wort, wenn ein Attribut der Komponente dasselbe sagt, etwa ihre Größe; ein vorhandener Zusatz mit diesem Wort bleibt in der Liste, mit dem Attribut gekennzeichnet.',
			],
			'Additions in the look pool' => [
				'en_US' => 'Copy to look pool puts a saved addition into the look pool; the window Import looks lists additions for each component, without preview, and Import addition writes one into the working theme.',
				'de_DE' => 'Im Stilpool stehen Zusätze als Liste je Komponente, ohne Kachel; „In den Stilpool kopieren“ legt einen dort ab, „Zusatz importieren“ schreibt einen ins Arbeits-Theme.',
			],
			'Hidden block' => [
				'en_US' => 'The switch Hidden in the list of blocks leaves a block out of Insert block in Pages; sections that have it keep it, and accounts with the right Show hidden still get it, marked.',
				'de_DE' => 'Der Schalter Ausgeblendet in der Blockliste nimmt einen Block aus „Block einfügen“ in „Seiten“; Sektionen mit ihm behalten ihn, Konten mit dem Recht „Ausgeblendetes anzeigen“ bekommen ihn markiert.',
			],
			'Header and footer of the website' => [
				'en_US' => 'Set as standard on a form of a header or footer block makes it the header or footer of the website, asking first where the website shows one of its own.',
				'de_DE' => 'Als Standard festlegen an der Form eines Kopf- oder Fußblocks macht sie zum Kopf- oder Fußbereich der Website und fragt vorher, wo die Website einen eigenen zeigt.',
			],
		],
		'callbacks' => [
			'/nino/http/request' => [
				'en_US' => 'Checks whether the request contains the draft of a block, which is shown alone, or the draft of the lab with a demo; only a demo turns the start page into the demo of that group.',
				'de_DE' => 'Prüft, ob die Anfrage den Entwurf eines Blocks enthält, der allein angezeigt wird, oder den des Labs mit einer Demo; nur eine Demo macht die Startseite zur Demo der Gruppe.',
			],
			'/builder/keep' => [
				'en_US' => 'Answers the hook of the Builder for saving a block: allows it with the lab permission on a website that uses a theme and saves the block of a page with its images.',
				'de_DE' => 'Beantwortet den Hook des Builders zum Speichern eines Blocks: erlaubt es mit der Berechtigung für das Lab auf einer Website mit Theme und speichert den Block samt Bildern im Arbeits-Theme.',
			],
			'/builder/offer' => [
				'en_US' => 'Answers the hook of the Builder for the dialog Insert block: on a website that uses a theme it takes the blocks of the features out of the list and says that they are imported in the lab.',
				'de_DE' => 'Beantwortet den Hook des Builders für den Dialog „Block einfügen“: Auf einer Website mit Theme nimmt es die Blocks der Features aus der Liste und sagt, dass sie im Lab importiert werden.',
			],
			'/builder/form' => [
				'en_US' => 'Answers the hook of the Builder for the place of a form: with the lab permission on a website that uses a theme it names the lab and the address of the form of a block of the working theme.',
				'de_DE' => 'Beantwortet den Hook des Builders für den Ort einer Form: mit der Berechtigung für das Lab auf einer Website mit Theme nennt es das Lab und die Adresse der Form eines Blocks im Arbeits-Theme.',
			],
			'/nino/http/response' => [
				'en_US' => 'Answers the start page of a request that contains the draft of the lab and asks for a demo with the demo page, not saved and not for search engines.',
				'de_DE' => 'Beantwortet die Startseite einer Anfrage, die den Entwurf des Labs enthält und eine Demo verlangt, mit der Seite der Demo, nicht gespeichert und nicht für Suchmaschinen.',
			],
		],
		'install' => [],
	],
	'category'		=> 'design',
	'version'			=> '1.2.34',
	'nino'				=> '^2.0',					// the kernel with the draft of a preview and the demo of a group of components
	'requires'		=> [ 'basis', 'theme', 'builder', 'design' ],
	// The own block pool of the project is the folder data/theme-lab/pool/ and its own look pool data/theme-lab/pool-looks/. A backup holds both and a restore puts back exactly the pools the backup had, with no callback: the working theme is Theme's and the draft is the kernel's preview
	'data'				=> [ '/data/theme-lab' ],
	'settings'		=> [],
];
