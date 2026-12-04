<?php

/**
 * All Ajax/API calls will goes here
 *
 * @package kirki
 */

namespace Kirki;

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

use Kirki\Ajax\Collaboration\Collaboration;
use Kirki\Ajax\DynamicContent;
use Kirki\Ajax\Media;
use Kirki\Ajax\Page;
use Kirki\Ajax\PageSettings;
use Kirki\Ajax\Symbol;
use Kirki\Ajax\WordpressData;
use Kirki\Ajax\Collection;
use Kirki\Ajax\ExportImport;
use Kirki\Ajax\Comments;
use Kirki\Ajax\WpAdmin;
use Kirki\Ajax\Form;
use Kirki\Ajax\RBAC;
use Kirki\Ajax\Taxonomy;
use Kirki\Ajax\Users;
use Kirki\Ajax\TemplateExportImport;
use Kirki\App\Supports\EditorPreview;

use function Kirki\Framework\user;

/**
 * Kirki Ajax handler
 */
class Ajax
{


	/**
	 * Initialize the class
	 *
	 * @return void
	 */
	public function __construct()
	{
		/**
		 * Manage Post API call's from Builder
		 */
		add_action('wp_ajax_kirki_get_apis', array($this, 'kirki_get_apis'));
		add_action('wp_ajax_kirki_post_apis', array($this, 'kirki_post_apis'));

		// add_action('wp_ajax_nopriv_kirki_post_apis_nopriv', array($this, 'kirki_post_apis_nopriv'));
		add_action('wp_ajax_nopriv_kirki_get_apis', array($this, 'kirki_get_apis'));

		add_action('wp_ajax_nopriv_kirki_post_apis', array($this, 'kirki_post_apis'));
		/**
		 * Manage Post API call's from WP Admin
		 */
		add_action('wp_ajax_kirki_wp_admin_get_apis', array($this, 'kirki_wp_admin_get_apis'));
		add_action('wp_ajax_kirki_wp_admin_post_apis', array($this, 'kirki_wp_admin_post_apis'));
		add_action('wp_ajax_nopriv_kirki_wp_admin_get_apis', array($this, 'kirki_wp_admin_unauthorized'));
		add_action('wp_ajax_nopriv_kirki_wp_admin_post_apis', array($this, 'kirki_wp_admin_unauthorized'));

		/**
		 * Manage Post API call's from Frontend (logged in not required)
		 */
	}

