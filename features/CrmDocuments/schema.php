<?php
declare(strict_types=1);

// The schema of the documents, version 6: the documents and their lines, in the file of the CRM (Db::addSchema()). Money is whole numbers: cents, thousandths of a quantity, hundredths of a percent.
// Version 2 added pdf_locale: the language a finalised document's numbers and days are written in, kept so that its file is made again as it was. A row of version 1 has none, which is the way every document was written then
// Version 3 added version: the number of the writes of a row, which a request that changes or deletes a draft names - a request that read an older one is refused, so that two windows do not overwrite each other's draft
// Version 4 added draft_mark: what a save of the surface names a new draft with, so that the save whose answer was lost and that is sent a second time finds its draft and makes no second one. It is a hash of the account, the kind of document, the
// client (or offer) and the mark the page made (Api::_key()); '' for every other document
// Version 5 added the index documents_sign: the callbacks of Sign find the document of a request by its id (sign_id) and nothing else
// Version 6 added division: the key of the division of the document (a key of the type /crm-divisions of the core, '' for none, never NULL), set where the document is made and read by the lists and the hook that asks what holds a division. A row of an earlier version has '' - none
// The reference to the clients restricts: a client with a document is not deleted behind the back of the package (the core refuses the deletion while this schema is an orphan, and the package's own
// step refuses it for a document that is fixed). A record names a document by its id as text (records.thing 'document'), with no key between the tables
return [
	'create' => [
		'CREATE TABLE documents (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			category TEXT NOT NULL,
			client_id INTEGER NOT NULL REFERENCES clients( id ) ON DELETE RESTRICT,
			parent_id INTEGER REFERENCES documents( id ) ON DELETE RESTRICT,
			number TEXT UNIQUE,
			state TEXT NOT NULL,
			date TEXT NOT NULL,
			due_date TEXT,
			valid_until TEXT,
			period_from TEXT,
			period_to TEXT,
			vat_mode TEXT NOT NULL,
			reverse_charge INTEGER NOT NULL DEFAULT 0,
			net INTEGER NOT NULL DEFAULT 0,
			vat INTEGER NOT NULL DEFAULT 0,
			gross INTEGER NOT NULL DEFAULT 0,
			template_key TEXT NOT NULL DEFAULT \'\',
			inputs_json TEXT NOT NULL DEFAULT \'{}\',
			client_json TEXT NOT NULL DEFAULT \'{}\',
			notes TEXT NOT NULL DEFAULT \'\',
			pdf_path TEXT NOT NULL DEFAULT \'\',
			pdf_sha256 TEXT NOT NULL DEFAULT \'\',
			finalised TEXT,
			sent_at TEXT,
			paid_at TEXT,
			created TEXT,
			updated TEXT,
			title TEXT NOT NULL DEFAULT \'\',
			released INTEGER NOT NULL DEFAULT 0,
			released_at TEXT,
			sign_id TEXT NOT NULL DEFAULT \'\',
			sign_state TEXT NOT NULL DEFAULT \'\',
			signed_at TEXT,
			project TEXT NOT NULL DEFAULT \'\',
			reminded_at TEXT,
			reminded_mail INTEGER NOT NULL DEFAULT 0,
			buyer_reference TEXT NOT NULL DEFAULT \'\',
			xml_path TEXT NOT NULL DEFAULT \'\',
			xml_sha256 TEXT NOT NULL DEFAULT \'\',
			xml_lacks TEXT NOT NULL DEFAULT \'\',
			release_note TEXT NOT NULL DEFAULT \'\',
			release_note_at TEXT,
			pdf_locale TEXT NOT NULL DEFAULT \'\',
			version INTEGER NOT NULL DEFAULT 0,
			draft_mark TEXT NOT NULL DEFAULT \'\',
			division TEXT NOT NULL DEFAULT \'\'
		)',
		'CREATE INDEX documents_category_state ON documents ( category, state )',
		'CREATE INDEX documents_client ON documents ( client_id )',
		'CREATE INDEX documents_date ON documents ( date )',
		'CREATE INDEX documents_client_released ON documents ( client_id, released )',
		'CREATE INDEX documents_project ON documents ( project )',
		'CREATE INDEX documents_sign ON documents ( sign_id ) WHERE sign_id <> \'\'',
		'CREATE UNIQUE INDEX documents_draft_mark ON documents ( draft_mark ) WHERE draft_mark <> \'\'',
		'CREATE TABLE document_lines (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			document_id INTEGER NOT NULL REFERENCES documents( id ) ON DELETE CASCADE,
			sort INTEGER NOT NULL,
			title TEXT NOT NULL,
			description TEXT NOT NULL DEFAULT \'\',
			qty INTEGER NOT NULL,
			unit TEXT NOT NULL DEFAULT \'\',
			price_net INTEGER NOT NULL,
			vat_rate INTEGER NOT NULL DEFAULT 0,
			amount_net INTEGER NOT NULL,
			unit_code TEXT NOT NULL DEFAULT \'\'
		)',
		'CREATE INDEX document_lines_document ON document_lines ( document_id, sort )',
	],
	'steps' => [
		2 => [
			'ALTER TABLE documents ADD COLUMN pdf_locale TEXT NOT NULL DEFAULT \'\'',
		],
		3 => [
			'ALTER TABLE documents ADD COLUMN version INTEGER NOT NULL DEFAULT 0',
		],
		4 => [
			'ALTER TABLE documents ADD COLUMN draft_mark TEXT NOT NULL DEFAULT \'\'',
			'CREATE UNIQUE INDEX documents_draft_mark ON documents ( draft_mark ) WHERE draft_mark <> \'\'',
		],
		5 => [
			'CREATE INDEX documents_sign ON documents ( sign_id ) WHERE sign_id <> \'\'',
		],
		6 => [
			'ALTER TABLE documents ADD COLUMN division TEXT NOT NULL DEFAULT \'\'',
		],
	],
];
