# Writing a theme

**Language:** English · [Deutsch](themes.de.md)

This guide takes you from an empty project to a theme package that installs in another project and, if you want, stands in the catalogue. It follows the way the workbench builds a theme first; writing the files yourself is the second way, and the last sections are the reference for both.

## What a theme is

A theme is a folder of plain files, with no code. It tells the website how its components look:

- `theme.json` - the key, the version, the name, the description and a suggestion for the brand;
- a **part** for the page and one for each **group** of components (Buttons, Section, Header and so on): `parts/<group>/part.json`, and for a group a `part.css`;
- `theme.css`, the CSS of the theme as a whole, when it has one;
- blocks of its own, a picture `preview.webp`, `LICENSE.txt` and `README.md`, when it has them.

A part says which **knobs** of its group it sets. A knob is a ladder of five **steps**, from -2 to +2 with 0 in the middle, such as the space above and below a section. A **variant** is a named look of a component, such as "Band" for a section.

The list of themes shows three kinds. An own theme lives in `private/themes/<key>/` and is the one you build and change. An uploaded theme lives in `private/packages/themes/<key>/`, and nobody changes it there. A shipped theme, "Nino", comes with the feature. Until a theme is applied, the website is drawn with the standard parts. Applying copies the theme into the state of the website; a change to the folder shows on the site only when you apply the theme once more.

The colours, the fonts and the mode of a website are its **brand**, and the brand belongs to the project. A theme only suggests it: a value the project has not set itself follows the theme, and a value the project has set stays.

## Before you start

You need the features Basic components (the key is `basis`), Builder, Themes and Themelab. Open **Features**, choose the tab **Inactive** and press **Activate** in the row of Themelab. The question lists what is switched on with it: Basic components, Builder and Themes. The rail then shows **Theme**, **Pages** and **Themelab**.

