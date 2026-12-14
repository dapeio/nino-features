<?php
declare(strict_types=1);

// The words of the websites on the surface at /crm (see Surface\Texts): flat keys, English. A %s is a place for a value. The sentences of the refusals of the actions of the package are error.<code>.
return [
	'client-delete.line-sites' => 'Websites: %s',
	'error.crm_sites_client' => 'Client is invalid: choose a client.',
	'error.crm_sites_client_unknown' => 'This client doesn\'t exist.',
	'error.crm_sites_format' => 'The data isn\'t in the format the CRM expects.',
	'error.crm_sites_full' => 'There are already %s websites, which is the most there can be. Delete one first.',
	'error.crm_sites_golive' => 'Go-live is invalid: expected a day, e.g. 2027-03-31.',
	'error.crm_sites_host' => 'Host is invalid: expected a name like www.example.com, without https://, port and path.',
	'error.crm_sites_host_taken' => 'This host is already taken.',
	'error.crm_sites_id' => 'The website is invalid.',
	'error.crm_sites_note' => 'Note is invalid: expected a text of at most %s characters.',
	'error.crm_sites_package' => 'Package is invalid: expected one line of at most %s characters.',
	'error.crm_sites_state' => 'State is invalid: expected Planned, Live or Ended.',
	'error.crm_sites_unknown' => 'This website doesn\'t exist.',
	'error.crm_sites_until' => 'Domain until is invalid: expected a day, e.g. 2027-03-31.',
	'sites.hold-label' => 'Websites',
	'sites.hold-live' => 'The client has a website that is live. Set it to "Ended" or delete it, and then you can delete the client.',
];
