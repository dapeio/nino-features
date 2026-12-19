# Writing a theme

**Language:** English · [Deutsch](themes.de.md)

This guide is for whoever builds a theme - the developer of a website, a designer who works in the workbench - and for the author of a feature whose components a theme is to style. It shows a whole theme as a folder, says what each file of it does, and walks the ways a theme is made, saved, moved to another website and put to work. A word of the workbench is written in bold, as the panel shows it in English; the German guide, [Deutsch](themes.de.md), quotes the German words.

## What a theme is

A theme is a folder of plain files and holds no code. It tells a website how its components look:

- the values of *tokens*, the named settings a group of components offers (the space above and below a section, the radius of a corner);
- *looks*, named styles of a component or of the page, each a class with the CSS that draws it, and the *standard look* a component or the page takes where a page names none;
- CSS of its own, in `theme.css` and in the CSS of a part;
- *blocks*, pieces of a page that a person puts in with the page builder, each with *variants*, the forms it comes in;
- a proposal for the brand: two colours, a tone, a mode and four fonts.

A theme does not hold the words and the pictures of a page, and it does not own the brand. The colours, fonts and sizes of a website belong to the project (the feature `design` sets them); a theme only proposes colours and fonts, and the proposal applies where the project has set nothing of its own.

Every theme has one form, and so a folder moves between these places without a change:

<!-- table: places -->
| Place | Where | What it is |
| --- | --- | --- |
| Working theme | `private/data/theme/current/` | the theme the website shows; the Theme lab writes it, and so can you by hand or with Git |
| Your themes | `private/data/theme/own/<key>/` | themes that were saved or uploaded |
| Theme backups | `private/data/theme/states/` | the working theme and the project's colours, fonts and sizes as they were before a change that is hard to undo |
| Catalogue | `private/packages/themes/<key>/` | themes installed from the catalogue; nobody changes them |
| Shipped | `features/Theme/install/data/theme/start/` | the theme Nino, delivered with the feature `theme` |
| Theme file | `<key>-<version>.tar.gz` | the folder, packed |

A website is a *theme website* where `private/data/theme/current/theme.json` exists. Where it does not, the feature `theme` changes nothing on the site.

### The stages

A project chooses how far it goes from the editor to the workbench. A theme works at stage d.

| Stage | Features | The look of the site is made |
| --- | --- | --- |
| a | none besides `design` | in your editor: CSS and structure by hand; Design sets brand and sizes |
| b | `basis`, `design` | like a, with the components of Basis and their standard parts |
| c | `basis`, `builder`, `design` | structure in the page builder, CSS in your editor; blocks of the project live in `private/blocks/` |
| d | `basis`, `design`, `theme`, with `theme-catalogue` and `theme-lab` (which asks for `builder`) | in the workbench: tokens, looks, blocks, brand proposal |

Each feature asks for the features below it, and for nothing else:

<!-- table: requires -->
| Feature | Requires |
| --- | --- |
| `basis` | - |
| `design` | - |
| `builder` | `basis` |
| `theme` | `basis`, `design` |
| `theme-catalogue` | `theme` |
| `theme-lab` | `basis`, `builder`, `design`, `theme` |

Theme catalogue and Theme lab can be switched off once a website is handed over: the theme and the brand stay, and the website runs as before.

## The example theme

The theme Sandstone is a whole, small theme: a proposal for the brand, values for the tokens of the page and of the section group, two looks of a section, one of them on a ground and the standard look, a rule in `theme.css`, and a block with a variant. Its folder:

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