A theme shows on a page that is built from components. The start page and the contact page of a new project are not: they take the brand colours of the theme and nothing of its parts. You make a page of blocks in [Blocks, header and footer](#blocks-header-and-footer).

## Start in the workbench

1. Open **Theme**. The tab **Themes** lists the themes as cards. The card of "Nino" has two icon buttons: **Edit**, and **Duplicate theme "Nino"**.
2. Press the duplicate button. In the dialog **Duplicate theme** write a name in **Name of the theme**, for example `Robin`, and press **Duplicate theme**. The message says: The theme "Robin" is made.
3. The new card says **Own**. Its folder is `private/themes/robin/`, with `theme.json`, a part for the page, the header, the footer and the section, and the block `hero-band` that "Nino" carries. The website keeps showing the standard parts.
4. Press **Edit** on the card. The editor has the list of groups on the left (Brand, Page base, Header, Buttons, Images, Section, Text blocks, Footer), **Settings** and **Theme CSS** below it, a preview on the right, and a bar at the bottom with **Reset**, **Save** and **Apply to the website**.

A theme from a package is never overwritten; **Save as own theme** and **Duplicate** in its **Settings** make an own theme of it.

The description of "Nino" is longer than 240 characters, and a copy carries it. The theme cannot be exported until you shorten the description (see [Settings of the package](#settings-of-the-package)).

## Colours and fonts

1. In the editor open the group **Brand**. **Colours** is open; write a colour in **Brand colour 1**, for example `#b8321c`. The line below it tells the contrast of the text on it.
2. Press **Save**. While no theme is on the website, the editor says that the brand is saved and takes effect as soon as a theme is applied.

The rows **Font**, **Mode** and **Logo** of the group set the fonts of the titles, the texts and the buttons, the light or dark mode and the logo. A font is `system-sans`, `system-serif`, `system-mono` or a font installed in `public/fonts/`; the tab **Fonts** installs one from a repository and needs the network.

Saving writes the brand in force into `theme.json`, here `"color-1": "#b8321c"`. In another project it takes effect for every value that project has not set itself. Where it differs from a value the project did set, **Apply** asks which to use: **Apply with the brand of the theme** or **Apply with my own brand**; the question names the values, for example "Brand colour 1: theme #1c7a3a, website #b8321c".

## Parts, steps and CSS

Open a group, for example **Section**. The screen shows:

- **Use from**: the part the group takes. Its choices are the standard part of the feature, the part of an installed theme (here "Nino") and your own part once you have saved it (the list calls it "changed").
- **CSS of the part**: the `part.css` of the part. It begins with the CSS of the part chosen in **Use from**. You write it here, the preview follows what you type, and **Save** writes it as `parts/section/part.css` into your theme.
- The knobs of the group: **Standard variant** (for the section **Regular** or **Band**) and the rows with the steps **-2**, **-1**, **0**, **+1**, **+2**. Saving writes them as `standard` and `values` into `part.json`.

The field holds the CSS to the rules of a part (see [Reference: the CSS rules](#reference-the-css-rules)). Where the CSS breaks one, the field says so in a line, for example: The CSS of the part "Section" does not keep the rules of a part: has !important. The editor then says that the part of the theme rests and the standard part stands in its place, until the line is right. If you choose another part in **Use from** while the field is changed, a question asks whether to discard the CSS.

The field writes only `part.css`. The ladders, the knobs of your own, the variants and the contract are in `part.json`, and you write that by hand (see [Working with files](#working-with-files) and [Reference: part.json](#reference-partjson)).

The class of a variant is `<component>--variant-<name>`, for the variant "band" of a section `.section-wrap--variant-band`. A rule for `.section-wrap--band` passes every check and draws nothing.

**Theme CSS** in the editor is the `theme.css` of the theme: it goes in after the parts and travels with the package. The tab **Own CSS** is something else: it writes `private/assets/style.css`, which belongs to the website, and no theme or package holds it.

## Blocks, header and footer

A block is a ready-made piece of a page. A theme may bring blocks; you make them in **Themelab**.

1. Open **Themelab** and press **New block**. Write a name, for example `Teaser`, choose a **Category** such as "Offer", under **Begin with** choose "Copy of "50/50: picture and text" · Basic components" and press **Make block**. The editor of the block opens, and the block is the folder `private/blocks/teaser/`.
2. To give the block a picture of its own, choose the picture in the tree, press **Edit Image**, then **Upload an own picture**, and press **Save**. The picture becomes `images/picture.webp` of the block.
3. Make a header the same way: **New block**, the category **Header**, and under **Begin with** the one copy that is offered, "Header in one line". Call it `Banner`. A header always begins with a copy, and so does a footer.
4. To see the blocks, open **Pages** and press **New page**. Write a name and, for each language, an address of its own, for example `Demo` with `/demo` and `/en/demo`, choose "Teaser" under **Starts with the block** and press **Create page**.
5. Open the tab **Header/footer** and press **New header/footer**. Write a name and a **Word** (`banner`), choose under **Made from** "Header: A block" and press **Create**; then choose the block "Banner". The message adds that no page shows the header yet.
6. Open the page "Demo", choose **Header/footer of this page**, pick "Banner", press **Set header/footer** and **Save**. The page `/demo` shows the header, and the picture of each block came with it.

The standard header and footer of a project are free HTML. In the tab **Header/footer** they say "Standard · Free HTML". **Choose** at one of them replaces it as a whole by a block: the question says that the free HTML goes, with its texts and links. **Header: undo the last choice** in the menu of the row (the button **More actions**) brings it back.

To see the theme at work, press **Apply to the website** in the bar of the editor, confirm in the dialog, and open `/demo`. Where the website shows the theme already, **Save** asks first - the dialog is **Save theme of the website** - because visitors see the change at once. Where only the brand changed, the question is **Save brand**.

## Settings of the package

Open the editor of your theme and open **Settings**.

| Field | What it holds |
| --- | --- |
| **Name of the theme in German**, **Name of the theme in English** | the name in two languages; an empty one takes the other |
| **Version** | three numbers, such as `1.0.0` |
| **Description in German**, **Description in English** | one line each, at most 240 characters |
| **Licence**, **Readme** | the text of `LICENSE.txt` and of `README.md`, each up to 64 KB; no text, no file |
| **Picture** | **Choose picture**: a PNG, JPEG or WebP up to 2 MB, which the server makes the file `preview.webp` |

**Save** writes the fields. The picture is written at once, when you choose it. A catalogue shows every theme by its picture and takes none without one.

Before **Export** the editor checks the package. While something is wrong, the button says why: "Not exportable: ...". The description of a copy of "Nino" is the usual cause, and the sentence says that the description of the theme has at most 240 characters. Write your own sentence, save, and the check passes.

## Export and try it elsewhere

1. Press **Export**. The dialog lists the own blocks of the project, with the header blocks. Tick the ones that belong to the theme and press **Export with the chosen blocks**, or press **Export without blocks**. The file is `robin-1.0.0.tar.gz`: one folder named by the key with the files of the theme, and the blocks you ticked next to the blocks the folder already holds.
2. In a second project open **Theme** and press **Upload theme**. In the dialog **Upload a theme** choose the file under **Theme package** with **Choose a file** and press **Check the package**.
3. The dialog **Install this theme?** names the theme, its version, the number of parts and blocks, and what happens to each block, then offers **Licence**, **Cancel**, **Copy as own theme** and **Install**. The theme is installed, and it is not applied.
4. Press **Apply** on the card and **Apply to the website** in the dialog. The site shows the brand colour of the theme; build the same page (block and header) in this project and compare, and it looks the same as in the first project.
5. **Take blocks into the project** on the card puts the blocks of the theme into the project. The theme's own block already holds the key of each block, so a block is written as a copy under a new key: "Teaser" becomes `teaser-2`. Nothing is overwritten, and the picture of a block comes with it.

A block with the key `hero-band` stays outside: the dialog says that "Nino" has a block of this key already. A copy of "Nino" carries that block. If you do not want the message, delete the folder `blocks/hero-band/` of your theme; the next export leaves it out.

## A higher version

A project that has a theme installed takes a higher version of it. Raise **Version** in **Settings** of your theme, for example to `1.1.0`, save, and export. In the other project upload the file. What the dialog offers depends on what the website shows:

- If the website shows the theme, the button is **Replace and apply**. A question says that the site shows version 1.1.0 at once and that **Restore the last state** brings back the old version. Then: The theme "Robin" is replaced by version 1.1.0, and the website shows it.
- If the website shows another theme, tick **Replace the installed version** and press **Replace**. The website does not change by it.

A package with the same version or an older one is not offered for replacement: "Only a higher version replaces it." **Restore the last state** is in **Settings** of the editor of the theme.

## Working with files

You can write a theme without the editor. Put the folder in `private/themes/<key>/` of the project. The list shows it as an own theme at once, and it applies like any other.

When you change a file of a theme that the website shows, the card says: The folder is not what the website shows. Press **Apply once more** on the card, or in the bar of the editor, and the website shows the folder; the dialog **Apply to the website** comes first. What the list compares is `theme.json`, `theme.css`, `LICENSE.txt`, `README.md` and every `part.json` and `part.css`; a picture or a block is not part of it.

A folder that breaks a rule is not read, and the list says why under the cards, for example: The theme folder "broken" is not read: "version" is major.minor.patch.

The brand in `theme.json` is a suggestion. Where the project set a value itself, your edit has no effect, and the next **Save** in the editor writes the value of the project back into the file. Change the brand with **Brand** in the editor.

## Reference: the files

The folder of a theme holds these files and no others:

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

| File | Rule |
| --- | --- |
| `theme.json` | required; a JSON map of at most 32 KB and 8 levels |
| `theme.css` | optional; up to 64 KB |
| `parts/<group>/part.json` | required for every part; the folder is named by the group, or `page` for the page |
| `parts/<group>/part.css` | optional; up to 64 KB; the page has none |
| `blocks/...` | a block as the kernel reads it; picture up to 512 KB |
| `preview.webp` | optional to install, required by the catalogue; WebP, up to 256 KB and 4096 pixels a side |
| `LICENSE.txt`, `README.md` | optional; UTF-8 text up to 64 KB |
| any other file | refused by the build with its path (the file is no file of a theme); the upload refuses the archive: it holds a file a theme package may not have |

A package holds at most 400 files and 4 MB unpacked and 40 parts, and the archive at most 2 MB. Names are lower case letters, digits and hyphens, up to 40 characters; no two names differ in case only.

`theme.json` has these keys and no others:

| Key | Rule |
| --- | --- |
| `key` | the name of the folder; not one of `all`, `own`, `project`, `uploaded`, `catalogue`, `shipped`, `basis`, `themes`, `pack` |
| `version` | `major.minor.patch` |
| `name`, `description` | a text, or a map of locale to text; no `<`, `>` or `[[`; the workbench takes a description of up to 240 characters, and a name of up to 80 characters on upload and up to 60 in the field in **Settings** |
| `brand` | `color-1`, `color-2` (`#rrggbb`), `tone` (`warm`, `neutral`, `cool`), `mode` (`auto`, `light`, `dark`), `font-title`, `font-text`, `font-button` |

The group of a part is one that a feature of the project brings. Basis brings `button`, `footer`, `header`, `image`, `section` and `text`; some other features bring one group each, such as `form` of Forms - `ls features/*/groups` lists them -, and the page is `page`.

## Reference: part.json

A group part has these keys:

| Key | What it says |
| --- | --- |
| `contract` | required: `<feature>@<versions>`, such as `basis@^1.0` |
| `ladders` | for a knob of the group, `<component>.<knob>`, a list of 5 steps |
| `knobs` | knobs of your own, `<component>.x-<name>`, each a label and a ladder; at most 2 for a component; the token is `--<component>-x-<name>` |
| `variants` | for a component, at most 8 variants, each a name and a label |
| `standard` | for a component, the variant that stands where a page names none |
| `values` | for a knob, the step from -2 to 2 the theme is delivered at; at most 64 |

A step is a CSS value of at most 120 characters: letters, digits, spaces and `. , % ( ) + * / # -`, every bracket that opens is closed, no quote, semicolon, brace, comment or `url()`. A length keeps its unit: `0px`, not `0`.

The part of the page has `contract` (`kernel@^2.0`), `knobs` and `values`, and no `part.css`. A knob of the page has a label, a ladder of 5 sets of `--page-*` tokens, and `"small": true` where it is for small screens; at most 16.

This is a complete theme, written by hand. Each code box below is a file of the folder `themes/sandstein/` in the catalogue; the picture `preview.webp` is yours to make, for example with the field **Picture** of a theme in the editor.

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

Applied, this theme gives the sections a band as their standard variant, a rule of 4 px below each title, the space of a section one step up, and cards with square corners. The part of the button needs no CSS: a part that names only a contract and `values` is a part.

## Reference: the CSS rules

A `part.css` may use only the classes of the components of its own group, with elements below them, or `:root`. It reads `--brand-*`, `--page-*` and the tokens of its own components, and it sets only the tokens of its own components. It has no `!important`, `@import`, `@layer`, `@namespace`, `@charset`, `@property`, `url()`, `image()`, `image-set()`, `src()`, `element()` or `cross-fade()`, and no backslash outside a string.

`theme.css` takes class selectors of the form of a component's class, whether the feature is on or not, or `:root`; every compound of a selector carries a class. It sets only the tokens of components, such as `--button-radius`, and reads them, `--brand-*` and `--page-*`. It has no `@font-face` and no `</` or `<!--`, and none of what is ruled out above for `part.css`.

Where a rule is broken, the editor says so at the field, for example: has !important; meets the class .button, which is no class of its own components. The build says it in English with the path of the file, for example: uses !important; reads --button-radius, which is no token of the brand, of the page or of its own components. The upload says the same sentence for every fault of a `part.css`: The css of "parts/section/part.css" breaks the rules of a part (no url(), no @import, no !important).

The tokens a part may read are listed in the [development manual](https://github.com/dapeio/nino/blob/main/docs/development.md#a-features-components), and the rules of a package in the [features manual](https://github.com/dapeio/nino/blob/main/docs/features.md#packages).

## Into the catalogue

The catalogue publishes a theme from the folder `themes/<key>/` of its repository. In a checkout of the catalogue, with a Nino checkout beside it:

1. Unpack your export and copy the folder to `themes/<key>/`. The picture `preview.webp` has to be there: the catalogue shows every theme by it.
2. Read the theme as the catalogue would, and build a rehearsal with a key of your own:

```sh
php bin/catalogue.php ../nino
openssl ecparam -name prime256v1 -genkey -noout -out rehearsal-key.pem
php bin/build.php ../nino /tmp/rehearsal --base-url https://example.org/features --key rehearsal-key.pem
```

`bin/catalogue.php` prints the entry: what the theme requires, its parts and its blocks. `bin/build.php` writes the archive `theme-<key>-<version>.tar.gz` and the picture beside it, and signs the index. It stops at the first rule that is broken and names the file.

The build holds a theme to the rules the kernel installs it by, and to more: the picture is there, the folder is named by its key, the group of every part is one a feature of the repository brings, a block needs only features that the repository or the kernel has, and an SVG picture of a block loses nothing when the kernel rebuilds it. It does not know the limits the workbench puts on a theme. A description of more than 240 characters, a name of more than 80, a reserved key such as `pack` and a `brand` key that does not exist pass the build and are refused by the workbench: keep to what **Settings** takes.

The catalogue offers an update only for a higher version, so raise `version` in `theme.json` when installed projects should get one. The scripts also print warnings about the options of some components while a theme carries blocks; they come from the kernel and say nothing about your theme.

## When something goes wrong

| What you see | Why |
| --- | --- |
| "Not exportable: ..." at **Export** | a value of `theme.json` breaks a rule, most often a description of more than 240 characters; change it in **Settings** |
| The theme folder "..." is not read: ... | a file of the folder breaks a rule; the sentence names it |
| The part of this theme rests: ... | the CSS of the part or its `part.json` breaks a rule; the standard part stands in its place |
| The folder is not what the website shows | a file changed; press **Apply once more** |
| Only a higher version replaces it | the package has the version that is installed, or an older one |
| Block "...": stays outside | a theme or the project has a block of that key already, as "Nino" has `hero-band` |
| A rule in `part.css` draws nothing | check the class of the variant: `<component>--variant-<name>` |
