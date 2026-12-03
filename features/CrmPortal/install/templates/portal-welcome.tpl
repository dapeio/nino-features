<!-- nino:template-name Portal welcome -->
<!--
	Die Willkommens-Lightbox des Kundenportals. Sie erscheint einmal, wenn sich ein Kunde zum ersten Mal anmeldet, und danach unter Meine Daten als „Einführung noch einmal ansehen“. Ausschalten lässt sie sich in den Einstellungen des CRM (Willkommen); löschst Du diese Datei, kommt sie mit der nächsten Aktivierung zurück.

	Aufbau: Das <h2> ist der Titel. Was zwischen dem <h2> und der ersten <section> steht, ist der Vorspann; er steht auf der ersten Seite. Jede <section> ist eine Seite des Sliders, mit einem <h3> und
	Absätzen oder einer Liste. <section> lassen sich nicht verschachteln, höchstens 20 Seiten. Was sonst außerhalb von <h2> und <section> steht, wird nicht gezeigt; diese Kommentare auch nicht.
	Schließ jeden Kommentar und jedes Tag: Ein Kommentar ohne Ende schneidet den Rest der Vorlage ab, ein offenes Tag zerlegt die Seite.

	Platzhalter: [[name]] ist der Name des Kontos (fehlt er, entfallen der Platzhalter und das Leerzeichen davor, aus „Hallo [[name]],“ wird „Hallo,“). {owner} ist Dein Name oder der Name Deiner Firma, wie die Website ihn kennt.
	[[contact]] ist ein Satz mit Deiner E-Mail-Adresse aus den Texten der Website; hat die Website keine, bleibt er leer. Texte der Website (zum Beispiel [[/project/company/contact/phone]]) stehen
	wie auf jeder Seite.

	Eine englische Fassung heißt portal-welcome-en.tpl und gilt für Konten, die das Portal auf Englisch lesen; ohne sie lesen auch diese Konten diese Datei.
-->
<h2>Hallo [[name]],</h2>
<p>herzlich willkommen im Kundenportal von {owner}. Hier findest Du alles zu Deinen Projekten an einem Ort. Klick oder wisch Dich kurz durch die Seiten, dann kennst Du Dich aus.</p>

<section>
	<h3>Start</h3>
	<p>Die Startseite gibt Dir den Überblick. Oben begrüßt Dich das Portal, und unter „Neu seit Deinem letzten Besuch“ siehst Du, was dazugekommen ist.</p>
	<p>Was sonst gerade von Dir gebraucht wird, steht in Karten darunter, jede mit dem Weg dorthin.</p>
</section>

<section>
	<h3>Projekte</h3>
	<p>Hier öffnest Du ein Projekt und siehst, wie weit es ist. Auf der Seite eines Projekts stehen sein Stand, seine Beschreibung und die Einzelheiten; was {owner} dazu freigibt, findest Du in den Reitern.</p>
</section>

<section>
	<h3>Meine Daten</h3>
	<p>Hier pflegst Du Deine Anschrift, stellst Deine Sprache ein, siehst, wozu Du eingewilligt hast, und nimmst eine Einwilligung zurück, wenn Du magst. Die Datenschutzerklärung kannst Du jederzeit nachlesen, und diese Einführung findest Du hier auch wieder.</p>
</section>

<section>
	<h3>Als App</h3>
	<p>Auf dem Smartphone kannst Du das Portal auf Deinen Home-Screen legen, dann öffnet es sich wie eine App. Wie das geht, zeigt Dir dort die Karte „Lege das Portal auf Deinen Home-Screen“ auf der Startseite.</p>
</section>

<section>
	<h3>Fragen?</h3>
	<p>Wenn Du etwas nicht findest oder nicht weiterkommst, melde Dich einfach bei {owner}. [[contact]]</p>
	<p>Viel Freude mit dem Portal!</p>
</section>
