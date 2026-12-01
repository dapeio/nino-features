# Ein Theme schreiben

**Sprache:** [English](themes.md) · Deutsch

Diese Anleitung führt Dich von einem leeren Projekt zu einem Theme-Paket, das sich in einem anderen Projekt installieren lässt und, wenn Du willst, im Katalog steht. Sie geht zuerst den Weg, auf dem die Werkbank ein Theme baut; die Dateien selbst zu schreiben ist der zweite Weg, und die letzten Abschnitte sind das Nachschlagewerk für beide.

## Was ein Theme ist

Ein Theme ist ein Ordner aus einfachen Dateien, ohne Code. Es sagt der Website, wie ihre Komponenten aussehen:

- `theme.json` - der Schlüssel, die Version, der Name, die Beschreibung und ein Vorschlag für die Marke;
- ein **Teil** für die Seite und je einer für jede **Gruppe** von Komponenten (Buttons, Sektion, Kopfbereich und so weiter): `parts/<group>/part.json`, und bei einer Gruppe dazu `part.css`;
- `theme.css`, das CSS des ganzen Themes, wenn es eines hat;
- eigene Blocks, ein Bild `preview.webp`, `LICENSE.txt` und `README.md`, wenn es sie hat.

Ein Teil sagt, welche **Regler** seiner Gruppe er stellt. Ein Regler ist eine Leiter aus fünf **Stufen**, von -2 bis +2 mit 0 in der Mitte, etwa der Abstand oben und unten an einer Sektion. Eine **Variante** ist ein benanntes Aussehen einer Komponente, etwa „Band“ für eine Sektion.

Die Liste der Themes zeigt drei Arten. Ein eigenes Theme liegt in `private/themes/<key>/` und ist das, das Du baust und änderst. Ein hochgeladenes Theme liegt in `private/packages/themes/<key>/`, und dort ändert es niemand. Ein mitgeliefertes Theme, „Nino“, kommt mit dem Feature. Solange kein Theme angewendet ist, wird die Website mit den Standard-Teilen gezeichnet. Das Anwenden kopiert das Theme in den Stand der Website; eine Änderung am Ordner zeigt sich auf der Website erst, wenn Du das Theme erneut anwendest.

Die Farben, die Schriften und der Modus einer Website sind ihre **Marke**, und die Marke gehört dem Projekt. Ein Theme schlägt sie nur vor: Ein Wert, den das Projekt nicht selbst gesetzt hat, folgt dem Theme, und ein Wert, den es gesetzt hat, bleibt.

## Bevor Du anfängst

Du brauchst die Features Basis-Komponenten (der Schlüssel ist `basis`), Builder, Themes und Themelab. Öffne **Features**, wähle den Reiter **Inaktiv** und drücke in der Zeile von Themelab **Aktivieren**. Die Frage nennt, was mit eingeschaltet wird: Basis-Komponenten, Builder und Themes. In der Leiste stehen danach **Theme**, **Seiten** und **Themelab**.

