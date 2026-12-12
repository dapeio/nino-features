<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	/**
	 *	Icons		The icons of the portal: the geometry of the Lucide icons it draws, as inline SVG. A template asks for one with [[icon:<name>]] (View::draw() puts the markup in). An icon is decorative unless it is
	 *							given a label: then it is an image with that name for a screen reader, else it is hidden from it. The icons are Lucide's (ISC); the parts of each are data, and the one line of markup that frames
	 *							them is the constant FRAME. A package enters an icon of its own at the point icon (Slots); the table here is the portal's, and an icon of a package never takes the name of one of it.
	 *
	 *	@package						Dape/Nino
	 */
	class Icons {

		/**	The frame of an icon, declared once, as a constant: [[attributes]] says whether it is decorative or named, [[parts]] are the shapes	*/
		public const string FRAME = '<svg class="lucide lucide-[[name]] crm-icon crm-icon--[[name]]" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"[[attributes]]>[[parts]]</svg>';

		// The icons by name: the parts of each, as [ tag, attributes ]
		public const array ICONS = [
			'arrow-left'     => [ [ 'path', [ 'd' => 'm12 19-7-7 7-7' ] ], [ 'path', [ 'd' => 'M19 12H5' ] ] ],
			'arrow-right'    => [ [ 'path', [ 'd' => 'M5 12h14' ] ], [ 'path', [ 'd' => 'm12 5 7 7-7 7' ] ] ],
			'ban'            => [ [ 'circle', [ 'cx' => '12', 'cy' => '12', 'r' => '10' ] ], [ 'path', [ 'd' => 'm4.9 4.9 14.2 14.2' ] ] ],
			'banknote'       => [ [ 'rect', [ 'width' => '20', 'height' => '12', 'x' => '2', 'y' => '6', 'rx' => '2' ] ], [ 'circle', [ 'cx' => '12', 'cy' => '12', 'r' => '2' ] ], [ 'path', [ 'd' => 'M6 12h.01M18 12h.01' ] ] ],
			'calendar'       => [ [ 'path', [ 'd' => 'M8 2v4' ] ], [ 'path', [ 'd' => 'M16 2v4' ] ], [ 'rect', [ 'width' => '18', 'height' => '18', 'x' => '3', 'y' => '4', 'rx' => '2' ] ], [ 'path', [ 'd' => 'M3 10h18' ] ] ],
			'calendar-plus'  => [ [ 'path', [ 'd' => 'M16 19h6' ] ], [ 'path', [ 'd' => 'M16 2v4' ] ], [ 'path', [ 'd' => 'M19 16v6' ] ], [ 'path', [ 'd' => 'M21 12.598V6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h8.5' ] ], [ 'path', [ 'd' => 'M3 10h18' ] ], [ 'path', [ 'd' => 'M8 2v4' ] ] ],
			'check'          => [ [ 'path', [ 'd' => 'M20 6 9 17l-5-5' ] ] ],
			'chevron-down'   => [ [ 'path', [ 'd' => 'm6 9 6 6 6-6' ] ] ],
			'chevron-left'   => [ [ 'path', [ 'd' => 'm15 18-6-6 6-6' ] ] ],
			'chevron-right'  => [ [ 'path', [ 'd' => 'm9 18 6-6-6-6' ] ] ],
			'circle-alert'   => [ [ 'circle', [ 'cx' => '12', 'cy' => '12', 'r' => '10' ] ], [ 'line', [ 'x1' => '12', 'x2' => '12', 'y1' => '8', 'y2' => '12' ] ], [ 'line', [ 'x1' => '12', 'x2' => '12.01', 'y1' => '16', 'y2' => '16' ] ] ],
			'circle-check'   => [ [ 'circle', [ 'cx' => '12', 'cy' => '12', 'r' => '10' ] ], [ 'path', [ 'd' => 'm9 12 2 2 4-4' ] ] ],
			'clock'          => [ [ 'circle', [ 'cx' => '12', 'cy' => '12', 'r' => '10' ] ], [ 'path', [ 'd' => 'M12 6v6l4 2' ] ] ],
			'copy'           => [ [ 'rect', [ 'width' => '14', 'height' => '14', 'x' => '8', 'y' => '8', 'rx' => '2', 'ry' => '2' ] ], [ 'path', [ 'd' => 'M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2' ] ] ],
			'download'       => [ [ 'path', [ 'd' => 'M12 15V3' ] ], [ 'path', [ 'd' => 'M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4' ] ], [ 'path', [ 'd' => 'm7 10 5 5 5-5' ] ] ],
			'external-link'  => [ [ 'path', [ 'd' => 'M15 3h6v6' ] ], [ 'path', [ 'd' => 'M10 14 21 3' ] ], [ 'path', [ 'd' => 'M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6' ] ] ],
			'eye'            => [ [ 'path', [ 'd' => 'M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0' ] ], [ 'circle', [ 'cx' => '12', 'cy' => '12', 'r' => '3' ] ] ],
			'file'           => [ [ 'path', [ 'd' => 'M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z' ] ], [ 'path', [ 'd' => 'M14 2v5a1 1 0 0 0 1 1h5' ] ] ],
			'file-headphone' => [ [ 'path', [ 'd' => 'M4 6.835V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.706.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2h-.343' ] ], [ 'path', [ 'd' => 'M14 2v5a1 1 0 0 0 1 1h5' ] ], [ 'path', [ 'd' => 'M2 19a2 2 0 0 1 4 0v1a2 2 0 0 1-4 0v-4a6 6 0 0 1 12 0v4a2 2 0 0 1-4 0v-1a2 2 0 0 1 4 0' ] ] ],
			'file-image'     => [ [ 'path', [ 'd' => 'M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z' ] ], [ 'path', [ 'd' => 'M14 2v5a1 1 0 0 0 1 1h5' ] ], [ 'circle', [ 'cx' => '10', 'cy' => '12', 'r' => '2' ] ], [ 'path', [ 'd' => 'm20 17-1.296-1.296a2.41 2.41 0 0 0-3.408 0L9 22' ] ] ],
			'file-text'      => [ [ 'path', [ 'd' => 'M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z' ] ], [ 'path', [ 'd' => 'M14 2v5a1 1 0 0 0 1 1h5' ] ], [ 'path', [ 'd' => 'M10 9H8' ] ], [ 'path', [ 'd' => 'M16 13H8' ] ], [ 'path', [ 'd' => 'M16 17H8' ] ] ],
			'file-play'      => [ [ 'path', [ 'd' => 'M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z' ] ], [ 'path', [ 'd' => 'M14 2v5a1 1 0 0 0 1 1h5' ] ], [ 'path', [ 'd' => 'M15.033 13.44a.647.647 0 0 1 0 1.12l-4.065 2.352a.645.645 0 0 1-.968-.56v-4.704a.645.645 0 0 1 .967-.56z' ] ] ],
			'folder'         => [ [ 'path', [ 'd' => 'M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z' ] ] ],
			'globe'          => [ [ 'circle', [ 'cx' => '12', 'cy' => '12', 'r' => '10' ] ], [ 'path', [ 'd' => 'M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20' ] ], [ 'path', [ 'd' => 'M2 12h20' ] ] ],
			'headphones'     => [ [ 'path', [ 'd' => 'M3 14h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-7a9 9 0 0 1 18 0v7a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3' ] ] ],
			'house'          => [ [ 'path', [ 'd' => 'M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8' ] ], [ 'path', [ 'd' => 'M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z' ] ] ],
			'id-card'        => [ [ 'path', [ 'd' => 'M16 10h2' ] ], [ 'path', [ 'd' => 'M16 14h2' ] ], [ 'path', [ 'd' => 'M6.17 15a3 3 0 0 1 5.66 0' ] ], [ 'circle', [ 'cx' => '9', 'cy' => '11', 'r' => '2' ] ], [ 'rect', [ 'x' => '2', 'y' => '5', 'width' => '20', 'height' => '14', 'rx' => '2' ] ] ],
			'image'          => [ [ 'rect', [ 'width' => '18', 'height' => '18', 'x' => '3', 'y' => '3', 'rx' => '2', 'ry' => '2' ] ], [ 'circle', [ 'cx' => '9', 'cy' => '9', 'r' => '2' ] ], [ 'path', [ 'd' => 'm21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21' ] ] ],
			'images'         => [ [ 'path', [ 'd' => 'm22 11-1.296-1.296a2.4 2.4 0 0 0-3.408 0L11 16' ] ], [ 'path', [ 'd' => 'M4 8a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2' ] ], [ 'circle', [ 'cx' => '13', 'cy' => '7', 'r' => '1', 'fill' => 'currentColor' ] ], [ 'rect', [ 'x' => '8', 'y' => '2', 'width' => '14', 'height' => '14', 'rx' => '2' ] ] ],
			'inbox'          => [ [ 'polyline', [ 'points' => '22 12 16 12 14 15 10 15 8 12 2 12' ] ], [ 'path', [ 'd' => 'M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z' ] ] ],
			'info'           => [ [ 'circle', [ 'cx' => '12', 'cy' => '12', 'r' => '10' ] ], [ 'path', [ 'd' => 'M12 16v-4' ] ], [ 'path', [ 'd' => 'M12 8h.01' ] ] ],
			'landmark'       => [ [ 'path', [ 'd' => 'M10 18v-7' ] ], [ 'path', [ 'd' => 'M11.12 2.198a2 2 0 0 1 1.76.006l7.866 3.847c.476.233.31.949-.22.949H3.474c-.53 0-.695-.716-.22-.949z' ] ], [ 'path', [ 'd' => 'M14 18v-7' ] ], [ 'path', [ 'd' => 'M18 18v-7' ] ], [ 'path', [ 'd' => 'M3 22h18' ] ], [ 'path', [ 'd' => 'M6 18v-7' ] ] ],
			'layout-dashboard' => [ [ 'rect', [ 'width' => '7', 'height' => '9', 'x' => '3', 'y' => '3', 'rx' => '1' ] ], [ 'rect', [ 'width' => '7', 'height' => '5', 'x' => '14', 'y' => '3', 'rx' => '1' ] ], [ 'rect', [ 'width' => '7', 'height' => '9', 'x' => '14', 'y' => '12', 'rx' => '1' ] ], [ 'rect', [ 'width' => '7', 'height' => '5', 'x' => '3', 'y' => '16', 'rx' => '1' ] ] ],
			'lock'           => [ [ 'rect', [ 'width' => '18', 'height' => '11', 'x' => '3', 'y' => '11', 'rx' => '2', 'ry' => '2' ] ], [ 'path', [ 'd' => 'M7 11V7a5 5 0 0 1 10 0v4' ] ] ],
			'log-out'        => [ [ 'path', [ 'd' => 'm16 17 5-5-5-5' ] ], [ 'path', [ 'd' => 'M21 12H9' ] ], [ 'path', [ 'd' => 'M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4' ] ] ],
			'mail'           => [ [ 'path', [ 'd' => 'm22 7-8.991 5.727a2 2 0 0 1-2.009 0L2 7' ] ], [ 'rect', [ 'x' => '2', 'y' => '4', 'width' => '20', 'height' => '16', 'rx' => '2' ] ] ],
			'map-pin'        => [ [ 'path', [ 'd' => 'M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0' ] ], [ 'circle', [ 'cx' => '12', 'cy' => '10', 'r' => '3' ] ] ],
			'message-square' => [ [ 'path', [ 'd' => 'M22 17a2 2 0 0 1-2 2H6.828a2 2 0 0 0-1.414.586l-2.202 2.202A.71.71 0 0 1 2 21.286V5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2z' ] ] ],
			'music'          => [ [ 'path', [ 'd' => 'M9 18V5l12-2v13' ] ], [ 'circle', [ 'cx' => '6', 'cy' => '18', 'r' => '3' ] ], [ 'circle', [ 'cx' => '18', 'cy' => '16', 'r' => '3' ] ] ],
			'package-check'  => [ [ 'path', [ 'd' => 'M12 22V12' ] ], [ 'path', [ 'd' => 'm16 17 2 2 4-4' ] ], [ 'path', [ 'd' => 'M21 11.127V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.729l7 4a2 2 0 0 0 2 .001l1.32-.753' ] ], [ 'path', [ 'd' => 'M3.29 7 12 12l8.71-5' ] ], [ 'path', [ 'd' => 'm7.5 4.27 8.997 5.148' ] ] ],
			'pen-line'       => [ [ 'path', [ 'd' => 'M13 21h8' ] ], [ 'path', [ 'd' => 'M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z' ] ] ],
			'phone'          => [ [ 'path', [ 'd' => 'M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384' ] ] ],
			'play'           => [ [ 'path', [ 'd' => 'M5 5a2 2 0 0 1 3.008-1.728l11.997 6.998a2 2 0 0 1 .003 3.458l-12 7A2 2 0 0 1 5 19z' ] ] ],
			'receipt'        => [ [ 'path', [ 'd' => 'M12 17V7' ] ], [ 'path', [ 'd' => 'M16 8h-6a2 2 0 0 0 0 4h4a2 2 0 0 1 0 4H8' ] ], [ 'path', [ 'd' => 'M4 3a1 1 0 0 1 1-1 1.3 1.3 0 0 1 .7.2l.933.6a1.3 1.3 0 0 0 1.4 0l.934-.6a1.3 1.3 0 0 1 1.4 0l.933.6a1.3 1.3 0 0 0 1.4 0l.933-.6a1.3 1.3 0 0 1 1.4 0l.934.6a1.3 1.3 0 0 0 1.4 0l.933-.6A1.3 1.3 0 0 1 19 2a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1 1.3 1.3 0 0 1-.7-.2l-.933-.6a1.3 1.3 0 0 0-1.4 0l-.934.6a1.3 1.3 0 0 1-1.4 0l-.933-.6a1.3 1.3 0 0 0-1.4 0l-.933.6a1.3 1.3 0 0 1-1.4 0l-.934-.6a1.3 1.3 0 0 0-1.4 0l-.933.6a1.3 1.3 0 0 1-.7.2 1 1 0 0 1-1-1z' ] ] ],
			'rss'            => [ [ 'path', [ 'd' => 'M4 11a9 9 0 0 1 9 9' ] ], [ 'path', [ 'd' => 'M4 4a16 16 0 0 1 16 16' ] ], [ 'circle', [ 'cx' => '5', 'cy' => '19', 'r' => '1' ] ] ],
			'scale'          => [ [ 'path', [ 'd' => 'm16 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z' ] ], [ 'path', [ 'd' => 'm2 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z' ] ], [ 'path', [ 'd' => 'M7 21h10' ] ], [ 'path', [ 'd' => 'M12 3v18' ] ], [ 'path', [ 'd' => 'M3 7h2c2 0 5-1 7-2 2 1 5 2 7 2h2' ] ] ],
			'shield-check'   => [ [ 'path', [ 'd' => 'M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z' ] ], [ 'path', [ 'd' => 'm9 12 2 2 4-4' ] ] ],
			'sparkles'       => [ [ 'path', [ 'd' => 'M11.017 2.814a1 1 0 0 1 1.966 0l1.051 5.558a2 2 0 0 0 1.594 1.594l5.558 1.051a1 1 0 0 1 0 1.966l-5.558 1.051a2 2 0 0 0-1.594 1.594l-1.051 5.558a1 1 0 0 1-1.966 0l-1.051-5.558a2 2 0 0 0-1.594-1.594l-5.558-1.051a1 1 0 0 1 0-1.966l5.558-1.051a2 2 0 0 0 1.594-1.594z' ] ], [ 'path', [ 'd' => 'M20 2v4' ] ], [ 'path', [ 'd' => 'M22 4h-4' ] ], [ 'circle', [ 'cx' => '4', 'cy' => '20', 'r' => '2' ] ] ],
			'triangle-alert' => [ [ 'path', [ 'd' => 'm21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3' ] ], [ 'path', [ 'd' => 'M12 9v4' ] ], [ 'path', [ 'd' => 'M12 17h.01' ] ] ],
			'undo-2'         => [ [ 'path', [ 'd' => 'M9 14 4 9l5-5' ] ], [ 'path', [ 'd' => 'M4 9h10.5a5.5 5.5 0 0 1 5.5 5.5a5.5 5.5 0 0 1-5.5 5.5H11' ] ] ],
			'upload'         => [ [ 'path', [ 'd' => 'M12 3v12' ] ], [ 'path', [ 'd' => 'm17 8-5-5-5 5' ] ], [ 'path', [ 'd' => 'M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4' ] ] ],
			'smartphone'     => [ [ 'rect', [ 'width' => '14', 'height' => '20', 'x' => '5', 'y' => '2', 'rx' => '2', 'ry' => '2' ] ], [ 'path', [ 'd' => 'M12 18h.01' ] ] ],
			'user'           => [ [ 'path', [ 'd' => 'M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2' ] ], [ 'circle', [ 'cx' => '12', 'cy' => '7', 'r' => '4' ] ] ],
			'video'          => [ [ 'path', [ 'd' => 'm16 13 5.223 3.482a.5.5 0 0 0 .777-.416V7.87a.5.5 0 0 0-.752-.432L16 10.5' ] ], [ 'rect', [ 'x' => '2', 'y' => '6', 'width' => '14', 'height' => '12', 'rx' => '2' ] ] ],
			'x'              => [ [ 'path', [ 'd' => 'M18 6 6 18' ] ], [ 'path', [ 'd' => 'm6 6 12 12' ] ] ],
		];

		/**	The shapes an icon of a package is made of, each with the attributes it may have	*/
		public const array SHAPES = [
			'path' => [ 'd' ], 'circle' => [ 'cx', 'cy', 'r', 'fill' ], 'rect' => [ 'x', 'y', 'width', 'height', 'rx', 'ry' ], 'line' => [ 'x1', 'x2', 'y1', 'y2' ],
			'polyline' => [ 'points' ], 'polygon' => [ 'points' ], 'ellipse' => [ 'cx', 'cy', 'rx', 'ry' ],
		];

		/**
		 *	Whether a name is an icon: one of the table or one a package entered at the point icon
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$name
		 *
		 *	@return 	bool
		 */
		public static function known( array &$appData, string $name ): bool {

			return isset( self::ICONS[$name] ) === true || self::entered( $appData, $name ) !== null;
		}

		/**
		 *	The shapes of an icon a package entered, by its name
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$name
		 *
		 *	@return 	array|null								The parts as the table has them; null for a name no package entered
		 */
		public static function entered( array &$appData, string $name ): ?array {

			foreach( Slots::list( $appData, 'icon' ) as $entry )
				if( $entry['name'] === $name )
					return $entry['parts'];

			return null;
		}

		/**
		 *	Whether the parts of an icon of a package are shapes the portal draws: a list of at most twelve of [ tag, attributes ], the tag one of SHAPES, an attribute one that tag has, its value made of numbers and the signs of a path
		 *
		 *	@param		mixed			$parts
		 *
		 *	@return 	bool
		 */
		public static function partsOk( mixed $parts ): bool {

			if( is_array( $parts ) === false || array_is_list( $parts ) === false || $parts === [] || count( $parts ) > 12 )
				return false;

			foreach( $parts as $part ) {

				if( is_array( $part ) === false || count( $part ) !== 2 || is_string( $part[0] ?? null ) === false || isset( self::SHAPES[$part[0]] ) === false || is_array( $part[1] ?? null ) === false || $part[1] === [] )
					return false;

				foreach( $part[1] as $attribute => $value )
					if( in_array( $attribute, self::SHAPES[$part[0]], true ) === false || is_string( $value ) === false || strlen( $value ) > 600 || preg_match( $attribute === 'fill' ? '/^(?:none|currentColor)$/D' : '/^[A-Za-z0-9 .,+\-]*$/D', $value ) !== 1 )
						return false;
			}

			return true;
		}

		/**
		 *	One icon as inline SVG
		 *
		 *	@param		string		$name					A key of ICONS
		 *	@param		string		$label				What the icon says, for a screen reader; '' for an icon that is decoration beside its words (aria-hidden)
		 *
		 *	@return 	string										'' for a name that is no icon
		 */
		public static function svg( string $name, string $label = '' ): string {

			return isset( self::ICONS[$name] ) === false ? '' : self::draw( $name, self::ICONS[$name], $label );
		}

		/**
		 *	The icon of a package as inline SVG, or one of the table
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$name
		 *	@param		string		$label
		 *
		 *	@return 	string										'' for a name that is no icon
		 */
		public static function of( array &$appData, string $name, string $label = '' ): string {

			$parts = self::ICONS[$name] ?? self::entered( $appData, $name );

			return $parts === null ? '' : self::draw( $name, $parts, $label );
		}

		/**
		 *	The frame around the parts of an icon
		 *
		 *	@param		string		$name
		 *	@param		array 		$parts				A list of [ tag, attributes ]
		 *	@param		string		$label
		 *
		 *	@return 	string
		 */
		private static function draw( string $name, array $parts, string $label ): string {

			$shapes = '';

			foreach( $parts as [ $tag, $attributes ] ) {
				$shapes .= '<'. $tag;

				foreach( $attributes as $attribute => $value )
					$shapes .= ' '. $attribute. '="'. $value. '"';

				$shapes .= '/>';
			}

			// One pass, so that what a label says is never read as a place of the frame
			return strtr( self::FRAME, [
				'[[name]]'				=> $name,
				'[[attributes]]'	=> $label === '' ? ' aria-hidden="true" focusable="false"' : ' role="img" aria-label="'. htmlspecialchars( $label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ). '"',
				'[[parts]]'				=> $shapes,
			] );
		}
	}
}
