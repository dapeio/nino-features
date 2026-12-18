<?php
// The class is not declared: features/Collections/ can only serve \Nino\Modules\Collections
return [
	'key'					=> 'collections',
	'name'				=> [ 'en_US' => 'Collections', 'de_DE' => 'Sammlungen' ],
	'description'	=> [
		'en_US' => 'Collections draws a list over the elements of a type, as components: a list and a filter, beside the loop and the table of Basis. Cards in a row, a table of prices or the rows of a team page are written as a call, with the fields of each element in it. A row of logos is a block over a type of your own.',
		'de_DE' => 'Sammlungen zeichnet eine Liste über die Elemente eines Typs als Komponenten: eine Liste und einen Filter, neben der Schleife und der Tabelle von Basis. Karten in einer Zeile, eine Preistabelle oder die Zeilen einer Teamseite schreibst Du als Aufruf, mit den Feldern jedes Elements darin. Eine Reihe von Logos ist ein Block über einen Typ Deiner Wahl.',
	],
	// What the Description tab shows: all six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [
			'[collection-list /services look="check"]' => [
				'en_US' => 'A list with one row for each element, drawn from what it holds; the looks are check, numbered and plain.',
				'de_DE' => 'Eine Liste mit einer Zeile je Element, gezeichnet aus dem, was darin steht; die Stile sind check, numbered und plain.',
			],
			'[collection-filter by=".category"]' => [
				'en_US' => 'Holds a collection, a list or a table of Basis and shows a button for each value of the field, which hides the rows of the others in the browser; all="…" labels the first one.',
				'de_DE' => 'Umschließt eine Sammlung, eine Liste oder eine Tabelle von Basis und zeigt für jeden Wert des Felds einen Knopf, der die Zeilen der anderen im Browser ausblendet; all="…" beschriftet den ersten.',
			],
		],
		'markup' => [
			'data-collection-value' => [
				'en_US' => 'The attribute that marks a row of a filtered collection with the value of its field; the script reads it.',
				'de_DE' => 'Das Attribut, das eine Zeile einer gefilterten Sammlung mit dem Wert ihres Felds kennzeichnet; das Skript liest es.',
			],
			'data-order' => [
				'en_US' => 'The attribute of the filter that lists the values in the order of the kernel\'s sort in the language of the page; the script puts the buttons in it.',
				'de_DE' => 'Das Attribut des Filters, das die Werte in der Ordnung der Sortierung des Kernels in der Sprache der Seite aufführt; das Skript stellt die Knöpfe danach.',
			],
			'lang' => [
				'en_US' => 'The row of a list for an element whose text is all from another language than the page\'s carries that language as its lang.',
				'de_DE' => 'Die Zeile einer Liste für ein Element, dessen Text ganz aus einer anderen Sprache als der der Seite stammt, trägt diese Sprache als lang.',
			],
			'sort, query' => [
				'en_US' => 'Read as [elements] reads them, but a field name or a character the kernel never uses ends the list: a query that cannot be read selects nothing.',
				'de_DE' => 'Gelesen wie bei [elements], aber ein Feldname oder ein Zeichen, das der Kernel nie nutzt, beendet die Liste: Eine Abfrage, die sich nicht lesen lässt, wählt nichts aus.',
			],
			'Tokens: collection-list' => [
				'en_US' => 'The tokens of collection-list: gap, columns, display.',
				'de_DE' => 'Die Tokens von collection-list: gap, columns, display.',
			],
			'Tokens: collection-filter' => [
				'en_US' => 'The tokens of collection-filter: gap, radius.',
				'de_DE' => 'Die Tokens von collection-filter: gap, radius.',
			],
		],
		'routes' => [],
		'panel' => [],
		'callbacks' => [],
		'install' => [
			'blocks/<key>/' => [
				'en_US' => 'Three blocks for the Builder, a list, a table and a row of logos over elements, which show the example elements until you choose what they show.',
				'de_DE' => 'Drei Blocks für den Builder, eine Liste, eine Tabelle und eine Reihe von Logos über Elemente, die die Beispielelemente zeigen, bis Du wählst, was sie zeigen.',
			],
			'blocks/logo-row/' => [
				'en_US' => 'The row of logos draws an image for each element; for its type create the fields image, name and optionally url under Elements, then choose it in Pages and the fields for the call.',
				'de_DE' => 'Die Reihe von Logos zeichnet ein Bild je Element; lege für den Typ unter Elemente die Felder Bild, Name und optional Adresse an, wähle ihn in Seiten und die Felder für den Aufruf.',
			],
			'blocks/jobs-list/' => [
				'en_US' => 'A block: a headline, an introduction and a row or card for each job; choose in the extended view which jobs it shows.',
				'de_DE' => 'Ein Block: eine Überschrift, eine Einleitung und eine Zeile oder Karte je Stelle; in der erweiterten Ansicht wählst Du, welche Stellen er zeigt.',
			],
			'text/<locale>.php' => [
				'en_US' => 'Puts the three words of the filter - All, Filter, Showing - into the Text panel, for the buttons and the names a screen reader reads.',
				'de_DE' => 'Bringt die drei Worte des Filters - Alle, Filter, Angezeigt - ins Panel Texte, für die Knöpfe und die Namen, die ein Screenreader liest.',
			],
		],
	],
	'category'		=> 'content',
	'version'			=> '1.2.0',
	'nino'				=> '^2.0',					// the kernel with the register of components
	'php'					=> [],
	'requires'		=> [ 'basis' ],
	'data'				=> [],
	'settings'		=> [],
	'assets'			=> [ '/features/Collections/assets/collection-filter.js' ],
];
