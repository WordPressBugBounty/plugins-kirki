<?php
/**
 * Page or post data manager
 *
 * @package kirki
 */

namespace Kirki\Ajax;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

use Kirki\App\Constants\GlobalDataKeys;
use Kirki\App\Supports\Canvas;
use Kirki\App\Supports\CollectionItem;
use Kirki\App\Supports\ContentManager;
use Kirki\App\Supports\Facades\GlobalData;
use Kirki\App\Supports\Facades\Page as PageFacade;
use Kirki\App\Supports\FileHandler;
use Kirki\App\Supports\PageUrl;
use Kirki\Framework\Sanitizer;
use Kirki\HelperFunctions;
use Kirki\Staging;

use function Kirki\Framework\user;

/**
 * Page API Class
 */
class Page {

	const TYPE_FORGOT_PASSWORD = 'forgot_password';
	const TYPE_RESET_PASSWORD = 'reset_password';

	/**
	 * Format single post data
	 *
	 * @param int $post_id post id.
	 * @return object|null post with custom data.
	 * 
	 * @deprecated 
	 * @see \Kirki\App\Resources\PageResource
	 */
	public function format_single_post( $post_id ) {
		$post = get_post( $post_id );
		if ( $post ) {
			$page = array();
			if ('kirki_popup' === $post->post_type ) {
				$page['blocks']      = get_post_meta( $post->ID, 'kirki', true );
				$page['styleBlocks'] = get_post_meta( $post->ID, KIRKI_GLOBAL_STYLE_BLOCK_META_KEY . '_random', true );
				$page['usedFonts']   = get_post_meta( $post->ID, KIRKI_META_NAME_FOR_USED_FONT_LIST, true );
			}

			if ('kirki_template' === $post->post_type ) {
				$conditions              = get_post_meta( $post->ID,'kirki_template_conditions', true );
				$page['conditions']      = $conditions ? $conditions : array();
				$collection_type         = get_post_meta( $post->ID,'kirki_template_collection_type', true );
				$page['collection_type'] = $collection_type ? $collection_type : '';
			}

			if ('kirki_utility' === $post->post_type ) {
				$utility_type_page         = get_post_meta( $post->ID,'kirki_utility_page_type', true );
				$page['utility_page_type'] = $utility_type_page ? $utility_type_page : '';
			}

			$page_url = PageUrl::create($post->ID);

			$page['preview_url'] = $page_url->get_preview_url();
			$page['editor_url']  = $page_url->get_editor_url();

			$page['id']           = $post->ID;
			$page['title']        = $post->post_title;
			$page['status']       = $post->post_status;
			$page['post_type']    = $post->post_type;
			$page['post_parent']  = $post->post_parent;
			$page['slug']         = $post->post_name;
			$page['variableMode'] = PageFacade::get_variable_mode($post->ID);
			$page['isFrontPage']  = get_option( 'page_on_front' ) == $post->ID ? true : false;

			$disabled_page_symbols = get_post_meta( $post_id, KIRKI_META_NAME_FOR_PAGE_HF_SYMBOL_DISABLE_STATUS, true );
			if ( ! isset( $disabled_page_symbols ) || ! is_array( $disabled_page_symbols ) ) {
				$disabled_page_symbols = array();
			}
			$page['disabled_page_symbols'] = $disabled_page_symbols;
			$page = self::add_published_staged_info( $page );

			return $page;
		}
		return null;
	}

	/**
	 * @deprecated
	 * @see \Kirki\App\Resources\PageResource::get_staged_last_updated()
	 */
	public static function add_published_staged_info( $page ){
		$staged_info = PageFacade::get_published_staged_version_info($page['id']);
		$page['staged_last_updated'] = isset($staged_info['last_updated']) ? $staged_info['last_updated'] : null;
		return $page;
	}

