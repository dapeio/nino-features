<?php
declare(strict_types=1);

// The schema of the package, version 1: the entries of the expenses and of the income that has no invoice, the files that belong to an entry and the handovers of a year, in the file of the CRM (Db::addSchema()). Money is whole numbers: cents.
// An entry belongs to no client and to no project: nothing in these tables names one, so that the deletion of a client touches none of them.
//
// entries - one expense or one income each.
//   kind              'expense' or 'income'.
//   number            the name of the entry, 'B<year>-<4 digits>', one counter for each tax year for both kinds; unique. It is a name and no date: it stays when the year of the entry changes.
//   paid_on           'Y-m-d', the day the money moved. Always there.
//   receipt_date      'Y-m-d' of the day on the invoice or the receipt, or '' for the day of paid_on.
//   year              the tax year the entry counts in: a whole number, the year of paid_on unless the owner says another.
//   amount            cents, gross, never 0; a negative amount is a refund.
//   category          the key of a category of the package (a fixed list in its code).
//   share             the percent of the amount that counts, 0 to 100, copied from the category when the entry is made.
//   party             who was paid, or who paid ('' for none), 120 characters at most.
//   subject           what it was for, 200 characters at most, always there.
//   reference         the number the issuer gave the invoice ('' for none), 60 characters at most.
//   foreign_service   1 for a service bought from abroad, else 0.
//   division          the key of a division of the CRM, or ''.
//   note              free text, 2000 characters at most, '' for none.
//   state             'active' counts, 'void' is cancelled: it stays with its files and counts for nothing.
//   version           the number of the writes of the row, which a change names: a change made from an older read is refused, so that two windows do not overwrite each other.
//   draft_mark        what a save of the page names a new entry with, so that a save that is sent twice finds its entry and makes no second one; '' for none, and unique while it is not.
//   created, updated  'Y-m-d\TH:i:s\Z', UTC.
// entry_files - the files of an entry (one entry, up to five): path is the virtual path of the file, '/data/crm/receipts/<year>/<number of the entry>-<n>.<type>', where <year> is the folder the file was put in and <n> the number of
//   the file within the entry; it is given to no second row. sha256 is its checksum, bytes its size, type the kind found in the bytes, name the name it came with and is shown by, never used for a path. The foreign key restricts: the rows of
//   the files are deleted before the entry is (Entries::remove()).
// handovers - one row each time the owner hands a year to the tax adviser: year, at ('Y-m-d\TH:i:s\Z', UTC), by (the address of the account), entries (how many entries the year had), income and expenses (cents, what counted).
return [
	'create' => [
		'CREATE TABLE entries (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			kind TEXT NOT NULL CHECK ( kind IN ( \'expense\', \'income\' ) ),
			number TEXT NOT NULL UNIQUE,
			paid_on TEXT NOT NULL,
			receipt_date TEXT NOT NULL DEFAULT \'\',
			year INTEGER NOT NULL,
			amount INTEGER NOT NULL CHECK ( amount != 0 ),
			category TEXT NOT NULL,
			share INTEGER NOT NULL CHECK ( share BETWEEN 0 AND 100 ),
			party TEXT NOT NULL DEFAULT \'\',
			subject TEXT NOT NULL,
			reference TEXT NOT NULL DEFAULT \'\',
			foreign_service INTEGER NOT NULL DEFAULT 0 CHECK ( foreign_service IN ( 0, 1 ) ),
			division TEXT NOT NULL DEFAULT \'\',
			note TEXT NOT NULL DEFAULT \'\',
			state TEXT NOT NULL DEFAULT \'active\' CHECK ( state IN ( \'active\', \'void\' ) ),
			version INTEGER NOT NULL DEFAULT 1,
			draft_mark TEXT NOT NULL DEFAULT \'\',
			created TEXT NOT NULL,
			updated TEXT NOT NULL
		)',
		'CREATE INDEX entries_year_paid ON entries ( year, paid_on )',
		'CREATE UNIQUE INDEX entries_draft_mark ON entries ( draft_mark ) WHERE draft_mark <> \'\'',
		'CREATE TABLE entry_files (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			entry_id INTEGER NOT NULL REFERENCES entries( id ) ON DELETE RESTRICT,
			path TEXT NOT NULL UNIQUE,
			sha256 TEXT NOT NULL,
			bytes INTEGER NOT NULL,
			type TEXT NOT NULL CHECK ( type IN ( \'pdf\', \'jpg\', \'png\', \'xml\' ) ),
			name TEXT NOT NULL DEFAULT \'\',
			created TEXT NOT NULL
		)',
		'CREATE INDEX entry_files_entry ON entry_files ( entry_id )',
		'CREATE TABLE handovers (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			year INTEGER NOT NULL,
			at TEXT NOT NULL,
			by TEXT NOT NULL DEFAULT \'\',
			entries INTEGER NOT NULL DEFAULT 0,
			income INTEGER NOT NULL DEFAULT 0,
			expenses INTEGER NOT NULL DEFAULT 0
		)',
		'CREATE INDEX handovers_year ON handovers ( year )',
	],
	'steps' => [],
];
