<?php
/**
 * Settings page under Settings → Cookie Consent.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LCC_Admin {

	const SLUG = 'lite-cookie-consent';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( LCC_FILE ), array( $this, 'action_links' ) );
	}

	public function menu() {
		add_options_page(
			__( 'Cookie Consent', 'lite-cookie-consent' ),
			__( 'Cookie Consent', 'lite-cookie-consent' ),
			'manage_options',
			self::SLUG,
			array( $this, 'page' )
		);
	}

	public function register() {
		register_setting(
			'lcc',
			LCC_Options::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'LCC_Options', 'sanitize' ),
				'default'           => array(),
			)
		);
	}

	public function assets( $hook ) {
		if ( 'settings_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'lcc-admin', LCC_URL . 'assets/css/admin.css', array(), LCC_VERSION );
		wp_enqueue_script( 'lcc-admin', LCC_URL . 'assets/js/admin.js', array( 'jquery', 'wp-color-picker' ), LCC_VERSION, true );
	}

	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=' . self::SLUG ) ) . '">' . esc_html__( 'Settings', 'lite-cookie-consent' ) . '</a>' );
		return $links;
	}

	public function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$schema   = LCC_Options::schema();
		$values   = LCC_Options::all();
		$tabs     = LCC_Options::tabs();
		$defaults = LCC_Options::defaults();
		include LCC_DIR . 'includes/views/settings.php';
	}

	/**
	 * Render one field.
	 *
	 * @param string $key
	 * @param array  $field
	 * @param mixed  $value
	 * @param mixed  $default
	 */
	public static function field( $key, $field, $value, $default ) {
		$name = LCC_Options::OPTION . '[' . $key . ']';
		$id   = 'lcc-' . $key;

		switch ( $field['type'] ) {
			case 'bool':
				printf(
					'<label for="%1$s"><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s> %4$s</label>',
					esc_attr( $id ),
					esc_attr( $name ),
					checked( ! empty( $value ), true, false ),
					isset( $field['desc'] ) ? wp_kses_post( $field['desc'] ) : ''
				);
				return; // Description already used as label.

			case 'number':
				printf(
					'<input type="number" id="%1$s" name="%2$s" value="%3$s" class="small-text" min="%4$s" max="%5$s" step="1">',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value ),
					esc_attr( isset( $field['min'] ) ? $field['min'] : '' ),
					esc_attr( isset( $field['max'] ) ? $field['max'] : '' )
				);
				break;

			case 'select':
				printf( '<select id="%1$s" name="%2$s">', esc_attr( $id ), esc_attr( $name ) );
				foreach ( $field['choices'] as $val => $label ) {
					printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $val ), selected( (string) $value, (string) $val, false ), esc_html( $label ) );
				}
				echo '</select>';
				break;

			case 'color':
				printf(
					'<input type="text" id="%1$s" name="%2$s" value="%3$s" class="lcc-color" data-default-color="%4$s">',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value ),
					esc_attr( $default )
				);
				break;

			case 'page':
				wp_dropdown_pages(
					array(
						'name'              => $name,
						'id'                => $id,
						'selected'          => (int) $value,
						'show_option_none'  => __( '— None —', 'lite-cookie-consent' ),
						'option_none_value' => 0,
					)
				);
				break;

			case 'textarea':
				printf( '<textarea id="%1$s" name="%2$s" rows="3" class="large-text">%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( $value ) );
				break;

			case 'css':
				printf( '<textarea id="%1$s" name="%2$s" rows="8" class="large-text code">%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( $value ) );
				break;

			case 'html':
				$can = current_user_can( 'unfiltered_html' );
				printf(
					'<textarea id="%1$s" name="%2$s" rows="8" class="large-text code" %3$s>%4$s</textarea>',
					esc_attr( $id ),
					esc_attr( $name ),
					$can ? '' : 'readonly',
					esc_textarea( $value )
				);
				if ( ! $can ) {
					echo '<p class="description">' . esc_html__( 'Your account is not allowed to edit raw scripts (unfiltered_html capability).', 'lite-cookie-consent' ) . '</p>';
				}
				break;

			case 'url':
				printf( '<input type="url" id="%1$s" name="%2$s" value="%3$s" class="regular-text" placeholder="https://">', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
				break;

			case 'text':
			default:
				printf(
					'<input type="text" id="%1$s" name="%2$s" value="%3$s" class="regular-text" placeholder="%4$s">',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value ),
					esc_attr( isset( $field['placeholder'] ) ? $field['placeholder'] : '' )
				);
				break;
		}

		if ( ! empty( $field['desc'] ) ) {
			echo '<p class="description">' . wp_kses_post( $field['desc'] ) . '</p>';
		}
	}
}