	/**
	 * Get all post types and found the all post types that are not discarded post types
	 *
	 * @return void wp_send_json
	 */
	public static function fetch_post_list_data_post_type_wise() {

        //phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$search_query = HelperFunctions::sanitize_text( isset( $_GET['search'] ) ? $_GET['search'] : '' );

		$post_types           = get_post_types();
		$discarded_post_types = array( 'attachment', 'custom_css', 'customize_changeset', 'wp_global_styles', 'revision', 'nav_menu_item', 'oembed_cache', 'user_request', 'wp_block', 'wp_template', 'wp_template_part', 'wp_navigation' );

		$post_types['kirki_template'] = 'kirki_template';
		$post_types['kirki_utility']  = 'kirki_utility';
		$post_types['kirki_popup']    = 'kirki_popup';

		$post_types = array_diff_key( $post_types, array_flip( $discarded_post_types ) );

		$args = array(
			'post_type'      => $post_types,
			's'              => $search_query,
			'posts_per_page' => -1,
			'post_status'    => 'any',
		);

		$all_posts = get_posts( $args );
		$data      = array();

		// Post types to be grouped under "page"
		$group_under_page = array( 'kirki_template', 'kirki_utility', 'kirki_page' );

		foreach ( $all_posts as $p ) {
			$single_post = array(
				'id'         => $p->ID,
				'title'      => $p->post_title,
				'editor_url' => PageUrl::create($p->ID)->get_editor_url(),
			);

			// Normalize post_type
			$type_key            = in_array( $p->post_type, $group_under_page, true ) ? 'page' : $p->post_type;
			$data[ $type_key ][] = $single_post;
		}

		wp_send_json( $data );
	}

	/**
	 * Fetch page list
	 * if $internal is true then it will return array
	 * otherwise it will return json for api call
	 *
	 * @param string  $type post type.
	 * @param boolean $internal if this method call from internal response.
	 * @param string  $post_status post status.
	 *
	 * @return void|array
	 * @deprecated
	 * @see \Kirki\App\Services\PageService::paginated()
	 */
	public static function fetch_list( $type = 'page', $internal = true, $post_status = array( 'publish', 'draft' ), $query = null, $numberposts = 20, $current_page = 1, $exclude_post_ids = array() ) {
		$pages = array();

		$arg = array(
			'post_type'      => $type,
			'post_status'    => $post_status,
			// 'numberposts' => $numberposts,
			'orderby'        => 'ID',
			'order'          => 'DESC',
			'posts_per_page' => $numberposts,
			'paged'          => $current_page,
			'post__not_in'   => $exclude_post_ids,
		);
		if ( $query ) {
			$arg['s'] = $query;
		}

		$posts = get_posts( $arg );

		if ( ! empty( $posts ) ) {
			foreach ( $posts as $post ) {

				/**
				 * If page template type is kirki full page then check if GET['type'] is set to kirki_page otherwise send any page type data
				 */
				$pages[] = ( new self() )->format_single_post( $post->ID );
			}
		}

		// $pages items has isFrontPage true then add it to first position of array also do not duplicate same item
		$frontPage = null;

		foreach ($pages as $key => $page) {
			if ($page['isFrontPage']) {
					$frontPage = $page;
					unset($pages[$key]); // remove original to avoid duplication
					break;
			}
		}

		if ($frontPage) {
				array_unshift($pages, $frontPage); // add to first position
		}

		$pages = array_values($pages); // reindex array

		if ( $internal ) {
			return $pages;
		}
		wp_send_json( $pages );
	}

