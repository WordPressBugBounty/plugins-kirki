<?php
/**
 * WP Kirki Dashboard React root renderer
 *
 * @package kirki
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

use Kirki\App\Supports\PageUrl;
use Kirki\HelperFunctions;

echo '<div id="' . 'kirki' . '-app"></div>';

$page_url = PageUrl::create(get_the_ID());

$last_edited_kirki_editor_page         = HelperFunctions::get_last_edited_kirki_editor_type_page();
$last_edited_kirki_editor_page_url = '';
if ( $last_edited_kirki_editor_page ) {
	$last_edited_kirki_editor_page_url = PageUrl::create($last_edited_kirki_editor_page->ID)->get_editor_url();
}
?>

<script>
window.wp_kirki =
	<?php
	echo wp_json_encode(
		array(
			'ajaxUrl'                      => esc_url( $page_url->get_ajax_url() ),
			'restUrl'                      => esc_url( $page_url->get_rest_url() ),
			'hasValidLicense'              => (bool) HelperFunctions::is_pro_user(),
			'nonce'                        => sanitize_text_field( $page_url->get_nonce() ),
			'version'                      => sanitize_text_field( KIRKI_VERSION ),
			'adminUrl'                     => esc_url( $page_url->get_admin_url() ),
			'kirkiWPDashboard'             => esc_url( site_url( '/wp-admin' ) ),
			'lastEditedKirkiEditorPageUrl' => esc_url( $last_edited_kirki_editor_page_url ),
		),
		JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
	);
	?>
	;
</script>
