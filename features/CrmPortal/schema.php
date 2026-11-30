<?php
declare(strict_types=1);

// The schema of the portal, version 1: what the package keeps of the accounts of the clients and of what they do in the portal, in the file of the CRM (Db::addSchema()). An account of Members belongs to
// one client; Members stays the truth for its address, name and state, and the portal keeps the language, the visits and the welcome. Every reference to a client restricts: a client is not deleted
// behind the back of the package (its step of the deletion takes these rows first). A dismissal names an account of Members, which is no row of the core, so no key stands between them. portal_state holds the two moments the portal keeps beside the settings of the owner - the day the privacy text changed and the time the message to every client was written -: the table of the settings is the core's and no package writes into it
return [
	'create' => [
		'CREATE TABLE client_accounts (
			member_id TEXT PRIMARY KEY,
			client_id INTEGER NOT NULL REFERENCES clients( id ) ON DELETE RESTRICT,
			locale TEXT NOT NULL DEFAULT \'\',
			visited TEXT NOT NULL DEFAULT \'\',
			visited_before TEXT NOT NULL DEFAULT \'\',
			welcomed TEXT NOT NULL DEFAULT \'\'
		)',
		'CREATE INDEX client_accounts_client ON client_accounts ( client_id )',
		'CREATE TABLE portal_messages (
			client_id INTEGER PRIMARY KEY REFERENCES clients( id ) ON DELETE RESTRICT,
			text TEXT NOT NULL,
			written TEXT NOT NULL
		)',
		'CREATE TABLE portal_dismissals (
			member_id TEXT NOT NULL,
			sha256 TEXT NOT NULL,
			at TEXT NOT NULL,
			PRIMARY KEY ( member_id, sha256 )
		)',
		'CREATE TABLE portal_problems (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			client_id INTEGER NOT NULL REFERENCES clients( id ) ON DELETE RESTRICT,
			member_id TEXT NOT NULL,
			text TEXT NOT NULL,
			page TEXT NOT NULL DEFAULT \'\',
			agent TEXT NOT NULL DEFAULT \'\',
			created TEXT NOT NULL
		)',
		'CREATE INDEX portal_problems_member ON portal_problems ( member_id, created )',
		'CREATE INDEX portal_problems_client ON portal_problems ( client_id )',
		'CREATE TABLE portal_state (
			name TEXT PRIMARY KEY,
			value TEXT NOT NULL
		)',
	],
	'steps' => [],
];