	/**
	 * Get unused class info from db
	 *
	 * @param boolean $internal if this method call from internally.
	 * @return void|array wp_send_json.
	 */
	public static function get_unused_class_info_from_db( $internal = false ) {
		$all_post_ids       = PageFacade::get_all_block_post_ids();
		$all_used_style_ids = self::get_all_used_style_ids();

		// Add global style IDs
		$all_style_ids = array();

		// Add global style IDs exclude default
		$global_styles = GlobalData::get(GlobalDataKeys::STYLE_BLOCK_DEPRECATED) ?: array();
		foreach ( $global_styles as $key => $style ) {
			if ( empty( $style['isDefault'] ) ) {
				$all_style_ids[] = $key;
			}
		}

		// Add all post style IDs excluding default
		foreach ( $all_post_ids as $p_id ) {
			$post_styles = get_post_meta( $p_id, KIRKI_GLOBAL_STYLE_BLOCK_META_KEY . '_random', true ) ?: array();
			foreach ( $post_styles as $key => $style ) {
				if ( empty( $style['isDefault'] ) ) {
					$all_style_ids[] = $key;
				}
			}
		}

		$all_style_ids = array_unique( $all_style_ids );

		// Filter out any IDs that are used anywhere
		$common_unused = array_values(
			array_filter(
				$all_style_ids,
				function ( $id ) use ( $all_used_style_ids ) {
					return ! in_array( $id, $all_used_style_ids, true );
				}
			)
		);

		if ( $internal ) {
			return $common_unused;
		}

		wp_send_json(
			array(
				'status' => 'success',
				'data'   => $common_unused,
			)
		);
	}

	/**
	 * Collect all used style IDs across published + most recent staged version.
	 *
	 * @return array
	 */
	private static function get_all_used_style_ids() {
		$all_post_ids       = PageFacade::get_all_block_post_ids();
		$all_used_style_ids = array();

		foreach ( $all_post_ids as $p_id ) {
			// Published
			$published_used_ids        = get_post_meta( $p_id, KIRKI_META_NAME_FOR_USED_STYLE_BLOCK_IDS, true ) ?: array();
			$published_used_ids_random = get_post_meta( $p_id, KIRKI_META_NAME_FOR_USED_STYLE_BLOCK_IDS . '_random', true ) ?: array();
			$published_used_ids        = array_unique( array_merge( $published_used_ids, $published_used_ids_random ) );

			// Most recent staged
			$most_recent_stage_id = PageFacade::get_most_recent_unpublished_stage_version( $p_id );
			$staged_used_ids      = array();
			if ( $most_recent_stage_id ) {
				$staged_used_keys = array(
					KIRKI_META_NAME_FOR_USED_STYLE_BLOCK_IDS,
					KIRKI_META_NAME_FOR_USED_STYLE_BLOCK_IDS . '_random',
				);
				foreach ( $staged_used_keys as $key ) {
					$staged_used_ids = array_merge(
						$staged_used_ids,
						PageFacade::read_page_meta( (int) $p_id, $key, $most_recent_stage_id, array() ) ?: array()
					);
				}
			}

			$all_used_style_ids = array_merge( $all_used_style_ids, $published_used_ids, $staged_used_ids );
		}

		return array_unique( $all_used_style_ids );
	}

	public static function get_editor_read_only_access_data() {
		wp_send_json(
			array(
				'status' => 'success',
				'data'   => self::format_editor_access_data(),
			)
		);
	}

	private static function format_editor_access_data() {
		$status = GlobalData::get(GlobalDataKeys::EDITOR_READ_ONLY_ACCESS_STATUS);
		$arr    = array(
			'status' => $status ? $status : false,
			'url'    => self::get_post_read_only_access_url(),
		);
		return $arr;
	}

	public static function save_editor_read_only_access_data() {
        //phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$data = isset( $_POST['data'] ) ? $_POST['data'] : null;
		$data = json_decode( stripslashes( $data ), true );

		if ( $data['type'] === 'status' ) {
			GlobalData::update(GlobalDataKeys::EDITOR_READ_ONLY_ACCESS_STATUS, Sanitizer::apply_rule($data['status'], Sanitizer::TEXT));
		}

		if ( $data['type'] === 'regenerate' ) {
			self::generate_read_only_access_token();
		}

		wp_send_json(
			array(
				'status' => 'success',
				'data'   => self::format_editor_access_data(),
			)
		);
	}

