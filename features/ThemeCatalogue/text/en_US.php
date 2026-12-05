<?php
declare(strict_types=1);

// The panel's own words, one file per interface language (see Admin::text()):
// merged into the workbench's fills while the feature is active, never into the
// project's text files
return [

	// The rail entry, named by Admin::nav() - and the name the head over the panel's screen shows
	'[[/_admin/theme-catalogue/nav]]'	=> 'Theme catalogue',

	// The list: what stands where there is nothing to show or the list could not be had
	'[[/_admin/theme-catalogue/empty]]'	=> 'There are no themes.',
	'[[/_admin/theme-catalogue/error/load]]'	=> 'The themes could not be loaded.',
	'[[/_admin/theme-catalogue/list]]'	=> 'Themes',

	// A card: where the theme comes from, what the badges say and the one button
	'[[/_admin/theme-catalogue/origin/shipped]]'	=> 'Shipped',
	'[[/_admin/theme-catalogue/origin/installed]]'	=> 'Catalogue',
	'[[/_admin/theme-catalogue/origin/own]]'	=> 'Own stock',
	'[[/_admin/theme-catalogue/working]]'	=> 'In use',
	'[[/_admin/theme-catalogue/version]]'	=> 'Version %s',
	'[[/_admin/theme-catalogue/license]]'	=> 'License %s',
	'[[/_admin/theme-catalogue/activate]]'	=> 'Activate',

	// The buttons of a card that holds a theme of the own themes, and what the errors of the three actions say where the server has no sentence of its own
	'[[/_admin/theme-catalogue/download]]'	=> 'Download',
	'[[/_admin/theme-catalogue/error/download]]'	=> 'The theme file could not be downloaded.',
	'[[/_admin/theme-catalogue/error/upload]]'	=> 'The theme file could not be kept.',
	'[[/_admin/theme-catalogue/error/delete]]'	=> 'The theme could not be deleted.',

	// A theme file is chosen above the list and shown before it is kept: the field, the dialog, what its key asks and what is said afterwards
	'[[/_admin/theme-catalogue/upload/label]]'	=> 'Theme file',
	'[[/_admin/theme-catalogue/upload/button]]'	=> 'Upload theme',
	'[[/_admin/theme-catalogue/upload/note]]'	=> 'A theme file (.tar.gz) of up to %s MB. It is shown first and kept only after you say so.',
	'[[/_admin/theme-catalogue/upload/title]]'	=> 'Keep theme',
	'[[/_admin/theme-catalogue/upload/counts]]'	=> 'Files: %s, parts: %s, looks: %s, blocks: %s',
	'[[/_admin/theme-catalogue/upload/groups]]'	=> 'Parts for groups this project does not have: %s',
	'[[/_admin/theme-catalogue/upload/none]]'	=> 'none',
	'[[/_admin/theme-catalogue/upload/keep]]'	=> 'Keep theme',
	'[[/_admin/theme-catalogue/upload/taken]]'	=> 'The own themes hold a theme with the key %s already: version %s of %s. This file is version %s of %s.',
	'[[/_admin/theme-catalogue/upload/both-help]]'	=> 'Keep both keeps this file under the key %s.',
	'[[/_admin/theme-catalogue/upload/replace-help]]'	=> 'Replace removes the folder there with everything in it, notes and other files too.',
	'[[/_admin/theme-catalogue/upload/replace]]'	=> 'Replace',
	'[[/_admin/theme-catalogue/upload/both]]'	=> 'Keep both',
	'[[/_admin/theme-catalogue/upload/other]]'	=> 'A delivered or an installed theme has the key %s. This theme is kept under the key %s; the other one stays as it is.',
	'[[/_admin/theme-catalogue/upload/kept]]'	=> 'The theme %s is kept.',
	'[[/_admin/theme-catalogue/upload/kept-as]]'	=> 'The theme %s is kept under the key %s.',
	'[[/_admin/theme-catalogue/upload/replaced]]'	=> 'The theme %s is replaced.',

	// A theme of the own themes is deleted
	'[[/_admin/theme-catalogue/delete/title]]'	=> 'Delete theme',
	'[[/_admin/theme-catalogue/delete/message]]'	=> 'The theme %s is deleted with all its files. The working theme and the website stay as they are. Download it first to keep a copy.',
	'[[/_admin/theme-catalogue/delete/done]]'	=> 'The theme %s is deleted.',

	// A website that is no theme website: the sentence over the list, the link in it, and what the refusal of an activation says
	'[[/_admin/theme-catalogue/no-theme]]'	=> 'This website is not a theme website yet. A theme can be activated once the website is converted.',
	'[[/_admin/theme-catalogue/no-theme/link]]'	=> 'To the conversion in the Theme panel',
	'[[/_admin/error/theme-catalogue_no_theme]]'	=> 'This website is not a theme website yet. Convert it in the Theme panel first. Nothing was changed.',

	// The catalogue on the net: the button above the list, the dialog with what it offers, and what is said of an offer
	'[[/_admin/theme-catalogue/net/button]]'	=> 'From the catalogue',
	'[[/_admin/theme-catalogue/net/reading]]'	=> 'The catalogue is being read.',
	'[[/_admin/theme-catalogue/net/title]]'	=> 'Themes of the catalogue',
	'[[/_admin/theme-catalogue/net/empty]]'	=> 'The catalogue offers no themes.',
	'[[/_admin/theme-catalogue/net/state/available]]'	=> 'Not installed',
	'[[/_admin/theme-catalogue/net/state/current]]'	=> 'Installed',
	'[[/_admin/theme-catalogue/net/state/upgrade]]'	=> 'Update available',
	'[[/_admin/theme-catalogue/net/state/incompatible]]'	=> 'Cannot be installed here',
	'[[/_admin/theme-catalogue/net/local]]'	=> 'Installed: version %s',
	'[[/_admin/theme-catalogue/net/features]]'	=> 'Comes with the features: %s',
	'[[/_admin/theme-catalogue/net/fonts]]'	=> 'Uses fonts this project does not have: %s. They are not installed with it.',
	'[[/_admin/theme-catalogue/net/blocked]]'	=> 'Needs features the catalogue cannot give: %s',
	'[[/_admin/theme-catalogue/net/nino]]'	=> 'Written for Nino %s, which this project is not.',
	'[[/_admin/theme-catalogue/net/install]]'	=> 'Install',
	'[[/_admin/theme-catalogue/net/update]]'	=> 'Update',
	'[[/_admin/theme-catalogue/net/install/title]]'	=> 'Install theme',
	'[[/_admin/theme-catalogue/net/update/title]]'	=> 'Update theme',
	'[[/_admin/theme-catalogue/net/install/message]]'	=> 'The theme %s, version %s, is installed from the catalogue. The website stays as it is until the theme is activated.',
	'[[/_admin/theme-catalogue/net/update/message]]'	=> 'The installed theme %s is updated to version %s. The website stays as it is, also where this theme is the working theme.',
	'[[/_admin/theme-catalogue/net/install/features]]'	=> 'These features are installed and switched on with it:',
	'[[/_admin/theme-catalogue/net/install/done]]'	=> 'The theme %s, version %s, is installed.',
	'[[/_admin/theme-catalogue/net/update/done]]'	=> 'The theme %s is updated to version %s.',
	'[[/_admin/theme-catalogue/net/install/switched]]'	=> 'Switched on with it: %s.',
	'[[/_admin/theme-catalogue/net/error/offers]]'	=> 'The catalogue could not be read.',
	'[[/_admin/theme-catalogue/net/error/install]]'	=> 'The theme could not be installed.',
	'[[/_admin/theme-catalogue/net/error/remove]]'	=> 'The theme could not be deleted.',

	// An installed theme is deleted from its card
	'[[/_admin/theme-catalogue/net/remove/message]]'	=> 'The installed theme %s is deleted with all its files. The working theme and the website stay as they are. It can be installed from the catalogue once more.',
	'[[/_admin/theme-catalogue/net/remove/done]]'	=> 'The installed theme %s is deleted.',

	// What the refusals of the catalogue on the net say that the panel of the features has no words for
	'[[/_admin/error/theme-catalogue_catalogue]]'	=> 'The catalogue could not be read: %s',
	'[[/_admin/error/theme-catalogue_catalogue_off]]'	=> 'The catalogue is switched off: /nino/catalogue/url in config.php is empty.',
	'[[/_admin/error/theme-catalogue_offer]]'	=> 'The theme %s cannot be installed from the catalogue: it is there in this version or a newer one, or it does not fit this Nino.',
	'[[/_admin/error/theme-catalogue_changed]]'	=> 'The offer of %s is not the one that was shown (the catalogue lists version %s). Read the catalogue anew and ask a second time.',
];