`preview.webp` is a picture and not shown here; the Theme lab makes it from a screenshot (see [Details, image, version](#details-image-version)). Every other file is below, and each block names the file it is: write each one to the path in its marker and the folder is a theme the checker of the kernel takes.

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

`key` is the name of the folder and of the theme everywhere; `version` is `major.minor.patch`, with a word behind a hyphen if you like (`1.2.0-beta`); `name` and `description` are a text or a map of languages to texts, with no `<`, `>` or `[[`; `license` is a short word (`MIT`); `brand` is the proposal for the brand (see [Tokens](#tokens)); `source` (not used here) says where a theme was taken from.

<!-- file: parts/page/part.json -->
```json
{ "contract": "kernel@^2.0", "tokens": { "radius": "150%", "space-spread": "1.25", "motion": "0.3s" } }
```

The part of the page holds the contract `kernel@<constraint>` and the values of the tokens of the page, named without `--page-`. It has no `part.css`; it may have looks of the page (see "Looks of the page" below).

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

The part of a group of components has a `contract` (the feature that owns the group and the versions of it the part is written for), `tokens` (`<component>.<name>` and a value), `looks` and `standard`. The looks `band` and `frame` belong to the component `section-wrap`; `band` stands on the ground `tint`, `frame` on none and says a value of its own for the space of the section, `section-wrap.space` (see "Looks, grounds and the standard look" below). `standard` makes `band` the look of every section that names no look.

<!-- file: parts/section/looks/section-wrap.band.css -->
```css
.section-wrap--look-band { border-block: calc( var(--page-line) * 2 ) solid var(--brand-accent); }
```

<!-- file: parts/section/looks/section-wrap.frame.css -->
```css
.section-wrap--look-frame { border: var(--page-line) solid var(--brand-line); border-radius: var(--page-radius); }
```

The CSS of a look is one file, `parts/<group>/looks/<component>.<look>.css`, so that a look can be copied by itself. The ground of `band` paints the surface and the writing; its CSS only adds the border. `frame` has a file for its border and a value for the space; a look that says nothing but values has no file.

<!-- file: theme.css -->
```css
.section-title { text-wrap: balance; }
```

`theme.css` is the CSS of the theme as a whole. It sets no token of the page or of the brand.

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

## Files and limits

A theme holds the files of these forms and no others. Any other path - a PHP file, a hidden file, a note - refuses the whole theme with that path.

| Path | What it holds |
| --- | --- |
| `theme.json` | key, version, name, description, license, brand, frames, source |
| `theme.css` | the CSS of the theme as a whole |
| `parts/page/part.json` | contract, the tokens of the page, looks of the page (each with label, ground, directions, hidden, tokens, source), standard |
| `parts/<group>/part.json` | contract, tokens, looks (each with label, ground, directions, tokens, source), standard, source, mods (each with tokens) |
| `parts/<group>/part.css` | the CSS of the part |
| `parts/<group>/looks/<component>.<look>.css` | the CSS of one look; the look is declared in `part.json`, and a look that says nothing but values has no such file |
| `parts/page/looks/page.<look>.css` | the CSS of one look of the page; the look is declared in `part.json` under `looks.page`, and a look that says nothing but values has no such file |
| `blocks/<block>/block.json`, `block.tpl` | the block and its template |
| `blocks/<block>/variants/<name>.tpl` | the template of a variant |
| `blocks/<block>/text/<xx_XX>.json` | the words of the block in one language |
| `blocks/<block>/images/<name>.<type>` | the picture of a slot, type `svg`, `webp`, `png` or `jpg` |
| `preview.webp` | the picture of the theme in the list of themes |
| `LICENSE.txt`, `README.md` | the text of the licence, a note |

A key, a group, a component, a look and a block are slugs of lower case letters, digits and hyphens that begin with a letter. The checker holds a theme to these limits and refuses what goes over them, never cuts it:

<!-- table: constants -->
| Limit | Constant | Value |
| --- | --- | --- |
| files of a theme | `Packages::LIMITS['theme']['files']` | 1000 |
| bytes of all its files | `Packages::LIMITS['theme']['bytes']` | 16777216 |
| bytes of `theme.json` and of a `part.json` | `Packages::MAX_JSON` | 32768 |
| bytes of `block.json` and of a text file of a block | `Blocks::MAX_JSON` | 16384 |
| levels of a JSON file | `Packages::DEPTH` | 8 |
| bytes of a CSS file | `Packages::MAX_CSS` | 65536 |
| bytes of `LICENSE.txt` and `README.md` | `Packages::MAX_TEXT` | 65536 |
| bytes of `preview.webp` | `Packages::MAX_PREVIEW` | 262144 |
| pixels on a side of a picture | `Blocks::MAX_SIDE` | 4096 |
| parts of a theme | `Packages::MAX_PARTS` | 40 |
| looks of a component | `Packages::MAX_LOOKS` | 8 |
| characters of a name | `Components::NAME_LENGTH` | 40 |
| bytes of a template of a block | `Blocks::MAX_TEMPLATE` | 16384 |
| texts of a block | `Blocks::MAX_TEXTS` | 60 |
| picture slots of a block | `Blocks::MAX_IMAGES` | 8 |
| variants of a block | `Blocks::MAX_VARIANTS` | 8 |
| theme backups that stay | `States::KEEP` | 10 |
| bytes of a picture of a slot | `Blocks::MAX_PICTURE` | 524288 |

The keys a file may carry:

<!-- table: constants -->
| File | Constant | Keys |
| --- | --- | --- |
| `theme.json` | `Packages::THEME_KEYS` | `key`, `version`, `name`, `description`, `license`, `brand`, `frames`, `source` |
| `part.json` | `Packages::PART_KEYS` | `contract`, `tokens`, `looks`, `standard`, `source`, `mods` |
| `brand` of `theme.json` | `Brand::KEYS` | `color-1`, `color-2`, `tone`, `mode`, `font-title`, `font-text`, `font-button`, `font-mono`, `gradient-1-from`, `gradient-1-to`, `gradient-1-off`, `gradient-2-from`, `gradient-2-to`, `gradient-2-off` |
| `category` of `block.json` | `Blocks::CATEGORIES` | `intro`, `content`, `trust`, `offer`, `action`, `contact`, `header`, `footer` |

A look in `looks` carries `label`, `ground`, `directions`, `tokens` and `source`, where `directions` are one to three of the directions of the kernel, in their order; a look of the page, `looks.page.<look>`, carries `hidden` as well. A look of values alone, with no file, counts among the eight looks of its component, and the looks of the page are eight at most.

## Tokens

A group of components offers tokens: a name `<component>.<name>`, such as `section-wrap.space`, and a kind that says what a value may be. The group declares them in its `group.php`, with a default in the first `:root` rule of its standard part; the Theme lab lists every token of every group the project has. A theme sets a token in `part.json` under `tokens`, and a look sets values for the tokens of its own component (see "Looks, grounds and the standard look"). The checker holds a value to its form only; the build that writes the stylesheet judges the value against the kind of the token, and a value the token does not take is left out and named in the Theme panel.

<!-- table: constants -->
| Kind | Constant | What a theme writes |
| --- | --- | --- |
| all kinds | `Components::KINDS` | `space`, `text`, `length`, `number`, `time`, `choice`, `colour`, `font`, `gradient` |
| the roles of a colour | `Components::COLOURS` | `ink`, `ink-quiet`, `accent`, `second`, `line`, `ground` |
| the words of a font | `Components::FONTS` | `title`, `text`, `button`, `mono` |
| the grounds | `Components::GROUNDS` | `none`, `base`, `alt`, `tint`, `primary`, `dark`, `gradient-1`, `gradient-2` |

- `space`, `text`, `length` take a share of the default, `120%` (1% to 1000%), or a length with its unit: `rem`, `px`, `em`, `ch`, `vw`, `vh`, or `0`. A share behaves as the default does: a fluid default stays fluid. On a `space` or a `text` token a length in `rem`, `px`, `ch`, `vw` or `vh` grows with the sizes of the project; `em` stays as written. A `length` token that is marked signed may take a minus, `-0.02em`. Nothing else is a value: no `calc()`, no `var()`.
- `number` takes a number within the limits of the token, on its steps; `time` takes `0.3s` or `150ms`; `choice` takes one of the words the token lists.
- `colour` takes a role of the brand, written as the word alone (`accent`), never a colour; the stylesheet writes `var(--brand-accent)`. A colour token is set on every ground as well, so that it is worked out with the ink of that ground.
- `font` takes `title`, `text`, `button` or `mono`.
- `gradient` takes `none`, `gradient-1` or `gradient-2`; the stylesheet writes `none` or `var(--page-gradient-1)`, and beside it `--<token>-on`, the writing that is readable on that gradient (`initial` for `none`, so that a look or an addition that sets `none` does not keep the writing of the gradient from `:root`).

The tokens of the page belong to the kernel. The part of the page names them without `--page-`; the third column is the default:

<!-- table: page -->
| Token | Kind | Default |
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

The four `field-` tokens are how every field of the site looks - the contact form, the form, the newsletter signup, the search and the password of a protected area: `field-fill` is `ground`, `tint`, `ink` or `none` (a line under the field only), and a radius that a component sets for its own fields comes before `field-radius`. The lab shows them under **Shape and motion**.

`gradient-1` and `gradient-2` are the switches of the two gradients of the page: `initial` is on, `none` is off. A theme that sets `none` turns that gradient off on every page of the site - a ground of the gradient shows its even colour under it, and a token of the kind `gradient` that reads it draws nothing and its writing is its own. A look of the page that sets `initial` turns it on for the pages in that look. A brand with `gradient-1-off` or `gradient-2-off` set to `none` has the last word: neither the theme nor a look of the page turns that gradient on. The angle is in degrees from 0 to 360, the start and the end in per cent of the run, each a number with no unit.

`space-spread` is a number from .25 to 2 on steps of .05. Space 2 to 6 are no tokens: they follow from `space-1` and `space-spread`, in the ratios 2 · 4 · 6 · 10 · 16 to `space-1` at a multiplier of 1, so that a value for `space-2` to `space-6` in the part of the page or in a look of the page is dropped and named, and the rest of the part is built.

The Theme lab shows these with the labels of the kernel, for example **Corner radius**; the two switches it labels "Gradient 1 on this website" and "Gradient 2 on this website", with a sentence under each that the brand has the last word, and a note at the switch where the brand has switched that gradient off, which leaves the field as it is.

A feature may name tokens of the page of its own, in its `feature.php` under `page`; the theme and a look of the page write them as `<feature>-<name>`, and the lab lists them under the name of the feature. The feature Reveal names nine: `reveal-image`, `reveal-column` and `reveal-title` say how the images, the columns side by side and the titles of the sections move into view below the first screen - `none`, `fade`, `rise`, `slide` or `unfold`, the word being the name of the animation -, `reveal-pace` multiplies `motion` to the length of a movement (1 to 8) and `reveal-stagger` to the delay from one column to the next (0 to 3), and `reveal-drift` says whether the picture of a section stands still (`none`) or moves slower than the page (`drift`), and `reveal-header` says whether a header that stays at the top keeps its size (`none`) or shrinks as the page scrolls (`shrink`), and `reveal-top` says whether the page has no button to go back to the top (`none`) or shows one at the bottom right once the page is scrolled by more than a screen (`button`), and `reveal-preload` says whether the page shows itself as it loads (`none`) or stays behind a veil in the colour of its ground until it has loaded, for a second and a half at most (`veil`), and `pulse`, `sweep` and `dots` put a sign on the veil: the logo of the header pulsing in the middle, a line in the accent colour running across the top, or three dots pulsing in turn - the word is the name of the animation, so a theme with an animation of the same name replaces it. A look of the page with `"reveal-image": "none"` keeps the images of its pages still, and `motion` at `0s` stops every movement.

The brand proposal in `theme.json` names `color-1` and `color-2` as six-digit colours (`#a8542b`), `tone` as one of the tones, `mode` as one of the modes and `font-title`, `font-text`, `font-button` and `font-mono` as a font of the system or of the project; a theme without `font-mono` has the font of the system for it. For each of the two gradients it may name the start (`gradient-1-from`, `gradient-2-from`) as a colour, the end (`gradient-1-to`, `gradient-2-to`) as a colour or `transparent`, and `gradient-1-off`, `gradient-2-off` as `none` for a brand that has no such gradient; a gradient that is not named runs from colour 1 to colour 2, and gradient 2 back:

<!-- table: constants -->
| Of the brand | Constant | Words |
| --- | --- | --- |
| tones | `Palette::TONES` | `warm`, `neutral`, `cool` |
| modes | `Brand::MODES` | `auto`, `light`, `dark` |
| fonts of the system | `Brand::SYSTEM` | `system-sans`, `system-serif`, `system-mono` |

A theme never carries the three sizes of the project (the size of the page, of the text, of the spaces) and never a logo.

Design offers the section Gradients, and in it each gradient, only where it is used - where the built stylesheet of the theme has a `var()` of `--page-gradient-1` or `--page-gradient-2` or a class `--ground-gradient-<n>` outside a comment, where a block of the theme names `ground="gradient-<n>"`, where the project's own `style.css` or a template of a page does, or where the project has a value of its own for it. It offers the field Brand colour 2 only where the second colour is used - where the built stylesheet of the theme has a `var()` of `--brand-second`, `--brand-on-second`, `--brand-color-2`, `--brand-on-color-2`, `--brand-second-base` or `--brand-on-second-base` outside a comment (a token of the kind `colour` set to the role `second` writes one), where a block of the theme names `tone="secondary"`, where the project's own `style.css` reads one of them, or where the project has a value of its own for it - and where colour 1 is set and colour 2 is not, the second colour follows colour 1: a button of the tone `secondary` is drawn in the light scheme in 35 % of colour 1 mixed with the ink, unless the own `style.css` of the project sets `--brand-color-2`, which then wins.

## Looks, grounds and the standard look

A look is a word with a file, with values for tokens, or with both. `part.json` declares it under `looks`, `<component>` then `<look>`, with a `label` (a text or a map of languages), if it colours a surface a `ground`, and if it says values `tokens`; its CSS, where it has any, is `parts/<group>/looks/<component>.<look>.css`. A look that is declared and has no file is valid; its CSS may stand in `part.css`, or the look says nothing but values. A component has at most eight looks of a theme, those of values alone among them. `regular` is the look every component has and is never declared. A look of a theme is a class and its CSS, never other markup.

*The ground.* A look that colours a surface does not colour it itself: it names a `ground`, one of the options of the attribute `ground` of its component, never `none`, and the kernel draws the component on that ground. A component without the attribute `ground` cannot have a look with a ground: the checker refuses it. Where a call names no ground (or names the default of the attribute, which is the same), the kernel adds the class of the look's ground, as if a person had chosen it; where it names one, that one wins. The kernel's stylesheet sets surface and colours for every ground and works every colour token out for it, so the CSS of the look needs nothing of that: the look `band` above adds only its border. A look without a ground sets its colours in its own CSS.

*The values.* A look can say what a token of its component is where the look is shown, in place of CSS that sets a property: under the look in `part.json`, `"tokens": { "button.radius": "200%", "button.space": "1.25rem" }`. A key is `<component>.<name>` of a token of the group and starts with the component of the look: `button.radius` is good in the looks of `button`, while `form.radius` and `button-group.gap` are not, and the checker refuses the entry as `look-token`. A value has the form a value of the `tokens` of a part has (see [Tokens](#tokens)). The values hold at the elements that carry the class of the look and at what stands in them; a share (`200%`) is a share of the default of the token, never of the value the `tokens` of the part give it. The look `regular` has no class, so it has no values of its own: they are the `tokens` of the part, and the checker refuses `tokens` in an entry for `regular`. The build writes the values as a rule `.<component>--look-<look> { ... }` in front of the CSS of the look, so that the CSS of the same look can still go over them; a value the token does not take is left out and named, with the look, in the report of the theme.

A token that is worked out from another follows: `button.space-inline`, the padding at the sides, is worked out from `button.space`, and `button.size-s` and `button.size-l` from `button.size`. A look that says `button.space` has the padding at the sides with it, and a look that says `button.size` the small and the large size: the build writes those tokens into the rule of the look as well, with the text they have on `:root`, and leaves alone the ones the look says itself and the ones the theme sets to a length of its own. A colour value of a look (a token of the kind `colour`) wins at its own element over the colours of a ground, but it does not reach what stands in it on a ground of its own: that takes the colours of its ground.

*The standard look* is the look a component takes where a call names none; `standard` names one look for each component. A call that names a look the theme does not have is drawn in the standard look.

The kernel writes these classes, whatever the theme (the class of a look is the component, `--look-` and the word):

<!-- table: classes -->
| Call | Classes |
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

A look that exists writes `<component>--look-<look>`; `regular` writes none. The attributes of a component write their own classes: `<component>--<attribute>-<value>` for a choice that is not the default, `<component>--<attribute>` for a switch that is on, and a prefix `m:` or `l:` for a width of the screen. The table above is the example theme drawn in a test project.

## Additions

An addition is a word that a call names in `mod`, as in `[button look="card" mod="caps pill"]`, and that sets token values: it brings no CSS of its own. Where a look is a style of a component, an addition is one property of it that the theme gives values to - capitals, a pill-shaped corner. `part.json` declares the additions of a component under `mods`, `<component>` then `<word>`, with `tokens`, `"mods": { "button": { "caps": { "tokens": { "button.transform": "uppercase" } } } }`. The tokens are held to the rules of the tokens of a look: a key is `<component>.<name>` of a token of the group and starts with the component, and a value has the form a value of the `tokens` of a part has (see [Tokens](#tokens)). An addition has no label, no file, no `ground`, no `directions` and no `standard`.

The word is one of the kernel's, which stand in axes: density (`dense`, `airy`, `slim`, `tall`), size (`small`, `large`, `display`, `lead`), corner (`square`, `round`, `pill`, `circle`), type (`caps`, `italic`), weight (`bold`, `light`), colour (`accent`, `quiet`, `ink`, `mono`), depth (`shadow`), layout (`center`, `stacked`, `spread`, `columns`, `full`, `reverse`), fill (`dots`, `spotlight`, `gradient-1`, `gradient-2`, `flat`) and line (`divider`, `stripe`, `plain`, `line-gradient-1`, `line-gradient-2`). A word stands in one axis only, and a call names at most one word of an axis. A word may not be a look of the same component as well: the checker refuses it as `mod-look`; the other refusals are `mod` (a component that is not of the group, a word that is none of the kernel's, an entry that is not `{ tokens }`) and `mod-tokens` (tokens that are missing, empty or not of the component). The part of the page has no additions.

The kernel writes the class `<component>--mod-<word>` for each addition a call names that the theme has, behind the class of the look and of the ground and in the order of the axes above, not of the call: `[button look="card" mod="caps pill"]` is `button button--look-card button--mod-pill button--mod-caps`. A word the theme does not have is drawn as no class. The build writes the values of each addition as a rule of its own, `.button--mod-caps { --button-transform: uppercase; }`, after the rules of all looks of every group and before the `theme.css`, so that an addition wins against the look it is used with. A value the token does not take is left out and named in the report with the key `mod`, as it is for a look. The tokens that are worked out from a token an addition sets are written into its rule as well, as for a look. Additions are not looks: they do not count among the eight looks of a component, and a component that has additions and no look is a component of the theme all the same.

In the page builder the dialog of a component has the heading **Adjust** under its look, where the theme has additions for the component: one choice for each axis, **None** or one of the words the theme has in it. The choice is written into `mod`, and a call with no word left has no `mod`. A word the call names and the theme doesn't have stays chosen, is marked "(not in this theme)" and can be taken away by another choice.

## Looks of the page

The page has looks as a component has: a theme brings looks of the page, a page chooses one of them, and one is the standard look of the page. A look of the page says values for the tokens of the page - the width, the spaces, the sizes of the text - and may carry CSS of its own. It is made for a kind of page, a landing page that is narrower and has more room between its sections, and it is no second website: a look of the page has no values for the tokens of a component.

*Where it is written.* `parts/page/part.json` declares the looks under `looks`, with `page` as the component and then the look. An entry has a `label` (a text or a map of languages), a `ground` where the look stands on one, `directions`, `hidden` and `tokens`, the tokens of the page named without `--page-`. `standard` names the look that a page without a choice has; it is a look of the page, or `regular`, the page as it is without a look, which is never declared. The CSS of a look, where it has any, is `parts/page/looks/page.<look>.css`; a look that says nothing but values has no file. A page has at most eight looks. The part.json of the page has no `source` of its own, and a look that was taken from another theme names the theme in its entry.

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

*The values.* The build writes the values of a look as a rule `:root.page--look-<look> { ... }` behind the `:root` rule of the tokens of the page, one rule for each look, in the order of the words of the looks, with the factors of the sizes of the project that the same token has on `:root`: a space of a look grows with the spaces of the project as a space of the theme does. The rule stands on the `<html>` of the page that has the look, where Nino.css works out the spaces 2 to 6, the gutter and every standard of a component that reads a token of the page, so that they follow a changed `space-1` or `width` and are written nowhere else. A value a token does not take is left out and named, with the look `page.<look>`, in the report of the theme.

*The CSS.* The CSS of a look is held to the rule of a `theme.css` and to one more: every selector starts with the class of the look, `.page--look-<look>`, in its first part. The class is on the `<html>` of every page that has the look, so these are good:

```css
:root.page--look-narrow { color-scheme: dark; }
.page--look-narrow .section-wrap { border-top-width: 0; }
@media (min-width: 60rem) { .page--look-narrow .button { --button-radius: 0; } }
```

and these are refused, with the file in the answer of the checker: `:root { ... }` alone, `body { ... }` and `.page--look-narrow body { ... }` (no element), the class of another look, the class only inside `:is()`, `:where()` or `:not()`, and any `--page-...` that the CSS sets: the values of the page belong to `tokens`. A look of the page has no tokens of components of its own (a page is no second website); where one needs a component to look different on its pages, its CSS says so with properties or sets a token of the component, `.page--look-narrow .button { --button-radius: 0; }`, as a `theme.css` may. The build writes the CSS of each look after the `theme.css`, under the comment `/* page look <look> */`, in the order of the words of the looks; at equal weight it wins over the `theme.css`.

*The choice and the ground.* A page chooses its look with `[page look="narrow"]` on a line of its own behind the call of the header of the page, `[frame /templates/frame-header]`; the call draws nothing. A page that chooses none has the standard look of the page, a page that chooses `regular` has no look, and a page that names a look the theme has not has the standard look. Where a look names a `ground`, the page has the class of the ground, `page--ground-<ground>`, on the `<body>`; a section that stands on a ground of its own keeps it. A look with `hidden` is not offered where a look of the page is chosen, and a page that names it has it all the same.

Where a theme is activated and pages name a look of the page that the new theme has not, the answer of the activation lists it with the number of the pages, and the pages are drawn in the standard look. A look of the page, with its file and its entry, and the part of the page can be taken from another theme as a look of a component and a part of a group are.

## Variants of a block

A block is a template, `blocks/<block>/block.tpl`, a root call of a component with an `id`, and `block.json` with its name, description, `category`, `rank` and picture slots. A *variant* is another form of the same block with a template of its own: `blocks/<block>/variants/<name>.tpl`, named in `block.json` under `variants` with a `label`; the `label` beside it names the form `block.tpl` has. Every name has its file and every file its name. The texts (`text/<xx_XX>.json`, one file for each language, `en_US` among them) and the picture slots belong to the block; each template reads the ones it needs with `~name`. A page that holds a block carries `block="stone-intro" variant="wide"` at its root; the page builder reads them to show which block and which form it is. `block.json` may name the form that stands for the block in `standard` (a variant, or nothing for `block.tpl`) and leave a form out of the choice with `"hidden": true`, at the top for `block.tpl` or in the entry of a variant; the standard form is never hidden. A block of the pages may be left out of the choice as a whole with `"unlisted": true` at the top of `block.json`; the key is its own and is never `hidden`, which is about a form. Where a block is inserted into a page the choice does not offer it, and a section that has the block keeps it. The Theme lab, the block pool, the import and the download show and carry it. A block of a header or a footer has no such key; where the file has it, it has no effect.

The `category` of a block is one of the words in the last row of the table of keys above. A block of the category `header` or `footer` is a header or a footer of the website; it may read the texts and the logo of the project.

A block of the working theme whose key is the key of a block of a feature hides the block of the feature.

## Filling from elements

A slider, tabs and an accordion take a loop of elements as their children: `[collection /type]` stands directly in `[slider]`, `[tabs]` or `[accordion]`, and the children of the loop are the container's own, `[slide]`, `[tab]` and `[accordion-item]`. Each round of the loop draws one of them, so a type of six elements gives six slides, six tabs or six entries. `[posts]` and `[events]` may stand there in place of `[collection]`, and draw one child for each post and each date.

A tab or an entry takes its title from a field of the element with `title=".title"`. The example type `/_placeholder` has six elements with the fields `title`, `text`, `image`, `date`, `price` and `link`, and every field may be read in a child: `[text .text]`, `[image .image]`.

An `id` on a child in a loop is dropped, because every round would carry it; each slide and each tab takes the id of its place in the container, `slider-1-3` for the third slide of the first slider. `limit` on the loop bounds the points of a slider and the tabs of a set. An accordion that has `open="first"` opens the first entry of the loop. Under a `[collection-filter]` the loop of an accordion is filtered; the loop of a slider or of tabs is not, because the filter would put a box around each round, which a slider and tabs cannot hold.

```
[tabs]
	[collection /_placeholder limit="6"]
		[tab title=".title"][text .text][/tab]
	[/collection]
[/tabs]
```

A table takes rows of elements the same way: `[collection /type]` stands directly in `[table]`, and each round draws a `[table-row]` of `[table-cell]`s. A cell holds a fixed text, `[table-cell text="Price"]`, or reads a field of the element, `[table-cell .price as="currency"]`, and `as` writes the field in the language of the page as a number, an amount, a percentage or a date. The first row of the table is its head: written by hand before the loop, as below, or the first round. `rowhead` makes the first cell of each row a heading, and a cell that is only a number is set to the right. Under a `[collection-filter]` the loop of a table is filtered, and no box is put around a row: the row itself is hidden. The rows and the loop stand in a table that stands directly in a column; in a tab, an accordion or a slider only the table of one text, `[table text="..."]`, is offered.

```
[table caption="Prices"]
	[table-row][table-cell text="Service"][table-cell text="Price"][/table-row]
	[collection /_placeholder limit="3"]
		[table-row][table-cell .title][table-cell .price as="currency"][/table-row]
	[/collection]
[/table]
```

## Your own elements in a block

A block that fills itself from elements reads the example type `/_placeholder`, so its tile and its preview draw without the data of a project; such a form is named "From a collection" and is shown by the switch **With loop** of the window. The way from the example to your own elements:

1. Create a type of elements in the workbench and fill it. Fields named like those of the example type - `title`, `text`, `image`, `link`, `date`, `price` - are taken over as they stand; other names are chosen by hand in step 4. A picture field needs its width and height, and a link field holds an address such as `/contact` or `https://…`.
2. Import the form "From a collection" of the block into the working theme (Theme Lab, **Import from pool**, switch **With loop**).
3. Insert the block into a page with the variant "From a collection" and open "Edit Collection": the pen of any place in a slide, a tab or an entry, or of the container that holds the loop, has a button to it. Under **Source**, **Change type** sets the loop of this page to your type. The block of the theme keeps the example type.
4. Under **Fields** each field the children of the loop read has a choice of the fields of the type; a field the type lacks is marked; choose a field of the type for it before saving. A choice rewrites every place of this loop that reads the field, and no other loop.
5. Save the page. A changed element, a new one or a deleted one shows on the saved page by itself; with no element the loop shows the text of the block for an empty collection.

## Header and footer from the theme

The header and the footer of the website are blocks of the working theme. `theme.json` names them under `frames`: `"frames": { "header": "<block>", "footer": "<block>" }` - the key of a block of the category `header` or `footer`, one for each side, both optional. A block of another category is refused by the checker (`frames-side`); a block the theme does not have is no fault of the file, the theme can be taken without it.

Each build writes the templates the kernel draws from them. `templates/frame-header.tpl` and `templates/frame-footer.tpl` are the standard form of the block that `frames` names, byte for byte the source of the form without the marks `block` and `variant`. For every form of every block of the category in the working theme, whether `frames` names the side or not, - the standard form, each variant, the hidden ones too - there is `templates/frame-<side>-<word>.tpl`, so that a page can choose it with `[frame /templates/frame-header-<word>]`. The word is the key of the block, and the name of the variant behind it, cut to 40 characters; where a template of the project already has the word, the form takes the next free one (`<word>-2`, `<word>-3`). `private/data/theme/live/frames.php` is the map of the build: the standard of each side, each word with its block, its variant and whether it is hidden, and the files the build owns. Theme answers the hook `/theme/frames` from it, with the name of each form as "Block · Form" in each language of the project; where no build wrote the map, the answer is empty. A page that chooses a word the map does not have draws the standard; the activation says it as `unmet`.

The texts of a frame are the texts of its block, written to the project for the template of each form (`/template/frame-header/...`) for each language of the project on its own, when the form is new or its text in that language changed; a text a person changed in the Texte panel stays through every other build, a new language included. The conversion of a website keeps the texts the project has under those keys and writes the missing ones. What the build wrote and is out of date - the form was taken out, the theme was replaced - is removed with its texts. A file the build did not write is never touched: a `frame-header-<word>.tpl` of the project stays, and the word of the form gives way to it. A block that `frames` names and the theme does not have gives an empty `frame-<side>.tpl` that the build owns, and the report says it. Where the block is there and its standard form needs a feature that is off, the build draws the first form of the same place that is drawn and not hidden - the other forms of the block first, then those of the other blocks of the place -, the report names the block under `missing` and the form under `replaced`, and the texts a person changed in the Texte panel for the header or the footer come back with the form when the feature is switched on; where no such form is there, `frame-<side>.tpl` is empty. A form with a word that a page may name rests the same way: its word stays reserved in the map, so that no other form takes it, and its texts stay with it; when the feature is switched on, the form is back under the same word with those texts, unless the theme changed the form meanwhile or the project made a template with that word, which keeps the word.

A website that has a `frame-header.tpl` or `frame-footer.tpl` of its own keeps it until `Theme::adoptFrames()` takes it over: activating or restoring a theme that names the side, and the conversion, call it. It makes a backup of the whole project first, as the conversion does, and the file belongs to the build from then on. The questions of the panel say so in one sentence. A state keeps the `frame-header.tpl` and `frame-footer.tpl` the website owned when it was saved; restoring it lays them back byte for byte as the website's own files, with the texts they had when it was saved, and does not take those sides over.

## Making a theme in the Theme lab

Open **Theme lab** in the rail of the workbench; the feature `theme-lab` must be on, and so must the features it asks for. The lab works on the working theme: a strip of the areas **Looks**, **Blocks** and **Details** stands over the work surface. The editor of a look has a preview of the website beside it; **Blocks**, **Details**, the table of the looks and the list of the looks of a group have the whole width and no preview. Changes are held as a draft until you press **Save** in the bar below; the bar says **Unsaved changes** until then and **Saved.** after it. Saving writes the files of the working theme and builds the stylesheet.

1. **Looks** has three levels: the table, the list of the looks of a group and the editor of a look. Each has an address of its own, so a bookmark leads back to it.
   - *The table,* at `#theme-lab/looks`. It has the row **Page** first and then one row for each group of components, with the columns **Name**, **Looks** - the number, where the group has several components with the number of them as groups, and the default look where it isn't the base look - and **Tokens**, the number that are set. A group whose feature is off or doesn't fit is marked **Inactive**, with the reason. A search narrows the table and never removes the row **Page**. In the bar below, **Import from pool** opens the look pool (see below) and **Import from theme** takes a part or a look from another theme: the dialog asks for the theme and for what to import, and takes it into the saved theme, so save or discard a draft first.
   - *The list of the looks of a group.* A row of the table opens it, at `#theme-lab/looks/<group>`. Over it stand the way back and the menu **Part** with **Details of the part** (where the part comes from, its requirement and status, the values the build leaves out, the looks it brings), **Import from theme** for this group and **Delete part**. For each component of the group a table lists its looks: the **Base look** first, then the built-in looks of the component and the looks of the theme, and a look that templates use and that neither has, as a row that says so; the column **Slug** names the word of the look, and the column **Marks** says **Default** where it is the look a call without a look is shown in, **Built in**, **Adjusted** where the theme has an entry for a built-in look, and how many templates use it. A row opens the look in the editor, as does **Edit**. **Make default** makes a look the default look of its component, and on the base look takes the choice away. **Reset** deletes the entry of an adjusted built-in look from the theme, **Delete** deletes a look of the theme and **Duplicate** copies it, and **Copy to look pool** (in **More actions**) takes it into the look pool; a look that is missing has **Create**. **Reset** and **Delete** act on the saved theme, so they wait while a draft stands and say so at the button; a question tells which pages are shown differently afterwards and the theme is backed up first. **Add look** over the table asks for a **Word** (`band`), a **Label** in each language and **Starts from** - **empty**, or a copy of a look of the theme with its values, background and CSS; **Create look** adds it to the draft and opens it in the editor. A component has at most eight looks from a theme, and the count says how many it has. Under the table the list says where the default look is used.
   - *The editor of a look.* It opens from a row of the list, at `#theme-lab/looks/<group>/<component>/<look>`, and is headed with the component and the look, for example Button, **Base look**, and has the way back to the list; the preview beside it shows the demo of the group with that look as the default look of its component, as long as the editor is open. Its tabs are **Tokens**, **CSS** and, except at the base look, **Details**. **Tokens** shows the tokens of this component in sections that open and close - sizes, spacing, text, shape and motion, other - as the page does, with the search and the switch "Only set". At the base look they are the tokens of the part; at another look they are the `tokens` of that look, and an empty field names the value of the base look ("Base look:" before it) or **Calculated**. A token that the CSS of the look sets where it is used shows **set by the CSS**. **CSS** at the base look is the `part.css` of the whole group - it applies to every component of the group, and the label says so by the name of the group - and is checked as you type; at another look it is the file of that look. **Details** holds the **Label** in each language, the **Background** of the look and, at a look of a component, its **Direction** - up to three, ticked from the list - and shows its **Word** and its **Source**. A change goes into the draft of the look that is open and never into another.
   - *The additions of a component.* Under its looks each component has the section **Additions** (see [Additions](#additions)). **Add addition** asks for the **Axis** and the **Word**; it offers no word that the component has as a look or an addition, and none that an attribute of the component says already, as `size` of a button says `small` and `large`. The words `gradient-1`, `gradient-2` and `flat` of the axis Fill are offered to a component that has a token of the kind `gradient`, as the button has, and to no other. **Create addition** adds it to the draft and opens its values: the tokens of the component, where an empty field shows the value of the component. An addition has no CSS, no details and no tile; the preview shows it on the component, and one without a value keeps the theme from being saved. **Delete** acts on the saved theme, asks first - with the templates that call the component with the word in `mod`, counted as the templates that use a look are - and makes a backup of the theme before it. **Copy to look pool** is in **More actions**.
   - *The page.* The row **Page** opens the list of the looks of the page: the **Base look** and the looks of the page, with **Add look**, **Make default**, **Duplicate** and **Delete** as a group has them - deleting a look that templates use asks first, with the number of templates - and the **Hidden** mark of a look that is left out where a page chooses its look. A look of the page has the tabs **Tokens**, **CSS** (every selector starts with `.page--look-<look>`) and **Details**, with the switch **Hidden** and the background, and the preview shows the page in the look that is open; the base look has the tabs **Tokens** and **CSS** and is shown without a look of the page. **Tokens** holds the tokens of the page under the headings **Sizes**, **Spacing**, **Text** and **Shape and motion**, and **Gradients** for the two gradients: the switch, the angle, the start and the end of each. Behind them each feature that is on and names tokens of the page in its `feature.php`, under `page`, has a heading of its own with its name and the mark "From feature <name>"; the table above lists the tokens of the kernel only. A token of a feature can carry a hint, which stands behind the (?) at its field. Where the feature is off, the values of its tokens stay in the theme and in the looks of the page, the lab doesn't show them and the compiler leaves them out and names them; they apply with the next build after the feature is switched on, which the next request of the workbench makes, and "Only set" counts the fields that are shown. The search finds a token by its name or its custom property, and the switch "Only set" lists the tokens that have a value; they change what is listed when you use them and after saving or discarding, never while you type in a field. Type a value in the field of a token (`150%`, `5rem`), or step it with the buttons; the arrow button takes the value away. A token that takes a gradient - the gradient of a button, say - is a list of **None**, **Gradient 1** and **Gradient 2**; the angle of a gradient of the page is written in degrees and the buttons step it by 15, the start and the end are written in percent. An empty field names its default: the token it takes its value from - at a component with "Page:" before it, and also where the default is a `calc()` of that one token alone, as the corners of a form are - or **Calculated**; the number beside the field is what the preview measures. **CSS** is the field **Theme CSS**, `theme.css`, checked as you type. The preview shows the page you chose last.
2. **Blocks** is a list over the whole width, one row for each block of the pages of the working theme; a header or a footer is in **Header & footer**. Its columns are **Name**, **Slug** - the key a page names the block by -, **Kind** (the category), **Forms** - the number of forms, `block.tpl` counted -, **Hidden** and **Used in**, the templates that use it, or **Unknown** where that can't be checked. A choice of the category and a search - which reads the labels of the forms as well - narrow the list; a block that the kernel doesn't read, or that is inactive, says so in its row. The list has the switch of the view described below. The switch in the column **Hidden** leaves the block out of the choice where a block is inserted in **Pages**: a section that has it keeps it, the block keeps its forms, and the lab, the block pool, import and download show and carry it. A tile of the view has the badge **Hidden** and **Hide** or **Show** in its menu. Only a block of the pages has the switch, and the key it writes is `unlisted`. A row opens the forms of the block. **Edit**, the pencil, opens what a click on the row opens, **Details**, **Copy to the block pool** and **Rename** are in the menu of the row, **Delete** is the icon at its end. **Import from pool** in the bar, in front of **Save**, opens the block pool (see below) for the blocks of the pages; **New block** in the bar, beside it, creates a block of a category of the pages. A row of the list opens a view of its own, with the way back "Back to Blocks" in the bar: a list with a row for each form, `block.tpl` first, with the columns **Label**, **Mark**, **Hidden** and **Used in**. A row opens the form in the editor, as does **Edit** in the menu of the row. **Up** and **Down** move a variant and stand in view in the row; **Edit**, **Rename** and **Delete** are in the menu, and `block.tpl` has no **Delete**. A block with no variants has the pencil **Edit** alone in view. **Set as standard** is the button in the column **Mark** of every form that is not the standard form. **New variant**, above the list, adds a form with a template of its own. The standard form is marked **Standard**, is always offered and can't be hidden; the switch **Hidden** leaves any other form out of the choice in the page builder. A variant that is made the standard form is shown at once, and deleting the standard form makes `block.tpl` the standard form. **Import from pool** in the bar of that view opens the block pool on the forms of the blocks of this key alone, from every source. Pages that choose a form by its word count in **Used in**; a form they choose can't be renamed, and deleting it is a hard change, as for any form in use. A block is written to the saved theme, so save or discard the draft first.
3. **Header & footer** is the area of the two places of the website that have a standard form: the header and the footer. It has two levels, each with an address of its own, so a bookmark leads back to it.
   - *The two tiles,* at `#theme-lab/frames`: one for each place, and each is a button as a whole. It shows the picture of the form the website shows there, and under it the name of the place, the block and the form and the number of forms the place has. A header is a flat picture with the ratio 4 : 1, a footer a wide one with the ratio 16 : 9. Where `frames` names no block, or the working theme doesn't have it, or the website shows a `templates/frame-<side>.tpl` of the project's own, the tile says so in place of the picture.
   - *The list of a place,* at `#theme-lab/frames/header` and `#theme-lab/frames/footer`, headed with the way back to **Header & footer**. It has a row for each form of each block of the place, named "Block · Form", in the order of the website: the blocks by their `rank`, then by their key, and the forms of a block together, `block.tpl` first. The columns are the name, **Mark**, **Hidden** and **Used in**, and the list has the switch of the view described below. A click on a row opens the form in the editor, with the way back to the list. **Standard of the website** is the mark of exactly one row; every other row has **Set as standard**, which makes the form the standard form of its block and the header or the footer of the website: `theme.json` names the block under `frames` in the same write. Where the website shows a `templates/frame-<side>.tpl` of the project's own, a notice over the list says so, and a question precedes **Set as standard** - the header or the footer of the website is replaced, a backup of the project is made first. A block that `frames` doesn't name, or the working theme doesn't have, leaves the notice that the website has no header or footer. **Up** and **Down** move a form among the forms of its block; at the end of its block the form moves the block as a whole past the next block, and the `rank` of every block of the place is written anew. The first and the last row can't move further. The menu of a row holds **Edit**, **Rename**, **Details**, **New variant**, **Copy to the block pool**, **Rename block** and **Delete**; **Delete** on `block.tpl` takes the block with all its forms, and on a block of the website asks, says that the website has no header or footer afterwards and removes the entry of `frames`. **Rename** of the block of the website carries `frames` in the same write. In the bar, **Import from pool** opens the block pool for the headers or for the footers alone, and **New header** or **New footer** creates a block of that place; the first level has neither button. The address of a header block, `#theme-lab/blocks/<key>`, stays valid and opens the form, and the way back from it leads to the list of the place.
4. **Details** is the last area, described below.

*The view of a list.* The list of the groups of looks, the list of the blocks, the list of the forms of a block and the list of a place have a switch with three views: three tiles to a row, four to a row and the table, the table first. One function draws a tile here and in the block pool: the picture of the form of its row, or - in the list of the groups - the demo of the group, both in the stylesheet of the saved working theme, and under it a bar with the name, a line, the marks as badges and the actions of the row. A click on the picture does what a click on the row does. The choice is kept for the session by each list; the lists of the forms of all blocks share one. While a draft stands, a sentence over the tiles of the groups says that the pictures show the saved theme. In a list of a place the tiles have the ratio of their place.

### Details, image, version

**Details** holds **Name**, **Description**, **Version**, **Licence** and **Image**. Name and version can change; the key of the working theme stays what it was, and the file you download is called `<key>-<version>.tar.gz`. **Choose screenshot** makes a WebP image of a screenshot (PNG, JPEG or WebP) for the list of themes and saves it at once; **Create image from preview** creates the image in the browser from the page the preview shows, 1280 by 800 pixels, and shows it first: it is saved only when you choose **Save image**, and the button waits while a draft stands. The suggestion for the brand is in the same area: colours and fonts belong to the project, which sets them in the panel Design (**Open Design**), and the theme only brings a suggestion. **Use the project's colours and fonts** mixes the values the project has set into it, and **Remove suggestion** clears it. Nothing reads these values from the project by itself.

### Save as theme, download

**Save as theme** (in **Details**, under the brand) saves the working theme as a theme of its own: the dialog asks for the **Name of the theme**, makes the key from it, and copies all parts, looks and blocks to your themes. If the key is taken you replace that theme or give another name. The working theme stays as it is. **Download as file** packs the working theme as `<key>-<version>.tar.gz`; the same packed folder, byte for byte, comes from the same files. Save the draft first: the copy and the file are made from the saved theme.

### The block pool

The block pool, which **Import from pool** opens, is also where you keep blocks of your own for other websites. Your own pool is `private/data/theme-lab/pool/<block>/`, one folder for each block, in the form of `blocks/<block>/` of a theme; the feature delivers further blocks in `features/ThemeLab/pool/`. Where a key is in both, yours wins: its group says **Own**, and the table names the source of each form, **Own** or **Delivered**. A block of the pool is a template and its files, and it may bring looks, in the form a theme has them, with their values: `parts/<group>/part.json` (the contract, the looks and the additions, no more) and `parts/<group>/looks/<component>.<look>.css`. The kernel checks the looks as it checks those of a theme; a block whose looks it refuses shows the reason, has no button and can't be downloaded. The tile draws the block with its looks, those the working theme lacks. When you import a block from the pool, a step in the window offers every look it brings: the ones its templates use are ticked, a look the working theme has already is shown and stays as it is. The additions its templates call come into the working theme with the import, with no step in the window, and an addition the working theme has already stays as it is. **Import from pool** in the bar, in front of **Save**, opens the block pool as a window over the whole workbench, titled **Import blocks**; the window has no address of its own, and Escape, the button **Close** and the Back button of the browser close it. It lists the blocks of every source in one view: the pool of the project, the blocks of every installed feature - read from its folder `blocks/`, whether the feature is on or off, and told by the feature on its group - and every theme there is to import from. It is opened for one kind of call and lists the blocks of that kind alone: from **Blocks** the blocks of the pages, from the list of a place in **Header & footer** the headers (**Import headers**) or the footers (**Import footers**). What you chose in it - the view, the source, the category, the two switches and the search - is kept for each kind of call. On a theme website the dialog **Insert block** of the page builder offers only the blocks of the project and of the working theme; the blocks of the features, those of the Basis too, are imported here first, and a note in the dialog says so. A page that already holds such a block keeps it. The applications `website` and `blog` don't switch on the Theme lab, so their dialog stays full. The form `side-rail` of the header, the block `header-rail`, needs room beside the page; put this in the CSS of the project (`private/assets/style.css`, the tab **Custom CSS** of Design); the CSS of the theme refuses it, because it names the page by its id: `@media (min-width: 1024px) { #nino-main, .footer-wrap { margin-inline-start: clamp( 15rem, 20vw, 19rem ); } }`.

A feature brings its offer in `blocks/`. A block lies with the feature whose component is its core, the one thing it shows: the Slider holds the blocks of slides, the Newsletter the blocks of its signup. When a form of the block needs the component of a further feature beside it, `block.json` names that feature in `requires`, and the form that calls it rests where the feature is missing. A block whose core is the base stays in the pool of the lab, in `features/ThemeLab/pool/`, and names in `requires` every feature its forms call except `basis`. `requires` never names the feature that holds the block and never `basis`. The window lists both under the blocks of the pool and the blocks of the features, each with its feature, and a website with no theme offers the blocks of the features in **Insert block** with the standard look of the kernel for a look they do not bring.

The window has one level. In the tiles each block is a group: its head holds its name, the number of its forms where it has more than one (how many of how many, where the switches leave some), **Select all** where two or more of its forms can be imported, **Duplicate** and, for a block of your own, **Delete**; under it stands the description from `block.json` in the language of the workbench, cut to one line where the group spans more than one column and to two where it spans one, the whole text as its tooltip; then a live tile for each form, the form on a page of the website in the stylesheet of the working theme, titled with the name of the form alone (the tile of a block of one form has no title); and under the tiles its marks, small: the feature or the theme it comes from, **Own** for a block of your own, **Loop** at a form that loops over elements. A group spans as many columns as it has forms, up to the three or four of the view, and one in a narrow window. The table has a row for each form (its box, its name, its category, its source and its key, as the same key can be in several sources). The blocks stand in the order of a page, by category, then `rank`, then key (the headers and the footers by `rank`), and the forms of a block stand together, `block.tpl` - the **Base form** - first and then the variants. In the tiles of the blocks of the pages a heading stands over the groups of each category and counts its blocks and its forms; where a group doesn't fit in the row its category leaves open, the next one that fits moves up, so a group never stands under the heading of another category. A sort chosen in the table leaves the tiles without headings. The tiles open with 96 groups to a page, which holds every block of the pages. Beside the tiles a bar lists the categories, **All** first, each with the number of its forms and one of them pressed - a category with no form left waits - and under **Filter** the switches **Compatible** and **With loop**; the bar and the search stay in sight as the window scrolls, and in a narrow window the bar is a row over the list. The headers, the footers and the window of one block have no categories, only the two switches. Over the list stand the search, the choice of the source and the switch of the view (three or four tiles to a row, or the table); the counts are numbers of forms, as the source and the switches leave them. **Compatible** leaves the forms that can be imported, **With loop** the ones that loop over elements; both are off when the window opens. A form that the kernel doesn't read says why in its picture, and a form that needs a feature that is turned off is grey as soon as the list is read and says which feature it needs; neither can be imported. A block of a feature that is turned off is listed all the same: it is grey only where one of its forms calls a component of that feature. A form that `block.json` hides from the choice of a page is listed all the same, with the mark **Hidden**. Each form has a box to tick, and a click on its picture ticks it as well. The row of buttons of the window holds **Close** on the left and, on the right, **Clear selection**, **Download pool** and **Import**, whose name says how many forms are ticked and which waits while none is; **Clear selection** gives the choice up, and **Import** takes the forms that are ticked and no others. The choice stays when the search, the category, the source, the page or the view changes, and the count includes the forms that the search or a choice hides. If the server refuses a request, the import stops there: the forms that failed and the ones after them stay ticked. Duplicating and deleting are done for the whole block, so their buttons stand in the head of its group. **Import from pool** in the bar of the forms of a block opens the window for the forms of the blocks of that key from every source, and **Select all** of each group ticks every form of it that can be imported.

Where the working theme has no block of that key, the block comes as a new block with `block.tpl` and the forms that were ticked, with the texts and picture places those forms read. Where it has one, the forms join it as variants and no copy of the block is made; the texts and picture places the new forms read and the block lacks are added, and the ones it has stay. A form whose key the block has comes under the next free key (`lite` as `lite-2`, with the label "Lite 2" in each language), and so does `block.tpl` of the source, which a block has once: it comes as a variant with the label of its base form, and a number where that label is taken. A block has at most eight variants; forms that would make more are refused with a sentence, and nothing is written. The window stays open: a form that was imported says **Imported** on its tile and you can import the next one, the lab reads the working theme anew when you close the window, and the focus is back on **Import from pool**.

- **Copy to the block pool** is in the menu of a row of the Blocks list and of a place, and in the view of a block. It copies the block as it is in the saved theme - save or discard a draft first. If the pool already holds the key, a dialog names the block that is replaced - your own, which is gone for good, or a delivered one, which your copy covers and which is shown once more when you delete the copy - and asks before it replaces anything. The looks of the block are reported and not copied: if the block names looks that no component of the theme has, the dialog says so and that the block shows in the standard look without them; you can copy it all the same.
- **Duplicate** is in the head of every group, whatever the source and whatever its tiles show, and carries the looks of the block; a block the kernel doesn't read is refused with its reason, and nothing is written. The copy goes into your own pool under the first free key (`-2`, `-3`, ...), with the name from the dialog, a root `id` of its own and a `source` that says where it came from.
- **Delete** is in the head of the groups of your own pool only; a delivered block can't be deleted. There is no backup. If a delivered block has the key, it is the block of the pool once more.
- Your own pool holds at most 200 blocks, within the limits of a theme (1000 files, 16 MiB); more is refused with a sentence. Every block that is written passes the check of the kernel (`\Nino\Blocks::validate()`).
- **Download pool** (in the window) packs the entire pool - the delivered blocks and yours, yours winning - into `theme-lab-pool-<version>-<date>.tar.gz`, every block checked, in the limits of a theme. A block that calls a component of a feature that is switched off is packed even where the kernel can't read it without that feature; any other block the kernel refuses, or can't read, stops the file with a sentence naming it. The file also holds the look pool, below `pool-looks/`, the delivered entries and yours, yours winning. The file replaces both folders, `features/ThemeLab/pool/` and `features/ThemeLab/pool-looks/`, in the repository of the catalogue: delete both before you unpack it into `features/`, and never `features/ThemeLab/` as a whole; the version is raised there, not by the lab.

The own pool is data of the feature (`'data' => [ '/data/theme-lab' ]`): a backup of the website holds it and a restore brings back exactly the state of the backup, whether the lab is on or off. A folder with a dot before its name is a rest of a write that was cut off; the next write removes it.

### The look pool

The look pool holds looks of components and looks of the page, one entry for each look, to start a website from: a button, a form or a column of a section - each in a ready form you can import into the working theme and change there. **Import from pool** in the bar of the area **Looks**, in front of **Save**, opens it as a window over the whole workbench, titled **Import looks**; in the list of the looks of a group it is the same window with the group chosen. The window lists the entries as live tiles - the component in that look, drawn by the working theme, without the scripts of the website - with a choice of the **Component** - all looks, then **Page** for the looks of the page, then the components -, a choice of the **Direction** that narrows the list together with it, and a search; the table has a column **Direction** as well. A tile names the component and the look; the tile of a look of the page shows the demo of the sections on a page in that look. A tile says **Own** or **Delivered**. **Import** on a tile copies the look, with its values, into the working theme as one more look of its component, with a `source` that names the look pool. The look then shows as a row in the list of the looks of its group, where you open it in the editor and make it the default look; the window stays open, the tile says **Imported**, and the lab reads the working theme anew when you close it. A look the working theme already has is asked before it is replaced; a component that has the most looks a part may have takes none and says so. The looks of the schema of a component - `regular`, and for a form `filled` and `line`, for a column `card`, for a section `window` - are not in the pool, and the pool replaces none of them.

An entry is a folder `<component>-<look>/` with a part in the form a theme has it, and one look in it: `parts/<group>/part.json` - the `contract` of the group and `looks` with one look of one component, a label in each language, the `ground` where the look fills a surface and the `tokens` where it says values - and, where the look has CSS, `parts/<group>/looks/<component>.<look>.css`, and no other file. The `ground` and the `tokens` of the look stand in the `part.json`, and the entry brings them along wherever it goes. A look of the page is an entry `page-<look>/` with its part in `parts/page/`; its `ground` can be all it says, and it has a CSS file only where the look has CSS. The pool of the project is `private/data/theme-lab/pool-looks/<entry>/`, and the feature delivers entries in `features/ThemeLab/pool-looks/`; where a key is in both, yours wins. The folder is never called `parts/` or `looks/` directly in the feature, which the kernel would read as the part and the looks of the feature. The kernel checks the css as it checks the looks of a theme, and the pool holds an entry to what the kernel leaves open: one look, no `standard`, a word that is neither `regular` nor one of the schema. An entry that fails has no tile and no button and shows the reason; an entry of a component whose feature is turned off says so.

The pool holds additions as well (see [Additions](#additions)). An addition is an entry `mod-<component>-<word>/` with its `contract` and its `tokens` under `mods` in `parts/<group>/part.json` and no other file. The window lists the additions under the heading **Additions**, by component and without a tile. **Import** takes one into the working theme; where the theme has it with other values, the dialog **Import addition** asks first. A word that the working theme has as a look can't be imported as an addition of the same component, nor the other way round, and the entry says so. An addition can't be duplicated, as its word is fixed; one of your own pool has **Delete**.

- **Copy to look pool** is in the menu **More actions** of a look of your own in the list of the looks of a group or of the page, not on the looks of the schema or the base look. It copies the look as it is in the saved theme - save a draft first - under the key `<component>-<look>`; if the pool holds the key, a dialog asks before it replaces your entry or covers a delivered one.
- **Duplicate** on a tile copies an entry into your own pool under a free key, with the word and the labels you enter. **Delete look** is on the tiles of your own pool only; a delivered look can't be deleted, and where it has the key of one you delete, it is the entry of the pool once more. Your own look pool has no backup of its own but the one of the website; it is data of the feature, as the block pool is.
- **Download pool** packs the look pool with the block pool into one file, as described in the block pool above.

The feature delivers looks as models, as entries in this form, and the working theme takes them as it takes looks of its own. What a token can say - a radius, a letter case, the padding at the sides - an entry says as a value of that token, in `tokens`; its CSS keeps the rest, such as the spacing and weight of the letters, the frame, the shadow and the colours, and a look whose values say it all has no CSS file. A look you add to the delivered ones follows the rule the delivered ones follow: it uses only the tokens of its own component and the brand and page tokens (`--brand-...`, `--page-...`), with no colour and no measure of its own, and says in `tokens` what a token of its component says, and it meets only the classes of its own component, so that it follows the brand, the mode and the tokens of every theme. A look that fills a surface names its ground in `part.json`, as in `"ground": "tint"`, and the kernel puts the class of that ground on a column that names none. The suite `theme-lab-lookpool-delivered-smoke.php` holds every delivered entry to the check of the pool and to this rule, and the values of every one to the checker and the build with no value left out; it imports the entries in rounds, as many looks of a component as a working theme takes at a time.

## Starting a website with a theme

*A new website.* In the setup wizard choose the application `website` (the catalogue must be reachable). Its install unit places the home page, the contact page and the 404 page in the components of Basis, and makes the theme Nino the working theme, because the project has no page yet; the first request builds the header and the footer from the blocks of that theme. The application lists `theme-catalogue` and not `theme-lab`; switch on the feature `theme-lab` in the Features panel to work on the theme.

*A website that exists.* The panel **Theme** says **This website doesn't use a theme yet.** and offers **Convert this website**. The dialog **Convert website** says what it does: it makes a backup of the whole project first (where that cannot be made, nothing changes), puts a copy of the templates it replaces (home page, contact page and 404 page, each where the website has one) and of `style.css` in `private/data/theme/before/`, puts the templates of Theme in their place, starts `style.css` empty and makes Nino the working theme. Your words and pictures and every other page stay. It is done once; the backup is the way back. **Turn on maintenance mode meanwhile** is ticked by default.

## Theme catalogue: upload, activate, download

The panel **Theme catalogue** lists the themes as cards, each with its origin - **Shipped**, **Catalogue** or **Your themes** - and **In use** on the working theme.

- **Upload theme** takes a theme file (`.tar.gz`). The dialog **Save theme** shows what is in it - name, key, version, licence, the numbers of files, parts, looks and blocks - before anything is saved. If the key is in your themes, choose **Replace** or **Keep both**; if the key belongs to a shipped or installed theme, the file is saved under another key. A file that is no theme is refused with the file and the code of the checker.
- **From the catalogue** reads the themes the catalogue offers and **Install** puts one into `private/packages/themes/`; it asks for the right to manage features, because the features the theme needs are switched on with it.
- **Activate** opens **Activate theme**: the files of the theme replace those of the working theme, the colours, fonts and sizes of the project stay, and a theme backup is made first. The answer lists the blocks and looks that pages use and the new theme lacks (pages keep them and show the default look) and the parts that are inactive because a feature is missing.
- **Download** packs one of your themes; **Delete** removes it (never the working theme).

## Theme backups

Before a change that is hard to undo, the feature makes a *theme backup*: the working theme and the project's colours, fonts and sizes. These changes are activating a theme, restoring a theme backup, copying a part from another theme, deleting a part, and deleting a look, a block or a variant that pages use; the conversion is one as well. Changing a token, the CSS or the details makes no theme backup. The panel **Theme** lists the **Theme backups**; the most recent of them are kept, as many as the row *theme backups that stay* of the limits above says. **Restore** brings a theme backup back after backing up the current theme, in the dialog **Restore theme backup**; the box **Also restore colours, fonts and sizes** is not ticked, so the project's colours, fonts and sizes stay as they are. **Save to your themes** keeps the theme of a theme backup for good.

## When the checker refuses a theme

One checker, `\Nino\Packages::check()`, holds a theme to the form every time it is read: in the build of the catalogue (`bin/catalogue.php`, `bin/build.php`), on upload and on activation, and for a working-theme folder by hand. It answers a code and the path of the file; its sentences are English, and a path stands in front of the sentence. The upload dialog names the file and the code, `bin/catalogue.php` prints `theme/<key>` and the path before the sentence, and the Theme panel shows the sentence for a folder that is no theme. The most frequent ones:

<!-- table: refusals -->
| Code | The checker says |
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

Each row is the example theme with one change: a `notes.txt` beside it, `"version": "1.0"`, a `"ground"` key at the top of the part, `calc( 1px )` as the value of `section-wrap.space`, a ground `pink`, a token of another component in a look (`button.radius` in the look `frame`), a look file for a look nobody declared, a `parts/page/part.css`, `!important` in a look, a `p` rule in `theme.css`, `blocks/stone-intro/text/de_DE.json` removed, the contract `design@^1.0` in the section part, and no `theme.json`.

The CSS rules of the Theme lab are answered in the language of the workbench, in the field of the CSS. A part and a look keep to the classes of their own components and the tokens of their own group; `theme.css` keeps to classes (it may name a class no component of this site has). None may use `!important`, `url()`, `@import` or `@layer`, or set a token of the page or of the brand; `theme.css` may not use `@font-face` either.

## Making a group of a feature themeable

A theme can style the components of a feature when the feature brings a group. The feature `hello` is the whole example:

- a component names its group: [`components/hello/component.php`](../features/Hello/components/hello/component.php) has `'group' => 'hello'`;
- [`groups/hello/group.php`](../features/Hello/groups/hello/group.php) gives the label of the group and its tokens, each with a kind and a label in both languages;
- [`groups/hello/part/part.css`](../features/Hello/groups/hello/part/part.css) is the standard part: the defaults of the tokens in the first `:root` rule, then rules for the classes of its own components, reading the tokens of the brand and of the page;
- [`blocks/hello-greeting/`](../features/Hello/blocks/hello-greeting/block.json) brings a block made of the components of Basis and its own;
- [`groups/hello/demo.tpl`](../features/Hello/groups/hello/demo.tpl) is the piece of a page the Theme lab draws to show what the tokens do.

A theme then adds `parts/hello/part.json` with the contract `hello@^2.0`, the values of `hello.space`, looks and a default look. A part for a group the project does not have is listed in the Theme panel under **Parts without a group in this project** and does nothing.

## Into the catalogue

A theme enters the catalogue as the folder `theme/<key>/` of the repository, with `preview.webp`. `php bin/catalogue.php <path to a Nino checkout>` reads it with the checker above and prints the entry it would list: the features it requires (`theme`, the feature of every group of its parts, the features its blocks call) and its parts and blocks; `bin/build.php` builds the archive. What the catalogue lists is published by its owner.