	private static function get_post_read_only_access_url() {
		$token = GlobalData::get(GlobalDataKeys::EDITOR_READ_ONLY_ACCESS_TOKEN);
		if ( ! $token ) {
			$token = self::generate_read_only_access_token();
		}

													// Try to get the home page ID first
		$home_page_id = get_option( 'page_on_front' ); // Retrieves the ID of the homepage if set

		if ( $home_page_id ) {
			$editor_url = PageUrl::create($home_page_id)->get_editor_url();
			return esc_url( $editor_url ) . '&editor-preview-token=' . $token;
		}

		// If no homepage is set, fallback to the last edited kirki editor page
		$last_edited_kirki_editor_page = HelperFunctions::get_last_edited_kirki_editor_type_page();
		if ( $last_edited_kirki_editor_page ) {
			$last_edited_editor_url = PageUrl::create($last_edited_kirki_editor_page->ID)->get_editor_url();
			return esc_url( $last_edited_editor_url ) . '&editor-preview-token=' . $token;
		}

		// If neither the home page nor the last edited page is found, default to home URL
		return home_url( '?action=kirki&editor-preview-token=' . $token );
	}

	private static function generate_read_only_access_token() {
		$token = wp_generate_password( 32, false, false ); // Generate a secure random token
		GlobalData::update(GlobalDataKeys::EDITOR_READ_ONLY_ACCESS_TOKEN, $token);
		return $token;
	}
	/**
	 * Get all global used style block ids
	 * first get all posts used global style ids
	 * then merge and returns.
	 *
	 * @return array style ids.
	 */
	private static function get_all_global_used_style_block_ids() {
		global $wpdb;
        //phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.DirectQuery
		$used_global_ids = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}postmeta WHERE meta_key = '" . KIRKI_META_NAME_FOR_USED_STYLE_BLOCK_IDS . "'", OBJECT );

		$all_used_block_ids = array();
		foreach ( $used_global_ids as $key => $p_meta ) {
			$this_used_global   = get_post_meta( $p_meta->post_id, $p_meta->meta_key, true );
			$all_used_block_ids = array_merge( $all_used_block_ids, $this_used_global );
		}
		$all_used_block_ids_global = array_unique( $all_used_block_ids );
		return $all_used_block_ids_global;
	}

	public static function get_all_data_by_kirki_meta_key() {
		global $wpdb;
        //phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.DirectQuery
		// $all_page_meta_data = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}postmeta WHERE meta_key = 'kirki'", ARRAY_A );
		$all_page_meta_data = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}postmeta WHERE meta_key = 'kirki' ORDER BY meta_id DESC", ARRAY_A );

		return $all_page_meta_data;
	}

	/**
	 * Get all global unused style block ids
	 * first get all posts used global style ids using get_all_global_used_style_block_ids()
	 * then collect and return.
	 *
	 * @return array style ids.
	 */
	private static function get_unused_global_style_ids() {
		$all_used_ids = self::get_all_global_used_style_block_ids();
		$styles       = GlobalData::get(GlobalDataKeys::STYLE_BLOCK_DEPRECATED);
		$unused_keys  = array();

		foreach ( $styles as $key => $sb ) {

			// we will also remove default style block too. if it is not used in any post. and added latest style block from front end.
			if ( ( true || ( ( isset( $sb['isDefault'] ) && ! $sb['isDefault'] ) || ! isset( $sb['isDefault'] ) ) ) && ! in_array( $key, $all_used_ids, true ) ) {
				$unused_keys[] = $key;
			}
		}
		return $unused_keys;
	}

	/**
	 * Get all post unused style block ids
	 * first get all posts used post style ids using get_unused_post_style_ids()
	 * then collect and return.
	 *
	 * @param int $post_id wp post id.
	 * @return array style ids.
	 */
	private static function get_unused_post_style_ids( $post_id ) {
		$all_used_ids = get_post_meta( $post_id, KIRKI_META_NAME_FOR_USED_STYLE_BLOCK_IDS . '_random', true );
		$styles       = get_post_meta( $post_id, KIRKI_GLOBAL_STYLE_BLOCK_META_KEY . '_random', true );

		if ( ! $styles ) {
			return array();
		}
		$unused_keys = array();

		foreach ( $styles as $key => $sb ) {
			if ( ! $all_used_ids || ! in_array( $key, $all_used_ids, true ) ) {
				$unused_keys[] = $key;
			}
		}
		return $unused_keys;
	}
}
