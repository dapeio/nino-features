<?php
declare(strict_types=1);

// The schema of the files of the CRM, version 1, in the file of the CRM (Db::addSchema()): the folder of Files that a project keeps its files in, and whether the files of a project may be downloaded by its client.
// Both rows name a client and restrict: a row cannot be written for a client that is gone, and the core refuses to delete a client while this schema is an orphan. A project is an element and a folder is an entry of the
// index of Files, so neither can be a key; the row is made after the folder and written in a transaction that asks whether the project is there (Folders::attach(), Release::write()).
// The third table is the grave stone of a group: the deletion of a client and the test phase write a row for each group in their own transaction, and the step that deletes the folders of the group takes it away when they are gone;
// while it stands the folders of the group are shut to its members (Access). It names no client: the client is gone, and a row that names it could not be written
return [
	'create' => [
		'CREATE TABLE files_folders (
			project TEXT PRIMARY KEY,
			client_id INTEGER NOT NULL REFERENCES clients( id ) ON DELETE RESTRICT,
			folder TEXT NOT NULL,
			since TEXT NOT NULL,
			by TEXT NOT NULL DEFAULT \'\'
		)',
		'CREATE INDEX files_folders_folder ON files_folders ( folder )',
		'CREATE INDEX files_folders_client ON files_folders ( client_id )',
		'CREATE TABLE files_downloads (
			project TEXT PRIMARY KEY,
			client_id INTEGER NOT NULL REFERENCES clients( id ) ON DELETE RESTRICT,
			at TEXT NOT NULL,
			by TEXT NOT NULL DEFAULT \'\'
		)',
		'CREATE INDEX files_downloads_client ON files_downloads ( client_id )',
		'CREATE TABLE files_closing (
			grp TEXT PRIMARY KEY,
			since TEXT NOT NULL
		)',
	],
	'steps' => [],
];
