<?php
declare(strict_types=1);

// The words of the expenses on the surface at /crm (see Surface\Texts): flat keys, English. A %s is a place for a value. The sentences of the refusals of the actions of the package are error.<code>.
return [
	// division-hold
	'expenses.division-hold-names' => 'Expenses',
	'expenses.division-hold-why' => 'Expenses and income carry this division.',
	'error.crm_expenses_active' => 'This entry is not cancelled.',
	'error.crm_expenses_amount' => 'Amount is invalid: enter a number other than 0 like 12.50, at most 10,000,000.00.',
	'error.crm_expenses_category' => 'Category is invalid: choose a category that fits the kind of the entry.',
	'error.crm_expenses_changed' => 'This entry has been changed in the meantime. The current version is loaded.',
	'error.crm_expenses_division' => 'Division is invalid: choose a division from the list.',
	'error.crm_expenses_files' => 'This entry has attachments, so it can\'t be deleted.',
	'error.crm_expenses_filter' => 'The filter is invalid.',
	'error.crm_expenses_foreign_service' => 'Service from abroad is invalid: expected yes or no.',
	'error.crm_expenses_format' => 'The data is not in the format the CRM expects.',
	'error.crm_expenses_id' => 'The entry is invalid.',
	'error.crm_expenses_kind' => 'Kind is invalid: expected expense or income.',
	'error.crm_expenses_missing' => 'This field is required.',
	'error.crm_expenses_paid_on' => 'Paid on is invalid: enter a day from 2000, tomorrow at the latest.',
	'error.crm_expenses_receipt_date' => 'Invoice date is invalid: enter a day from 2000, tomorrow at the latest.',
	'error.crm_expenses_text' => 'The text is invalid: at most %s characters, no control characters.',
	'error.crm_expenses_unknown' => 'This entry doesn\'t exist.',
	'error.crm_expenses_void' => 'This entry is cancelled. Undo the cancellation to change it.',
	'error.crm_expenses_year' => 'Tax year is invalid: expected the year of the payment, or the year before or after it.',
];
