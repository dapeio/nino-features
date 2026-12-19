# Ein Theme schreiben

**Sprache:** [English](themes.md) · Deutsch

Diese Anleitung ist für alle, die ein Theme bauen - die Entwicklerin einer Website, den Designer, der in der Werkbank arbeitet - und für die Autorin eines Features, dessen Komponenten ein Theme gestalten soll. Sie zeigt ein ganzes Theme als Ordner, sagt, was jede Datei darin tut, und geht die Wege durch, auf denen ein Theme gemacht, gespeichert, auf eine andere Website gebracht und in Gebrauch genommen wird. Ein Wort der Werkbank steht fett, so wie das Panel es auf Deutsch zeigt; die englische Anleitung, [English](themes.md), zitiert die englischen Worte. Die Sätze des Prüfers sind englisch und stehen hier ebenso.

## Was ein Theme ist

Ein Theme ist ein Ordner aus einfachen Dateien und enthält keinen Code. Es sagt einer Website, wie ihre Komponenten aussehen:

- die Werte von *Tokens*, den benannten Einstellungen, die eine Gruppe von Komponenten anbietet (der Abstand über und unter einer Sektion, der Radius einer Ecke);
- *Stile*, benannte Aussehen einer Komponente oder der Seite, jeder eine Klasse mit dem CSS, das ihn zeichnet, und den *Standardstil*, den eine Komponente oder die Seite nimmt, wo eine Seite keinen nennt;
- eigenes CSS, in `theme.css` und im CSS eines Teils;
- *Blocks*, Stücke einer Seite, die man mit dem Seitenbauer einsetzt, jeder mit *Varianten*, den Formen, in denen er vorkommt;
- einen Vorschlag für die Marke: zwei Farben, eine Tönung, einen Modus und vier Schriften.

Ein Theme enthält weder die Worte noch die Bilder einer Seite, und es besitzt die Marke nicht. Farben, Schriften und Größen einer Website gehören dem Projekt (das Feature `design` setzt sie); ein Theme schlägt Farben und Schriften nur vor, und der Vorschlag gilt dort, wo das Projekt nichts Eigenes gesetzt hat.

Jedes Theme hat dieselbe Form, und so wandert ein Ordner ohne Änderung zwischen diesen Orten:

<!-- table: places -->
| Ort | Wo | Was es ist |
| --- | --- | --- |
| Arbeits-Theme | `private/data/theme/current/` | das Theme, das die Website zeigt; das Theme-Lab schreibt es, und Du kannst es von Hand oder mit Git tun |
| Eigene Themes | `private/data/theme/own/<key>/` | Themes, die gespeichert oder hochgeladen wurden |
| Sicherungen | `private/data/theme/states/` | das Arbeits-Theme und die Farben, Schriften und Größen des Projekts, wie sie vor einer Änderung waren, die sich nicht einfach zurücknehmen lässt |
| Katalog | `private/packages/themes/<key>/` | Themes, die aus dem Katalog installiert wurden; niemand ändert sie |
| Ausgeliefert | `features/Theme/install/data/theme/start/` | das Theme Nino, mit dem Feature `theme` geliefert |
| Theme-Datei | `<key>-<version>.tar.gz` | der Ordner, gepackt |

Eine Website ist eine *Theme-Website*, wo `private/data/theme/current/theme.json` existiert. Wo sie fehlt, ändert das Feature `theme` an der Website nichts.

### Die Stufen

Ein Projekt wählt, wie weit es vom Editor bis zur Werkbank geht. Ein Theme arbeitet auf Stufe d.

| Stufe | Features | Das Aussehen der Website entsteht |
| --- | --- | --- |
| a | keines außer `design` | in Deinem Editor: CSS und Aufbau von Hand; Design setzt Marke und Größen |
| b | `basis`, `design` | wie a, mit den Komponenten von Basis und ihren Standardteilen |
| c | `basis`, `builder`, `design` | Aufbau im Seitenbauer, CSS in Deinem Editor; Blocks des Projekts liegen in `private/blocks/` |
| d | `basis`, `design`, `theme`, mit `theme-catalogue` und `theme-lab` (das `builder` verlangt) | in der Werkbank: Tokens, Stile, Blocks, Markenvorschlag |

Jedes Feature verlangt die Features unter ihm und sonst nichts:

<!-- table: requires -->
| Feature | Verlangt |
| --- | --- |
| `basis` | - |
| `design` | - |
| `builder` | `basis` |
| `theme` | `basis`, `design` |
| `theme-catalogue` | `theme` |
| `theme-lab` | `basis`, `builder`, `design`, `theme` |

Theme-Katalog und Theme-Lab lassen sich abschalten, sobald eine Website übergeben ist: Theme und Marke bleiben, und die Website läuft wie zuvor.

## Das Beispiel-Theme

Das Theme Sandstone ist ein ganzes, kleines Theme: ein Vorschlag für die Marke, Werte für die Tokens der Seite und der Gruppe Section, zwei Stile einer Sektion, einer davon auf einem Grund und der Standardstil, eine Regel in `theme.css` und ein Block mit einer Variante. Sein Ordner:

```text
sandstone/
  theme.json
  theme.css
  preview.webp
  parts/
    page/part.json
    section/
      part.json
      looks/section-wrap.band.css
      looks/section-wrap.frame.css
  blocks/stone-intro/
    block.json
    block.tpl
    variants/wide.tpl
    text/de_DE.json
    text/en_US.json
```

