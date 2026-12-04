<?php
declare(strict_types=1);

// The words of the comments on the surface at /crm (see Surface\Texts): flat keys. A %s is a place for a value
return [
	'error.crm_mediareview_empty' => 'The comment is empty.',
	'error.crm_mediareview_long' => 'The comment may have up to %s characters.',
	'error.crm_mediareview_format' => 'The request is not in the form the action takes.',
	'error.crm_mediareview_unknown' => 'There is no such audio or video file or comment among those of the clients.',
	'error.crm_mediareview_hidden' => 'A guest of a project does not write comments.',
	'error.crm_mediareview_closed' => 'The file takes no comment.',
	'mediareview.hold-label' => 'Comments',
	'mediareview.hold-accounts' => 'The accounts of the members cannot be read, so it is not known which comments the members of the client wrote. As long as that is so, comments of the client would stay behind.',
	'mediareview.task-comment' => '%s commented on "%s"',
	'mediareview.task-reply' => '%s replied on "%s"',
	'mediareview.task-someone' => 'A customer',
	'mediareview.line-mediareview-comments' => 'Comments on audio and video files',
	'mediareview.detail-mediareview-comments-ok' => 'Every comment belongs to a file Files has.',
	'mediareview.detail-mediareview-comments-loose' => 'Comments on %s files that Files does not have. Delete them.',
	'mediareview.detail-mediareview-comments-index' => 'The index of the files cannot be read, so the comments are not checked.',
	'mediareview.detail-mediareview-comments-off' => 'Files is not on, so the comments are not checked.',
	'mailnotes.sw-mediareview_owner' => 'Mail me when a customer comments on an audio or video file',
	'mailnotes.hint-mediareview_owner' => 'The mail goes to the contact address of the company and names the file and the comment.',
	'mailnotes.sw-mediareview_members' => 'Mail the customer when I answer a comment',
	'mailnotes.hint-mediareview_members' => 'The switch is the preset of the answer; the mail leads to the page where the customer wrote the comment.',
];
