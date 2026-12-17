<?php
// features/Posts/install/posts.php - the element type a section is, copied to
// /elements/posts.php where a project has none. Eight fields, and every one of
// them is a decision the feature's defaults already name: 'title', 'summary'
// and 'date' are what /data/posts.php points at.
//
// The shape is the one \Nino\Elements::insertElementType() writes: the model,
// then one bucket per locale plus '*' for what is not translated. Empty here -
// a blog starts empty, and a demo post in somebody's project is a demo post
// they have to find and delete.
return [
	'title' => 'Posts',
	'model' => [
		'title' => [
			'label' 		=> [ 'de_DE' => 'Titel', 'en_US' => 'Title' ],
			'type' 			=> 'string',
			'locale' 		=> true,
			'required' 	=> true,
			'maxlength' => 200,
		],
		// What a list shows and what a search engine gets as the description.
		// Its own field rather than the first paragraph of the body: the
		// sentence that makes somebody click is rarely the one that opens the
		// article
		'summary' => [
			'label' 		=> [ 'de_DE' => 'Kurztext', 'en_US' => 'Summary' ],
			'type' 			=> 'string',
			'locale' 		=> true,
			'maxlength' => 400,
		],
		// The date is the publishing decision: a post dated in the future is
		// not published (see Posts::published()), a post without a date is a
		// draft and not published either, and the default order is newest first.
		// The hint says so under the field, where the date is left out
		'date' => [
			'label' 		=> [ 'de_DE' => 'Datum', 'en_US' => 'Date' ],
			'hint' 			=> [ 'de_DE' => 'Ohne Datum bleibt der Beitrag ein Entwurf.', 'en_US' => 'Without a date the post stays a draft.' ],
			'type' 			=> 'date',
		],
		'author' => [
			'label' 		=> [ 'de_DE' => 'Autor', 'en_US' => 'Author' ],
			'type' 			=> 'string',
			'maxlength' => 120,
		],
		'image' => [
			'label' 	=> [ 'de_DE' => 'Bild', 'en_US' => 'Image' ],
			'type' 		=> 'image',
			'width' 	=> 1200,
			'height' 	=> 675,
		],
		'imageAlt' => [
			'label' 		=> [ 'de_DE' => 'Bildbeschreibung', 'en_US' => 'Image description' ],
			'type' 			=> 'string',
			'locale' 		=> true,
			'maxlength' => 200,
		],
		// An article: paragraphs and lists. The kernel sanitizes it on the way
		// in and on the way into a page. The limit of 20000 characters is kept by
		// the form: its editor cuts what is pasted past it, the server has none
		'body' => [
			'label' 		=> [ 'de_DE' => 'Text', 'en_US' => 'Text' ],
			'type' 			=> 'string',
			'locale' 		=> true,
			'html' 			=> true,
			'blocks' 		=> true,
			'maxlength' => 20000,
		],
		'tags' => [
			'label' 	=> [ 'de_DE' => 'Schlagworte', 'en_US' => 'Tags' ],
			'type' 		=> 'array',
		],
	],
	'*' => [
		'*' => [],
	],
];