	/**
	 * Initialize post api
	 *
	 * @return void
	 */
	public function kirki_post_apis()
	{
		HelperFunctions::verify_nonce('wp_rest');
		if (!is_admin()) {
			wp_send_json_error('Not authorized');
		}
		/**
		 * PAGE APIS
		 */

		//phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$endpoint = HelperFunctions::sanitize_text(isset($_POST['endpoint']) ? $_POST['endpoint'] : null);

		/**
		 * Editor-preview (read-only) requests.
		 *
		 * These endpoints only render HTML from content the preview link is
		 * already permitted to display — the same data the server-rendered
		 * preview outputs inline. Canvas fetches them over ajax instead, so
		 * without this branch they fall through the edit-access gate below and
		 * return nothing. Read-only and explicitly enumerated: no write
		 * endpoint is reachable here.
		 */
		if (!user()->has_edit_access() && EditorPreview::has_valid_token()) {
			// get-single-symbol is DELIBERATELY excluded: Symbol::get_single_symbol()
			// ingests attacker-supplied `contentElement` graph nodes, which feed the
			// PHP object-injection chain fixed in the 6.2.x CVE. It must remain
			// reachable only behind the full/content edit-access gate below and must
			// never be exposed to a shareable, read-only preview token.
			if ($endpoint === 'get-collection-batch') {
				Collection::get_collection_batch();
			}

			if ($endpoint === 'get-dynamic-content-batch') {
				DynamicContent::get_dynamic_element_data_batch();
			}

			wp_send_json_error('Not authorized');
		}

		if (user()->has_edit_access()) {

			/**
			 * USER APIS
			 */

			/**
			 * SYMBOL SAVE API
			 */
			if ($endpoint === 'save-user-saved-symbol-data') {
				Symbol::save();
			}

			/**
			 * SYMBOL UPDATE API
			 */
			if ($endpoint === 'update-user-saved-symbol-data') {
				Symbol::update();
			}

			/**
			 * SYMBOL DELETE API
			 */
			if ($endpoint === 'delete-user-saved-symbol-data' && HelperFunctions::user_has_builder_access()) {
				Symbol::delete();
			}

			/**
			 * MEDIA APIS
			 */
			if ($endpoint === 'upload-media') {
				Media::upload_media();
			}

			if ($endpoint === 'upload-font' && HelperFunctions::user_has_builder_access()) {
				Media::upload_fonts();
			}

			if ($endpoint === 'upload-base64-img') {
				Media::upload_base64_img();
			}

			/**
			 * Export page data
			 */
			if ('import-page-data' === $endpoint && HelperFunctions::user_has_builder_access()) {
				ExportImport::import();
			}
			/**
			 * Export template data
			 */
			if ('import-template-data' === $endpoint && HelperFunctions::user_has_builder_access()) {
				ExportImport::template_import();

			}

			/**
			 * Export page dat
			 */
			if ('export-page-data' === $endpoint) {
				ExportImport::export();
			}
			if ($endpoint === 'import-template-using-url' && HelperFunctions::user_has_builder_access()) {
				TemplateExportImport::import_using_url();
			}
			if ($endpoint === 'process-imported-template' && HelperFunctions::user_has_builder_access()) {
				TemplateExportImport::processImport();
			}
			if ($endpoint === 'check-existing-template-data' && HelperFunctions::user_has_builder_access()) {
				TemplateExportImport::check_existing_template_data();
			}

			if ($endpoint === 'get-dynamic-content-batch') {
				DynamicContent::get_dynamic_element_data_batch();
			}

			if ($endpoint === 'get-collection-batch') {
				Collection::get_collection_batch();
			}

			if ($endpoint === 'get-single-symbol') {
				Symbol::fetch_symbol();
			}

		}

	}

