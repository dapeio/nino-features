<?php
// features/Rating/install/rating.php - the element type the ratings are, copied to /elements/rating.php where a project
// has none.
//
// The type holds no entry: a rating is somebody's word about the business, and one that nobody gave must never stand on
// a website, not even as a pattern to be edited. The text is per language, so that a website in several languages keeps
// each one of them; the name, the score, the number of votes, the source, its address and the date are the same in every
// language, and a type file is copied byte for byte, so nothing here names a language. 'score' is checked where an entry
// is drawn (0 to 5, one decimal), since a model has no bounds: an entry with another score is not drawn. 'order' is the
// position, ten apart so an entry fits between two; 'hidden' keeps an entry without showing it.
return [
	'title' => 'Ratings',
	'model' => [
		'title' => [
			'type' 			=> 'string',
			'required' 	=> true,
			'maxlength' => 120,
		],
		'score' => [
			'type' 			=> 'double',
			'required' 	=> true,
			'suffix' 		=> '/ 5',
		],
		'text' => [
			'type' 			=> 'string',
			'locale' 		=> true,
			'breaks' 		=> true,
			'maxlength' => 1000,
			'inputsize' => 4,
		],
		'label' => [
			'type' 			=> 'string',
			'maxlength' => 120,
		],
		'link' => [
			'type' 			=> 'string',
			'maxlength' => 500,
		],
		'date' => [
			'type' 			=> 'date',
		],
		'count' => [
			'type' 			=> 'integer',
		],
		'order' => [
			'type' 			=> 'integer',
		],
		'hidden' => [
			'type' 			=> 'boolean',
		],
	],
	'*' => [
		'*' => [
			'hidden' => false,
		],
	],
];
