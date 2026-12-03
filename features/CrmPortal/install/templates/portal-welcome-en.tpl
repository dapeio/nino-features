<!-- nino:template-name Portal welcome (English) -->
<!--
	The welcome lightbox of the client portal, for accounts that read the portal in English. It appears once, when a client signs in for the first time, and afterwards under My data as "View the introduction once more". The owner switches it off in the settings of the CRM (Welcome); if you delete this file it comes back with the next activation.

	Structure: the <h2> is the title. What stands between the <h2> and the first <section> is the lead; it stands on the first page. Every <section> is a page of the slider, with an <h3> and paragraphs or a list. A <section> cannot be nested, at most 20 pages. Anything else outside <h2> and <section> is not shown, and neither are these comments.
	Close every comment and every tag: a comment with no end cuts off the rest of the template, an open tag breaks the page.

	Placeholders: [[name]] is the name of the account (where there is none, the placeholder and the space before it are left out: "Hello [[name]]," becomes "Hello,"). {owner} is your name or the name of your company, as the website knows it.
	[[contact]] is a sentence with your e-mail address from the texts of the website; where the website has none it stays empty. Texts of the website (for example [[/project/company/contact/phone]]) work as on every page.
-->
<h2>Hello [[name]],</h2>
<p>welcome to the client portal of {owner}. Here you find everything about your projects in one place. Click or swipe through the pages for a moment and you will know your way around.</p>

<section>
	<h3>Start</h3>
	<p>The start page gives you the overview. At the top the portal greets you, and under "New since your last visit" you see what has come in.</p>
	<p>Whatever else is needed from you at the moment stands in the cards below, each with the way to it.</p>
</section>

<section>
	<h3>Projects</h3>
	<p>Here you open a project and see how far it is. The page of a project shows its status, its description and its details; what {owner} releases to you for it is in the tabs.</p>
</section>

<section>
	<h3>My data</h3>
	<p>Here you keep your address, choose your language, see what you have consented to and take a consent back if you like. You can read the privacy policy at any time, and you find this introduction here too.</p>
</section>

<section>
	<h3>As an app</h3>
	<p>On your smartphone you can put the portal on your home screen, and it opens like an app. The card "Put the portal on your home screen" on the start page shows you how.</p>
</section>

<section>
	<h3>Questions?</h3>
	<p>If you cannot find something or get stuck, just get in touch with {owner}. [[contact]]</p>
	<p>Enjoy the portal!</p>
</section>
