<?php
declare(strict_types=1);

// The words the site says - merged into the project's own text/en_US.php on every activation, add-only: a key
// the project already has stays. From then on an editor keeps them current in the Text panel and never opens a
// feature directory. The panel's own words are a different set, in features/Files/text/.
return [

	// The units of a size, and the sign the decimals are separated by: 1.5 MB
	'[[/feature/files/unit/byte]]'			=> 'B',
	'[[/feature/files/unit/kilobyte]]'		=> 'KB',
	'[[/feature/files/unit/megabyte]]'		=> 'MB',
	'[[/feature/files/unit/gigabyte]]'		=> 'GB',
	'[[/feature/files/unit/separator]]'		=> '.',

	// The browser, [files-browser]
	'[[/feature/files/browser/download]]'	=> 'Download',
	'[[/feature/files/browser/empty]]'		=> 'No files in this folder yet.',
	'[[/feature/files/browser/none]]'			=> 'No folders for your group yet.',

	// What the address of a file says when its bytes were removed from the server (status 410)
	'[[/feature/files/download/removed]]'	=> 'The file has been removed from the server.',

	// The form, [files-upload]
	'[[/feature/files/upload/label]]'		=> 'Choose a file',
	'[[/feature/files/upload/hint]]'		=> 'Largest file:',
	'[[/feature/files/upload/types]]'		=> 'Allowed types:',
	'[[/feature/files/upload/button]]'		=> 'Upload',

	// What the form says above its button: the states of ?files= - and what the script says of a refusal, by the same names
	'[[/feature/files/state/sent]]'			=> 'File uploaded.',
	'[[/feature/files/state/folder]]'		=> 'This folder isn\'t available to you anymore. Reload the page.',
	'[[/feature/files/state/type]]'			=> 'This file type isn\'t allowed here.',
	'[[/feature/files/state/size]]'			=> 'The file is larger than allowed.',
	'[[/feature/files/state/post]]'		=> 'Without JavaScript, a file is uploaded in a single request of up to %s. Turn on JavaScript to send larger files in chunks.',
	'[[/feature/files/state/quota]]'		=> 'Your group\'s storage is used up.',
	'[[/feature/files/state/chunk]]'		=> 'The upload was interrupted or didn\'t arrive completely. Try again.',
	'[[/feature/files/state/limit]]'		=> 'Too many requests. Try again in an hour.',
	'[[/feature/files/state/write]]'		=> 'The file couldn\'t be saved. Try again later.',

	// The rest of what the script says of a file in its list
	'[[/feature/files/script/waiting]]'	=> 'Waiting',
	'[[/feature/files/script/sending]]'	=> 'Uploading',
	'[[/feature/files/script/smaller]]'	=> 'The server doesn\'t accept requests this large. The file is sent again in smaller chunks.',
	'[[/feature/files/script/floor]]'	=> 'The server doesn\'t accept even requests this small. Ask the website owner how large a request may be.',
	'[[/feature/files/script/done]]'		=> 'Uploaded',
	'[[/feature/files/script/expired]]'	=> 'Your session has expired. Reload the page.',
	'[[/feature/files/script/offline]]'	=> 'The connection failed. Try again.',
	'[[/feature/files/script/chosen]]'	=> 'Here you see your files before you upload them. Use the cross to remove one from the selection.',
	'[[/feature/files/script/remove]]'	=> 'Remove',

	// The mail to the owner when a member has uploaded a file, and the mail to a group when files are there for it
	'[[/feature/files/mail/upload-subject]]'	=> 'A member uploaded a file',
	'[[/feature/files/mail/upload-title]]'		=> 'A new file',
	'[[/feature/files/mail/upload-intro]]'		=> 'A member has uploaded a file:',
	'[[/feature/files/mail/upload-button]]'		=> 'Open Files panel',
	'[[/feature/files/mail/label-folder]]'		=> 'Folder:',
	'[[/feature/files/mail/label-by]]'				=> 'Uploaded by:',
	'[[/feature/files/mail/new-subject]]'			=> 'New files for you',
	'[[/feature/files/mail/new-title]]'				=> 'New files at',
	'[[/feature/files/mail/new-greeting]]'		=> 'Hello',
	'[[/feature/files/mail/new-intro]]'				=> 'These files are ready for you in the folder',
	'[[/feature/files/mail/new-button]]'			=> 'Open the website',
	'[[/feature/files/mail/new-notice-code]]'	=> 'To download them, sign in: the code for the sign-in is sent to your email address.',
	'[[/feature/files/mail/closing]]'					=> 'Kind regards',
];
