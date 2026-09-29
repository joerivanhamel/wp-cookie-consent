<?php
/**
 * Settings page template.
 *
 * @var array $schema
 * @var array $values
 * @var array $tabs
 * @var array $defaults
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lcc_by_tab = array();
foreach ( $schema as $lcc_key => $lcc_field ) {
	$lcc_by_tab[ $lcc_field['tab'] ][] = $lcc_key;
}
?>
<div class="wrap lcc-wrap">
	<h1><?php esc_html_e( 'Cookie Consent', 'lite-cookie-consent' ); ?></h1>

	<?php settings_errors( LCC_Options::OPTION ); ?>

	<nav class="nav-tab-wrapper lcc-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'lite-cookie-consent' ); ?>">
		<?php foreach ( $tabs as $lcc_tab => $lcc_label ) : ?>
			<a href="#lcc-tab-<?php echo esc_attr( $lcc_tab ); ?>" class="nav-tab" data-tab="<?php echo esc_attr( $lcc_tab ); ?>"><?php echo esc_html( $lcc_label ); ?></a>
		<?php endforeach; ?>
	</nav>

	<form method="post" action="options.php" class="lcc-form">
		<?php settings_fields( 'lcc' ); ?>

		<?php foreach ( $tabs as $lcc_tab => $lcc_label ) : ?>
			<div class="lcc-tab" id="lcc-tab-<?php echo esc_attr( $lcc_tab ); ?>" hidden>
				<?php if ( 'help' === $lcc_tab ) : ?>
					<?php include LCC_DIR . 'includes/views/help.php'; ?>
				<?php else : ?>
					<?php
					$lcc_section = null;
					foreach ( ( isset( $lcc_by_tab[ $lcc_tab ] ) ? $lcc_by_tab[ $lcc_tab ] : array() ) as $lcc_key ) :
						$lcc_field = $schema[ $lcc_key ];
						if ( $lcc_field['section'] !== $lcc_section ) :
							if ( null !== $lcc_section ) {
								echo '</tbody></table>';
							}
							$lcc_section = $lcc_field['section'];
							echo '<h2 class="title">' . esc_html( $lcc_section ) . '</h2><table class="form-table" role="presentation"><tbody>';
						endif;
						?>
						<tr>
							<th scope="row"><label for="lcc-<?php echo esc_attr( $lcc_key ); ?>"><?php echo esc_html( $lcc_field['label'] ); ?></label></th>
							<td><?php LCC_Admin::field( $lcc_key, $lcc_field, $values[ $lcc_key ], $defaults[ $lcc_key ] ); ?></td>
						</tr>
					<?php endforeach; ?>
					<?php if ( null !== $lcc_section ) { echo '</tbody></table>'; } ?>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>

		<p class="submit">
			<?php submit_button( null, 'primary', 'submit', false ); ?>
			<a class="button" href="<?php echo esc_url( add_query_arg( 'lcc_show', '1', home_url( '/' ) ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Preview on site', 'lite-cookie-consent' ); ?></a>
			<button type="submit" name="<?php echo esc_attr( LCC_Options::OPTION ); ?>[_reset]" value="1" class="button button-link-delete lcc-reset" onclick="return confirm('<?php echo esc_js( __( 'Reset all settings to their defaults?', 'lite-cookie-consent' ) ); ?>');"><?php esc_html_e( 'Reset to defaults', 'lite-cookie-consent' ); ?></button>
		</p>
	</form>
</div>
