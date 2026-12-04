<?php
/**
 * EditWithButton show on post or custom post type edit page in wp admin page
 *
 * @package kirki
 */

namespace Kirki\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

use Kirki\HelperFunctions;
use Kirki\Admin\AdminMenu;
use Kirki\App\Supports\Facades\Page as PageFacade;
use Kirki\App\Supports\PageUrl;

use function Kirki\Framework\user;

/**
 * EditWithButton Class
 */
class EditWithButton {


	/**
	 * Initialize the class
	 *
	 * @return void
	 */
	public function __construct() {
		if ( HelperFunctions::user_has_editor_access() ) {
			add_filter( 'post_row_actions', array( $this, 'filter_post_row_actions' ), 10, 2 );
			add_filter( 'page_row_actions', array( $this, 'filter_post_row_actions' ), 10, 2 );
			add_action( 'admin_enqueue_scripts', array( $this, 'add_custom_button_click_functionality' ), 10, 1 );
			add_action( 'admin_bar_menu', array( $this, 'add_edit_with_kirki_button' ), 100 );
		}
	}

	public function add_edit_with_kirki_button( $wp_admin_bar ) {
		global $post;

		// Ensure we are on the front end and there's a valid post
		if ( is_admin_bar_showing() && is_singular() && isset( $post->ID ) ) {

			// Check if the editor mode is set to "Kirki" and if the user has edit access
			$editor_mode = PageFacade::is_kirki_editor_mode($post->ID);
			if ( $editor_mode && user()->has_edit_access() ) {

				$page_url = PageUrl::create($post->ID);

				// Add the custom button to the admin bar
				$wp_admin_bar->add_node(
					array(
						'id'                  => 'edit_with_kirki', // Unique ID for the button
						'title'               => '<span class="dashicons-kirki" style="padding: 10px;"></span>&nbsp ' . esc_html__( 'Edit with Kirki', 'kirki' ), // Button content
						'href'                => $page_url->get_editor_url(), // URL to the XYZ editor
						'ajaxUrl'             => $page_url->get_ajax_url(),
						'action'              => KIRKI_EDITOR_ACTION,
						'isEditorModeIsKirki' => $editor_mode,
						'postId'              => get_the_ID(),
						'nonce'               => wp_create_nonce( 'wp_rest' ),
					)
				);
			}
		}
		AdminMenu::add_kirki_admin_styles();
	}



	/**
	 * Filter Post Row Actions.
	 *
	 * Let the Document to filter the array of row action links on the Posts list table.
	 *
	 * @param array    $actions wp actions.
	 * @param \WP_Post $post wp post.
	 *
	 * @return array
	 */
	public function filter_post_row_actions( $actions, $post ) {
		$exclude_post_statuses = array('trash');
		if (in_array($post->post_status, $exclude_post_statuses)) {
			unset($actions['edit_with_kirki']);
			return $actions;
		}

		$editor_mode = PageFacade::is_kirki_editor_mode($post->ID);
		
		if ( $editor_mode && user()->has_edit_access() ) {
			$editor_url = PageUrl::create($post->ID)->get_editor_url();
			$actions[ 'edit_with_' . 'kirki' ] = sprintf(
				'<a href="%1$s" style="color:#9353FF;">%2$s</a>',
				$editor_url,
				esc_html__( 'Edit with Kirki', 'kirki' )
			);
		}
		return $actions;
	}

	/**
	 * Add custom link in toolbar and click functionality
	 *
	 * @param string $hook wp hook or page name.
	 *
	 * @return void
	 */
	public function add_custom_button_click_functionality( $hook ) {
		if ( 'post-new.php' === $hook || 'post.php' === $hook ) {
			$version      = KIRKI_VERSION;
			$editor_mode  = PageFacade::is_kirki_editor_mode(get_the_ID());
			$page_url = PageUrl::create(get_the_ID());
			wp_enqueue_script( 'custom_link', KIRKI_ASSETS_URL . 'js/admin/custom-link-in-toolbar.js', array(), $version, true );
			wp_localize_script(
				'custom_link',
				'kirki_admin',
				array(
					'postEditURL'         => $page_url->get_editor_url(),
					'ajaxUrl'             => $page_url->get_ajax_url(),
					'restUrl'			  => $page_url->get_rest_url(),
					'action'              => KIRKI_EDITOR_ACTION,
					'isEditorModeIsKirki' => $editor_mode,
					'postId'              => get_the_ID(),
					'nonce'               => wp_create_nonce( 'wp_rest' ),
				)
			);
		}
	}
}
