=== Sahl Accessibility ===
Contributors: devpulse360
Tags: accessibility, wcag, text to speech, dyslexia, rtl
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accessibility toolbar with text size, contrast, a reading guide, a dyslexia font and free text to speech. Ready for Urdu, Arabic and RTL.

== Description ==

Sahl means "easy" in Urdu and Arabic. Sahl Accessibility puts a small tab on the edge of your site. A visitor opens it and changes the page to suit them: bigger text, more space between lines, a dark or cream background, a reading guide, or the page read out loud.

Their choices are saved in their own browser, so the page stays the way they set it as they move around your site and when they come back.

**What visitors can change**

* Text size, from 100% to 200%. Headings, buttons and form fields grow with the text, in Elementor and WooCommerce layouts too.
* Line, letter and word spacing, with a second level that follows WCAG 1.4.12.
* Colors: high contrast, night, cream or your accent color. Images and video keep their own colors.
* Highlighted links, a large cursor, and a readable font (OpenDyslexic) for readers with dyslexia.
* Stop animations: CSS motion stops and videos pause.
* A reading guide that follows the mouse, a finger or keyboard focus.
* Read aloud (text to speech) for the selected text or the main content of the page.
* Four one-click profiles: Focus, Low vision, Calm and Dyslexia.

**Why site owners pick it**

* Read aloud uses the voices already in the visitor's browser. There is no API key, no account and no bill per character.
* The widget itself speaks English, Spanish, Arabic and Urdu, and switches to right-to-left for Arabic and Urdu. With WPML or Polylang it follows the language of the page.
* About 67 KB on the front end with no jQuery. The readable font is downloaded only when a visitor turns it on.
* A live preview on the settings screen shows your changes on your home page before you save.
* You choose which profiles and tools appear, where the tab sits, its label, shape and colors, and on which pages the widget stays hidden.
* Works with keyboard alone. The panel keeps focus inside it while open and Escape closes it.

**Built for Urdu, Arabic and right-to-left sites**

The panel, the quick bar and every control flip for Urdu and Arabic, the text in the panel is translated, and read aloud picks a voice for each script on the page, so an English page with an Urdu paragraph is read in two voices. When a visitor's device has no voice for a language, the toolbar says so instead of staying silent.

**What it does not do**

A toolbar lets a visitor adjust your pages. It does not repair them. Missing alt text, low contrast in your theme, unlabeled form fields and broken heading order still need fixing in your content and theme. This plugin does not make a site compliant with WCAG, the ADA or the European Accessibility Act on its own, and no toolbar can.

**Privacy**

Sahl Accessibility sets no cookies, loads nothing from other servers and sends nothing about visitors anywhere. Each visitor's choices are stored in their browser's localStorage under the key `easyAccess`.

== Installation ==

1. In your dashboard go to Plugins > Add New Plugin, search for Sahl Accessibility and click Install Now. Or upload the zip from Plugins > Add New Plugin > Upload Plugin.
2. Activate it.
3. Open Sahl Accessibility in the admin menu. The widget works with the default settings, so this step is optional.

If your site uses a page cache, saving the Sahl Accessibility settings clears it for LiteSpeed Cache, WP Rocket, W3 Total Cache, WP Super Cache and SiteGround Optimizer. With any other cache plugin or a CDN, clear the cache yourself after saving.

== Frequently Asked Questions ==

= Read aloud says there is no voice for Urdu or Arabic. Why? =

Read aloud speaks with the voices installed in the visitor's browser and operating system. Chrome on Windows has no Urdu or Arabic voice, so the widget tells the visitor instead of staying silent. Microsoft Edge on Windows has Urdu and Arabic voices, and Chrome on Android usually does too. On Windows a visitor can also add voices under Settings > Time & language > Speech.

= Does read aloud cost anything? =

No. Speech happens in the visitor's browser. How the voice sounds depends on their device.

= Will this make my site WCAG or ADA compliant? =

No plugin can do that alone. Sahl Accessibility helps visitors read your pages, which is useful, but compliance depends on your theme and content: alt text, color contrast, headings, labels and keyboard access. Fix those first.

= How do I hide the widget on some pages? =

Go to Sahl Accessibility > General > Hide on pages, type part of a page title and pick it from the list. This works for pages, posts, other public post types, the blog page and the WooCommerce shop page. Developers can use the `easy_access_should_load` filter for anything else.

= The widget does not appear after I changed a setting. =

Clear your page cache and any CDN cache, then reload the page while logged out. Also check that Show on site is turned on and the page is not in Hide on pages.

= Can I translate the settings screen? =

The admin text is ready for translation through translate.wordpress.org. The widget's own text (English, Spanish, Arabic and Urdu) is built in, and you can choose which of those languages visitors see.

= Does it work with Elementor, WooCommerce, WPML and Polylang? =

Yes. It was tested on Elementor pages, WooCommerce shop, product, cart and checkout pages, and Polylang sites with English and Arabic.

= What is the Free vs Pro tab? =

A plain comparison. Everything in this plugin is free and nothing is locked. A separate Pro add-on with a page checker and an accessibility statement generator is planned and will be sold on devpulse360.com. This plugin never installs it for you.

= What happens to my settings if I delete the plugin? =

Deleting Sahl Accessibility from the Plugins screen removes its settings from the database, on every site of a multisite network. Deactivating it keeps them.

== Screenshots ==

1. The quick bar: text size, contrast, read aloud and the full panel, one tap away.
2. The full panel with profiles, text, colors and tools.
3. The panel in Urdu, laid out right to left.
4. A page in high contrast with highlighted links and the reading guide.
5. On a phone the panel opens as a bottom sheet.
6. The settings screen with the live preview beside the form.

== Changelog ==

= 1.0.0 =
* First public release.

== Upgrade Notice ==

= 1.0.0 =
First public release.

== Credits ==

The readable font is OpenDyslexic by Abbie Gonzalez, used under the SIL Open Font License 1.1. The license file is in assets/widget/fonts/.
