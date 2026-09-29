<?php
/**
 * Script blocking.
 *
 * Two jobs:
 *  1. `block_html()` converts <script> / <iframe> markup into "held back" markup
 *     (type="text/plain" data-lcc="category") that the front-end JS activates
 *     once the category is granted.
 *  2. Optional auto-blocking: buffers the front-end HTML and applies (1) to
 *     well-known tracking scripts added by themes or other plugins.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LCC_Blocker {

	public function __construct() {
		add_action( 'template_redirect', array( $this, 'maybe_start_buffer' ), 1 );
	}

	/**
	 * Built-in patterns: regex (without delimiters) => category.
	 * Matched case-insensitively against the script's attributes and inline content.
	 *
	 * @return array
	 */
	public static function patterns() {
		$patterns = array(
			// Analytics.
			'googletagmanager\.com/gtag/js'             => 'analytics',
			'google-analytics\.com/(analytics|ga)\.js'  => 'analytics',
			'clarity\.ms/tag/'                          => 'analytics',
			'static\.hotjar\.com|hotjar\.com/c/hotjar'  => 'analytics',
			'/(matomo|piwik)\.js'                       => 'analytics',
			'cdn\.mouseflow\.com'                       => 'analytics',
			'fullstory\.com/s/fs\.js'                   => 'analytics',
			'cdn\.mxpnl\.com'                           => 'analytics',
			'cdn\.heapanalytics\.com'                   => 'analytics',
			'cdn\.segment\.com'                         => 'analytics',
			'cdn\.amplitude\.com'                       => 'analytics',
			'script\.crazyegg\.com'                     => 'analytics',
			'cdn\.luckyorange\.com'                     => 'analytics',
			// Marketing.
			'connect\.facebook\.net'                    => 'marketing',
			'snap\.licdn\.com'                          => 'marketing',
			'analytics\.tiktok\.com'                    => 'marketing',
			'static\.ads-twitter\.com'                  => 'marketing',
			's\.pinimg\.com/ct'                         => 'marketing',
			'js\.hs-scripts\.com'                       => 'marketing',
			'googleadservices\.com|googleads\.g\.doubleclick\.net' => 'marketing',
			'bat\.bing\.com'                            => 'marketing',
			'sc-static\.net/scevent'                    => 'marketing',
			'd\.adroll\.com'                            => 'marketing',
			'static\.criteo\.net'                       => 'marketing',
			'cdn\.taboola\.com'                         => 'marketing',
			'amplify\.outbrain\.com'                    => 'marketing',
			'ct\.capterra\.com'                         => 'marketing',
			// Functional.
			'embed\.tawk\.to'                           => 'functional',
			'widget\.intercom\.io|js\.intercomcdn\.com' => 'functional',
			'client\.crisp\.chat'                       => 'functional',
			'static\.zdassets\.com'                     => 'functional',
			'wchat\.freshchat\.com'                     => 'functional',
		);

		$extra = (string) LCC_Options::get( 'autoblock_extra' );
		foreach ( preg_split( '/\r\n|\r|\n/', $extra ) as $line ) {
			$line = trim( $line );
			if ( '' === $line || false === strpos( $line, '|' ) ) {
				continue;
			}
			list( $needle, $cat ) = array_map( 'trim', explode( '|', $line, 2 ) );
			if ( '' !== $needle && in_array( $cat, array( 'functional', 'analytics', 'marketing' ), true ) ) {
				$patterns[ preg_quote( $needle, '~' ) ] = $cat;
			}
		}

		/**
		 * Filter the auto-block patterns. Keys are regex fragments (no delimiters),
		 * values are the category: functional | analytics | marketing.
		 *
		 * @param array $patterns
		 */
		return apply_filters( 'lcc_autoblock_patterns', $patterns );
	}

	/**
	 * Start output buffering on front-end HTML requests when auto-block is on.
	 */
	public function maybe_start_buffer() {
		if ( ! LCC_Options::get( 'enabled' ) || ! LCC_Options::get( 'autoblock' ) ) {
			return;
		}
		if ( is_admin() || is_feed() || is_embed() || is_customize_preview() || is_robots() || is_trackback() ) {
			return;
		}
		if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) || wp_doing_cron() ) {
			return;
		}
		if ( ! apply_filters( 'lcc_should_load', true ) ) {
			return;
		}
		ob_start( array( $this, 'filter_output' ) );
	}

	/**
	 * Output buffer callback.
	 *
	 * @param string $html
	 * @return string
	 */
	public function filter_output( $html ) {
		if ( ! is_string( $html ) || false === stripos( $html, '<script' ) ) {
			return $html;
		}
		return self::autoblock( $html );
	}

	/**
	 * Apply the pattern list to every <script> in a HTML document.
	 *
	 * @param string $html
	 * @return string
	 */
	public static function autoblock( $html ) {
		$patterns = self::patterns();
		if ( empty( $patterns ) ) {
			return $html;
		}

		$compiled = array();
		foreach ( $patterns as $regex => $cat ) {
			$compiled[] = array( '~' . $regex . '~i', $cat );
		}

		$result = preg_replace_callback(
			'~<script\b([^>]*)>(.*?)</script>~is',
			function ( $m ) use ( $compiled ) {
				$attrs   = $m[1];
				$content = $m[2];

				if ( self::is_exempt( $attrs ) ) {
					return $m[0];
				}

				// Only inspect a reasonable slice of inline content for speed.
				$haystack = $attrs . ' ' . substr( $content, 0, 6000 );

				foreach ( $compiled as $p ) {
					if ( preg_match( $p[0], $haystack ) ) {
						return self::block_script_tag( $attrs, $content, $p[1], true );
					}
				}
				return $m[0];
			},
			$html
		);

		return null === $result ? $html : $result;
	}

	/**
	 * Whether a script tag should be left alone.
	 *
	 * @param string $attrs Raw attribute string.
	 * @return bool
	 */
	private static function is_exempt( $attrs ) {
		if ( false !== stripos( $attrs, 'data-lcc' ) ) {
			return true; // Already handled, or explicitly ignored via data-lcc-ignore.
		}
		if ( preg_match( '~\btype\s*=\s*["\']?\s*([^"\'\s>]+)~i', $attrs, $t ) ) {
			$type = strtolower( trim( $t[1] ) );
			$js   = array( 'text/javascript', 'application/javascript', 'application/x-javascript', 'text/ecmascript', 'application/ecmascript', 'module', 'text/jscript' );
			if ( ! in_array( $type, $js, true ) ) {
				return true; // JSON-LD, templates, already-blocked text/plain, etc.
			}
		}
		return false;
	}

	/**
	 * Build a held-back version of a script tag.
	 *
	 * @param string $attrs    Raw attribute string (without "<script").
	 * @param string $content  Inline content.
	 * @param string $category functional | analytics | marketing.
	 * @param bool   $auto     Mark as auto-blocked.
	 * @return string
	 */
	private static function block_script_tag( $attrs, $content, $category, $auto = false ) {
		$orig_type = '';
		if ( preg_match( '~\btype\s*=\s*["\']?\s*([^"\'\s>]+)~i', $attrs, $t ) ) {
			$orig_type = strtolower( trim( $t[1] ) );
		}
		// Strip any existing type attribute.
		$attrs = preg_replace( '~\s*\btype\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)~i', '', $attrs );
		$attrs = trim( $attrs );

		$new = ' type="text/plain" data-lcc="' . esc_attr( $category ) . '"';
		if ( 'module' === $orig_type ) {
			$new .= ' data-lcc-type="module"';
		}
		if ( $auto ) {
			$new .= ' data-lcc-auto="1"';
		}
		if ( '' !== $attrs ) {
			$new .= ' ' . $attrs;
		}
		return '<script' . $new . '>' . $content . '</script>';
	}

	/**
	 * Convert arbitrary pasted HTML (scripts and iframes) into held-back markup
	 * for one category. Used for the "custom scripts per category" settings.
	 *
	 * @param string $html
	 * @param string $category
	 * @return string
	 */
	public static function block_html( $html, $category ) {
		$html = preg_replace_callback(
			'~<script\b([^>]*)>(.*?)</script>~is',
			function ( $m ) use ( $category ) {
				if ( false !== stripos( $m[1], 'data-lcc' ) ) {
					return $m[0];
				}
				return self::block_script_tag( $m[1], $m[2], $category );
			},
			$html
		);

		$html = preg_replace_callback(
			'~<iframe\b([^>]*)>~i',
			function ( $m ) use ( $category ) {
				$attrs = $m[1];
				if ( false !== stripos( $attrs, 'data-lcc' ) ) {
					return $m[0];
				}
				$attrs = preg_replace( '~\bsrc\s*=~i', 'data-lcc-src=', $attrs, 1 );
				return '<iframe data-lcc="' . esc_attr( $category ) . '"' . $attrs . '>';
			},
			$html
		);

		return $html;
	}
}
