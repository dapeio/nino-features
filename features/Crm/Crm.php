<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\Crm						see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Crm								The core of the CRM: the database all of it keeps its data in (/data/crm.sqlite, with the schema of the core in one piece and a schema of its own for
	 *											every package that docks to it), the number sequences, the settings and the hosts the CRM and the workbench are served under, the band at the head of the
	 *											mails and the way mails leave through the outbox of the kernel, and the panel of the workbench that says what is there and what is missing. What the
	 *											packages build on is a list of places where they enter themselves - Db::addSchema(), Settings::add(), Sequences::add(), Status::add(), Hosts::share(),
	 *											Mail::addWords() - and a way to ask whether the core is on, featureOn(): the core names no package, and a package that docks to it begins its init() with
	 *											that question, since a package is initialised whether or not the core is on.
	 *
	 *											init() registers behaviour and writes nothing: the database is opened on first use, never in an init().
	 *
	 *											THE BACKUP. The database is the one file /data/crm.sqlite, in the DELETE journal mode (no file of a log beside it). The core answers '/nino/admin/backup' (callbackBackup()): the backup does not pack
	 *											the file as it lies but a whole copy of it, made with VACUUM INTO through a connection of its own - the state before a write that is open, which carries the application id of the core and has no free
	 *											pages and no file of a log beside it. The copy is looked at before it is handed over: PRAGMA integrity_check, the full one - every index against its table and the unique keys, so that an index with a wrong,
	 *											a missing or a doubled entry is found, which VACUUM INTO carries over as it is -, and its application id. A file that is not there, one with nothing in it and one that is not the core's by its header - another
	 *											database, a text, a directory - is not handed over and not touched, and the backup packs it as it lies; so is a file of the core that was cut off to less than its header of 72 bytes, which has no header to be told
	 *											by: it is packed as it lies, without an error. A file that is the core's and cannot be copied - it cannot be read, a writer holds it longer than the wait (five seconds), it is damaged, or its copy is -
	 *											makes the callback throw, and the backup ends with the core named (backups_hook, crm); nothing is left in the folder of the copy, and the safety copy before a restore goes on all the same and holds the files as they lie.
	 *											THE RESTORE. The core answers '/nino/admin/restore' (callbackRestore(), which asks restore()), so that the kernel never writes a copy over the database file: after the callback nothing of the database - the file of the archive or what an open copy leaves beside
	 *											it - is left in the staging, whatever the answer is. The copy of the archive is set to the DELETE mode, which it alone has at that moment, and looked at whole (Db::archived() - the integrity check, the application id of the core, the register of
	 *											the schemas with a row of the core whose version this core can read); one that is damaged, is none of the core's (of no byte, a link or a folder, another application id, no register) or comes from a NEWER version of the core is NOT written: the callback
	 *											throws with a sentence that says why and holds no path, the kernel names the core in its answer (backups_restore_callback), and the live database is as it was. A copy that is good is written into the live database with the online backup of SQLite
	 *											(\SQLite3::backup(), page by page under its locks, so that a process that has the file open sees it through its own locking); the file is in the DELETE mode with no file of a log, and the request lets go of what it read. The same where the live file is held by
	 *											another process longer than the wait (five seconds), or is another application's database or a folder or cannot be read, or ext/sqlite3 is not there: nothing is written, the staging is empty of it, the callback throws, the live
	 *											database stays. A live file that is the core's and DAMAGED but opens (the integrity check finds something) is written the same way, page by page under the locks of SQLite, and looked at through the connection afterwards; where SQLite cannot overwrite it
	 *											(a wrong count of pages in the header, a cut-off last page) nothing is written and the callback throws that the live database is damaged and could not be overwritten, and the owner takes the file away and restores again: that remainder is
	 *											named in the manual. A lock or a busy file is never taken for damage: it is waited for at most five seconds, and the answer is kept. Only a live file that is no database for SQLite at all (bytes that are none, a header that is cut off) is
	 *											REPLACED: the copy is written by SQLite into a new file in the same folder, looked at whole, and takes the place of the old by rename() - the old file is never opened by php -; the new file has the mode, and as root the owner, of the old one
	 *											(0644 where that cannot be told); what the old file keeps beside it (-journal, -wal, -shm) is taken away before the rename. The replacement fails closed: a link or a file that is not an ordinary one, a list of the locks (/proc/locks, as the
	 *											kernel asks it, never by opening) that cannot be read, and a lock that another process holds, asked before the copy and again before the rename, each leave the file as it is and make the callback throw with a sentence of its own. THE WINDOW that is
	 *											left is the time between the last question about the locks and the rename(): a process that takes a lock on a file that is no database in just that time loses it to the rename. A process that ends anywhere in this leaves the old file as it was or
	 *											the new one whole; a new file that was left (crm.sqlite.restore-*) is cleared at the start of every restore, whichever way it goes, and by the backup before it copies, and the status of writing names it while it lies. A limit that stays: a run of the
	 *											test phase interrupted between its check that the row stands and the deletion of the project takes that one project with it. The archive with no copy of the database restores none, and that is no failure.
	 *											While the connection to the live file is open nothing opens the file beside it. What the archive holds of the state of the test phase - the row wiping.run with the step of the core, or none - is the state afterwards. A run of the test phase or a deletion of a client that is after its database step when the database is written back does not go on over it: before
	 *											every project it checks that its row stands, and where it does not, it stops with a warning and no failure. The files a package keeps below data/ are put back by the kernel as files, and a package whose files belong to what the database says asks Crm::restore()
	 *											in its own callback of the restore, in whatever order the kernel asks them, and takes its files out of the staging where the answer is kept.
	 *											The callback opens the file for writing, like every connection of the core: a journal that a process that was ended in the middle of a transaction left beside the file (a hot journal) is rolled back by SQLite
	 *											before it reads, so that the file is whole as it was before that transaction and the copy has that state - the one write this callback makes below data/. A writer that holds a transaction open is not waited
	 *											for as long as the transaction has written nothing to the file (its changes are in the cache of its connection until the cache is full or it ends): the copy is the state before it. Where it has written -
	 *											a large transaction, or one at its commit - the callback waits five seconds and throws. Nothing else is made for the copy: no folder below data/, no table, no file of a log.
	 *
	 *											THE FILE IS OPENED ONLY BY ITS CONNECTION. While a process holds a connection to /data/crm.sqlite - and a request of the core does from its first query to its end - nothing of that process opens the file, or its
	 *											-journal, any other way: no file_get_contents, fopen, file, readfile, copy, hash_file, md5_file, sha1_file, SplFileObject, finfo or the like. POSIX locks belong to the process and the file, not to the descriptor
	 *											(fcntl(2)): the close() of ANY descriptor of the process on the file lets go of every lock the process holds on it, those of SQLite included, the write lock of an open transaction among them, and another process then
	 *											writes into the middle of that transaction and the file is damaged - SQLite does not notice, for it keeps the locks it thinks it has in its own memory. This holds for a package too, above all for what it runs inside a
	 *											transaction of the core - the callables of Erasure::add() and Wipe::add(), the schema it enters with Db::addSchema(), the hooks of Settings::add() and Values::addType(): a package asks the core (Db::kindFor(), Db::inspect(),
	 *											Settings::get()) and never opens the file to look at it. Whether a file is the core's is told, for the file a connection is open on, by the device and inode that connection was opened on, and never by reading the file again
	 *											A package makes no connection of its own to the file - no new PDO, no SQLite3 on /data/crm.sqlite - and reads and writes through the connection of the core (Db::pdo(), Db::row(), Db::rows(), Db::exec()): the core knows the connections it made, and only those, when it asks what the file is (Db::held()). A connection that a package made is one it does not know: the question about the file then opens the file beside it, lets go of the locks that connection holds, and another process writes into its transaction. In a process of a test that holds a second connection of its own to the file, as the suites of the packages do, the core reads the header of the file beside it, and that is harmless only while that connection holds no lock.
	 *
	 *											THE PLACES A PACKAGE ENTERS ITSELF. Every call is made from the init() of the package, after
	 *											\Nino\Modules\Crm::featureOn( $appData, 'crm' ) has said yes. Every call names the package that makes it, the same way: the field package of the description where the call
	 *											takes a description (a spec; Settings::add() a list of them), the option package of the last argument, an array $opts, where it takes plain arguments - and the one place that
	 *											says what a package is is Register::package(): a slug, none of the first words of the core's (Api::reserved()) and the key of a feature that is on. What the package may bring is
	 *											what the kernel says of that feature - its folder and its namespace -, never guessed from the call: files lie below that folder (with a separator at its end: features/Foo is not
	 *											features/FooBar), classes in that namespace - the callables of Erasure::add() and Wipe::add(), and the letters of Icons::add() where they are no text (a text there is always the letters; a method is written as [ class, method ] alone), are public static methods of classes there, written as [ class, method ] with a plain method name or as class::method, and both the class and the method are written in the folder of the package - a method that is inherited from a class in a file outside that folder, comes from a trait in such a file or is the language's own (cases and from of an enum) is refused, as are a closure, a function, self, static, parent, a method name that has a :: in it or begins with two underscores, a method that needs more arguments than the place passes it (a place that calls a method says how many it passes), one that takes an argument as a reference where the place passes a value (&$appData is a reference where the place holds the variable; the places say which), and a class that cannot be loaded - its file does not parse or its code throws when it is loaded; the question is answered no at every asking of the request and the warning names the class and the kind of the throwable, never its message and no path; a file that cannot be compiled - a method declared twice, say - is a fatal error of PHP that nothing catches: Register::owned( array &$appData, mixed $package, mixed $value, ?int $arguments = null, array $reference = [] ): bool; the name of the class is read as text against the namespace, letter for letter, before any class is loaded -, routes are the ones the package entered itself, and the pages of the core (/crm/todo and what lies below it) are no package's. Each call
	 *											answers bool - true where all it was given is entered, false with an E_USER_WARNING (a text that carries no personal data: the register, the field that was refused and, for a class that could not be loaded, its name and the kind of the throwable, never its message) where anything was refused, and then none of the list is
	 *											entered. The same description a second time is as good as the first where the place takes a list or a description (Register::add()); Menu::add() refuses a second entry of the same route or key, while Devices::allow() takes the same page again and refuses a page the package did not enter itself, with a warning. Whether a package is removed - for the steps of an open deletion, the data of a package that is gone and the button that takes them away - is asked in one place:
	 *											Register::gone( array &$appData, string $key, string $folder = '' ): bool, true only where the features directory can be read, the kernel knows no feature of the key and refuses no directory, every entry of the directory that is no regular file (a package is a directory for the kernel; .htaccess, .DS_Store, a README are files) is one the kernel knows and the folder - the name the kernel had for it, Register::directory() - is not there; nothing is taken from a name.
	 *											- Db::addSchema( array &$appData, array $spec ): bool       package, version, tables, file (a php file in the folder of the package): the tables of the package in the file of the CRM, only statements on its own tables
	 *											- Settings::add( array &$appData, array $keys ): bool       the keys of the settings the package owns, each with package, its rule, default, before (the key it stands in front of in the list: a key of the core, of its own package or of another package - a position, resolved when the list is read: where a key stands does not depend on which package entered itself first, and keys that stand in front of the same key go by their rank, then by the key of their package, then by their own key; an anchor that is not entered, a ring of keys that stand in front of each other: the key goes to the end by the same order, with no refusal) and what is done after a write
	 *											- Sequences::add( array &$appData, array $spec ): bool      package, category (a number sequence that is no category of the core), format, start
	 *											- Status::add( array &$appData, array $spec ): bool         package, key, rank, state, fix: a line of the status
	 *											- Hosts::share( array &$appData, array $prefixes, array $exact = [], array $opts = [] ): bool   opts package: paths that are the places of the owner and are answered on the CRM host
	 *											- Mail::addWords( array &$appData, string $root, array $opts = [] ): bool   opts package: the root of the words of the package's mails, /feature/<package>/
	 *											- Api::add( array &$appData, array $actions, array $opts = [] ): bool   actions named <package>/<name>; opts package, files, reads, needs
	 *											- Values::addType( array &$appData, array $spec ): bool     package, type, screen, rank: an element type the endpoint and the values screen serve
	 *											- Erasure::add( array &$appData, array $spec ): bool        package, key, count, rows, gather, finish, reason, answer, perm: what the package holds of a client that goes with its deletion; the journal keeps the package as the owner of the step
	 *											- Wipe::add( array &$appData, array $spec ): bool           package, key, rows, gather( &$appData ): array, leftover( &$appData, &$done, $gathered ), count, perm: what the package removes in the test phase; gather reads, in the transaction that deletes, what leftover needs to find its things (a list, which leftover gets as its third argument - [] where the package has no gather; it writes nothing); the list is kept in the row 'wiping.run' of the table settings, by the key of the step - data about persons, in the database and its backup - until the leftover of that step has answered true: a press that finds the row finishes the open leftovers with the lists they held, reads and joins nothing, and then begins a new run; a leftover is given what was read before the rows went, it can run days later and must delete nothing that belongs to somebody again, and it must bear that an entry is gone already; a gather that throws or answers no list that can be held stops the run before anything is deleted (the key step:<key> in the answer) and needs a leftover
	 *											- Records::addKind( array &$appData, array $spec ): bool    package, kind, ...: a kind of record (evidence) the package writes, with its purposes, parent and owner rules
	 *											- Logbook::addKinds( array &$appData, array $kinds, array $opts = [] ): bool   opts package: the kinds of entry a package writes in the logbook (its key is the source of the entries)
	 *											- Notifications::add( array &$appData, array $spec ): bool  package, key, rank, read, write: a switch of the notifications the package owns - its write( &$appData, bool $on ) answers true, or 'denied' where the account may not write it (the answer is 403 not_allowed at the switch), or any other text for a setting that could not be written (500 crm_notify_write)
	 *											The places of the surface /crm, entered the same way (a package that has none of them has no surface):
	 *											- Texts::add( array &$appData, string $directory, array $opts = [] ): bool    opts package: the words of the package for the surface, <locale>.php with flat keys (Surface::addTexts() is the same call)
	 *											- Scripts::add( array &$appData, string $name, string $file, array $opts = [] ): bool   opts package: a script of the package, served by the hash of its content, after the scripts of the core; Scripts::addStyle() the same for a style sheet
	 *											- Scripts::addStyle( array &$appData, string $name, string $file, array $opts = [] ): bool   opts package: a style sheet of the package, on the same terms
	 *											- Surface::addTexts( array &$appData, string $directory, array $opts = [] ): bool   opts package: the same call as Texts::add()
	 *											- Menu::add( array &$appData, string $route, string $word, string $key, array $opts = [] ): bool   opts package: an entry of the rail that leads to a page of the package below /crm
	 *											- Icons::add( array &$appData, array $spec ): bool          package, key, prefix, slot, route, letters: the icon of an app of the package
	 *											- Apps::add( array &$appData, array $spec ): bool           package, key, route, scope, manifest, values, icon: an app of the package; its scope and its manifest lie below its own route
	 *											- Data::add( array &$appData, array $source, array $opts = [] ): bool   opts package: what the package adds to the data block of the page, under its key (the key of the package)
	 *											- Devices::allow( array &$appData, string $route, array $opts = [] ): bool   opts package: lets the devices that stay signed in come back to a page the package entered with Menu::add() or Apps::add()
	 *											What a package calls after it is entered: Clients::add() and Projects::add() (both answer 'wiping' while a run of the test phase is not finished, see Wipe::add()), Projects::share(), Tasks::add(), Tasks::addFrom(), Logbook::add(), Records::add(),
	 *											Logbook::find( array &$appData, string $source, string $kind, array $where, int $limit = 50 ): array - the entries of a source and a kind that is the package's own or one of the core's that the core writes for it (project-added, written by Projects::add() under the key of the package that made the project) -,
	 *											Records::forThings(), Records::ofProject(), Records::of( array &$appData, int $clientId, ?string $kind = null, ?string $purpose = null ): array,
	 *											Records::ofClients( array &$appData, array $ids, string $kind ): array - the records of many clients in one question, by the id of the client (whole numbers or their digits as text; the portions of Records::MOST are put together),
	 *											Clients::ofGroup( array &$appData, string $group ): ?array, Clients::group( string $number ): string and Clients::GROUP (the shape of the group of a client, k-0001: group() answers '' for a text that is no number of a client as the core writes it - K- and at least four digits, with nothing around them, no blank, no line end, no other dash -, ofGroup() null for a text that is not of that shape),
	 *											Clients::complete(), Api::record(), Mail::deliver( array &$appData, array $mails, string $about, bool $many = false, string $key = '', string $kind = 'client', ?array &$ids = null ): string|int
	 *											- the mails of the outbox of the kernel, the id of the outbox of each mail in $ids; the kinds CLIENT, SYSTEM, TEST, VOID and OWNER (OWNER only from a signed-in account of the workbench in a POST: the outbox takes no id otherwise, and each mail is a warning) -,
	 *											Hosts::refuse( array &$request, bool $closed = false ): void and Hosts::towards( string $app, array &$request ): void (from a listener of '/nino/http/request', with the argument it was given; towards() refuses, with a warning, a host that is no name and the host the request is on),
	 *											Surface\Icons::registerIcons() (its class in the namespace of the package that entered the app);
	 *											and the hooks of the manual (callbacks), which answer by returning a value that takes the place of the argument. Two of them ask what a package adds to a client: '/crm/client/view' (argument [ 'client' => the client, 'packages' => [] ]; the listener puts
	 *											its fields under packages.<its key> - Clients::VIEW) and '/crm/clients/view' (argument [ 'clients' => the list, 'packages' => [] ]; the listener puts a map of the id of a client to its fields under packages.<its key> - Clients::VIEWS).
	 *											The listener is a method of a class of the package, written as [ class, method ] ( array &$appData, mixed &$argument ) in its folder (Register::owned()), and answers under the key of its own package and under no other: a closure, a function, a
	 *											method of another package and a key that is none of the listener's are left out with a warning. What comes back is read for packages and for nothing else - a package cannot change a field of the core -, and each part is checked and copied value by value
	 *											when it is taken: texts of valid UTF-8, whole numbers, finite floats, booleans, null and lists of them, six levels deep and at most Clients::PART_BYTES bytes serialised - in the card and in each entry of the list alike. What does not fit leaves out the part of that package with a
	 *											warning (never the answer), a listener that throws is left out with a warning and the others are asked, and crm-clients/get and crm-clients/list answer the parts in packages of the client, an object of the parts by key ({} where none). The file doc/ of the catalogue has no section for these places, so
	 *											this list is the one place that names them all.
	 *
	 *											THE CALLS A PACKAGE MAKES OF THE CORE. What the packages that are built on the core call, declared here word for word - the class of the namespace \Nino\Modules\Crm, the method, its signature as php says it, and what it does; a constant is
	 *											given with its value. A test holds each of them by reflection (crm-smoke): a signature or a value that changes is a failure, and so is a line of this list that is no longer what the code says. What is not on this list
	 *											is not for packages - the classes of the core call each other as they like, and a package that calls what is not here is on its own. A package is code of the site, with the rights of the kernel: nothing here is a sandbox, and what the database calls let it write - Db::exec(), Db::pdo() - passes no check of the core:
	 *											- Crm::MANAGE_PERM = '/_admin/crm/manage'
	 *											- Crm::featureOn( array &$appData, string $key ): bool: whether a feature is on - the core, or a package
	 *											- Crm::restore( array &$appData, array &$args ): string: whether the live database is now the one of the archive (restored) or stays as it is (kept), done once for a request, never throws: a package that keeps files below data/ that belong to the database asks it in its own callback of '/nino/admin/restore' and takes its files out of the staging where the answer is kept
	 *											- Crm::siteName( array &$appData ): string: the name of the site
	 *											- Api::ROUTE = '/crm/api'
	 *											- Api::add( array &$appData, array $actions, array $opts = [] ): bool: enter the actions of a package; opts package, files, reads (the actions that only read: after any other action that was run, whatever it answers, the endpoint drops the page cache of the site), needs
	 *											- Api::made( array &$appData, string $line ): void: the line of the activity log an action makes of what it did, put into the log after it answered 200 - cleaned by the kernel
	 *											- Api::record( array &$appData, string $line ): bool: a line of the activity log (\Nino\Activity::record() under the key of the core): the actor is the one the kernel finds - the account that is signed in, else feature:crm -; the kernel cleans the line and cuts it at 300 characters
	 *											- Api::id( array &$request, array $data, string $code, string $key = 'id' ): ?int: the id an action was posted, or the answer 400 with the code it is given
	 *											- Api::run( array &$request, callable $run, bool $reads = false ): void: one action: what throws in it is the answer 500 crm_database or a refusal, never a fault of the page - except a database that another process holds for longer than the connection waits (Db::occupied()), which is the 503 with Retry-After: crm_busy_unsure, which does not say that nothing was changed, and crm_busy, "nothing was changed", only for an action that says $reads - that it only reads
	 *											- Api::busy( array &$request, bool $reads = false ): void: the answer of Api::run() to a held database - 503 with Retry-After, the code crm_busy_unsure, or crm_busy where $reads is true, which an action says that only reads or that the lock stopped before anything was written - for an action that answers it where it meets the lock itself
	 *											- Api::asked( array &$appData, string $hook, array $args ): array: what the listeners of a hook answer, each asked on its own with a copy of $args: what a listener returns, unless that is null, takes the place of its argument, and the answers come in the order of the listeners; a listener that throws, or returns a value that is neither null nor an array, is caught with a warning and its answer is null in the list - the caller that asks for a veto refuses then; a name of a hook that is no path of lower case words is an InvalidArgumentException
	 *											- Clients::GROUP = '/^k-[0-9]{4,}$/D'
	 *											- Clients::VIEW = '/crm/client/view'
	 *											- Clients::VIEWS = '/crm/clients/view'
	 *											- Clients::PART_DEPTH = 6
	 *											- Clients::FIELDS = {"company":120,"name":120,"street":120,"zip":12,"city":80,"country":2,"email":160,"phone":40,"vat_id":20,"buyer_reference":100,"notes":2000}: the fields of a client and the most characters of each
	 *											- Clients::COUNTRIES = ["DE","AT","CH","NL","BE","LU","DK","FR","IT","ES","PT","PL","CZ","SE","NO","FI","IE","GB","US"]: the countries a client's data is offered in
	 *											- Clients::PART_BYTES = 16384
	 *											- Clients::LIST_BYTES = 1048576
	 *											- Clients::get( array &$appData, int $id ): ?array: a client by its id
	 *											- Clients::list( array &$appData ): array: all clients, by number
	 *											- Clients::add( array &$appData, array $input, array $posted = [] ): array|string: make a client with the next number and the next id - any of FIELDS, business (a flag) and division (a key of Divisions::known(), or '' for none: a key beside FIELDS, not one of them); every value is checked, and the answer is the client with packages (what the listeners of the hook answered) or why not: wiping, empty, email:email, long:<field>, format:<field> (format:division for a key no division has); it begins a transaction of its own and is refused inside one
	 *											- Clients::change( array &$appData, int $id, array $input, array $posted = [] ): array|string: change the fields of a client that are given, as add() checks them (a division that is not sent stays, also where its element is gone, and so does the same key sent a second time; another key that no division has is format:division), in one transaction of its own; unknown for a client that is none; where a lock stops the read after its COMMIT it throws, and app data Clients::WRITTEN holds the id of the client: the change is written
	 *											- Clients::byEmail( array &$appData, string $email ): array: the ACTIVE clients whose own address the address is - without regard to case and the blanks around it, the lowest id first, none for an address that is empty or longer than the field; more than one is possible, and a caller that acts for one of them asks the owner which
	 *											- Clients::byNumber( array &$appData, string $number ): ?array: a client by its number
	 *											- Clients::title( array $client, string $fallback = '' ): string: how a client is called
	 *											- Clients::complete( array $values ): bool: whether the master data are complete for an invoice
	 *											- Clients::group( string $number ): string: the group of a number
	 *											- Clients::ofGroup( array &$appData, string $group ): ?array: the client of a group
	 *											- Clients::view( array &$appData, array $client ): array: a client with what the packages add
	 *											- Clients::views( array &$appData, array $clients ): array: the clients with what the packages add
	 *											- Db::addSchema( array &$appData, array $spec ): bool: enter the schema of a package
	 *											- Db::ensure( array &$appData ): int: make or raise the schemas of the file
	 *											- Db::exec( array &$appData, string $sql, array $params = [] ): int: run one statement, prepared: how many rows it changed - a package is code with the rights of the kernel and writes past every check of the core with it: the tables of the core are not the package's, only those it enters with Db::addSchema() are
	 *											- Db::occupied( PDOException $e ): bool: whether a failure of the database is the lock of another process that was not let go within Db::BUSY (SQLITE_BUSY or SQLITE_LOCKED, an extended code counted as the code it extends), and nothing else
	 *											- Db::pdo( array &$appData ): PDO: the connection of the request - a package is code with the rights of the kernel and writes past every check of the core with it: the tables of the core are not the package's, only those it enters with Db::addSchema() are
	 *											- Db::row( array &$appData, string $sql, array $params = [] ): ?array: one row or none - a package is code with the rights of the kernel and writes past every check of the core with it: the tables of the core are not the package's, only those it enters with Db::addSchema() are
	 *											- Db::rows( array &$appData, string $sql, array $params = [] ): array: all rows of a question - a package is code with the rights of the kernel and writes past every check of the core with it: the tables of the core are not the package's, only those it enters with Db::addSchema() are
	 *											- Db::transaction( array &$appData, callable $work ): mixed: one write transaction (BEGIN IMMEDIATE) for a package: $work( PDO $pdo ) runs under the write lock, what it answers is the answer, and the changes are committed when it returns; what it throws takes everything back and goes on. The write ways of the core - Logbook::add(), Records::add() - join it, and a transaction that is open already is joined in a savepoint, so that what $work throws takes back what it wrote and nothing else. Clients::add(), Clients::change() and the deletion of a client begin a transaction of their own and are refused inside one
	 *											- Divisions::HOLDS = '/crm/division/holds': asked what keeps a division from being deleted (Divisions::holds()); every listener is asked on its own and adds entries (key, count from 1, why, names) to the list holds of its argument, and a listener that throws, answers in no form, or answers an entry of no form - a key that is no slug or is crm, a count that is no whole number from 1 - holds the division with the entry of the core (key crm, count 1); the veto of the kernel for a delete of a division asks it under the lock of the type, so a listener only reads, through Db:: of the core
	 *											- Divisions::list( array &$appData, string $locale = '' ): array: the divisions in the order of their field order, key, title (the key where there is none) and order of each; none where the owner made none
	 *											- Divisions::known( array &$appData, string $key ): bool: whether a division has this key; '' is none
	 *											- Divisions::title( array &$appData, string $key, string $locale = '' ): string: how a division is called; for a key that no division has - one that is stored and whose element is gone - the word "Unknown (<key>)" in the language of the request, and '' for ''
	 *											- Erasure::add( array &$appData, array $spec ): bool: enter what a package holds of a client that goes with it
	 *											- Erasure::peel( callable $run, string $table, string $column, int $client, array $only = [] ): int: delete the rows of a table of a client that name themselves, the rows nobody names first
	 *											- Format::country( string $code, string $locale ): string: the name of a country in a language
	 *											- Format::day( string $date, string $locale ): string: a day as the language of the reader writes it
	 *											- Hosts::share( array &$appData, array $prefixes, array $exact = [], array $opts = [] ): bool: paths that every host answers
	 *											- Hosts::refuse( array &$request, bool $closed = false ): void: turn a request away
	 *											- Hosts::towards( string $app, array &$request ): void: move a request to another host
	 *											- Logbook::add( array &$appData, array $entry ): array|string: write an entry
	 *											- Logbook::addKinds( array &$appData, array $kinds, array $opts = [] ): bool: enter the kinds a package writes without a sentence
	 *											- Logbook::find( array &$appData, string $source, string $kind, array $where, int $limit = 50 ): array: the entries of a source and a kind
	 *											- Logbook::scrub( string $value ): string: a text made fit for a sentence of the logbook
	 *											- Logbook::who( array &$appData ): string: the account that is signed in, or system
	 *											- Logbook::VALUE = 200: the most characters of a value of an entry and of the address of its author
	 *											- Mail::deliver( array &$appData, array $mails, string $about, bool $many = false, string $key = '', string $kind = 'client', ?array &$ids = null ): string|int: hand mails to the outbox
	 *											- Mail::addWords( array &$appData, string $root, array $opts = [] ): bool: enter the root of the words of the mails of a package
	 *											- Mail::attempt( array &$appData, string $about, array|int $failed, Closure $make ): mixed: make a mail, or say why it was not made - a template or a word the project lacks is a warning that names the mail, nothing is sent, and the answer is $failed
	 *											- Mail::body( array &$appData, string $name, bool $own = false ): string: the markup of the template of a mail; a project without it, or with an empty one, throws \OutOfBoundsException (caught by attempt())
	 *											- Mail::text( array &$appData, string $key, string ...$params ): string: a word of a mail below a root entered with addWords(), in the language speak() set; a missing word throws \OutOfBoundsException (caught by attempt())
	 *											- Mail::speak( array &$appData, string $locale ): string: read the words of a mail in another language - the answer is what to put back with resume() in a finally
	 *											- Mail::resume( array &$appData, string $before ): void: read the words in the language speak() answered
	 *											- Erasure::HOLDS = '/crm/client/holds': the hook a package listens to to hold a client back from its deletion; every listener is asked on its own and adds entries (key, label, count from 0, blocks, why) to the list holds of its argument - it can add a hold and take none away - and a listener that throws, answers in no form, takes the list away or answers an entry of no form or under the key crm holds the client with the entry of the core (key crm, blocks, a sentence of the surface), after those of the packages
	 *											- Overview::HOOK = '/crm/overview': asked with [ 'packages' => [], 'needs' => [], 'division' => null|''|key, 'filtered' => [] ]; a listener puts its part under packages and what needs the owner into needs, and - where it narrowed both to the division (null for all the divisions, '' for what has none, a key for what holds exactly that key, also one no division has any more) - adds its key to filtered (for null the list stays empty: nothing is narrowed, and the answer of the overview has it empty whatever a listener says); one that does not narrow shows what it shows for all the divisions and leaves filtered alone, and the answer of the overview names only the parts that are in filtered and under packages (the core's own count of the clients is named crm)
	 *											- Projects::FIGURES = '/crm/project/figures'
	 *											- Projects::HOLDS = '/crm/project/holds': asked what keeps a project from being deleted or from changing its client (Projects::holds()); every listener is asked on its own and adds entries (key, count from 1, delete, client, why, names) to the list holds of its argument, and a listener that throws, answers in no form, or answers an entry of no form - a key that is no slug or is crm, a count that is no whole number from 1, a delete or a client that is there and is no bool - holds the project with the entry of the core (key crm, delete and client, code crm_project_unanswered); a flag that is not there is false; the deletion of a client asks it inside its write transaction, after the rows of the client are gone, so a listener only reads, through Db:: of the core - it writes nothing, opens no file of the database and takes no lock
	 *											- Projects::ID = '/^[A-Za-z0-9][A-Za-z0-9_-]{0,99}$/D'
	 *											- Projects::forget( array &$appData ): void: forget what the request kept of the projects
	 *											- Projects::get( array &$appData, string $id ): ?array: a project - with its phase, its star and its division (the key as the project holds it, also where no division has it any more; '' for none)
	 *											- Projects::named( string $id, string $title ): string: the name a project is shown by
	 *											- Projects::ofClient( array &$appData, string $clientNumber ): array: the projects of a client
	 *											- Projects::list( array &$appData, ?string $clientNumber = null, bool $openOnly = false, string $search = '' ): array: the projects, the newest first, of one client (its number) or of all, the open ones only where asked, those whose title or number holds the search text; each with the figures the packages add, its phase, its star and its division
	 *											- Projects::sharedWith( array &$appData, int $clientId ): array: the projects released to a client that are not its own, the earliest release first - [] for an id that is none and for a release whose project is gone
	 *											- Projects::waiting( array &$appData, string $project, int $clientId ): ?array: what holds the files of a project back from its client, as the packages say it (key, id, label, detail), null where nothing does or the project is ''; a listener that throws or answers in no form holds them back with the entry of the core - key crm, id unanswered, the sentence for the owner as the label, no detail - in its place in the order of the listeners; the project is one that is there - what the listeners are told is the text as it was given
	 *											- Projects::state( array &$appData, string $id ): array: what the owner decided about a project - phase, favorite and division (the key as the row holds it; '' for none, for a project without a row too); a project is given the division its client has by default once, when it is made - whichever way, add() among them -, and no later change of the client's default moves it
	 *											- Projects::setDivision( array &$appData, string $id, string $key ): array|string: give a project a division ('' for none, a key of Divisions::known(), or the key the project holds already); one statement changes the division and takes the phase out of the project where it does not fit the new one (a phase fits where its division is '' or the project's is '' or both are the same or no division has the phase's key); the answer is the state with id, division and phase_cleared, or unknown (no such project) or invalid (a key no division has)
	 *											- Projects::exists( array &$appData, string $id ): bool: whether a project is there, read at the time of the call past the element cache of the request - the kernel's file reader reads the type file anew only where its modification time or size differs from the last read of the request, so that a type file another process wrote in the same second with the same size can be the one read before; false for an id that is none and for an id the list of the projects does not have, a \RuntimeException wherever nobody knows which projects there are (the type file is not there, is no array, has no model or an empty one, has no bucket for all, a bucket or an element that is none) - never "there" and never "gone"; true of the moment it was read, no lock: asked inside Db::transaction() it is as sure as the transaction
	 *											- Projects::add( array &$appData, int $clientId, array $project, array $by ): array|string: make a project for a client, the opening for packages - project: title, description, started and packages; by: source (the key of the package), text (the sentence of the logbook), ref and by; the answer is project, or why not (wiping, source, text, ref, by, title, description, started, client, inactive, type, refused, write)
	 *											- Projects::share( array &$appData, string $project, int $clientId, array $by ): array|string: release a project to a client with the key of the package as the source and a reference of its own; created says whether this call made the release
	 *											- Projects::unshare( array &$appData, string $project, int $clientId, array $by = [] ): array|string: end the release of a project to a client; removed says whether this call ended it
	 *											- Projects::sharesOf( array &$appData, string $project, ?int $clientId = null ): array: the clients a project is released to, the earliest release first, each with client_id, number, title, active, since, by, source and ref
	 *											- Wipe::unfinished( array &$appData ): bool: whether a run of the test phase is not finished (the row wiping.run is there, readable or not); asked inside Db::transaction() it is true of the moment the package writes - where it is true the package makes nothing; a database that cannot be read throws the \PDOException
	 *											- Projects::titles( array &$appData ): array: the titles of all projects, by id
	 *											- Records::of( array &$appData, int $clientId, ?string $kind = null, ?string $purpose = null ): array: the records of a client
	 *											- Records::ofClients( array &$appData, array $ids, string $kind ): array: the records of many clients
	 *											- Records::names( array &$appData, string $thing, string $id ): bool: whether a record names a thing
	 *											- Records::AGENT = 300: the most characters of the browser a record keeps
	 *											- Records::hash( string $text ): string: the hash of a shown text, what a record keeps beside it and what an agreement is compared by (64 hexadecimal characters)
	 *											- Records::source( array &$appData, array $request ): array: the ip and the agent of the request being answered, as a record keeps them
	 *											- Records::addKind( array &$appData, array $spec ): bool: enter a kind of record a package writes - package, kind, thing, purposes, logbook, parent, foreign, owner, label; false, with a warning, where the description is refused
	 *											- Records::add( array &$appData, array $input ): array|string: keep a record in a transaction of its own (or in a savepoint of the transaction that is open), the record as of() has it or why not: kind, origin, client, member, ref, at, thing, project, purpose, parent, logbook, shown
	 *											- Records::insert( array &$appData, PDO $pdo, array $input ): array|string: keep a record on the connection of the core, in the transaction the caller holds - as add() answers; connection for a connection that is not the core's
	 *											- Sequences::add( array &$appData, array $spec ): bool: enter a number sequence
	 *											- Sequences::next( array &$appData, PDO $pdo, string $category, int $year, int $start = 1 ): int: take the next number inside a transaction
	 *											- Sequences::upcoming( array &$appData, string $category, int $year, int $start = 1 ): int: the number the next one would get, taken or not
	 *											- Register::owned( array &$appData, mixed $package, mixed $value, ?int $arguments = null, array $reference = [] ): bool: whether a value is a callable of the package - [ class, method ] or class::method, public and static, the class in the namespace of the feature and both in its folder; anything else is no
	 *											- Register::package( array &$appData, mixed $key ): ?array: who a package is - key, folder and space for a slug that is the key of a feature that is on and none of the first words of the core, else null
	 *											- Register::word( mixed $value, int $most = 40, string $joiner = '-' ): bool: whether a value is a word of lower case letters and digits, joined by the joiner ('-' or '_'), beginning with a letter, at most $most characters - a key of a setting, the slug of a feature
	 *											- Settings::add( array &$appData, array $keys ): bool: enter the settings of a package
	 *											- Settings::all( array &$appData ): array: all settings
	 *											- Settings::get( array &$appData, string $key ): string: one setting
	 *											- Settings::oneOf( string $key, string $value, array $words ): array|string: the rule of a setting that is one of a list of words
	 *											- Settings::start( array &$appData, string $category ): int: the start number of a category
	 *											- Settings::set( array &$appData, string $key, mixed $value ): string|true: write a setting that passes the rule of its key - a key nobody entered is unknown, a value that fails is value:<key>, a key that is read only is refused - and tell the packages; the settings of the core are keys like the others, and a package writes its own
	 *											- Settings::note( string $key, string $value ): array|string: the rule of a text with line breaks of at most 2000 characters, as a key of a package takes it: the text, or [ 'value:<key>' ]
	 *											- Settings::line( string $key, string $value, int $most ): array|string: the rule of one line of plain text of at most $most characters, which may be empty
	 *											- Settings::flag( string $key, string $value ): array|string: the rule of a switch, '0' or '1'
	 *											- Settings::host( string $key, string $value ): array|string: the rule of a host, in lower case, or empty for none
	 *											- Settings::validHost( string $host ): bool: whether a text is a name a host setting may hold
	 *											- Settings::isSiteHost( array &$appData, string $host ): bool: whether a name is the host of the website, which a host setting may not be
	 *											- Settings::ownerName( array &$appData ): string: the name of the owner
	 *											- Settings::readOnly( array &$appData, string $key ): string: one setting read through a connection that only reads, '' where it cannot be read - what a caller that decides by the answer must not do with an empty one
	 *											- Settings\Api::SAVE = '/crm/settings/save'
	 *											- Status::add( array &$appData, array $spec ): bool: enter a line of the status
	 *											- Status::DENIED = 'permission': the word a fix of a line gives where the account that presses it lacks a right the fix needs; the press is the 403 crm_setup_denied. No other reason is this word
	 *											- Surface::addTexts( array &$appData, string $directory, array $opts = [] ): bool: the words of a package for the surface
	 *											- Surface::plain( array &$request, int $status, string $body ): void: answer a request with a plain text of a status from 100 to 599, no file, not kept by a cache; another status is the answer 500 and a warning
	 *											- Surface::page( array &$appData, array &$request, string $app ): void: the page of the surface or of an app that was entered, under the gate of the surface: the login for nobody, the page that says so for an account without the permission of the CRM; an app nobody entered is the page of the surface
	 *											- Surface\Data::add( array &$appData, array $source, array $opts = [] ): bool: what a package adds to the data block of the page
	 *											- Surface\Apps::add( array &$appData, array $spec ): bool: enter an app of a package - package, key, route, scope, manifest, values, icon; the same description twice is as good as once; false, with a warning, for a key or a route another app has
	 *											- Surface\Icons::add( array &$appData, array $spec ): bool: enter the icon of an app - package, key, prefix, slot, route, letters or shape, keep; false, with a warning, where the description is refused
	 *											- Surface\Icons::registerIcons( array &$appData, string $app, ?string $class = null ): bool: register the routes of the icon of an app that was entered (its class is one of the package)
	 *											- Surface\App::COLOURS = {"page":"#f3f5f7","bar":"#ffffff","page-dark":"#14181d","bar-dark":"#1c2127"}: the colours of the surface a manifest names
	 *											- Surface\App::values( array &$appData, string $dir, string $app = 'crm' ): array: the tokens the head of a page of an app is filled with - the manifest, the icon for iOS, the colours of the bar and the title
	 *											- Surface\App::json( array $document ): string: the json of a manifest, its strings with their brackets as \u005b and \u005d, so that a fill or a shortcode in a name is not read
	 *											- Surface\App::icons( array &$appData, string $dir, string $app = 'crm' ): array: the icons of the manifest of an app
	 *											- Surface\Scripts::add( array &$appData, string $name, string $file, array $opts = [] ): bool: a script of a package
	 *											- Surface\Scripts::addStyle( array &$appData, string $name, string $file, array $opts = [] ): bool: a style sheet of a package
	 *											- Surface\Texts::add( array &$appData, string $directory, array $opts = [] ): bool: the words of a package for the surface
	 *											- Surface\Texts::word( array &$appData, string $key ): string: one word in the language of the request
	 *											- Surface\Texts::locale( array &$appData ): string: the language of the request
	 *											- Surface\Texts::all( array &$appData ): array: all words in the language of the request
	 *											- Values::START = '/crm/element/start'
	 *											- Values::addType( array &$appData, array $spec ): bool: enter an element type of the values screen
	 *											- Values::permit( array &$appData, array &$request, string $perm ): bool: whether the account holds the permission - where not, the refusal is the answer (413 post_too_large or 403 csrf with no valid token, also on a route that has the token guard off for any method but GET, HEAD and OPTIONS, 401 session with no account, 403 not_allowed without the permission): the guard of the kernel, \Nino\Auth::guard(), asked in this one place, and for a request it lets pass the daily backup (Backups::maybeRun(), once a day, at the most once for a request, never for a request the guard refused - one that passed the guard of the endpoint has asked for it, also where the action then refuses it for a permission of its own); it writes no line of the log and loads no base texts; the first thing an action of a package does
	 *											- Values::posted(): array: the data of the action as the workbench posts them - the field data of the post, read as json, which the endpoint fills with the body it decoded for the length of the call; [] for anything that is no object
	 *											- Values::string( array $data, string $key, string $default = '' ): string: a posted value as text, never a cast (\Nino\Http::string()): a text is itself, a whole or a decimal number is its text, anything else is the default; not trimmed
	 *											- Values::scoped( array &$appData, string $prefix, string $perm ): bool: whether the account holds the permission for the fields below a prefix (\Nino\Auth::scoped()): an account that was described in detail for the panel needs the permission itself, any other holds what its door gives
	 *											- Values::workbench( array &$appData ): bool: make sure the shell of the workbench is loaded; the endpoint does it before every action, a package that reads the post as the workbench does or calls the may*() calls of the Elements panel outside an action asks it first
	 *											- Wipe::add( array &$appData, array $spec ): bool: enter what a package removes in the test phase
	 *											- Wipe::peel( callable $run, string $table, string $column ): int: delete the rows of a table that name themselves
	 *											THE NAMES A SCRIPT OF A PACKAGE CALLS under Nino.crm (the script of the surface, after the core's own), held by the script suite like the list above: the points a package registers at and the kit it draws with -
	 *											Nino.crm.division.get(; Nino.crm.division.list(; Nino.crm.division.listen(; Nino.crm.kit.make(; Nino.crm.state.own(; Nino.crm.keys.add(; Nino.crm.menu.add(; Nino.crm.pages.add(; Nino.crm.overview.addTile(; Nino.crm.wipe.addCount(; Nino.crm.cards.addTab(; Nino.crm.cards.addFact(; Nino.crm.cards.define(; Nino.crm.cards.addHead(; Nino.crm.overview.addBlock(; Nino.crm.overview.addNeed(; Nino.crm.overview.addData(; Nino.crm.settings.addTab(; Nino.crm.settings.addSection(; Nino.crm.search.add(; Nino.crm.lists.addColumn(; Nino.crm.lists.addMark(; Nino.crm.logbook.addKind(; Nino.crm.setup.addStep(; Nino.crm.apps.add(; Nino.crm.kit.publish( ) - and the members of the kit that Nino.crm.kit.make( name ) gives: kit.append(; kit.ask(; kit.badge(; kit.card(; kit.cardList(; kit.clear(; kit.clientField(; kit.dmy(; kit.el(; kit.formList(; kit.formOf(; kit.format.locale(; kit.has(; kit.icon(; kit.iconButton(; kit.kv(; kit.link(; kit.menu(; kit.note(; kit.submitter(; kit.t(; kit.toast(; kit.unsaver(; kit.valuesOfForm(; kit.api(; kit.call(; kit.crumb(; kit.search(; kit.sortHead(; kit.keepSearch(; kit.refuseAt(; kit.failed(; kit.errorText(; kit.saver(; kit.reveal(; kit.loading(; kit.loadFailed(; kit.data(; kit.dialog(; kit.head(; kit.format.money(; kit.format.parseMoney(; kit.format.rate( ). The kit that Nino.crm.kit.make( name ) gives has exactly these members, held against what the core hands over at run time, name for name (THE MEMBERS OF THE KIT): kit.PAGE_SIZE kit.PHONE kit.api kit.append kit.ask kit.badge kit.call kit.card kit.cardBody kit.cardList kit.cardTabs kit.charCount kit.clear kit.clientField kit.clientTitle kit.copyText kit.crumb kit.data kit.dialog kit.dmy kit.el kit.errorText kit.extra kit.extraText kit.failed kit.formList kit.formOf kit.format kit.has kit.head kit.headChoice kit.headHasAction kit.headItems kit.headLines kit.headParts kit.hm kit.icon kit.iconButton kit.keepRoles kit.keepSearch kit.key kit.kv kit.link kit.loadFailed kit.loading kit.menu kit.note kit.pagerOf kit.phone kit.pickerClients kit.post kit.projectLabel kit.projectNo kit.projectText kit.quietField kit.quietText kit.recordWho kit.refresh kit.refuseAt kit.refusedText kit.reveal kit.route kit.saveFrom kit.saver kit.search kit.settingsOrdered kit.showLink kit.showRecord kit.sitePage kit.sortHead kit.stamp kit.step kit.submitter kit.t kit.toast kit.today kit.unsaver kit.valuesOfForm kit.wordOf kit.words kit.workbench. The object a page of a package is given when it draws (Nino.crm.pages.add(), the function draw( inner, where )) is the kit of the page and has exactly these members, held the same way (THE MEMBERS OF THE OBJECT OF A PAGE): inner.PAGE_SIZE inner.PHONE inner.alive inner.api inner.append inner.arm inner.ask inner.badge inner.call inner.card inner.cardBody inner.cardList inner.cardTabs inner.charCount inner.clear inner.clientField inner.clientTitle inner.copyText inner.crumb inner.data inner.dialog inner.dmy inner.el inner.errorText inner.extra inner.extraText inner.failed inner.form inner.formList inner.formOf inner.format inner.has inner.head inner.headChoice inner.headHasAction inner.headItems inner.headLines inner.headParts inner.hm inner.hostCard inner.icon inner.iconButton inner.keepRoles inner.keepSearch inner.kv inner.link inner.loadFailed inner.loading inner.main inner.menu inner.mine inner.note inner.pagerOf inner.phone inner.pickerClients inner.post inner.projectLabel inner.projectNo inner.projectText inner.quietField inner.quietText inner.recordWho inner.refresh inner.refuseAt inner.refusedText inner.release inner.reveal inner.route inner.saveFrom inner.saver inner.search inner.settingsOrdered inner.showLink inner.showRecord inner.sitePage inner.sortHead inner.stamp inner.statusLine inner.step inner.submitter inner.t inner.title inner.toast inner.today inner.unsaver inner.valuesOfForm inner.wordOf inner.words inner.workbench - inner.alive( ) says whether the page is still the one shown, inner.main is the node the page is drawn in, inner.arm( ) and inner.release( ) hold and let go of a form that was not stored. kit.saver( slot, node, run, dirty, busy, strict, discard ) makes a save of the screen known to the shell; discard is called where the person answers the question before the screen is left with Discard and dirty( ) says the form holds input that was not stored, so that a package drops what it keeps of that input beyond the screen (it is not called for a form with nothing unstored or where the person stays). kit.icon( name ) is an inline SVG of Lucide ('pencil', 'copy', 'arrow-up', 'arrow-down', 'trash-2', 'ellipsis'; any other name is a TypeError), and kit.iconButton( name, label, attrs ) a button that shows it with the label as its title and aria-label - the way a row's edit, duplicate, up, down and delete are drawn, never as a character; attrs are those of kit.el(), danger : true makes the button red. kit.menu() draws a label of '⋯' alone as the ellipsis icon, named by its aria. Nino.crm.division.get( ) answers the division the surface is narrowed to by the switch of the rail: null for all divisions, '' for the ones that have none, else the key of a division; Nino.crm.division.list( ) answers the divisions of the business, each with key, title and order, in the order the switch has them - none where the business has none; Nino.crm.division.listen( listener ) calls listener( division ) with the same values after each change and answers the function that takes the listener away. A tile or a block of the overview belongs to the package whose kit (Nino.crm.kit.make( key )) the script made last while it loaded, and a need to the package its kind names: where the overview is narrowed to a division, each of them whose package is not among the ones that narrowed its part (filtered) says all divisions. A name that is not in these lists is not the core's to give. What else is under Nino.crm is for the core's own scripts.
	 *
	 *	@package					Dape/Nino
	 */
	class Crm {

		/**	The one permission of the CRM: the panel of the workbench, the surface and the API behind it	*/
		public const string MANAGE_PERM = '/_admin/crm/manage';

		/**	Where the live file cannot be read, a restore raises the counters of the clients of the copy - the ids and the numbers - by this much above their highest: a gap is harmless, an id or a number given twice is not	*/
		private const int ID_GAP = 1000000;

		/**	The least the next number of a client is - one above the highest number a client has or had - as Clients::add() counts it (Clients::HIGHEST), asked of a file	*/
		private const string NUMBERS = 'SELECT MAX( COALESCE( ( SELECT MAX( CAST( SUBSTR( number, 3 ) AS INTEGER ) ) FROM clients ), 0 ), COALESCE( ( SELECT next - 1 FROM sequences WHERE category = \'client\' AND year = 0 ), 0 ) ) + 1';

		/**	How often a restore looks at the live file to see that it has given no id in the meantime, before it says the file is in use	*/
		private const int LOOKS = 5;

		/**
		 *	Register the places the core owns while it is on: the number sequence of the clients, the line of the status, the words of the mails, the band at the head of every mail,
		 *	the hosts and the hook of the backup (callbackBackup()). Nothing is opened or written
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			\Nino\Modules\Crm\Sequences::init( $appData );
			\Nino\Modules\Crm\Status::init( $appData );
			\Nino\Modules\Crm\Mail::init( $appData );
			\Nino\Modules\Crm\Mail::registerHead( $appData );

			// The names the installation answers under: the app (the workbench), the CRM and its start page
			\Nino\Modules\Crm\Hosts::init( $appData );

			// The element types of the core (the projects, the divisions and the phases), the vetoes that keep them whole, and the endpoint with the actions of the core
			\Nino\Modules\Crm\Values::init( $appData );
			\Nino\Modules\Crm\Divisions::init( $appData );
			\Nino\Modules\Crm\Projects::init( $appData );
			\Nino\Modules\Crm\Api::init( $appData );

			// The page /crm with its login, its devices that stay signed in and its files
			\Nino\Modules\Crm\Surface::init( $appData );

			// What the backup packs of the database is a copy that is whole, made by the core when the backup asks for it
			\Nino\Callbacks::registerCallback( $appData, '/nino/admin/backup', [ self::class, 'callbackBackup' ] );
			\Nino\Callbacks::registerCallback( $appData, '/nino/admin/restore', [ self::class, 'callbackRestore' ] );
		}

		/**
		 *	Hand the backup a whole copy of the database: the file is copied with VACUUM INTO into the folder of the run, under the name it has below data/, the copy is checked (integrity_check and the application id, Db::backup()), and the backup packs
		 *	the copy where the live file stands. What is not the core's is not handed over and not touched - a file that is not there, one that has nothing in it, another database, a text, a directory, and a file of the core that is cut
		 *	off to less than its header of 72 bytes: the backup packs it as it lies, as it would without this callback, and says nothing. What is the core's and cannot be copied - it cannot be read, a writer that has written to the file holds it for longer than the wait,
		 *	it is damaged or its copy is - throws, and the backup ends with the core named: nothing falls back to the live file; before it throws, the callback lets go of the connections of the request (the connection of the core, the reader of the settings), because the backup then packs the file as it lies and opens it beside any connection that is still open. The file is opened for writing, so that a hot journal beside it is rolled back first (Db::backup()). Nothing else is made here: no folder
		 *	below data/, no table, no row, and the connection of the request is not used
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$args				(reference) dataDir: the live data directory, staging: the folder of this run for this feature
		 *
		 *	@return 	void
		 *
		 *	@throws		\RuntimeException					The arguments are not what the backup gives
		 *	@throws		\PDOException							The database of the core cannot be copied
		 */
		public static function callbackBackup( array &$appData, array &$args ): void {

			if( is_string( $args['dataDir'] ?? null ) === false || is_string( $args['staging'] ?? null ) === false || $args['dataDir'] === '' || $args['staging'] === '' )
				throw new \RuntimeException( 'the backup did not say where the data is and where the copy goes' );

			$name = basename( \Nino\Modules\Crm\Db::FILE );

			// What a replacement of a database left on the way is data of an archive and no database: it never gets into a backup, and goes before the copy is made
			\Nino\Modules\Crm\Db::clearLeft( $args['dataDir']. '/'. $name );

			try {
				\Nino\Modules\Crm\Db::backup( $args['dataDir']. '/'. $name, $args['staging']. '/'. $name, \Nino\Modules\Crm\Db::held( $appData ) );
			}
			catch( \Throwable $e ) {

				// The backup packs the file as it lies where this callback throws: with a connection of the request open on it, the kernel would open the file beside that connection. The connections are let go of first
				// - the connection of the core and the reader of the settings; the request ends with the backup, and what it asks next opens them anew
				\Nino\Modules\Crm\Db::close( $appData );
				\Nino\Modules\Crm\Settings::release( $appData );

				throw $e;
			}
		}

		/**
		 *	The restore of the database, done once for a request and asked by whoever needs the answer: the callback of the restore of the core (callbackRestore()) and a package that keeps files below data/ that belong to what the
		 *	database says - it asks in ITS callback of the restore, whatever the order the kernel asks them in, and takes its files out of the staging where the answer is 'kept', so that the files of the archive are not copied over
		 *	what a database that stays refers to. The work is done at the first call; every other call of the request, with the same staging, does nothing and answers the same. It never throws.
		 *	'restored': the live database is now the one of the archive. 'kept': the live database is as it was - the archive holds none, the copy of the archive is damaged, is none of the core's or is from a newer version, the live file
		 *	is held by another process longer than the wait (five seconds), is another application's database or cannot be written, or ext/sqlite3 is not there. A live file that is damaged is overwritten page by page, one that is no database at all is replaced (see THE RESTORE; where either cannot be done the answer is kept) and the answer is restored. In every case the file of the archive and what an open copy leaves beside it are taken out of the staging,
		 *	so that the kernel never copies a database over the live one. The copy is looked at first, whole (Db::archived()), after its mode was set to DELETE - it is the core's alone at that moment - and is written into the live
		 *	database with the online backup of SQLite, page by page under its locks. The ids and the numbers (K-0001) of the clients are never given twice, a restore included: the counters of the ids and of the numbers in the copy are raised to what
		 *	the live file would give next (floors()) and the look is repeated until the live file has given neither in the meantime - one client made between the last look and the copy is the single case left, see floors(). A live file that
		 *	still gives something after LOOKS looks is in use: the restore says held and writes nothing. Where the live file cannot be read - a damaged one that still opens, or one that is no database at all and is replaced - the counters are raised by a gap (ID_GAP), for a gap is harmless and an id or a number given twice is not;
		 *	a file without a table has given none, and nothing is raised for it. So a client made after the restore has an id and a number above every one the live file gave before it, and a screen that still shows a client the restore took away
		 *	meets nobody else. While the connection to the live file is open nothing opens the file beside it (see THE FILE IS OPENED ONLY BY ITS CONNECTION)
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$args				(reference) dataDir: the live data directory, staging: the folder of the extracted archive, which holds a file of data/ below data/
		 *
		 *	@return 	string										restored or kept
		 */
		public static function restore( array &$appData, array &$args ): string {

			$staging = is_string( $args['staging'] ?? null ) === true ? $args['staging'] : '';
			$data = is_string( $args['dataDir'] ?? null ) === true ? $args['dataDir'] : '';

			if( $staging === '' || $data === '' )
				return 'kept';

			if( isset( $appData['./crm/restore'][$staging] ) === true )
				return $appData['./crm/restore'][$staging]['answer'];

			$name = basename( \Nino\Modules\Crm\Db::FILE );
			$staged = $staging. '/data/'. $name;
			$live = $data. '/'. $name;
			$why = '';

			// For the suites: a callable in the app data is told the name of each place - a copy raised, a file written, cleared, renamed
			$at = is_callable( $appData['./crm/restore/at'] ?? null ) === true ? $appData['./crm/restore/at'] : null;

			// What an earlier replacement left on the way goes first, whichever way this one goes
			\Nino\Modules\Crm\Db::clearLeft( $live );
			$gone = static function() use ( $staged ): void {

				foreach( [ '', '-journal', '-wal', '-shm' ] as $suffix )
					if( is_link( $staged. $suffix ) === true || is_file( $staged. $suffix ) === true )
						@unlink( $staged. $suffix );

				if( is_dir( $staged ) === true && is_link( $staged ) === false )
					\Nino\Filesystem::removeDir( $staged );
			};

			if( file_exists( $staged ) === false && is_link( $staged ) === false )
				$why = 'none';
			elseif( is_file( $staged ) === false || is_link( $staged ) === true )
				$why = 'foreign';
			elseif( class_exists( '\SQLite3' ) === false )
				$why = 'extension';
			else {

				// The copy is the core's alone for now: its mode is set where it was made in the mode of the log of writes, which leaves no file beside it
				$bad = '';

				try {
					$copy = new \PDO( 'sqlite:'. $staged, null, null, [ \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION ] );
					$copy->exec( 'PRAGMA journal_mode = DELETE' );
					$copy = null;
				}
				catch( \PDOException $e ) {
					$bad = 'damaged';
				}

				$bad = $bad !== '' ? $bad : \Nino\Modules\Crm\Db::archived( $staged );
				$kind = \Nino\Modules\Crm\Db::kindFor( $appData, $live, $detail );
				$state = $kind === 'ours' ? \Nino\Modules\Crm\Db::damaged( $live ) : 'ok';

				// What the live file is decides the way. One that SQLite takes for a database - whole or damaged, as long as it can be opened - is written page by page under the locks of SQLite, which overwrites every page of it; a lock
				// that another process holds is never a damage, it is "in use". Only a file that is no database for SQLite at all (bytes that are none, a header that is cut off, a text) is replaced by a new file, and then only where the
				// system says that nothing holds it. Another application's database, a folder, a link and a file that cannot be read stay as they are
				if( $bad !== '' )
					$why = $bad;
				elseif( is_link( $live ) === true )
					$why = 'link';
				elseif( $kind === 'foreign' && $detail === 'garbage' )
					// A file that is no database has no id and no number to read: the copy is raised by the gap, as for a live file that cannot be read
					$why = self::raised( $staged, null ) === false ? 'live' : \Nino\Modules\Crm\Db::replace( $staged, $live, $at, is_string( $appData['./crm/restore/locks'] ?? null ) === true ? $appData['./crm/restore/locks'] : null );
				elseif( in_array( $kind, [ 'foreign', 'unreadable' ], true ) === true )
					$why = 'live';
				elseif( $state === 'busy' )
					$why = 'held';
				else {

					$from = null;
					$to = null;

					try {
						$to = new \SQLite3( $live );
						$to->enableExceptions( true );
						$to->busyTimeout( \Nino\Modules\Crm\Db::BUSY );

						// The copy comes with the ids and the numbers above every one the live file has given: the counters of the copy are raised to what the live file would give, and the look is repeated until the live file has given
						// neither in the meantime (a client that is made between the last look and the copy is the only one this cannot see, see floors()). A file that still gives after LOOKS looks is in use
						$settled = false;

						for( $look = 0, $floors = self::floors( $to ); $look < self::LOOKS && $settled === false; $look++ ) {

							if( self::raised( $staged, $floors ) === false )
								throw new \RuntimeException( 'the counters of the copy' );

							if( $at !== null )
								$at( 'raised' );

							$seen = self::floors( $to );
							$settled = $seen === $floors;
							$floors = $seen;
						}

						if( $settled === false )
							$why = 'held';
						else {
							$from = new \SQLite3( $staged, SQLITE3_OPEN_READONLY );
							$from->enableExceptions( true );
							$from->backup( $to );
						}

						// A file that was damaged is whole after this or it is not written: the check is asked of the connection that wrote, not of the file
						if( $why === '' && $state === 'damaged' && $to->querySingle( 'PRAGMA integrity_check' ) !== 'ok' )
							$why = 'damagedlive';
					}
					catch( \Throwable $e ) {
						$why = $e instanceof \SQLite3Exception && preg_match( '/lock|busy/i', $e->getMessage() ) === 1 ? 'held' : ( $state === 'damaged' ? 'damagedlive' : 'live' );
					}
					finally {
						$from?->close();
						$to?->close();
					}
				}
			}

			$gone();

			if( $why === '' ) {

				// What this request read of the database was read before it: the next question opens the file anew. The copy is written, and the mode of the file is the one of the copy, which is DELETE; where something is left for the
				// file, the next connection of the core sets it - that is no reason to say the copy is not written
				\Nino\Modules\Crm\Db::close( $appData );
				\Nino\Modules\Crm\Settings::release( $appData );
			}

			if( $why !== '' && $why !== 'none' )
				trigger_error( 'Crm: the database of the archive was not written into the live one ('. $why. '): the live database is as it was', E_USER_WARNING );

			$appData['./crm/restore'][$staging] = [ 'answer' => $why === '' ? 'restored' : 'kept', 'why' => $why ];

			return $appData['./crm/restore'][$staging]['answer'];
		}

		/**
		 *	The ids and the numbers of the clients are never given twice, and a restore brings a file whose counters are the ones of its day: what the live file would give next is read - the next id (the counter of the ids, or one
		 *	above the highest id it has, whichever is more) and the least the next number is (one above the highest number a client has or had, as Clients::add() counts it) - and the copy is raised to both before it is written (raised()).
		 *	Where the live file cannot be read - a damaged one that still opens - there is no floor, and the copy is raised by a gap instead (ID_GAP). A file with no table at all - one that was never used, or was made empty - has given
		 *	nothing: its floors are 0 and the copy is raised by nothing. A file that another process holds is no case for this: the lock is asked for, and the restore says it is held.
		 *
		 *	The one window there is: the file cannot be held from the look to the copy (the online backup does nothing inside a transaction that holds the destination), so a client made in the moments between the last look
		 *	and the copy is replaced by the copy, and the next client may have the id and the number it had. The restore repeats the look until the live file has given neither in the meantime, which leaves that single step
		 *
		 *	@param		\SQLite3		$live					The connection to the live file, with the busy timeout set
		 *
		 *	@return 	array|null								[ the next id, the least the next number ]; null where the file could not be read
		 *
		 *	@throws		\SQLite3Exception						The file is held by another process
		 */
		private static function floors( \SQLite3 $live ): ?array {

			try {
				return [
					(int) $live->querySingle( 'SELECT MAX( COALESCE( ( SELECT next FROM sequences WHERE category = \''. \Nino\Modules\Crm\Clients::CATEGORY. '\' AND year = '. \Nino\Modules\Crm\Clients::ID_YEAR. ' ), 1 ), COALESCE( ( SELECT MAX( id ) FROM clients ), 0 ) + 1 )' ),
					(int) $live->querySingle( self::NUMBERS ),
				];
			}
			catch( \SQLite3Exception $e ) {

				if( preg_match( '/lock|busy/i', $e->getMessage() ) === 1 )
					throw $e;
			}

			// A file that holds no table has given nothing; one that does and cannot be asked is damaged, and its floors are not known
			try {
				return (int) $live->querySingle( 'SELECT COUNT(*) FROM sqlite_master' ) === 0 ? [ 0, 0 ] : null;
			}
			catch( \SQLite3Exception $e ) {

				if( preg_match( '/lock|busy/i', $e->getMessage() ) === 1 )
					throw $e;

				return null;
			}
		}

		/**
		 *	Raise the counters of the clients in the copy that waits in the staging - the ids and the numbers - to the floors of the live file (see floors()), or above their highest in the copy by ID_GAP where there are none
		 *
		 *	@param		string		$staged				The copy
		 *	@param		array|null	$floors				As floors() answers
		 *
		 *	@return 	bool											Whether the counters of the copy are raised
		 */
		private static function raised( string $staged, ?array $floors ): bool {

			try {
				$copy = new \PDO( 'sqlite:'. $staged, null, null, [ \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION ] );
				$highest = (int) $copy->query( 'SELECT COALESCE( MAX( id ), 0 ) + 1 FROM clients' )->fetchColumn();
				$counter = $copy->query( 'SELECT next FROM sequences WHERE category = \''. \Nino\Modules\Crm\Clients::CATEGORY. '\' AND year = '. \Nino\Modules\Crm\Clients::ID_YEAR )->fetchColumn();
				$number = (int) $copy->query( self::NUMBERS )->fetchColumn();
				$gap = $floors === null ? self::ID_GAP : 0;
				$raise = $copy->prepare( 'INSERT INTO sequences ( category, year, next ) VALUES ( :category, :year, :next ) ON CONFLICT( category, year ) DO UPDATE SET next = MAX( next, excluded.next )' );

				$raise->execute( [ 'category' => \Nino\Modules\Crm\Clients::CATEGORY, 'year' => \Nino\Modules\Crm\Clients::ID_YEAR, 'next' => max( $highest, is_numeric( $counter ) === true ? (int) $counter : 1, $floors[0] ?? 0 ) + $gap ] );

				// The counter of the numbers of the clients (year 0) holds the number a deleted client spent, plus one: the next number is one above the highest of the clients there are and of this counter
				$raise->execute( [ 'category' => \Nino\Modules\Crm\Clients::CATEGORY, 'year' => 0, 'next' => max( $number, $floors[1] ?? 0 ) + $gap ] );

				return true;
			}
			catch( \PDOException $e ) {
				return false;
			}
		}

		/**
		 *	The callback of the restore of the core ('/nino/admin/restore'): restore() does the work, and where the live database stays - for any reason but that the archive holds none - the callback throws with a sentence that says why and
		 *	holds no path: the kernel names the core in its answer, and since nothing of the database is left in the staging, it copies nothing over the live file
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$args				(reference) dataDir, staging
		 *
		 *	@return 	void
		 *
		 *	@throws		\RuntimeException					The arguments are not what the restore gives, or the live database stays
		 */
		public static function callbackRestore( array &$appData, array &$args ): void {

			if( is_string( $args['dataDir'] ?? null ) === false || is_string( $args['staging'] ?? null ) === false || $args['dataDir'] === '' || $args['staging'] === '' )
				throw new \RuntimeException( 'the restore did not say where the data is and where the copy lies' );

			if( self::restore( $appData, $args ) === 'restored' )
				return;

			$why = (string) ( $appData['./crm/restore'][$args['staging']]['why'] ?? '' );

			if( $why === 'none' )
				return;

			throw new \RuntimeException( match( $why ) {
				'damaged'		=> 'the database of the CRM in the archive is damaged - it was not restored, the live database stays as it is',
				'foreign'		=> 'the database of the CRM in the archive is not the one of the CRM - it was not restored, the live database stays as it is',
				'newer'			=> 'the database of the CRM in the archive is from a newer version of the CRM - it was not restored, the live database stays as it is',
				'held'			=> 'the live database of the CRM is held by another process - the one of the archive was not restored, the live database stays as it is',
				'extension'	=> 'without the PHP extension sqlite3 the CRM cannot restore its database - the live database stays as it is',
				'link'			=> 'the live database of the CRM is a link or no ordinary file - the one of the archive was not restored, the live database stays as it is',
				'unknown'		=> 'whether the live database of the CRM is in use cannot be found out here - the one of the archive was not restored, the live database stays as it is',
				'damagedlive' => 'the live database of the CRM is damaged and could not be overwritten - take the file away and restore the backup once more; the live database stays as it is',
				default			=> 'the live database of the CRM cannot be written - the one of the archive was not restored, the live database stays as it is',
			} );
		}

		/**
		 *	Raise the database to the schemas of this version. A first activation calls nothing, which is why the schema is made on the first use of the connection and not here; an update
		 *	that changes the schema of the core is raised here, in a transaction, and a file that cannot be raised refuses the update: the kernel asks again at the next activation. Idempotent
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$fromVersion	The version the project had
		 *
		 *	@return 	bool											false refuses the update
		 */
		public static function upgrade( array &$appData, string $fromVersion ): bool {

			try {
				\Nino\Modules\Crm\Db::ensure( $appData );
			}
			catch( \PDOException $e ) {
				trigger_error( 'Crm: the database could not be raised to the schema of this version', E_USER_WARNING );

				return false;
			}

			return true;
		}

		/**
		 *	Whether a feature is installed, active and without problems - the one answer a package asks to know whether the core, or another package, is on
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key					The feature's key
		 *
		 *	@return 	bool
		 */
		public static function featureOn( array &$appData, string $key ): bool {

			$feature = \Nino\Features::get( $appData, $key );

			return $feature !== null && $feature['active'] === true && $feature['problems'] === [];
		}

		/**
		 *	The name of the site: a text of the project, read the way the kernel reads a text (the fills in it are resolved, as Settings::ownerName() reads the name of the owner) and then put in as text - markup, a fill or a shortcode that is left in it is words, and nothing in the answer is read again. The name the apps of the surface and the portal call the site by
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										Not escaped; '' where the site has none
		 */
		public static function siteName( array &$appData ): string {

			return \Nino\Modules\Crm\Settings::name( html_entity_decode( (string) \Nino\Html::resolveTextfill( $appData, '/project/company/general/name' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		}

		/**
		 *	The panels this module answers; the workbench reads them while the feature is on
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											The classes of the panels
		 */
		public static function adminPanels( array &$appData ): array {

			return [ \Nino\Modules\Crm\Admin::class ];
		}
	}
}