Ein Theme zeigt sich auf einer Seite, die aus Komponenten gebaut ist. Die Startseite und die Kontaktseite eines neuen Projekts sind es nicht: Sie nehmen die Markenfarben des Themes und nichts von seinen Teilen. Eine Seite aus Blocks machst Du in [Blocks, Kopfbereich und Fußbereich](#blocks-kopfbereich-und-fußbereich).

## In der Werkbank beginnen

1. Öffne **Theme**. Der Reiter **Themes** zeigt die Themes als Karten. Die Karte von „Nino“ hat zwei Symbol-Knöpfe: **Bearbeiten** und **Theme „Nino“ duplizieren**.
2. Drücke den Knopf zum Duplizieren. Schreibe im Dialog **Theme duplizieren** unter **Name des Themes** einen Namen, etwa `Robin`, und drücke **Theme duplizieren**. Die Meldung sagt: Das Theme „Robin“ ist angelegt.
3. Auf der Karte steht **Eigenes**. Ihr Ordner ist `private/themes/robin/`, mit `theme.json`, einem Teil für die Seite, den Kopfbereich, den Fußbereich und die Sektion und dem Block `hero-band`, den „Nino“ mitbringt. Die Website zeigt weiter die Standard-Teile.
4. Drücke an der Karte **Bearbeiten**. Der Editor hat links die Liste der Gruppen (Marke, Seitenbasis, Kopfbereich, Bilder, Buttons, Sektion, Textblöcke, Fußbereich), darunter **Einstellungen** und **Theme-CSS**, rechts eine Vorschau und unten eine Leiste mit **Zurücksetzen**, **Speichern** und **Auf Website anwenden**.

Ein Theme aus einem Paket wird nie überschrieben; **Als eigenes Theme speichern** und **Duplizieren** in seinen **Einstellungen** machen ein eigenes Theme daraus.

Die Beschreibung von „Nino“ ist länger als 240 Zeichen, und eine Kopie trägt sie mit. Das Theme lässt sich erst exportieren, wenn Du die Beschreibung kürzt (siehe [Die Angaben des Pakets](#die-angaben-des-pakets)).

## Farben und Schriften

1. Öffne im Editor die Gruppe **Marke**. **Farben** ist offen; schreibe in **Markenfarbe 1** eine Farbe, etwa `#b8321c`. Die Zeile darunter nennt den Kontrast der Schrift darauf.
2. Drücke **Speichern**. Solange kein Theme auf der Website ist, sagt der Editor, dass die Marke gespeichert wird und gilt, sobald ein Theme angewendet ist.

Die Zeilen **Schrift**, **Modus** und **Logo** der Gruppe stellen die Schriften der Titel, der Texte und der Buttons, den hellen oder dunklen Modus und das Logo. Eine Schrift ist `system-sans`, `system-serif`, `system-mono` oder eine Schrift, die in `public/fonts/` installiert ist; der Reiter **Schriftarten** installiert eine aus einem Repository und braucht das Netz.

Das Speichern schreibt die Marke, die gilt, in `theme.json`, hier `"color-1": "#b8321c"`. In einem anderen Projekt gilt sie für jeden Wert, den dieses Projekt nicht selbst gesetzt hat. Wo sie von einem Wert abweicht, den das Projekt gesetzt hat, fragt **Anwenden**, welche gelten soll: **Mit der Marke des Themes anwenden** oder **Mit der eigenen Marke anwenden**; die Frage nennt die Werte, etwa „Markenfarbe 1: Theme #1c7a3a, Website #b8321c“.

## Teile, Stufen und CSS

Öffne eine Gruppe, zum Beispiel **Sektion**. Der Bildschirm zeigt:

- **Verwenden aus**: der Teil, den die Gruppe nimmt. Zur Wahl stehen der Standard-Teil des Features, die Teile der installierten Themes (hier „Nino“) und Dein eigener Teil, sobald Du ihn gespeichert hast (die Liste nennt ihn „abgewandelt“).
- **CSS des Teils**: das `part.css` des Teils. Es beginnt mit dem CSS des Teils, den Du unter **Verwenden aus** gewählt hast. Du schreibst es hier, die Vorschau folgt dem, was Du tippst, und **Speichern** schreibt es als `parts/section/part.css` in Dein Theme.
- Die Regler der Gruppe: **Standard-Variante** (bei der Sektion **Regulär** oder **Band**) und die Zeilen mit den Stufen **-2**, **-1**, **0**, **+1**, **+2**. Das Speichern schreibt sie als `standard` und `values` in `part.json`.

Das Feld hält das CSS an die Regeln eines Teils (siehe [Nachschlagen: die CSS-Regeln](#nachschlagen-die-css-regeln)). Bricht das CSS eine, sagt das Feld es in einer Zeile, etwa: Das CSS des Teils „Sektion“ hält die Regeln für Teile nicht ein: enthält !important. Der Editor sagt dann, dass der Teil dieses Themes ruht und an seiner Stelle der Standard-Teil steht, bis die Zeile stimmt. Wählst Du unter **Verwenden aus** einen anderen Teil, während das Feld geändert ist, fragt ein Dialog, ob das CSS verworfen werden soll.

Das Feld schreibt nur `part.css`. Die Leitern, die eigenen Regler, die Varianten und der Vertrag stehen in `part.json`, und das schreibst Du von Hand (siehe [Mit Dateien arbeiten](#mit-dateien-arbeiten) und [Nachschlagen: part.json](#nachschlagen-partjson)).

Die Klasse einer Variante ist `<component>--variant-<name>`, für die Variante „band“ einer Sektion `.section-wrap--variant-band`. Eine Regel für `.section-wrap--band` besteht jede Prüfung und zeichnet nichts.

**Theme-CSS** im Editor ist das `theme.css` des Themes: Es steht hinter den Teilen und reist mit dem Paket. Der Reiter **Eigenes CSS** ist etwas anderes: Er schreibt `private/assets/style.css`, das der Website gehört, und kein Theme und kein Paket enthält es.

## Blocks, Kopfbereich und Fußbereich

Ein Block ist ein fertiges Stück einer Seite. Ein Theme kann Blocks mitbringen; Du machst sie im **Themelab**.

1. Öffne **Themelab** und drücke **Neuer Block**. Schreibe einen Namen, etwa `Teaser`, wähle eine **Kategorie** wie „Angebot“, wähle unter **Beginnen mit** „Kopie von „50/50: Bild und Text“ · Basis-Komponenten“ und drücke **Block anlegen**. Der Editor des Blocks öffnet sich, und der Block ist der Ordner `private/blocks/teaser/`.
2. Damit der Block ein eigenes Bild hat, wähle das Bild im Baum, drücke **Bild bearbeiten**, dann **Eigenes Bild hochladen**, und drücke **Speichern**. Das Bild wird `images/picture.webp` des Blocks.
3. Einen Kopfbereich machst Du ebenso: **Neuer Block**, die Kategorie **Kopfbereich**, und unter **Beginnen mit** die eine Kopie, die angeboten wird, „Kopfbereich in einer Zeile“. Nenne ihn `Banner`. Ein Kopfbereich beginnt immer mit einer Kopie, ein Fußbereich auch.
4. Um die Blocks zu sehen, öffne **Seiten** und drücke **Neue Seite**. Schreibe einen Namen und für jede Sprache eine eigene Adresse, etwa `Demo` mit `/demo` und `/en/demo`, wähle unter **Beginnt mit dem Block** „Teaser“ und drücke **Seite anlegen**.
5. Öffne den Reiter **Kopf-/Fußbereich** und drücke **Neuer Kopf-/Fußbereich**. Schreibe einen Namen und ein **Wort** (`banner`), wähle unter **Gemacht aus** „Kopfbereich: Ein Block“ und drücke **Anlegen**; wähle dann den Block „Banner“. Die Meldung fügt hinzu, dass noch keine Seite den Kopfbereich zeigt.
6. Öffne die Seite „Demo“, wähle **Kopf-/Fußbereich dieser Seite**, wähle „Banner“, drücke **Kopf-/Fußbereich setzen** und **Speichern**. Die Seite `/demo` zeigt den Kopfbereich, und das Bild jedes Blocks ist mitgekommen.

Der Standard-Kopfbereich und der Standard-Fußbereich eines Projekts sind freies HTML. Im Reiter **Kopf-/Fußbereich** heißt es bei ihnen „Standard · Freies HTML“. **Auswählen** bei einem von ihnen ersetzt ihn als Ganzes durch einen Block: Die Frage sagt, dass das freie HTML mit seinen Texten und Links wegfällt. **Kopfbereich: letzte Wahl rückgängig machen** im Menü der Zeile (der Knopf **Weitere Aktionen**) holt es zurück.

Um das Theme bei der Arbeit zu sehen, drücke in der Leiste des Editors **Auf Website anwenden**, bestätige im Dialog und öffne `/demo`. Zeigt die Website das Theme schon, fragt **Speichern** zuerst - der Dialog heißt **Theme der Website speichern** -, weil Besucher die Änderung sofort sehen. Wo sich nur die Marke geändert hat, heißt die Frage **Marke speichern**.

## Die Angaben des Pakets

Öffne den Editor Deines Themes und öffne **Einstellungen**.

| Feld | Was es hält |
| --- | --- |
| **Name des Themes auf Deutsch**, **Name des Themes auf Englisch** | der Name in zwei Sprachen; ein leerer nimmt den anderen |
| **Version** | drei Zahlen, etwa `1.0.0` |
| **Beschreibung auf Deutsch**, **Beschreibung auf Englisch** | je eine Zeile, höchstens 240 Zeichen |
| **Lizenz**, **Liesmich** | der Text von `LICENSE.txt` und von `README.md`, je bis 64 KB; kein Text, keine Datei |
| **Bild** | **Bild wählen**: ein PNG, JPEG oder WebP bis 2 MB, aus dem der Server die Datei `preview.webp` macht |

**Speichern** schreibt die Felder. Das Bild wird sofort geschrieben, wenn Du es wählst. Ein Katalog zeigt jedes Theme an seinem Bild und nimmt keines ohne.

Vor **Exportieren** prüft der Editor das Paket. Solange etwas nicht stimmt, sagt der Knopf warum: „Nicht exportierbar: ...“. Meist ist es die Beschreibung einer Kopie von „Nino“, und der Satz sagt, dass der Wert „description“ höchstens 240 Zeichen hat. Schreibe einen eigenen Satz, speichere, und die Prüfung besteht.

## Export und Probe in einem anderen Projekt

1. Drücke **Exportieren**. Der Dialog listet die eigenen Blocks des Projekts, auch die Kopfbereiche. Hake die an, die zum Theme gehören, und drücke **Mit den gewählten Blocks exportieren**, oder drücke **Ohne Blocks exportieren**. Die Datei ist `robin-1.0.0.tar.gz`: ein Ordner, nach dem Schlüssel benannt, mit den Dateien des Themes und den Blocks, die Du angehakt hast, neben den Blocks, die der Ordner schon hat.
2. Öffne in einem zweiten Projekt **Theme** und drücke **Theme hochladen**. Wähle im Dialog **Theme hochladen** unter **Theme-Paket** mit **Datei wählen** die Datei und drücke **Paket prüfen**.
3. Der Dialog **Dieses Theme installieren?** nennt das Theme, seine Version, die Zahl der Teile und Blocks und was mit jedem Block geschieht, und bietet **Lizenz**, **Abbrechen**, **Als eigenes Theme kopieren** und **Installieren** an. Das Theme ist installiert, und es ist nicht angewendet.
4. Drücke an der Karte **Anwenden** und im Dialog **Auf Website anwenden**. Die Website zeigt die Markenfarbe des Themes, baue in diesem Projekt dieselbe Seite (Block und Kopfbereich) und vergleiche, und sie sieht so aus wie im ersten Projekt.
5. **Blocks ins Projekt übernehmen** an der Karte legt die Blocks des Themes ins Projekt. Den Schlüssel jedes Blocks trägt schon der Block des Themes selbst; deshalb schreibt es einen Block als Kopie unter einem neuen Schlüssel: Aus „Teaser“ wird `teaser-2`. Nichts wird überschrieben, und das Bild eines Blocks kommt mit.

Ein Block mit dem Schlüssel `hero-band` bleibt draußen: Der Dialog sagt, dass „Nino“ schon einen Block dieses Schlüssels hat. Eine Kopie von „Nino“ trägt diesen Block. Willst Du die Meldung nicht, lösche den Ordner `blocks/hero-band/` Deines Themes; der nächste Export lässt ihn aus.

## Eine höhere Version

Ein Projekt, in dem ein Theme installiert ist, nimmt eine höhere Version davon. Erhöhe **Version** in den **Einstellungen** Deines Themes, etwa auf `1.1.0`, speichere und exportiere. Lade die Datei im anderen Projekt hoch. Was der Dialog anbietet, hängt davon ab, was die Website zeigt:

- Zeigt die Website das Theme, heißt der Knopf **Ersetzen und anwenden**. Eine Frage sagt, dass die Website sofort die Version 1.1.0 zeigt und dass **Letzten Stand wiederherstellen** die alte Version zurückbringt. Danach: Das Theme „Robin“ ist durch Version 1.1.0 ersetzt, und die Website zeigt sie.
- Zeigt die Website ein anderes Theme, hake **Die installierte Version ersetzen** an und drücke **Ersetzen**. Die Website ändert sich dadurch nicht.

Ein Paket mit derselben oder einer älteren Version wird nicht zum Ersetzen angeboten: „Nur eine höhere Version ersetzt es.“ **Letzten Stand wiederherstellen** steht in den **Einstellungen** im Editor des Themes.

## Mit Dateien arbeiten

Du kannst ein Theme ohne den Editor schreiben. Lege den Ordner in `private/themes/<key>/` des Projekts. Die Liste zeigt ihn sofort als eigenes Theme, und er lässt sich anwenden wie jedes andere.

Änderst Du eine Datei eines Themes, das die Website zeigt, sagt die Karte: Der Ordner ist anders als das, was die Website zeigt. Drücke an der Karte oder in der Leiste des Editors **Erneut anwenden**, und die Website zeigt den Ordner; zuerst kommt der Dialog **Auf Website anwenden**. Die Liste vergleicht `theme.json`, `theme.css`, `LICENSE.txt`, `README.md` und jedes `part.json` und `part.css`; ein Bild oder ein Block gehört nicht dazu.

Ein Ordner, der eine Regel bricht, wird nicht gelesen, und die Liste sagt unter den Karten warum, etwa: Der Theme-Ordner „kaputt“ wird nicht gelesen: „version“ hat die Form Haupt.Neben.Patch.

Die Marke in `theme.json` ist ein Vorschlag. Wo das Projekt einen Wert selbst gesetzt hat, hat Deine Änderung keine Wirkung, und das nächste **Speichern** im Editor schreibt den Wert des Projekts zurück in die Datei. Ändere die Marke mit **Marke** im Editor.

## Nachschlagen: die Dateien

Der Ordner eines Themes hält diese Dateien und keine anderen:

```text
private/themes/<key>/
├── theme.json
├── theme.css
├── parts/<group>/part.json
├── parts/<group>/part.css
├── blocks/<block>/block.json, block.tpl, text/<xx_XX>.json, images/<slot>.<ext>
├── preview.webp
├── LICENSE.txt
└── README.md
```

| Datei | Regel |
| --- | --- |
| `theme.json` | Pflicht; eine JSON-Struktur bis 32 KB und 8 Ebenen |
| `theme.css` | optional; bis 64 KB |
| `parts/<group>/part.json` | Pflicht für jeden Teil; der Ordner heißt wie die Gruppe, oder `page` für die Seite |
| `parts/<group>/part.css` | optional; bis 64 KB; die Seite hat keines |
| `blocks/...` | ein Block, wie der Kernel ihn liest; ein Bild bis 512 KB |
| `preview.webp` | zum Installieren optional, vom Katalog verlangt; WebP, bis 256 KB und 4096 Pixel je Seite |
| `LICENSE.txt`, `README.md` | optional; UTF-8-Text bis 64 KB |
| jede andere Datei | wird vom Bau mit ihrem Pfad abgelehnt (die Datei ist keine Datei eines Themes); das Hochladen lehnt das Archiv ab: Es enthält eine Datei, die ein Theme-Paket nicht haben darf |

Ein Paket hat höchstens 400 Dateien, 4 MB entpackt und 40 Teile, und das Archiv höchstens 2 MB. Namen bestehen aus Kleinbuchstaben, Ziffern und Bindestrichen, bis 40 Zeichen; keine zwei Namen unterscheiden sich nur in Groß- und Kleinschreibung.

`theme.json` hat diese Schlüssel und keine anderen:

| Schlüssel | Regel |
| --- | --- |
| `key` | der Name des Ordners; keiner von `all`, `own`, `project`, `uploaded`, `catalogue`, `shipped`, `basis`, `themes`, `pack` |
| `version` | `major.minor.patch` |
| `name`, `description` | ein Text oder eine Zuordnung von Sprache zu Text; kein `<`, `>` oder `[[`; die Werkbank nimmt eine Beschreibung bis 240 Zeichen und einen Namen bis 80 Zeichen beim Hochladen, bis 60 im Feld der **Einstellungen** |
| `brand` | `color-1`, `color-2` (`#rrggbb`), `tone` (`warm`, `neutral`, `cool`), `mode` (`auto`, `light`, `dark`), `font-title`, `font-text`, `font-button` |

Die Gruppe eines Teils ist eine, die ein Feature des Projekts mitbringt. Basis bringt `button`, `footer`, `header`, `image`, `section` und `text`; andere Features bringen je eine Gruppe, etwa Formulare die Gruppe `form` - welche, zeigt `ls features/*/groups` -, und die Seite ist `page`.

## Nachschlagen: part.json

Der Teil einer Gruppe hat diese Schlüssel:

| Schlüssel | Was er sagt |
| --- | --- |
| `contract` | Pflicht: `<feature>@<versions>`, etwa `basis@^1.0` |
| `ladders` | zu einem Regler der Gruppe, `<component>.<knob>`, eine Liste aus 5 Stufen |
| `knobs` | eigene Regler, `<component>.x-<name>`, je eine Beschriftung und eine Leiter; höchstens 2 je Komponente; das Token ist `--<component>-x-<name>` |
| `variants` | zu einer Komponente höchstens 8 Varianten, je ein Name und eine Beschriftung |
| `standard` | zu einer Komponente die Variante, die gilt, wo eine Seite keine nennt |
| `values` | zu einem Regler die Stufe von -2 bis 2, auf der das Theme ausgeliefert wird; höchstens 64 |

Eine Stufe ist ein CSS-Wert aus höchstens 120 Zeichen: Buchstaben, Ziffern, Leerzeichen und `. , % ( ) + * / # -`, jede Klammer, die aufgeht, geht wieder zu, kein Anführungszeichen, Semikolon, keine geschweifte Klammer, kein Kommentar und kein `url()`. Eine Länge behält ihre Einheit: `0px`, nicht `0`.

Der Teil der Seite hat `contract` (`kernel@^2.0`), `knobs` und `values` und kein `part.css`. Ein Regler der Seite hat eine Beschriftung, eine Leiter aus 5 Sätzen von `--page-*`-Tokens und `"small": true`, wo er für kleine Bildschirme gilt; höchstens 16.

Dies ist ein vollständiges Theme, von Hand geschrieben. Jeder Code-Kasten unten ist eine Datei des Ordners `themes/sandstein/` im Katalog; das Bild `preview.webp` machst Du selbst, etwa mit dem Feld **Bild** eines Themes im Editor.

<!-- file: theme.json -->
```json
{
	"key": "sandstein",
	"version": "1.0.0",
	"name": { "de_DE": "Sandstein", "en_US": "Sandstone" },
	"description": { "de_DE": "Warme Flächen, runde Ecken und ein Band für Sektionen.", "en_US": "Warm surfaces, round corners and a band for sections." },
	"brand": { "color-1": "#a8542b", "tone": "warm", "mode": "light", "font-title": "system-serif", "font-text": "system-sans" }
}
```

<!-- file: theme.css -->
```css
.section-title { letter-spacing: .01em; }
.section-col { --section-col-radius: 0px; }
```

<!-- file: parts/section/part.json -->
```json
{
	"contract": "basis@^1.0",
	"ladders": {
		"section-wrap.space": [ "calc( var(--page-space-6) * .5 )", "calc( var(--page-space-6) * .75 )", "var(--page-space-6)", "calc( var(--page-space-6) * 1.25 )", "calc( var(--page-space-6) * 1.75 )" ]
	},
	"knobs": {
		"section-title.x-rule": { "label": { "de_DE": "Linie unter dem Titel", "en_US": "Rule below the title" }, "ladder": [ "0px", "0px", "0px", "calc( var(--page-line) * 2 )", "calc( var(--page-line) * 4 )" ] }
	},
	"variants": { "section-wrap": { "band": { "de_DE": "Band", "en_US": "Band" } } },
	"standard": { "section-wrap": "band" },
	"values": { "section-wrap.space": 1, "section-title.x-rule": 2 }
}
```

<!-- file: parts/section/part.css -->
```css
.section-wrap--variant-band { border-block: calc( var(--page-line) * 2 ) solid var(--brand-accent); }
.section-title { padding-bottom: calc( var(--section-title-x-rule) * 3 ); border-bottom: var(--section-title-x-rule) solid var(--brand-accent); }
```

<!-- file: parts/page/part.json -->
```json
{
	"contract": "kernel@^2.0",
	"knobs": {
		"radius": { "label": { "de_DE": "Rundung", "en_US": "Radius" }, "ladder": [
			{ "--page-radius": "0px" },
			{ "--page-radius": ".1875rem" },
			{ "--page-radius": ".375rem" },
			{ "--page-radius": ".75rem" },
			{ "--page-radius": "1.25rem" } ] }
	},
	"values": { "radius": 1 }
}
```

<!-- file: parts/button/part.json -->
```json
{
	"contract": "basis@^1.0",
	"values": { "button.radius": 1 }
}
```

Angewendet gibt dieses Theme den Sektionen ein Band als Standard-Variante, eine Linie von 4 px unter jedem Titel, den Abstand einer Sektion eine Stufe höher und Karten mit eckigen Ecken. Der Teil des Buttons braucht kein CSS: Ein Teil, der nur einen Vertrag und `values` nennt, ist ein Teil.

## Nachschlagen: die CSS-Regeln

Ein `part.css` darf nur die Klassen der Komponenten der eigenen Gruppe nehmen, mit Elementen darunter, oder `:root`. Es liest `--brand-*`, `--page-*` und die Tokens der eigenen Komponenten, und es setzt nur die Tokens der eigenen Komponenten. Es hat kein `!important`, `@import`, `@layer`, `@namespace`, `@charset`, `@property`, `url()`, `image()`, `image-set()`, `src()`, `element()` und `cross-fade()` und keinen Backslash außerhalb einer Zeichenkette.

`theme.css` nimmt Klassen-Selektoren in der Form der Klasse einer Komponente, ob das Feature an ist oder nicht, oder `:root`; jede Verbindung eines Selektors trägt eine Klasse. Es setzt nur Tokens von Komponenten, etwa `--button-radius`, und liest sie, `--brand-*` und `--page-*`. Es hat kein `@font-face`, kein `</` und kein `<!--` und nichts von dem, was oben für `part.css` ausgeschlossen ist.

Wo eine Regel gebrochen wird, sagt es der Editor am Feld, etwa: enthält !important; trifft die Klasse .button, die keine Klasse der eigenen Komponenten ist. Der Bau sagt es auf Englisch mit dem Pfad der Datei, etwa: uses !important; reads --button-radius, which is no token of the brand, of the page or of its own components. Das Hochladen sagt für jeden Fehler eines `part.css` denselben Satz: Das CSS von „parts/section/part.css“ bricht die Regeln eines Teils (kein url(), kein @import, kein !important).

Die Tokens, die ein Teil lesen darf, stehen im [Entwicklungshandbuch](https://github.com/dapeio/nino/blob/main/docs/development.md#a-features-components), und die Regeln eines Pakets im [Features-Handbuch](https://github.com/dapeio/nino/blob/main/docs/features.md#packages).

## In den Katalog

Der Katalog veröffentlicht ein Theme aus dem Ordner `themes/<key>/` seines Repositorys. In einem Checkout des Katalogs, mit einem Nino-Checkout daneben:

1. Entpacke Deinen Export und kopiere den Ordner nach `themes/<key>/`. Das Bild `preview.webp` muss da sein: Der Katalog zeigt jedes Theme an ihm.
2. Lies das Theme, wie der Katalog es läse, und baue eine Probe mit einem Schlüssel, der Dir gehört:

```sh
php bin/catalogue.php ../nino
openssl ecparam -name prime256v1 -genkey -noout -out rehearsal-key.pem
php bin/build.php ../nino /tmp/rehearsal --base-url https://example.org/features --key rehearsal-key.pem
```

`bin/catalogue.php` gibt den Eintrag aus: was das Theme verlangt, seine Teile und seine Blocks. `bin/build.php` schreibt das Archiv `theme-<key>-<version>.tar.gz` und daneben das Bild und signiert den Index. Der Bau hält bei der ersten gebrochenen Regel an und nennt die Datei.

Der Bau hält ein Theme an die Regeln, nach denen der Kernel es installiert, und an weitere: Das Bild ist da, der Ordner heißt wie sein Schlüssel, die Gruppe jedes Teils bringt ein Feature des Repositorys, ein Block braucht nur Features, die das Repository oder der Kernel hat, und ein SVG-Bild eines Blocks verliert beim Neuaufbau durch den Kernel nichts. Die Grenzen, die die Werkbank einem Theme setzt, kennt er nicht. Eine Beschreibung von mehr als 240 Zeichen, ein Name von mehr als 80 Zeichen, ein vergebener Schlüssel wie `pack` und ein `brand`-Schlüssel, den es nicht gibt, bestehen den Bau, und die Werkbank lehnt sie ab: Halte Dich an das, was die **Einstellungen** nehmen.

Der Katalog bietet ein Update nur für eine höhere Version an; erhöhe also `version` in `theme.json`, wenn installierte Projekte eines bekommen sollen. Die Skripte geben außerdem Warnungen zu den Optionen einiger Komponenten aus, solange ein Theme Blocks mitbringt; sie stammen vom Kernel und sagen nichts über Dein Theme.

## Wenn etwas schiefgeht

| Was Du siehst | Warum |
| --- | --- |
| „Nicht exportierbar: ...“ bei **Exportieren** | ein Wert von `theme.json` bricht eine Regel, meist eine Beschreibung von mehr als 240 Zeichen; ändere sie in den **Einstellungen** |
| Der Theme-Ordner „...“ wird nicht gelesen: ... | eine Datei des Ordners bricht eine Regel; der Satz nennt sie |
| Der Teil dieses Themes ruht: ... | das CSS des Teils oder sein `part.json` bricht eine Regel; der Standard-Teil steht an seiner Stelle |
| Der Ordner ist anders als das, was die Website zeigt | eine Datei hat sich geändert; drücke **Erneut anwenden** |
| Nur eine höhere Version ersetzt es | das Paket hat die Version, die installiert ist, oder eine ältere |
| Block „...“: bleibt draußen | ein anderes Theme oder das Projekt hat schon einen Block mit diesem Schlüssel, wie „Nino“ `hero-band` hat |
| Eine Regel in `part.css` zeichnet nichts | prüfe die Klasse der Variante: `<component>--variant-<name>` |
