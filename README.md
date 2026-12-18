# Nino Features

**Language:** English · [Deutsch](README.de.md)

The feature catalogue of [Nino](https://github.com/dapeio/nino): the features a Nino project can install, one per directory below `features/`, each with its own version. The catalogue itself is the list - [features.getnino.de](https://features.getnino.de/catalogue.json) serves it, and the Features panel of a project reads it.

## What this catalogue is

A Nino checkout ships no feature. Whatever a project needs beyond the kernel - a newsletter, a search - arrives as a **feature**: a directory with a runtime class, a workbench panel when it has one, an install unit with templates and texts, and a manifest `feature.php` that says what it is, which Nino version it was written for and which settings it offers. What a feature has to deliver is the [Features](https://github.com/dapeio/nino/blob/main/docs/features.md) contract in Nino; every feature here follows it.

`features/<Name>/` is exactly what lands in a project. The repository does nothing over the network: it is a set of files you clone or copy, and the source of what features.getnino.de serves as signed archives. What `main` carries is what the catalogue lists, see [A release](#a-release).

A feature is documented in its manifest: the `manual` in `feature.php` is what the Features panel shows on the Description tab, and the `hint` of a setting is what the form says beside it. A theme has a guide of its own, [Writing a theme](docs/themes.md). The history of a feature is the commit history.

Beside the features the catalogue publishes one kind of package that holds no code: a **theme** (`theme/<key>/`: `theme.json` with its key, version, name, description, license and brand, a part for the page - `parts/page/part.json`, its `contract` and the values of its tokens and nothing else - and a part for each group of components - `parts/<group>/part.json` with its `contract`, tokens, looks and standard look, its `part.css`, and one file `looks/<component>.<look>.css` for each look of its own; a look that colours a surface names the `ground` it is drawn on - a `theme.css`, blocks of its own, each with variants (`variants/<name>.tpl`), a `preview.webp`, a `LICENSE.txt` and a `README.md`; a part and a block say in `source` where they were taken from). It is installed below `private/packages/`, which no web server delivers, by the same function that holds it to the rules at the build: nothing of what a project runs is in it but data. [Writing a theme](docs/themes.md) shows a whole theme and the ways to make, save, move and activate one; [how it is built and checked](#how-a-package-is-built-and-checked) is below.

Beside the features, the catalogue lists a few **applications** - named sets of features that work together, with a place to start in, see [Write an application](#write-an-application).

## Install a feature

A feature is not installed; it is dropped in and switched on:

1. Copy `features/<Name>/` from this repository into your project's `features/` - as a whole, under the same directory name. The name is the class name: `features/Newsletter/Newsletter.php` is `\Nino\Modules\Newsletter`. A project that reads the catalogue installs from the Features panel instead.
2. Sign in to `/_admin` and open **Features** in the System group. The panel asks for the developer permission `/_admin/features/manage`. It lists every directory with a valid manifest, switched on or not, with its version and with whatever stands in the way of an activation - a Nino version the feature was not written for, a missing PHP extension, a required feature that is not there.
3. **Activate.** That applies the feature's install unit without overwriting anything your project already has, lists the class in `/nino/modules` and records the version under `/nino/features` in `config.php`.

A feature that builds its pages from the components of another says so under `requires` in its manifest, and **Activate** switches the required feature on with it - which has to be in the project's `features/` already. Most features of this catalogue require **Basis**, `features/Basis/`: the header, footer, section, button, image and text components with their groups and blocks, the standard look of a page and the script of its menu. It is a feature like the others: a project that uses one of them has Basis in its `features/`, unless the kernel it runs on still delivers Basis itself - then Basis comes from the kernel and nothing below `features/` is needed (see below).

A panel a feature brings appears with the next load of the workbench, in the rail's Features group. The roles tab of the Users panel offers its permission under that group, and the **Editor** role does not receive it by itself.

**Update:** replace `features/<Name>/` with the new release and press **Update** in the Features panel. The panel offers it as soon as the manifest names a different version than the recorded one; the unit adds what is new and leaves everything the project has edited as it is. **Deactivate** removes the class from `/nino/modules` and nothing else - settings, data, copied templates and texts stay.

**Security:** everything below `features/` is server-side source. The Nino checkout ships `features/.htaccess`, which denies the tree; a web server that does not read `.htaccess` needs the equivalent rule, see [Deployment](https://github.com/dapeio/nino/blob/main/docs/deployment.md) in Nino.

## Develop and test

A feature's tests run against a Nino checkout. Clone Nino beside this repository - `bin/check.sh` expects it at `../nino`, or wherever `NINO_ROOT` points:

```bash
git clone https://github.com/dapeio/nino.git ../nino
bin/check.sh
NINO_ROOT=/path/to/nino bin/check.sh
```

`bin/check.sh` copies every feature the checkout can run into the checkout's `features/` - the same layout a project has -, validates every manifest through `bin/catalogue.php`, runs those features' own tests - the PHP ones, then their JavaScript tests (`tests/*-js-smoke.js`) where `node` is on the path, which a run without it says in one sentence and goes on - and removes the copies; then it runs every test of this repository under `tests/`. A red suite ends no run: every suite runs, and at the end the run names each red one on stderr by its path and ends with 1 - CI does the same in each of its steps, and a red step stops none after it. The suites of a kind run side by side, as many at once as the machine has processors (`NINO_TEST_JOBS=1`: one at a time). A feature written for a newer Nino than the checkout is listed with its reason and left out (`bin/applicable.php` decides).

Basis is a feature like every other one in this repository. A Nino that carries a Basis of its own - as a module, `_nino/Nino/Modules/Basis` - is not one the catalogue runs on: `bin/check.sh`, `bin/applicable.php`, `bin/catalogue.php` and `bin/build.php` end with a sentence that says so, and nothing is copied. `bin/check.sh` marks every folder it copies into `features/` with a file `.check-sh-mark`, takes away only marked folders - at the end, and what a run that was cut off left at the start of the next -, ends with a sentence where a folder of the same name without the mark is there (an empty one is taken away with rmdir), and keeps one run per checkout by a lock in `features/.check-sh.lock`.

A single test runs directly too:

```bash
NINO_ROOT=../nino php features/Hello/tests/hello-smoke.php
```

`bin/catalogue.php` prints what the catalogue would list as JSON - the applications included -, without an archive and without a signature. CI (`.github/workflows/ci.yml`) runs the same tests against Nino's `main` - the catalogue of format 2 is read by Nino 2 alone, and Nino 1 has no packages to read it with -, plus a syntax check, Nino's own contract test, PHPStan and ESLint over `features/`. Nothing waits for it: it is a convenience.

## Write a feature

The manual [Developing a feature](https://github.com/dapeio/nino/blob/main/docs/features.md) in Nino walks a feature from its first file to its test and describes the contract behind it. `features/Hello/` is the complete example of that manual, written to be copied: copy it, then rename the directory, the `key` in `feature.php` and the class `\Nino\Modules\Hello` so the three agree.

```text
features/<Name>/
├── feature.php              the manifest: key, name, description, manual, category, version, nino, requires, settings, data, assets
├── <Name>.php               the runtime class \Nino\Modules\<Name>
├── Admin/Admin.php          the panel, when there is one
├── assets/ install/ text/ templates/   when the feature needs them
└── tests/                   <key>-smoke.php, a test, when you want one; catalogue.php, what the shared tests of this repository need to know of the feature
```

Required are `feature.php` and `<Name>.php`. The manifest's `manual` is the documentation: a `section => handle => line` map - shortcodes, markup, routes, panel, callbacks, install - with the handle as somebody types it and a line in German and English beside it. A test is welcome and never required. The rules that stay, because tests check them, are in [AGENTS.md](AGENTS.md): no markup in PHP, English in code, escaping, the text key grammar, and a section of the privacy policy for a feature that processes personal data. A stylesheet answers to the width in one way: three steps - a phone under 768 px, a tablet from 768 px, a desktop from 1024 px -, four thresholds - 640, 768, 1024 and 1280 px - and always `min-width`, so that a rule is the phone's until a wider step sets it otherwise.

`category` is one of the kernel's `\Nino\Features::CATEGORIES` - `bin/build.php` asks the Nino checkout it runs against, so the list is that kernel's - and no two features carry the same `name` in any locale; `bin/build.php` refuses both.

The tests under `tests/` that go over every feature read what a feature tells them about itself from the feature: `features/<Name>/tests/catalogue.php` returns an array, and a new feature changes no file the others share. It stays in `tests/`, so no package carries it, and `bin/check.sh` does not start it. Every key is there only where it applies; this is the whole file of a feature that brings a section of the privacy policy and a page of its own:

<!-- catalogue-example -->
```php
<?php
declare(strict_types=1);

return [
	'legal' => [ 500, 599 ],
	'pages' => [ '/hello' => 'Hello.php' ],
];
```

`legal` is the first and the last position of the sections in `install/elements/privacy.php`: the range in which a section of that kind stands - cookies and consent 400-499, contact, forms and mail 500-599, statistics 600-699, embedded content 700-799, further features 800-899 - even where another feature has it already, and a position no other feature has. `pages` names each page that the unit gives words to under `/_nino/webpage<uri>/...` and the file of the feature in which its route is made: the test looks in the code of that php file - a comment is none, and neither `feature.php` nor anything under `tests/` is the file that makes a route - for `'uri' => '/hello'`. An address that is built names the constant that holds the Element-URI itself, defined there with `const`, `[ 'Posts.php', 'INDEX_URI' ]`, or with a format and the constant that fills it, `[ 'Posts.php', 'INDEX_URI', [ 'Sections/Sections.php', 'DEFAULT_KEY' ] ]`; a file outside the folder of the feature is refused. A panel that is a work surface or only reads can say `'surface' => 'the reason'` or `'reading' => 'the reason'`, and is let off the rules of its look or of its success message only where `tests/panels-smoke.php` has released the feature. A missing or a wrong entry is red, and the sentence names the file. The words of a mail or a pdf the unit keeps in `install/templates/mail/` or `install/templates/pdf/` are `/template/mail-<name>/...` and `/template/pdf-<name>/...`, and no other feature has a template of that name; the unit names such a template under `templates` (`'templates' => [ 'mail/welcome.tpl' ]`), since the kernel copies only what the unit names. A section of the privacy policy has the id of the feature or the key and a name, and the form that section 4c of AGENTS.md gives; the `name` of a feature is the name of no other feature in any language. A script that a class of the feature hands to `\Nino\Admin\Panels::relative()` is held to the panel rules like `assets/admin.js`.

## Write an application

An **application** is a named set of features that work only together, with a place to start in - a website, a blog. The measure is that: it works only as a set and it has an entry point. An addition such as media or statistics stays a single feature, found in the Features panel. The catalogue lists few applications on purpose: a door into a kind of project, not a collection of combinations. The index carries them so that a kernel's setup can offer them; which of them an installation offers is the kernel's decision, as for the features.

An application is one file, `applications/<key>.php`, that returns an array. Every field is written:

```php
return [
	'key'					=> 'website',
	'name'				=> [ 'en_US' => 'Website', 'de_DE' => 'Webseite' ],
	'description'	=> [ 'en_US' => '...', 'de_DE' => '...' ],
	'features'		=> [ 'basis', 'builder', 'consent' ],
	'next'				=> '/_admin/#dashboard',
	'start'				=> 'starter',
	'menu'				=> null,
];
```

| Field | What it says |
| --- | --- |
| `key` | a slug, the file name without `.php` |
| `name`, `description` | a text per locale, `de_DE` and `en_US` required; no two applications share a name |
| `features` | the keys of features of this catalogue, at least one, none twice; the kernel sets them up in this order, so a feature follows the features it requires, and those are listed too |
| `next` | the path in the project the setup leads to, with an optional anchor - `/_admin/#builder`, the workbench panel by its uri - or `null`; no scheme, no `//` |
| `start` | who provides the start page: `starter` (the kernel's starter pages), `own` (a feature of the application brings it) or `null` (no statement). Applications with a `start` exclude one another |
| `menu` | `"folded"` where the workbench opens on the `next` panel with its menu folded, or `null` for the menu as it is. The index carries the field only where it is `"folded"`; a kernel that does not know it ignores it |

The start page of an application with `start: own` is the work of one of its features. The application Website lists `design` and `theme` right behind `basis`: the install unit of the feature Theme puts the header and the footer, the start page, the contact page and the 404 page into the project in the components of Basis, with their words in English and German, a picture place for the title area and the routes with their menus, and the theme Nino as a delivery into `private/data/theme/start/`, which the feature takes as the working theme `private/data/theme/current/` where the project has none and removes where it has one; the setup of the kernel writes no page of its own beside them. The unit says `whenNoPages`: switched on alone in a project that has a page already it places nothing, and in a project without a page - a 404 page alone is none - it places the whole start of a site; the pages are the project's from then on, and switching the feature off or removing it leaves them as they are. The application Blog is the Website and its posts and provides the start page the same way.

`bin/build.php` holds every application to this, and one that breaks a rule stops the build with a message naming its file. `bin/catalogue.php` lists them above the features. The index lists the applications by key, the one with the most features last: today `blog` and `website`.

## A release

A release is `php bin/release.php`, run by the owner in the checkout on the server. The catalogue is what `main` carries: every run builds every feature into the directory the web server delivers, and a feature that did not change gives the same bytes, so nothing a project sees moves.

```bash
git pull
php bin/release.php
```

It runs `bin/check.sh` first (`--quick` skips it), then `bin/build.php` in the same process builds every archive and the picture of every theme into the served directory, writes `catalogue.json` and signs it; every file lands whole, by rename. It reads nothing from the environment: what a run needs is where [the server](#the-server) keeps it, and each place is an option where it is kept elsewhere - `--nino` the Nino checkout (default `../nino`), `--out` the served directory (default `../../public/features`), `--key` the private key (default `../../keys/catalogue-key.pem`) and `--base-url` where the directory is served from (default `https://features.getnino.de`). A run without the key or without `public/` ends before anything is built and names what is missing. A rehearsal is the build into another directory: `php bin/build.php ../nino /tmp/rehearsal`.

The gate copies the features into the Nino checkout for its run and takes them out again, and it turns away a checkout that already holds one of them as its own. A checkout that is also a running project - one that installed features of the catalogue - is therefore no checkout to test against: run the gate against a clean one (`--nino`), or elsewhere, and release with `--quick`.

There is one entry per package, the version of its manifest, or `theme.json`, and no tag. A change without a new `version` reaches new installations, not existing ones: the Features panel offers an update from the catalogue only for a higher version. So `version` is raised when installed projects should be offered the update.

## The server

Php on the command line - a release is a php script and needs no other tool but `sh` for the gate - and a web server that delivers one directory as static files over https. An ordinary web space will do. The repositories, the key and the served directory stand beside one another:

```
repos/nino/              the Nino checkout the release tests and builds against
repos/nino-features/     this repository
keys/catalogue-key.pem   the private key, outside every repository and outside what the web server delivers
public/features/         what https://features.getnino.de delivers
```

The document root of `features.getnino.de` is `public/features`, so the catalogue is `https://features.getnino.de/catalogue.json`, and neither a repository nor a key is below anything the web server delivers. `public/` is made once, by hand; the release makes `features/` below it. A file that is not there answers **404**. The catalogue needs no PHP behind the web server, no upload and no configuration beyond the document root. The kernel reads the bytes, whatever content type the server names for them. A server elsewhere is given the directory by whatever moves files to it.

## The signing key

The key pair is made once, offline, and the private half never enters a repository (`.gitignore` refuses `*.pem`):

```bash
openssl ecparam -name prime256v1 -genkey -noout -out catalogue-key.pem
openssl ec -in catalogue-key.pem -pubout -out catalogue-key.pub.pem
```

Keep `catalogue-key.pem` in a safe place outside every repository, with a copy. `catalogue-key.pub.pem` is public: it is what Nino ships as `\Nino\Catalogue::PUBLIC_KEY`, and what a project that reads a catalogue of its own puts under `/nino/catalogue/key` in `config.php`. An empty key accepts no catalogue at all. A new key pair means a new public key in Nino - a catalogue signed with the new key is refused by every kernel that still carries the old one.

## A catalogue of your own

`bin/release.php` works for any set of features - a fork of this repository - with your own `--base-url`, your own `--key` and a web server that delivers the directory `--out` names. `bin/build.php` alone builds the same files into a directory:

```bash
php bin/build.php ../nino public --base-url https://example.org/features
openssl dgst -sha256 -sign catalogue-key.pem public/catalogue.json | base64 -w0 > public/catalogue.json.sig
```

Without `--key` it writes no signature and prints that one-liner; with `--key catalogue-key.pem` it signs itself and verifies the signature with the public half before it exits. Upload the directory to `https://example.org/features/` and point a project there: `/nino/catalogue/url` names the catalogue's url, `/nino/catalogue/key` its public key, both in `config.php`.

## How a package is built and checked

`bin/build.php` reads `features/<Name>/`, and `theme/<key>/` through the kernel of a Nino checkout and stops at the first thing the kernel would refuse, with the path of the file and a sentence, before it writes anything:

- every package is held to the rules the kernel installs it by, with the same function - `\Nino\Packages::check()` - over the files of its folder, in the register of the components of every feature of this repository, so that every group a part names is read for what it is. A theme holds what its kind lists and nothing else: a `.php`, an `.htaccess`, a script or a hidden file is refused by its path; a part's `part.css` and each of its look files are read by the rules of a part (no `@import`, no `url()`, no `!important`, no class or token of another group); a block by the rules of a block (no `[html]`, no markup of its own, only components);
- beyond the kernel: a svg whose rebuild by `\Nino\Images::cleanSvg()` loses an element or an attribute stops the build - what the kernel writes into a project is the rebuild, never the file as it came, and the author is to see what is left of the picture -, a part of a group that no feature of this repository brings stops it, and so does a theme without its `preview.webp` or whose folder is not its key;
- what an entry says a package needs is computed from the files and never written down: a theme requires `theme`, the feature of every group of its parts and the features whose components its blocks call, and the fonts its brand (`theme.json`, `brand`) suggests, the stacks of the system left out; a feature what its manifest requires.

Every archive is a plain tar written by the script, deterministic, and read back with `\Nino\Archive` - the reader the kernel installs with - before it is trusted: it has to hold the files it was built from. The finished document goes through `\Nino\Catalogue::parse()`, and an entry the kernel cannot read is an error of the build. The picture of a theme lies beside its archive as `<kind>-<key>-<version>.webp`.

## The catalogue, format 2

```json
{ "format": 2, "generated": "2026-11-17T12:00:00Z", "applications": [ { "key": "website", "...": "..." } ], "packages": [ { "kind": "feature", "key": "newsletter", "...": "..." } ] }
```

The kernel reads format 2 and nothing else; an entry of a `kind` it does not know is skipped, and an entry that is not what its kind says is left out and costs nothing but itself.

| Field | Kinds | What it says |
| --- | --- | --- |
| `kind` | all | `feature` or `theme` |
| `key` | all | a slug, unique per kind - `newsletter`, `craft`, `gastro` |
| `version` | all | `major.minor.patch`: that of the manifest, of `theme.json` |
| `name`, `description` | all | a string, or a `locale => string` map |
| `category`, `maturity` | feature | the manifest's; `maturity` is left out where it names none |
| `directory` | feature | the one directory the archive holds - `Newsletter`, the class name |
| `requires` | all | `{ "nino": "^2.0", "php": [ ... ], "features": [ ... ], "fonts": [ ... ] }`: the kernel the package was checked against, the PHP extensions of a feature, the keys of the features it requires, the fonts of a theme |
| `parts` | theme | per group of the parts the contract of its `part.json`: `{ "section": { "feature": "basis", "contract": "^1.0" }, "page": { "contract": "kernel@^2.0" } }` |
| `blocks` | theme | the keys of the blocks of a theme |
| `preview` | theme | `{ "url", "sha256", "size" }` of the `preview.webp`, at most 256 KB |
| `archive` | all | the https url of the archive, `<kind>-<key>-<version>.tar.gz` - at most 8 MB packed for a feature, 16 MB for a theme |
| `sha256`, `size` | all | the hex digest of the archive - what the kernel checks a download against - and its size in bytes |
| `released` | all | the day this archive was first published as it is, `YYYY-MM-DD` |

`applications` is a list by key, the application with the most features last, one entry per file of `applications/`, each as the file has it:

```json
{ "key": "website", "name": { "en_US": "Website", "de_DE": "Webseite" }, "description": { "en_US": "...", "de_DE": "..." }, "features": [ "builder", "design", "consent", "forms", "modeswitch", "seo" ], "next": "/_admin/#dashboard", "start": "starter" }
```

An entry carries `menu` only where it is `"folded"`; an application without it has no key for it. The fields are the table of [Write an application](#write-an-application).

`catalogue.json.sig` is its detached signature: ECDSA over SHA-256 of the exact bytes, DER, base64 on one line. `generated` is the time of the last change, ISO 8601 UTC. A `catalogue.json` of another format in the output directory is not built over.

## License

[MIT](LICENSE) - the same author as [Nino](https://github.com/dapeio/nino). The icons of the
features' panels come from [Lucide](https://lucide.dev) (ISC, the ones taken over from Feather also
MIT); their notices are in [THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md).