`preview.webp` ist ein Bild und hier nicht gezeigt; das Theme-Lab macht es aus einem Bildschirmfoto (siehe [Angaben, Bild, Version](#angaben-bild-version)). Jede andere Datei steht unten, und jeder Block nennt die Datei, die er ist: Schreibe jeden an den Pfad in seiner Markierung, und der Ordner ist ein Theme, das der Prüfer des Kernels annimmt.

<!-- file: theme.json -->
```json
{
	"key": "sandstone",
	"version": "1.0.0",
	"name": { "de_DE": "Sandstein", "en_US": "Sandstone" },
	"description": { "de_DE": "Warme Flächen, ein Band für Sektionen und ein Block in zwei Formen.", "en_US": "Warm surfaces, a band for sections and a block in two forms." },
	"license": "MIT",
	"brand": { "color-1": "#a8542b", "tone": "warm", "mode": "light", "font-title": "system-serif", "font-text": "system-sans" }
}
```

`key` ist der Name des Ordners und überall der Name des Themes; `version` ist `major.minor.patch`, wenn Du magst mit einem Wort nach einem Bindestrich (`1.2.0-beta`); `name` und `description` sind ein Text oder eine Zuordnung von Sprachen zu Texten, ohne `<`, `>` oder `[[`; `license` ist ein kurzes Wort (`MIT`); `brand` ist der Vorschlag für die Marke (siehe [Tokens](#tokens)); `source` (hier nicht benutzt) sagt, woher ein Theme genommen wurde.

<!-- file: parts/page/part.json -->
```json
{ "contract": "kernel@^2.0", "tokens": { "radius": "150%", "space-spread": "1.25", "motion": "0.3s" } }
```

Der Teil der Seite enthält den Vertrag `kernel@<Bedingung>` und die Werte der Tokens der Seite, ohne `--page-` benannt. Er hat kein `part.css`; er kann Stile der Seite haben (siehe „Stile der Seite“ unten).

<!-- file: parts/section/part.json -->
```json
{
	"contract": "basis@^1.0",
	"tokens": {
		"section-wrap.space": "120%",
		"section-title.weight": "600",
		"section-title.transform": "uppercase",
		"section-title.colour": "accent"
	},
	"looks": {
		"section-wrap": {
			"band": { "label": { "de_DE": "Band", "en_US": "Band" }, "ground": "tint" },
			"frame": { "label": { "de_DE": "Rahmen", "en_US": "Frame" }, "tokens": { "section-wrap.space": "150%" } }
		}
	},
	"standard": { "section-wrap": "band" }
}
```

Der Teil einer Gruppe von Komponenten hat einen `contract` (das Feature, dem die Gruppe gehört, und die Versionen davon, für die der Teil geschrieben ist), `tokens` (`<component>.<name>` und ein Wert), `looks` und `standard`. Die Stile `band` und `frame` gehören zur Komponente `section-wrap`; `band` steht auf dem Grund `tint`, `frame` auf keinem und sagt einen eigenen Wert für den Abstand der Sektion, `section-wrap.space` (siehe "Stile, Gründe und der Standardstil" unten). `standard` macht `band` zum Stil jeder Sektion, die keinen Stil nennt.

<!-- file: parts/section/looks/section-wrap.band.css -->
```css
.section-wrap--look-band { border-block: calc( var(--page-line) * 2 ) solid var(--brand-accent); }
```

<!-- file: parts/section/looks/section-wrap.frame.css -->
```css
.section-wrap--look-frame { border: var(--page-line) solid var(--brand-line); border-radius: var(--page-radius); }
```

Das CSS eines Stils ist eine Datei, `parts/<group>/looks/<component>.<look>.css`, damit sich ein Stil für sich kopieren lässt. Der Grund von `band` malt Fläche und Schrift; sein CSS fügt nur den Rand hinzu. `frame` hat eine Datei für seinen Rand und einen Wert für den Abstand; ein Stil, der nichts als Werte sagt, hat keine Datei.

<!-- file: theme.css -->
```css
.section-title { text-wrap: balance; }
```

`theme.css` ist das CSS des Themes als Ganzes. Es setzt kein Token der Seite oder der Marke.

<!-- file: blocks/stone-intro/block.json -->
```json
{
	"name": { "de_DE": "Einleitung", "en_US": "Introduction" },
	"description": { "de_DE": "Eine Überschrift und ein Absatz in einer Spalte.", "en_US": "A headline and a paragraph in one column." },
	"category": "intro",
	"rank": 20,
	"images": {},
	"label": { "de_DE": "Schmal", "en_US": "Narrow" },
	"variants": {
		"wide": { "label": { "de_DE": "Breit", "en_US": "Wide" } }
	}
}
```

<!-- file: blocks/stone-intro/block.tpl -->
```text
[section-wrap id="stone"]
	[section-row width="narrow"]
		[section-col]
			[section-title ~title]
			[text ~text]
		[/section-col]
	[/section-row]
[/section-wrap]
```

<!-- file: blocks/stone-intro/variants/wide.tpl -->
```text
[section-wrap id="stone"]
	[section-row width="wide"]
		[section-col]
			[section-title ~title]
			[text ~text]
		[/section-col]
	[/section-row]
[/section-wrap]
```

<!-- file: blocks/stone-intro/text/en_US.json -->
```json
{ "title": "Built to last", "text": "Warm colours, calm surfaces and a band that sets each section apart." }
```

<!-- file: blocks/stone-intro/text/de_DE.json -->
```json
{ "title": "Gebaut für lange", "text": "Warme Farben, ruhige Flächen und ein Band, das jede Sektion absetzt." }
```

## Dateien und Grenzen

Ein Theme enthält Dateien dieser Formen und keine anderen. Jeder andere Pfad - eine PHP-Datei, eine versteckte Datei, eine Notiz - lässt das ganze Theme mit diesem Pfad ablehnen.

| Pfad | Was er enthält |
| --- | --- |
| `theme.json` | key, version, name, description, license, brand, frames, source |
| `theme.css` | das CSS des Themes als Ganzes |
| `parts/page/part.json` | Vertrag, die Tokens der Seite, Stile der Seite (jeder mit label, ground, directions, hidden, tokens, source), Standard |
| `parts/<group>/part.json` | Vertrag, Tokens, Stile (jeder mit label, ground, directions, tokens, source), Standard, source, Zusätze (jeder mit tokens) |
| `parts/<group>/part.css` | das CSS des Teils |
| `parts/<group>/looks/<component>.<look>.css` | das CSS eines Stils; der Stil ist in `part.json` erklärt, und ein Stil, der nichts als Werte sagt, hat diese Datei nicht |
| `parts/page/looks/page.<look>.css` | das CSS eines Stils der Seite; der Stil ist in `part.json` unter `looks.page` erklärt, und ein Stil, der nichts als Werte sagt, hat diese Datei nicht |
| `blocks/<block>/block.json`, `block.tpl` | der Block und seine Vorlage |
| `blocks/<block>/variants/<name>.tpl` | die Vorlage einer Variante |
| `blocks/<block>/text/<xx_XX>.json` | die Worte des Blocks in einer Sprache |
| `blocks/<block>/images/<name>.<type>` | das Bild eines Platzes, Typ `svg`, `webp`, `png` oder `jpg` |
| `preview.webp` | das Bild des Themes in der Liste der Themes |
| `LICENSE.txt`, `README.md` | der Text der Lizenz, eine Notiz |

Ein Schlüssel, eine Gruppe, eine Komponente, ein Stil und ein Block sind Slugs aus Kleinbuchstaben, Ziffern und Bindestrichen, die mit einem Buchstaben beginnen. Der Prüfer hält ein Theme an diese Grenzen und lehnt ab, was darüber geht, er kürzt nie:

<!-- table: constants -->
| Grenze | Konstante | Wert |
| --- | --- | --- |
| Dateien eines Themes | `Packages::LIMITS['theme']['files']` | 1000 |
| Bytes aller seiner Dateien | `Packages::LIMITS['theme']['bytes']` | 16777216 |
| Bytes von `theme.json` und einer `part.json` | `Packages::MAX_JSON` | 32768 |
| Bytes von `block.json` und einer Textdatei eines Blocks | `Blocks::MAX_JSON` | 16384 |
| Ebenen einer JSON-Datei | `Packages::DEPTH` | 8 |
| Bytes einer CSS-Datei | `Packages::MAX_CSS` | 65536 |
| Bytes von `LICENSE.txt` und `README.md` | `Packages::MAX_TEXT` | 65536 |
| Bytes von `preview.webp` | `Packages::MAX_PREVIEW` | 262144 |
| Pixel an einer Seite eines Bildes | `Blocks::MAX_SIDE` | 4096 |
| Teile eines Themes | `Packages::MAX_PARTS` | 40 |
| Stile einer Komponente | `Packages::MAX_LOOKS` | 8 |
| Zeichen eines Namens | `Components::NAME_LENGTH` | 40 |
| Bytes einer Vorlage eines Blocks | `Blocks::MAX_TEMPLATE` | 16384 |
| Texte eines Blocks | `Blocks::MAX_TEXTS` | 60 |
| Bildplätze eines Blocks | `Blocks::MAX_IMAGES` | 8 |
| Varianten eines Blocks | `Blocks::MAX_VARIANTS` | 8 |
| Sicherungen, die bleiben | `States::KEEP` | 10 |
| Bytes eines Bildes eines Platzes | `Blocks::MAX_PICTURE` | 524288 |

Die Schlüssel, die eine Datei tragen darf:

<!-- table: constants -->
| Datei | Konstante | Schlüssel |
| --- | --- | --- |
| `theme.json` | `Packages::THEME_KEYS` | `key`, `version`, `name`, `description`, `license`, `brand`, `frames`, `source` |
| `part.json` | `Packages::PART_KEYS` | `contract`, `tokens`, `looks`, `standard`, `source`, `mods` |
| `brand` in `theme.json` | `Brand::KEYS` | `color-1`, `color-2`, `tone`, `mode`, `font-title`, `font-text`, `font-button`, `font-mono`, `gradient-1-from`, `gradient-1-to`, `gradient-1-off`, `gradient-2-from`, `gradient-2-to`, `gradient-2-off` |
| `category` in `block.json` | `Blocks::CATEGORIES` | `intro`, `content`, `trust`, `offer`, `action`, `contact`, `header`, `footer` |

Ein Stil in `looks` trägt `label`, `ground`, `directions`, `tokens` und `source`, wobei `directions` ein bis drei der Richtungen des Kernels in deren Reihenfolge sind; ein Stil der Seite, `looks.page.<look>`, trägt zusätzlich `hidden`. Ein Stil nur aus Werten, ohne Datei, zählt zu den acht Stilen seiner Komponente, und die Seite hat höchstens acht Stile.

## Tokens

Eine Gruppe von Komponenten bietet Tokens an: einen Namen `<component>.<name>`, etwa `section-wrap.space`, und eine Art, die sagt, was ein Wert sein darf. Die Gruppe erklärt sie in ihrer `group.php`, mit einem Standardwert in der ersten `:root`-Regel ihres Standardteils; das Theme-Lab listet jedes Token jeder Gruppe, die das Projekt hat. Ein Theme setzt ein Token in `part.json` unter `tokens`, und ein Stil setzt Werte für die Tokens seiner eigenen Komponente (siehe "Stile, Gründe und der Standardstil"). Der Prüfer hält einen Wert nur an seine Form; der Aufbau, der das Stylesheet schreibt, beurteilt den Wert an der Art des Tokens, und ein Wert, den das Token nicht nimmt, wird weggelassen und im Panel Theme genannt.

<!-- table: constants -->
| Art | Konstante | Was ein Theme schreibt |
| --- | --- | --- |
| alle Arten | `Components::KINDS` | `space`, `text`, `length`, `number`, `time`, `choice`, `colour`, `font`, `gradient` |
| die Rollen einer Farbe | `Components::COLOURS` | `ink`, `ink-quiet`, `accent`, `second`, `line`, `ground` |
| die Worte einer Schrift | `Components::FONTS` | `title`, `text`, `button`, `mono` |
| die Gründe | `Components::GROUNDS` | `none`, `base`, `alt`, `tint`, `primary`, `dark`, `gradient-1`, `gradient-2` |

- `space`, `text`, `length` nehmen einen Anteil des Standards, `120%` (1% bis 1000%), oder eine Länge mit Einheit: `rem`, `px`, `em`, `ch`, `vw`, `vh` oder `0`. Ein Anteil verhält sich wie der Standard: ein fließender Standard bleibt fließend. Bei einem Token `space` oder `text` wächst eine Länge in `rem`, `px`, `ch`, `vw` oder `vh` mit den Größen des Projekts; `em` bleibt, wie geschrieben. Ein Token `length`, das als vorzeichenfähig gekennzeichnet ist, darf ein Minus nehmen, `-0.02em`. Nichts anderes ist ein Wert: kein `calc()`, kein `var()`.
- `number` nimmt eine Zahl innerhalb der Grenzen des Tokens, auf seinen Schritten; `time` nimmt `0.3s` oder `150ms`; `choice` nimmt eines der Worte, die das Token aufführt.
- `colour` nimmt eine Rolle der Marke, als Wort allein geschrieben (`accent`), nie eine Farbe; das Stylesheet schreibt `var(--brand-accent)`. Ein Farb-Token wird auch auf jedem Grund gesetzt, damit es mit der Schriftfarbe dieses Grundes ausgerechnet wird.
- `font` nimmt `title`, `text`, `button` oder `mono`.
- `gradient` nimmt `none`, `gradient-1` oder `gradient-2`; das Stylesheet schreibt `none` oder `var(--page-gradient-1)` und daneben `--<token>-on`, die Schrift, die auf diesem Verlauf lesbar ist (`initial` bei `none`, damit ein Stil oder ein Zusatz, der `none` setzt, die Schrift des Verlaufs von `:root` nicht behält).

Die Tokens der Seite gehören dem Kernel. Der Teil der Seite nennt sie ohne `--page-`; die dritte Spalte ist der Standard:

<!-- table: page -->
| Token | Art | Standard |
| --- | --- | --- |
| `size` | `length` | `100%` |
| `width` | `length` | `72rem` |
| `gutter` | `space` | `var(--page-space-3)` |
| `space-1` | `space` | `.25rem` |
| `space-spread` | `number` | `1` |
| `text-1` | `text` | `.875rem` |
| `text-2` | `text` | `1rem` |
| `text-3` | `text` | `1.125rem` |
| `text-4` | `text` | `1.375rem` |
| `text-5` | `text` | `clamp( 1.6rem, 1.25rem + 1.6vw, 2.25rem )` |
| `text-6` | `text` | `clamp( 2rem, 1.3rem + 3.2vw, 3.5rem )` |
| `leading` | `number` | `1.6` |
| `weight-title` | `number` | `700` |
| `weight-text` | `number` | `400` |
| `radius` | `length` | `.375rem` |
| `line` | `length` | `1px` |
| `field-radius` | `length` | `var(--page-radius)` |
| `field-line` | `length` | `var(--page-line)` |
| `field-height` | `length` | `2.75rem` |
| `field-fill` | `choice` | `ground` |
| `motion` | `time` | `.15s` |
| `scroll-pad` | `space` | `calc( 3rem + 2 * var(--page-space-3) )` |
| `gradient-1` | `choice` | `initial` |
| `gradient-1-angle` | `number` | `135` |
| `gradient-1-start` | `number` | `0` |
| `gradient-1-end` | `number` | `100` |
| `gradient-2` | `choice` | `initial` |
| `gradient-2-angle` | `number` | `135` |
| `gradient-2-start` | `number` | `0` |
| `gradient-2-end` | `number` | `100` |

Die vier `field-`-Tokens sagen, wie jedes Feld der Website aussieht – das Kontaktformular, das Formular, die Newsletter-Anmeldung, die Suche und das Passwort eines geschützten Bereichs: `field-fill` ist `ground`, `tint`, `ink` oder `none` (nur eine Linie unter dem Feld), und eine Rundung, die eine Komponente für ihre eigenen Felder setzt, geht vor `field-radius`. Das Lab zeigt sie unter **Form und Bewegung**.

`gradient-1` und `gradient-2` sind die Schalter der beiden Verläufe der Seite: `initial` ist an, `none` aus. Ein Theme, das `none` setzt, stellt diesen Verlauf auf jeder Seite der Website ab - ein Grund des Verlaufs zeigt darunter seine ebene Farbe, und ein Token der Art `gradient`, das ihn liest, zeichnet nichts und behält seine eigene Schrift. Ein Stil der Seite, der `initial` setzt, stellt ihn für die Seiten in diesem Stil wieder an. Eine Marke, die `gradient-1-off` oder `gradient-2-off` auf `none` setzt, hat das letzte Wort: weder das Theme noch ein Stil der Seite stellt diesen Verlauf an. Der Winkel ist in Grad von 0 bis 360, Beginn und Ende in Prozent des Laufs, jeweils eine Zahl ohne Einheit.

`space-spread` ist eine Zahl von .25 bis 2 in Schritten von .05. Abstand 2 bis 6 sind keine Tokens: Sie folgen aus `space-1` und `space-spread`, bei einem Multiplikator von 1 im Verhältnis 2 · 4 · 6 · 10 · 16 zu `space-1`; ein Wert für `space-2` bis `space-6` im Teil der Seite oder in einem Stil der Seite wird verworfen und genannt, der Rest des Teils wird gebaut.

Das Theme-Lab zeigt sie mit den Bezeichnungen des Kernels, zum Beispiel **Rundung**; die beiden Schalter nennt es „Verlauf 1 auf dieser Website“ und „Verlauf 2 auf dieser Website“, mit einem Satz darunter, dass die Marke das letzte Wort hat, und einem Hinweis am Schalter, wenn die Marke diesen Verlauf ausgeschaltet hat, wobei das Feld bedienbar bleibt.

Ein Feature kann eigene Tokens der Seite nennen, in seiner `feature.php` unter `page`; das Theme und ein Stil der Seite schreiben sie als `<feature>-<name>`, und das Lab führt sie unter dem Namen des Features. Das Feature Bewegung nennt neun: `reveal-image`, `reveal-column` und `reveal-title` sagen, wie die Bilder, die Spalten nebeneinander und die Titel der Abschnitte unterhalb des ersten Bildschirms ins Bild kommen – `none`, `fade`, `rise`, `slide` oder `unfold`, das Wort ist der Name der Animation –, `reveal-pace` vervielfacht `motion` zur Dauer einer Bewegung (1 bis 8) und `reveal-stagger` zum Abstand von einer Spalte zur nächsten (0 bis 3), und `reveal-drift` sagt, ob das Bild eines Abschnitts steht (`none`) oder langsamer wandert als die Seite (`drift`), und `reveal-header` sagt, ob ein Kopf, der oben bleibt, seine Größe behält (`none`) oder beim Rollen schrumpft (`shrink`), und `reveal-top` sagt, ob die Seite keinen Knopf zurück nach oben hat (`none`) oder einen unten rechts zeigt, sobald sie um mehr als einen Bildschirm gerollt ist (`button`), und `reveal-preload` sagt, ob die Seite sich beim Laden zeigt, wie sie ist (`none`), oder hinter einer Blende in der Farbe ihres Grundes bleibt, bis sie geladen ist, höchstens aber anderthalb Sekunden (`veil`), und `pulse`, `sweep` und `dots` legen ein Zeichen auf die Blende: das Logo des Kopfes, das in der Mitte pulsiert, eine Linie in der Akzentfarbe, die oben entlangläuft, oder drei Punkte, die nacheinander pulsieren – das Wort ist der Name der Animation, ein Theme mit einer gleichnamigen Animation ersetzt sie. Ein Stil der Seite mit `"reveal-image": "none"` hält die Bilder seiner Seiten still, und `motion` auf `0s` hält jede Bewegung an.

Der Markenvorschlag in `theme.json` nennt `color-1` und `color-2` als sechsstellige Farben (`#a8542b`), `tone` als eine der Tönungen, `mode` als einen der Modi und `font-title`, `font-text`, `font-button` und `font-mono` als eine Schrift des Systems oder des Projekts; fehlt `font-mono`, gilt die Schrift des Systems. Für jeden der beiden Verläufe nennt er den Start (`gradient-1-from`, `gradient-2-from`) als Farbe, das Ende (`gradient-1-to`, `gradient-2-to`) als Farbe oder `transparent` und mit `gradient-1-off`, `gradient-2-off` als `none`, dass die Marke diesen Verlauf nicht hat; ein Verlauf, der nicht genannt ist, läuft von Farbe 1 zu Farbe 2, Verlauf 2 zurück:

<!-- table: constants -->
| Der Marke | Konstante | Worte |
| --- | --- | --- |
| Tönungen | `Palette::TONES` | `warm`, `neutral`, `cool` |
| Modi | `Brand::MODES` | `auto`, `light`, `dark` |
| Schriften des Systems | `Brand::SYSTEM` | `system-sans`, `system-serif`, `system-mono` |

Ein Theme trägt nie die drei Größen des Projekts (die Größe der Seite, des Textes, der Abstände) und nie ein Logo.

Design bietet den Abschnitt Verläufe, und darin jeden Verlauf, nur an, wo er verwendet wird - wo das gebaute Stylesheet des Themes außerhalb eines Kommentars ein `var()` von `--page-gradient-1` oder `--page-gradient-2` oder eine Klasse `--ground-gradient-<n>` hat, wo ein Block des Themes `ground="gradient-<n>"` nennt, wo das eigene `style.css` des Projekts oder eine Seitenvorlage es tut oder wo das Projekt einen eigenen Wert dafür hat. Das Feld Markenfarbe 2 bietet es nur an, wo die zweite Farbe verwendet wird - wo das gebaute Stylesheet des Themes außerhalb eines Kommentars ein `var()` von `--brand-second`, `--brand-on-second`, `--brand-color-2`, `--brand-on-color-2`, `--brand-second-base` oder `--brand-on-second-base` hat (ein Token der Art `colour`, das auf die Rolle `second` gesetzt ist, schreibt eines), wo ein Block des Themes `tone="secondary"` nennt, wo das eigene `style.css` des Projekts eines davon liest oder wo das Projekt einen eigenen Wert dafür hat - und wo Farbe 1 gesetzt ist und Farbe 2 nicht, folgt die zweite Farbe der Farbe 1: ein Knopf im Ton `secondary` wird im hellen Modus in 35 % der Farbe 1, gemischt mit der Tinte, gezeichnet, es sei denn, das eigene `style.css` des Projekts setzt `--brand-color-2`; das gilt dann.

## Stile, Gründe und der Standardstil

Ein Stil ist ein Wort mit einer Datei, mit Werten für Tokens oder mit beidem. `part.json` erklärt ihn unter `looks`, `<component>` und dann `<look>`, mit einem `label` (ein Text oder eine Zuordnung von Sprachen), wenn er eine Fläche färbt einem `ground` und wenn er Werte sagt `tokens`; sein CSS, wo er welches hat, ist `parts/<group>/looks/<component>.<look>.css`. Ein Stil, der erklärt ist und keine Datei hat, ist gültig; sein CSS darf in `part.css` stehen, oder der Stil sagt nichts als Werte. Eine Komponente hat höchstens acht Stile eines Themes, darunter die, die nur aus Werten bestehen. `regular` ist der Stil, den jede Komponente hat und der nie erklärt wird. Ein Stil eines Themes ist eine Klasse und ihr CSS, nie anderes Markup.

*Der Grund.* Ein Stil, der eine Fläche färbt, färbt sie nicht selbst: er nennt einen `ground`, eine der Optionen des Attributs `ground` seiner Komponente, nie `none`, und der Kernel zeichnet die Komponente auf diesem Grund. Eine Komponente ohne das Attribut `ground` kann keinen Stil mit Grund haben: der Prüfer lehnt ihn ab. Wo ein Aufruf keinen Grund nennt (oder den Standard des Attributs nennt, was dasselbe ist), fügt der Kernel die Klasse des Grundes des Stils hinzu, als hätte ein Mensch ihn gewählt; wo er einen nennt, gilt dieser. Das Stylesheet des Kernels setzt Fläche und Farben für jeden Grund und rechnet jedes Farb-Token darunter neu aus, das CSS des Stils braucht davon also nichts: der Stil `band` oben fügt nur seinen Rand hinzu. Ein Stil ohne Grund setzt seine Farben in seinem eigenen CSS.

*Die Werte.* Ein Stil kann sagen, was ein Token seiner Komponente ist, wo der Stil angezeigt wird, statt CSS, das eine Eigenschaft setzt: unter dem Stil in `part.json`, `"tokens": { "button.radius": "200%", "button.space": "1.25rem" }`. Ein Schlüssel ist `<component>.<name>` eines Tokens der Gruppe und beginnt mit der Komponente des Stils: `button.radius` ist in den Stilen von `button` gut, `form.radius` und `button-group.gap` sind es nicht, und der Prüfer lehnt den Eintrag als `look-token` ab. Ein Wert hat die Form, die ein Wert der `tokens` eines Teils hat (siehe [Tokens](#tokens)). Die Werte gelten an den Elementen, die die Klasse des Stils tragen, und an dem, was darin steht; ein Anteil (`200%`) ist ein Anteil des Standards des Tokens, nie des Wertes, den die `tokens` des Teils ihm geben. Der Stil `regular` hat keine Klasse, also keine eigenen Werte: sie sind die `tokens` des Teils, und der Prüfer lehnt `tokens` in einem Eintrag für `regular` ab. Der Aufbau schreibt die Werte als Regel `.<component>--look-<look> { ... }` vor das CSS des Stils, damit das CSS desselben Stils sie noch übergehen kann; ein Wert, den das Token nicht nimmt, wird weggelassen und mit dem Stil im Bericht des Themes genannt.

Ein Token, das aus einem anderen gerechnet wird, folgt: `button.space-inline`, der Innenabstand an den Seiten, wird aus `button.space` gerechnet, und `button.size-s` und `button.size-l` aus `button.size`. Ein Stil, der `button.space` sagt, hat den Innenabstand an den Seiten damit, und ein Stil, der `button.size` sagt, die kleine und die große Größe: der Aufbau schreibt diese Tokens mit dem Text, den sie an `:root` haben, ebenfalls in die Regel des Stils und lässt die aus, die der Stil selbst sagt, und die, die das Theme auf eine eigene Länge setzt. Ein Farbwert eines Stils (ein Token der Art `colour`) gilt an seinem eigenen Element vor den Farben eines Grundes, erreicht aber nicht, was darin auf einem eigenen Grund steht: das nimmt die Farben seines Grundes.

*Der Standardstil* ist der Stil, den eine Komponente nimmt, wo ein Aufruf keinen nennt; `standard` nennt für jede Komponente einen Stil. Ein Aufruf, der einen Stil nennt, den das Theme nicht hat, wird im Standardstil gezeichnet.

Der Kernel schreibt diese Klassen, gleich welches Theme (die Klasse eines Stils ist die Komponente, `--look-` und das Wort):

<!-- table: classes -->
| Aufruf | Klassen |
| --- | --- |
| `[section-wrap id="a"]` | `section-wrap section-wrap--look-band section-wrap--ground-tint` |
| `[section-wrap id="a" ground="dark"]` | `section-wrap section-wrap--ground-dark section-wrap--look-band` |
| `[section-wrap id="a" look="frame"]` | `section-wrap section-wrap--look-frame` |
| `[section-wrap id="a" look="regular"]` | `section-wrap` |
| `[section-wrap id="a" look="nothing"]` | `section-wrap section-wrap--look-band section-wrap--ground-tint` |
| `[section-wrap id="a" height="60"]` | `section-wrap section-wrap--height-60 section-wrap--look-band section-wrap--ground-tint` |
| `[section-wrap id="a" dim]` | `section-wrap section-wrap--dim section-wrap--look-band section-wrap--ground-tint` |
| `[section-wrap id="a" veil="light" focus="top-left" valign="end"]` | `section-wrap section-wrap--focus-top-left section-wrap--veil-light section-wrap--valign-end section-wrap--look-band section-wrap--ground-tint` |
| `[section-col size="100 m:50"]` | `section-col section-col--m-size-50` |
| `[section-col look="card" cover]` | `section-col section-col--cover section-col--look-card` |

Ein Stil, den es gibt, schreibt `<component>--look-<look>`; `regular` schreibt keine. Die Attribute einer Komponente schreiben eigene Klassen: `<component>--<attribute>-<value>` für eine Wahl, die nicht der Standard ist, `<component>--<attribute>` für einen Schalter, der an ist, und ein Präfix `m:` oder `l:` für eine Breite des Bildschirms. Die Tabelle oben ist das Beispiel-Theme, in einem Testprojekt gezeichnet.

## Zusätze

Ein Zusatz ist ein Wort, das ein Aufruf in `mod` nennt, etwa `[button look="card" mod="caps pill"]`, und das Werte für Tokens setzt: er bringt kein eigenes CSS mit. Wo ein Stil eine Gestaltung der Komponente ist, ist ein Zusatz eine einzelne Eigenschaft von ihr, der das Theme Werte gibt - Großbuchstaben, eine Kapselform der Ecken. `part.json` erklärt die Zusätze einer Komponente unter `mods`, `<component>` und dann `<word>`, mit `tokens`, `"mods": { "button": { "caps": { "tokens": { "button.transform": "uppercase" } } } }`. Für die Tokens gelten die Regeln der Tokens eines Stils: ein Schlüssel ist `<component>.<name>` eines Tokens der Gruppe und beginnt mit der Komponente, und ein Wert hat die Form, die ein Wert der `tokens` eines Teils hat (siehe [Tokens](#tokens)). Ein Zusatz hat kein Label, keine Datei, keinen `ground`, keine `directions` und keinen `standard`.

Das Wort ist eines des Kernels, die in Achsen stehen: Dichte (`dense`, `airy`, `slim`, `tall`), Größe (`small`, `large`, `display`, `lead`), Rundung (`square`, `round`, `pill`, `circle`), Schrift (`caps`, `italic`), Schriftstärke (`bold`, `light`), Farbe (`accent`, `quiet`, `ink`, `mono`), Tiefe (`shadow`), Lage (`center`, `stacked`, `spread`, `columns`, `full`, `reverse`), Füllung (`dots`, `spotlight`, `gradient-1`, `gradient-2`, `flat`) und Linie (`divider`, `stripe`, `plain`, `line-gradient-1`, `line-gradient-2`). Ein Wort steht in genau einer Achse, und ein Aufruf nennt höchstens ein Wort je Achse. Ein Wort darf nicht zugleich ein Stil derselben Komponente sein: der Prüfer lehnt es als `mod-look` ab; die anderen Ablehnungen sind `mod` (eine Komponente, die nicht zur Gruppe gehört, ein Wort, das keines des Kernels ist, ein Eintrag, der nicht `{ tokens }` ist) und `mod-tokens` (Tokens, die fehlen, leer sind oder nicht zur Komponente gehören). Der Teil der Seite hat keine Zusätze.

Der Kernel schreibt für jeden Zusatz, den ein Aufruf nennt und den das Theme hat, die Klasse `<component>--mod-<word>`, hinter der Klasse des Stils und des Grundes und in der Reihenfolge der Achsen oben, nicht der des Aufrufs: `[button look="card" mod="caps pill"]` ist `button button--look-card button--mod-pill button--mod-caps`. Ein Wort, das das Theme nicht hat, wird ohne Klasse gezeichnet. Der Aufbau schreibt die Werte jedes Zusatzes als eigene Regel, `.button--mod-caps { --button-transform: uppercase; }`, hinter den Regeln aller Stile jeder Gruppe und vor der `theme.css`, damit ein Zusatz gegen den Stil gewinnt, mit dem er verwendet wird. Ein Wert, den das Token nicht nimmt, wird ausgelassen und im Bericht mit dem Schlüssel `mod` genannt, wie bei einem Stil. Die Tokens, die aus einem Token gerechnet werden, das ein Zusatz setzt, stehen ebenfalls in seiner Regel, wie bei einem Stil. Zusätze sind keine Stile: sie zählen nicht zu den acht Stilen einer Komponente, und eine Komponente mit Zusätzen und ohne Stil ist trotzdem eine Komponente des Themes.

Im Seitenbau hat der Dialog einer Komponente unter dem Stil die Überschrift **Anpassen**, wenn das Theme Zusätze für die Komponente hat: eine Auswahl je Achse, **Keiner** oder eines der Wörter, die das Theme darin hat. Die Auswahl wird in `mod` geschrieben, und ein Aufruf ohne Wort hat kein `mod`. Ein Wort, das der Aufruf nennt und das Theme nicht hat, bleibt ausgewählt, ist mit „(nicht in diesem Theme)“ markiert und lässt sich durch eine andere Auswahl entfernen.

## Stile der Seite

Die Seite hat Stile wie eine Komponente: Ein Theme bringt Stile der Seite mit, eine Seite wählt einen davon, und einer ist der Standardstil der Seite. Ein Stil der Seite sagt Werte für die Tokens der Seite - die Breite, die Abstände, die Größen des Textes - und kann eigenes CSS tragen. Er ist für eine Art Seite gemacht, eine Landingpage, die schmaler ist und mehr Platz zwischen ihren Sektionen lässt, und er ist keine zweite Website: Ein Stil der Seite hat keine Werte für die Tokens einer Komponente.

*Wo er geschrieben wird.* `parts/page/part.json` erklärt die Stile unter `looks`, mit `page` als Komponente und dann dem Stil. Ein Eintrag hat ein `label` (ein Text oder eine Zuordnung von Sprachen), einen `ground`, wo der Stil auf einem steht, `directions`, `hidden` und `tokens`, die Tokens der Seite ohne `--page-` benannt. `standard` nennt den Stil, den eine Seite ohne Wahl hat; er ist ein Stil der Seite oder `regular`, die Seite, wie sie ohne Stil ist und die nie erklärt wird. Das CSS eines Stils, wo er welches hat, ist `parts/page/looks/page.<look>.css`; ein Stil, der nichts als Werte sagt, hat keine Datei. Eine Seite hat höchstens acht Stile. Die part.json der Seite hat kein eigenes `source`, und ein Stil, der aus einem anderen Theme genommen wurde, nennt das Theme in seinem Eintrag.

```json
{
	"contract": "kernel@^2.0",
	"tokens": { "radius": "150%" },
	"looks": { "page": {
		"narrow": { "label": { "de_DE": "Schmal", "en_US": "Narrow" }, "tokens": { "width": "70%", "space-1": "150%" } },
		"night": { "label": { "de_DE": "Nacht", "en_US": "Night" }, "ground": "dark", "hidden": true }
	} },
	"standard": { "page": "narrow" }
}
```

*Die Werte.* Der Aufbau schreibt die Werte eines Stils als Regel `:root.page--look-<look> { ... }` hinter die `:root`-Regel der Tokens der Seite, eine Regel je Stil, in der Reihenfolge der Wörter der Stile, mit den Faktoren der Größen des Projekts, die dasselbe Token an `:root` hat: Ein Abstand eines Stils wächst mit den Abständen des Projekts wie ein Abstand des Themes. Die Regel steht am `<html>` der Seite, die den Stil hat, wo Nino.css die Abstände 2 bis 6, den Rand und jeden Standard einer Komponente rechnet, der ein Token der Seite liest, so dass sie einem geänderten `space-1` oder `width` folgen und nirgends sonst geschrieben werden. Ein Wert, den das Token nicht nimmt, wird weggelassen und mit dem Stil `page.<look>` im Bericht des Themes genannt.

*Das CSS.* Das CSS eines Stils unterliegt der Regel einer `theme.css` und einer weiteren: jeder Selektor beginnt mit der Klasse des Stils, `.page--look-<look>`, in seinem ersten Teil. Die Klasse steht am `<html>` jeder Seite, die den Stil hat, daher sind diese gut:

```css
:root.page--look-narrow { color-scheme: dark; }
.page--look-narrow .section-wrap { border-top-width: 0; }
@media (min-width: 60rem) { .page--look-narrow .button { --button-radius: 0; } }
```

und diese werden abgelehnt, mit der Datei in der Antwort des Prüfers: `:root { ... }` allein, `body { ... }` und `.page--look-narrow body { ... }` (kein Element), die Klasse eines anderen Stils, die Klasse nur in `:is()`, `:where()` oder `:not()`, und jedes `--page-...`, das das CSS setzt: Die Werte der Seite gehören in `tokens`. Ein Stil der Seite hat keine eigenen Tokens von Komponenten (eine Seite ist keine zweite Website); wer eine Komponente auf seinen Seiten anders haben will, sagt es im CSS mit Eigenschaften oder setzt ein Token der Komponente, `.page--look-narrow .button { --button-radius: 0; }`, wie es eine `theme.css` darf. Der Aufbau schreibt das CSS jedes Stils nach der `theme.css`, unter dem Kommentar `/* page look <look> */`, in der Reihenfolge der Wörter der Stile; bei gleichem Gewicht gewinnt es gegen die `theme.css`.

*Die Wahl und der Grund.* Eine Seite wählt ihren Stil mit `[page look="narrow"]` auf einer eigenen Zeile hinter dem Aufruf des Kopfes der Seite, `[frame /templates/frame-header]`; der Aufruf zeichnet nichts. Eine Seite, die keinen wählt, hat den Standardstil der Seite, eine Seite, die `regular` wählt, hat keinen Stil, und eine Seite, die einen Stil nennt, den das Theme nicht hat, hat den Standardstil. Nennt ein Stil einen `ground`, hat die Seite die Klasse des Grundes, `page--ground-<ground>`, am `<body>`; eine Sektion, die auf einem eigenen Grund steht, behält ihn. Ein Stil mit `hidden` wird dort nicht angeboten, wo ein Stil der Seite gewählt wird, und eine Seite, die ihn nennt, hat ihn trotzdem.

Wird ein Theme aktiviert und nennen Seiten einen Stil der Seite, den das neue Theme nicht hat, führt die Antwort der Aktivierung ihn mit der Zahl der Seiten auf, und die Seiten werden im Standardstil angezeigt. Ein Stil der Seite mit Datei und Eintrag und der Teil der Seite lassen sich aus einem anderen Theme nehmen wie ein Stil einer Komponente und ein Teil einer Gruppe.

## Varianten eines Blocks

Ein Block ist eine Vorlage, `blocks/<block>/block.tpl`, ein Wurzelaufruf einer Komponente mit einer `id`, und `block.json` mit seinem Namen, seiner Beschreibung, `category`, `rank` und den Bildplätzen. Eine *Variante* ist eine andere Form desselben Blocks mit einer eigenen Vorlage: `blocks/<block>/variants/<name>.tpl`, in `block.json` unter `variants` mit einem `label` genannt; das `label` daneben nennt die Form, die `block.tpl` hat. Jeder Name hat seine Datei und jede Datei ihren Namen. Die Texte (`text/<xx_XX>.json`, eine Datei je Sprache, darunter `en_US`) und die Bildplätze gehören dem Block; jede Vorlage liest die, die sie braucht, mit `~name`. Eine Seite, die einen Block enthält, trägt an ihrer Wurzel `block="stone-intro" variant="wide"`; der Seitenbauer liest sie, um zu zeigen, welcher Block und welche Form es ist. `block.json` kann in `standard` die Form nennen, die für den Block steht (eine Variante, oder nichts für `block.tpl`), und eine Form mit `"hidden": true` aus der Auswahl nehmen, oben für `block.tpl` oder im Eintrag einer Variante; die Standardform wird nie ausgeblendet. Ein Block der Seiten lässt sich als Ganzes mit `"unlisted": true` oben in `block.json` aus der Auswahl nehmen; der Schlüssel ist ein eigener und nie `hidden`, das eine Form meint. Wo ein Block in eine Seite eingefügt wird, bietet die Auswahl ihn nicht an, und eine Sektion, die den Block hat, behält ihn. Das Theme-Lab, der Blockpool, der Import und der Download zeigen und tragen ihn. Ein Block für Kopf- oder Fußbereich hat diesen Schlüssel nicht; steht er in der Datei, hat er keine Wirkung.

Die `category` eines Blocks ist eines der Worte in der letzten Zeile der Tabelle der Schlüssel oben. Ein Block der Kategorie `header` oder `footer` ist ein Kopf- oder Fußbereich der Website; er darf die Texte und das Logo des Projekts lesen.

Ein Block des Arbeits-Themes, dessen Schlüssel der Schlüssel eines Blocks eines Features ist, verdeckt den Block des Features.

## Aus Elementen füllen

Ein Slider, Reiter und ein Akkordeon nehmen eine Schleife über Elemente als ihre Kinder: `[collection /type]` steht unmittelbar in `[slider]`, `[tabs]` oder `[accordion]`, und die Kinder der Schleife sind die des Behälters selbst, `[slide]`, `[tab]` und `[accordion-item]`. Jede Runde der Schleife zeichnet eines davon; ein Typ mit sechs Elementen gibt also sechs Folien, sechs Reiter oder sechs Einträge. `[posts]` und `[events]` dürfen dort an der Stelle von `[collection]` stehen und zeichnen ein Kind je Beitrag und je Termin.

Ein Reiter oder ein Eintrag nimmt seinen Titel aus einem Feld des Elements mit `title=".title"`. Der Beispieltyp `/_placeholder` hat sechs Elemente mit den Feldern `title`, `text`, `image`, `date`, `price` und `link`, und jedes Feld darf in einem Kind gelesen werden: `[text .text]`, `[image .image]`.

Eine `id` an einem Kind in einer Schleife entfällt, weil jede Runde sie trüge; jede Folie und jeder Reiter nimmt die id seines Platzes im Behälter, `slider-1-3` für die dritte Folie des ersten Sliders. `limit` an der Schleife begrenzt die Punkte eines Sliders und die Reiter einer Gruppe. Ein Akkordeon mit `open="first"` öffnet den ersten Eintrag der Schleife. Unter einem `[collection-filter]` wird die Schleife eines Akkordeons gefiltert; die eines Sliders oder von Reitern nicht, weil der Filter um jede Runde einen Kasten legte, den ein Slider und Reiter nicht halten.

```
[tabs]
	[collection /_placeholder limit="6"]
		[tab title=".title"][text .text][/tab]
	[/collection]
[/tabs]
```

Eine Tabelle nimmt Zeilen aus Elementen auf dieselbe Weise: `[collection /type]` steht unmittelbar in `[table]`, und jede Runde ergibt eine `[table-row]` aus `[table-cell]`. Eine Zelle hält einen festen Text, `[table-cell text="Preis"]`, oder liest ein Feld des Elements, `[table-cell .price as="currency"]`, und `as` schreibt das Feld in der Sprache der Seite als Zahl, Betrag, Prozentwert oder Datum. Die erste Zeile der Tabelle ist ihr Kopf: von Hand vor der Schleife geschrieben, wie unten, oder die erste Runde. `rowhead` macht die erste Zelle jeder Zeile zur Überschrift, und eine Zelle, die nur eine Zahl ist, steht rechts. Unter einem `[collection-filter]` wird die Schleife einer Tabelle gefiltert, und um eine Zeile kommt kein Kasten: die Zeile selbst wird verborgen. Die Zeilen und die Schleife stehen in einer Tabelle, die unmittelbar in einer Spalte steht; in einem Reiter, einem Akkordeon oder einem Slider wird nur die Tabelle aus einem Text, `[table text="..."]`, angeboten.

```
[table caption="Preise"]
	[table-row][table-cell text="Leistung"][table-cell text="Preis"][/table-row]
	[collection /_placeholder limit="3"]
		[table-row][table-cell .title][table-cell .price as="currency"][/table-row]
	[/collection]
[/table]
```

## Eigene Elemente in einem Block

Ein Block, der sich aus Elementen füllt, liest den Beispieltyp `/_placeholder`, damit seine Kachel und seine Vorschau ohne die Daten eines Projekts zeichnen; eine solche Form heißt „Aus Sammlung“ und wird mit dem Schalter **mit Loop** des Fensters gezeigt. Der Weg vom Beispiel zu den eigenen Elementen:

1. In der Werkbank einen Typ von Elementen anlegen und füllen. Felder, die wie die des Beispieltyps heißen - `title`, `text`, `image`, `link`, `date`, `price` -, werden so übernommen; andere Namen wählt man in Schritt 4 von Hand. Ein Bildfeld braucht Breite und Höhe, und ein Linkfeld hält eine Adresse wie `/kontakt` oder `https://…`.
2. Die Form „Aus Sammlung“ des Blocks in das Arbeits-Theme importieren (Theme-Lab, **Aus Pool importieren**, Schalter **mit Loop**).
3. Den Block mit der Variante „Aus Sammlung“ in eine Seite einfügen und „Sammlung bearbeiten“ öffnen: der Stift jeder Stelle in einer Folie, einem Reiter oder einem Eintrag und der des Behälters, der die Schleife hält, hat einen Knopf dorthin. Unter **Quelle** stellt **Typ ändern** die Schleife dieser Seite auf den eigenen Typ. Der Block des Themes behält den Beispieltyp.
4. Unter **Felder** hat jedes Feld, das die Kinder der Schleife lesen, eine Wahl aus den Feldern des Typs; ein Feld, das der Typ nicht hat, ist markiert, und vor dem Speichern wählt man dafür ein Feld des Typs. Eine Wahl schreibt jede Stelle dieser Schleife um, die das Feld liest, und keine andere Schleife.
5. Die Seite speichern. Ein geändertes, ein neues oder ein gelöschtes Element zeigt sich von selbst auf der gespeicherten Seite; ohne Element zeigt die Schleife den Text des Blocks für eine leere Sammlung.

## Kopf- und Fußbereich aus dem Theme

Der Kopf- und der Fußbereich der Website sind Blocks des Arbeits-Themes. `theme.json` nennt sie unter `frames`: `"frames": { "header": "<Block>", "footer": "<Block>" }` - der Schlüssel eines Blocks der Kategorie `header` oder `footer`, einer je Seite, beide freiwillig. Ein Block einer anderen Kategorie wird vom Prüfer abgewiesen (`frames-side`); ein Block, den das Theme nicht hat, ist kein Fehler der Datei, das Theme lässt sich auch ohne ihn übernehmen.

Jeder Build schreibt daraus die Vorlagen, die der Kernel zeichnet. `templates/frame-header.tpl` und `templates/frame-footer.tpl` sind die Standardform des Blocks, den `frames` nennt, Byte für Byte der Quelltext der Form ohne die Marken `block` und `variant`. Für jede Form jedes Blocks der Kategorie im Arbeits-Theme, ob `frames` die Seite nennt oder nicht, - die Standardform, jede Variante, auch die versteckten - gibt es `templates/frame-<Seite>-<Wort>.tpl`, damit eine Seite sie mit `[frame /templates/frame-header-<Wort>]` wählen kann. Das Wort ist der Schlüssel des Blocks und dahinter der Name der Variante, auf 40 Zeichen gekürzt; hat eine Vorlage des Projekts das Wort schon, nimmt die Form das nächste freie (`<Wort>-2`, `<Wort>-3`). `private/data/theme/live/frames.php` ist die Karte des Builds: die Standardform jeder Seite, jedes Wort mit seinem Block, seiner Variante und ob sie versteckt ist, und die Dateien, die der Build besitzt. Aus ihr beantwortet Theme den Hook `/theme/frames`, mit dem Namen jeder Form als „Block · Form" in jeder Sprache des Projekts; wo kein Build die Karte geschrieben hat, ist die Antwort leer. Eine Seite, die ein Wort wählt, das die Karte nicht hat, zeichnet den Standard; die Aktivierung sagt es als `unmet`.

Die Texte eines Kopf- oder Fußbereichs sind die Texte seines Blocks, für die Vorlage jeder Form ins Projekt geschrieben (`/template/frame-header/...`), für jede Sprache des Projekts für sich, wenn die Form neu ist oder sich ihr Text in dieser Sprache geändert hat; ein Text, den jemand im Panel Texte geändert hat, bleibt durch jeden anderen Build stehen, auch durch eine neue Sprache. Das Umstellen einer Website behält die Texte, die das Projekt unter diesen Schlüsseln hat, und schreibt die fehlenden. Was der Build geschrieben hat und nicht mehr gilt - die Form wurde herausgenommen, das Theme wurde ersetzt -, wird mit seinen Texten entfernt. Eine Datei, die der Build nicht geschrieben hat, rührt er nie an: ein `frame-header-<Wort>.tpl` des Projekts bleibt, und das Wort der Form weicht ihm aus. Ein Block, den `frames` nennt und das Theme nicht hat, ergibt ein leeres `frame-<Seite>.tpl`, das dem Build gehört, und der Bericht sagt es. Ist der Block da und braucht seine Standardform ein Feature, das ausgeschaltet ist, zeichnet der Build die erste Form desselben Ortes, die gezeichnet wird und nicht versteckt ist - zuerst die anderen Formen des Blocks, dann die der anderen Blocks des Ortes -, der Bericht nennt den Block unter `missing` und die Form unter `replaced`, und die Texte, die jemand im Panel Texte für den Kopf- oder Fußbereich geändert hat, kommen mit der Form zurück, wenn das Feature eingeschaltet wird; gibt es keine solche Form, ist `frame-<Seite>.tpl` leer. Eine Form mit einem Wort, das eine Seite nennen kann, ruht ebenso: ihr Wort bleibt in der Karte vorbehalten, damit keine andere Form es nimmt, und ihre Texte bleiben bei ihr; wird das Feature eingeschaltet, ist die Form unter demselben Wort mit diesen Texten zurück - es sei denn, das Theme hat die Form inzwischen geändert oder das Projekt hat eine Vorlage mit diesem Wort angelegt, die das Wort behält.

Eine Website, die ein eigenes `frame-header.tpl` oder `frame-footer.tpl` hat, behält es, bis `Theme::adoptFrames()` es übernimmt: das Aktivieren oder Wiederherstellen eines Themes, das die Seite nennt, und das Umstellen rufen es auf. Es legt zuerst ein Backup des ganzen Projekts an, wie das Umstellen es tut, und die Datei gehört danach dem Build. Die Fragen des Panels sagen das in einem Satz. Ein Stand behält die `frame-header.tpl` und `frame-footer.tpl`, die der Website beim Speichern gehörten; das Wiederherstellen legt sie Byte für Byte als Dateien der Website zurück, mit den Texten, die sie beim Speichern hatten, und übernimmt diese Seiten nicht.

## Ein Theme im Theme-Lab machen

Öffne **Theme-Lab** in der Leiste der Werkbank; das Feature `theme-lab` muss an sein, und ebenso die Features, die es verlangt. Das Lab arbeitet am Arbeits-Theme: eine Leiste mit den Bereichen **Stile**, **Blocks**, **Kopf & Fuß** und **Angaben** steht über der Arbeitsfläche. Neben dem Editor eines Stils steht eine Vorschau der Website; **Blocks**, **Kopf & Fuß**, **Angaben**, die Tabelle der Stile und die Liste der Stile einer Gruppe haben die ganze Breite und keine Vorschau. Änderungen werden als Entwurf gehalten, bis Du in der Leiste unten **Speichern** drückst; die Leiste sagt bis dahin **Ungespeicherte Änderungen** und danach **Gespeichert.** Das Speichern schreibt die Dateien des Arbeits-Themes und baut das Stylesheet.

1. **Stile** hat drei Ebenen: die Tabelle, die Liste der Stile einer Gruppe und den Editor eines Stils. Jede hat eine eigene Adresse, so dass ein Lesezeichen zu ihr zurückführt.
   - *Die Tabelle* unter `#theme-lab/looks`. Sie hat zuerst die Zeile **Seite** und danach eine Zeile je Gruppe von Komponenten, mit den Spalten **Name**, **Stile** - die Zahl, bei mehreren Komponenten mit ihrer Zahl als Gruppen, und der Standardstil, wo er nicht der Grundstil ist - und **Tokens**, die Zahl der gesetzten. Eine Gruppe, deren Feature aus ist oder nicht passt, ist **Inaktiv**, mit dem Grund. Eine Suche grenzt die Tabelle ein und nimmt die Zeile **Seite** nie weg. In der Leiste unten öffnet **Aus Pool importieren** den Stilpool (siehe unten), und **Aus Theme importieren** holt einen Teil oder einen Stil aus einem anderen Theme: Der Dialog fragt nach dem Theme und danach, was importiert wird, und importiert in das gespeicherte Theme; speichere oder verwirf einen Entwurf also zuerst.
   - *Die Liste der Stile einer Gruppe.* Eine Zeile der Tabelle öffnet sie, unter `#theme-lab/looks/<group>`. Darüber stehen der Weg zurück und das Menü **Teil** mit **Angaben zum Teil** (woher der Teil kommt, seine Voraussetzung und sein Status, die Werte, die der Aufbau auslässt, die Stile, die er mitbringt), **Aus Theme importieren** für diese Gruppe und **Teil löschen**. Je Komponente der Gruppe listet eine Tabelle ihre Stile: zuerst den **Grundstil**, danach die eingebauten Stile der Komponente und die Stile des Themes, und einen Stil, den Vorlagen verwenden und den keiner von beiden hat, als Zeile, die das sagt; die Spalte **Slug** nennt das Wort des Stils, und die Spalte **Kennzeichen** nennt **Standard**, wo es der Stil ist, in dem ein Aufruf ohne Stil angezeigt wird, **Eingebaut**, **Angepasst**, wo das Theme einen Eintrag für einen eingebauten Stil hat, und in wie vielen Vorlagen er verwendet wird. Eine Zeile öffnet den Stil im Editor, ebenso **Bearbeiten**. **Als Standard festlegen** macht einen Stil zum Standardstil seiner Komponente, und am Grundstil nimmt es die Wahl weg. **Zurücksetzen** löscht den Eintrag eines angepassten eingebauten Stils aus dem Theme, **Löschen** löscht einen Stil des Themes und **Duplizieren** kopiert ihn, und **In den Stilpool kopieren** (unter **Weitere Aktionen**) legt ihn in den Stilpool; ein fehlender Stil hat **Anlegen**. **Zurücksetzen** und **Löschen** wirken auf das gespeicherte Theme, warten also, solange ein Entwurf steht, und sagen es am Knopf; eine Rückfrage nennt, welche Seiten danach anders angezeigt werden, und das Theme wird vorher gesichert. **Stil hinzufügen** über der Tabelle fragt nach einem **Wort** (`band`), einer **Bezeichnung** in jeder Sprache und dem **Ausgangspunkt** - **leer** oder die Kopie eines Stils des Themes mit seinen Werten, seinem Hintergrund und seinem CSS; **Stil anlegen** fügt ihn dem Entwurf hinzu und öffnet ihn im Editor. Eine Komponente hat höchstens acht Stile aus einem Theme, und die Zählung sagt, wie viele sie hat. Unter der Tabelle sagt die Liste, wo der Standardstil gilt.
   - *Der Editor eines Stils.* Er öffnet sich aus einer Zeile der Liste, unter `#theme-lab/looks/<group>/<component>/<look>`, trägt in der Kopfzeile die Komponente und den Stil, etwa Button, **Grundstil**, und hat den Weg zurück zur Liste; die Vorschau daneben zeigt die Demo der Gruppe mit diesem Stil als Standardstil seiner Komponente, solange der Editor offen ist. Seine Tabs sind **Tokens**, **CSS** und, außer am Grundstil, **Angaben**. **Tokens** zeigt die Tokens dieser Komponente in Abschnitten, die sich auf- und zuklappen lassen - Maße, Abstände, Text, Form und Bewegung, Weitere -, wie die Seite, mit der Suche und dem Schalter „Nur gesetzte“. Am Grundstil sind es die Tokens des Teils; an einem anderen Stil sind es die `tokens` dieses Stils, und ein leeres Feld nennt den Wert des Grundstils („Grundstil:“ davor) oder **Berechnet**. Ein Token, das das CSS des Stils dort setzt, wo es benutzt wird, zeigt **vom CSS gesetzt**. **CSS** ist am Grundstil das `part.css` der ganzen Gruppe - es gilt für jede Komponente der Gruppe, und die Beschriftung sagt das mit dem Namen der Gruppe - und wird beim Tippen geprüft; an einem anderen Stil ist es die Datei dieses Stils. **Angaben** hat die **Bezeichnung** in jeder Sprache, den **Hintergrund** des Stils und, an einem Stil einer Komponente, seine **Richtung** - bis zu drei, aus der Liste angehakt - und zeigt sein **Wort** und seine **Quelle**. Eine Änderung geht in den Entwurf des Stils, der offen ist, und nie in einen anderen.
   - *Die Zusätze einer Komponente.* Unter ihren Stilen hat jede Komponente den Abschnitt **Zusätze** (siehe [Zusätze](#zusätze)). **Zusatz hinzufügen** fragt nach der **Achse** und dem **Wort**; nicht angeboten wird ein Wort, das die Komponente schon als Stil oder Zusatz hat oder das ein Attribut der Komponente schon sagt, wie `size` an einem Button `small` und `large`. Die Wörter `gradient-1`, `gradient-2` und `flat` der Achse Füllung bietet der Dialog nur einer Komponente an, die ein Token der Art `gradient` hat, wie der Button, und keiner anderen. **Zusatz anlegen** fügt ihn dem Entwurf hinzu und öffnet seine Werte: die Tokens der Komponente, wobei ein leeres Feld den Wert der Komponente zeigt. Ein Zusatz hat kein CSS, keine Angaben und keine Kachel; die Vorschau zeigt ihn an der Komponente, und ohne Wert lässt sich das Theme nicht speichern. **Löschen** wirkt auf das gespeicherte Theme, fragt vorher - mit den Vorlagen, die die Komponente mit dem Wort in `mod` aufrufen, gezählt wie die Vorlagen, die einen Stil verwenden - und sichert das Theme davor. **In den Stilpool kopieren** liegt unter **Weitere Aktionen**.
   - *Die Seite.* Die Zeile **Seite** öffnet die Liste der Stile der Seite: den **Grundstil** und die Stile der Seite, mit **Stil hinzufügen**, **Als Standard festlegen**, **Duplizieren** und **Löschen** wie bei einer Gruppe - wer einen Stil löscht, den Vorlagen verwenden, wird vorher mit der Zahl der Vorlagen gefragt - und der Markierung **Ausgeblendet** für einen Stil, der bei der Wahl des Stils einer Seite fehlt. Ein Stil der Seite hat die Tabs **Tokens**, **CSS** (jeder Selektor beginnt mit `.page--look-<Stil>`) und **Angaben**, mit dem Schalter **Ausgeblendet** und dem Hintergrund, und die Vorschau zeigt die Seite in dem Stil, der offen ist; der Grundstil hat die Tabs **Tokens** und **CSS** und wird ohne Stil der Seite gezeigt. **Tokens** hat die Tokens der Seite unter den Überschriften **Maße**, **Abstände**, **Text** und **Form und Bewegung**, und **Verläufe** für die beiden Verläufe: Schalter, Winkel, Beginn und Ende von jedem. Dahinter hat jedes Feature, das eingeschaltet ist und in seiner `feature.php` unter `page` Tokens der Seite nennt, eine eigene Überschrift mit seinem Namen und dem Zeichen „aus Feature <Name>“; die Tabelle oben listet nur die Tokens des Kernels. Ein Token eines Features kann einen Hinweis tragen, der hinter dem (?) an seinem Feld steht. Ist das Feature aus, bleiben die Werte seiner Tokens im Theme und in den Stilen der Seite stehen, das Lab zeigt sie nicht, und der Compiler lässt sie weg und nennt sie; sie gelten mit dem nächsten Bau, sobald das Feature eingeschaltet ist, und den macht die nächste Anfrage der Werkbank, und „Nur gesetzte“ zählt die Felder, die gezeigt werden. Die Suche findet ein Token über seinen Namen oder seine Custom Property, und der Schalter „Nur gesetzte“ listet die Tokens, die einen Wert haben; beide ändern, was gelistet wird, wenn Du sie benutzt und nach dem Speichern oder Verwerfen, nie während Du in ein Feld tippst. Tippe einen Wert in das Feld eines Tokens (`150%`, `5rem`) oder schalte ihn mit den Knöpfen; der Pfeil-Knopf nimmt den Wert weg. Ein Token, das einen Verlauf nimmt - der Verlauf eines Buttons zum Beispiel -, ist eine Liste aus **Ohne**, **Verlauf 1** und **Verlauf 2**; der Winkel eines Verlaufs der Seite steht in Grad, und die Knöpfe schalten ihn um 15 weiter, Beginn und Ende stehen in Prozent. Ein leeres Feld nennt seinen Standard: das Token, von dem es seinen Wert nimmt - an einer Komponente mit „Seite:“ davor, und auch dort, wo der Standard ein `calc()` allein dieses einen Tokens ist, wie die Ecken eines Formulars - oder **Berechnet**; die Zahl neben dem Feld ist das, was die Vorschau misst. **CSS** ist das Feld **CSS des Themes**, die `theme.css`, die beim Tippen geprüft wird. Die Vorschau zeigt die Seite, die Du zuletzt gewählt hast.
2. **Blocks** ist eine Liste über die ganze Breite, eine Zeile je Block der Seiten im Arbeits-Theme; ein Kopf- oder Fußbereich steht in **Kopf & Fuß**. Ihre Spalten sind **Name**, **Slug** - der Schlüssel, unter dem eine Seite den Block nennt -, **Art** (die Kategorie), **Formen** - die Zahl der Formen, `block.tpl` mitgezählt -, **Ausgeblendet** und **Verwendet in**, die Vorlagen, die ihn verwenden, oder **Nicht bekannt**, wo sich das nicht prüfen lässt. Eine Auswahl der Kategorie und eine Suche - sie liest auch die Bezeichnungen der Formen - grenzen die Liste ein; ein Block, den der Kernel nicht liest oder der inaktiv ist, sagt das in seiner Zeile. Die Liste hat den unten beschriebenen Schalter der Ansicht. Der Schalter in der Spalte **Ausgeblendet** nimmt den Block aus der Auswahl, wo in **Seiten** ein Block eingefügt wird: Eine Sektion, die ihn hat, behält ihn, der Block behält seine Formen, und das Lab, der Blockpool, Import und Download zeigen und tragen ihn. Eine Kachel der Ansicht hat das Kennzeichen **Ausgeblendet** und im Menü **Ausblenden** oder **Einblenden**. Nur ein Block der Seiten hat den Schalter, und der Schlüssel, den er schreibt, ist `unlisted`. Eine Zeile öffnet die Formen des Blocks. **Bearbeiten**, der Stift, öffnet, was ein Klick auf die Zeile öffnet, **Angaben**, **In den Blockpool kopieren** und **Umbenennen** liegen im Menü der Zeile, **Löschen** ist das Symbol an ihrem Ende. **Aus Pool importieren** in der Leiste, vor **Speichern**, öffnet den Blockpool (siehe unten) für die Blocks der Seiten; **Neuer Block** in der Leiste, daneben, legt einen Block einer Kategorie der Seiten an. Eine Zeile der Liste öffnet eine eigene Ansicht, in der Leiste mit dem Weg zurück „Zurück zu Blocks“: eine Liste mit einer Zeile je Form, `block.tpl` zuerst, mit den Spalten **Bezeichnung**, **Kennzeichen**, **Ausgeblendet** und **Verwendet in**. Eine Zeile öffnet die Form im Editor, ebenso **Bearbeiten** im Menü der Zeile. **Nach oben** und **Nach unten** verschieben eine Variante und stehen in der Zeile in Sicht; **Bearbeiten**, **Umbenennen** und **Löschen** liegen im Menü, und `block.tpl` hat kein **Löschen**. Ein Block ohne Varianten hat den Stift **Bearbeiten** allein in Sicht. **Als Standard festlegen** ist die Schaltfläche in der Spalte **Kennzeichen** jeder Form, die nicht die Standardform ist. **Neue Variante** über der Liste fügt eine Form mit einer eigenen Vorlage hinzu. Die Standardform trägt das Kennzeichen **Standard**, wird immer angeboten und lässt sich nicht ausblenden; der Schalter **Ausgeblendet** nimmt jede andere Form aus der Auswahl im Seitenbau. Eine Variante, die zur Standardform wird, ist sofort eingeblendet, und wer die Standardform löscht, macht `block.tpl` zur Standardform. **Aus Pool importieren** in der Leiste dieser Ansicht öffnet den Blockpool nur mit den Formen der Blocks dieses Schlüssels, aus allen Quellen. Seiten, die eine Form über ihr Wort wählen, zählen unter **Verwendet in**; eine Form, die sie wählen, lässt sich nicht umbenennen, und ihr Löschen ist eine harte Änderung, wie bei jeder benutzten Form. Ein Block wird in das gespeicherte Theme geschrieben, speichere oder verwirf den Entwurf also zuerst.
3. **Kopf & Fuß** ist der Bereich der beiden Orte der Website, die eine Standardform haben: Kopfbereich und Fußbereich. Er hat zwei Ebenen, jede mit einer eigenen Adresse, so dass ein Lesezeichen zu ihr zurückführt.
   - *Die zwei Kacheln,* unter `#theme-lab/frames`: eine je Ort, jede als Ganzes eine Schaltfläche. Sie zeigt das Bild der Form, die die Website dort zeigt, und darunter den Namen des Ortes, den Block und die Form und die Zahl der Formen des Ortes. Der Kopfbereich ist ein flaches Bild im Verhältnis 4 : 1, der Fußbereich ein breites im Verhältnis 16 : 9. Nennt `frames` keinen Block, hat das Arbeits-Theme ihn nicht oder zeigt die Website eine eigene `templates/frame-<side>.tpl` des Projekts, sagt die Kachel das anstelle des Bildes.
   - *Die Liste eines Ortes,* unter `#theme-lab/frames/header` und `#theme-lab/frames/footer`, überschrieben mit dem Weg zurück zu **Kopf & Fuß**. Sie hat eine Zeile je Form jedes Blocks des Ortes, benannt „Block · Form“, in der Reihenfolge der Website: die Blocks nach ihrem `rank`, dann nach ihrem Schlüssel, die Formen eines Blocks beisammen, `block.tpl` zuerst. Die Spalten sind der Name, **Kennzeichen**, **Ausgeblendet** und **Verwendet in**, und die Liste hat den unten beschriebenen Schalter der Ansicht. Ein Klick auf eine Zeile öffnet die Form im Editor, mit dem Weg zurück in die Liste. **Standard der Website** ist das Kennzeichen genau einer Zeile; jede andere Zeile hat **Als Standard festlegen**, das die Form zur Standardform ihres Blocks und zum Kopf- oder Fußbereich der Website macht: `theme.json` nennt den Block unter `frames`, in demselben Schreibvorgang. Zeigt die Website eine eigene `templates/frame-<side>.tpl` des Projekts, sagt das ein Hinweis über der Liste, und eine Frage geht **Als Standard festlegen** voraus - der Kopf- oder Fußbereich der Website wird ersetzt, vorher wird ein Backup des Projekts angelegt. Nennt `frames` keinen Block oder hat das Arbeits-Theme ihn nicht, steht der Hinweis, dass die Website keinen Kopf- oder Fußbereich hat. **Nach oben** und **Nach unten** verschieben eine Form unter den Formen ihres Blocks; am Ende ihres Blocks verschiebt die Form den Block als Ganzes an dem nächsten Block vorbei, und der `rank` jedes Blocks des Ortes wird neu geschrieben. Die erste und die letzte Zeile lassen sich nicht weiter verschieben. Das Menü einer Zeile enthält **Bearbeiten**, **Umbenennen**, **Angaben**, **Neue Variante**, **In den Blockpool kopieren**, **Block umbenennen** und **Löschen**; **Löschen** an `block.tpl` nimmt den Block mit allen Formen, und beim Block der Website fragt es, sagt, dass die Website danach keinen Kopf- oder Fußbereich hat, und entfernt den Eintrag unter `frames`. **Block umbenennen** beim Block der Website nimmt `frames` im selben Schreibvorgang mit. In der Leiste öffnet **Aus Pool importieren** den Blockpool nur für die Kopfbereiche oder nur für die Fußbereiche, und **Neuer Kopfbereich** oder **Neuer Fußbereich** legt einen Block dieses Ortes an; die erste Ebene hat keinen der beiden Knöpfe. Die Adresse eines Kopf-Blocks, `#theme-lab/blocks/<key>`, bleibt gültig und öffnet die Form, und der Weg zurück führt in die Liste des Ortes.
4. **Angaben** ist der letzte Bereich, unten beschrieben.

*Der Schalter der Ansicht.* Die Liste der Stilgruppen, die Liste der Blocks, die Liste der Formen eines Blocks und die Liste eines Ortes haben einen Schalter mit drei Ansichten: drei Kacheln je Zeile, vier je Zeile und die Tabelle, die Tabelle zuerst. Eine Funktion zeichnet hier und im Blockpool die Kachel: das Bild der Form ihrer Zeile oder - in der Liste der Gruppen - die Demo der Gruppe, beide im Stylesheet des gespeicherten Arbeits-Themes, und darunter eine Leiste mit dem Namen, einer Zeile, den Kennzeichen als Badges und den Aktionen der Zeile. Ein Klick auf das Bild tut, was ein Klick auf die Zeile tut. Jede Liste merkt sich die Wahl für die Sitzung; die Listen der Formen aller Blocks teilen sich eine. Solange ein Entwurf steht, sagt ein Satz über den Kacheln der Gruppen, dass die Bilder das gespeicherte Theme zeigen. In der Liste eines Ortes haben die Kacheln das Verhältnis ihres Ortes.

### Angaben, Bild, Version

**Angaben** enthält **Name**, **Beschreibung**, **Version**, **Lizenz** und **Bild**. Name und Version können sich ändern; der Schlüssel des Arbeits-Themes bleibt, was er war, und die Datei, die Du herunterlädst, heißt `<key>-<version>.tar.gz`. **Bildschirmfoto wählen** macht aus einem Bildschirmfoto (PNG, JPEG oder WebP) ein WebP-Bild für die Liste der Themes und speichert es sofort; **Bild aus der Vorschau erstellen** macht das Bild im Browser aus der Seite, die die Vorschau zeigt, 1280 × 800 Pixel, und zeigt es zuerst: gespeichert wird es erst mit **Bild speichern**, und der Knopf wartet, solange ein Entwurf steht. Der Vorschlag für die Marke steht im selben Bereich: Farben und Schriften gehören dem Projekt, das sie im Panel Design festlegt (**Design öffnen**), und das Theme bringt nur einen Vorschlag mit. **Farben und Schriften des Projekts übernehmen** mischt die Werte hinein, die das Projekt gesetzt hat, und **Vorschlag entfernen** leert ihn. Nichts liest diese Werte von selbst aus dem Projekt.

### Als Theme speichern, herunterladen

**Als Theme speichern** (in den **Angaben**, unter der Marke) speichert das Arbeits-Theme als eigenes Theme: der Dialog hat das Feld **Name des Themes**, macht den Schlüssel daraus und kopiert alle Teile, Stile und Blocks in die eigenen Themes. Ist der Schlüssel vergeben, ersetzt Du jenes Theme oder gibst einen anderen Namen. Das Arbeits-Theme bleibt, wie es ist. **Als Datei herunterladen** packt das Arbeits-Theme als `<key>-<version>.tar.gz`; derselbe gepackte Ordner kommt, Byte für Byte, aus denselben Dateien. Speichere zuerst den Entwurf: die Kopie und die Datei werden aus dem gespeicherten Theme gemacht.

### Der Blockpool

Im Blockpool, den **Aus Pool importieren** öffnet, pflegst Du auch eigene Blocks für andere Websites. Dein eigener Pool ist `private/data/theme-lab/pool/<block>/`, ein Ordner je Block, in der Form von `blocks/<block>/` eines Themes; weitere Blocks liefert das Feature in `features/ThemeLab/pool/` mit. Steht ein Schlüssel in beiden, gewinnt Deiner: seine Gruppe sagt **Eigener**, und die Tabelle nennt die Quelle jeder Form, **Eigener** oder **Mitgeliefert**. Ein Block des Pools ist eine Vorlage mit ihren Dateien und kann Stile mitbringen, in der Form, die ein Theme hat, mit ihren Werten: `parts/<gruppe>/part.json` (der Vertrag, die Stile und die Zusätze, nicht mehr) und `parts/<gruppe>/looks/<komponente>.<stil>.css`. Der Kernel prüft die Stile wie die eines Themes; ein Block, dessen Stile er ablehnt, zeigt den Grund, hat keinen Button und lässt sich nicht herunterladen. Die Kachel zeigt den Block mit seinen Stilen, die das Arbeits-Theme nicht hat. Importierst Du einen Block aus dem Pool, bietet ein Schritt im Fenster jeden Stil an, den er mitbringt: die Stile, die seine Vorlagen verwenden, sind angehakt, ein Stil, den das Arbeits-Theme schon hat, wird angezeigt und bleibt, wie er ist. Die Zusätze, die seine Vorlagen aufrufen, kommen mit dem Import ohne Schritt im Fenster ins Arbeits-Theme, und ein Zusatz, den das Arbeits-Theme schon hat, bleibt, wie er ist. Die Form `side-rail` des Kopfbereichs, der Block `header-rail`, braucht Platz neben der Seite; setze dies in das CSS des Projekts (`private/assets/style.css`, der Reiter **Eigenes CSS** von Design); das CSS des Themes lehnt es ab, weil es die Seite über ihre ID nennt: `@media (min-width: 1024px) { #nino-main, .footer-wrap { margin-inline-start: clamp( 15rem, 20vw, 19rem ); } }`.

**Aus Pool importieren** in der Leiste, vor **Speichern**, öffnet den Blockpool als Fenster über die ganze Werkbank, überschrieben mit **Blocks importieren**; das Fenster hat keine eigene Adresse, und Escape, die Schaltfläche **Schließen** und die Zurück-Schaltfläche des Browsers schließen es. Es listet die Blocks aller Quellen in einer Ansicht: den Pool des Projekts, die Blocks jedes installierten Features - aus seinem Ordner `blocks/` gelesen, ob das Feature ein- oder ausgeschaltet ist, und an seiner Gruppe mit dem Feature genannt - und jedes Theme, aus dem Du importieren kannst. Es wird für eine Art von Aufruf geöffnet und listet nur die Blocks dieser Art: aus **Blocks** die Blocks der Seiten, aus der Liste eines Ortes in **Kopf & Fuß** die Kopfbereiche (**Kopfbereiche importieren**) oder die Fußbereiche (**Fußbereiche importieren**). Was Du darin gewählt hast - die Ansicht, die Quelle, die Kategorie, die zwei Schalter und die Suche -, bleibt für jede Art von Aufruf erhalten. Auf einer Theme-Website bietet der Dialog **Block einfügen** des Seitenbaus nur die Blocks des Projekts und des Arbeits-Themes an; die Blocks der Features, auch die der Basis, importierst Du zuerst hier, und ein Hinweis im Dialog sagt das. Eine Seite, die einen solchen Block schon hat, behält ihn. Die Anwendungen `website` und `blog` schalten das Theme-Lab nicht ein, ihr Dialog bleibt daher vollständig.

Ein Feature bringt sein Angebot in `blocks/` mit. Ein Block liegt bei dem Feature, dessen Komponente sein Kern ist, das Eine, das er zeigt: der Slider hält die Blocks der Slides, der Newsletter die Blocks seiner Anmeldung. Braucht eine Form des Blocks daneben die Komponente eines weiteren Features, nennt `block.json` dieses Feature in `requires`, und die Form, die sie aufruft, ruht, wo das Feature fehlt. Ein Block, dessen Kern die Basis ist, bleibt im Pool des Labs, in `features/ThemeLab/pool/`, und nennt in `requires` jedes Feature, das seine Formen aufrufen, außer `basis`. `requires` nennt nie das Feature, das den Block hält, und nie `basis`. Das Fenster listet beide, die Blocks des Pools und die Blocks der Features, jeweils mit ihrem Feature, und eine Website ohne Theme bietet die Blocks der Features in **Block einfügen** an, mit dem Standardstil des Kernels für einen Stil, den sie nicht mitbringen.

Das Fenster hat eine Ebene. In den Kacheln ist jeder Block eine Gruppe: ihr Kopf trägt den Namen, die Zahl der Formen, wenn es mehr als eine ist (wie viele von wie vielen, wenn die Schalter welche weglassen), **Alle auswählen**, wenn sich zwei oder mehr seiner Formen importieren lassen, **Duplizieren** und bei einem eigenen Block **Löschen**; darunter steht die Beschreibung aus `block.json` in der Sprache der Werkbank, gekürzt auf eine Zeile, wenn die Gruppe mehr als eine Spalte spannt, sonst auf zwei, ganz als Tooltip; dann eine Live-Kachel je Form, die Form auf einer Seite der Website im Stylesheet des Arbeits-Themes, nur mit dem Namen der Form überschrieben (die Kachel eines Blocks mit einer Form hat keinen Titel); und unter den Kacheln klein seine Merkmale: das Feature oder das Theme, aus dem er kommt, **Eigener** für einen eigenen Block, **Loop** an einer Form, die über Elemente läuft. Eine Gruppe spannt so viele Spalten, wie sie Formen hat, höchstens die drei oder vier der Ansicht, in einem schmalen Fenster eine. Die Tabelle hat eine Zeile je Form (ihr Kästchen, ihr Name, ihre Kategorie, ihre Quelle und ihr Schlüssel, denn derselbe Schlüssel kann in mehreren Quellen vorkommen). Die Blocks stehen in der Folge einer Seite, nach Kategorie, dann `rank`, dann Schlüssel (die Köpfe und die Füße nach `rank`), und die Formen eines Blocks stehen beisammen, `block.tpl` - die **Grundform** - zuerst und danach die Varianten. In den Kacheln der Blocks der Seiten steht über den Gruppen jeder Kategorie eine Überschrift, die ihre Blocks und Formen zählt; passt eine Gruppe nicht mehr in die Reihe, die ihre Kategorie offen lässt, rückt die nächste nach, die passt, und so steht eine Gruppe nie unter der Überschrift einer anderen Kategorie. Ist in der Tabelle eine Sortierung gewählt, haben die Kacheln keine Überschriften. Die Kacheln öffnen mit 96 Gruppen je Seite, das fasst jeden Block der Seiten. Neben den Kacheln listet eine Leiste die Kategorien, **Alle** zuerst, jede mit der Zahl ihrer Formen, eine davon gedrückt - eine Kategorie ohne übrige Form ist gesperrt -, und unter **Filter** die Schalter **Kompatibel** und **mit Loop**; Leiste und Suche bleiben beim Rollen in Sicht, und in einem schmalen Fenster ist die Leiste eine Zeile über der Liste. Die Köpfe, die Füße und das Fenster eines Blocks haben keine Kategorien, nur die zwei Schalter. Über der Liste stehen die Suche, die Wahl der Quelle und der Schalter der Ansicht (drei oder vier Kacheln je Zeile oder die Tabelle); die Anzahlen zählen Formen, so wie die Quelle und die Schalter sie übrig lassen. **Kompatibel** lässt die Formen übrig, die sich importieren lassen, **mit Loop** die, die über Elemente laufen; beide sind aus, wenn das Fenster sich öffnet. Eine Form, die der Kernel nicht liest, sagt in ihrem Bild, warum, und eine Form, die ein ausgeschaltetes Feature braucht, ist grau, sobald die Liste gelesen ist, und sagt, welches Feature sie braucht; beide lassen sich nicht importieren. Ein Block eines ausgeschalteten Features wird trotzdem aufgelistet: Grau ist nur eine Form, die eine Komponente dieses Features aufruft. Eine Form, die `block.json` aus der Auswahl einer Seite ausblendet, wird trotzdem aufgelistet, mit dem Kennzeichen **Ausgeblendet**. Jede Form hat ein Kästchen zum Ankreuzen, und ein Klick auf ihr Bild kreuzt sie ebenfalls an. Die Knopfreihe des Fensters trägt links **Schließen** und rechts **Auswahl aufheben**, **Stand herunterladen** und **Importieren**, das in seinem Namen sagt, wie viele Formen angekreuzt sind, und gesperrt ist, solange keine angekreuzt ist; **Auswahl aufheben** gibt die Auswahl auf, und **Importieren** bringt die angekreuzten Formen in das Arbeits-Theme und keine anderen. Die Auswahl bleibt, wenn sich die Suche, die Kategorie, die Quelle, die Seite oder die Ansicht ändert, und die Zahl enthält auch die Formen, die die Suche oder eine Auswahl verbirgt. Lehnt der Server eine Anfrage ab, hält der Import dort an: Die Formen, die fehlgeschlagen sind, und die danach bleiben angekreuzt. Duplizieren und Löschen gelten für den ganzen Block, darum stehen ihre Schaltflächen im Kopf seiner Gruppe. **Aus Pool importieren** in der Leiste der Formen eines Blocks öffnet das Fenster für die Formen der Blocks dieses Schlüssels aus allen Quellen, und **Alle auswählen** jeder Gruppe kreuzt jede ihrer Formen an, die sich importieren lässt.

Hat das Arbeits-Theme keinen Block dieses Schlüssels, kommt der Block als neuer Block mit `block.tpl` und den angekreuzten Formen, mit den Texten und Bildplätzen, die diese Formen lesen. Hat es einen, kommen die Formen als Varianten dazu und es entsteht keine Kopie des Blocks; die Texte und Bildplätze, die die neuen Formen lesen und dem Block fehlen, werden ergänzt, die vorhandenen bleiben. Eine Form, deren Schlüssel der Block schon hat, kommt unter dem nächsten freien Schlüssel (`lite` als `lite-2`, mit der Bezeichnung „Lite 2“ in jeder Sprache), und ebenso `block.tpl` der Quelle, das ein Block nur einmal hat: Es kommt als Variante mit der Bezeichnung seiner Grundform und einer Zahl, wo diese Bezeichnung vergeben ist. Ein Block hat höchstens acht Varianten; Formen, die mehr daraus machen würden, werden mit einem Satz abgelehnt, und nichts wird geschrieben. Das Fenster bleibt offen: Eine importierte Form sagt auf ihrer Kachel **Importiert**, und Du kannst die nächste importieren; das Lab liest das Arbeits-Theme neu, wenn Du das Fenster schließt, und der Fokus liegt wieder auf **Aus Pool importieren**.

- **In den Blockpool kopieren** liegt im Menü einer Zeile der Liste Blocks und der Liste eines Ortes und in der Ansicht eines Blocks. Es kopiert den Block, wie er im gespeicherten Theme steht - speichere oder verwirf einen Entwurf zuerst. Hält der Pool den Schlüssel schon, nennt ein Dialog den Block, der ersetzt wird - Deinen eigenen, der dann endgültig weg ist, oder einen gelieferten, den Deine Kopie überdeckt und der wieder erscheint, wenn Du die Kopie löschst -, und fragt, bevor er etwas ersetzt. Die Stile des Blocks werden gemeldet und nicht kopiert: Nennt der Block Stile, die keine Komponente des Themes hat, sagt der Dialog das und dass der Block ohne sie im Standardstil erscheint; Du kannst ihn trotzdem kopieren.
- **Duplizieren** steht im Kopf jeder Gruppe, gleich aus welcher Quelle und was ihre Kacheln zeigen, und es nimmt die Stile des Blocks mit; ein Block, den der Kernel nicht liest, wird mit seinem Grund abgelehnt, und nichts wird geschrieben. Die Kopie kommt unter dem ersten freien Schlüssel (`-2`, `-3`, ...) in Deinen eigenen Pool, mit dem Namen aus dem Dialog, einer eigenen Wurzel-`id` und einer `source`, die sagt, woher sie kommt.
- **Löschen** steht nur im Kopf der Gruppen Deines eigenen Pools; ein gelieferter Block lässt sich nicht löschen. Es gibt keine Sicherung. Hat ein gelieferter Block den Schlüssel, ist er wieder der Block des Pools.
- Dein eigener Pool fasst höchstens 200 Blocks, in den Grenzen eines Themes (1000 Dateien, 16 MiB); mehr wird mit einem Satz abgelehnt. Jeder Block, der geschrieben wird, besteht die Prüfung des Kernels (`\Nino\Blocks::validate()`).
- **Stand herunterladen** (im Fenster) packt den ganzen Pool - die gelieferten Blocks und Deine, Deine gewinnen - in `theme-lab-pool-<version>-<datum>.tar.gz`, jeden Block geprüft, in den Grenzen eines Themes. Ein Block, der eine Komponente eines ausgeschalteten Features aufruft, wird auch dann gepackt, wenn der Kernel ihn ohne das Feature nicht lesen kann; jeder andere Block, den der Kernel ablehnt oder nicht lesen kann, hält die Datei mit einem Satz an, der ihn nennt. Die Datei enthält auch den Stilpool unter `pool-looks/`, die gelieferten Einträge und Deine, Deine gewinnen. Die Datei ersetzt beide Ordner, `features/ThemeLab/pool/` und `features/ThemeLab/pool-looks/`, im Repository des Katalogs: lösche beide, bevor Du sie in `features/` entpackst, und nie `features/ThemeLab/` als Ganzes; die Version hebt dort David, nicht das Lab.

Der eigene Pool sind Daten des Features (`'data' => [ '/data/theme-lab' ]`): eine Sicherung der Website enthält ihn, und eine Wiederherstellung bringt genau den Stand der Sicherung zurück, ob das Lab an ist oder aus. Ein Ordner mit einem Punkt vor dem Namen ist der Rest eines abgebrochenen Schreibens; das nächste Schreiben entfernt ihn.

### Der Stilpool

Der Stilpool hält Stile von Komponenten und Stile der Seite, einen Eintrag je Stil, als Ausgangsbasis für eine Website: Ein Knopf, ein Formular oder eine Spalte einer Sektion lässt sich in fertiger Form ins Arbeits-Theme importieren und dort ändern. **Aus Pool importieren** in der Leiste des Bereichs **Stile**, vor **Speichern**, öffnet ihn als Fenster über die ganze Werkstatt mit dem Titel **Stile importieren**; in der Liste der Stile einer Gruppe ist es dasselbe Fenster mit der Gruppe vorgewählt. Das Fenster listet die Einträge als Live-Kacheln - die Komponente in diesem Stil, vom Arbeits-Theme angezeigt, ohne die Skripte der Website - mit einer Auswahl der **Komponente** - alle Stile, dann **Seite** für die Stile der Seite, dann die Komponenten -, einer Auswahl der **Richtung**, die zusammen mit ihr die Liste eingrenzt, und einer Suche; die Tabelle hat auch eine Spalte **Richtung**. Eine Kachel nennt Komponente und Stil; die Kachel eines Stils der Seite zeigt die Demo der Abschnitte auf einer Seite in diesem Stil. Sie sagt **Eigener** oder **Mitgeliefert**. **Importieren** an einer Kachel kopiert den Stil mit seinen Werten als einen weiteren Stil seiner Komponente ins Arbeits-Theme, mit einer `source`, die den Stilpool nennt. Der Stil steht dann als Zeile in der Liste der Stile seiner Gruppe, wo Du ihn im Editor öffnest und zum Standardstil machst; das Fenster bleibt offen, die Kachel sagt **Importiert**, und das Lab liest das Arbeits-Theme neu, wenn Du es schließt. Hat das Arbeits-Theme den Stil schon, wird vor dem Ersetzen gefragt; eine Komponente, die schon so viele Stile hat, wie ein Teil haben darf, nimmt keinen mehr und sagt es. Die Stile des Schemas einer Komponente - `regular`, bei einem Formular `filled` und `line`, bei einer Spalte `card`, bei einem Abschnitt `window` - stehen nicht im Pool, und der Pool ersetzt keinen davon.

Ein Eintrag ist ein Ordner `<komponente>-<stil>/` mit einem Teil in der Form, die ein Theme hat, und einem Stil darin: `parts/<gruppe>/part.json` - der `contract` der Gruppe und `looks` mit einem Stil einer Komponente, einem Label je Sprache, dem `ground`, wo der Stil eine Fläche färbt, und den `tokens`, wo er Werte sagt - und, wo der Stil CSS hat, `parts/<gruppe>/looks/<komponente>.<stil>.css`, keine weitere Datei. Der `ground` und die `tokens` des Stils stehen in der `part.json`, und der Eintrag nimmt sie überallhin mit. Ein Stil der Seite ist ein Eintrag `page-<stil>/` mit seinem Teil in `parts/page/`; sein `ground` kann alles sein, was er sagt, und er hat eine CSS-Datei nur, wo der Stil CSS hat. Der Pool des Projekts ist `private/data/theme-lab/pool-looks/<eintrag>/`, und das Feature liefert Einträge in `features/ThemeLab/pool-looks/` mit; steht ein Schlüssel in beiden, gewinnt Deiner. Der Ordner heißt nie direkt im Feature `parts/` oder `looks/`, die der Kernel als Teil und Stile des Features läse. Der Kernel prüft das CSS wie die Stile eines Themes, und der Pool hält einen Eintrag an das, was der Kernel offen lässt: ein Stil, kein `standard`, ein Wort, das weder `regular` ist noch eines des Schemas. Ein Eintrag, der durchfällt, hat keine Kachel und keinen Button und zeigt den Grund; ein Eintrag einer Komponente, deren Feature ausgeschaltet ist, sagt das.

Der Pool hält auch Zusätze (siehe [Zusätze](#zusätze)). Ein Zusatz ist ein Eintrag `mod-<komponente>-<wort>/` mit seinem `contract` und seinen `tokens` unter `mods` in `parts/<gruppe>/part.json` und keiner weiteren Datei. Das Fenster listet die Zusätze unter der Überschrift **Zusätze**, nach Komponente und ohne Kachel. **Importieren** holt einen ins Arbeits-Theme; hat das Theme ihn mit anderen Werten, fragt der Dialog **Zusatz importieren** zuerst. Ein Wort, das das Arbeits-Theme als Stil hat, lässt sich nicht als Zusatz derselben Komponente importieren und umgekehrt, und der Eintrag sagt das. Ein Zusatz lässt sich nicht duplizieren, weil sein Wort vorgegeben ist; einer aus Deinem eigenen Pool hat **Löschen**.

- **In den Stilpool kopieren** liegt im Menü **Weitere Aktionen** eines eigenen Stils in der Liste der Stile einer Gruppe oder der Seite, nicht an den Stilen des Schemas und nicht am Grundstil. Es kopiert den Stil, wie er im gespeicherten Theme steht - speichere einen Entwurf zuerst - unter dem Schlüssel `<komponente>-<stil>`; hält der Pool den Schlüssel, fragt ein Dialog, bevor er Deinen Eintrag ersetzt oder einen gelieferten überdeckt.
- **Duplizieren** an einer Kachel kopiert einen Eintrag unter einem freien Schlüssel in Deinen eigenen Pool, mit dem Wort und den Labels, die Du eingibst. **Stil löschen** gibt es nur auf den Kacheln Deines eigenen Pools; ein gelieferter Stil lässt sich nicht löschen, und hat er den Schlüssel eines gelöschten, ist er wieder der Eintrag des Pools. Der eigene Stilpool hat keine Sicherung außer der der Website; es sind Daten des Features, wie der Blockpool.
- **Stand herunterladen** packt den Stilpool mit dem Blockpool in eine Datei, wie beim Blockpool oben beschrieben.

Das Feature liefert Stile als Muster mit, als Einträge in dieser Form, und das Arbeits-Theme nimmt sie wie eigene Stile. Was ein Token sagen kann - eine Rundung, die Groß- und Kleinschreibung, den Innenabstand an den Seiten -, sagt ein Eintrag als Wert dieses Tokens in `tokens`; sein CSS behält den Rest, etwa Laufweite und Stärke der Schrift, den Rahmen, den Schatten und die Farben, und ein Stil, dessen Werte alles sagen, hat keine CSS-Datei. Ein Stil, den Du zu den gelieferten hinzufügst, folgt der Regel, der die gelieferten folgen: Er verwendet nur die Tokens seiner eigenen Komponente und die Tokens von Marke und Seite (`--brand-...`, `--page-...`), ohne eigene Farbe und ohne eigenes Maß, und sagt in `tokens`, was ein Token seiner Komponente sagt, und er trifft nur Klassen seiner eigenen Komponente, damit er Marke, Modus und Tokens jedes Themes folgt. Ein Stil, der eine Fläche färbt, nennt seinen Grund in der `part.json`, etwa `"ground": "tint"`, und der Kernel setzt die Klasse dieses Grundes an eine Spalte, die keinen nennt. Die Suite `theme-lab-lookpool-delivered-smoke.php` hält jeden gelieferten Eintrag an die Prüfung des Pools und an diese Regel und die Werte jedes Eintrags an den Prüfer und den Aufbau ohne weggelassenen Wert; sie importiert die Einträge in Runden, so viele Stile einer Komponente, wie ein Arbeits-Theme auf einmal aufnimmt.

## Eine Website mit einem Theme beginnen

*Eine neue Website.* Wähle im Einrichtungsassistenten die Anwendung `website` (der Katalog muss erreichbar sein). Ihre Installationseinheit legt Startseite, Kontaktseite und 404-Seite in die Komponenten von Basis und macht das Theme Nino zum Arbeits-Theme, weil das Projekt noch keine Seite hat; die erste Anfrage baut Kopf- und Fußbereich aus den Blocks dieses Themes. Die Anwendung listet `theme-catalogue` und nicht `theme-lab`; schalte das Feature `theme-lab` im Panel Features an, um am Theme zu arbeiten.

*Eine Website, die es gibt.* Das Panel **Theme** sagt **Diese Website verwendet noch kein Theme.** und bietet **Diese Website umstellen** an. Der Dialog **Website umstellen** sagt, was er tut: er legt zuerst ein Backup des ganzen Projekts an (wo es sich nicht anlegen lässt, ändert sich nichts), legt eine Kopie der Vorlagen, die er ersetzt (Startseite, Kontaktseite und 404-Seite, je dort, wo die Website eine hat), und von `style.css` in `private/data/theme/before/` ab, setzt die Vorlagen von Theme an ihre Stelle, beginnt `style.css` leer und macht Nino zum Arbeits-Theme. Deine Worte und Bilder und jede andere Seite bleiben. Es geschieht einmal; das Backup ist der Weg zurück. **Währenddessen Wartungsmodus einschalten** ist standardmäßig angehakt.

## Theme-Katalog: hochladen, aktivieren, herunterladen

Das Panel **Theme-Katalog** listet die Themes als Karten, jede mit ihrer Herkunft - **Ausgeliefert**, **Katalog** oder **Eigene Themes** - und **Aktiv** am Arbeits-Theme.

- **Theme hochladen** nimmt eine Theme-Datei (`.tar.gz`). Der Dialog **Theme übernehmen** zeigt, was darin ist - Name, Schlüssel, Version, Lizenz, die Zahlen der Dateien, Teile, Stile und Blocks -, bevor etwas behalten wird. Steht der Schlüssel unter den eigenen Themes, wähle **Ersetzen** oder **Beide behalten**; gehört der Schlüssel zu einem ausgelieferten oder installierten Theme, wird die Datei unter einem anderen Schlüssel behalten. Eine Datei, die kein Theme ist, wird mit der Datei und dem Code des Prüfers abgelehnt.
- **Aus dem Katalog** liest die Themes, die der Katalog anbietet, und **Installieren** legt eines in `private/packages/themes/` ab; es fragt nach dem Recht, Features zu verwalten, denn die Features, die das Theme braucht, werden mit ihm angeschaltet.
- **Aktivieren** öffnet **Theme aktivieren**: die Dateien des Themes ersetzen die des Arbeits-Themes, Farben, Schriften und Größen des Projekts bleiben, und vorher wird eine Sicherung angelegt. Die Antwort listet die Blocks und Stile, die Seiten benutzen und die dem neuen Theme fehlen (die Seiten behalten sie und zeigen den Standardstil an), und die Teile, die inaktiv sind, weil ein Feature fehlt.
- **Herunterladen** packt eines der eigenen Themes; **Löschen** entfernt es (nie das Arbeits-Theme).

## Sicherungen

Vor Änderungen, die sich nicht einfach zurücknehmen lassen, legt das Feature eine *Sicherung* an: das Arbeits-Theme und die Farben, Schriften und Größen des Projekts. Solche Änderungen sind: ein Theme aktivieren, eine Sicherung wiederherstellen, einen Teil aus einem anderen Theme importieren, einen Teil löschen und einen Stil, einen Block oder eine Variante löschen, die Seiten verwenden; die Umstellung ist ebenfalls eine. Ein Token, das CSS oder die Angaben zu ändern, legt keine Sicherung an. Das Panel **Theme** listet die **Sicherungen**; die neuesten davon werden behalten, so viele, wie die Zeile *Sicherungen, die bleiben* der Grenzen oben sagt. **Wiederherstellen** stellt eine Sicherung wieder her, nachdem das aktuelle Theme gesichert ist, im Dialog **Sicherung wiederherstellen**; das Kästchen **Auch Farben, Schriften und Größen wiederherstellen** ist nicht angehakt, Farben, Schriften und Größen des Projekts bleiben also, wie sie sind. **Als eigenes Theme speichern** behält das Theme einer Sicherung dauerhaft.

## Wenn der Prüfer ein Theme ablehnt

Ein Prüfer, `\Nino\Packages::check()`, hält ein Theme jedes Mal, wenn es gelesen wird, an seine Form: beim Bau des Katalogs (`bin/catalogue.php`, `bin/build.php`), beim Hochladen und beim Aktivieren und für einen Ordner des Arbeits-Themes von Hand. Er antwortet mit einem Code und dem Pfad der Datei; seine Sätze sind englisch, und ein Pfad steht vor dem Satz. Der Dialog des Hochladens nennt die Datei und den Code, `bin/catalogue.php` druckt `theme/<key>` und den Pfad vor den Satz, und das Panel Theme zeigt den Satz für einen Ordner, der kein Theme ist. Die häufigsten:

<!-- table: refusals -->
| Code | Der Prüfer sagt |
| --- | --- |
| `missing` | `the theme has no theme.json` |
| `not-allowed` | `notes.txt: the file is no file of a theme` |
| `file-version` | `theme.json: "version" is major.minor.patch` |
| `part-key` | `parts/section/part.json: "ground" is no key of a part - there are contract, tokens, looks, standard, source, mods` |
| `part-token` | `parts/section/part.json: the token "section-wrap.space" is no token named <component>.<name> with a value that is a share, a length, a number, a time or a word` |
| `looks` | `parts/section/part.json: looks of "section-wrap": a component of the group, with a map of at most 8 looks, each a slug with { label, ground - a word of the attribute ground of the component, but none -, directions - one to three different words of the directions in their order, and where it was taken from a theme, source }` |
| `look-token` | `parts/section/part.json: the tokens of the look "frame" of "section-wrap": a map of <component>.<name> of that component to a value that is a share, a length, a number, a time or a word, and none for the look regular` |
| `look-file` | `parts/section/looks/section-wrap.ghost.css: the file is the css of a look that the part.json of the part does not declare under "looks"; the part of the page has the files page.<look>.css, one for a look of looks.page` |
| `page-css` | `parts/page/part.css: the page has no stylesheet: its part is part.json alone` |
| `css` | `parts/section/looks/section-wrap.band.css: the css of the part breaks the rules of a part: uses !important` |
| `theme-css` | `theme.css: the css of the theme breaks the rules of a theme's css: meets more than classes - an element, an id, the universal selector, an attribute selector or a class that is not written like the ones of the components: p (line 2)` |
| `block` | `blocks/stone-intro: the block is refused: block.json, "name": it has the languages of the texts - en_US - and no other` |
| `group-feature` | `parts/section/part.json: the contract names "design", the group is the feature "basis"'s` |

Jede Zeile ist das Beispiel-Theme mit einer Änderung: eine `notes.txt` daneben, `"version": "1.0"`, ein Schlüssel `"ground"` oben im Teil, `calc( 1px )` als Wert von `section-wrap.space`, ein Grund `pink`, ein Token einer anderen Komponente in einem Stil (`button.radius` im Stil `frame`), eine Stildatei für einen Stil, den niemand erklärt hat, ein `parts/page/part.css`, `!important` in einem Stil, eine `p`-Regel in `theme.css`, entferntes `blocks/stone-intro/text/de_DE.json`, der Vertrag `design@^1.0` im Teil Section und kein `theme.json`.

Die CSS-Regeln des Theme-Labs werden in der Sprache der Werkbank beantwortet, im Feld des CSS. Ein Teil und ein Stil halten sich an die Klassen ihrer eigenen Komponenten und die Tokens ihrer eigenen Gruppe; `theme.css` hält sich an Klassen (es darf eine Klasse nennen, die keine Komponente dieser Website hat). Keines darf `!important`, `url()`, `@import` oder `@layer` benutzen oder ein Token der Seite oder der Marke setzen; `theme.css` darf auch `@font-face` nicht benutzen.

## Die Gruppe eines Features themebar machen

Ein Theme kann die Komponenten eines Features gestalten, wenn das Feature eine Gruppe mitbringt. Das Feature `hello` ist das ganze Beispiel:

- eine Komponente nennt ihre Gruppe: [`components/hello/component.php`](../features/Hello/components/hello/component.php) hat `'group' => 'hello'`;
- [`groups/hello/group.php`](../features/Hello/groups/hello/group.php) gibt die Bezeichnung der Gruppe und ihre Tokens, jedes mit einer Art und einer Bezeichnung in beiden Sprachen;
- [`groups/hello/part/part.css`](../features/Hello/groups/hello/part/part.css) ist der Standardteil: die Standardwerte der Tokens in der ersten `:root`-Regel, dann Regeln für die Klassen der eigenen Komponenten, die die Tokens der Marke und der Seite lesen;
- [`blocks/hello-greeting/`](../features/Hello/blocks/hello-greeting/block.json) bringt einen Block aus den Komponenten von Basis und eigenen;
- [`groups/hello/demo.tpl`](../features/Hello/groups/hello/demo.tpl) ist das Stück einer Seite, das das Theme-Lab zeichnet, um zu zeigen, was die Tokens tun.

Ein Theme fügt dann `parts/hello/part.json` hinzu, mit dem Vertrag `hello@^2.0`, den Werten von `hello.space`, Stilen und einem Standardstil. Ein Teil für eine Gruppe, die das Projekt nicht hat, steht im Panel Theme unter **Teile ohne Gruppe in diesem Projekt** und tut nichts.

## In den Katalog

Ein Theme kommt als Ordner `theme/<key>/` des Repositorys mit `preview.webp` in den Katalog. `php bin/catalogue.php <Pfad zu einem Nino-Checkout>` liest es mit dem Prüfer oben und druckt den Eintrag, den es listen würde: die Features, die es verlangt (`theme`, das Feature jeder Gruppe seiner Teile, die Features, die seine Blocks aufrufen), und seine Teile und Blocks; `bin/build.php` baut das Archiv. Was der Katalog listet, veröffentlicht sein Besitzer.
