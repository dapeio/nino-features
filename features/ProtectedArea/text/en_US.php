<?php
declare(strict_types=1);

// The Protected area feature's own workbench strings, merged into the workbench's fills while the feature is
// active (see the panel's text()) - same keys and shape the workbench's own text/<locale>.php has. The site's
// words are the other set, in features/ProtectedArea/install/text/
return [

	// The rail entry, named by Admin::nav() - and the name the head over the panel's screen shows
	'[[/_admin/nav/protected]]'							=> 'Protected area',

	'[[/_admin/protected/label/area]]'					=> 'Protected area',
	'[[/_admin/protected/hint/intro]]'					=> 'The paths that ask for the password, and the password itself. These are the same settings as in the Features panel: what you change here changes there too.',
	'[[/_admin/protected/label/paths]]'					=> 'Protected paths',
	'[[/_admin/protected/help/paths]]'					=> 'One path per line, e.g. /intern, or the path of a page in one language, e.g. /members. The page and everything below it then asks for the password at every address it has, in every language. Leave it empty to protect nothing.',
	'[[/_admin/protected/label/newpw]]'					=> 'New password',
	'[[/_admin/protected/help/newpw]]'					=> 'A new password signs everybody out: anyone who unlocked the area with the old one is asked again. At least %s characters, entered twice. Leave both fields empty to keep the password. It is never shown here.',
	'[[/_admin/protected/label/newpw2]]'				=> 'New password again',
	'[[/_admin/protected/msg/haspw]]'					=> 'A password is set.',
	'[[/_admin/protected/msg/nopw]]'					=> 'No password is set, so nothing is protected yet, whatever paths are listed.',
	'[[/_admin/protected/error/mismatch]]'				=> 'The two passwords don\'t match.',
	'[[/_admin/protected/msg/pwsaved]]'					=> 'Password changed. Everybody is signed out.',

	'[[/_admin/protected/label/signoutall]]'			=> 'Sign everybody out',
	'[[/_admin/protected/confirm/signout]]'				=> 'Sign everybody out? Anyone who has unlocked the protected area is asked for the password again.',
	'[[/_admin/protected/msg/signedout]]'				=> 'Everybody is signed out.',

	// What the panel says of a failure the server gave no word for: the screen, which is the key
	// Nino.adminUi.panel() takes for a failed load, and the save
	'[[/_admin/protected/error/fields]]'					=> 'Check the marked fields.',
	'[[/_admin/protected/error/load]]'					=> 'Couldn\'t load. Try again in a moment.',
	'[[/_admin/protected/error/save]]'					=> 'Couldn\'t save. Try again in a moment.',

	// The sentences of the codes the panel answers with (Admin::apiSave())
	'[[/_admin/error/protected_paths]]'					=> 'The paths aren\'t valid: enter one path per line.',
	'[[/_admin/error/protected_path]]'					=> '%s can\'t be protected: a path starts with exactly one slash and can\'t be a tool or endpoint of Nino.',
	'[[/_admin/error/protected_short]]'					=> 'The password is too short: it needs at least %s characters.',
	'[[/_admin/error/protected_long]]'					=> 'The password is too long: it can have at most %s characters.',
	'[[/_admin/error/protected_setting]]'				=> 'The setting wasn\'t saved: %s',
];
