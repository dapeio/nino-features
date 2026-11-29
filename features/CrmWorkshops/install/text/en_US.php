<?php
declare(strict_types=1);

// The words of the mails the owner sets off - a seat given, a seat given back, a person moved up, a message - in this language. Merged into the project's own text/en_US.php at every activation, add-only: a key the
// project has stays. After that an editor keeps them in the Texts panel and never opens a feature directory. The words of the page of the owner are another set, in features/CrmWorkshops/Surface/text/.
// {name}, {title}, {date}, {owner} and {subject} are places for values: the mail fills them after the word is written.
return [

	'[[/feature/crm-workshops/mail/greeting]]'	=> 'Hello,',
	'[[/feature/crm-workshops/mail/greeting-name]]'	=> 'Hello {name},',
	'[[/feature/crm-workshops/mail/closing]]'	=> 'Kind regards',
	'[[/feature/crm-workshops/mail/notice]]'	=> 'You are receiving this email because this address was used to sign up for an event. If that was not you, you can ignore it.',
	'[[/feature/crm-workshops/mail/label-date]]'	=> 'When:',
	'[[/feature/crm-workshops/mail/label-place]]'	=> 'Where:',
	'[[/feature/crm-workshops/mail/label-price]]'	=> 'Price:',
	'[[/feature/crm-workshops/mail/confirmed-subject]]'	=> 'You are in: {title}',
	'[[/feature/crm-workshops/mail/confirmed-title]]'	=> 'You are in',
	'[[/feature/crm-workshops/mail/confirmed-intro]]'	=> 'Your place at {title} is confirmed. We look forward to seeing you.',
	'[[/feature/crm-workshops/mail/waiting-subject]]'	=> 'Waiting list: {title}',
	'[[/feature/crm-workshops/mail/waiting-title]]'	=> 'You are on the waiting list',
	'[[/feature/crm-workshops/mail/waiting-intro]]'	=> 'All places for {title} are taken. You are on the waiting list and get an email as soon as a place is free.',
	'[[/feature/crm-workshops/mail/promoted-subject]]'	=> 'You are in: {title}',
	'[[/feature/crm-workshops/mail/promoted-title]]'	=> 'A place became free',
	'[[/feature/crm-workshops/mail/promoted-intro]]'	=> 'Good news: you moved up for {title} and now have a place.',
	'[[/feature/crm-workshops/mail/cancelled-subject]]'	=> 'Cancelled: {title}',
	'[[/feature/crm-workshops/mail/cancelled-title]]'	=> 'Sign-up cancelled',
	'[[/feature/crm-workshops/mail/cancelled-intro]]'	=> 'The sign-up for {title} is cancelled.',
	'[[/feature/crm-workshops/mail/cancelled-owner]]'	=> 'We had to cancel your sign-up, we are sorry. If you have questions, get in touch with {owner}.',
	'[[/feature/crm-workshops/mail/message-subject]]'	=> '{title}: {subject}',
	'[[/feature/crm-workshops/mail/message-title]]'	=> 'News about {title}',
	'[[/feature/crm-workshops/mail/message-notice]]'	=> 'You get this mail because you are signed up for {title}.',
];
