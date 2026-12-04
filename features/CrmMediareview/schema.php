<?php
declare(strict_types=1);

// The schema of the comments on media of the CRM, version 1, in the file of the CRM (Db::addSchema()). A comment names a file of Files and no client: a file can be moved to the folder of another client, so the client is read
// from file, folder and group at the time of the question. The table has no foreign key to the index of Files (it is a php file), and the answers of a comment name it with a key of their own: an answer goes with the comment it answers.
// The index of the members is partial: most comments are the owner's and carry no account.
return [
	'create' => [
		'CREATE TABLE media_comments (
			id TEXT PRIMARY KEY,
			file TEXT NOT NULL,
			parent TEXT REFERENCES media_comments( id ) ON DELETE CASCADE,
			author TEXT NOT NULL CHECK ( author IN ( \'owner\', \'member\' ) ),
			member_id TEXT NOT NULL DEFAULT \'\',
			at REAL,
			text TEXT NOT NULL,
			done INTEGER NOT NULL DEFAULT 0,
			created TEXT NOT NULL,
			page TEXT NOT NULL DEFAULT \'\'
		)',
		'CREATE INDEX media_comments_file ON media_comments ( file, created, id )',
		'CREATE INDEX media_comments_member ON media_comments ( member_id ) WHERE member_id <> \'\'',
		'CREATE INDEX media_comments_open ON media_comments ( author, done, file )',
	],
	'steps' => [],
];
