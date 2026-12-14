<?php
declare(strict_types=1);

// The schema of the package, version 1: the websites of the clients, one row each. host is the name the website answers to, in lower case and without a dot at the end, and no two rows have the same one. The foreign key restricts: a
// path that forgets the rows of a client cannot delete it (the steps of the deletion and of the test phase take them first). golive and domain_until are 'Y-m-d' or empty. status_key is the key of the website for the status
// (64 hexadecimal characters, or empty for none): it is read by the package that asks the websites for their status and by nothing that answers a request of the surface. The ids come from AUTOINCREMENT: while the file stays the one it is, an id that a website had is given to no website made after it. A restore of a copy of the file made before brings its counter back with it, so that an id can be
// given a second time over the life of the installation, and what is kept elsewhere under the id of a website names it only as long as the website is there. What a website reports of itself is not kept here
return [
	'create' => [
		'CREATE TABLE sites (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			client_id INTEGER NOT NULL REFERENCES clients( id ) ON DELETE RESTRICT,
			host TEXT NOT NULL,
			state TEXT NOT NULL CHECK ( state IN ( \'planned\', \'live\', \'ended\' ) ),
			golive TEXT NOT NULL DEFAULT \'\',
			package TEXT NOT NULL DEFAULT \'\',
			domain_until TEXT NOT NULL DEFAULT \'\',
			note TEXT NOT NULL DEFAULT \'\',
			status_key TEXT NOT NULL DEFAULT \'\' CHECK ( status_key = \'\' OR length( status_key ) = 64 ),
			key_set_at TEXT NOT NULL DEFAULT \'\',
			created_at TEXT NOT NULL,
			updated_at TEXT NOT NULL
		)',
		'CREATE UNIQUE INDEX sites_host ON sites ( host )',
		'CREATE INDEX sites_client ON sites ( client_id, host )',
	],
	'steps' => [],
];
