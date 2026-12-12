<?php
declare(strict_types=1);

// The schema of the package, version 1: every table of the exercises in one piece - the media of an exercise and their links, the plan of a client with its assignments and the ticks, and the standard plans -, so that no later
// patch needs a step. exercise is the short name of an element of the type crm-exercises ('00012'): always text, since a name of digits is a whole number as soon as it is an array key. The foreign keys to clients restrict, as in
// the portal: a path that forgets the rows of a client cannot delete it (the steps of the deletion and of the test phase take them first). There is no key to an element or to the index of Files, which are files.
// exercise_media.file is the id Files gives a file (12 hexadecimal characters), empty for a link. exercise_media.width and height are measured when an image is uploaded, so that the page does not jump while it loads.
// exercise_shares: one link at most for a file. exercise_plans.changed is the state of the whole plan, the guard against a second window. exercise_items.day is 'Y-m-d' or empty; times 0 is endless and counts only for daily and weekly.
// exercise_done.day is the day of an occurrence, or empty for the assignment as a whole. exercise_template_items.day_offset counts days after the start day, NULL is without a date
return [
	'create' => [
		'CREATE TABLE exercise_media (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			exercise TEXT NOT NULL,
			kind TEXT NOT NULL CHECK ( kind IN ( \'image\', \'pdf\', \'video\', \'audio\', \'link\' ) ),
			file TEXT NOT NULL DEFAULT \'\',
			url TEXT NOT NULL DEFAULT \'\',
			label TEXT NOT NULL DEFAULT \'\',
			width INTEGER NOT NULL DEFAULT 0,
			height INTEGER NOT NULL DEFAULT 0,
			position INTEGER NOT NULL,
			created TEXT NOT NULL
		)',
		'CREATE INDEX exercise_media_exercise ON exercise_media ( exercise, position, id )',
		'CREATE UNIQUE INDEX exercise_media_file ON exercise_media ( file ) WHERE file <> \'\'',
		'CREATE TABLE exercise_shares (
			media INTEGER PRIMARY KEY REFERENCES exercise_media( id ) ON DELETE CASCADE,
			token TEXT NOT NULL UNIQUE,
			created TEXT NOT NULL
		)',
		'CREATE TABLE exercise_plans (
			client_id INTEGER PRIMARY KEY REFERENCES clients( id ) ON DELETE RESTRICT,
			view TEXT NOT NULL DEFAULT \'list\' CHECK ( view IN ( \'list\', \'calendar\' ) ),
			text TEXT NOT NULL DEFAULT \'\',
			changed TEXT NOT NULL
		)',
		'CREATE TABLE exercise_items (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			client_id INTEGER NOT NULL REFERENCES clients( id ) ON DELETE RESTRICT,
			exercise TEXT NOT NULL,
			position INTEGER NOT NULL,
			text TEXT NOT NULL DEFAULT \'\',
			day TEXT NOT NULL DEFAULT \'\',
			rhythm TEXT NOT NULL DEFAULT \'once\' CHECK ( rhythm IN ( \'once\', \'daily\', \'weekly\' ) ),
			times INTEGER NOT NULL DEFAULT 0 CHECK ( times >= 0 ),
			mode TEXT NOT NULL DEFAULT \'check\' CHECK ( mode IN ( \'check\', \'permanent\' ) ),
			created TEXT NOT NULL,
			CHECK ( day <> \'\' OR rhythm = \'once\' )
		)',
		'CREATE INDEX exercise_items_client ON exercise_items ( client_id, position, id )',
		'CREATE INDEX exercise_items_exercise ON exercise_items ( exercise )',
		'CREATE TABLE exercise_done (
			item INTEGER NOT NULL REFERENCES exercise_items( id ) ON DELETE CASCADE,
			member_id TEXT NOT NULL,
			day TEXT NOT NULL,
			at TEXT NOT NULL,
			PRIMARY KEY ( item, member_id, day )
		)',
		'CREATE INDEX exercise_done_member ON exercise_done ( member_id )',
		'CREATE TABLE exercise_templates (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			title TEXT NOT NULL,
			changed TEXT NOT NULL
		)',
		'CREATE TABLE exercise_template_items (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			template INTEGER NOT NULL REFERENCES exercise_templates( id ) ON DELETE CASCADE,
			exercise TEXT NOT NULL,
			position INTEGER NOT NULL,
			text TEXT NOT NULL DEFAULT \'\',
			day_offset INTEGER,
			rhythm TEXT NOT NULL DEFAULT \'once\' CHECK ( rhythm IN ( \'once\', \'daily\', \'weekly\' ) ),
			times INTEGER NOT NULL DEFAULT 0 CHECK ( times >= 0 ),
			mode TEXT NOT NULL DEFAULT \'check\' CHECK ( mode IN ( \'check\', \'permanent\' ) ),
			CHECK ( day_offset IS NULL OR day_offset >= 0 ),
			CHECK ( day_offset IS NOT NULL OR rhythm = \'once\' )
		)',
		'CREATE INDEX exercise_template_items_template ON exercise_template_items ( template, position, id )',
	],
	'steps' => [],
];
