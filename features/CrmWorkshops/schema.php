<?php
declare(strict_types=1);

// The schema of the workshops, version 2: the events, the people at them, the links of the people, the messages of the owner, the list of the people of each message and the client the projects of the events lie with, in the file of the CRM (Db::addSchema()).
// The tables carry the prefix workshop_: the names of the tables and of the indexes are one namespace of SQLite, and settings and events are words of the core and of Events. Time is whole seconds, a moment of an event is
// the text 2026-12-10T18:30 in the zone the event keeps. A person at an event is a client of the CRM from the moment the person is taken in (client_id; a person that has asked for a link and has not finished has none yet),
// and the key to the client restricts: a client with people at an event is not deleted behind the back of the package - its deletion takes the rows with it in its own transaction (Erasure).
// The invoice of a person is a document of the package crm-documents that the registration names (document_id, no key: the package may be off, and a document that is gone is read as gone; one registration for each document), the code the CRM
// last refused to fix it with is kept beside it (document_refused). The project of an event is the id of a project of the CRM (project, one event for each project), and the one client the projects lie with is the row of workshop_host:
// the key to the client restricts, so that the client is not deleted behind the back of the package (Erasure) and the test phase takes the row before the clients
return [
	'create' => [
		'CREATE TABLE workshop_events (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			uid TEXT NOT NULL UNIQUE,
			title TEXT NOT NULL,
			description TEXT NOT NULL DEFAULT \'\',
			price_cents INTEGER NOT NULL DEFAULT 0 CHECK ( price_cents >= 0 ),
			location TEXT NOT NULL DEFAULT \'\',
			starts_at TEXT,
			ends_at TEXT,
			timezone TEXT NOT NULL,
			capacity INTEGER CHECK ( capacity IS NULL OR capacity >= 1 ),
			signup_until TEXT,
			cancel_until TEXT,
			state TEXT NOT NULL DEFAULT \'draft\',
			terms TEXT NOT NULL DEFAULT \'\',
			image TEXT NOT NULL DEFAULT \'\',
			image_alt TEXT NOT NULL DEFAULT \'\',
			copied_from TEXT,
			created_at INTEGER NOT NULL,
			updated_at INTEGER NOT NULL,
			project TEXT
		)',
		'CREATE INDEX workshop_events_starts ON workshop_events ( starts_at )',
		'CREATE INDEX workshop_events_state ON workshop_events ( state )',
		'CREATE UNIQUE INDEX workshop_events_project ON workshop_events ( project ) WHERE project IS NOT NULL',
		'CREATE TABLE workshop_registrations (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			uid TEXT NOT NULL UNIQUE,
			event_id INTEGER NOT NULL REFERENCES workshop_events ( id ),
			client_id INTEGER REFERENCES clients ( id ) ON DELETE RESTRICT,
			email_key TEXT NOT NULL,
			email TEXT NOT NULL,
			name TEXT NOT NULL DEFAULT \'\',
			company TEXT NOT NULL DEFAULT \'\',
			street TEXT NOT NULL DEFAULT \'\',
			zip TEXT NOT NULL DEFAULT \'\',
			city TEXT NOT NULL DEFAULT \'\',
			country TEXT NOT NULL DEFAULT \'\',
			state TEXT NOT NULL,
			queue INTEGER,
			locale TEXT NOT NULL DEFAULT \'\',
			terms_hash TEXT,
			terms_at INTEGER,
			privacy_hash TEXT,
			privacy_at INTEGER,
			ip TEXT NOT NULL DEFAULT \'\',
			agent TEXT NOT NULL DEFAULT \'\',
			created_by TEXT NOT NULL DEFAULT \'visitor\',
			created_at INTEGER NOT NULL,
			completed_at INTEGER,
			cancelled_at INTEGER,
			cancelled_by TEXT,
			updated_at INTEGER NOT NULL,
			attended_at INTEGER,
			attended_by TEXT,
			document_id INTEGER,
			document_refused TEXT
		)',
		'CREATE UNIQUE INDEX workshop_registrations_live ON workshop_registrations ( event_id, email_key ) WHERE state <> \'cancelled\'',
		'CREATE INDEX workshop_registrations_event ON workshop_registrations ( event_id, state )',
		'CREATE INDEX workshop_registrations_client ON workshop_registrations ( client_id )',
		'CREATE UNIQUE INDEX workshop_registrations_document ON workshop_registrations ( document_id ) WHERE document_id IS NOT NULL',
		'CREATE TABLE workshop_tokens (
			token_hash TEXT PRIMARY KEY,
			registration_id INTEGER NOT NULL REFERENCES workshop_registrations ( id ) ON DELETE CASCADE,
			expires_at INTEGER NOT NULL,
			created_at INTEGER NOT NULL,
			kept INTEGER NOT NULL DEFAULT 0
		)',
		'CREATE INDEX workshop_tokens_registration ON workshop_tokens ( registration_id )',
		'CREATE TABLE workshop_messages (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			uid TEXT NOT NULL UNIQUE,
			event_id INTEGER NOT NULL REFERENCES workshop_events ( id ) ON DELETE CASCADE,
			message_key TEXT NOT NULL,
			subject TEXT NOT NULL,
			body TEXT NOT NULL,
			audience TEXT NOT NULL,
			created_by TEXT NOT NULL DEFAULT \'\',
			created_at INTEGER NOT NULL
		)',
		'CREATE UNIQUE INDEX workshop_messages_key ON workshop_messages ( event_id, message_key )',
		'CREATE INDEX workshop_messages_event ON workshop_messages ( event_id, created_at )',
		'CREATE TABLE workshop_recipients (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			message_id INTEGER NOT NULL REFERENCES workshop_messages ( id ) ON DELETE CASCADE,
			registration_uid TEXT NOT NULL,
			email TEXT NOT NULL,
			name TEXT NOT NULL DEFAULT \'\',
			state TEXT NOT NULL DEFAULT \'open\',
			handed_at INTEGER
		)',
		'CREATE UNIQUE INDEX workshop_recipients_person ON workshop_recipients ( message_id, registration_uid )',
		'CREATE INDEX workshop_recipients_state ON workshop_recipients ( message_id, state, id )',
		'CREATE INDEX workshop_recipients_registration ON workshop_recipients ( registration_uid )',
		'CREATE TABLE workshop_host (
			id INTEGER PRIMARY KEY CHECK ( id = 1 ),
			client_id INTEGER NOT NULL REFERENCES clients ( id ) ON DELETE RESTRICT,
			since INTEGER NOT NULL
		)',
	],
	'steps' => [
		2 => [
			'ALTER TABLE workshop_events ADD COLUMN project TEXT',
			'CREATE UNIQUE INDEX workshop_events_project ON workshop_events ( project ) WHERE project IS NOT NULL',
			'ALTER TABLE workshop_registrations ADD COLUMN document_id INTEGER',
			'ALTER TABLE workshop_registrations ADD COLUMN document_refused TEXT',
			'CREATE UNIQUE INDEX workshop_registrations_document ON workshop_registrations ( document_id ) WHERE document_id IS NOT NULL',
			'CREATE TABLE workshop_host (
				id INTEGER PRIMARY KEY CHECK ( id = 1 ),
				client_id INTEGER NOT NULL REFERENCES clients ( id ) ON DELETE RESTRICT,
				since INTEGER NOT NULL
			)',
		],
	],
];
