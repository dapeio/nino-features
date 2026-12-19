<?php
declare(strict_types=1);

// Der Name des Buttons vom Token reveal-top und der Name des Pfeils reveal-next, bei der Aktivierung in die eigene text/de_DE.php des Projekts gemischt (ergänzend:
// ein Schlüssel, den das Projekt schon hat, bleibt); danach pflegt ihn ein Redakteur im Panel Texte. Das Skript liest ihn über
// Nino.content, deshalb gibt Reveal::init() das Präfix des Buttons frei; die Vorlage des Pfeils liest ihren Namen selbst
return [
	'[[/feature/reveal/next/label]]'	=> 'Zum nächsten Abschnitt',
	'[[/feature/reveal/top/label]]'	=> 'Nach oben',
];
