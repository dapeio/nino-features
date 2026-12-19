<?php
// features/Basis/feature.php - what the Features panel reads. The class is not declared here: this
// directory can only ever serve \Nino\Modules\Basis. The features that build their pages of its components
// name it under 'requires'.
return [
	'key'					=> 'basis',
	'name'				=> [ 'en_US' => 'Basic components', 'de_DE' => 'Basis-Komponenten' ],
	'description'	=> [
		'en_US' => 'Header, footer, section, button, images and text blocks: the components a page is built of, with their standard look - readable, responsive, light and dark, and nothing more. Most features of the catalogue build their pages from it.',
		'de_DE' => 'Kopfbereich, Fußbereich, Sektion, Button, Bilder und Textblöcke: die Komponenten, aus denen eine Seite gebaut wird, mit ihrem Standard-Aussehen - lesbar, responsiv, hell und dunkel, und mehr nicht. Die meisten Features des Katalogs bauen ihre Seiten daraus.',
	],
	'manual'			=> [
		'shortcodes' => [
			'[header-wrap]' => [
				'en_US' => 'The header of the page, built like a section of rows and columns with [header-logo], [header-nav] and a button in them; ground, image, dim and height are its own, and sticky keeps it at the top.',
				'de_DE' => 'Der Kopf der Seite, wie ein Abschnitt aus Zeilen und Spalten gebaut, darin [header-logo], [header-nav] und ein Button; Grund, Bild, Abdunkeln und Höhe sind seine eigenen, sticky hält ihn oben fest.',
			],
			'[footer-wrap]' => [
				'en_US' => 'The foot of the page, built like a section of rows and columns - [footer-logo], [footer-nav] and what flows - with one [footer-legal] for the legal pages and the languages.',
				'de_DE' => 'Der Fuß der Seite, wie ein Abschnitt aus Zeilen und Spalten gebaut - [footer-logo], [footer-nav] und Fließendes - mit einem [footer-legal] für die Rechtstexte und die Sprachen.',
			],
			'[header-wrap ground="dark"]' => [
				'en_US' => 'The header takes what a section takes: ground (base, alt, tint, primary, dark, gradient-1, gradient-2), image, picture to show or hide the picture, dim and height as its own words.',
				'de_DE' => 'Der Kopf nimmt, was ein Abschnitt nimmt: ground (base, alt, tint, primary, dark, gradient-1, gradient-2), image, picture zum Zeigen oder Verbergen des Bildes, dim und height als eigene Worte.',
			],
			'[footer-wrap ground="dark"]' => [
				'en_US' => 'The foot takes what a section takes: ground (base, alt, tint, primary, dark, gradient-1, gradient-2), image, picture to show or hide the picture, dim and height as its own words.',
				'de_DE' => 'Der Fuß nimmt, was ein Abschnitt nimmt: ground (base, alt, tint, primary, dark, gradient-1, gradient-2), image, picture zum Zeigen oder Verbergen des Bildes, dim und height als eigene Worte.',
			],
			'[section-wrap]' => [
				'en_US' => 'A section of the page, with [section-row]s of [section-col]s; ground, image, picture on or off, veil, dim (strong), focus, height and valign are its own.',
				'de_DE' => 'Ein Abschnitt der Seite, mit [section-row]-Zeilen aus [section-col]-Spalten; Grund, Bild, picture on oder off, Schleier, dim (Kräftig), Fokus, Höhe und valign sind seine eigenen.',
			],
			'[section-wrap look="window"]' => [
				'en_US' => 'A section with a picture that stays in place while the page scrolls over it; focus acts on the window, not on the section.',
				'de_DE' => 'Ein Abschnitt mit einem Bild, das stehen bleibt, während die Seite darüber läuft; focus bezieht sich auf das Fenster, nicht auf den Abschnitt.',
			],
			'[section-col look="card"]' => [
				'en_US' => 'A card, a column that is a surface of its own: ground and pad are its own, bleed lets a picture that is the first child reach the edge, and link makes the link of the title cover the whole card.',
				'de_DE' => 'Eine Karte, eine Spalte als eigene Fläche: ground und pad sind ihre eigenen, bleed lässt ein Bild als erstes Kind bis an den Rand reichen, und link macht den Link des Titels zur ganzen Karte.',
			],
			'[section-col cover]' => [
				'en_US' => 'A card with its first element, a picture, behind the text: the text stands at the foot on a veil, and the token cover sets the least height.',
				'de_DE' => 'Eine Karte mit einem Bild als erstem Element hinter dem Text: Der Text steht unten auf einem Schleier, der Token cover legt die Mindesthöhe fest.',
			],
			'[section-col]' => [
				'en_US' => 'A column of a row: size 16 to 100, auto or fill; align start, center or end; hide off or on; and [section-title], [text], [button] and the rest in it.',
				'de_DE' => 'Eine Spalte einer Zeile: size 16 bis 100, auto oder fill; align start, center oder end; hide off oder on; und [section-title], [text], [button] und das Übrige darin.',
			],
			'[section-col size="50 m:25 l:16"]' => [
				'en_US' => 'size, align and hide take m: or l: in front to count from 768 px or from the large screen, so that 50 m:25 l:16 is a half, then a quarter, then a sixth of the row.',
				'de_DE' => 'size, align und hide nehmen m: oder l: davor und zählen dann ab 768 px oder ab dem großen Schirm, sodass 50 m:25 l:16 erst die Hälfte, dann ein Viertel, dann ein Sechstel der Zeile ist.',
			],
			'[section-row]' => [
				'en_US' => 'A row of columns in a section, a header or a footer: width regular, narrow, wide or full; gap 0 to 4; valign stretch, start, center or end; halign start, center, end or between.',
				'de_DE' => 'Eine Zeile aus Spalten in Abschnitt, Kopf oder Fuß: width regular, narrow, wide oder full; gap 0 bis 4; valign stretch, start, center oder end; halign start, center, end oder between.',
			],
			'[section-row reverse="on"]' => [
				'en_US' => 'reverse off or on turns the order of the columns around, and takes m: or l: in front to do so from 768 px or from the large screen.',
				'de_DE' => 'reverse off oder on dreht die Reihenfolge der Spalten um und nimmt m: oder l: davor, um das ab 768 px oder ab dem großen Schirm zu tun.',
			],
			'[section-title]' => [
				'en_US' => 'The title of a column, a heading in size s, m, l or xl with a link where the call has href, underlined as a link is; tag h1, h2, h3, h4 or div names the element.',
				'de_DE' => 'Der Titel einer Spalte, eine Überschrift in der Größe s, m, l oder xl, mit Link, wo der Aufruf href hat, unterstrichen wie ein Link; tag h1, h2, h3, h4 oder div nennt das Element.',
			],
			'[section-subtitle]' => [
				'en_US' => 'The quieter line below the title of a column, a leaf with no attribute of its own, written as plain text with inline markup.',
				'de_DE' => 'Die ruhigere Zeile unter dem Titel einer Spalte, ein Blatt ohne eigenes Attribut, als schlichter Text mit Inline-Markup geschrieben.',
			],
			'[section-col beside]' => [
				'en_US' => 'A column that sets its first item, an icon as a rule, on the left of the rest, which stands stacked beside it - also on a narrow screen; align says where the rest stands.',
				'de_DE' => 'Eine Spalte, die ihr erstes Element, in der Regel ein Icon, links neben die übrigen setzt, die daneben untereinander stehen - auch auf einem schmalen Schirm; align sagt, wo die übrigen stehen.',
			],
			'[header-logo]' => [
				'en_US' => 'The logo of the project in the header: light for a light ground, dark for a dark ground and href for the link, the start page by default; it stands once in a header.',
				'de_DE' => 'Das Logo des Projekts im Kopf: light für hellen Grund, dark für dunklen Grund und href für den Link, standardmäßig die Startseite; es steht einmal in einem Kopf.',
			],
			'[header-nav]' => [
				'en_US' => 'The menu of the header, a list that is a button on a small screen; menu names the menu, label its name for a screen reader, collapse small, always or never; once in a header.',
				'de_DE' => 'Das Menü des Kopfs, eine Liste, die auf kleinen Schirmen ein Knopf ist; menu nennt das Menü, label seinen Namen für Screenreader, collapse small, always oder never; einmal im Kopf.',
			],
			'[header-actions]' => [
				'en_US' => 'The room in the header beside the menu for buttons, a picture or a text.',
				'de_DE' => 'Der Platz im Kopf neben dem Menü für Buttons, ein Bild oder einen Text.',
			],
			'[footer-col]' => [
				'en_US' => 'A column of the footer that holds flow, a logo or a menu, as wide as size says - 25, 33, 50, 66, 75 or 100, with m: or l: in front to count from 768 px or from the large screen.',
				'de_DE' => 'Eine Spalte des Fußes, die Fließendes, ein Logo oder ein Menü hält, so breit, wie size es sagt - 25, 33, 50, 66, 75 oder 100, mit m: oder l: davor, um ab 768 px oder ab dem großen Schirm zu zählen.',
			],
			'[footer-logo]' => [
				'en_US' => 'The logo of the project in the footer, one picture on every ground, with the alt text the picture has, else the one of alt, or marked as decoration with decorative.',
				'de_DE' => 'Das Logo des Projekts im Fuß, ein Bild auf jedem Grund, mit dem Alternativtext des Bildes, sonst dem von alt, oder mit decorative als Schmuck gekennzeichnet.',
			],
			'[footer-nav]' => [
				'en_US' => 'The menu of the footer: the entries of a menu of the project as a list that has a name for a screen reader; menu names the menu and label that name.',
				'de_DE' => 'Das Menü des Fußes: die Einträge eines Menüs des Projekts als Liste, die für einen Screenreader einen Namen hat; menu nennt das Menü und label diesen Namen.',
			],
			'[footer-legal]' => [
				'en_US' => 'The line of the law at the foot of the page: the copyright, the legal pages and the languages of the project; it stands once in a footer.',
				'de_DE' => 'Die Rechtszeile am Fuß der Seite: das Urheberrecht, die Rechtstexte und die Sprachen des Projekts; sie steht einmal in einem Fuß.',
			],
			'[locale-switch]' => [
				'en_US' => 'The languages of the project as a list or, folded, as a menu with the current language in its button; show name or code, collapse never or always, current whether the current one is listed.',
				'de_DE' => 'Die Sprachen des Projekts als Liste oder aufklappbar als Menü mit der aktuellen Sprache im Knopf; show name oder code, collapse never oder always, current ob die aktuelle gelistet wird.',
			],
			'[button]' => [
				'en_US' => 'A link that looks like a button, or a span of the same look where it has no address: href and target self or blank, tone primary, secondary, outline or quiet, size s, m or l, and wide.',
				'de_DE' => 'Ein Link, der wie ein Button aussieht, oder ohne Adresse ein span in derselben Form: href und target self oder blank, tone primary, secondary, outline oder quiet, size s, m oder l und wide.',
			],
			'[button-group]' => [
				'en_US' => 'A row of [button]s that stands at the start of its box, or with align center or end in the middle or at the end of it.',
				'de_DE' => 'Eine Reihe von [button]-Knöpfen, die am Anfang ihres Kastens steht oder mit align center oder end in der Mitte oder am Ende.',
			],
			'[image]' => [
				'en_US' => 'The picture of a slot or of an image field with alt, decorative, caption and href; ratio and fit shape it, height 1 to 4 sets a fixed height, and focus says which part stays when it is cropped.',
				'de_DE' => 'Das Bild eines Platzes oder eines Bildfelds mit alt, decorative, caption und href; ratio und fit formen es, height 1 bis 4 setzt eine feste Höhe, und focus sagt, welcher Teil beim Beschneiden bleibt.',
			],
			'[quote]' => [
				'en_US' => 'A quotation with its author: the text, name, role, image for the portrait and href for the source, which makes the name a link; the mark before the words is the one of the language of the text.',
				'de_DE' => 'Ein Zitat mit Urheber: der Text, name, role, image für das Porträt und href für die Quelle, die den Namen zum Link macht; das Zeichen vor dem Text ist das der Sprache des Textes.',
			],
			'[table]' => [
				'en_US' => 'A table from one text - a line a row, " | " or a tab between the cells - or from table-row calls, with a collection over elements; head, rowhead, caption, numbers; rows of calls stand in a column.',
				'de_DE' => 'Eine Tabelle aus einem Text, Zeile für Zeile, Zellen durch " | " oder Tabulator getrennt, oder aus table-row-Aufrufen, auch einer Sammlung; head, rowhead, caption, numbers; Zeilen nur in einer Spalte.',
			],
			'[table-row]' => [
				'en_US' => 'A row of a table, made of the table-cell calls it holds; the first row of a table is its head, and a collection of rows draws one row for each element.',
				'de_DE' => 'Eine Zeile einer Tabelle, aus den table-cell-Aufrufen darin; die erste Zeile einer Tabelle ist ihr Kopf, und eine Sammlung von Zeilen zeigt je Element eine Zeile an.',
			],
			'[table-cell .price as="currency"]' => [
				'en_US' => 'A cell of a row: a fixed text="…", a ~name or the field of the element of a collection, written by the format as names; a cell with no text stays an empty cell.',
				'de_DE' => 'Eine Zelle einer Zeile: ein fester text="…", ein ~name oder das Feld des Elements einer Sammlung, geschrieben im Format, das as nennt; eine Zelle ohne Text bleibt eine leere Zelle.',
			],
			'[text]' => [
				'en_US' => 'A text with paragraphs and lists: size s, m or l, format inline, lines or blocks, and the room between its paragraphs set by the token text.gap.',
				'de_DE' => 'Ein Text mit Absätzen und Listen: size s, m oder l, format inline, lines oder blocks, und der Raum zwischen den Absätzen durch das Token text.gap.',
			],
			'[spacer]' => [
				'en_US' => 'Room between two things, size 1 to 6 with 2 by default, a step of the page and no token of a part.',
				'de_DE' => 'Raum zwischen zwei Dingen, size 1 bis 6, standardmäßig 2, ein Schritt der Seite und kein Token eines Teils.',
			],
			'[icon]' => [
				'en_US' => 'One of the pictures of icons/ as a line drawing in the colour of its ground: name, size s, m, l or xl (m by default) and label as the name for a screen reader - without it the icon is decoration.',
				'de_DE' => 'Eines der Bilder aus icons/ als Strichzeichnung in der Farbe ihres Grunds: name, size s, m, l oder xl (standardmäßig m) und label als Name für einen Screenreader - ohne ist das Icon Zierde.',
			],
			'[html]' => [
				'en_US' => 'A block of markup that is cleaned before it is drawn, in a page or in flow; where Basis is off it and what stands in it draws nothing.',
				'de_DE' => 'Ein Block Markup, der gesäubert wird, bevor er gezeichnet wird, in einer Seite oder im Fluss; wo Basis aus ist, zeichnet er nichts, und was darin steht, auch nicht.',
			],
			'[accordion]' => [
				'en_US' => 'Entries that open and close with no script, each an [accordion-item], written or from a [collection] loop (an id there is dropped): single keeps one open, open first opens the first drawn.',
				'de_DE' => 'Einträge, die sich ohne Skript öffnen, je ein [accordion-item], geschrieben oder aus einer [collection]-Schleife (eine id dort entfällt): single hält einen offen, open first den ersten gezeichneten.',
			],
			'[accordion-item title="~question"]' => [
				'en_US' => 'One entry of an accordion: title is the line that is always shown, tag div, h2, h3 or h4 names the element it is written in, and what stands in it is shown while it is open.',
				'de_DE' => 'Ein Eintrag eines Akkordeons: title ist die Zeile, die immer zu sehen ist, tag div, h2, h3 oder h4 nennt ihr Element, und was im Eintrag steht, ist zu sehen, solange er offen ist.',
			],
			'[collection /services sort="title" limit="6"]' => [
				'en_US' => 'Draws what it holds once for each element of the type, the fields read with .name; empty="…" is the text where there is none.',
				'de_DE' => 'Zeichnet, was darin steht, einmal für jedes Element des Typs, die Felder mit .name gelesen; empty="…" ist der Text, wenn es keines gibt.',
			],
			'[collection /team][image .photo][text .title][/collection]' => [
				'en_US' => 'The fields of the element are read in what a collection holds too: the title in a text, the image field as a picture with the alt text its model names.',
				'de_DE' => 'Die Felder des Elements werden auch in dem gelesen, was eine Sammlung umschließt: der Titel in einem Text, das Bildfeld als Bild mit dem Alt-Text, den sein Modell nennt.',
			],
			'[collection-list /services look="check"]' => [
				'en_US' => 'A list with one row for each element, looks check, numbered and plain; sort and query as in [elements], but a query that cannot be read selects nothing.',
				'de_DE' => 'Eine Liste mit einer Zeile je Element, Stile check, numbered und plain; sort und query wie bei [elements], aber eine Abfrage, die sich nicht lesen lässt, wählt nichts aus.',
			],
			'[collection-filter by=".category"]' => [
				'en_US' => 'Holds a [collection-list], a [table] or a [collection] and shows a button for each value of the field, which hides the rows of the others in the browser; all="…" labels the first one.',
				'de_DE' => 'Umschließt eine [collection-list], eine [table] oder eine [collection] und zeigt für jeden Wert des Felds einen Knopf, der die Zeilen der anderen im Browser ausblendet; all="…" beschriftet den ersten.',
			],
		],
		'markup' => [
			'<name>--ground-<word>' => [
				'en_US' => 'The class a ground (base, alt, tint, primary, dark, gradient-1, gradient-2) is written as, for every component that has one; Nino.css names the roles for what stands on it.',
				'de_DE' => 'Die Klasse, als die ein Grund (base, alt, tint, primary, dark, gradient-1, gradient-2) geschrieben wird, für jede Komponente, die einen hat; Nino.css nennt die Rollen für das, was darauf steht.',
			],
			'data-collection-value, data-order, lang' => [
				'en_US' => 'data-collection-value and data-order mark the rows and the order of a filter, which assets/collection-filter.js reads; a row for an element in another language than the page carries lang.',
				'de_DE' => 'data-collection-value und data-order bezeichnen die Zeilen und die Ordnung eines Filters, die assets/collection-filter.js liest; eine Zeile für ein Element in anderer Sprache als der Seite trägt lang.',
			],
			'--brand-..., --page-...' => [
				'en_US' => 'The tokens the standard parts read, set in Nino.css; a project turns them in assets/style.css.',
				'de_DE' => 'Die Tokens, die die Standard-Teile lesen, gesetzt in Nino.css; ein Projekt dreht sie in assets/style.css.',
			],
			'Tokens: button' => [
				'en_US' => 'Tokens of button: space, space-inline, radius, size, height (also -s, -l), line, weight, transform, tracking (may be negative), fill, text, gradient; of button-group: gap, direction, justify, width.',
				'de_DE' => 'Tokens von button: space, space-inline, radius, size, height (auch -s, -l), line, weight, transform, tracking (auch negativ), fill, text, gradient; von button-group: gap, direction, justify, width.',
			],
			'Tokens: footer-wrap / footer-col / footer-logo / footer-legal / footer-nav' => [
				'en_US' => 'The tokens of footer-wrap: space, size, line; of footer-col: gap; of footer-logo: height, grayscale, opacity; of footer-legal: direction; of footer-nav: direction.',
				'de_DE' => 'Die Tokens von footer-wrap: space, size, line; von footer-col: gap; von footer-logo: height, grayscale, opacity; von footer-legal: direction; von footer-nav: direction.',
			],
			'Tokens: header-wrap / header-logo / accordion' => [
				'en_US' => 'The tokens of header-wrap: space, line, shadow; of header-logo: height, size; of accordion: gap, line, radius.',
				'de_DE' => 'Die Tokens von header-wrap: space, line, shadow; von header-logo: height, size; von accordion: gap, line, radius.',
			],
			'Tokens: header-nav' => [
				'en_US' => 'The tokens of header-nav: gap, size, weight, transform, tracking (signed: may be negative), align (left, centre or right), font, toggle, radius.',
				'de_DE' => 'Die Tokens von header-nav: gap, size, weight, transform, tracking (signed: darf negativ sein), align (links, Mitte oder rechts), font, toggle, radius.',
			],
			'Token: header-nav.align' => [
				'en_US' => 'header-nav.align places a menu straight in header-wrap from 768 px; in a column of a row the column places it with its own align.',
				'de_DE' => 'header-nav.align richtet ein Menü direkt in header-wrap ab 768 px aus; in einer Spalte einer Zeile richtet die Spalte es mit ihrem align aus.',
			],
			'Tokens: header-actions' => [
				'en_US' => 'The tokens of header-actions: display shows or hides the actions of a header that holds them straight in header-wrap (a header of rows is changed in the Theme lab), and gap.',
				'de_DE' => 'Die Tokens von header-actions: display zeigt oder verbirgt die Aktionen eines Kopfs, der sie direkt in header-wrap hat (ein Kopf aus Zeilen wird im Theme-Lab geändert), und gap.',
			],
			'icons: accessibility to chef-hat' => [
				'en_US' => 'Names: accessibility, activity, arrow-down, arrow-left, arrow-right, arrow-up, arrow-up-right, award, badge-check, banknote, beer, briefcase, cake, calendar, calendar-check, car, check, chef-hat.',
				'de_DE' => 'Namen: accessibility, activity, arrow-down, arrow-left, arrow-right, arrow-up, arrow-up-right, award, badge-check, banknote, beer, briefcase, cake, calendar, calendar-check, car, check, chef-hat.',
			],
			'icons: chevron-right to heart' => [
				'en_US' => 'Names: chevron-right, circle-check, clipboard-check, clock, coffee, cog, contact, credit-card, drill, droplet, euro, file-text, flower-2, folder, gavel, globe, hammer, handshake, hard-hat, heart.',
				'de_DE' => 'Namen: chevron-right, circle-check, clipboard-check, clock, coffee, cog, contact, credit-card, drill, droplet, euro, file-text, flower-2, folder, gavel, globe, hammer, handshake, hard-hat, heart.',
			],
			'icons: heart-pulse to printer' => [
				'en_US' => 'Names: heart-pulse, hospital, house, landmark, leaf, lightbulb, mail, map, map-pin, message-circle, mountain, navigation, paintbrush, phone, phone-call, piggy-bank, pill, pizza, plug, printer.',
				'de_DE' => 'Namen: heart-pulse, hospital, house, landmark, leaf, lightbulb, mail, map, map-pin, message-circle, mountain, navigation, paintbrush, phone, phone-call, piggy-bank, pill, pizza, plug, printer.',
			],
			'icons: receipt to zap' => [
				'en_US' => 'Names: receipt, recycle, ruler, scale, send, shield-check, smartphone, square-check, star, stethoscope, sun, syringe, thumbs-up, tree-pine, truck, user, users, utensils, wallet, wine, wrench, zap.',
				'de_DE' => 'Namen: receipt, recycle, ruler, scale, send, shield-check, smartphone, square-check, star, stethoscope, sun, syringe, thumbs-up, tree-pine, truck, user, users, utensils, wallet, wine, wrench, zap.',
			],
			'Tokens: icon / text / quote' => [
				'en_US' => 'The tokens of icon: size, size-s, size-l, size-xl, stroke, colour (follows the ground); of text: size, size-s, size-l, gap, measure, columns; of quote: size, line, gap.',
				'de_DE' => 'Die Tokens von icon: size, size-s, size-l, size-xl, stroke, colour (folgt dem Grund); von text: size, size-s, size-l, gap, measure, columns; von quote: size, line, gap.',
			],
			'locale-switch-list, locale-switch-current' => [
				'en_US' => 'The markup of the language switch: a locale-switch-list holds a locale-switch-link for each other language and a locale-switch-current, a span; folded, a locale-switch-menu, a details, holds it.',
				'de_DE' => 'Das Markup der Sprachwahl: eine locale-switch-list hält je anderer Sprache einen locale-switch-link und ein locale-switch-current, ein span; aufklappbar hält ein locale-switch-menu, ein details, sie.',
			],
			'locale-switch in header-actions' => [
				'en_US' => 'In header-actions a language switch is hidden under 768 px; a folded one does not close on a click beside it and is cut off in a card, which clips - take collapse never there.',
				'de_DE' => 'In header-actions ist eine Sprachwahl unter 768 px ausgeblendet; eine aufklappbare schließt sich nicht bei einem Klick daneben und wird in einer Karte abgeschnitten - dort collapse never nehmen.',
			],
			'Tokens: image / locale-switch / table / collection-list / collection-filter' => [
				'en_US' => 'The tokens of image: radius, height, caption-size, grayscale; of locale-switch: gap; of table: pad, line; of collection-list: gap, columns, display; of collection-filter: gap, radius.',
				'de_DE' => 'Die Tokens von image: radius, height, caption-size, grayscale; von locale-switch: gap; von table: pad, line; von collection-list: gap, columns, display; von collection-filter: gap, radius.',
			],
			'Tokens: section-wrap / section-row / section-col' => [
				'en_US' => 'The tokens of section-wrap: space, rule, rule-colour; of section-row: gap, narrow, wide; of section-col: pad, radius, line, shadow, cover.',
				'de_DE' => 'Die Tokens von section-wrap: space, rule, rule-colour; von section-row: gap, narrow, wide; von section-col: pad, radius, line, shadow, cover.',
			],
			'Tokens: section-title' => [
				'en_US' => 'The tokens of section-title: space, size-s, size, size-l, size-xl, weight, leading, transform, tracking (signed: may be negative), colour, rule, style.',
				'de_DE' => 'Die Tokens von section-title: space, size-s, size, size-l, size-xl, weight, leading, transform, tracking (signed: darf negativ sein), colour, rule, style.',
			],
			'Tokens: section-subtitle' => [
				'en_US' => 'The tokens of section-subtitle: size, weight, transform, tracking (signed: may be negative), colour, style.',
				'de_DE' => 'Die Tokens von section-subtitle: size, weight, transform, tracking (signed: darf negativ sein), colour, style.',
			],
			'table, table-wrap, table-row, table-cell' => [
				'en_US' => 'The markup of a table: a table-wrap box that scrolls, with the table in it; a table-row is a tr, a table-cell a th with a scope or a td, and table-cell--number marks a number.',
				'de_DE' => 'Das Markup einer Tabelle: eine Hülle table-wrap, die scrollt, mit der table darin; eine table-row ist ein tr, eine table-cell ein th mit scope oder ein td, table-cell--number markiert eine Zahl.',
			],
			'Tokens: accordion-item' => [
				'en_US' => 'The tokens of accordion-item: pad, size, weight, marker (plus, chevron or none); chevron and none need a browser that answers style queries, another one shows the plus.',
				'de_DE' => 'Die Tokens von accordion-item: pad, size, weight, marker (plus, chevron oder none); chevron und none brauchen einen Browser mit Style-Queries, ein anderer zeigt das Plus.',
			],
			'details[name="accordion-<n>"]' => [
				'en_US' => 'With single on, the entries of one accordion share the name accordion-<n>, so that the browser keeps one open; an older browser does not know it and opens several.',
				'de_DE' => 'Bei single on teilen sich die Einträge eines Akkordeons den Namen accordion-<n>, sodass der Browser einen offen hält; ein älterer Browser kennt ihn nicht und öffnet mehrere.',
			],
			'Print: accordion-item' => [
				'en_US' => 'A closed entry prints no text: only the title of it and what an open entry holds are on paper.',
				'de_DE' => 'Ein geschlossener Eintrag druckt seinen Text nicht: Auf Papier stehen nur sein Titel und das, was ein offener Eintrag enthält.',
			],

			'gap="2", pad="2", height="3"' => [
				'en_US' => 'The fixed steps 0 to 4 of gap, pad and height are factors on the token of the same size, so a token set on :root turns every step with it and the steps keep their order.',
				'de_DE' => 'Die festen Stufen 0 bis 4 von gap, pad und height sind Faktoren auf dem Token gleicher Größe, sodass ein Token auf :root jede Stufe mitdreht und die Stufen ihre Reihenfolge behalten.',
			],
			'details[data-header-menu]' => [
				'en_US' => 'The folded menu is a details of the browser whose open list lies over the window under the header; a menu of another component that says data-header-menu is held the same way.',
				'de_DE' => 'Das gefaltete Menü ist ein details des Browsers, dessen offene Liste unter dem Kopf über dem Fenster liegt; ein Menü einer anderen Komponente, das data-header-menu sagt, wird ebenso gehalten.',
			],
			'assets/header-nav.js' => [
				'en_US' => 'The one script of the feature, in the script bundle while Basis is on: it closes an open menu with Escape and keeps the page behind it inert; without it the menu is the details and nothing more.',
				'de_DE' => 'Das eine Skript des Features, im Skript-Bündel, solange Basis an ist: es schließt ein offenes Menü mit Escape und hält die Seite dahinter inert; ohne es ist das Menü das details und nicht mehr.',
			],
			'/module/basis/navigation/<name>' => [
				'en_US' => 'Words from the time Basis was a module are read here where the feature has none; the next switch-on or update puts the standard words below /feature/basis/navigation/, where own ones go.',
				'de_DE' => 'Worte aus der Modul-Zeit von Basis werden hier gelesen, wo das Feature keine hat; das nächste Einschalten oder Update legt Standardworte unter /feature/basis/navigation/ ab, dort trägt man eigene ein.',
			],
			'blocks/hero-full' => [
				'en_US' => 'A hero with a full screen picture under a veil, a headline, a line and a button; its form is the full height, its variants are image-compact and plain without the picture.',
				'de_DE' => 'Ein Hero mit einem Bild über den ganzen Schirm unter einem Schleier, mit Überschrift, Zeile und Button; seine Form ist die volle Höhe, seine Varianten sind image-compact und plain ohne das Bild.',
			],
			'blocks/hero-centered' => [
				'en_US' => 'A hero centered on a colour with a headline, a line and two buttons.',
				'de_DE' => 'Ein Hero, zentriert auf einer Farbe, mit Überschrift, Zeile und zwei Buttons.',
			],
			'blocks/page-header' => [
				'en_US' => 'A small header of a page: a title and a line in a narrow row.',
				'de_DE' => 'Ein kleiner Kopf einer Seite: ein Titel und eine Zeile in einer schmalen Zeile.',
			],
			'blocks/split-image-text' => [
				'en_US' => 'A section of picture and text side by side, one above the other on a phone; its form has the picture on the left, its variant image-right has it on the right.',
				'de_DE' => 'Ein Abschnitt aus Bild und Text nebeneinander, auf dem Telefon untereinander; seine Form hat das Bild links, seine Variante image-right hat es rechts.',
			],
			'blocks/text-narrow' => [
				'en_US' => 'A narrow section of a title and a text for a page that is read.',
				'de_DE' => 'Ein schmaler Abschnitt aus Titel und Text für eine Seite, die gelesen wird.',
			],
			'blocks/three-columns' => [
				'en_US' => 'Three columns of cards, each a [section-col look="card"] with a title and a text.',
				'de_DE' => 'Drei Spalten aus Karten, jede ein [section-col look="card"] mit Titel und Text.',
			],
			'blocks/header-line' => [
				'en_US' => 'A header in one line: the logo, the menu and a button in header-actions, which the token header-actions.display shows or hides.',
				'de_DE' => 'Ein Kopf in einer Zeile: das Logo, das Menü und ein Button in header-actions, das der Token header-actions.display zeigt oder verbirgt.',
			],
			'blocks/footer-columns' => [
				'en_US' => 'A footer with columns: a short text, the menu and the legal line, built of a row and its columns.',
				'de_DE' => 'Ein Fuß mit Spalten: ein kurzer Text, das Menü und die Rechtszeile, aus einer Zeile und ihren Spalten gebaut.',
			],
			'blocks/list-over-elements' => [
				'en_US' => 'A headline and a list with a row for each element of a type, which shows the example elements until you choose what it shows; its variants are offset and tinted.',
				'de_DE' => 'Eine Überschrift und eine Liste mit einer Zeile je Element eines Typs, die die Beispielelemente zeigt, bis Du wählst, was sie zeigt; ihre Varianten sind offset und tinted.',
			],
			'blocks/table-over-elements' => [
				'en_US' => 'A headline and a table with a row for each element of a type, which shows the example elements until you choose what it shows.',
				'de_DE' => 'Eine Überschrift und eine Tabelle mit einer Zeile je Element eines Typs, die die Beispielelemente zeigt, bis Du wählst, was sie zeigt.',
			],
			'blocks/logo-row' => [
				'en_US' => 'A headline and a row of logos, one for each element of a type; for its type create the fields image, name and optionally url under Elements, then choose it in Pages and the fields for the call.',
				'de_DE' => 'Eine Überschrift und eine Reihe von Logos, eines je Element eines Typs; lege für den Typ unter Elemente die Felder image, name und optional url an, wähle ihn in Seiten und die Felder für den Aufruf.',
			],
			'blocks/jobs-list' => [
				'en_US' => 'A headline, an introduction and a row for each job, with a note on unsolicited applications; its variant is cards; choose in the extended view which jobs it shows.',
				'de_DE' => 'Eine Überschrift, eine Einleitung und eine Zeile je Stelle, dazu ein Hinweis auf Initiativbewerbungen; ihre Variante ist cards; in der erweiterten Ansicht wählst Du, welche Stellen sie zeigt.',
			],
		],
		'routes' => [],
		'panel' => [],
		'callbacks' => [
			'/nino/components/parts' => [
				'en_US' => 'Asked for the standard part of each of its thirteen groups before it goes into the style bundle; a theme answers another css file, or an empty one for none.',
				'de_DE' => 'Wird für den Standard-Teil jeder seiner dreizehn Gruppen gefragt, bevor er ins Stil-Bündel kommt; ein Theme antwortet eine andere css-Datei oder eine leere für keine.',
			],
		],
		'install' => [
			'text/<locale>.php' => [
				'en_US' => 'Puts the words of the menus, the table and the filter - Main, Menu, Footer, Table, All, Filter, Showing - into the Text panel, for the names of the buttons, lists and boxes a screen reader reads.',
				'de_DE' => 'Bringt die Worte der Menüs, der Tabelle und des Filters - Haupt, Menü, Fußbereich, Tabelle, Alle, Filter, angezeigt - ins Panel Texte, für die Namen der Knöpfe und Listen, die ein Screenreader liest.',
			],
		],
	],
	'assets'			=> [ '/features/Basis/assets/header-nav.js', '/features/Basis/assets/collection-filter.js' ],
	'category'		=> 'content',
	'version'			=> '1.3.0',
	'nino'				=> '^2.0',
];
