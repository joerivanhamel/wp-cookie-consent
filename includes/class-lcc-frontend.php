<?php
/**
 * Front-end output: Consent Mode defaults in <head>, banner markup + CSS in the
 * footer, one small deferred script, shortcode.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LCC_Frontend {

	/** @var array */
	private $o = array();

	/** @var bool|null */
	private $should_load = null;

	public function __construct() {
		add_action( 'init', array( $this, 'init' ) );
		add_shortcode( 'lcc_settings_link', array( $this, 'shortcode' ) );
	}

	public function init() {
		if ( is_admin() ) {
			return;
		}
		$this->o = LCC_Options::all();
		if ( empty( $this->o['enabled'] ) ) {
			return;
		}

		// Consent Mode defaults must run before any Google tag: hook as early as possible.
		add_action( 'wp_head', array( $this, 'head_script' ), -100 );
		add_action( 'wp_head', array( $this, 'custom_scripts' ), 20 );
		add_action( 'wp_body_open', array( $this, 'gtm_noscript' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'wp_footer', array( $this, 'render' ), 5 );
	}

	/* ---------------------------------------------------------------- helpers */

	/**
	 * Whether the banner should load on this request.
	 *
	 * @return bool
	 */
	private function should_load() {
		if ( null !== $this->should_load ) {
			return $this->should_load;
		}
		$load = ! ( is_feed() || is_embed() || is_customize_preview() || is_robots() || is_trackback() );

		/**
		 * Filter whether the cookie banner and consent scripts load on this request.
		 *
		 * @param bool $load
		 */
		$this->should_load = (bool) apply_filters( 'lcc_should_load', $load );
		return $this->should_load;
	}

	/**
	 * Enabled categories keyed by slug (necessary excluded).
	 *
	 * @return array
	 */
	private function categories() {
		return array(
			'functional' => ! empty( $this->o['cat_functional'] ),
			'analytics'  => ! empty( $this->o['cat_analytics'] ),
			'marketing'  => ! empty( $this->o['cat_marketing'] ),
		);
	}

	/**
	 * Resolve a policy link (page or URL override).
	 *
	 * @param string $which cookie_policy | privacy_policy
	 * @return string URL or empty.
	 */
	private function link_url( $which ) {
		if ( ! empty( $this->o[ $which . '_url' ] ) ) {
			return $this->o[ $which . '_url' ];
		}
		$page = (int) $this->o[ $which . '_page' ];
		if ( $page > 0 && 'publish' === get_post_status( $page ) ) {
			return get_permalink( $page );
		}
		return '';
	}

	/**
	 * Whether the current request is one of the policy pages.
	 *
	 * @return bool
	 */
	private function is_policy_page() {
		$ids = array_filter( array( (int) $this->o['cookie_policy_page'], (int) $this->o['privacy_policy_page'] ) );
		return ! empty( $ids ) && is_page( $ids );
	}

	/* ---------------------------------------------------------------- head */

	/**
	 * Inline head script: reads the consent cookie, sets Consent Mode v2 defaults,
	 * pushes the stored consent to the dataLayer and Clarity, and (optionally)
	 * loads GTM / GA4 / Clarity.
	 */
	public function head_script() {
		if ( ! $this->should_load() ) {
			return;
		}
		$o = $this->o;

		$cfg = array(
			'n' => 'lcc_consent',
			'v' => (int) $o['consent_version'],
			'c' => $this->categories(),
			'r' => ! empty( $o['ads_data_redaction'] ),
			'u' => ! empty( $o['url_passthrough'] ),
			'k' => ! empty( $o['clarity_signal'] ),
			't' => array(
				'gtm'    => (string) $o['gtm_id'],
				'ga4'    => (string) $o['ga4_id'],
				'cl'     => (string) $o['clarity_id'],
				'strict' => ( 'strict' === $o['tag_loading'] ),
			),
		);

		/**
		 * Filter the head-script configuration.
		 *
		 * @param array $cfg
		 */
		$cfg = apply_filters( 'lcc_head_config', $cfg );

		$js = <<<'JS'
!function(w,d){var C=%CFG%,K=['functional','analytics','marketing'],s=null,m=d.cookie.match('(?:^|; )'+C.n+'=([^;]*)');
try{if(m){var j=JSON.parse(decodeURIComponent(m[1]));if(j&&j.v==C.v){s={necessary:!0,functional:!!j.f,analytics:!!j.a,marketing:!!j.m,ts:j.t||0}}}}catch(e){}
function g(c){return C.c[c]?!!(s&&s[c]):'functional'==c}if(s){for(var i=0;i<3;i++)s[K[i]]=g(K[i])}
w.dataLayer=w.dataLayer||[];function t(){w.dataLayer.push(arguments)}w.gtag=w.gtag||t;
var v=function(b){return b?'granted':'denied'},o={ad_storage:v(g('marketing')),ad_user_data:v(g('marketing')),ad_personalization:v(g('marketing')),analytics_storage:v(g('analytics')),functionality_storage:v(g('functional')),personalization_storage:v(g('functional')),security_storage:'granted'};
t('consent','default',o);C.r&&t('set','ads_data_redaction',!0);C.u&&t('set','url_passthrough',!0);
if(C.k){w.clarity=w.clarity||function(){(w.clarity.q=w.clarity.q||[]).push(arguments)}}
if(s){w.LCC_STATE=s;s.signaled=1;w.dataLayer.push({event:'lcc_consent_update',lcc_consent:{necessary:!0,functional:s.functional,analytics:s.analytics,marketing:s.marketing},lcc_consent_source:'stored'});
for(var i=0;i<3;i++)s[K[i]]&&w.dataLayer.push({event:'lcc_consent_'+K[i]});
if(C.k){try{w.clarity('consentv2',{ad_Storage:o.ad_storage,analytics_Storage:o.analytics_storage});w.clarity('consent',!!s.analytics)}catch(e){}}}
var T=C.t,L=w.LCC_LOAD=function(st){st=st||{};
if(T.gtm&&!L.gtm&&(!T.strict||st.analytics||st.marketing)){L.gtm=1;w.dataLayer.push({'gtm.start':new Date().getTime(),event:'gtm.js'});var a=d.createElement('script');a.async=!0;a.src='https://www.googletagmanager.com/gtm.js?id='+T.gtm;d.head.appendChild(a)}
if(T.ga4&&!L.ga4&&(!T.strict||st.analytics)){L.ga4=1;var b=d.createElement('script');b.async=!0;b.src='https://www.googletagmanager.com/gtag/js?id='+T.ga4;d.head.appendChild(b);t('js',new Date());t('config',T.ga4)}
if(T.cl&&!L.cl&&(!T.strict||st.analytics)){L.cl=1;var c=d.createElement('script');c.async=!0;c.src='https://www.clarity.ms/tag/'+T.cl;d.head.appendChild(c)}};
L(s)}(window,document);
JS;

		$js = str_replace( '%CFG%', wp_json_encode( $cfg ), $js );

		echo "\n<script id=\"lcc-head\" data-lcc-ignore=\"1\">" . $js . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Custom per-category scripts, output held back until consent.
	 */
	public function custom_scripts() {
		if ( ! $this->should_load() ) {
			return;
		}
		foreach ( array( 'functional', 'analytics', 'marketing' ) as $cat ) {
			$html = trim( (string) $this->o[ 'scripts_' . $cat ] );
			if ( '' === $html ) {
				continue;
			}
			echo "\n<!-- Lite Cookie Consent: {$cat} scripts -->\n" . LCC_Blocker::block_html( $html, $cat ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/**
	 * GTM <noscript> fallback (only when GTM is loaded immediately).
	 */
	public function gtm_noscript() {
		if ( ! $this->should_load() || empty( $this->o['gtm_id'] ) || 'strict' === $this->o['tag_loading'] ) {
			return;
		}
		printf(
			'<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=%s" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>' . "\n",
			esc_attr( $this->o['gtm_id'] )
		);
	}

	/* ---------------------------------------------------------------- assets */

	public function enqueue() {
		if ( ! $this->should_load() ) {
			return;
		}
		$o   = $this->o;
		$min = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) || ! file_exists( LCC_DIR . 'assets/js/lcc.min.js' ) ? '' : '.min';

		wp_enqueue_script(
			'lcc',
			LCC_URL . 'assets/js/lcc' . $min . '.js',
			array(),
			LCC_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		$labels = array();
		foreach ( array( 'necessary', 'functional', 'analytics', 'marketing' ) as $cat ) {
			$labels[ $cat ] = (string) $o[ 'cat_' . $cat . '_name' ];
		}

		$cfg = array(
			'cookie'     => 'lcc_consent',
			'version'    => (int) $o['consent_version'],
			'expiry'     => (int) $o['consent_expiry'],
			'cats'       => $this->categories(),
			'mode'       => $o['mode'],
			'hide'       => ! empty( $o['hide_on_policy_pages'] ) && $this->is_policy_page(),
			'gpc'        => ! empty( $o['respect_gpc'] ),
			'reload'     => ! empty( $o['reload_on_revoke'] ),
			'revisit'    => ! empty( $o['revisit_button'] ),
			'clarity'    => ! empty( $o['clarity_signal'] ),
			'labels'     => $labels,
			'embed_text' => (string) $o['embed_text'],
			'embed_btn'  => (string) $o['embed_button'],
			'cookies'    => array(
				'functional' => array(),
				'analytics'  => array( '_ga', '_gid', '_gat', '__utm', '_clck', '_clsk', '_hj', '_pk_', 'mp_', 'amplitude_', 'ajs_' ),
				'marketing'  => array( '_fbp', '_fbc', '_gcl_', '_uetsid', '_uetvid', 'li_', 'lidc', '_ttp', '_tt_', '_pin_', 'hubspotutk', '__hstc', '__hssc', '__hssrc', '__adroll', 'cto_', 't_gid', 'muc_ads', 'personalization_id' ),
			),
		);

		/**
		 * Filter the front-end JS configuration (LCC_CFG).
		 *
		 * @param array $cfg
		 */
		$cfg = apply_filters( 'lcc_js_config', $cfg );

		wp_add_inline_script( 'lcc', 'window.LCC_CFG=' . wp_json_encode( $cfg ) . ';', 'before' );
	}

	/**
	 * CSS custom properties derived from the settings.
	 *
	 * @return string
	 */
	private function css_vars() {
		$o      = $this->o;
		$radius = array( 'square' => '0', 'rounded' => '8px', 'pill' => '999px' );
		$size   = array( 'small' => '.875em', 'medium' => '1em', 'large' => '1.1em' );

		$vars = array(
			'--lcc-bg'         => $o['color_bg'],
			'--lcc-text'       => $o['color_text'],
			'--lcc-link'       => $o['color_link'],
			'--lcc-accent'     => $o['color_accent'],
			'--lcc-pri-bg'     => $o['color_btn_primary_bg'],
			'--lcc-pri-text'   => $o['color_btn_primary_text'],
			'--lcc-sec-bg'     => $o['color_btn_secondary_bg'],
			'--lcc-sec-text'   => $o['color_btn_secondary_text'],
			'--lcc-radius'     => (int) $o['border_radius'] . 'px',
			'--lcc-btn-radius' => isset( $radius[ $o['button_shape'] ] ) ? $radius[ $o['button_shape'] ] : '8px',
			'--lcc-btn-size'   => isset( $size[ $o['button_size'] ] ) ? $size[ $o['button_size'] ] : '1em',
			'--lcc-font'       => (int) $o['font_size'] . 'px',
			'--lcc-w'          => (int) $o['max_width'] . 'px',
			'--lcc-shadow'     => ! empty( $o['shadow'] ) ? '0 10px 40px rgba(0,0,0,.18)' : 'none',
		);

		$css = ':root{';
		foreach ( $vars as $k => $v ) {
			$css .= $k . ':' . $v . ';';
		}
		return $css . '}';
	}

	/* ---------------------------------------------------------------- markup */

	/**
	 * Print the banner markup and inline CSS in the footer.
	 */
	public function render() {
		if ( ! $this->should_load() ) {
			return;
		}
		$o        = $this->o;
		$cats     = $this->categories();
		$complete = ( 'complete' === $o['mode'] );
		$target   = ! empty( $o['links_new_tab'] ) ? ' target="_blank" rel="noopener"' : '';

		// Links.
		$links = array();
		$cp    = $this->link_url( 'cookie_policy' );
		if ( $cp && '' !== $o['cookie_policy_text'] ) {
			$links[] = '<a href="' . esc_url( $cp ) . '"' . $target . '>' . esc_html( $o['cookie_policy_text'] ) . '</a>';
		}
		$pp = $this->link_url( 'privacy_policy' );
		if ( $pp && '' !== $o['privacy_policy_text'] ) {
			$links[] = '<a href="' . esc_url( $pp ) . '"' . $target . '>' . esc_html( $o['privacy_policy_text'] ) . '</a>';
		}
		if ( ! empty( $o['extra_link_url'] ) && '' !== $o['extra_link_text'] ) {
			$links[] = '<a href="' . esc_url( $o['extra_link_url'] ) . '"' . $target . '>' . esc_html( $o['extra_link_text'] ) . '</a>';
		}
		$links_html = $links ? ' <span class="lcc-links">' . implode( '<span class="lcc-sep" aria-hidden="true"> · </span>', $links ) . '</span>' : '';

		$classes = array(
			'lcc',
			'lcc--' . sanitize_html_class( $o['layout'] ),
			'lcc--sec-' . sanitize_html_class( $o['button_secondary_style'] ),
			'lcc--' . ( $complete ? 'complete' : 'simple' ),
		);

		$sec = 'lcc-btn lcc-btn--secondary';
		$pri = 'lcc-btn lcc-btn--primary';

		$css  = $this->css_vars();
		$file = LCC_DIR . 'assets/css/lcc.css';
		if ( file_exists( $file ) ) {
			$css .= file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		}
		if ( ! empty( $o['custom_css'] ) ) {
			$css .= "\n" . wp_strip_all_tags( $o['custom_css'] );
		}

		$icon = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 2a10 10 0 1 0 10 10 3 3 0 0 1-3.5-3 3 3 0 0 1-3-3.5A3 3 0 0 1 12 2Zm-3.5 9a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3Zm6 3a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM10 15.5a1 1 0 1 1 0 2 1 1 0 0 1 0-2Z"/></svg>';

		echo "\n<style id=\"lcc-css\">" . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		?>
<div id="lcc" class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" data-nosnippet>
	<?php if ( ! empty( $o['overlay'] ) ) : ?>
	<div class="lcc-overlay" hidden></div>
	<?php endif; ?>
	<div class="lcc-banner" role="dialog" aria-labelledby="lcc-title" aria-describedby="lcc-msg" tabindex="-1" hidden>
		<div class="lcc-body">
			<?php if ( '' !== $o['title'] ) : ?>
			<h2 id="lcc-title" class="lcc-title"><?php echo esc_html( $o['title'] ); ?></h2>
			<?php endif; ?>
			<p id="lcc-msg" class="lcc-msg"><?php echo wp_kses_post( $o['message'] ) . $links_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
		</div>
		<div class="lcc-actions">
			<button type="button" class="<?php echo esc_attr( $pri ); ?>" data-lcc-action="accept"><?php echo esc_html( $o['btn_accept'] ); ?></button>
			<?php if ( ! empty( $o['show_reject'] ) ) : ?>
			<button type="button" class="<?php echo esc_attr( $sec ); ?>" data-lcc-action="reject"><?php echo esc_html( $o['btn_reject'] ); ?></button>
			<?php endif; ?>
			<?php if ( $complete ) : ?>
			<button type="button" class="<?php echo esc_attr( $sec ); ?>" data-lcc-action="prefs"><?php echo esc_html( $o['btn_settings'] ); ?></button>
			<?php endif; ?>
		</div>
		<?php if ( ! empty( $o['show_close'] ) ) : ?>
		<button type="button" class="lcc-close" data-lcc-action="close" aria-label="<?php echo esc_attr( $o['label_close'] ); ?>">&times;</button>
		<?php endif; ?>
	</div>
	<?php if ( $complete ) : ?>
	<div class="lcc-prefs" role="dialog" aria-modal="true" aria-labelledby="lcc-prefs-title" hidden>
		<div class="lcc-prefs-inner" tabindex="-1">
			<h2 id="lcc-prefs-title" class="lcc-title"><?php echo esc_html( $o['prefs_title'] ); ?></h2>
			<p class="lcc-msg"><?php echo wp_kses_post( $o['prefs_message'] ) . $links_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
			<div class="lcc-cats">
				<div class="lcc-cat">
					<div class="lcc-cat-head">
						<span class="lcc-cat-name"><?php echo esc_html( $o['cat_necessary_name'] ); ?></span>
						<span class="lcc-always"><?php echo esc_html( $o['label_always_active'] ); ?></span>
					</div>
					<p class="lcc-cat-desc"><?php echo esc_html( $o['cat_necessary_desc'] ); ?></p>
				</div>
				<?php foreach ( $cats as $slug => $enabled ) : ?>
					<?php if ( ! $enabled ) { continue; } ?>
				<div class="lcc-cat">
					<div class="lcc-cat-head">
						<label class="lcc-cat-name" for="lcc-cat-<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $o[ 'cat_' . $slug . '_name' ] ); ?></label>
						<span class="lcc-switch"><input type="checkbox" id="lcc-cat-<?php echo esc_attr( $slug ); ?>" data-lcc-cat="<?php echo esc_attr( $slug ); ?>"><span class="lcc-slider" aria-hidden="true"></span></span>
					</div>
					<p class="lcc-cat-desc"><?php echo esc_html( $o[ 'cat_' . $slug . '_desc' ] ); ?></p>
				</div>
				<?php endforeach; ?>
			</div>
			<div class="lcc-actions">
				<button type="button" class="<?php echo esc_attr( $pri ); ?>" data-lcc-action="save"><?php echo esc_html( $o['btn_save'] ); ?></button>
				<button type="button" class="<?php echo esc_attr( $sec ); ?>" data-lcc-action="accept"><?php echo esc_html( $o['btn_accept'] ); ?></button>
				<?php if ( ! empty( $o['show_reject'] ) ) : ?>
				<button type="button" class="<?php echo esc_attr( $sec ); ?>" data-lcc-action="reject"><?php echo esc_html( $o['btn_reject'] ); ?></button>
				<?php endif; ?>
			</div>
			<button type="button" class="lcc-close" data-lcc-action="close" aria-label="<?php echo esc_attr( $o['label_close'] ); ?>">&times;</button>
		</div>
	</div>
	<?php endif; ?>
	<?php if ( ! empty( $o['revisit_button'] ) ) : ?>
	<button type="button" class="lcc-revisit lcc-revisit--<?php echo esc_attr( $o['revisit_position'] ); ?>" data-lcc-action="prefs" aria-label="<?php echo esc_attr( $o['revisit_label'] ); ?>" title="<?php echo esc_attr( $o['revisit_label'] ); ?>" hidden><?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
	<?php endif; ?>
</div>
		<?php
	}

	/* ---------------------------------------------------------------- shortcode */

	/**
	 * [lcc_settings_link text="Cookie settings" class=""]
	 *
	 * @param array $atts
	 * @return string
	 */
	public function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'text'  => LCC_Options::get( 'revisit_label' ),
				'class' => '',
			),
			$atts,
			'lcc_settings_link'
		);
		return '<a href="#lcc-settings" class="lcc-open' . ( $atts['class'] ? ' ' . esc_attr( $atts['class'] ) : '' ) . '" data-lcc-open>' . esc_html( $atts['text'] ) . '</a>';
	}
}