	/**
	 * Initialize the get apis
	 *
	 * @return void
	 */
	public function kirki_get_apis()
	{
		HelperFunctions::verify_nonce('wp_rest');

		if (!$this->user_can_access_get_apis()) {
			wp_send_json_error('Not authorized');
		}

		//phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$endpoint = HelperFunctions::sanitize_text(isset($_GET['endpoint']) ? $_GET['endpoint'] : null);


		if ($endpoint === 'get-posts-list') {
			Page::fetch_post_list_data_post_type_wise();
		}

		if ($endpoint === 'get-unused-class-info-from-db') {
			Page::get_unused_class_info_from_db();
		}

		/**
		 * GET SYMBOL LIST API
		 */
		if ($endpoint === 'get-symbol-list') {
			Symbol::fetch_list(false, true);
		}

		if ($endpoint === 'get-page-custom-section') {
			$from_editor = HelperFunctions::sanitize_text(isset($_GET['from_editor']) ? $_GET['from_editor'] : 'false') === 'true';
			$type = HelperFunctions::sanitize_text(isset($_GET['type']) ? $_GET['type'] : '');
			$query_mode = HelperFunctions::sanitize_text(isset($_GET['query_mode']) ? $_GET['query_mode'] : 'media');
			wp_send_json(HelperFunctions::get_page_custom_section($type, true, $query_mode, $from_editor));
		}

		/**
		 * GET Single prebuilt html API
		 */
		if ($endpoint === 'get-pre-built-html') {
			if (!HelperFunctions::user_has_builder_access()) {
				wp_send_json_error('Not authorized', 401);
			}
			Symbol::get_pre_built_html_using_url();
		}

		/**
		 * GET DYNAMIC CONTENT API
		 */
		if ($endpoint === 'get-dynamic-content') {
			DynamicContent::get_dynamic_element_data();
		}

		if ($endpoint === 'get-post-terms') {
			Taxonomy::get_post_terms();
		}

		if ($endpoint === 'get-terms') {
			Taxonomy::get_terms();
		}

		if ($endpoint === 'get-post-type-taxonomies') {
			Taxonomy::get_post_type_taxonomies();
		}

		if ($endpoint === 'get-all-terms-by-post-type') {
			Taxonomy::get_all_terms_by_post_type();
		}

		if ($endpoint === 'get_visibility_condition_fields') {
			DynamicContent::get_visibility_condition_fields();
		}

		if ($endpoint === 'get_dynamic_content_fields') {
			DynamicContent::get_dynamic_content_fields();
		}

		/**
		 * GET WordPress MENUS API
		 */
		if ($endpoint === 'get-wp-menus') {
			WordpressData::get_wordpress_menus_data();
		}

		/**
		 * GET WordPress POST TYPES API
		 */
		if ($endpoint === 'get-wp-post-types') {
			WordpressData::get_wordpress_post_types_data();
		}

		/**
		 * GET WordPress POST TYPES API
		 */
		if ($endpoint === 'get-wp-comment-types') {
			WordpressData::get_wordpress_comment_types_data();
		}

		/**
		 * GET WordPress SINGLE MENU DATA API
		 */
		if ($endpoint === 'get-wp-sigle-menu') {
			//phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$term_id = HelperFunctions::sanitize_text(isset($_GET['term_id']) ? $_GET['term_id'] : null);
			WordpressData::get_wordpress_single_menu_data($term_id);
		}

		/**
		 * PAGE SETTINGS
		 */
		if ($endpoint === 'get-page-settings-data') {
			PageSettings::get_page_settings_data();
		}

		if ($endpoint === 'get-custom-code') {
			PageSettings::get_custom_code();
		}

		/**
		 * COLLECTION
		 */
		if ('get-collection' === $endpoint) {
			Collection::get_collection();
		}

		if ('get-external-collection-options' === $endpoint) {
			Collection::get_external_collection_options();
		}

		if ('get-external-collection-item-type' === $endpoint) {
			Collection::get_external_collection_item_type();
		}

		/**
		 * GET USERS
		 */

		if ('get-users-of-collection' === $endpoint) {
			Users::get_users_of_collection();
		}

		/**
		 * COMMENTS
		 */
		if ('get-comments' === $endpoint) {
			Comments::get_comments();
		}

		/**
		 * AUTHOR LIST
		 */
		if ('get-authors' === $endpoint) {
			if (!HelperFunctions::user_has_builder_access()) {
				wp_send_json_error('Not authorized', 401);
			}
			WordpressData::get_author_list();
		}

		/**
		 * ROLE LIST
		 */

		if ('get-roles' === $endpoint) {
			if (!HelperFunctions::user_has_builder_access()) {
				wp_send_json_error('Not authorized', 401);
			}
			WordpressData::get_role_list();
		}

		/**
		 * USER LIST
		 */
		if (
			'get-users' === $endpoint
		) {
			if (!HelperFunctions::user_has_builder_access()) {
				wp_send_json_error('Not authorized', 401);
			}
			WordpressData::get_user_list();
		}

		/**
		 * CATEGORY LIST
		 */
		if ('get-categories' === $endpoint) {
			WordpressData::get_category_list();
		}

		/**
		 * GET ACCESS LEVEL
		 */
		if ('editor-access-level' === $endpoint) {
			RBAC::get_editor_access_level();
		}

		if ($endpoint === 'get-common-data') {
			if (!HelperFunctions::user_has_builder_access()) {
				wp_send_json_error('Not authorized', 401);
			}
			WpAdmin::get_common_data();
		}

		/**
		 * Collaboration data get
		 */
		if ('collect-collaboration-actions' === $endpoint) {
			Collaboration::send_actions();
		}
		/**
		 * Collaboration data get
		 */
		if ('delete-collaboration-connection' === $endpoint) {
			$session_id = HelperFunctions::sanitize_text($_GET['session_id']);
			Collaboration::delete_connection($session_id);
		}

		if ($endpoint === 'get-connected-collaboration-users-list') {
			$post_id = HelperFunctions::sanitize_text($_GET['post_id']);
			$res = Collaboration::get_connected_collaboration_users_list($post_id);
			wp_send_json($res);
		}
	}

