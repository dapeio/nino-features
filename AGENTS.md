# Nino feature catalogue guide for AI coding agents

This file is the operational specification for AI agents that modify this
repository, dapeio/nino-features. It is short because most of what applies
here is written down in Nino itself: the [Nino agent guide](https://github.com/dapeio/nino/blob/main/AGENTS.md)
states the rules every change to Nino code has to keep, and the
[feature manual](https://github.com/dapeio/nino/blob/main/docs/features.md),
Developing a feature, walks a feature from its first file to its test. Both
apply here unchanged.
This file adds what is specific to a catalogue of features that live apart
from the kernel they run on.

## 1. Rule strength and source of truth

The words **MUST**, **MUST NOT**, **SHOULD**, and **MAY** are normative.

1. The current user request and repository instructions have priority.
2. This file defines repository-wide defaults.
3. Nino's `AGENTS.md` and its feature manual, `docs/features.md`, define how
   a feature is built. Read them from a Nino checkout beside this repository
   (`../nino`), never from memory.
4. `\Nino\Features` in the checkout (`_nino/Nino/Features/Features.php`) and
   `tests/features-smoke.php` define the contract a manifest and an
   activation have to meet. If this repository's documentation and that
   source disagree, follow the source and fix the documentation in the same
   change.
5. A feature's own code and tests define its current behaviour. Its manual
   in `feature.php` explains it; where manual and code disagree, the code is
   right and the manual is stale.

Do not invent an API because its name seems plausible. Search the Nino
checkout for the actual method, its signature, and at least one call site.

## 2. Required workflow for every change

Before editing:

1. Read the complete user request and list its observable requirements.
2. Run `git status --short --branch`. Preserve all unrelated user changes.
3. Make sure a Nino checkout is available: `../nino`, or set `NINO_ROOT`.
   Read Nino's `AGENTS.md` and `docs/features.md` there before touching a
   feature.
4. Read the feature's `feature.php`, its class, its panel and - where it
   has one - its test in full. A feature is small; read all of it.
5. Identify authentication, CSRF, validation, persistence, escaping,
   concurrency, locale, and backward-compatibility consequences - the
   [security review](https://github.com/dapeio/nino/blob/main/AGENTS.md#8-security-review-required-for-every-extension)
   of Nino's guide applies to every feature.
6. Where the feature has a test, extend it so it fails for the old behaviour
   and passes for the new one. A feature without tests may stay without;
   a test is welcome, not required. A change of content alone - a wording, a
   value of a stylesheet, a block or a look of a pool, a sentence of a guide -
   changes what the code does in nothing: it adds no test and edits none
   (section 5).

While editing, every change to a feature MUST keep `feature.php` in step,
and the test where the feature carries one:

| File | What changes with it |
| --- | --- |
| `feature.php` | `manual` names every shortcode, piece of markup, route, panel, callback and install file the change adds or removes, a line each in `en_US` and `de_DE` - it is the feature's overview, and a setting's `hint` is the rest of it. A line is one sentence of the overview, naming the thing and what it is for; the detail belongs to the code and the tests. `version` is raised when installed projects should be offered the update - the Features panel can only offer an update it can see - and not for a change that only has to reach new installations. `nino` names the Nino versions the feature is written for; change it only when the feature really stops running on a version it named. A feature that reads a text key of the kernel's - `/project/company/general/name`, `/template/common/form/email`, `/_nino/webpage<uri>/title` - names the Nino that has the key in that form (section 4b). `category` says what the feature is for, and is decided top-down by what a site owner wants rather than by how the feature is built - the rule is in Nino's [Features](https://github.com/dapeio/nino/blob/main/docs/features.md#categories) manual |
| `tests/<key>-smoke.php` | when present: the feature's own test covers the change; it loads the harness as described in section 5 |

Further rules:

- Make the smallest coherent change. Follow the formatting of the code
  around it: tabs, the docblock shape, `declare(strict_types=1);`.
- A feature MUST NOT depend on anything outside `\Nino\*`'s public API and
  its own directory. It cannot rely on `app/`, on another feature that its
  manifest does not list under `requires`, or on a kernel module a project
  may have switched off.
- A feature MUST NOT add a runtime dependency, a build step or a network
  request.
- A feature's install unit is applied add-only and never re-applied to fix
  a file: a change to a template the unit copies reaches only new
  activations. Say so in the completion report and in the manual's `install`
  line when a project should copy it by hand.
- A change to files under `data/` that the feature owns needs `upgrade()`
  in the class and an entry under `data` in the manifest.
- A folder under `data/` that the user writes through the panel - the own
  block pool of the Theme lab, `private/data/theme-lab/pool/` - is named in
  `data` and has no `answers`: the backup holds it, and a restore brings
  back exactly the state of the backup, whether the feature is on or off.
  Such a folder is written one entry at a time: into a folder with a dot
  before its name, then renamed, under a lock; a rest with a dot is removed
  by the next write. The delivered state of the pools is `pool/<block>/` and
  `pool-looks/<entry>/` of the feature; the file "Download pool" makes of
  both pools replaces both folders here - delete both before it is unpacked
  into `features/`, never `ThemeLab/` as a whole - and the version is raised
  by the maintainer.

After editing:

1. Review `git diff --check` and the complete diff.
2. Run `php -l` over every changed PHP file and `node --check` over every
   changed JavaScript file.
3. Run `bin/check.sh` (or `NINO_ROOT=/path/to/nino bin/check.sh`). It
   validates every manifest through the checkout's kernel, runs the own
   test of every feature that checkout can run against it - a feature
   written for a newer Nino is listed with its reason and left out - then
   every test under `tests/`; the script is the list. It MUST pass before
   you report.
4. With the features copied into the checkout, run `phpstan analyse` and
   `npx eslint features` there - what CI does.
5. Report changed files, behaviour, tests, and any remaining limitation.

## 3. Repository map

| Path | Ownership |
| --- | --- |
| `features/<Name>/` | One feature, exactly what lands in a project's `features/`. The directory name is the class name `\Nino\Modules\<Name>` and MUST match `/^[A-Z][A-Za-z0-9]*$/`. Its overview is the `manual` of its `feature.php`, and the code and the tests are its documentation; it carries no other document |
| `bin/catalogue.php` | The preview: reads every package of this repository through a Nino checkout - the features below `features/` and the themes below `theme/<key>/`, a folder this repository does not have yet - and prints what the catalogue would list as JSON (format 2 entries, without archive, digest and picture), the applications of `applications/` above them. A package the kernel would refuse fails the run with the file and the sentence; `bin/check.sh` and CI use it as the manifest check |
| `bin/build.php` | The build tool: `php bin/build.php <nino-checkout> <out-dir> [--base-url …] [--key private.pem]`. Reads every package through the kernel and holds it to what the kernel installs it by - `\Nino\Packages::check()` over the files, in the register of the components of every feature here -, to the build's own rules (a svg whose rebuild by `\Nino\Images::cleanSvg()` loses an element or an attribute, a part of a group no feature here brings, no `preview.webp`, a folder that is not the key) and to the applications' rules; nothing is written until every package is through. Builds `<out-dir>/<kind>-<key>-<version>.tar.gz` for every package on every run, as a plain ustar tar written by the script itself, every entry stamped with one fixed time - exactly one directory (`<Name>/` for a feature, without `tests/`, the key for the others), without `.git*`, `.DS_Store` and editor leftovers, sorted so a build is reproducible -, reads it back with `\Nino\Archive` (it has to hold the files it was built from), puts the `preview.webp` of a theme beside it as `<kind>-<key>-<version>.webp`, and writes `<out-dir>/catalogue.json` in format 2 (see `\Nino\Catalogue` in Nino): the `applications` of `applications/` by key, the one with the most features last, above the `packages` by kind and key - what a package requires, its parts and its blocks computed from its files -, signed with `--key`. The finished document runs through `\Nino\Catalogue::parse()`, and an entry it leaves out is an error. A package that did not change gives the same bytes and its file is left alone; an archive or a picture no entry names is removed. The `catalogue.json` already in the directory is read for two things: `released` stays while an entry's `sha256` does, and `generated` stays while nothing else in the document changes - then neither `catalogue.json` nor its signature is rewritten; one of another format is not built over |
| `bin/packages.php` | What `bin/build.php` and `bin/catalogue.php` share: reading the features, the register of the components every package is read in, the files of a package, the entry of a feature and a theme and what is computed into it, the svg that loses something in a rebuild. It exits and prints nothing: a function answers its problems as sentences that name the file |
| `applications/<key>.php` | One application: an array of `key` (the file name), `name` and `description` per locale (`de_DE` and `en_US` required), `features` (keys of features of this catalogue, at least one, none twice), `next` (a path in the project with an optional anchor, no scheme, no `//`, or `null`), `start` (`starter`, `own` or `null`) and `menu` (`null` or `"folded"`; every field is written). An application is a set of features that works together and has an entry point - a kind of project, or the full installation with every feature that is no example; an addition stays a feature. The index publishes them as `applications` and the kernel's setup offers them - the kernel filters, the catalogue lists all |
| `bin/applications.php` | Reads `applications/` and holds each file to the rules above - a feature of an application follows the features it requires, and those are listed too, since the kernel sets them up in the order of the list -, for `bin/build.php` and `bin/catalogue.php` alike: it returns the applications by key, the one with the most features last, and the problems, every one naming its file. A tool that copies `bin/build.php` elsewhere copies this file with it |
| `bin/applicable.php` | `php bin/applicable.php <nino>` prints the directories of the features whose `nino` constraint the checkout's version satisfies (`\Nino\Features::satisfies()` of that checkout), one per line, and on STDERR the others with their reason (`Seo: skipped on Nino 1.3.2: needs ^1.4`). A feature written for a newer Nino claims nothing about an older one. A Nino with a Basis of its own is turned away with a sentence and status 1, before a feature is named. `bin/check.sh` and CI ask it, so the question has one answer. `bin/catalogue.php` does not ask what a Nino can run: it describes every feature of this repository |
| `bin/check.sh` | Copies every feature the checkout can run (`bin/applicable.php`) into it (`../nino` or `NINO_ROOT`), runs `bin/catalogue.php`, those features' tests - the PHP suites, then every `tests/*-js-smoke.js` with `node`, which a run where `node` is not on the path leaves out with one sentence on STDERR, its status not depending on them - and every test under `tests/` and removes the copies. The suites of a kind run side by side, as many at once as the machine has processors or as `NINO_TEST_JOBS` says, and what each says is shown whole under a line `=== <suite>`, in the order of the names. Every copied folder carries the file `.check-sh-mark`, and only folders with it are taken away, at the end and, for what a killed run left, at the start of the next run; a folder of the same name without it ends the run with a sentence and stays - unless it is empty, which a cut-off run leaves, and rmdir takes it -, `features/.htaccess` and everything outside `features/` are never touched, and `features/.check-sh.lock` (the process number) keeps a second run out - a lock of a process that is gone is taken over, a lock that is no readable file ends the run with a sentence. A Nino with a Basis of its own is turned away with a sentence |
| `bin/release.php` | A release, run by the owner in the checkout on the server with `php bin/release.php`: `bin/check.sh` (`--quick` skips it), then `bin/build.php` in the same process into the directory the web server delivers - archives, pictures, `catalogue.json`, its signature -, so nothing is copied anywhere. It reads nothing from the environment: the checkout stands at `repos/nino-features` beside `repos/nino`, the key is `keys/catalogue-key.pem` and the served directory `public/features` beside `repos/`, and `--nino`, `--out`, `--key` and `--base-url` name each where it is kept elsewhere. A run without the key or without `public/` ends with 2 before anything is built. It publishes what `main` carries, whether or not a version changed. A rehearsal is `bin/build.php` into another directory |
| `tests/keys-smoke.php` | The grammar of the text keys (section 4b) over `install/text/` and `text/` of every feature: four segments of words with no number as a name, the namespace the feature's own (`/feature/<its key>/...`, `/template/<a template of its unit>/...`), the same keys in `de_DE` and `en_US`, and `/_nino/webpage<uri>/...` only for a page the feature's own route makes, which the feature names in its `tests/catalogue.php` with the place of the route in its code; a template of a unit gives its category to `/template/<category>/...` - a file directly in `install/templates/` its name, a mail or a pdf in `install/templates/mail/` or `install/templates/pdf/` the folder and the name, `mail-<name>` and `pdf-<name>` |
| `tests/legal-smoke.php` | The sections of the privacy policy the features bring (`install/elements/privacy.php`, section 4c): named in the unit's manifest, the same sections in `*`, `de_DE` and `en_US`, ids of the feature, a position in its range (the range is the `legal` of the feature's own `tests/catalogue.php`: a feature that brings sections names one, a feature that brings none names none, and two ranges are the same or apart), only the tags and links of a field with blocks, no entity, no `[`, only placeholders Nino's Legal module replaces |
| `tests/declarations.php`, `tests/declarations-smoke.php` | What a feature tells the tests that go over every feature, in `features/<Name>/tests/catalogue.php` (an array: `legal`, `pages`, `surface`, `reading`; section 5; the example of the README is run as a feature). `declarations.php` reads the files of all features for `keys-smoke`, `legal-smoke` and `panels-smoke`, and `declarations-smoke` holds the files to their form - an array of the keys the tests read, each in its own form - with a sentence that names the file |
| `tests/docs-smoke.php` | The READMEs, `AGENTS.md` and every document in `docs/`: every relative link and anchor lands; the two guides of `docs/` are one guide (same headings, same tables, same bytes in every file block); the example theme of the guide is a theme to `\Nino\Packages::check()`, the catalogue and the build of the working theme; each sentence of the checker the guide quotes, each class it names and each limit and list of its tables is what the code gives; every word in bold is a text of the workbench |
| `tests/components-smoke.php` | What every component and group of `features/` says of itself (section 4, row `components/`): a group, a label in both languages and an icon of `\Nino\Components::ICONS` for each component, a label in both languages for each attribute, a `group.php`, a part that `\Nino\Components::partProblems()` finds nothing in and a demo for each group, and for every feature whose components are offered anywhere a block that `\Nino\Blocks` reads without `missing` - but for the features named in the test with their reason |
| `tests/pool-blocks-smoke.php` | Every block of the catalogue, in a feature's `blocks/` and in `features/ThemeLab/pool/` alike, read with no list of keys: a block to the kernel with every feature on whose parts pass the checker, its texts and labels in each language of the lab, a category and the forms its `block.json` names, a root that is one wrap of the side its category says, no source of a component of another feature that starts with `/` or `.`, a head or a foot that reads the contact details and has a form that leaves them out, and `requires` that are the features whose components its templates call, its own feature and Basis left out; no key twice; and over all blocks together: a look or an addition several blocks bring is the same in each and in the look pool, at most `BlockPool::MAX_LOOKS` words of a component, every look and addition a template names is brought, and every rule of the css of a look starts with its class |
| `tests/panels-smoke.php` | The rules of the workbench guide a test can hold (`docs/admin-ui.md` of Nino, the lines marked [T]) over the panel script of every feature - a work surface (`surface` in the feature's `tests/catalogue.php`) is let off the rules of its look, a panel that only reads (`reading`) off `say()`, and only a feature that the test releases may say either: no button, dialog or file field of its own, no `confirm()`, `alert()` or `prompt()` of the browser, `noValidate` on a form, `say()` for a success, one primary button on a bar; every `/_admin/` key a script reads is in both languages of the panel or, under `/common/`, in the kernel's texts; a panel stylesheet names no colour and only tokens of the workbench's stylesheet |
| `tests/markup-smoke.php` | Markup belongs in a template (section 4a): no class of a feature opens an html tag in a string but in the forms the rule allows and the files named in the test, with their reason; no template a visitor is sent explains itself; no file of a feature names the world of Nino 1 (`Modules\Components`, a class or token of its `Nino.css`, `Nino.ui.`, the manifest keys `components` and `stacks`, a `design/` folder) |
| `tests/language-smoke.php`, `tests/escaping-smoke.php`, `tests/manual-smoke.php` | The rules every feature shares, read over the files of `features/`: the text is English, an escape keeps what it cannot encode, the description and the manual keep the shape of an overview - the six sections of the kernel, a handle with one sentence of at most 200 characters in each language, a description of two to four sentences. They are run by `bin/check.sh` and CI like every test of `tests/`, and count only that something was read |
| `tests/manual-components-smoke.php` | Every component of every feature has an entry in the shortcodes of its manual (the call, with its attributes in the line). For Basis the entries are read against the schemas of the components: named attributes, listed values, ranges, defaults, m: and l: only on responsive attributes, and the blocks (picture only with an image slot, every variant named) |
| `tests/basis-standalone-smoke.php` | A suite of Basis started by hand, as its Usage line says, does what it does under `bin/check.sh` or says in a sentence why not and ends with 2 - a root that is no checkout, a checkout with no `features/Basis` and a kernel that carries a Basis of its own - and runs once the folder is there. Held on the suite of the demo and the script suite over a checkout of the run's own |
| `tests/check-smoke.php` | What `bin/check.sh` does with the `features/` of the checkout, run as the script runs: a repository of the run's own (the scripts, the features Probe and Basis with one test each, Probe with a JavaScript test as well) against a checkout whose `_nino`, `_admin` and `tests/` are the kernel's - a plain run, INT, TERM and HUP in the middle of the tests, a killed run and the lock it leaves, a folder of the same name without the mark, two runs at once, the JavaScript test of a feature (it runs, a red one ends the run and leaves nothing, a path without `node` is said on STDERR and the run ends with 0), and a Nino with a Basis of its own |
| `tests/applications-smoke.php` | Each application of `applications/` set up by `\Nino\Applications::place()` in a project of its own against an index of the run's own, signed and served by the stub, made of the folders of the features as they are here: Basis is placed first like the features it is required by, the other features are placed and switched on in the order of the file, a second round does nothing, and the application Website is run to the end of the wizard - the pages of the feature Theme in components, no page of the kernel's starter beside them |
| `tests/build-smoke.php` | The build tool's own test over Nino's harness: a keypair per run and a tree of its own - a copy of Basis and one of Collections as the features, an application -, a signed build into a temporary directory: the kernel reads the index whole, kind and requires are what the files say, the archive and the signature are the bytes the entries name and the kernel's reader gives back the files, a second run changes no byte and removes what no entry names, an index of another format is not built over; each thing the build refuses - a feature with a file the reader of the kernel refuses, one that does not validate, one under a category the kernel does not name, an application that breaks a rule - stops it with the path and writes nothing; the usage; the preview lists what the build would; the built feature installs through `\Nino\Catalogue` over the stub of the client |
| `tests/release-smoke.php` | `bin/release.php` end to end from a copy of the repository that stands where a server keeps it, with `--quick`, a temporary key and nothing of the environment: what a run without the key, without `public/`, with an unknown option or with a checkout that is none is told, and a run with every place named; then the first run builds every feature into `public/features` of that home and a catalogue that verifies and parses, the second changes no byte, the third after a version bump of Hello replaces its archive and leaves every other one as it was; a file the directory holds that the build does not write stays; the copy carries `applications/`, and the index lists them |
| `.github/workflows/ci.yml` | Nino `main` alone: the catalogue is format 2, and Nino 1 has no `\Nino\Packages` to build it with. The tests `bin/check.sh` runs are steps of the workflow too: the smoke tests of all the features together in one step, the JavaScript tests of the features together in one, every test of `tests/` together in one - and besides them a syntax check of every PHP and JavaScript file, Nino's `tests/features-smoke.php` with the features in place, PHPStan and ESLint - the workflow's steps are the list; `catalogue.json` kept as an artifact. A test run and nothing more: no release waits for it |
| `README.md`, `README.de.md` | The catalogue for humans, short: what it is, install, develop and test, write a feature, the release, the server, the signing key, a catalogue of your own, how a package is built and checked, format 2. English is the primary version, German the author's; both have the same structure and identical commands and paths |
| `.gitignore` | Ignores `/nino/` (a checkout placed inside rather than beside), `*.patch`, `*.pem` (a key never enters the repository) and `/public/` (a served directory built inside the checkout, where a catalogue of one's own is built with `--out public`) |
| `LICENSE`, `.editorconfig` | MIT; tabs, LF, UTF-8, the same defaults Nino uses |

There is no `catalogue.json`, no archive and no `public/` in the repository:
they are generated, by `bin/catalogue.php` and `bin/build.php`, and
`bin/release.php` builds them into the directory the web server delivers,
`public/features` beside the repositories.
Do not commit one. A signing key is never written anywhere but a place of
the owner's outside every repository.

## 4. What a feature MUST carry

Nino requires `feature.php` and `<Name>.php`, and so does this catalogue.
The manifest is stricter here, because a feature is published on its own:

| File | Requirement |
| --- | --- |
| `feature.php` | `key` (a slug), `name` (no two features may carry one, in any locale, case ignored - `bin/build.php` refuses a pair that does), `description`, `manual` (what the feature adds, which the panel draws on the Description tab of its screen, and the feature's overview, the code and the tests being its documentation: the `section => handle => line` map of Nino's [Features](https://github.com/dapeio/nino/blob/main/docs/features.md#the-manual) manual, as `features/Hello/feature.php` writes it - the handle as it is typed, every line a `locale => string` map with `en_US` and `de_DE`; the sections are shortcodes, markup, routes, panel, callbacks and install; the older prose form is read and not written), `category` (one of `\Nino\Features::CATEGORIES` of the kernel the build reads - `content`, `design` (a tool the look of the website is built with), `ui` (a component set on a page that manages no content of its own), `communication`, `marketing`, `security`, `business` and `system` - `design` and `business` only where the kernel has them; `bin/build.php` asks the kernel for the list and refuses anything else, and refuses a feature without one), `maturity` (optional: free text of at most 24 characters, a string or a `locale => string` map, drawn as a badge beside the name in the Features panel; `bin/build.php` publishes it where the manifest carries one, and a Nino that predates the key ignores it), `version` (`major.minor.patch`), `nino` (a version constraint; the floor a feature names is the Nino whose vocabulary it uses - `^1.8` for the features of Nino 1, which call the toolset of Nino 1.8 - `\Nino\Feature`, the helpers on the kernel classes, the manifest key `assets`, the renderer fallback, the browser helpers -, and `>=1.13` for `collections`, which needs the register of components; a later floor is named the day a feature uses what a later kernel brought), `requires`, `settings`, `data` - every key spelled out, even when empty, so a reader sees what the feature does not do - `maturity` and `answers` may be left out; `answers` lists the hooks `'/nino/admin/backup'` and `'/nino/admin/restore'` the feature registers a callback for, and the kernel refuses any other word in it. `assets` (optional) lists the style sheets and scripts the website needs, as virtual paths below the feature's own `assets/` directory (`/features/<Name>/assets/<name>.css`): while the feature is listed in `/nino/modules` the kernel adds each to the site's bundle, once and ahead of every `init()`, as Nino's [Features](https://github.com/dapeio/nino/blob/main/docs/features.md#assets) manual writes it. The bundle of the website holds `Nino.css`, then what the features add, then the project's `theme.css` and `style.css`; a stylesheet of a feature SHOULD NOT depend on its place among them, which is why its defaults stand in `:where()`. The manifest names no component and no stack: the keys `components` and `stacks` are not read by the kernel, and `tests/markup-smoke.php` fails a manifest that has one. A feature brings its components in folders (the row `components/` below), and each says what the Builder shows it by in its own schema: `preview`, `draws` (a tag and, where a theme addresses it by one, its class, left out only for a component that draws no element), `in` (the places it may stand) and `icon` (a Lucide icon as parts, see `THIRD-PARTY-NOTICES.md`) - `tests/components-smoke.php` reads the group, the label, the icon and the labels of the attributes. The renderer is `component<Name>()` of the feature's class; a component with nothing to compute has none. A bound in a schema (`min`, `max`, `options`) is applied by the register before the renderer runs: declare one only where the component holds the very same bound, and otherwise a plain `string`. `init()` registers a plain shortcode - one without a schema, which a tool cannot offer - through `\Nino\Feature::shortcode()`, which registers nothing where a component owns the name |
| `<Name>.php` | the runtime class `\Nino\Modules\<Name>`; `init()` registers and outputs nothing - and a class whose manifest does everything has no `init()` at all; `adminPanels()` when there is a panel; `upgrade()` when a version changes the shape of its data; a `'/nino/admin/restore'` callback when its `data/` files must merge on restore - and each hook it registers is named under `answers` in the manifest (`features/Crm/feature.php` names both hooks, `features/Design/feature.php` the restore) |
| `components/<name>/`, `groups/<group>/` | The form of Nino 2 for a component: `components/<name>/component.php` returns the schema, `template.tpl` beside it is its markup, `groups/<group>/group.php` names the group and its tokens, each of a kind, and `groups/<group>/part/part.css` is the standard part, which keeps the rule of mixing (`\Nino\Components::partProblems()`). The kernel reads, checks and registers them; the renderer is `component<Name>()` of the class. The feature's own test asks `partProblems()` of every part it ships. The folders, the register and the rule are in "A feature's components" of Nino's [developer manual](https://github.com/dapeio/nino/blob/main/docs/development.md#a-features-components); `features/Collections/` is the example |
| `Admin/Admin.php` | the panel, when there is one: `actions()`, `nav()`, `perm()`, `text()`, every action guarded with `\Nino\Admin\Admin::guardPerm()`; `assets()` named through `\Nino\Admin\Panels::relative()` so they move with the directory |
| `pool/<block>/` | the delivered blocks of the block pool (`ThemeLab` only): one folder for each block, in the form of `blocks/<block>/` of a theme, each passing `\Nino\Blocks::validate()`, and optionally `parts/<group>/part.json` (contract and looks only) with `parts/<group>/looks/<component>.<look>.css`, checked by `\Nino\Packages::check()`; the own pool of a project is data, not a file of the feature |
| `text/<locale>.php` | the panel's fills for every interface language Nino ships, `en_US` and `de_DE` |
| `templates/*.tpl` | the feature's own markup, when it draws anything: see section 4a. Not the same thing as `install/templates/`, which are the project's files, copied once |
| `install/` | the unit, when the feature ships templates, texts, routes or config defaults for the website; `install/manifest.php` in the wizard's library format |
| `install/elements/privacy.php` | the feature's section of the privacy policy, named under `elements` in the unit's manifest - **required** for a feature that processes personal data or loads something from a third party, section 4c |
| `tests/<key>-smoke.php` | optional; when present: the feature's own test over Nino's harness, section 5 |
| `tests/catalogue.php` | what the tests that go over every feature need to know about this one, as an array - `legal` (the range of its sections of the privacy policy: **required** where `install/elements/privacy.php` is), `pages` (the pages its route makes that its unit gives words to, each with the file of the feature that makes the route), `surface` and `reading` (exceptions of the panel rules, only for a feature that `tests/panels-smoke.php` releases); every key only where it applies. It is the one place a feature says it, so that a new feature changes no file the others share; no package carries it (`tests/` stays out of the archive), and `bin/check.sh` does not start it. Section 5 |

A feature with only `feature.php` and `<Name>.php` is complete. Its
overview is the `manual` of its manifest and the `hint` of its settings, and its
code and tests are its documentation;
there is no README and no changelog per feature - the history is the commit
history - and a test is optional. An agent MUST NOT add a README, a changelog
or a test to a feature that has none unless asked.

A feature MUST NOT carry a `.htaccess`, a `composer.json`, a `package.json`,
a build output or a copy of anything from `_nino/`.

## 4a. Markup belongs in a template

PHP decides **what** is shown; a template decides **what it looks like**. This is
the framework's own rule (see `AGENTS.md` section 6 in dapeio/nino) and a feature
keeps it the same way:

```php
// components/hello/template.tpl is <p class="[[class]]">[[text]]</p>
return \Nino\Components::fill( $appData, 'hello', $args, $content, [
	'[[text]]' => \Nino\Components::escape( $args['shout'] === '1' ? mb_strtoupper( $text ) : $text ),
] );
```

`features/Hello/` shows the whole of it: a component's markup is the `template.tpl`
beside its schema, the register makes the placeholders it knows (`[[class]]`, the
words of the call, one class for each attribute that is a class), and the renderer
`component<Name>()` hands `\Nino\Components::fill()` the tokens of its own, in one
pass, in which nothing a value or a token holds is read again. A piece of markup a
renderer builds with - a row, an item - is a `.tpl` in the feature's own `templates/`
(`features/Gallery/templates/gallery-item.tpl`), which `\Nino\Feature::template()`
reads through `\Nino\Filesystem` and the renderer fills with `str_replace()`, and
passes on as a token. Write none of that yourself - copy the calls. A name
a page may write and a tool should offer is a component; `\Nino\Feature::shortcode()`
registers a plain shortcode, one without a schema, and nothing where a component has
the name.

- Every value is escaped **before** it is filled in, exactly as it was when the
  markup was a string in PHP. A template has no escaping of its own.
  `\Nino\Components::escape()` does it for a value: it takes out the control
  characters html has no use for and writes `&`, `<`, `>` and both quotes as
  entities; a `[` stays one, because `\Nino\Components::fill()` reads no value it puts
  in. `\Nino\Feature::classes()` does it for the `class` argument every
  shortcode may carry.
- Where a value is escaped some other way, `htmlspecialchars()` spells out
  `ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'`, every time. Without `ENT_SUBSTITUTE` it
  answers input that is not valid UTF-8 with `''`, and a value that renders as
  nothing is a bug nobody sees; `tests/escaping-smoke.php` reads every feature
  for a call that dropped it.
- Fill the tokens that carry **built markup last**: `str_replace()` works through
  its arrays in order, so a token after them is looked for in what they put in
  as well.
- Do not explain the file inside it. A template is output - what is in it is sent
  to whoever asked for the page. The explanation belongs in the class that fills
  it. A panel's own template (`templates/panel.tpl`) is the exception, since only
  a logged-in workbench user is ever sent it.
- A text fill (`[[/feature/consent/action/save]]`) stays in the template; the kernel resolves it
  when the result is rendered. That is the point of keeping the markup whole.

Three shapes MAY carry markup in PHP, and nothing else:

1. **A one-line fragment with `[[tokens]]`, declared once as a named property** at
   the top of the class, never built inside a method -
   `\Nino\Modules\Navigation::$html` is the shape to copy;
   `features/Collections/Collections.php` is the one in this repository.
2. **An icon**, which is geometry rather than a view, and what the panel contract
   asks for as a string (`Admin::icon()`).
3. **A last-resort fallback** for when no template can be read at all.

One thing that looks like an exception and is not: a **document format** built
from data (`sitemap.xml` in `features/Seo/`) is a serialisation rather than a
view. It says so where the markup is.

`tests/markup-smoke.php` holds the whole catalogue to this: it reads every
feature class and fails on a string that opens an html tag, unless it is one of
the three forms above or its file is one of the named exceptions in the test's
`MARKUP_ALLOWED` list - which carries the reason beside the path and the number
of strings. An exception that stops being needed fails it too, so the list
cannot outlive what it was for. Adding a file to that list is a decision to
argue for in the completion report, not a way to make the check pass.

## 4b. Text keys

A text key a feature ships has the form every key of Nino has (see
[the key grammar](https://github.com/dapeio/nino/blob/main/docs/development.md#the-key-grammar)
of Nino's developer manual and Nino's `AGENTS.md`):
`/<namespace>/<category>/<part>/<name>`, four segments, each of lower-case
words joined by hyphens (`[a-z0-9]+(-[a-z0-9]+)*`), in English, with no
language in them and no number as a name.

- **`/feature/<key>/<part>/<name>`** is a word of the feature's own function:
  what its code or its internal `templates/` print, set at request time or choose
  from a fixed set. `<key>` is the `key` of the manifest (`/feature/consent/action/save`).
  What the class fills at request time has no stored value and sits on the
  unit's `blacklist`. A word the code chooses between - the unit of a countdown,
  the outcome of a signup - belongs to the feature even where a template
  shows it, because that template is the project's to replace.
- **`/template/<category>/<part>/<name>`** is a word one template of the unit reads
  literally. `<category>` is the file name of that template without `.tpl`, prefix and
  all: `page-hello.tpl` is `page-hello`. The kernel gives a category to the files
  directly in `templates/` only; for a mail or a pdf the unit keeps in a folder
  (`install/templates/mail/<name>.tpl`, `install/templates/pdf/<name>.tpl`) the
  category is the folder and the name, `mail-<name>` and `pdf-<name>`, which is
  also what a file `mail-<name>.tpl` directly in `templates/` would be - so the two
  are never both there. A folder of another name has no words of its own. A word more than one template reads is
  `/template/common/...` and the kernel's base unit delivers it - a feature reads it,
  and writes none (`/template/common/form/email` is the email field's label
  everywhere).
- **A feature delivers no `/project`, no `/module`, no `/_nino` and no
  `/template/common`**, and reads them as it likes. The words of its panel are
  `/_admin/...`, in `text/`, and stay as they are. One narrow exception: the
  details of a page the feature's own routes make, `/_nino/webpage<uri>/name`,
  `/title` and `/description` of an Element-URI the feature chooses and keeps
  for itself - Posts brings them for the list page of its default section, as
  Nino's Legal module does for its two pages - or that page's `<title>` is the
  key as it stands until a project has written one. They are added where the
  project has none and never replace a word it wrote; the page of a library
  template is the project's to name and stays out. The feature names the page,
  its uri and the place of the route in its code under `pages` in its
  `tests/catalogue.php` (section 5), and `tests/keys-smoke.php` fails a page a
  unit names that no feature declares, and a declaration no unit uses.
- **A list** with one word per entry has the identifier in the name
  (`/feature/modeswitch/mode/dark`); with several words per entry it is in the
  part (`/feature/consent/category-necessary/name`). A key is put together only
  from a whole segment or from the identifier at the end of such a part, and the
  feature's own test renders the words that can appear.
- **A Design frame** is the project's `frame-header.tpl` or `frame-footer.tpl`
  once applied, so it reads `/template/frame-header/...` and
  `/template/frame-footer/...`, which the base unit delivers; the Builder's
  keys are `/template/<the page template's name>/<section>/<name>`.
- **The project's text is in `/text`.** A feature that reads the text files
  reads `/text/global.php` and `/text/<locale>.php` - where the Text panel
  writes - and never `$appData['/nino/locales/textfiles']`, which Nino reads
  nowhere and keeps in its defaults only until 2.0.

`tests/keys-smoke.php` holds the keys a feature ships to this. A form that is
renamed in Nino is renamed here, in code, templates, texts and documents, in the
same change.

## 4c. The privacy policy section

A feature that processes personal data - it stores something about a visitor,
sets a cookie, counts by address - or loads something from a third party
brings its section of the privacy policy: `install/elements/privacy.php`,
named under `elements` in its unit's manifest (`install/manifest.php`, which a
feature with nothing else to install carries just for this). Nino 1.4's Legal
module shows it in the type `privacy`; an older Nino ignores the key, so no
`nino` constraint changes for it. The file and its form are in Nino's
[feature manual](https://github.com/dapeio/nino/blob/main/docs/features.md#the-install-unit),
with the section of `features/Hello/` as its example; what this catalogue adds:

- **Add-only, and never a type.** The file has the buckets `*`, `de_DE` and
  `en_US` and nothing else - no `model`, no `title`. `\Nino\Elements::seed()`
  adds a section that is not there and never replaces one, so a section an
  editor changed stays and one deleted for good does not come back.
- **Ids and positions.** An id is the feature's `key` or the key and a name
  (`embed`, `embed-youtube`), the same in all three buckets. `order` is a
  position in the range of what the section is about: cookies and consent
  400-499, contact, forms and mail 500-599, statistics 600-699, embedded
  content 700-799, further features 800-899 - the module keeps 100-399 and
  900-999, and has sections at 400, 410, 500 and 510, so those two ranges are
  shared with it. A feature names its own range as `legal` in its `tests/catalogue.php`
  (section 5), between 400 and 899 and either the same as another feature's or
  apart from it; `tests/legal-smoke.php` reads the ranges of all features, so a
  new feature adds no row to a file the others share.
- **Own words, German and English.** No sentence from a generator of legal
  texts or from a provider's privacy policy: a source line would be needed
  then. German addresses the reader as Du, capitalised. State only what the
  code does - the name and lifetime of a cookie, what is stored, for how long,
  which host is called - and let a placeholder name a fact of the website
  (`#/project/company/contact/email#`, only keys below `/project/company/` and
  `/project/website/general/`). Check every statement of fact against the code
  when you write it, and against the provider's own page for a provider.
- **The form the field gives.** The text is already what the sanitizer returns
  for a field with `blocks`: `p`, `br`, `ul`, `ol`, `li`, `strong`, `em` and
  `a`, a link only to `#privacy-<id>` or `https://`, no `&`, no entity, no `[`
  - or the form in the Elements panel reports an untouched section as unsaved.
- **Numbers from settings.** A section may name the default of a setting (180
  days, seven days). Whoever changes the value changes the section; the setting's
  `hint` says so, or - for a `config.php` key such as
  `/nino/newsletter/pending-days` - the manual's `elements/privacy.php` line.
- **The manual** names the file under `install` and says, in every feature
  that has one, that the section is a starting point and no legal advice. The
  notice in full is in Nino's `docs/setup.md` ("Modules").
- **No dependency on the module.** A feature does not require `Legal`: the
  `elements` key is read by a Nino that has it and ignored by one that does
  not. What a feature does with the module itself - Consent's button, which a
  listener on `/nino/legal/section` appends to its own section, and its link
  to `\Nino\Modules\Legal::url()` - sits behind `class_exists()`, never
  `method_exists()`, which PHPStan reports as always false on a Nino without
  the class and as always true on one with it.

`tests/legal-smoke.php` holds the files to this.

## 4d. The widths a stylesheet answers to

A stylesheet a visitor is sent holds the same line as `Nino.css`: three steps and
four thresholds, written "from a width" and mobile first.

- **Steps.** A phone under 768 px, a tablet from 768 px, a desktop from 1024 px.
- **Thresholds.** 640, 768, 1024 and 1280 px, in px. No other number, no `rem` or
  `em`, no fraction of a pixel (`767.98px`), no 900 px.
- **Direction.** `min-width`, always. The rule outside a query is the phone's; a
  wider step sets what differs. A rule that is written "up to a width" is turned
  round: its values move out of the query, and the query from the next
  threshold up gives back what the cascade had there before, so that every
  width computes the same style as before. `max-width`, a range and a negation (`not (min-width: …)`) are not
  written, and neither is a query on the device's width.

A query on anything but the width - the pointer, the motion, the colour scheme -
stays as it is. The stylesheets of the workbench (`assets/admin.css` of a
feature) follow the workbench of the kernel and are not these.

The line holds in every `.css`, `.php`, `.tpl`, `.html`, `.svg`, `.js` and `.mjs` file
of a feature - but for the workbench's own `assets/admin.css` and
`assets/admin.js` - wherever a browser is asked for the width: `@media`,
`@import` with a query, `@custom-media`, the `media` and `sizes` attributes of a
tag, the `media` property of a link, `matchMedia`. A container query
(`@container`) asks the width of a box and not of the window; it is no
breakpoint of the page and is not held to the line. A condition that php or a
script puts together from parts draws its widths from one constant or table of
the code, which holds 640, 768, 1024 and 1280 and nothing else. No test reads
this rule; a review does.

## 4e. Themes

A theme is a folder of plain files that styles the components of a website; the guide [Writing a theme](docs/themes.md) (German: [docs/themes.de.md](docs/themes.de.md)) is its documentation, and `tests/docs-smoke.php` holds it to the code: a change to a limit, a class, a sentence of the checker or a word of the workbench that the guide names is made in the guide in the same change. A feature that brings components makes its group themeable by this, and `features/Hello/` is the pattern:

- each component of the group names it: `'group' => '<group>'` in `components/<name>/component.php`;
- `groups/<group>/group.php` gives the label of the group and its tokens, each with a name `<component>.<name>`, a kind and a label in both languages;
- `groups/<group>/part/part.css` is the standard part: the defaults of the tokens in the first `:root` rule, then rules for the classes of the group's own components, reading the tokens of the group, of the page (`--page-*`) and of the brand (`--brand-*`); `\Nino\Components::partProblems()` finds nothing in it;
- `groups/<group>/demo.tpl` is the piece of a page the Theme lab draws to show the tokens, and `blocks/<name>/` brings blocks made of the components of Basis and the group's own (optional);
- a theme then names the group in `parts/<group>/part.json` with the contract `<feature key>@<constraint>`, which the checker holds to the feature that owns the group.

A look of the group that colours a surface names a `ground` and needs a component with the attribute `ground`; its class is `<component>--look-<look>`, written by the kernel, so the renderer of a component writes none of it. A feature that sets a class for a look itself, or reads the files of a theme, is wrong: the kernel does both.

## 5. How a test is written

A feature's test is a standalone script over Nino's `tests/harness.php`,
the way every Nino smoke test is. It lives in the feature's own `tests/`,
travels with it, and has to run from two places: inside a project's
`features/`, three levels below the checkout, and inside this repository,
against whatever checkout `NINO_ROOT` names. The first lines are therefore
always:

```php
$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';
```

`NINO_FEATURES_DIR` MUST be defined before the harness loads the kernel: the
autoloader and `\Nino\Features::dir()` read the same constant, so the
directory the feature actually sits in is the one that serves its class -
wherever `NINO_ROOT` points. The `defined()` guard keeps a constant that
was defined before the test was included, instead of failing on a redefinition.

The harness provides nine helpers: `check( $label, $condition )`,
`ninoSandbox( $name )` (a fresh isolated project directory in `$appData`, two
locales, no modules), `ninoSandboxDir( $appData )`, `ninoWarnings()` (the warnings
recorded since the last call - assert on a warning you expect rather than
scrolling past it), `ninoErrors( $run )` (every error one call raises, the level
with it), `ninoCall( $appData, $target, $data, $action )` (one workbench request
as a panel method sees it, answered as `[ status, body, request ]`),
`ninoUser( $appData, $mail, $perms )` (an account that exists and is signed in),
`ninoVisit( $appData, $uri )` (one request of the site through
`Http::request()`, no route resolved and nothing rendered) and
`ninoDone( $appData )` (the summary, the sandbox removed, the exit status).
Test the visible contract: the manifest validates, activation lists the
class and records the version, the unit's files land add-only, the routes
and the panel's actions answer with the right status and body, the panel is
present while the feature is active and absent after, deactivation keeps
what the project has. `features/Hello/tests/hello-smoke.php` is the
reference, with `hello-js-smoke.js` beside it.

A panel's script is tested in `tests/<key>-js-smoke.js`, as that one is:
`check()`, `done()`, `load()`, `element()` and `documentOf()` come from the
`tests/harness.js` of the checkout (`NINO_ROOT`, or three levels up), and
`load()` runs `_admin/assets/Nino.admin.js` and the feature's own script over a
stand-in for `Nino` that keeps the requests. `load()` reads from the root of the
checkout, so a feature outside it names its script as `path.relative( root, ... )`.
`bin/check.sh` and CI run every `tests/*-js-smoke.js` of the features after
the PHP suites (`bin/check.sh` only where `node` is on the path); the PHP test
beside it may run the script as well, where `node` is on the path. The
JavaScript tests of the other features carry a stand-in of their own and run
with any Nino.

A test holds structure and function, never content: a wording of `text/`, a value
or a declaration of a stylesheet, the markup of a delivered template beyond what
a script or the kernel reads, a sentence of a guide, and the list of what a
folder delivers - the blocks and looks of a pool, the components of a group -
change without an edit of a test. So a test holds no literal of them: it
compares with the value the feature's own file holds for the key, states a rule
over everything a folder holds instead of naming what it holds, and asks the
behaviour through the public flow instead of reading the source for a spelling.
What a script, the kernel or another feature reads - an id, a class a script
toggles, a route, a status, an error `code`, a text key - is structure and is
pinned. Nino's guide has the rule in full
([Tests and validation](https://github.com/dapeio/nino/blob/main/AGENTS.md#10-tests-and-validation)).
A loop that looks for a race takes its rounds from `ninoRounds( $few, $many )`
of the harness, and a test that needs another process to hold a lock holds it
until it is told to let go, never for a length of time; a suite that holds the
database of the CRM sets `./crm/db/wait` on its requests, so that a connection
waits a second for the lock and not the five of a site.

What the tests that go over every feature (`tests/legal-smoke.php`, `tests/keys-smoke.php`, `tests/panels-smoke.php`) need to know of a feature, the feature says itself, in `features/<Name>/tests/catalogue.php`. The file returns an array, and every key is there only where it applies; this is the whole file of a feature that brings a section of the privacy policy and a page of its own:

<!-- catalogue-example -->
```php
<?php
declare(strict_types=1);

return [
	'legal' => [ 500, 599 ],
	'pages' => [ '/hello' => 'Hello.php' ],
];
```

`legal` is the first and the last position of the sections the feature brings in `install/elements/privacy.php` (section 4c): the range of what the section is about, even where another feature has it, and a position no other feature has. `pages` is each page the feature makes with a route of its own and gives words to under `/_nino/webpage<uri>/...` (section 4b), and the file of the feature in which the route is made: the test looks in the code of that php file - a comment is none; `feature.php` and anything under `tests/` are not the file that makes a route - for `'uri' => '<uri>'`; an address that is built names the constant that holds the Element-URI itself, defined there with `const` - `[ 'Posts.php', 'INDEX_URI' ]` - and, for a format, the constant that fills it - `[ 'Posts.php', 'INDEX_URI', [ 'Sections/Sections.php', 'DEFAULT_KEY' ] ]`. A file outside the folder of the feature is refused. A mail or a pdf the unit keeps in `install/templates/mail/` or `pdf/` is named by the unit under `templates` (`'mail/welcome.tpl'`), since the kernel copies only what the unit names. Every script and stylesheet that a class of the feature hands to `\Nino\Admin\Panels::relative()` is a panel script for the rules of `tests/panels-smoke.php`, not only `assets/admin.js`. `surface` and `reading` are exceptions and not statements of fact: `surface` says that `assets/admin.js` and `assets/admin.css` are a work surface or a surface of their own, which the rules of the look of a panel (a button or dialog of its own, one primary button on a bar, colours and tokens of the stylesheet) do not hold; `reading` says that the panel only reads and so never says a success. A feature may say one only where `tests/panels-smoke.php` lists it as released, and the rules of the browser's dialogs, of `noValidate` and of the words in both languages hold for every panel script. The tests hold the file to what the feature has: a range without a section and a section without a range are as red as a page without a route, and each sentence names the file to change. A new feature needs no change in a file of `tests/`. `tests/declarations.php` reads the files and `tests/declarations-smoke.php` holds them to their form.

Run one test directly, or all of them:

```bash
NINO_ROOT=../nino php features/Hello/tests/hello-smoke.php
bin/check.sh
```

PHPStan excludes `features/*/tests/*` in Nino's `phpstan.neon`: a test is a
script, not product code.

## 6. Delivery policy

Repository-owner delivery policy: do not create a commit and do not push -
here, in [dapeio/nino](https://github.com/dapeio/nino) or in
dapeio/nino-webfonts. Deliver the changes as a named `.patch` file - a plain
`git diff --binary` against the requested base, verified with
`git apply --check` in a clean checkout of that base - unless the user
explicitly asks only for an inline answer. A commit in a throwaway clone, made
only to cut the patch as `git diff --binary <base>..<tip>`, is a tool and not a
commit on the repository; the owner applies the patch, commits it and pushes.
The plans and the queue of delivered patches are kept in dapeio/nino-agents;
the roles that make a patch are section 2 of Nino's `AGENTS.md`. A request to "implement", "finish", "release" or "apply" is not
permission to commit or to tag. `.gitignore` ignores `*.patch`, so a patch
written into the repository is never picked up by mistake.

A release is `bin/release.php`, run by the owner in the checkout on the
server: it publishes what `main` carries, so a feature that changed reaches new
installations with the next run, whether or not its `version` changed. A
version is raised when installed projects should be offered the update. An
agent prepares a release (the version where one is meant to go out,
`bin/check.sh`) and stops: it never runs the script, never creates or pushes
a tag - there are none - and never raises a version that is not meant to go
out with the next run.

## 7. What belongs in Nino instead

This repository holds features and the tooling to publish them. It does not
hold Nino. Take these to a change in dapeio/nino, and say so in the report
rather than working around them here:

- a change to the kernel, to `\Nino\Features`, to the autoloader or to
  `tests/harness.php`;
- a change to the Features panel - its actions, its form, what it lists;
- a change to the feature contract - the manifest keys, the settings types,
  the lifecycle, the unit format; `docs/features.md` and
  `tests/features-smoke.php` live there;
- a workbench screen every project has regardless of its features (that is
  a module under `_admin/Nino/Modules/`), a kernel module, an installer unit
  for the wizard;
- the download, the signature check and what a catalogue entry has to
  say: that is `\Nino\Catalogue` in Nino, and its `parse()` is the contract
  `bin/build.php` writes to. A new field or a new format goes to Nino first;
  the builder and `tests/build-smoke.php` follow. What lives here is the
  publishing side - `bin/build.php`, `bin/release.php`, `tests/build-smoke.php`,
  `tests/release-smoke.php` - and nothing here makes a network request:
  `bin/release.php` builds into the directory the web server delivers.

A feature that needs a kernel capability it does not have is blocked, not
patched: report the gap, do not copy kernel code into the feature.

## 8. Completion report format

Report changed files, the behaviour before and after, every command run
with its result (`bin/check.sh` at least - which includes
`tests/build-smoke.php` - and against which
checkout), and any remaining limitation - a Nino version the feature
no longer runs on, a template a project has to copy by hand, a test that
does not exist yet. Name the patch file.
