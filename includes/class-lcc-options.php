<?php
/**
 * Settings schema, defaults, retrieval and sanitisation.
 *
 * Every option lives in one array under the `lcc_settings` option so the
 * front end needs a single `get_option()` call per request.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LCC_Options {

	const OPTION = 'lcc_settings';

	/** @var array|null Merged settings cache for the current request. */
	private static $cache = null;

	/**
	 * Tabs shown on the settings page.
	 *
	 * @return array
	 */
	public static function tabs() {
		return array(
			'general'      => __( 'General', 'lite-cookie-consent' ),
			'integrations' => __( 'Integrations', 'lite-cookie-consent' ),
			'appearance'   => __( 'Appearance', 'lite-cookie-consent' ),
			'text'         => __( 'Text & Links', 'lite-cookie-consent' ),
			'advanced'     => __( 'Advanced', 'lite-cookie-consent' ),
			'help'         => __( 'Help', 'lite-cookie-consent' ),
		);
	}

	/**
	 * Full settings schema. Drives the admin UI, defaults and sanitisation.
	 *
	 * Field keys: tab, section, type, label, desc, default, choices, min, max, step.
	 * Types: bool, text, url, number, select, color, textarea, html, css, page.
	 *
	 * @return array
	 */
	public static function schema() {
		static $schema = null;
		if ( null !== $schema ) {
			return $schema;
		}

		$t = 'lite-cookie-consent';

		$schema = array(
			/* ------------------------------------------------------------------ General */
			'enabled'                => array(
				'tab'     => 'general',
				'section' => __( 'Banner', $t ),
				'type'    => 'bool',
				'label'   => __( 'Enable banner', $t ),
				'desc'    => __( 'Show the cookie consent banner on the front end.', $t ),
				'default' => true,
			),
			'mode'                   => array(
				'tab'     => 'general',
				'section' => __( 'Banner', $t ),
				'type'    => 'select',
				'label'   => __( 'Consent mode', $t ),
				'desc'    => __( 'Simple: visitors accept or reject all optional cookies in one click. Complete control: visitors can also choose per category (functional, analytics, marketing).', $t ),
				'default' => 'complete',
				'choices' => array(
					'simple'   => __( 'Simple (accept / reject)', $t ),
					'complete' => __( 'Complete control (per-category preferences)', $t ),
				),
			),
			'layout'                 => array(
				'tab'     => 'general',
				'section' => __( 'Banner', $t ),
				'type'    => 'select',
				'label'   => __( 'Layout', $t ),
				'default' => 'box-bottom-left',
				'choices' => array(
					'box-bottom-left'  => __( 'Box – bottom left', $t ),
					'box-bottom-right' => __( 'Box – bottom right', $t ),
					'bar-bottom'       => __( 'Bar – bottom', $t ),
					'bar-top'          => __( 'Bar – top', $t ),
					'modal-center'     => __( 'Modal – centred', $t ),
				),
			),
			'show_reject'            => array(
				'tab'     => 'general',
				'section' => __( 'Banner', $t ),
				'type'    => 'bool',
				'label'   => __( 'Show "Reject all" button', $t ),
				'desc'    => __( 'Recommended: GDPR requires rejecting to be as easy as accepting.', $t ),
				'default' => true,
			),
			'show_close'             => array(
				'tab'     => 'general',
				'section' => __( 'Banner', $t ),
				'type'    => 'bool',
				'label'   => __( 'Show close (×) button', $t ),
				'desc'    => __( 'Closing dismisses the banner for the current browser session without storing consent (no optional cookies are set).', $t ),
				'default' => false,
			),
			'overlay'                => array(
				'tab'     => 'general',
				'section' => __( 'Banner', $t ),
				'type'    => 'bool',
				'label'   => __( 'Dim page behind banner', $t ),
				'desc'    => __( 'Adds a semi-transparent backdrop while the banner is open.', $t ),
				'default' => false,
			),
			'revisit_button'         => array(
				'tab'     => 'general',
				'section' => __( 'Re-open settings', $t ),
				'type'    => 'bool',
				'label'   => __( 'Floating "Cookie settings" button', $t ),
				'desc'    => __( 'Shows a small floating button after a choice has been made so visitors can change their preferences.', $t ),
				'default' => true,
			),
			'revisit_position'       => array(
				'tab'     => 'general',
				'section' => __( 'Re-open settings', $t ),
				'type'    => 'select',
				'label'   => __( 'Floating button position', $t ),
				'desc'    => __( 'You can also add a link anywhere with the shortcode [lcc_settings_link] or a link to #lcc-settings.', $t ),
				'default' => 'left',
				'choices' => array(
					'left'  => __( 'Bottom left', $t ),
					'right' => __( 'Bottom right', $t ),
				),
			),
			'cat_functional'         => array(
				'tab'     => 'general',
				'section' => __( 'Cookie categories', $t ),
				'type'    => 'bool',
				'label'   => __( 'Functional category', $t ),
				'desc'    => __( 'Offer a "Functional" category. When disabled, functional storage is treated as strictly necessary and always granted.', $t ),
				'default' => true,
			),
			'cat_analytics'          => array(
				'tab'     => 'general',
				'section' => __( 'Cookie categories', $t ),
				'type'    => 'bool',
				'label'   => __( 'Analytics category', $t ),
				'desc'    => __( 'Google Analytics, Microsoft Clarity, Hotjar, etc.', $t ),
				'default' => true,
			),
			'cat_marketing'          => array(
				'tab'     => 'general',
				'section' => __( 'Cookie categories', $t ),
				'type'    => 'bool',
				'label'   => __( 'Marketing category', $t ),
				'desc'    => __( 'Google Ads, Meta Pixel, LinkedIn Insight, TikTok, etc.', $t ),
				'default' => true,
			),

			/* ------------------------------------------------------------------ Integrations */
			'gtm_id'                 => array(
				'tab'     => 'integrations',
				'section' => __( 'Google Tag Manager', $t ),
				'type'    => 'text',
				'label'   => __( 'GTM container ID', $t ),
				'desc'    => __( 'e.g. GTM-XXXXXXX. Leave empty if you add GTM yourself. Adding it here guarantees Consent Mode defaults are set before the container loads.', $t ),
				'default' => '',
				'placeholder' => 'GTM-XXXXXXX',
			),
			'ga4_id'                 => array(
				'tab'     => 'integrations',
				'section' => __( 'Direct integrations (without GTM)', $t ),
				'type'    => 'text',
				'label'   => __( 'GA4 measurement ID', $t ),
				'desc'    => __( 'e.g. G-XXXXXXXXXX. Only fill this in if you are NOT loading GA4 through Tag Manager.', $t ),
				'default' => '',
				'placeholder' => 'G-XXXXXXXXXX',
			),
			'clarity_id'             => array(
				'tab'     => 'integrations',
				'section' => __( 'Direct integrations (without GTM)', $t ),
				'type'    => 'text',
				'label'   => __( 'Microsoft Clarity project ID', $t ),
				'desc'    => __( 'Only fill this in if you are NOT loading Clarity through Tag Manager. Consent is always signalled to Clarity via its consent API regardless of how it is loaded.', $t ),
				'default' => '',
				'placeholder' => 'abcdefghij',
			),
			'tag_loading'            => array(
				'tab'     => 'integrations',
				'section' => __( 'Direct integrations (without GTM)', $t ),
				'type'    => 'select',
				'label'   => __( 'Tag loading strategy', $t ),
				'desc'    => __( 'Consent Mode (recommended by Google): tags load immediately but stay cookieless until consent, so Google can model conversions. Strict: GTM, GA4 and Clarity are not loaded at all until the relevant category is granted.', $t ),
				'default' => 'consent_mode',
				'choices' => array(
					'consent_mode' => __( 'Consent Mode – load tags immediately, cookieless until consent', $t ),
					'strict'       => __( 'Strict – only load tags after consent', $t ),
				),
			),
			'ads_data_redaction'     => array(
				'tab'     => 'integrations',
				'section' => __( 'Google Consent Mode v2', $t ),
				'type'    => 'bool',
				'label'   => __( 'Redact ads data when ad_storage is denied', $t ),
				'desc'    => __( 'Sets gtag("set", "ads_data_redaction", true).', $t ),
				'default' => true,
			),
			'url_passthrough'        => array(
				'tab'     => 'integrations',
				'section' => __( 'Google Consent Mode v2', $t ),
				'type'    => 'bool',
				'label'   => __( 'URL passthrough', $t ),
				'desc'    => __( 'Sets gtag("set", "url_passthrough", true) so ad click information is passed in URLs when cookies are denied.', $t ),
				'default' => false,
			),
			'scripts_functional'     => array(
				'tab'     => 'integrations',
				'section' => __( 'Custom scripts per category', $t ),
				'type'    => 'html',
				'label'   => __( 'Functional scripts', $t ),
				'desc'    => __( 'Paste full <script> tags (chat widgets, preference tools). They are placed in <head> and only executed after the Functional category is granted.', $t ),
				'default' => '',
			),
			'scripts_analytics'      => array(
				'tab'     => 'integrations',
				'section' => __( 'Custom scripts per category', $t ),
				'type'    => 'html',
				'label'   => __( 'Analytics scripts', $t ),
				'desc'    => __( 'Paste full <script> tags (Hotjar, Matomo, Clarity snippet, …). Executed only after the Analytics category is granted.', $t ),
				'default' => '',
			),
			'scripts_marketing'      => array(
				'tab'     => 'integrations',
				'section' => __( 'Custom scripts per category', $t ),
				'type'    => 'html',
				'label'   => __( 'Marketing scripts', $t ),
				'desc'    => __( 'Paste full <script> tags (Meta Pixel, LinkedIn Insight, TikTok, …). Executed only after the Marketing category is granted.', $t ),
				'default' => '',
			),
			'autoblock'              => array(
				'tab'     => 'integrations',
				'section' => __( 'Automatic script blocking', $t ),
				'type'    => 'bool',
				'label'   => __( 'Auto-block known tracking scripts', $t ),
				'desc'    => __( 'Scans the page HTML for well-known tracking scripts added by your theme or other plugins (gtag.js, Clarity, Meta Pixel, Hotjar, LinkedIn, TikTok, …) and holds them back until the matching category is granted. Google Tag Manager itself is never blocked because it is controlled through Consent Mode.', $t ),
				'default' => false,
			),
			'autoblock_extra'        => array(
				'tab'     => 'integrations',
				'section' => __( 'Automatic script blocking', $t ),
				'type'    => 'textarea',
				'label'   => __( 'Additional patterns', $t ),
				'desc'    => __( 'One per line: text to match in the script tag, a pipe, then the category. Example: cdn.example.com/track.js|marketing', $t ),
				'default' => '',
			),

			/* ------------------------------------------------------------------ Appearance */
			'color_bg'               => array(
				'tab'     => 'appearance',
				'section' => __( 'Colours', $t ),
				'type'    => 'color',
				'label'   => __( 'Background', $t ),
				'default' => '#ffffff',
			),
			'color_text'             => array(
				'tab'     => 'appearance',
				'section' => __( 'Colours', $t ),
				'type'    => 'color',
				'label'   => __( 'Text', $t ),
				'default' => '#1f2937',
			),
			'color_link'             => array(
				'tab'     => 'appearance',
				'section' => __( 'Colours', $t ),
				'type'    => 'color',
				'label'   => __( 'Links', $t ),
				'default' => '#2563eb',
			),
			'color_accent'           => array(
				'tab'     => 'appearance',
				'section' => __( 'Colours', $t ),
				'type'    => 'color',
				'label'   => __( 'Accent (toggles, focus ring)', $t ),
				'default' => '#2563eb',
			),
			'color_btn_primary_bg'   => array(
				'tab'     => 'appearance',
				'section' => __( 'Colours', $t ),
				'type'    => 'color',
				'label'   => __( 'Primary button background', $t ),
				'default' => '#111827',
			),
			'color_btn_primary_text' => array(
				'tab'     => 'appearance',
				'section' => __( 'Colours', $t ),
				'type'    => 'color',
				'label'   => __( 'Primary button text', $t ),
				'default' => '#ffffff',
			),
			'color_btn_secondary_bg' => array(
				'tab'     => 'appearance',
				'section' => __( 'Colours', $t ),
				'type'    => 'color',
				'label'   => __( 'Secondary button background', $t ),
				'desc'    => __( 'Only used with the "Filled" secondary button style.', $t ),
				'default' => '#e5e7eb',
			),
			'color_btn_secondary_text' => array(
				'tab'     => 'appearance',
				'section' => __( 'Colours', $t ),
				'type'    => 'color',
				'label'   => __( 'Secondary button text / border', $t ),
				'default' => '#111827',
			),
			'button_shape'           => array(
				'tab'     => 'appearance',
				'section' => __( 'Buttons', $t ),
				'type'    => 'select',
				'label'   => __( 'Button shape', $t ),
				'default' => 'rounded',
				'choices' => array(
					'square'  => __( 'Square', $t ),
					'rounded' => __( 'Rounded', $t ),
					'pill'    => __( 'Pill', $t ),
				),
			),
			'button_secondary_style' => array(
				'tab'     => 'appearance',
				'section' => __( 'Buttons', $t ),
				'type'    => 'select',
				'label'   => __( 'Secondary button style', $t ),
				'desc'    => __( 'Applies to "Reject all" and "Manage preferences".', $t ),
				'default' => 'outline',
				'choices' => array(
					'outline' => __( 'Outline', $t ),
					'filled'  => __( 'Filled', $t ),
					'text'    => __( 'Text link', $t ),
				),
			),
			'button_size'            => array(
				'tab'     => 'appearance',
				'section' => __( 'Buttons', $t ),
				'type'    => 'select',
				'label'   => __( 'Button size', $t ),
				'default' => 'medium',
				'choices' => array(
					'small'  => __( 'Small', $t ),
					'medium' => __( 'Medium', $t ),
					'large'  => __( 'Large', $t ),
				),
			),
			'font_size'              => array(
				'tab'     => 'appearance',
				'section' => __( 'Box', $t ),
				'type'    => 'number',
				'label'   => __( 'Base font size (px)', $t ),
				'desc'    => __( 'The font family is inherited from your theme.', $t ),
				'default' => 15,
				'min'     => 10,
				'max'     => 24,
			),
			'border_radius'          => array(
				'tab'     => 'appearance',
				'section' => __( 'Box', $t ),
				'type'    => 'number',
				'label'   => __( 'Corner radius (px)', $t ),
				'default' => 12,
				'min'     => 0,
				'max'     => 40,
			),
			'max_width'              => array(
				'tab'     => 'appearance',
				'section' => __( 'Box', $t ),
				'type'    => 'number',
				'label'   => __( 'Box width (px)', $t ),
				'desc'    => __( 'Maximum width for box and modal layouts.', $t ),
				'default' => 420,
				'min'     => 280,
				'max'     => 900,
			),
			'shadow'                 => array(
				'tab'     => 'appearance',
				'section' => __( 'Box', $t ),
				'type'    => 'bool',
				'label'   => __( 'Drop shadow', $t ),
				'default' => true,
			),
			'custom_css'             => array(
				'tab'     => 'appearance',
				'section' => __( 'Custom CSS', $t ),
				'type'    => 'css',
				'label'   => __( 'Custom CSS', $t ),
				'desc'    => __( 'Target .lcc-banner, .lcc-prefs, .lcc-btn, .lcc-btn--primary, .lcc-btn--secondary, .lcc-revisit, .lcc-embed.', $t ),
				'default' => '',
			),

			/* ------------------------------------------------------------------ Text & links */
			'title'                  => array(
				'tab'     => 'text',
				'section' => __( 'Banner text', $t ),
				'type'    => 'text',
				'label'   => __( 'Title', $t ),
				'default' => __( 'We value your privacy', $t ),
			),
			'message'                => array(
				'tab'     => 'text',
				'section' => __( 'Banner text', $t ),
				'type'    => 'textarea',
				'label'   => __( 'Message', $t ),
				'desc'    => __( 'Basic HTML allowed (links, bold). Policy links are appended automatically.', $t ),
				'default' => __( 'We use cookies to improve your experience, analyse traffic and personalise content. You can accept all cookies, reject the optional ones, or manage your preferences.', $t ),
			),
			'btn_accept'             => array(
				'tab'     => 'text',
				'section' => __( 'Buttons', $t ),
				'type'    => 'text',
				'label'   => __( 'Accept button', $t ),
				'default' => __( 'Accept all', $t ),
			),
			'btn_reject'             => array(
				'tab'     => 'text',
				'section' => __( 'Buttons', $t ),
				'type'    => 'text',
				'label'   => __( 'Reject button', $t ),
				'default' => __( 'Reject all', $t ),
			),
			'btn_settings'           => array(
				'tab'     => 'text',
				'section' => __( 'Buttons', $t ),
				'type'    => 'text',
				'label'   => __( 'Preferences button', $t ),
				'default' => __( 'Manage preferences', $t ),
			),
			'btn_save'               => array(
				'tab'     => 'text',
				'section' => __( 'Buttons', $t ),
				'type'    => 'text',
				'label'   => __( 'Save button', $t ),
				'default' => __( 'Save preferences', $t ),
			),
			'label_close'            => array(
				'tab'     => 'text',
				'section' => __( 'Buttons', $t ),
				'type'    => 'text',
				'label'   => __( 'Close label (screen readers)', $t ),
				'default' => __( 'Close', $t ),
			),
			'revisit_label'          => array(
				'tab'     => 'text',
				'section' => __( 'Buttons', $t ),
				'type'    => 'text',
				'label'   => __( 'Floating button label (screen readers)', $t ),
				'default' => __( 'Cookie settings', $t ),
			),
			'prefs_title'            => array(
				'tab'     => 'text',
				'section' => __( 'Preferences panel', $t ),
				'type'    => 'text',
				'label'   => __( 'Title', $t ),
				'default' => __( 'Cookie preferences', $t ),
			),
			'prefs_message'          => array(
				'tab'     => 'text',
				'section' => __( 'Preferences panel', $t ),
				'type'    => 'textarea',
				'label'   => __( 'Description', $t ),
				'default' => __( 'Choose which cookies you want to allow. You can change your choice at any time.', $t ),
			),
			'label_always_active'    => array(
				'tab'     => 'text',
				'section' => __( 'Preferences panel', $t ),
				'type'    => 'text',
				'label'   => __( '"Always active" label', $t ),
				'default' => __( 'Always active', $t ),
			),
			'cat_necessary_name'     => array(
				'tab'     => 'text',
				'section' => __( 'Category names & descriptions', $t ),
				'type'    => 'text',
				'label'   => __( 'Necessary – name', $t ),
				'default' => __( 'Necessary', $t ),
			),
			'cat_necessary_desc'     => array(
				'tab'     => 'text',
				'section' => __( 'Category names & descriptions', $t ),
				'type'    => 'textarea',
				'label'   => __( 'Necessary – description', $t ),
				'default' => __( 'Required for the website to function and cannot be switched off.', $t ),
			),
			'cat_functional_name'    => array(
				'tab'     => 'text',
				'section' => __( 'Category names & descriptions', $t ),
				'type'    => 'text',
				'label'   => __( 'Functional – name', $t ),
				'default' => __( 'Functional', $t ),
			),
			'cat_functional_desc'    => array(
				'tab'     => 'text',
				'section' => __( 'Category names & descriptions', $t ),
				'type'    => 'textarea',
				'label'   => __( 'Functional – description', $t ),
				'default' => __( 'Enable enhanced functionality such as live chat, videos and remembering your preferences.', $t ),
			),
			'cat_analytics_name'     => array(
				'tab'     => 'text',
				'section' => __( 'Category names & descriptions', $t ),
				'type'    => 'text',
				'label'   => __( 'Analytics – name', $t ),
				'default' => __( 'Analytics', $t ),
			),
			'cat_analytics_desc'     => array(
				'tab'     => 'text',
				'section' => __( 'Category names & descriptions', $t ),
				'type'    => 'textarea',
				'label'   => __( 'Analytics – description', $t ),
				'default' => __( 'Help us understand how visitors use the website so we can improve it.', $t ),
			),
			'cat_marketing_name'     => array(
				'tab'     => 'text',
				'section' => __( 'Category names & descriptions', $t ),
				'type'    => 'text',
				'label'   => __( 'Marketing – name', $t ),
				'default' => __( 'Marketing', $t ),
			),
			'cat_marketing_desc'     => array(
				'tab'     => 'text',
				'section' => __( 'Category names & descriptions', $t ),
				'type'    => 'textarea',
				'label'   => __( 'Marketing – description', $t ),
				'default' => __( 'Used to show you relevant ads and measure the effectiveness of campaigns.', $t ),
			),
			'embed_text'             => array(
				'tab'     => 'text',
				'section' => __( 'Blocked embeds', $t ),
				'type'    => 'text',
				'label'   => __( 'Placeholder text', $t ),
				'desc'    => __( 'Shown in place of blocked iframes (videos, maps). %s is replaced with the category name.', $t ),
				'default' => __( 'This content is blocked until you allow %s cookies.', $t ),
			),
			'embed_button'           => array(
				'tab'     => 'text',
				'section' => __( 'Blocked embeds', $t ),
				'type'    => 'text',
				'label'   => __( 'Placeholder button', $t ),
				'default' => __( 'Manage cookies', $t ),
			),
			'cookie_policy_page'     => array(
				'tab'     => 'text',
				'section' => __( 'Links', $t ),
				'type'    => 'page',
				'label'   => __( 'Cookie policy page', $t ),
				'default' => 0,
			),
			'cookie_policy_url'      => array(
				'tab'     => 'text',
				'section' => __( 'Links', $t ),
				'type'    => 'url',
				'label'   => __( 'Cookie policy URL (override)', $t ),
				'desc'    => __( 'Use instead of a page, e.g. for an external URL.', $t ),
				'default' => '',
			),
			'cookie_policy_text'     => array(
				'tab'     => 'text',
				'section' => __( 'Links', $t ),
				'type'    => 'text',
				'label'   => __( 'Cookie policy link text', $t ),
				'default' => __( 'Cookie policy', $t ),
			),
			'privacy_policy_page'    => array(
				'tab'     => 'text',
				'section' => __( 'Links', $t ),
				'type'    => 'page',
				'label'   => __( 'Privacy policy page', $t ),
				'desc'    => __( 'Defaults to the privacy page set under Settings → Privacy.', $t ),
				'default' => 0,
			),
			'privacy_policy_url'     => array(
				'tab'     => 'text',
				'section' => __( 'Links', $t ),
				'type'    => 'url',
				'label'   => __( 'Privacy policy URL (override)', $t ),
				'default' => '',
			),
			'privacy_policy_text'    => array(
				'tab'     => 'text',
				'section' => __( 'Links', $t ),
				'type'    => 'text',
				'label'   => __( 'Privacy policy link text', $t ),
				'default' => __( 'Privacy policy', $t ),
			),
			'extra_link_text'        => array(
				'tab'     => 'text',
				'section' => __( 'Links', $t ),
				'type'    => 'text',
				'label'   => __( 'Extra link text', $t ),
				'desc'    => __( 'Optional third link, e.g. Imprint or Terms.', $t ),
				'default' => '',
			),
			'extra_link_url'         => array(
				'tab'     => 'text',
				'section' => __( 'Links', $t ),
				'type'    => 'url',
				'label'   => __( 'Extra link URL', $t ),
				'default' => '',
			),
			'links_new_tab'          => array(
				'tab'     => 'text',
				'section' => __( 'Links', $t ),
				'type'    => 'bool',
				'label'   => __( 'Open links in a new tab', $t ),
				'default' => false,
			),

			/* ------------------------------------------------------------------ Advanced */
			'consent_expiry'         => array(
				'tab'     => 'advanced',
				'section' => __( 'Consent storage', $t ),
				'type'    => 'number',
				'label'   => __( 'Consent expiry (days)', $t ),
				'desc'    => __( 'How long a visitor\'s choice is remembered. Max 365 (GDPR guidance is 6–12 months).', $t ),
				'default' => 365,
				'min'     => 1,
				'max'     => 365,
			),
			'consent_version'        => array(
				'tab'     => 'advanced',
				'section' => __( 'Consent storage', $t ),
				'type'    => 'number',
				'label'   => __( 'Consent version', $t ),
				'desc'    => __( 'Increase this number to ask all visitors for consent again (e.g. after changing your cookie policy or adding a tracker).', $t ),
				'default' => 1,
				'min'     => 1,
				'max'     => 9999,
			),
			'hide_on_policy_pages'   => array(
				'tab'     => 'advanced',
				'section' => __( 'Behaviour', $t ),
				'type'    => 'bool',
				'label'   => __( 'Do not show the banner on policy pages', $t ),
				'desc'    => __( 'Lets visitors read your cookie and privacy policy before deciding.', $t ),
				'default' => true,
			),
			'respect_gpc'            => array(
				'tab'     => 'advanced',
				'section' => __( 'Behaviour', $t ),
				'type'    => 'bool',
				'label'   => __( 'Respect Global Privacy Control (GPC)', $t ),
				'desc'    => __( 'When the browser sends the GPC signal, marketing cookies stay off even when "Accept all" is clicked; the visitor can still enable them manually.', $t ),
				'default' => true,
			),
			'reload_on_revoke'       => array(
				'tab'     => 'advanced',
				'section' => __( 'Behaviour', $t ),
				'type'    => 'bool',
				'label'   => __( 'Reload the page when consent is withdrawn', $t ),
				'desc'    => __( 'Scripts that already ran cannot be unloaded; reloading makes sure they stop. Known tracking cookies of the withdrawn category are deleted first.', $t ),
				'default' => true,
			),
			'clarity_signal'         => array(
				'tab'     => 'advanced',
				'section' => __( 'Behaviour', $t ),
				'type'    => 'bool',
				'label'   => __( 'Signal consent to Microsoft Clarity', $t ),
				'desc'    => __( 'Calls the Clarity consent API (clarity("consent") / clarity("consentv2")) whenever consent changes, no matter how Clarity is loaded.', $t ),
				'default' => true,
			),
			'delete_on_uninstall'    => array(
				'tab'     => 'advanced',
				'section' => __( 'Data', $t ),
				'type'    => 'bool',
				'label'   => __( 'Delete settings when the plugin is uninstalled', $t ),
				'default' => false,
			),
		);

		/**
		 * Filter the settings schema (add or change fields).
		 *
		 * @param array $schema
		 */
		$schema = apply_filters( 'lcc_settings_schema', $schema );

		return $schema;
	}

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		$defaults = array();
		foreach ( self::schema() as $key => $field ) {
			$defaults[ $key ] = $field['default'];
		}
		if ( empty( $defaults['privacy_policy_page'] ) ) {
			$defaults['privacy_policy_page'] = (int) get_option( 'wp_page_for_privacy_policy', 0 );
		}
		return $defaults;
	}

	/**
	 * Merged settings (saved values over defaults), filterable.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		$merged = array_merge( self::defaults(), $saved );

		/**
		 * Filter the merged settings before use. Handy for multilingual sites:
		 * swap the text fields based on the current language.
		 *
		 * @param array $merged
		 */
		self::$cache = apply_filters( 'lcc_settings', $merged );

		return self::$cache;
	}

	/**
	 * Get one setting.
	 *
	 * @param string $key
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Clear the request cache (after saving).
	 */
	public static function flush() {
		self::$cache = null;
	}

	/**
	 * Sanitise submitted settings. Registered as the option sanitize callback.
	 *
	 * @param mixed $input
	 * @return array
	 */
	public static function sanitize( $input ) {
		$schema   = self::schema();
		$defaults = self::defaults();
		$previous = get_option( self::OPTION, array() );
		if ( ! is_array( $previous ) ) {
			$previous = array();
		}
		if ( ! is_array( $input ) ) {
			$input = array();
		}

		// "Reset to defaults" button.
		if ( ! empty( $input['_reset'] ) ) {
			add_settings_error( self::OPTION, 'lcc_reset', __( 'Settings were reset to their defaults.', 'lite-cookie-consent' ), 'updated' );
			self::flush();
			return array();
		}

		$out = array();

		foreach ( $schema as $key => $field ) {
			$default = $defaults[ $key ];
			$has     = array_key_exists( $key, $input );
			$raw     = $has ? $input[ $key ] : null;

			switch ( $field['type'] ) {
				case 'bool':
					$out[ $key ] = ! empty( $raw );
					break;

				case 'number':
					$val = $has ? (int) $raw : (int) $default;
					if ( isset( $field['min'] ) ) {
						$val = max( (int) $field['min'], $val );
					}
					if ( isset( $field['max'] ) ) {
						$val = min( (int) $field['max'], $val );
					}
					$out[ $key ] = $val;
					break;

				case 'select':
					$out[ $key ] = ( $has && isset( $field['choices'][ $raw ] ) ) ? (string) $raw : $default;
					break;

				case 'color':
					$color       = $has ? sanitize_hex_color( trim( (string) $raw ) ) : '';
					$out[ $key ] = $color ? $color : $default;
					break;

				case 'page':
					$out[ $key ] = $has ? max( 0, (int) $raw ) : 0;
					break;

				case 'url':
					$out[ $key ] = $has ? esc_url_raw( trim( (string) $raw ) ) : '';
					break;

				case 'textarea':
					$out[ $key ] = $has ? wp_kses_post( trim( (string) $raw ) ) : $default;
					break;

				case 'css':
					$out[ $key ] = $has ? wp_strip_all_tags( (string) $raw ) : '';
					break;

				case 'html':
					// Raw script tags: only users allowed to post unfiltered HTML may change them.
					if ( current_user_can( 'unfiltered_html' ) ) {
						$out[ $key ] = $has ? trim( (string) $raw ) : '';
					} else {
						$out[ $key ] = isset( $previous[ $key ] ) ? $previous[ $key ] : '';
					}
					break;

				case 'text':
				default:
					$out[ $key ] = $has ? sanitize_text_field( (string) $raw ) : $default;
					break;
			}
		}

		// Normalise tracking IDs.
		$out['gtm_id']     = strtoupper( preg_replace( '/[^A-Za-z0-9\-]/', '', $out['gtm_id'] ) );
		$out['ga4_id']     = strtoupper( preg_replace( '/[^A-Za-z0-9\-]/', '', $out['ga4_id'] ) );
		$out['clarity_id'] = preg_replace( '/[^A-Za-z0-9]/', '', $out['clarity_id'] );

		self::flush();

		return $out;
	}
}
