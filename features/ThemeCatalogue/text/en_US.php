<?php
declare(strict_types=1);

// The panel's own words, one file per interface language (see Admin::text()):
// merged into the workbench's fills while the feature is active, never into the
// project's text files
return [

	// The rail entry, named by Admin::nav() - and the name the head over the panel's screen shows
	'[[/_admin/theme-catalogue/nav]]'	=> 'Theme catalogue',

	// The list: what stands where there is nothing to show or the list could not be had
	'[[/_admin/theme-catalogue/empty]]'	=> 'No themes yet.',
	'[[/_admin/theme-catalogue/error/load]]'	=> 'The themes couldn\'t be loaded.',
	'[[/_admin/theme-catalogue/list]]'	=> 'Themes',

	// A card: where the theme comes from, what the badges say and the one button
	'[[/_admin/theme-catalogue/origin/shipped]]'	=> 'Shipped',
	'[[/_admin/theme-catalogue/origin/installed]]'	=> 'Catalogue',
	'[[/_admin/theme-catalogue/origin/own]]'	=> 'Your themes',
	'[[/_admin/theme-catalogue/working]]'	=> 'In use',
	'[[/_admin/theme-catalogue/version]]'	=> 'Version %s',
	'[[/_admin/theme-catalogue/license]]'	=> 'License %s',
	'[[/_admin/theme-catalogue/activate]]'	=> 'Activate',

	// The buttons of a card that holds a theme of the own themes, and what the errors of the three actions say where the server has no sentence of its own
	'[[/_admin/theme-catalogue/download]]'	=> 'Download',
	'[[/_admin/theme-catalogue/error/download]]'	=> 'The theme file couldn\'t be downloaded.',
	'[[/_admin/theme-catalogue/error/upload]]'	=> 'The theme file couldn\'t be saved.',
	'[[/_admin/theme-catalogue/error/delete]]'	=> 'The theme couldn\'t be deleted.',

	// A theme file is chosen above the list and shown before it is kept: the field, the dialog, what its key asks and what is said afterwards
	'[[/_admin/theme-catalogue/upload/label]]'	=> 'Theme file',
	'[[/_admin/theme-catalogue/upload/button]]'	=> 'Upload theme',
	'[[/_admin/theme-catalogue/upload/note]]'	=> 'A theme file (.tar.gz) of up to %s MB. You can review it first; it\'s only saved once you confirm.',
	'[[/_admin/theme-catalogue/upload/title]]'	=> 'Save theme',
	'[[/_admin/theme-catalogue/upload/counts]]'	=> 'Files: %s, parts: %s, looks: %s, blocks: %s',
	'[[/_admin/theme-catalogue/upload/groups]]'	=> 'Parts for groups this project doesn\'t have: %s',
	'[[/_admin/theme-catalogue/upload/none]]'	=> 'none',
	'[[/_admin/theme-catalogue/upload/keep]]'	=> 'Save theme',
	'[[/_admin/theme-catalogue/upload/taken]]'	=> 'Your themes already include a theme with the key %s: version %s from %s. This file contains version %s from %s.',
	'[[/_admin/theme-catalogue/upload/both-help]]'	=> 'Keep both saves this file under the key %s.',
	'[[/_admin/theme-catalogue/upload/replace-help]]'	=> 'Replacing deletes the existing folder and everything in it, including notes and other files.',
	'[[/_admin/theme-catalogue/upload/replace]]'	=> 'Replace',
	'[[/_admin/theme-catalogue/upload/both]]'	=> 'Keep both',
	'[[/_admin/theme-catalogue/upload/other]]'	=> 'A shipped or installed theme already has the key %s. This theme is saved under the key %s; the other one stays as it is.',
	'[[/_admin/theme-catalogue/upload/kept]]'	=> 'Theme %s saved.',
	'[[/_admin/theme-catalogue/upload/kept-as]]'	=> 'Theme %s saved under the key %s.',
	'[[/_admin/theme-catalogue/upload/replaced]]'	=> 'Theme %s replaced.',

	// A theme of the own themes is deleted
	'[[/_admin/theme-catalogue/delete/title]]'	=> 'Delete theme',
	'[[/_admin/theme-catalogue/delete-of]]'	=> 'Delete "%s"',
	'[[/_admin/theme-catalogue/delete/message]]'	=> 'Delete the theme %s and all its files? This can\'t be undone. The working theme and the website stay as they are. Download the theme first if you want to keep a copy.',
	'[[/_admin/theme-catalogue/delete/done]]'	=> 'Theme %s deleted.',

	// A website that is no theme website: the sentence over the list, the link in it, and what the refusal of an activation says
	'[[/_admin/theme-catalogue/no-theme]]'	=> 'This website doesn\'t use a theme yet. You can activate a theme once the website is converted.',
	'[[/_admin/theme-catalogue/no-theme/link]]'	=> 'Convert in the Theme panel',
	'[[/_admin/error/theme-catalogue_no_theme]]'	=> 'This website doesn\'t use a theme yet. Convert it in the Theme panel first. Nothing was changed.',

	// The catalogue on the net: the button above the list, the dialog with what it offers, and what is said of an offer
	'[[/_admin/theme-catalogue/net/button]]'	=> 'From the catalogue',
	'[[/_admin/theme-catalogue/net/reading]]'	=> 'Loading the catalogue…',
	'[[/_admin/theme-catalogue/net/title]]'	=> 'Themes from the catalogue',
	'[[/_admin/theme-catalogue/net/empty]]'	=> 'The catalogue has no themes.',
	'[[/_admin/theme-catalogue/net/state/available]]'	=> 'Not installed',
	'[[/_admin/theme-catalogue/net/state/current]]'	=> 'Installed',
	'[[/_admin/theme-catalogue/net/state/upgrade]]'	=> 'Update available',
	'[[/_admin/theme-catalogue/net/state/incompatible]]'	=> 'Can\'t be installed here',
	'[[/_admin/theme-catalogue/net/local]]'	=> 'Installed: version %s',
	'[[/_admin/theme-catalogue/net/features]]'	=> 'Comes with these features: %s',
	'[[/_admin/theme-catalogue/net/fonts]]'	=> 'Uses fonts this project doesn\'t have: %s. They aren\'t installed with it.',
	'[[/_admin/theme-catalogue/net/blocked]]'	=> 'Requires features the catalogue can\'t provide: %s',
	'[[/_admin/theme-catalogue/net/nino]]'	=> 'Requires Nino %s. This project runs a different version.',
	'[[/_admin/theme-catalogue/net/install]]'	=> 'Install',
	'[[/_admin/theme-catalogue/net/update]]'	=> 'Update',
	'[[/_admin/theme-catalogue/net/install/title]]'	=> 'Install theme',
	'[[/_admin/theme-catalogue/net/update/title]]'	=> 'Update theme',
	'[[/_admin/theme-catalogue/net/install/message]]'	=> 'Install the theme %s, version %s, from the catalogue? The website stays as it is until you activate the theme.',
	'[[/_admin/theme-catalogue/net/update/message]]'	=> 'Update the installed theme %s to version %s? The website stays as it is, even if this theme is the working theme.',
	'[[/_admin/theme-catalogue/net/install/features]]'	=> 'These features are installed and turned on with it:',
	'[[/_admin/theme-catalogue/net/install/done]]'	=> 'Theme %s, version %s, installed.',
	'[[/_admin/theme-catalogue/net/update/done]]'	=> 'Theme %s updated to version %s.',
	'[[/_admin/theme-catalogue/net/install/switched]]'	=> 'Also turned on: %s.',
	'[[/_admin/theme-catalogue/net/error/offers]]'	=> 'The catalogue couldn\'t be loaded.',
	'[[/_admin/theme-catalogue/net/error/install]]'	=> 'The theme couldn\'t be installed.',
	'[[/_admin/theme-catalogue/net/error/remove]]'	=> 'The theme couldn\'t be deleted.',

	// An installed theme is deleted from its card
	'[[/_admin/theme-catalogue/net/remove/message]]'	=> 'Delete the installed theme %s and all its files? The working theme and the website stay as they are. You can install it from the catalogue again later.',
	'[[/_admin/theme-catalogue/net/remove/done]]'	=> 'Installed theme %s deleted.',

	// What the refusals of the catalogue on the net say that the panel of the features has no words for
	'[[/_admin/error/theme-catalogue_catalogue]]'	=> 'The catalogue couldn\'t be loaded: %s',
	'[[/_admin/error/theme-catalogue_catalogue_off]]'	=> 'The catalogue is turned off because /nino/catalogue/url in config.php is empty.',
	'[[/_admin/error/theme-catalogue_offer]]'	=> 'The theme %s can\'t be installed from the catalogue. Either this version or a newer one is already installed, or it doesn\'t fit this version of Nino.',
	'[[/_admin/error/theme-catalogue_changed]]'	=> 'The offer for %s has changed since it was shown (now version %s). Reload the catalogue and try again.',
];
