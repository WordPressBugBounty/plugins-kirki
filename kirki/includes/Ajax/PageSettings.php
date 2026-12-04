<?php
/**
 * Single post or page kirki settings
 *
 * @package kirki
 */

namespace Kirki\Ajax;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

use Kirki\API\ContentManager\ContentManagerHelper;
use Kirki\App\Utils\PostUtil;
use Kirki\HelperFunctions;


/**
 * PageSettings API Class
 */
class PageSettings {

	/**
	 * Get page settings data
	 *
	 * @return void wp_send_json
	 */
	public static function get_page_settings_data() {
		//phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$post_id = (int) HelperFunctions::sanitize_text( isset( $_GET['id'] ) ? $_GET['id'] : '' );

		$post       = get_post( $post_id );
		$post_title = $post->post_title;
		$slug       = $post->post_name;
		$og_image   = '';
		$featured_img = '';
		$page_desc  = $post->post_excerpt;

		$seo_post_data          = '';
		$seo_settings_post_meta = get_post_meta( $post_id, KIRKI_PAGE_SEO_SETTINGS_META_KEY, true );
		$custom_code_post_meta  = get_post_meta( $post_id, KIRKI_PAGE_CUSTOM_CODE, true );

		if ( isset( $seo_settings_post_meta['openGraph']['openGraphImage']['value'] ) ) {
			$og_image = $seo_settings_post_meta['openGraph']['openGraphImage']['value'];
		} 
	
		$featured_img_url = get_the_post_thumbnail_url( $post_id );
		if ( $featured_img_url ) {
			$featured_img = $featured_img_url;
		}
		
		$result = array(
			'page_title'      => ! empty( $post_title ) ? $post_title : '',
			'slug'            => ! empty( $slug ) ? $slug : '',
			'og_image'        => ! empty( $og_image ) ? $og_image : '',
			'page_description' => ! empty( $page_desc ) ? $page_desc : '',
			'post_status'     => $post->post_status,
			'seo_settings'    => $seo_settings_post_meta,
			'custom_code'     => $custom_code_post_meta,
			'featured_image'  => empty( $featured_img ) ? '' : $featured_img,
		);

		$seo_post_data           = self::get_seo_post_data( $post );
		$result['seo_post_data'] = $seo_post_data;

		wp_send_json( $result );

		die();
	}

	/**
	 * Get custom code
	 *
	 * @return void wp_send_json
	 */
	public static function get_custom_code() {
		$post_id = PostUtil::get_post_id_from_url();

		$custom_code_post_meta = get_post_meta( $post_id, KIRKI_PAGE_CUSTOM_CODE, true );

		$result = $custom_code_post_meta;

		wp_send_json( $result );

		die();
	}


	/**
	 * Get SEO data
	 *
	 * @param object $post post object.
	 *
	 * @return void wp_send_json
	 */
	private static function get_seo_post_data( $post ) {
		$post_conditions = get_post_meta( $post->ID,'kirki_template_conditions', true );
		$condition       = $post_conditions[0];
		$res             = array();

		$condition_type = isset( $condition['type'] ) ? $condition['type'] : ''; // post, user, term;
		if ( isset( $condition['from'] ) && $condition['from'] === 'term' ) {
			$condition_type = 'term';
		}

		// check if the type is post
		if ( $condition_type == 'post' ) {
			$res = self::get_post_type_seo_response( $post, $condition );
		} elseif ( $condition_type == 'user' ) {
			$res = self::get_user_type_seo_response();
		} elseif ( $condition_type == 'term' ) {
			$res = self::get_term_type_seo_response();
		}

		return $res;
	}

	/**
	 * Get SEO data for post type
	 *
	 * @param object $post post object.
	 * @param array  $condition condition array.
	 *
	 * @return array
	 */
	private static function get_post_type_seo_response( $post, $condition ) {
		$curr_seo_post = $post;

		if ( isset( $condition['post_type'] ) && strpos( $condition['post_type'], KIRKI_CONTENT_MANAGER_PREFIX ) !== false ) {
			// content manager related post
			$post_parent = str_replace( KIRKI_CONTENT_MANAGER_PREFIX . '_', '', $condition['post_type'] );

				$args = array(
					'post_parent'    => $post_parent,
					'page'           => 1,
					'posts_per_page' => 1,
				);

				$res = ContentManagerHelper::get_all_child_items( $args );

				if ( $res && $res[0] ) {
					$curr_seo_post = (object) $res[0];
				}
		}

		$res = array(
			'post_id'        => isset( $curr_seo_post->ID ) ? $curr_seo_post->ID : '',
			'post_title'     => isset( $curr_seo_post->post_title ) ? $curr_seo_post->post_title : '',
			'post_author'    => get_the_author_meta( 'display_name', $curr_seo_post->post_author ),
			'post_date'      => get_the_date( '', $curr_seo_post->ID ),
			'post_time'      => get_the_time( '', $curr_seo_post->ID ),
			'post_excerpt'   => isset( $curr_seo_post->post_excerpt ) ? $curr_seo_post->post_excerpt : '',
			'post_meta'      => isset( $curr_seo_post->post_meta ) ? $curr_seo_post->post_meta : '',
			'featured_image' => array(
				'url' => get_the_post_thumbnail_url( $curr_seo_post->ID ),
			),
		);

		// check if post has fields
		if ( isset( $curr_seo_post->fields ) ) {
			foreach ( $curr_seo_post->fields as $key => $field ) {
				$res[ $key ] = $field;
			}
		}

		return $res;
	}

	/**
	 * Get SEO data for user type
	 *
	 * @param object $post post object.
	 *
	 * @return array
	 */
	private static function get_user_type_seo_response() {
		// get user id from post context
		$user_id = HelperFunctions::get_user_id_if_possible_from_url();

		$user = get_user_by( 'ID', $user_id );

		$res = array(
			'user_id'         => isset( $user->ID ) ? $user->ID : '',
			'user_name'       => isset( $user->display_name ) ? $user->display_name : '',
			'user_nicename'   => isset( $user->user_nicename ) ? $user->user_nicename : '',
			'user_login'      => isset( $user->user_login ) ? $user->user_login : '',
			'user_email'      => isset( $user->user_email ) ? $user->user_email : '',
			'user_registered' => isset( $user->user_registered ) ? $user->user_registered : '',
			'user_url'        => isset( $user->user_url ) ? $user->user_url : '',
			'featured_image'  => array(
				'url' => get_avatar_url( $user->ID ),
			),
		);

		return $res;
	}

	/**
	 * Get SEO data for term type
	 *
	 * @param object $post post object.
	 *
	 * @return array
	 */
	private static function get_term_type_seo_response() {
		// get term id from post context
		$term_id = HelperFunctions::get_term_id_if_possible_from_url();

		$term = get_term( $term_id );

		$res = array(
			'term_id'        => isset( $term->term_id ) ? $term->term_id : '',
			'term_name'      => isset( $term->name ) ? $term->name : '',
			'term_slug'      => isset( $term->slug ) ? $term->slug : '',
			'featured_image' => array(
				'url' => get_term_meta( $term->term_id, 'thumbnail_id', true ),
			),
		);

		return $res;
	}
}