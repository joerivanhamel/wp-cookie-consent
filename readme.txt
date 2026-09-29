=== Lite Cookie Consent ===
Contributors: joerivanhamel
Tags: cookie consent, gdpr, consent mode, google tag manager, clarity
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A lightweight, performance-first cookie consent banner with Google Consent Mode v2, GTM, GA4 and Microsoft Clarity support, script blocking and full customisation.

== Description ==

* **Zero impact on page speed**: no jQuery, no external requests, nothing render-blocking. One ~3 KB deferred script, inline CSS in the footer, and a ~1.5 KB inline head script that sets consent defaults.
* **Google Consent Mode v2** defaults are set before any tag loads; stored consent is restored on every page view.
* **Google Tag Manager, GA4, Google Ads**: works with your existing GTM snippet or lets the plugin load the container for you. dataLayer events (`lcc_consent_update`, `lcc_consent_analytics`, …) for custom triggers.
* **Microsoft Clarity**: consent is signalled through Clarity's consent API however Clarity is loaded.
* **Any other tracker**: paste scripts per category, turn on auto-blocking for well-known trackers, or mark scripts/iframes with `data-lcc="analytics"`.
* **Simple or complete control mode**: one-click accept/reject, or per-category preferences (necessary, functional, analytics, marketing).
* **Fully customisable**: colours, button shape/style/size, layout (box, bar, modal), all texts, policy links, floating re-open button, custom CSS.
* Accessible (dialog roles, keyboard navigation, focus management), cache-plugin friendly, Global Privacy Control support, WP Consent API integration.

== Installation ==

1. Upload the `lite-cookie-consent` folder to `/wp-content/plugins/` or install the zip via Plugins → Add New → Upload.
2. Activate the plugin.
3. Go to Settings → Cookie Consent and configure texts, colours and integrations.

== Changelog ==

= 1.0.0 =
* Initial release.