	/**
	 * Check if the current request can access wp endpoints.
	 *
	 * @return bool
	 */
	private function user_can_access_get_apis()
	{
		if (EditorPreview::has_valid_token()) {
			return true;
		}

		return user()->has_access(
			array(
				KIRKI_ACCESS_LEVELS['FULL_ACCESS'],
				KIRKI_ACCESS_LEVELS['EDITOR_ACCESS'],
				KIRKI_ACCESS_LEVELS['CONTENT_ACCESS'],
				KIRKI_ACCESS_LEVELS['VIEW_ACCESS'],
			)
		);
	}

	/**
	 * Initialize the admin post apis
	 *
	 * @return void
	 */
	public function kirki_wp_admin_post_apis()
	{
		HelperFunctions::verify_nonce('wp_rest');

		if (!HelperFunctions::user_is_admin()) {
			wp_send_json_error('Not authorized');
		}

		//phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$endpoint = HelperFunctions::sanitize_text(isset($_POST['endpoint']) ? $_POST['endpoint'] : null);

		if ($endpoint === 'save-common-data') {
			WpAdmin::save_common_data();
		}

		if ($endpoint === 'update-license-validity') {
			WpAdmin::update_license_validity();
		}

		// if ($endpoint === 'update-access-level') {
		// 	RBAC::update_access_level();
		// }

		if ($endpoint === 'delete-form-row') {
			Form::delete_form_row();
		}

		if ($endpoint === 'delete-form') {
			Form::delete_form();
		}

		if ($endpoint === 'update-form-cell') {
			Form::update_form_row();
		}

		/**
		 * Export Template
		 */
		if ($endpoint === 'import-template') {
			TemplateExportImport::import();
		}

		if ($endpoint === 'process-imported-template') {
			TemplateExportImport::processImport();
		}

		if ($endpoint === 'process-export-template') {
			TemplateExportImport::processExport();
		}

		if ($endpoint === 'save-editor-read-only-access-data') {
			Page::save_editor_read_only_access_data();
		}
		/**
		 * Export Template
		 */

		if ($endpoint === 'export-template') {
			TemplateExportImport::export();
		}

	}

	/**
	 * Return an explicit unauthorized response for unauthenticated admin AJAX requests.
	 *
	 * @return void
	 */
	public function kirki_wp_admin_unauthorized()
	{
		wp_send_json_error('Not authorized', 401);
	}

	/**
	 * Initialize the admin get apis
	 *
	 * @return void
	 */
	public function kirki_wp_admin_get_apis()
	{
		HelperFunctions::verify_nonce('wp_rest');

		if (!is_admin()) {
			wp_send_json_error('Not authorized', 401);
		}

		if (!HelperFunctions::user_is_admin()) {
			wp_send_json_error('Not authorized', 401);
		}

		//phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$endpoint = HelperFunctions::sanitize_text(isset($_GET['endpoint']) ? $_GET['endpoint'] : null);

		if ($endpoint === 'get-common-data') {
			WpAdmin::get_common_data();
		}

		// From manipulation from admin dashboard.
		if ($endpoint === 'get-forms') {
			Form::get_forms();
		}

		if ($endpoint === 'get-form-data') {
			Form::get_form_data();
		}

		if ($endpoint === 'get-members-based-on-role') {
			RBAC::members_based_on_role();
		}

		if ($endpoint === 'download-form-data') {
			if (!HelperFunctions::user_has_builder_access()) {
				wp_send_json_error('Not authorized');
			}

			Form::download_form_data();
		}

		// From manipulation from admin dashboard.

		if ($endpoint === 'get-editor-read-only-access-data') {
			if (!HelperFunctions::user_has_builder_access()) {
				wp_send_json_error('Not authorized', 401);
			}
			Page::get_editor_read_only_access_data();
		}
	}
}
