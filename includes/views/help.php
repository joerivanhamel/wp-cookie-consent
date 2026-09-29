<?php
/**
 * Help tab content.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="lcc-help">
	<h2><?php esc_html_e( 'How it works', 'lite-cookie-consent' ); ?></h2>
	<p><?php esc_html_e( 'The plugin adds a tiny inline script at the very top of <head> that sets Google Consent Mode v2 defaults (everything denied until the visitor decides) and restores the visitor\'s stored choice. The banner itself is plain HTML and CSS printed in the footer with one small deferred script — no jQuery, no external requests, nothing render-blocking.', 'lite-cookie-consent' ); ?></p>

	<h2><?php esc_html_e( 'Google Tag Manager', 'lite-cookie-consent' ); ?></h2>
	<ol>
		<li><?php esc_html_e( 'Enter your container ID under Integrations (recommended) or keep your existing GTM snippet — as long as it is printed via wp_head() the consent defaults will run first.', 'lite-cookie-consent' ); ?></li>
		<li><?php esc_html_e( 'In GTM, Google tags (GA4, Google Ads, Floodlight) honour Consent Mode automatically. For other tags, open the tag → Advanced settings → Consent settings and add the required consent type (analytics_storage or ad_storage), or trigger them on the events below.', 'lite-cookie-consent' ); ?></li>
	</ol>
	<p><?php esc_html_e( 'dataLayer events pushed by the plugin:', 'lite-cookie-consent' ); ?></p>
	<table class="widefat striped lcc-table">
		<thead><tr><th><?php esc_html_e( 'Event', 'lite-cookie-consent' ); ?></th><th><?php esc_html_e( 'When', 'lite-cookie-consent' ); ?></th></tr></thead>
		<tbody>
			<tr><td><code>lcc_consent_update</code></td><td><?php esc_html_e( 'On every page load with a stored choice, and whenever the visitor saves a choice. Carries a lcc_consent object: { necessary, functional, analytics, marketing } (create a Data Layer Variable "lcc_consent.analytics" to use it in trigger conditions).', 'lite-cookie-consent' ); ?></td></tr>
			<tr><td><code>lcc_consent_functional</code><br><code>lcc_consent_analytics</code><br><code>lcc_consent_marketing</code></td><td><?php esc_html_e( 'Pushed once per page load for each granted category. Use as a Custom Event trigger for tags that should fire only with that consent (e.g. Microsoft Clarity, Hotjar, Meta Pixel).', 'lite-cookie-consent' ); ?></td></tr>
		</tbody>
	</table>

	<h2><?php esc_html_e( 'Microsoft Clarity', 'lite-cookie-consent' ); ?></h2>
	<p><?php esc_html_e( 'Whether Clarity is loaded through GTM, another plugin or the direct integration, the plugin calls clarity("consent") / clarity("consentv2", …) whenever the visitor\'s choice changes, so Clarity only sets cookies after analytics consent. Enable "Require cookie consent" in your Clarity project settings.', 'lite-cookie-consent' ); ?></p>

	<h2><?php esc_html_e( 'Blocking any other script', 'lite-cookie-consent' ); ?></h2>
	<p><?php esc_html_e( 'Three ways, from simplest to most flexible:', 'lite-cookie-consent' ); ?></p>
	<ol>
		<li><?php esc_html_e( 'Paste the script into the matching category box under Integrations → Custom scripts.', 'lite-cookie-consent' ); ?></li>
		<li><?php esc_html_e( 'Turn on automatic blocking to catch well-known trackers printed by your theme or other plugins.', 'lite-cookie-consent' ); ?></li>
		<li><?php esc_html_e( 'Mark any script or iframe in your own code:', 'lite-cookie-consent' ); ?>
			<pre>&lt;script type="text/plain" data-lcc="analytics" src="https://example.com/tracker.js"&gt;&lt;/script&gt;
&lt;script type="text/plain" data-lcc="marketing"&gt;/* inline pixel code */&lt;/script&gt;
&lt;iframe data-lcc="marketing" data-lcc-src="https://www.youtube.com/embed/…" …&gt;&lt;/iframe&gt;</pre>
			<?php esc_html_e( 'Blocked iframes show a placeholder with a button that opens the preferences. Use data-lcc="analytics,marketing" for "either category". Add data-lcc-ignore to a script the auto-blocker must leave alone.', 'lite-cookie-consent' ); ?>
		</li>
	</ol>

	<h2><?php esc_html_e( 'Let visitors change their mind', 'lite-cookie-consent' ); ?></h2>
	<p><?php esc_html_e( 'Use the floating button, the shortcode [lcc_settings_link text="Cookie settings"], or any link to #lcc-settings (e.g. in your footer menu).', 'lite-cookie-consent' ); ?></p>

	<h2><?php esc_html_e( 'JavaScript API', 'lite-cookie-consent' ); ?></h2>
	<pre>LCC.getConsent()            // { necessary, functional, analytics, marketing } or null
LCC.isGranted('analytics')  // true / false
LCC.openPreferences()       // open the panel
LCC.acceptAll() / LCC.rejectAll() / LCC.save({ analytics: true })
LCC.on('consent', function (state) { … })   // also fired as a window event "lcc:consent"</pre>

	<h2><?php esc_html_e( 'PHP hooks', 'lite-cookie-consent' ); ?></h2>
	<pre>lcc_settings            // filter the merged settings (e.g. translate texts per language)
lcc_should_load         // return false to disable the banner on a request
lcc_autoblock_patterns  // add or remove auto-block patterns
lcc_js_config           // filter the front-end config
lcc_head_config         // filter the head-script config</pre>
</div>
